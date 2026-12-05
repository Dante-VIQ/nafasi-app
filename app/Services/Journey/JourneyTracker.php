<?php
// app/Services/Journey/JourneyTracker.php

namespace App\Services\Journey;

use App\Models\PatientJourney;

class JourneyTracker
{
    /**
     * Record a stage in the patient journey.
     */
    public function track(
        string $stage,
        ?string $sessionId = null,
        ?int $facilityId = null,
        ?int $interactionOutcomeId = null,
        array $metadata = []
    ): PatientJourney {
        return PatientJourney::create([
            'tenant_id'              => tenant()?->id,
            'session_id'             => $sessionId ?? session()->getId(),
            'stage'                  => $stage,
            'facility_id'            => $facilityId,
            'interaction_outcome_id' => $interactionOutcomeId,
            'metadata'               => $metadata,
        ]);
    }

    /**
     * Get all stages for a session.
     */
    public function getJourney(string $sessionId): array
    {
        return PatientJourney::where('session_id', $sessionId)
            ->orderBy('occurred_at')
            ->get()
            ->toArray();
    }

    /**
     * Get the current stage for a session.
     */
    public function currentStage(string $sessionId): ?string
    {
        return PatientJourney::where('session_id', $sessionId)
            ->latest('occurred_at')
            ->first()
            ?->stage;
    }
}