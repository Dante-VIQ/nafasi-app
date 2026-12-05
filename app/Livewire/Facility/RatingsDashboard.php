<?php

namespace App\Livewire\Facility;

use Livewire\Component;
use App\Models\FeedbackRating;

class RatingsDashboard extends Component
{
    public array $ratings = [];
    public float $averageRating = 0;
    public int $totalRatings = 0;
    public int $recommendCount = 0;

    public function mount(): void
    {
        $this->loadRatings();
    }

    public function loadRatings(): void
    {
        $facilityId = auth()->user()->facility_id;

        $this->ratings = FeedbackRating::where('rating_type', 'facility')
            ->where('target_id', $facilityId)
            ->latest()
            ->take(20)
            ->get()
            ->toArray();

        $this->averageRating = FeedbackRating::where('rating_type', 'facility')
            ->where('target_id', $facilityId)
            ->avg('rating') ?? 0;

        $this->totalRatings = FeedbackRating::where('rating_type', 'facility')
            ->where('target_id', $facilityId)
            ->count();

        $this->recommendCount = FeedbackRating::where('rating_type', 'facility')
            ->where('target_id', $facilityId)
            ->where('would_recommend', true)
            ->count();
    }

    public function render()
    {
        return view('livewire.facility.ratings-dashboard')->layout('layouts.app');
    }
}
