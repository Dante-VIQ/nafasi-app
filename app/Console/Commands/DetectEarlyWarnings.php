<?php

namespace App\Console\Commands;

use App\Services\Warning\EarlyWarningDetector;
use Illuminate\Console\Command;

class DetectEarlyWarnings extends Command
{
    protected $signature = 'warnings:detect';
    protected $description = 'Detect early warnings across all tenants';

    public function handle(): int
    {
        $detector = new EarlyWarningDetector();
        $warnings = $detector->detectAll();

        $this->info("Detected " . count($warnings) . " warning(s).");
        foreach ($warnings as $warning) {
            $this->info("  - {$warning->warning_type} ({$warning->severity})");
        }

        return self::SUCCESS;
    }
}