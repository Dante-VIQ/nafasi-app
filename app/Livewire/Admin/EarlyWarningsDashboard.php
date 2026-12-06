<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\EarlyWarning;

class EarlyWarningsDashboard extends Component
{
    public array $warnings = [];

    public function mount(): void
    {
        $this->loadWarnings();
    }

    public function loadWarnings(): void
    {
        $this->warnings = EarlyWarning::where('is_active', true)
            ->orderByRaw("FIELD(severity, 'critical', 'high', 'medium', 'low')")
            ->latest()
            ->take(50)
            ->get()
            ->toArray();
    }

    public function resolve(int $warningId): void
    {
        EarlyWarning::findOrFail($warningId)->update([
            'is_active'   => false,
            'resolved_at' => now(),
        ]);
        session()->flash('message', 'Warning resolved.');
        $this->loadWarnings();
    }

    public function render()
    {
        return view('livewire.admin.early-warnings-dashboard')->layout('layouts.app');
    }
}