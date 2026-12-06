<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Tenant;
use App\Models\InteractionOutcome;
use App\Models\Tenant\Appointment;
use App\Models\Tenant\EmergencyDispatch;
use App\Models\Tenant\Facility;
use Illuminate\Support\Facades\DB;

class CountyLeaderboard extends Component
{
    public int $days = 30;
    public array $counties = [];

    public function mount(): void
    {
        $this->loadLeaderboard();
    }

    public function updatedDays(): void
    {
        $this->loadLeaderboard();
    }

    public function loadLeaderboard(): void
    {
        $startDate = now()->subDays($this->days);
        $tenants = Tenant::where('status', 'active')->get();

        foreach ($tenants as $tenant) {
            tenancy()->initialize($tenant);

            // Stats for this tenant
            $interactions = InteractionOutcome::where('tenant_id', $tenant->id)
                ->where('created_at', '>=', $startDate);

            $totalInteractions = $interactions->count();
            $verified = (clone $interactions)->whereNotNull('was_correct');
            $correct = (clone $verified)->where('was_correct', true)->count();
            $totalVerified = $verified->count();

            $aiAccuracy = $totalVerified > 0 ? round(($correct / $totalVerified) * 100, 1) : 0;

            $facilities = Facility::where('is_active', true)->count();
            $activeFacilities = Facility::where('is_active', true)->count();

            $bookings = Appointment::where('created_at', '>=', $startDate)->count();
            $dispatches = EmergencyDispatch::where('created_at', '>=', $startDate)->count();

            // Response time average (from dispatches)
            $avgResponseTime = EmergencyDispatch::where('created_at', '>=', $startDate)
                ->whereNotNull('dispatched_at')
                ->whereNotNull('responder_reached_patient_at')
                ->avg(DB::raw('TIMESTAMPDIFF(MINUTE, dispatched_at, responder_reached_patient_at)'));

            // Calculate overall score (0-100)
            $score = $this->calculateScore(
                $totalInteractions,
                $aiAccuracy,
                $bookings,
                $dispatches,
                $avgResponseTime
            );

            $this->counties[] = [
                'tenant_id'        => $tenant->id,
                'name'             => $tenant->name,
                'total_interactions' => $totalInteractions,
                'ai_accuracy'      => $aiAccuracy,
                'facilities'       => $activeFacilities,
                'bookings'         => $bookings,
                'dispatches'       => $dispatches,
                'avg_response_time' => $avgResponseTime ? round($avgResponseTime, 1) : null,
                'score'            => $score,
            ];

            tenancy()->end();
        }

        // Sort by score descending
        usort($this->counties, fn($a, $b) => $b['score'] <=> $a['score']);
    }

    /**
     * Calculate a composite performance score.
     */
    protected function calculateScore(
        int $interactions,
        float $accuracy,
        int $bookings,
        int $dispatches,
        ?float $avgResponseTime
    ): int {
        $score = 0;

        // Volume (max 30 points)
        $score += min(30, $interactions * 0.5);

        // AI accuracy (max 30 points)
        $score += min(30, $accuracy * 0.3);

        // Bookings (max 20 points)
        $score += min(20, $bookings * 0.2);

        // Dispatches (max 20 points)
        $score += min(20, $dispatches * 0.5);

        // Response time bonus (faster = more points)
        if ($avgResponseTime !== null) {
            if ($avgResponseTime <= 10) $score += 10;
            elseif ($avgResponseTime <= 20) $score += 8;
            elseif ($avgResponseTime <= 30) $score += 5;
            else $score += 2;
        }

        return min(100, (int) $score);
    }

    public function render()
    {
        return view('livewire.admin.county-leaderboard')->layout('layouts.app');
    }
}