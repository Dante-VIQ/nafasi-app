<?php

namespace App\Nafasi;

use App\Nafasi\Models\Incident;
use App\Nafasi\Models\IncidentEvent;
use App\Nafasi\Models\Provider;
use App\Nafasi\Models\Unit;
use App\Nafasi\Sms\Sender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The rules of dispatch. A person decides; this proposes, records and refuses mistakes
 * (a unit on two incidents, a closed incident reopened, a step out of order).
 */
class Dispatch
{
    /** What a unit may move to next. Releasing it (back to free) is always allowed. */
    public const NEXT = [
        Unit::ASSIGNED => [Unit::EN_ROUTE],
        Unit::EN_ROUTE => [Unit::ON_SCENE],
        Unit::ON_SCENE => [Unit::TRANSPORTING],
        Unit::TRANSPORTING => [Unit::AT_HOSPITAL],
        Unit::AT_HOSPITAL => [],
    ];

    public function __construct(private Matcher $matcher, private Sender $sms) {}

    public function needs(): array
    {
        return array_intersect_key(app(NeedCatalogue::class)->all(), array_flip(config('nafasi.dispatch.needs')));
    }

    public function kindFor(string $need): string
    {
        return config('nafasi.dispatch.service_unit')[app(NeedCatalogue::class)->get($need)['service']];
    }

    public function open(array $data, ?int $userId): Incident
    {
        return DB::transaction(function () use ($data, $userId) {
            $incident = new Incident($data + ['ref' => $this->ref()]);
            $incident->forceFill(['status' => 'open', 'created_by' => $userId, 'created_at' => now()])->save();
            $this->log($incident, null, 'created', $userId);

            return $incident;
        });
    }

    /** Free units of the right kind nearest first, then the ones that are busy (so the desk sees why not). */
    public function candidates(Incident $incident): array
    {
        $location = $incident->location();
        $kind = $this->kindFor($incident->need);
        $rows = [];

        foreach (Unit::with('provider')->where('is_active', true)->where('kind', $kind)->where('status', '!=', Unit::OUT)->get() as $unit) {
            $pos = $unit->position();
            $km = $pos && $location ? Location::distanceKm($location->latitude, $location->longitude, $pos[0], $pos[1]) : null;
            $rows[] = [
                'unit' => $unit,
                'free' => $unit->status === Unit::FREE,
                'km' => $km === null ? null : round($km, 1),
                'minutes' => $km === null ? null : (int) max(1, round($km * config('nafasi.dispatch.detour') / config('nafasi.dispatch.speed_kmh') * 60)),
                'from' => $pos[2] ?? null,
            ];
        }

        usort($rows, fn ($a, $b) => [! $a['free'], $a['km'] ?? INF, $a['unit']->id] <=> [! $b['free'], $b['km'] ?? INF, $b['unit']->id]);

        return array_slice($rows, 0, 8);
    }

    /** Hospitals (or other places) able to take the case, from the same verified data as the public pages. */
    public function destinations(Incident $incident): array
    {
        $location = $incident->location();

        return $location && $this->kindFor($incident->need) === 'ambulance' ? $this->matcher->find($incident->need, $location)['matches'] : [];
    }

    public function assign(Incident $incident, Unit $unit, ?int $userId): void
    {
        DB::transaction(function () use ($incident, $unit, $userId) {
            $incident = Incident::lockForUpdate()->findOrFail($incident->id);
            $unit = Unit::lockForUpdate()->findOrFail($unit->id);

            throw_unless($incident->isActive(), RuntimeException::class, 'That incident is closed.');
            throw_unless($unit->is_active && $unit->status === Unit::FREE, RuntimeException::class, "{$unit->name} is not free. Mark it free first if it really is.");
            throw_unless($unit->kind === $this->kindFor($incident->need), RuntimeException::class, "{$unit->name} is the wrong kind of unit for this incident.");

            $this->setStatus($unit, Unit::ASSIGNED, $incident);
            $incident->forceFill(['status' => 'dispatched', 'dispatched_at' => $incident->dispatched_at ?? now()])->save();
            $this->log($incident, $unit, 'assigned', $userId);
        });

        $this->textCrew($incident->fresh(), $unit->fresh());
    }

    public function advance(Unit $unit, string $to, ?int $userId): void
    {
        DB::transaction(function () use ($unit, $to, $userId) {
            $unit = Unit::lockForUpdate()->findOrFail($unit->id);
            $incident = $unit->current_incident_id ? Incident::find($unit->current_incident_id) : null;

            throw_unless($incident, RuntimeException::class, "{$unit->name} is not on an incident.");
            throw_unless(in_array($to, self::NEXT[$unit->status] ?? [], true), RuntimeException::class, "{$unit->name} cannot go from {$unit->status} to {$to}.");
            throw_if($to === Unit::TRANSPORTING && $unit->kind !== 'ambulance', RuntimeException::class, 'Only ambulances transport.');

            $this->setStatus($unit, $to, $incident);
            $this->log($incident, $unit, $to, $userId);

            if ($to === Unit::TRANSPORTING) {
                $this->preAlert($incident->fresh(), $unit->fresh(), true);
            }
        });
    }

    /** Back to free, from any step. Also the fix for a status that has gone stale. */
    public function release(Unit $unit, ?int $userId): void
    {
        DB::transaction(function () use ($unit, $userId) {
            $unit = Unit::lockForUpdate()->findOrFail($unit->id);
            $incident = $unit->current_incident_id ? Incident::find($unit->current_incident_id) : null;
            $this->setStatus($unit, Unit::FREE, null);

            if ($incident) {
                $this->log($incident, $unit, 'released', $userId);
            }
        });
    }

    public function setOutOfService(Unit $unit, bool $out): void
    {
        DB::transaction(function () use ($unit, $out) {
            $unit = Unit::lockForUpdate()->findOrFail($unit->id);

            throw_if($out && $unit->current_incident_id, RuntimeException::class, "{$unit->name} is on an incident. Release it first.");

            $this->setStatus($unit, $out ? Unit::OUT : Unit::FREE, null);
        });
    }

    public function setDestination(Incident $incident, ?int $providerId, ?int $userId): void
    {
        throw_unless($incident->isActive(), RuntimeException::class, 'That incident is closed.');

        $incident->forceFill(['destination_provider_id' => $providerId])->save();
        $this->log($incident, null, 'destination', $userId);

        if ($providerId) {
            $this->preAlert($incident->fresh(), $incident->units()->first(), false);
        }
    }

    /** The crew gets one text with the place and their private link. No patient details. */
    private function textCrew(Incident $incident, Unit $unit): void
    {
        $phone = $unit->phone ? PhoneNumber::normalize($unit->phone) : null;

        if (! config('nafasi.crew.enabled') || ! $phone) {
            return;
        }

        $where = $incident->landmark ?: ($incident->area?->name ?? 'see map');
        $place = $incident->location();
        $map = $place ? ' Map: maps.google.com/?q='.round($place->latitude, 5).','.round($place->longitude, 5) : '';
        $this->sms->send($phone, "NAFASI {$incident->ref}: {$unit->name} go to {$where}.{$map} Update your steps: ".url('/crew/'.$unit->crew_token));
    }

    /** Tell the receiving hospital an ambulance is coming: the kind of case and roughly when. Never a name or a condition. */
    private function preAlert(Incident $incident, ?Unit $unit, bool $withEta): void
    {
        $hospital = $incident->destination_provider_id ? Provider::with('statusSenders')->find($incident->destination_provider_id) : null;

        if (! config('nafasi.crew.enabled') || ! $hospital) {
            return;
        }

        $eta = '';

        if ($withEta && ($place = $incident->location())) {
            $km = Location::distanceKm($place->latitude, $place->longitude, $hospital->latitude, $hospital->longitude);
            $eta = ' Arriving in about '.(int) max(1, round($km * config('nafasi.dispatch.detour') / config('nafasi.dispatch.speed_kmh') * 60)).' min.';
        }

        $label = app(NeedCatalogue::class)->get($incident->need)['label'];
        $sent = 0;

        foreach ($hospital->statusSenders->take(3) as $sender) {
            $sent += $this->sms->send($sender->phone, "NAFASI {$incident->ref}: ambulance coming to {$hospital->name}. Case: {$label}.{$eta} Please get ready.") ? 1 : 0;
        }

        $this->log($incident, $unit, $withEta ? 'prealert_eta' : 'prealert', null, $hospital->id);
    }

    /** Close when every unit is back; cancel for a false alarm or duplicate, which frees them all. */
    public function finish(Incident $incident, bool $cancel, ?int $userId): void
    {
        DB::transaction(function () use ($incident, $cancel, $userId) {
            $incident = Incident::lockForUpdate()->findOrFail($incident->id);
            throw_unless($incident->isActive(), RuntimeException::class, 'That incident is already closed.');
            $attached = Unit::lockForUpdate()->where('current_incident_id', $incident->id)->get();

            throw_if(! $cancel && $attached->isNotEmpty(), RuntimeException::class, 'Release the units first, or cancel the incident.');

            foreach ($attached as $unit) {
                $this->setStatus($unit, Unit::FREE, null);
                $this->log($incident, $unit, 'released', $userId);
            }

            $incident->forceFill(['status' => $cancel ? 'cancelled' : 'closed', 'closed_at' => now()])->save();
            $this->log($incident, null, $cancel ? 'cancelled' : 'closed', $userId);
        });
    }

    /** Median seconds, last 30 days. The numbers that show whether help is getting there faster. */
    public function timings(): array
    {
        $since = now()->subDays(30);
        $incidents = Incident::with('events')->where('created_at', '>=', $since)->get();
        $toDispatch = $toScene = $toHospital = [];

        foreach ($incidents as $i) {
            $first = fn (string $event) => $i->events->firstWhere('event', $event)?->at;
            $dispatched = $first('assigned');
            $scene = $first('on_scene');
            $hospital = $first('at_hospital');

            $dispatched && $toDispatch[] = $dispatched->diffInSeconds($i->created_at, true);
            $dispatched && $scene && $toScene[] = $scene->diffInSeconds($dispatched, true);
            $scene && $hospital && $toHospital[] = $hospital->diffInSeconds($scene, true);
        }

        $median = function (array $v) {
            sort($v);
            $n = count($v);

            return $n === 0 ? null : ($n % 2 ? $v[intdiv($n, 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2);
        };

        return [
            'incidents' => $incidents->count(),
            'call_to_dispatch' => $median($toDispatch),
            'dispatch_to_scene' => $median($toScene),
            'scene_to_hospital' => $median($toHospital),
        ];
    }

    /** Place details are cleared after a few days; the rest is deleted by the prune job after longer. */
    public function clearOldPlaces(): int
    {
        return Incident::where('created_at', '<', now()->subDays(config('nafasi.dispatch.location_keep_days')))
            ->where(fn ($q) => $q->whereNotNull('latitude')->orWhereNotNull('landmark')->orWhereNotNull('area_id'))
            ->update(['latitude' => null, 'longitude' => null, 'landmark' => null, 'area_id' => null]);
    }

    private function setStatus(Unit $unit, string $status, ?Incident $incident): void
    {
        $unit->forceFill([
            'status' => $status, 'status_at' => now(),
            'current_incident_id' => in_array($status, [Unit::FREE, Unit::OUT], true) ? null : ($incident?->id ?? $unit->current_incident_id),
        ])->save();
    }

    private function log(Incident $incident, ?Unit $unit, string $event, ?int $userId, ?int $providerId = null): void
    {
        IncidentEvent::create(['incident_id' => $incident->id, 'unit_id' => $unit?->id, 'user_id' => $userId, 'provider_id' => $providerId, 'event' => $event, 'at' => now()]);
    }

    private function ref(): string
    {
        do {
            $ref = collect(range(1, 6))->map(fn () => 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'[random_int(0, 30)])->implode('');
        } while (Incident::where('ref', $ref)->exists());

        return $ref;
    }
}
