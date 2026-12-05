<?php

namespace App\Console\Commands;

use App\Nafasi\CsvImporter;
use Illuminate\Console\Command;
use RuntimeException;

class NafasiImport extends Command
{
    protected $signature = 'nafasi:import {kind : areas or providers} {file}';

    protected $description = 'Import areas or providers from a CSV file';

    public function handle(CsvImporter $importer): int
    {
        $kind = $this->argument('kind');

        if (! in_array($kind, ['areas', 'providers'], true)) {
            $this->error('Kind must be "areas" or "providers".');

            return self::FAILURE;
        }

        try {
            $count = $importer->{$kind}($this->argument('file'));
        } catch (RuntimeException $e) {
            $this->error($e->getMessage().' Nothing was imported.');

            return self::FAILURE;
        }

        $this->info("Imported {$count} {$kind}.");

        return self::SUCCESS;
    }
}
