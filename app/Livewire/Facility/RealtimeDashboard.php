<?php

namespace App\Livewire\Facility;

use Livewire\Component;
use App\Models\Tenant\Appointment;
use App\Models\Tenant\EmergencyDispatch;
use App\Models\Tenant\Facility;

class RealtimeDashboard extends Component
{
    public int $pollInterval = 10000; // 10 seconds

    public array $facility = [];
    public array $todayBookings = [];
    public array $pendingBookings = [];
    public array $activeDispatches = [];
    public string $congestionStatus = 'unknown';
    public int $totalPatientsToday = 0;

    public function mount(): void
    {
        $this->loadData();
    }

    public function loadData(): void
    {
        $facility = Facility::findOrFail(auth()->user()->facility_id);
        $this->facility = $facility->toArray();
        $this->congestionStatus = $facility->congestion_status ?? 'unknown';
        $this->totalPatientsToday = Appointment::where('facility_id', $facility->id)
            ->whereDate('created_at', today())
            ->count();

        $this->todayBookings = Appointment::where('facility_id', $facility->id)
            ->whereDate('scheduled_at', today())
            ->orderBy('scheduled_at')
            ->get()
            ->toArray();

        $this->pendingBookings = Appointment::where('facility_id', $facility->id)
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get()
            ->toArray();

        $this->activeDispatches = EmergencyDispatch::where('facility_id', $facility->id)
            ->whereIn('status', ['dispatched', 'responder_en_route', 'at_patient'])
            ->get()
            ->toArray();
    }

    public function updateCongestion(string $status): void
    {
        $facility = Facility::findOrFail(auth()->user()->facility_id);
        $facility->update([
            'congestion_status' => $status,
            'congestion_updated_at' => now(),
        ]);
        $this->loadData();
    }

    public function render()
    {
        return view('livewire.facility.realtime-dashboard')->layout('layouts.app');
    }
}