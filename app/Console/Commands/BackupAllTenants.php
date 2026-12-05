<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupService;
use Illuminate\Console\Command;

class BackupAllTenants extends Command
{
    protected $signature = 'backup:all';
    protected $description = 'Backup all tenant databases';

    public function handle(): int
    {
        $service = new BackupService();
        $results = $service->backupAllTenants();

        foreach ($results as $result) {
            if ($result['status'] === 'success') {
                $this->info("✅ {$result['tenant_id']}: {$result['filename']}");
            } else {
                $this->error("❌ {$result['tenant_id']}: {$result['error']}");
            }
        }

        return self::SUCCESS;
    }
}