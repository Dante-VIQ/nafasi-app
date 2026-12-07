<?php

namespace App\Nafasi;

use Illuminate\Support\Facades\DB;

/**
 * "Did they help?" answers, kept only as daily counts per provider.
 * They never change who is ranked first; they only tell an administrator where to look.
 */
class Outcomes
{
    public const ALL = ['helped', 'not_helped', 'turned_away'];

    /** A provider with this many "turned away" answers in the window is flagged for checking. */
    public const FLAG_AT = 3;

    public const WINDOW_DAYS = 14;

    public function record(int $providerId, string $outcome): void
    {
        $day = now(config('nafasi.timezone'))->toDateString();

        DB::table('nf_outcomes')->upsert([['provider_id' => $providerId, 'day' => $day, 'outcome' => $outcome, 'total' => 1]],
            ['provider_id', 'day', 'outcome'], ['total' => DB::raw('total + 1')]);
    }

    /** @return array<int, array<string,int>> provider id => outcome => count, for the recent window */
    public function recent(): array
    {
        $since = now(config('nafasi.timezone'))->subDays(self::WINDOW_DAYS)->toDateString();
        $out = [];

        foreach (DB::table('nf_outcomes')->where('day', '>=', $since)->get() as $row) {
            $out[$row->provider_id][$row->outcome] = ($out[$row->provider_id][$row->outcome] ?? 0) + $row->total;
        }

        return $out;
    }
}
