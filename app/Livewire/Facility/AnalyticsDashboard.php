<?php

namespace App\Livewire\Facility;

use Livewire\Component;
use App\Models\InteractionOutcome;
use App\Models\Tenant\Appointment;
use App\Models\Tenant\Facility;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AnalyticsDashboard extends Component
{
    public int $days = 30;

    // Summary stats
    public int $totalBookings = 0;
    public int $completedBookings = 0;
    public int $cancelledBookings = 0;
    public int $noShowBookings = 0;

    // Charts
    public array $bookingsByDay = [];
    public array $bookingsByHour = [];
    public int $facilitySearches = 0;      // How often this facility was recommended
    public array $topReasons = [];             // Most common reasons for visits

public array $recentJourneys = [];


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
        $facility = Facility::findOrFail(auth()->user()->facility_id);
        $startDate = now()->subDays($this->days);

        // Booking stats
        $bookings = Appointment::where('facility_id', $facility->id)
            ->where('created_at', '>=', $startDate);

        $this->totalBookings = $bookings->count();
        $this->completedBookings = (clone $bookings)->where('status', 'completed')->count();
        $this->cancelledBookings = (clone $bookings)->where('status', 'cancelled')->count();
        $this->noShowBookings = (clone $bookings)->where('status', 'no_show')->count();

        // Bookings by day (last N days)
        $this->bookingsByDay = Appointment::where('facility_id', $facility->id)
            ->where('created_at', '>=', $startDate)
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as total'))
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->toArray();

        // Bookings by hour (peak hours)
        $this->bookingsByHour = Appointment::where('facility_id', $facility->id)
            ->where('created_at', '>=', $startDate)
            ->select(DB::raw('HOUR(created_at) as hour'), DB::raw('count(*) as total'))
            ->groupBy('hour')
            ->orderBy('hour')
            ->get()
            ->toArray();

        // How often this facility was recommended
        $this->facilitySearches = InteractionOutcome::where('recommended_facility_id', $facility->id)
            ->where('created_at', '>=', $startDate)
            ->count();

        // Top reasons for visits
        $this->topReasons = Appointment::where('facility_id', $facility->id)
            ->where('created_at', '>=', $startDate)
            ->whereNotNull('reason')
            ->select('reason', DB::raw('count(*) as total'))
            ->groupBy('reason')
            ->orderByDesc('total')
            ->take(10)
            ->get()
            ->toArray();

                $this->recentJourneys = \App\Models\PatientJourney::where('facility_id', $facility->id)
        ->latest('occurred_at')
        ->take(10)
        ->get()
        ->toArray();
    }

    public function render()
    {
        return view('livewire.facility.analytics-dashboard')->layout('layouts.app');
    }
}