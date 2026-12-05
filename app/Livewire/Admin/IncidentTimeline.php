<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Services\Forensics\TimelineService;

class IncidentTimeline extends Component
{
    public string $sessionId = '';
    public array $events = [];
    public bool $hasSearched = false;

    public function search(): void
    {
        $this->validate(['sessionId' => 'required|string|min:10']);

        $this->events = app(TimelineService::class)->buildSessionTimeline($this->sessionId);
        $this->hasSearched = true;
    }

    public function render()
    {
        return view('livewire.admin.incident-timeline')->layout('layouts.app');
    }
}