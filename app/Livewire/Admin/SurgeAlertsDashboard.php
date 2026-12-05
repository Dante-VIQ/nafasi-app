<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\SurgeAlert;

class SurgeAlertsDashboard extends Component
{
    public array $alerts = [];

    public function mount(): void
    {
        $this->loadAlerts();
    }

    public function loadAlerts(): void
    {
        $this->alerts = SurgeAlert::where('is_active', true)
            ->orderBy('risk_level')
            ->get()
            ->toArray();
    }

    public function dismiss(int $alertId): void
    {
        SurgeAlert::findOrFail($alertId)->update(['is_active' => false]);
        $this->loadAlerts();
        session()->flash('message', 'Alert dismissed.');
    }

    public function render()
    {
        return view('livewire.admin.surge-alerts-dashboard')->layout('layouts.app');
    }
}