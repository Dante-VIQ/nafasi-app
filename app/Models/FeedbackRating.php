<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class FeedbackRating extends Model
{
    protected $connection = 'mysql';

    protected $fillable = [
        'uuid', 'tenant_id', 'session_id', 'rating_type', 'target_id',
        'rating', 'comment', 'is_anonymous', 'would_recommend',
        'interaction_type', 'rated_at',
    ];

    protected $casts = [
        'rating'          => 'integer',
        'is_anonymous'    => 'boolean',
        'would_recommend' => 'boolean',
        'rated_at'        => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($feedback) {
            $feedback->uuid = (string) Str::uuid();
            $feedback->rated_at = now();
        });
    }

    /**
     * Anonymize the comment before saving.
     */
    public static function anonymizeComment(?string $comment): ?string
    {
        if (!$comment) return null;

        // Remove phone numbers
        $comment = preg_replace('/\+?\d{9,15}/', '[PHONE]', $comment);
        // Remove emails
        $comment = preg_replace('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', '[EMAIL]', $comment);
        // Remove names (basic pattern)
        $comment = preg_replace('/my name is \w+/i', 'my name is [PERSON]', $comment);

        return $comment;
    }
}