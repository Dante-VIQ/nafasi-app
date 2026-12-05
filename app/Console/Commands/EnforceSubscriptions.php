<?php

namespace App\Console\Commands;

use App\Services\Billing\SubscriptionService;
use Illuminate\Console\Command;

class EnforceSubscriptions extends Command
{
    protected $signature = 'subscriptions:enforce';
    protected $description = 'Check and enforce subscription statuses';

    public function handle(): int
    {
        $service = new SubscriptionService();
        $count = $service->enforceSubscriptions();

        $this->info("Updated {$count} subscription(s).");
        return self::SUCCESS;
    }
}