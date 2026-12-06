<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\InteractionOutcome;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegionalInsights extends Component
{
    public int $days = 30;
    public string $region = '';

    // Totals
    public int $totalTenants = 0;
    public int $totalUsers = 0;
    public int $totalInteractions = 0;
    public int $totalCritical = 0;
    public int $totalHighRisk = 0;

    // Distributions
    public array $byLanguage = [];
    public array $byRisk = [];
    public array $byIntent = [];
    public array $byRegion = [];

    // Time-based
    public array $interactionsByDay = [];
    public array $criticalByDay = [];

    public function mount(): void
    {
        $this->loadInsights();
    }

    public function updatedDays(): void
    {
        $this->loadInsights();
    }

    public function loadInsights(): void
    {
        $startDate = now()->subDays($this->days);

        // Totals
        $this->totalTenants = Tenant::count();
        $this->totalUsers = User::count();

        $interactions = InteractionOutcome::where('created_at', '>=', $startDate);
        $this->totalInteractions = $interactions->count();

        $this->totalCritical = (clone $interactions)
            ->whereJsonContains('risk_assessment->level', 'critical')
            ->count();

        $this->totalHighRisk = (clone $interactions)
            ->whereJsonContains('risk_assessment->level', 'high')
            ->count();

        // Language distribution
        $this->byLanguage = InteractionOutcome::where('created_at', '>=', $startDate)
            ->select('language', DB::raw('count(*) as total'))
            ->groupBy('language')
            ->orderByDesc('total')
            ->get()
            ->toArray();

        // Risk distribution
        $this->byRisk = InteractionOutcome::where('created_at', '>=', $startDate)
            ->whereNotNull('risk_assessment')
            ->select(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(risk_assessment, '$.level')) as level"),
                     DB::raw('count(*) as total'))
            ->groupBy('level')
            ->orderByRaw("FIELD(level, 'critical', 'high', 'medium', 'low', 'routine')")
            ->get()
            ->toArray();

        // Intent/facility hint distribution
$this->byIntent = InteractionOutcome::where('created_at', '>=', $startDate)
    ->whereNotNull('facility_hints')
    ->select(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(facility_hints, '$[0]')) as intent"),
             DB::raw('count(*) as total'))
    ->groupBy(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(facility_hints, '$[0]'))"))
    ->orderByDesc('total')
    ->take(10)
    ->get()
    ->toArray();

        // By tenant/region
        $this->byRegion = InteractionOutcome::where('created_at', '>=', $startDate)
            ->whereNotNull('tenant_id')
            ->select('tenant_id', DB::raw('count(*) as total'))
            ->groupBy('tenant_id')
            ->orderByDesc('total')
            ->get()
            ->toArray();

        // Interactions per day
        $this->interactionsByDay = InteractionOutcome::where('created_at', '>=', $startDate)
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as total'))
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->toArray();

        // Critical per day
        $this->criticalByDay = InteractionOutcome::where('created_at', '>=', $startDate)
            ->whereJsonContains('risk_assessment->level', 'critical')
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as total'))
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->toArray();
    }

    public function render()
    {
        return view('livewire.admin.regional-insights')->layout('layouts.app');
    }
}