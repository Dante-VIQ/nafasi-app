<?php

namespace App\Livewire\Coordinator;

use Livewire\Component;
use App\Models\Tenant\EmergencyDispatch;
use App\Models\Tenant\CommunityResponder;
use App\Models\Tenant\MotorbikeRider;
use App\Models\Tenant\Facility;

class DispatchCenter extends Component
{
    public int $pollInterval = 10000; // 10 seconds

    public array $activeDispatches = [];
    public array $availableResponders = [];
    public array $availableRiders = [];
    public array $facilities = [];

    public function mount(): void
    {
        $this->loadData();
    }

    public function loadData(): void
    {
        $this->activeDispatches = EmergencyDispatch::whereIn('status', [
            'dispatched', 'responder_en_route', 'at_patient', 'en_route_facility'
        ])
            ->with(['responder', 'rider', 'facility'])
            ->latest()
            ->get()
            ->toArray();

        $this->availableResponders = CommunityResponder::where('status', 'available')
            ->where('is_active', true)
            ->get(['id', 'name', 'qualification', 'capabilities'])
            ->toArray();

        $this->availableRiders = MotorbikeRider::where('status', 'available')
            ->where('is_active', true)
            ->get(['id', 'name', 'motorbike_registration'])
            ->toArray();

        $this->facilities = Facility::where('is_active', true)
            ->where('registration_status', 'approved')
            ->get(['id', 'name', 'congestion_status', 'emergency_phone'])
            ->toArray();
    }

    public function render()
    {
        return view('livewire.coordinator.dispatch-center', [
            'pollInterval' => $this->pollInterval,
        ])->layout('layouts.app');
    }
}