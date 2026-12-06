<?php

namespace App\Console\Commands;

use App\Services\Surge\SurgePredictor;
use Illuminate\Console\Command;

class GenerateSurgeAlerts extends Command
{
    protected $signature = 'surge:generate';
    protected $description = 'Generate predictive surge alerts for all active tenants';

    public function handle(): int
    {
        $predictor = new SurgePredictor();
        $alerts = $predictor->generatePredictions();

        $this->info("Generated " . count($alerts) . " surge alerts.");
        foreach ($alerts as $alert) {
            $this->info("  - {$alert->tenant_id}: {$alert->alert_type} ({$alert->risk_level})");
        }

        return self::SUCCESS;
    }
}