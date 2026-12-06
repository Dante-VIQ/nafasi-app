<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\InteractionOutcome;
use App\Models\DictionaryEntry;
use Illuminate\Support\Facades\DB;

class TrainingDataGovernance extends Component
{
    // Stats
    public int $totalInteractions = 0;
    public int $verifiedCorrect = 0;
    public int $verifiedIncorrect = 0;
    public int $unverified = 0;
    public int $anonymizedEntries = 0;
    public int $dictionaryEntries = 0;
    public int $learnedEntries = 0;

    // Data quality flags
    public array $potentialPii = [];
    public array $recentTrainingData = [];

    public function mount(): void
    {
        $this->loadStats();
        $this->detectPotentialPii();
        $this->loadRecentTrainingData();
    }

    public function loadStats(): void
    {
        $this->totalInteractions = InteractionOutcome::count();
        $this->verifiedCorrect = InteractionOutcome::where('was_correct', true)->count();
        $this->verifiedIncorrect = InteractionOutcome::where('was_correct', false)->count();
        $this->unverified = InteractionOutcome::whereNull('was_correct')->count();

        $this->anonymizedEntries = InteractionOutcome::whereNotNull('anonymized_text')->count();
        $this->dictionaryEntries = DictionaryEntry::count();
        $this->learnedEntries = DictionaryEntry::where('source', 'learned')->count();
    }

    /**
     * Detect potential PII that may have slipped through anonymization.
     */
    public function detectPotentialPii(): void
    {
        $this->potentialPii = InteractionOutcome::whereNotNull('anonymized_text')
            ->where(function ($q) {
                // Look for phone numbers, emails, or long number sequences
                $q->where('anonymized_text', 'REGEXP', '[0-9]{9,15}')
                  ->orWhere('anonymized_text', 'REGEXP', '[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\\.[a-zA-Z]{2,}');
            })
            ->latest()
            ->take(20)
            ->get(['id', 'anonymized_text', 'created_at'])
            ->toArray();
    }

    /**
     * Load recent training data samples.
     */
    public function loadRecentTrainingData(): void
    {
        $this->recentTrainingData = InteractionOutcome::whereNotNull('was_correct')
            ->latest()
            ->take(20)
            ->get(['id', 'anonymized_text', 'was_correct', 'language', 'risk_assessment', 'created_at'])
            ->toArray();
    }

    /**
     * Flag an interaction for review.
     */
    public function flagForReview(int $outcomeId): void
    {
        $outcome = InteractionOutcome::findOrFail($outcomeId);
        $outcome->update(['was_correct' => null]); // Reset to unverified, requiring review
        session()->flash('message', 'Interaction #' . substr($outcome->uuid, 0, 8) . ' flagged for review.');
        $this->loadStats();
        $this->loadRecentTrainingData();
    }

    /**
     * Exclude an interaction from training data.
     */
    public function excludeFromTraining(int $outcomeId): void
    {
        $outcome = InteractionOutcome::findOrFail($outcomeId);
        // Mark as excluded — we can add a column or just set a special flag
        $outcome->update(['was_correct' => false, 'verification_notes' => 'Excluded from training by admin']);
        session()->flash('message', 'Interaction excluded from training.');
        $this->loadStats();
        $this->loadRecentTrainingData();
    }

    public function render()
    {
        return view('livewire.admin.training-data-governance')->layout('layouts.app');
    }
}