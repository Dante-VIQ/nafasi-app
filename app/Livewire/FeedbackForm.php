<?php

namespace App\Livewire;

use Livewire\Component;
use App\Services\Feedback\FeedbackService;

class FeedbackForm extends Component
{
    public string $ratingType = 'facility'; // facility, responder, rider, coordinator
    public int $targetId;
    public int $rating = 5;
    public string $comment = '';
    public bool $wouldRecommend = true;
    public string $interactionType = '';
    public bool $submitted = false;
    public bool $showForm = false;

    protected $rules = [
        'rating'     => 'required|integer|min:1|max:5',
        'comment'    => 'nullable|string|max:500',
        'targetId'   => 'required|integer',
        'ratingType' => 'required|string',
    ];

    public function submit(): void
    {
        $this->validate();

        app(FeedbackService::class)->rate(
            $this->ratingType,
            $this->targetId,
            $this->rating,
            $this->comment,
            $this->wouldRecommend,
            $this->interactionType
        );

        $this->submitted = true;
    }

    public function render()
    {
        return view('livewire.feedback-form');
    }
}