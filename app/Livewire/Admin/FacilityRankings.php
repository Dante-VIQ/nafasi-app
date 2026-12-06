<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Services\Ranking\FacilityRankingService;

class FacilityRankings extends Component
{
    public array $rankings = [];

    public function mount(): void
    {
        $this->loadRankings();
    }

    public function loadRankings(): void
    {
        $this->rankings = app(FacilityRankingService::class)->rankAll();
    }

    public function render()
    {
        return view('livewire.admin.facility-rankings')->layout('layouts.app');
    }
}