<?php
// app/Services/Forensics/TimelineService.php

namespace App\Services\Forensics;

use App\Models\InteractionOutcome;
use App\Models\PatientJourney;
use App\Models\AuditLog;
use App\Models\HelplineNotification;
use App\Models\Tenant\EmergencyDispatch;
use App\Models\Tenant\Appointment;
use App\Models\Tenant\Referral;

class TimelineService
{
    /**
     * Build a complete timeline for a session.
     */
    public function buildSessionTimeline(string $sessionId): array
    {
        $events = [];

        // Add interaction outcomes
        $outcomes = InteractionOutcome::where('session_id', $sessionId)
            ->get()
            ->map(fn($o) => [
                'timestamp' => $o->created_at,
                'type'      => 'interaction',
                'title'     => 'Search performed',
                'details'   => $o->anonymized_text,
                'metadata'  => [
                    'language'   => $o->language,
                    'confidence' => $o->confidence,
                    'risk'       => $o->risk_assessment['level'] ?? null,
                    'decision'   => $o->decision['action'] ?? null,
                ],
            ]);

        // Add patient journey stages
        $journeys = PatientJourney::where('session_id', $sessionId)
            ->get()
            ->map(fn($j) => [
                'timestamp' => $j->occurred_at,
                'type'      => 'journey',
                'title'     => ucfirst(str_replace('_', ' ', $j->stage)),
                'details'   => $j->metadata['text'] ?? null,
                'metadata'  => $j->metadata,
            ]);

        // Add appointments
        $appointments = Appointment::where('nafasi_session_id', $sessionId)
            ->get()
            ->map(fn($a) => [
                'timestamp' => $a->created_at,
                'type'      => 'booking',
                'title'     => 'Appointment booked',
                'details'   => "Facility ID: {$a->facility_id}",
                'metadata'  => ['status' => $a->status, 'scheduled_at' => $a->scheduled_at],
            ]);

        // Add dispatches
        $dispatches = EmergencyDispatch::where('patient_session_id', $sessionId)
            ->get()
            ->map(fn($d) => [
                'timestamp' => $d->created_at,
                'type'      => 'dispatch',
                'title'     => 'Emergency dispatched',
                'details'   => ucfirst(str_replace('_', ' ', $d->emergency_type)),
                'metadata'  => ['status' => $d->status, 'urgency' => $d->urgency],
            ]);

        $events = array_merge(
            $outcomes->toArray(),
            $journeys->toArray(),
            $appointments->toArray(),
            $dispatches->toArray()
        );

        // Sort by timestamp
        usort($events, fn($a, $b) => $a['timestamp'] <=> $b['timestamp']);

        return $events;
    }

    /**
     * Build a timeline for a specific emergency dispatch.
     */
    public function buildDispatchTimeline(int $dispatchId): array
    {
        $dispatch = EmergencyDispatch::findOrFail($dispatchId);
        $events = [];

        $events[] = [
            'timestamp' => $dispatch->created_at,
            'type'      => 'dispatch_created',
            'title'     => 'Dispatch created',
            'details'   => ucfirst(str_replace('_', ' ', $dispatch->emergency_type)),
        ];

        if ($dispatch->dispatched_at) {
            $events[] = [
                'timestamp' => $dispatch->dispatched_at,
                'type'      => 'dispatched',
                'title'     => 'Responder dispatched',
                'details'   => 'Responder and rider assigned',
            ];
        }

        if ($dispatch->responder_reached_patient_at) {
            $events[] = [
                'timestamp' => $dispatch->responder_reached_patient_at,
                'type'      => 'responder_arrived',
                'title'     => 'Responder reached patient',
                'details'   => 'Medical assessment started',
            ];
        }

        if ($dispatch->patient_reached_facility_at) {
            $events[] = [
                'timestamp' => $dispatch->patient_reached_facility_at,
                'type'      => 'facility_arrived',
                'title'     => 'Patient reached facility',
                'details'   => 'Handover complete',
            ];
        }

        if ($dispatch->resolved_at) {
            $events[] = [
                'timestamp' => $dispatch->resolved_at,
                'type'      => 'resolved',
                'title'     => 'Case resolved',
                'details'   => $dispatch->outcome ?? 'Outcome recorded',
            ];
        }

        return $events;
    }
}