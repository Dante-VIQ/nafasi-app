<?php
// app/Services/Feedback/FeedbackService.php

namespace App\Services\Feedback;

use App\Models\FeedbackRating;

class FeedbackService
{
    /**
     * Submit a rating.
     */
    public function rate(
        string $ratingType,
        int $targetId,
        int $rating,
        ?string $comment = null,
        bool $wouldRecommend = true,
        ?string $interactionType = null
    ): FeedbackRating {
        return FeedbackRating::create([
            'tenant_id'        => tenant()?->id,
            'session_id'       => session()->getId(),
            'rating_type'      => $ratingType,
            'target_id'        => $targetId,
            'rating'           => max(1, min(5, $rating)),
            'comment'          => FeedbackRating::anonymizeComment($comment),
            'is_anonymous'     => true,
            'would_recommend'  => $wouldRecommend,
            'interaction_type' => $interactionType,
        ]);
    }

    /**
     * Get average rating for a target.
     */
    public function averageRating(string $ratingType, int $targetId): float
    {
        return FeedbackRating::where('rating_type', $ratingType)
            ->where('target_id', $targetId)
            ->avg('rating') ?? 0;
    }

    /**
     * Get all ratings for a target.
     */
    public function getRatings(string $ratingType, int $targetId): array
    {
        return FeedbackRating::where('rating_type', $ratingType)
            ->where('target_id', $targetId)
            ->latest()
            ->take(20)
            ->get()
            ->toArray();
    }
}