<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Tenant\EmergencyDispatch;
use App\Models\Tenant\CommunityResponder;
use App\Models\Tenant\MotorbikeRider;
use App\Models\Tenant\Facility;
use App\Models\InteractionOutcome;

class IncidentCommand extends Component
{
    public int $pollInterval = 10000; // 10 seconds

    // Critical counts
    public int $activeDispatches = 0;
    public int $criticalInteractions = 0;
    public int $availableResponders = 0;
    public int $availableRiders = 0;
    public int $facilitiesAtCapacity = 0;

    // Data arrays
    public array $dispatches = [];
    public array $responders = [];
    public array $riders = [];
    public array $facilities = [];
    public array $recentCritical = [];

    public function mount(): void
    {
        $this->loadData();
    }

    public function loadData(): void
    {
        // Active dispatches
        $this->dispatches = EmergencyDispatch::whereIn('status', [
            'dispatched', 'responder_en_route', 'at_patient', 'en_route_facility'
        ])
            ->latest()
            ->get()
            ->toArray();
        $this->activeDispatches = count($this->dispatches);

        // Critical interactions in last 24 hours
        $this->criticalInteractions = InteractionOutcome::where('created_at', '>=', now()->subDay())
            ->whereJsonContains('risk_assessment->level', 'critical')
            ->count();

        // Available responders
        $this->responders = CommunityResponder::where('status', 'available')
            ->where('is_active', true)
            ->get(['id', 'name', 'qualification', 'capabilities'])
            ->toArray();
        $this->availableResponders = count($this->responders);

        // Available riders
        $this->riders = MotorbikeRider::where('status', 'available')
            ->where('is_active', true)
            ->get(['id', 'name', 'motorbike_registration'])
            ->toArray();
        $this->availableRiders = count($this->riders);

        // Facilities at capacity
        $this->facilities = Facility::where('is_active', true)
            ->get(['id', 'name', 'congestion_status', 'facility_type'])
            ->toArray();
        $this->facilitiesAtCapacity = Facility::where('congestion_status', 'at_capacity')->count();

        // Recent critical interactions
        $this->recentCritical = InteractionOutcome::where('created_at', '>=', now()->subDay())
            ->whereJsonContains('risk_assessment->level', 'critical')
            ->latest()
            ->take(10)
            ->get(['id', 'anonymized_text', 'risk_assessment', 'created_at'])
            ->toArray();
    }

    public function render()
    {
        return view('livewire.admin.incident-command', [
            'pollInterval' => $this->pollInterval,
        ])->layout('layouts.app');
    }
}