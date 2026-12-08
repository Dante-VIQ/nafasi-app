<?php

namespace App\Nafasi;

use App\Nafasi\Models\Incident;
use App\Nafasi\Models\IncidentAlert;
use App\Nafasi\Models\IncidentEvent;
use App\Nafasi\Models\Provider;
use App\Nafasi\Sms\Sender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * "Request help": instead of a person dialling around, the nearest capable stations are texted at once.
 * They answer YES or NO; a NO or silence moves on to the next nearest. Only the stations' own duty phones
 * are texted, and the caller's number is kept for 24 hours so a station can call back.
 */
class Alerts
{
    public function __construct(private Matcher $matcher, private Dispatch $dispatch, private Sender $sms) {}

    public static function enabled(): bool
    {
        return (bool) config('nafasi.alerts.enabled');
    }

    public function request(string $need, Location $location, string $callbackPhone, ?string $landmark, ?int $areaId): Incident
    {
        $incident = DB::transaction(function () use ($need, $location, $callbackPhone, $landmark, $areaId) {
            $incident = new Incident(['need' => $need, 'priority' => 'critical', 'landmark' => $landmark,
                'area_id' => $areaId ?? $location->area?->id,
                'latitude' => $areaId ? null : $location->latitude, 'longitude' => $areaId ? null : $location->longitude, 'ref' => $this->ref()]);
            $incident->forceFill(['status' => 'open', 'source' => 'public', 'public_token' => Str::lower(Str::random(12)),
                'callback_phone' => $callbackPhone, 'created_at' => now()])->save();
            $this->log($incident, 'created');

            return $incident;
        });

        $this->alertNext($incident);

        return $incident;
    }

    /** Text the next nearest stations that have a duty phone and have not been texted yet. Returns how many stations. */
    public function alertNext(Incident $incident): int
    {
        $location = $incident->location();
        $config = config('nafasi.alerts');

        if (! $location || IncidentAlert::where('incident_id', $incident->id)->distinct()->count('provider_id') >= $config['max_stations']) {
            return 0;
        }

        $already = IncidentAlert::where('incident_id', $incident->id)->pluck('provider_id')->all();
        $stations = 0;

        foreach ($this->matcher->find($incident->need, $location, 15)['matches'] as $match) {
            if ($stations >= $config['stations_per_round']) {
                break;
            }

            $provider = Provider::with('statusSenders')->find($match['id']);
            $phones = $provider && ! in_array($provider->id, $already, true) ? $provider->statusSenders->pluck('phone')->take(3) : collect();

            if ($phones->isEmpty()) {
                continue;
            }

            foreach ($phones as $phone) {
                $sent = $this->sms->send($phone, $this->message($incident));
                IncidentAlert::create(['incident_id' => $incident->id, 'provider_id' => $provider->id, 'phone' => $phone, 'sent' => $sent, 'sent_at' => $sent ? now() : null]);
            }

            $this->log($incident, 'alerted', $provider->id);
            $stations++;
        }

        if ($stations > 0) {
            $incident->forceFill(['last_alert_at' => now()])->save();
        }

        return $stations;
    }

    /** A station's reply: "YES ABC123", "NO ABC123" or "FALSE ABC123". Anything unexpected is ignored without a word. */
    public function respond(string $from, string $answer, string $ref): void
    {
        $phone = PhoneNumber::normalize($from);
        $incident = Incident::where('ref', strtoupper($ref))->where('source', 'public')->first();
        $alert = $phone && $incident ? IncidentAlert::where('incident_id', $incident->id)->where('phone', $phone)->first() : null;

        if (! $alert || $alert->response !== null) {
            return;
        }

        $answer = match (strtolower($answer)) {
            'yes', 'y' => 'yes',
            'no', 'n' => 'no',
            default => 'false',
        };

        $alert->forceFill(['response' => $answer, 'responded_at' => now()])->save();
        $this->log($incident, ['yes' => 'responding', 'no' => 'declined', 'false' => 'false_alarm'][$answer], $alert->provider_id);

        match ($answer) {
            'yes' => $this->tellCaller($incident, $alert),
            'no' => $incident->isActive() ? $this->alertNext($incident) : null,
            'false' => $incident->isActive() ? $this->dispatch->finish($incident, true, null) : null,
        };
    }

    /** Run every minute: if nobody has said yes after a few minutes, text the next nearest. */
    public function escalate(): int
    {
        $count = 0;

        $open = Incident::where('source', 'public')->whereIn('status', ['open', 'dispatched'])
            ->where('created_at', '>=', now()->subHour())
            ->where('last_alert_at', '<=', now()->subMinutes(config('nafasi.alerts.escalate_after_minutes')))
            ->whereDoesntHave('alerts', fn ($q) => $q->where('response', 'yes'))->get();

        foreach ($open as $incident) {
            if ($this->alertNext($incident) > 0) {
                $count++;
            } elseif (! IncidentEvent::where('incident_id', $incident->id)->where('event', 'unanswered')->exists()) {
                $this->log($incident, 'unanswered');
            }
        }

        return $count;
    }

    /** The caller's number is not needed after a day. */
    public function clearCallbackNumbers(): int
    {
        return Incident::whereNotNull('callback_phone')->where('created_at', '<', now()->subHours(config('nafasi.alerts.callback_keep_hours')))
            ->update(['callback_phone' => null]);
    }

    private function tellCaller(Incident $incident, IncidentAlert $alert): void
    {
        $firstYes = IncidentAlert::where('incident_id', $incident->id)->where('response', 'yes')->distinct()->count('provider_id') === 1;

        if ($firstYes && $incident->callback_phone) {
            $provider = $alert->provider;
            $this->sms->send($incident->callback_phone, "Nafasi {$incident->ref}: {$provider->name} says they are responding. Call them on {$provider->phone}. In danger, also call 999 or 922.");
        }
    }

    private function message(Incident $incident): string
    {
        $need = app(NeedCatalogue::class)->get($incident->need)['label'];
        $where = $incident->landmark ?: ($incident->area?->name ?? 'see map');
        $map = $incident->latitude !== null ? ' Map: maps.google.com/?q='.round($incident->latitude, 5).','.round($incident->longitude, 5) : '';
        $clean = fn (string $t, int $n) => mb_substr(preg_replace('/[^\x20-\x7E]/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $t) ?: ''), 0, $n);

        return "NAFASI {$incident->ref}: {$clean($need, 40)} near {$clean($where, 60)}. Call caller {$incident->callback_phone}.{$map} Reply YES {$incident->ref} if you are going, NO {$incident->ref} if not.";
    }

    private function log(Incident $incident, string $event, ?int $providerId = null): void
    {
        IncidentEvent::create(['incident_id' => $incident->id, 'provider_id' => $providerId, 'event' => $event, 'at' => now()]);
    }

    private function ref(): string
    {
        do {
            $ref = collect(range(1, 6))->map(fn () => 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'[random_int(0, 30)])->implode('');
        } while (Incident::where('ref', $ref)->exists());

        return $ref;
    }
}
