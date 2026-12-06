<?php

namespace App\Console\Commands;

use App\Services\Vault\SessionVaultService;
use Illuminate\Console\Command;

class PurgeExpiredSessions extends Command
{
    protected $signature = 'sessions:purge';
    protected $description = 'Purge expired temporary session vaults';

    public function handle(): int
    {
        $count = app(SessionVaultService::class)->purgeExpired();
        $this->info("Purged {$count} expired session(s).");
        return self::SUCCESS;
    }
}