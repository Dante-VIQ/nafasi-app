<?php
// app/Services/Billing/SubscriptionService.php

namespace App\Services\Billing;

use App\Models\Subscription;
use App\Models\Tenant;

class SubscriptionService
{
    /**
     * Create a new subscription for a tenant.
     */
    public function create(string $tenantId, string $plan, string $billingCycle = 'monthly'): Subscription
    {
        $amount = Subscription::getPlanPrice($plan);

        return Subscription::create([
            'tenant_id'            => $tenantId,
            'plan'                 => $plan,
            'status'               => 'trialing',
            'amount'               => $amount,
            'billing_cycle'        => $billingCycle,
            'trial_ends_at'        => now()->addDays(30),
            'current_period_start' => now(),
            'current_period_end'   => now()->addDays(30),
        ]);
    }

    /**
     * Activate a subscription after payment.
     */
    public function activate(Subscription $subscription, string $paymentMethod = 'mpesa'): void
    {
        $subscription->update([
            'status'               => 'active',
            'payment_method'       => $paymentMethod,
            'current_period_start' => now(),
            'current_period_end'   => now()->addMonth(),
        ]);

        // Update tenant status
        Tenant::where('id', $subscription->tenant_id)
            ->update(['subscription_status' => 'active']);
    }

    /**
     * Cancel a subscription.
     */
    public function cancel(Subscription $subscription): void
    {
        $subscription->update([
            'status'       => 'cancelled',
            'cancelled_at' => now(),
        ]);

        Tenant::where('id', $subscription->tenant_id)
            ->update(['subscription_status' => 'cancelled']);
    }

    /**
     * Mark as past due.
     */
    public function markPastDue(Subscription $subscription): void
    {
        $subscription->update(['status' => 'past_due']);
        Tenant::where('id', $subscription->tenant_id)
            ->update(['subscription_status' => 'past_due']);
    }

    /**
     * Check all subscriptions and enforce status.
     */
    public function enforceSubscriptions(): int
    {
        $count = 0;

        // Find active subscriptions that have expired
        $expired = Subscription::where('status', 'active')
            ->where('current_period_end', '<', now())
            ->get();

        foreach ($expired as $subscription) {
            $this->markPastDue($subscription);
            $count++;
        }

        // Find trials that have ended
        $endedTrials = Subscription::where('status', 'trialing')
            ->where('trial_ends_at', '<', now())
            ->get();

        foreach ($endedTrials as $subscription) {
            $this->markPastDue($subscription);
            $count++;
        }

        return $count;
    }
}