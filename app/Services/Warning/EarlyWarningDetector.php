<?php
// app/Services/Warning/EarlyWarningDetector.php

namespace App\Services\Warning;

use App\Models\EarlyWarning;
use App\Models\InteractionOutcome;
use App\Models\Tenant\Facility;
use Illuminate\Support\Facades\DB;

class EarlyWarningDetector
{
    /**
     * Detect all types of early warnings.
     */
    public function detectAll(): array
    {
        $warnings = [];

        $warnings = array_merge($warnings, $this->detectFacilityOverload());
        $warnings = array_merge($warnings, $this->detectUnusualSpike());
        $warnings = array_merge($warnings, $this->detectCriticalSurge());

        return $warnings;
    }

    /**
     * Detect facilities at capacity or overloaded.
     */
    protected function detectFacilityOverload(): array
    {
        $warnings = [];

        $overloaded = Facility::where('is_active', true)
            ->whereIn('congestion_status', ['high', 'at_capacity'])
            ->get();

        foreach ($overloaded as $facility) {
            // Check if an active warning already exists
            $exists = EarlyWarning::where('tenant_id', tenant()?->id)
                ->where('warning_type', 'facility_overload')
                ->where('is_active', true)
                ->whereJsonContains('data->facility_id', $facility->id)
                ->exists();

            if (!$exists) {
                $warnings[] = EarlyWarning::create([
                    'tenant_id'    => tenant()?->id,
                    'warning_type' => 'facility_overload',
                    'severity'     => $facility->congestion_status === 'at_capacity' ? 'critical' : 'high',
                    'description'  => "{$facility->name} is {$facility->congestion_status}",
                    'data'         => ['facility_id' => $facility->id],
                ]);
            }
        }

        return $warnings;
    }

    /**
     * Detect unusual spike in interactions.
     */
    protected function detectUnusualSpike(): array
    {
        $warnings = [];

        // Compare today's interactions with 7-day average
        $today = InteractionOutcome::whereDate('created_at', today())->count();
        $avg = InteractionOutcome::whereBetween('created_at', [now()->subDays(7), now()->subDay()])
            ->count() / 7;

        if ($avg > 0 && $today > $avg * 2) {
            $warnings[] = EarlyWarning::create([
                'tenant_id'    => tenant()?->id,
                'warning_type' => 'unusual_spike',
                'severity'     => 'medium',
                'description'  => "Interaction volume doubled compared to 7-day average ({$today} vs {$avg})",
                'data'         => ['today' => $today, 'average' => $avg],
            ]);
        }

        return $warnings;
    }

    /**
     * Detect surge in critical cases.
     */
    protected function detectCriticalSurge(): array
    {
        $warnings = [];

        $criticalToday = InteractionOutcome::whereDate('created_at', today())
            ->whereJsonContains('risk_assessment->level', 'critical')
            ->count();

        if ($criticalToday >= 5) {
            $warnings[] = EarlyWarning::create([
                'tenant_id'    => tenant()?->id,
                'warning_type' => 'critical_surge',
                'severity'     => 'critical',
                'description'  => "{$criticalToday} critical cases detected today",
                'data'         => ['critical_count' => $criticalToday],
            ]);
        }

        return $warnings;
    }
}