<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\Billing\SubscriptionService;

class BillingDashboard extends Component
{
    public array $subscriptions = [];
    public array $tenants = [];
    public string $filterStatus = '';

    public function mount(): void
    {
        $this->loadData();
    }

    public function loadData(): void
    {
        $this->subscriptions = Subscription::query()
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->latest()
            ->take(50)
            ->get()
            ->toArray();

        $this->tenants = Tenant::all()->toArray();
    }

    public function updatedFilterStatus(): void
    {
        $this->loadData();
    }

    public function activateSubscription(int $subscriptionId): void
    {
        $subscription = Subscription::findOrFail($subscriptionId);
        app(SubscriptionService::class)->activate($subscription);
        session()->flash('message', 'Subscription activated.');
        $this->loadData();
    }

    public function cancelSubscription(int $subscriptionId): void
    {
        $subscription = Subscription::findOrFail($subscriptionId);
        app(SubscriptionService::class)->cancel($subscription);
        session()->flash('message', 'Subscription cancelled.');
        $this->loadData();
    }

    public function markPastDue(int $subscriptionId): void
    {
        $subscription = Subscription::findOrFail($subscriptionId);
        app(SubscriptionService::class)->markPastDue($subscription);
        session()->flash('message', 'Subscription marked as past due.');
        $this->loadData();
    }

    public function render()
    {
        return view('livewire.admin.billing-dashboard')->layout('layouts.app');
    }
}