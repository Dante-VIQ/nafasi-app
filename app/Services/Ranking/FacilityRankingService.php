<?php
// app/Services/Ranking/FacilityRankingService.php

namespace App\Services\Ranking;

use App\Models\FeedbackRating;
use App\Models\Tenant\Facility;
use App\Models\Tenant\EmergencyDispatch;
use Illuminate\Support\Facades\DB;

class FacilityRankingService
{
    /**
     * Calculate a composite score for a facility (0-100).
     */
    public function calculateScore(int $facilityId): array
    {
        $facility = Facility::findOrFail($facilityId);

        // 1. Patient ratings (0-40 points)
        $avgRating = FeedbackRating::where('rating_type', 'facility')
            ->where('target_id', $facilityId)
            ->avg('rating') ?? 0;
        $ratingScore = ($avgRating / 5) * 40;

        // 2. Response time (0-30 points)
        $avgResponse = EmergencyDispatch::where('facility_id', $facilityId)
            ->whereNotNull('responder_reached_patient_at')
            ->whereNotNull('dispatched_at')
            ->avg(DB::raw('TIMESTAMPDIFF(MINUTE, dispatched_at, responder_reached_patient_at)'));
        $responseScore = $this->scoreResponseTime($avgResponse);

        // 3. Congestion (0-20 points)
        $congestionScore = match ($facility->congestion_status) {
            'low'         => 20,
            'moderate'    => 12,
            'high'        => 5,
            'at_capacity' => 0,
            default       => 10,
        };

        // 4. Verification & activity (0-10 points)
        $activityScore = 0;
        if ($facility->is_verified) $activityScore += 5;
        if ($facility->is_active) $activityScore += 5;

        $total = round($ratingScore + $responseScore + $congestionScore + $activityScore, 1);

        return [
            'facility_id'     => $facilityId,
            'name'            => $facility->name,
            'avg_rating'      => round($avgRating, 1),
            'rating_score'    => round($ratingScore, 1),
            'response_score'  => $responseScore,
            'congestion_score' => $congestionScore,
            'activity_score'  => $activityScore,
            'total_score'     => $total,
        ];
    }

    /**
     * Score response time (faster = higher score).
     */
    protected function scoreResponseTime(?float $avgMinutes): int
    {
        if ($avgMinutes === null) return 15; // neutral if no data

        return match (true) {
            $avgMinutes <= 10 => 30,
            $avgMinutes <= 20 => 25,
            $avgMinutes <= 30 => 20,
            $avgMinutes <= 45 => 10,
            default           => 5,
        };
    }

    /**
     * Rank all active facilities in the current tenant.
     */
    public function rankAll(): array
    {
        $facilities = Facility::where('is_active', true)
            ->where('registration_status', 'approved')
            ->get();

        $rankings = $facilities
            ->map(fn($facility) => $this->calculateScore($facility->id))
            ->sortByDesc('total_score')
            ->values()
            ->toArray();

        return $rankings;
    }

    /**
     * Get the top N facilities for routing.
     */
    public function topFacilities(int $limit = 5): array
    {
        return array_slice($this->rankAll(), 0, $limit);
    }
}
