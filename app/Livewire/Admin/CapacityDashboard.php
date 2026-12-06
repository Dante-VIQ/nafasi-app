<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Tenant\Facility;
use Illuminate\Support\Facades\DB;

class CapacityDashboard extends Component
{
    public int $pollInterval = 30000; // 30 seconds

    public array $facilities = [];
    public array $congestionSummary = [];
    public array $overloadedFacilities = [];
    public array $availableFacilities = [];
    public int $totalBeds = 0;
    public int $occupiedBeds = 0;

    public function mount(): void
    {
        $this->loadData();
    }

    public function loadData(): void
    {
        // All active facilities
        $this->facilities = Facility::where('is_active', true)
            ->get(['id', 'name', 'facility_type', 'congestion_status', 'routing_priority', 'updated_at'])
            ->toArray();

        // Congestion summary
        $this->congestionSummary = Facility::where('is_active', true)
            ->whereNotNull('congestion_status')
            ->select('congestion_status', DB::raw('count(*) as total'))
            ->groupBy('congestion_status')
            ->pluck('total', 'congestion_status')
            ->toArray();

        // Overloaded: high or at_capacity
        $this->overloadedFacilities = Facility::where('is_active', true)
            ->whereIn('congestion_status', ['high', 'at_capacity'])
            ->get(['id', 'name', 'facility_type', 'congestion_status'])
            ->toArray();

        // Available: low or moderate
        $this->availableFacilities = Facility::where('is_active', true)
            ->whereIn('congestion_status', ['low', 'moderate'])
            ->get(['id', 'name', 'facility_type', 'congestion_status'])
            ->toArray();
    }

    /**
     * Suggest the best facility to route a new patient.
     */
    public function suggestFacility(): ?array
    {
        return Facility::where('is_active', true)
            ->where('registration_status', 'approved')
            ->where('congestion_status', 'low')
            ->orderBy('routing_priority', 'desc')
            ->first()
            ?->toArray();
    }

    public function render()
    {
        return view('livewire.admin.capacity-dashboard', [
            'pollInterval' => $this->pollInterval,
        ])->layout('layouts.app');
    }
}