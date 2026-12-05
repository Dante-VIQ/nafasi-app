<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Subscription extends Model
{
    protected $connection = 'mysql';

    protected $fillable = [
        'uuid', 'tenant_id', 'plan', 'status', 'amount', 'currency',
        'billing_cycle', 'trial_ends_at', 'current_period_start',
        'current_period_end', 'cancelled_at', 'payment_method',
        'payment_reference',
    ];

    protected $casts = [
        'amount'               => 'decimal:2',
        'trial_ends_at'        => 'datetime',
        'current_period_start' => 'datetime',
        'current_period_end'   => 'datetime',
        'cancelled_at'         => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($subscription) {
            $subscription->uuid = (string) Str::uuid();
        });
    }

    /**
     * Check if the subscription is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active' && 
               ($this->current_period_end === null || $this->current_period_end->isFuture());
    }

    /**
     * Check if the subscription is in trial.
     */
    public function isTrialing(): bool
    {
        return $this->status === 'trialing' && 
               $this->trial_ends_at && $this->trial_ends_at->isFuture();
    }

    /**
     * Get the plan pricing.
     */
    public static function getPlanPrice(string $plan): float
    {
        return match($plan) {
            'chemist'    => 500,
            'clinic'     => 1500,
            'hospital'   => 5000,
            'government' => 1000,
            default      => 0,
        };
    }
}