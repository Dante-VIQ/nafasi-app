<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Tenant;
use App\Services\Backup\BackupService;
use Illuminate\Support\Facades\Storage;

class BackupDashboard extends Component
{
    public array $tenants = [];
    public array $backups = [];
    public bool $isBackingUp = false;
    public ?string $backupMessage = null;

    public function mount(): void
    {
        $this->loadData();
    }

    public function loadData(): void
    {
        $service = new BackupService();
        $this->backups = $service->listBackups();

        $this->tenants = Tenant::where('status', 'active')
            ->get()
            ->map(function ($tenant) use ($service) {
                $latest = $service->latestBackup($tenant->id);
                return [
                    'id'            => $tenant->id,
                    'name'          => $tenant->name,
                    'latest_backup' => $latest ? \Carbon\Carbon::createFromTimestamp($latest['created'])->diffForHumans() : 'Never',
                    'size'          => $latest ? round($latest['size'] / 1024, 1) . ' KB' : '—',
                ];
            })
            ->toArray();
    }

    public function backupAll(): void
    {
        $this->isBackingUp = true;
        $service = new BackupService();
        $results = $service->backupAllTenants();

        $successCount = collect($results)->where('status', 'success')->count();
        $failCount = collect($results)->where('status', 'failed')->count();

        $this->backupMessage = "Backup complete: {$successCount} success, {$failCount} failed.";
        $this->isBackingUp = false;
        $this->loadData();
    }

    public function download(string $filename): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return Storage::download('backups/' . $filename);
    }

    public function render()
    {
        return view('livewire.admin.backup-dashboard')->layout('layouts.app');
    }
}