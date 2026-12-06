<?php

namespace App\Livewire\Tenant;

use Livewire\Component;
use App\Models\InteractionOutcome;
use App\Models\Tenant\Appointment;
use App\Models\Tenant\EmergencyDispatch;
use App\Models\Tenant\Facility;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TenantOverview extends Component
{
    public int $pollInterval = 30000; // 30 seconds

    // Stats
    public int $totalFacilities = 0;
    public int $activeFacilities = 0;
    public int $totalUsers = 0;
    public int $bookingsToday = 0;
    public int $dispatchesToday = 0;
    public int $searchesToday = 0;
    public int $criticalCasesToday = 0;

    // Recent activity
    public array $recentBookings = [];
    public array $recentSearches = [];
    public array $recentDispatches = [];

    // Facility congestion summary
    public array $congestionSummary = [];

    public function mount(): void
    {
        $this->loadStats();
        $this->loadRecentActivity();
        $this->loadCongestionSummary();
    }

    public function loadStats(): void
    {
        $tenantId = tenant()->id;

        $this->totalFacilities = Facility::count();
        $this->activeFacilities = Facility::where('is_active', true)->count();
        $this->totalUsers = User::count();

        $this->bookingsToday = Appointment::whereDate('created_at', today())->count();
        $this->dispatchesToday = EmergencyDispatch::whereDate('created_at', today())->count();
        $this->searchesToday = InteractionOutcome::where('tenant_id', $tenantId)
            ->whereDate('created_at', today())
            ->count();
        $this->criticalCasesToday = InteractionOutcome::where('tenant_id', $tenantId)
            ->whereDate('created_at', today())
            ->whereJsonContains('risk_assessment->level', 'critical')
            ->count();
    }

    public function loadRecentActivity(): void
    {
        $tenantId = tenant()->id;

        $this->recentBookings = Appointment::latest('created_at')
            ->take(5)
            ->get(['id', 'patient_name', 'scheduled_at', 'status'])
            ->toArray();

        $this->recentSearches = InteractionOutcome::where('tenant_id', $tenantId)
            ->latest('created_at')
            ->take(8)
            ->get(['id', 'anonymized_text', 'confidence', 'risk_assessment', 'created_at'])
            ->toArray();

        $this->recentDispatches = EmergencyDispatch::latest('created_at')
            ->take(5)
            ->get(['id', 'emergency_type', 'urgency', 'status', 'created_at'])
            ->toArray();
    }

    public function loadCongestionSummary(): void
    {
        $this->congestionSummary = Facility::whereNotNull('congestion_status')
            ->select('congestion_status', DB::raw('count(*) as total'))
            ->groupBy('congestion_status')
            ->pluck('total', 'congestion_status')
            ->toArray();
    }

    public function render()
    {
        return view('livewire.tenant.tenant-overview', [
            'pollInterval' => $this->pollInterval,
        ])->layout('layouts.app');
    }
}