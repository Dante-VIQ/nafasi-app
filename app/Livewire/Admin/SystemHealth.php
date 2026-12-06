<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Services\Health\HealthCheckService;

class SystemHealth extends Component
{
    public array $health = [];
    public int $pollInterval = 60000; // 60 seconds

    public function mount(): void
    {
        $this->checkHealth();
    }

    public function checkHealth(): void
    {
        $this->health = app(HealthCheckService::class)->runAll();
    }

    public function render()
    {
        return view('livewire.admin.system-health', [
            'pollInterval' => $this->pollInterval,
        ])->layout('layouts.app');
    }
}