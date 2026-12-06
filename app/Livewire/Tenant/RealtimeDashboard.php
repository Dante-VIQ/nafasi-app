<?php

namespace App\Livewire\Tenant;

use Livewire\Component;
use App\Models\InteractionOutcome;
use App\Models\Tenant\Appointment;
use App\Models\Tenant\EmergencyDispatch;
use Illuminate\Support\Facades\DB;

class RealtimeDashboard extends Component
{
    public int $pollInterval = 15000; // 15 seconds

    public array $recentSearches = [];
    public array $recentBookings = [];
    public array $recentDispatches = [];
    public array $recentEscalations = [];

    public function mount(): void
    {
        $this->loadData();
    }

    public function loadData(): void
    {
        $tenantId = tenant()->id;

        // Recent searches (anonymized)
        $this->recentSearches = InteractionOutcome::where('tenant_id', $tenantId)
            ->whereNotNull('anonymized_text')
            ->latest('created_at')
            ->take(10)
            ->get(['id', 'anonymized_text', 'language', 'confidence', 'risk_assessment', 'created_at'])
            ->toArray();

        // Recent bookings
        $this->recentBookings = Appointment::whereDate('created_at', today())
            ->latest('created_at')
            ->take(10)
            ->get(['id', 'patient_name', 'patient_phone', 'scheduled_at', 'status'])
            ->toArray();

        // Recent dispatches
        $this->recentDispatches = EmergencyDispatch::whereDate('created_at', today())
            ->latest('created_at')
            ->take(10)
            ->get(['id', 'emergency_type', 'urgency', 'status', 'created_at'])
            ->toArray();

        // Recent escalations
        $this->recentEscalations = InteractionOutcome::where('tenant_id', $tenantId)
            ->where('escalated', true)
            ->whereNull('escalation_resolved_at')
            ->latest('created_at')
            ->take(5)
            ->get(['id', 'anonymized_text', 'escalation_level', 'created_at'])
            ->toArray();
    }

    public function render()
    {
        return view('livewire.tenant.realtime-dashboard', [
            'pollInterval' => $this->pollInterval,
        ])->layout('layouts.app');
    }
}