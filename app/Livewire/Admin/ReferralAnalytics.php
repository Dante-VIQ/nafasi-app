<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Tenant\Referral;
use App\Models\Tenant\Facility;
use Illuminate\Support\Facades\DB;

class ReferralAnalytics extends Component
{
    public int $days = 30;

    // Summary
    public int $totalReferrals = 0;
    public int $acceptedReferrals = 0;
    public int $rejectedReferrals = 0;
    public int $pendingReferrals = 0;

    // Chain analysis
    public array $referralsByType = [];
    public array $topReferringFacilities = [];
    public array $topReceivingFacilities = [];
    public array $referralsByDay = [];

    public function mount(): void
    {
        $this->loadAnalytics();
    }

    public function updatedDays(): void
    {
        $this->loadAnalytics();
    }

    public function loadAnalytics(): void
    {
        $startDate = now()->subDays($this->days);

        // Summary counts
        $referrals = Referral::where('created_at', '>=', $startDate);
        $this->totalReferrals = $referrals->count();
        $this->acceptedReferrals = (clone $referrals)->where('status', 'accepted')->count();
        $this->rejectedReferrals = (clone $referrals)->where('status', 'rejected')->count();
        $this->pendingReferrals = (clone $referrals)->where('status', 'pending')->count();

        // Referrals by type
        $this->referralsByType = Referral::where('created_at', '>=', $startDate)
            ->select('referral_type', DB::raw('count(*) as total'))
            ->groupBy('referral_type')
            ->orderByDesc('total')
            ->get()
            ->toArray();

        // Top referring facilities
        $this->topReferringFacilities = Referral::where('created_at', '>=', $startDate)
            ->select('referring_facility_id', DB::raw('count(*) as total'))
            ->groupBy('referring_facility_id')
            ->orderByDesc('total')
            ->take(10)
            ->get()
            ->map(function($row) {
                $facility = Facility::find($row->referring_facility_id);
                return [
                    'facility_id' => $row->referring_facility_id,
                    'name'        => $facility?->name ?? 'Unknown',
                    'total'       => $row->total,
                ];
            })
            ->toArray();

        // Top receiving facilities
        $this->topReceivingFacilities = Referral::where('created_at', '>=', $startDate)
            ->select('receiving_facility_id', DB::raw('count(*) as total'))
            ->groupBy('receiving_facility_id')
            ->orderByDesc('total')
            ->take(10)
            ->get()
            ->map(function($row) {
                $facility = Facility::find($row->receiving_facility_id);
                return [
                    'facility_id' => $row->receiving_facility_id,
                    'name'        => $facility?->name ?? 'Unknown',
                    'total'       => $row->total,
                ];
            })
            ->toArray();

        // Referrals by day
        $this->referralsByDay = Referral::where('created_at', '>=', $startDate)
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as total'))
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->toArray();
    }

    public function render()
    {
        return view('livewire.admin.referral-analytics')->layout('layouts.app');
    }
}