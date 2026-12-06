<?php
// app/Services/Backup/BackupService.php

namespace App\Services\Backup;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class BackupService
{
    /**
     * Backup a single tenant database.
     */
    public function backupTenant(string $tenantId): string
    {
        $tenant = Tenant::findOrFail($tenantId);
        $database = 'nafasi_' . $tenantId;
        $filename = "backups/{$tenantId}-" . now()->format('Y-m-d-H-i-s') . '.sql';

        // Build the mysqldump command
        $host = config('database.connections.mysql.host');
        $username = config('database.connections.mysql.username');
        $password = config('database.connections.mysql.password');

        $command = "mysqldump --host={$host} --user={$username} --password={$password} {$database} > " . storage_path('app/' . $filename);
        
        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            Log::error('Backup failed for ' . $tenantId, ['output' => $output]);
            throw new \RuntimeException('Backup command failed');
        }

        Log::info('Backup created for ' . $tenantId, ['filename' => $filename]);
        return $filename;
    }

    /**
     * Backup all tenant databases.
     */
    public function backupAllTenants(): array
    {
        $results = [];
        foreach (Tenant::where('status', 'active')->get() as $tenant) {
            try {
                $filename = $this->backupTenant($tenant->id);
                $results[] = ['tenant_id' => $tenant->id, 'status' => 'success', 'filename' => $filename];
            } catch (\Exception $e) {
                $results[] = ['tenant_id' => $tenant->id, 'status' => 'failed', 'error' => $e->getMessage()];
            }
        }
        return $results;
    }

    /**
     * List all available backups.
     */
    public function listBackups(): array
    {
        return collect(Storage::files('backups'))
            ->map(fn($file) => [
                'name'    => basename($file),
                'size'    => Storage::size($file),
                'created' => Storage::lastModified($file),
            ])
            ->sortByDesc('created')
            ->toArray();
    }

    /**
     * Get the latest backup for a tenant.
     */
    public function latestBackup(string $tenantId): ?array
    {
        $backups = collect(Storage::files('backups'))
            ->filter(fn($file) => str_starts_with(basename($file), $tenantId . '-'))
            ->map(fn($file) => [
                'name'    => basename($file),
                'size'    => Storage::size($file),
                'created' => Storage::lastModified($file),
            ])
            ->sortByDesc('created');

        return $backups->first();
    }
}