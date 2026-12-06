<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Tenant;
use App\Services\Export\DataExportService;
use Illuminate\Support\Facades\Storage;

class DataExport extends Component
{
    public array $tenants = [];
    public ?string $selectedTenantId = null;
    public string $exportType = 'json';
    public string $dataType = 'all';
    public array $exportHistory = [];

    public function mount(): void
    {
        $this->tenants = Tenant::where('status', 'active')->get()->toArray();
        $this->loadExportHistory();
    }

    public function loadExportHistory(): void
    {
        $this->exportHistory = collect(Storage::files('exports'))
            ->map(fn($file) => [
                'name' => basename($file),
                'size' => Storage::size($file),
                'created' => Storage::lastModified($file),
            ])
            ->sortByDesc('created')
            ->take(20)
            ->toArray();
    }

    public function export(): void
    {
        $this->validate([
            'selectedTenantId' => 'required|string',
        ]);

        $service = new DataExportService();

        if ($this->exportType === 'json') {
            $filename = $service->exportTenantJson($this->selectedTenantId);
        } else {
            $filename = $service->exportCsv($this->selectedTenantId, $this->dataType);
        }

        session()->flash('message', 'Export created: ' . basename($filename));
        $this->loadExportHistory();
    }

    public function download(string $filename): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return Storage::download('exports/' . $filename);
    }

    public function render()
    {
        return view('livewire.admin.data-export')->layout('layouts.app');
    }
}