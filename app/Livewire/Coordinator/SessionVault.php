<?php

namespace App\Livewire\Coordinator;

use Livewire\Component;
use App\Services\Vault\SessionVaultService;

class SessionVault extends Component
{
    public array $sessions = [];
    public int $pollInterval = 15000;

    public function mount(): void
    {
        $this->loadSessions();
    }

    public function loadSessions(): void
    {
        $this->sessions = app(SessionVaultService::class)->getActive();
    }

    public function render()
    {
        return view('livewire.coordinator.session-vault', [
            'pollInterval' => $this->pollInterval,
        ])->layout('layouts.app');
    }
}