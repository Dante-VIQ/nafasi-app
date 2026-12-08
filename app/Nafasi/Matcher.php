<?php

namespace App\Nafasi;

use App\Nafasi\Models\Provider;
use App\Nafasi\Models\StatusUpdate;
use Illuminate\Support\Collection;

/**
 * Deterministic matching: the same need, place, time and provider data
 * always give the same answer.
 */
class Matcher
{
    public function __construct(private NeedCatalogue $catalogue) {}

    /**
     * @return array{need: string, lines: array, matches: list<array>, widened: bool}
     */
    public function find(string $needKey, Location $location, ?int $limit = null): array
    {
        $need = $this->catalogue->get($needKey);
        $now = now();

        $capable = Provider::query()
            ->where('is_active', true)
            ->whereNotNull('verified_on')
            ->with(['latestStatus', 'coverageAreas'])
            ->get()
            ->filter(fn (Provider $p) => array_intersect($need['requires_any'], $p->capabilities ?? []) !== []
                && ! in_array($needKey, $p->does_not_handle ?? [], true)
                // A fresh "available" or "busy" report beats the listed hours.
                && ($p->mayBeOpen($now) || in_array($p->freshStatus($now), [StatusUpdate::AVAILABLE, StatusUpdate::BUSY], true)
                    || $p->freshStatus($now) === StatusUpdate::CANNOT_RECEIVE))
            ->map(fn (Provider $p) => [
                'provider' => $p,
                'distance' => Location::distanceKm($location->latitude, $location->longitude, $p->latitude, $p->longitude),
                'status' => $p->freshStatus($now),
                'covers' => $need['coverage_first'] && $location->area
                    && $p->coverageAreas->contains('id', $location->area->id),
                'instead_of' => null,
            ])
            ->keyBy(fn (array $c) => $c['provider']->id);

        $open = $capable->reject(fn (array $c) => $c['status'] === StatusUpdate::CANNOT_RECEIVE);

        $widened = false;
        $found = $this->within($open, config('nafasi.radius_km'));
        $found = $this->addOverflow($found, $capable, $open);

        if ($found->isEmpty()) {
            $found = $this->within($open, config('nafasi.wide_radius_km'));
            $found = $this->addOverflow($found, $capable, $open, config('nafasi.wide_radius_km'));
            $widened = $found->isNotEmpty();
        }

        $matches = $found
            ->sort(fn (array $a, array $b) => $this->rank($a, $need) <=> $this->rank($b, $need))
            ->take($limit ?? config('nafasi.max_results'))
            ->map(fn (array $c) => $this->present($c, $need))
            ->values()
            ->all();

        return [
            'need' => $needKey,
            'lines' => $this->catalogue->lines($needKey, $location->area?->county, $matches === []),
            'matches' => $matches,
            'widened' => $widened,
        ];
    }

    /** A post responsible for the area stays in, however far away it is. */
    private function within(Collection $candidates, float $radius): Collection
    {
        return $candidates->filter(fn (array $c) => $c['covers'] || $c['distance'] <= $radius);
    }

    /** When a nearby provider cannot receive, bring in the one it points to. */
    private function addOverflow(Collection $found, Collection $capable, Collection $open, ?float $radius = null): Collection
    {
        $radius ??= config('nafasi.radius_km');

        foreach ($capable as $closed) {
            if ($closed['status'] !== StatusUpdate::CANNOT_RECEIVE
                || ! ($closed['covers'] || $closed['distance'] <= $radius)) {
                continue;
            }

            // The overflow may be full too: follow the chain, guarding against loops.
            $overflowId = $closed['provider']->overflow_provider_id;
            $seen = [];

            while ($capable->has($overflowId) && ! $open->has($overflowId) && ! isset($seen[$overflowId])) {
                $seen[$overflowId] = true;
                $overflowId = $capable->get($overflowId)['provider']->overflow_provider_id;
            }

            if (! $open->has($overflowId)) {
                continue;
            }

            $entry = $open->get($overflowId);
            $entry['instead_of'] = $closed['provider']->name;
            $found->put($overflowId, $entry);
        }

        return $found;
    }

    private function rank(array $c, array $need): array
    {
        $availability = match ($c['status']) {
            StatusUpdate::AVAILABLE => 0,
            null => 1,
            default => 2,
        };

        return [
            $c['covers'] ? 0 : 1,
            $need['nearest_first'] ? 0 : $availability,
            $c['distance'],
            $c['provider']->id,
        ];
    }

    private function present(array $c, array $need): array
    {
        $p = $c['provider'];

        return [
            'id' => $p->id,
            'code' => $p->code,
            'name' => $p->name,
            'phone' => $p->phone,
            'landmark' => $p->landmark,
            'latitude' => $p->latitude,
            'longitude' => $p->longitude,
            'distance_km' => round($c['distance'], 1), // straight line
            'status' => $c['status'] ?? 'unconfirmed',
            'status_reported_at' => $c['status'] ? $p->latestStatus->reported_at->toIso8601String() : null,
            'covers_area' => $c['covers'],
            'instead_of' => $c['instead_of'],
            'can' => array_values(array_intersect(array_merge($need['requires_any'], $need['also_show']), $p->capabilities)),
            'payment' => $p->payment ?? [],
            'verified_on' => $p->verified_on->toDateString(),
        ];
    }
}
