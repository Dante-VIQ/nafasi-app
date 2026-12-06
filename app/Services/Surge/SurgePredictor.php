<?php
// app/Services/Surge/SurgePredictor.php

namespace App\Services\Surge;

use App\Models\InteractionOutcome;
use App\Models\SurgeAlert;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SurgePredictor
{
    /**
     * Generate surge predictions for all active tenants.
     */
    public function generatePredictions(): array
    {
        $alerts = [];

        foreach (Tenant::where('status', 'active')->get() as $tenant) {
            $alerts = array_merge($alerts, $this->predictForTenant($tenant));
        }

        return $alerts;
    }

    /**
     * Predict surges for a specific tenant based on historical patterns.
     */
    protected function predictForTenant($tenant): array
    {
        $alerts = [];
        $currentMonth = now()->month;

        // 1. Malaria season (March-May, October-November in East Africa)
        if (in_array($currentMonth, [3, 4, 5, 10, 11])) {
            $alerts[] = $this->createAlert($tenant->id, 'malaria_season', 'high',
                'Malaria cases historically surge during this period.',
                'Stock malaria rapid tests. Train CHWs on recognition. Distribute bed nets.');
        }

        // 2. Flood risk (April-May, November)
        if (in_array($currentMonth, [4, 5, 11])) {
            $alerts[] = $this->createAlert($tenant->id, 'flood_risk', 'medium',
                'Heavy rains are expected. Flooding may increase accident and waterborne disease cases.',
                'Identify evacuation routes. Pre-position emergency supplies.');
        }

        // 3. Weekend surge (based on historical data)
        $weekendSurge = $this->detectWeekendSurge($tenant->id);
        if ($weekendSurge) {
            $alerts[] = $this->createAlert($tenant->id, 'weekend_surge', 'medium',
                'Historical data shows a consistent spike in emergency requests on weekends.',
                'Ensure additional staff coverage for Saturday and Sunday.');
        }

        return $alerts;
    }

    /**
     * Check if the tenant has a pattern of weekend surges.
     */
    protected function detectWeekendSurge(string $tenantId): bool
    {
        $weekendCount = InteractionOutcome::where('tenant_id', $tenantId)
            ->whereIn(DB::raw('DAYOFWEEK(created_at)'), [1, 7]) // Sunday, Saturday
            ->count();

        $weekdayCount = InteractionOutcome::where('tenant_id', $tenantId)
            ->whereNotIn(DB::raw('DAYOFWEEK(created_at)'), [1, 7])
            ->count();

        if ($weekdayCount === 0) return false;

        // If weekend volume is > 70% of weekday volume, flag it
        return ($weekendCount / $weekdayCount) > 0.7;
    }

    /**
     * Create or update a surge alert.
     */
    protected function createAlert(string $tenantId, string $type, string $risk, string $message, string $actions): SurgeAlert
    {
        return SurgeAlert::updateOrCreate(
            [
                'tenant_id'  => $tenantId,
                'alert_type' => $type,
                'is_active'  => true,
            ],
            [
                'risk_level'          => $risk,
                'message'             => $message,
                'recommended_actions' => $actions,
                'expected_start_date' => now()->toDateString(),
                'expected_end_date'   => now()->addWeeks(4)->toDateString(),
            ]
        );
    }
}