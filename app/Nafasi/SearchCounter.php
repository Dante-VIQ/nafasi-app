<?php

namespace App\Nafasi;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The only trace a search leaves: a tally per need, area and hour.
 * No session, phone number, text or coordinates.
 */
class SearchCounter
{
    public function record(string $need, Location $location, bool $matched): void
    {
        app(NeedCatalogue::class)->get($need); // reject unknown keys

        $row = [
            'need' => $need,
            'area_id' => $location->area?->id ?? 0,
            'hour' => now()->startOfHour()->format('Y-m-d H:i:s'),
            'matched' => $matched,
        ];

        $this->table()->insertOrIgnore($row + ['total' => 0]);
        $this->table()->where($row)->increment('total');
    }

    /** Where people searched and nothing could help. Small counts are withheld. */
    public function gaps(): Collection
    {
        return $this->table()
            ->where('matched', false)
            ->select('need', 'area_id', DB::raw('SUM(total) as total'))
            ->groupBy('need', 'area_id')
            ->havingRaw('SUM(total) >= ?', [(int) config('nafasi.min_reportable_count')])
            ->orderByDesc('total')
            ->get();
    }

    private function table()
    {
        return DB::connection(config('tenancy.database.central_connection'))->table('nf_search_counts');
    }
}
