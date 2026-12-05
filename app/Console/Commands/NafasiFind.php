<?php

namespace App\Console\Commands;

use App\Nafasi\Location;
use App\Nafasi\Matcher;
use App\Nafasi\Models\Area;
use App\Nafasi\NeedCatalogue;
use Illuminate\Console\Command;

class NafasiFind extends Command
{
    protected $signature = 'nafasi:find {need? : e.g. health.birth} {--area=} {--lat=} {--lng=}';

    protected $description = 'Try a search from the terminal (not counted)';

    public function handle(NeedCatalogue $catalogue, Matcher $matcher): int
    {
        $need = $this->argument('need');

        if (! $need || ! isset($catalogue->all()[$need])) {
            $this->table(['Need', 'Button'], collect($catalogue->all())->map(fn ($n, $k) => [$k, $n['label']])->values()->all());

            return $need ? self::FAILURE : self::SUCCESS;
        }

        if (is_numeric($this->option('lat')) && is_numeric($this->option('lng'))) {
            $location = Location::at((float) $this->option('lat'), (float) $this->option('lng'));
        } elseif ($area = Area::where('name', $this->option('area'))->first()) {
            $location = Location::inArea($area);
        } else {
            $this->error('Give --area=<known area name> or both --lat and --lng.');

            return self::FAILURE;
        }

        $result = $matcher->find($need, $location);

        foreach ($result['lines'] as $line) {
            $prefix = $line['when'] === 'always' ? 'CALL' : 'If in danger, call';
            $this->line("{$prefix} {$line['number']} ({$line['label']})".($line['verified'] ? '' : ' [not yet verified]'));
        }

        if ($result['matches'] === []) {
            $this->warn('No listed provider can help from here.');

            return self::SUCCESS;
        }

        if ($result['widened']) {
            $this->warn('Nothing close by. Showing providers further away.');
        }

        $this->table(['Provider', 'Phone', 'km', 'Status', 'Note'], array_map(fn ($m) => [
            $m['name'], $m['phone'], $m['distance_km'], $m['status'],
            trim(($m['covers_area'] ? 'covers area ' : '').($m['instead_of'] ? "instead of {$m['instead_of']}" : '')),
        ], $result['matches']));

        return self::SUCCESS;
    }
}
