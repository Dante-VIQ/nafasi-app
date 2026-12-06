<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\AuditLog;

class AuditDashboard extends Component
{
    use WithPagination;

    public string $filterAction = '';
    public string $filterUser = '';
    public string $search = '';

    protected $queryString = ['filterAction', 'filterUser', 'search'];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $logs = AuditLog::query()
            ->when($this->filterAction, fn($q) => $q->where('action', $this->filterAction))
            ->when($this->filterUser, fn($q) => $q->where('user_id', $this->filterUser))
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('user_name', 'like', "%{$this->search}%")
                        ->orWhere('action', 'like', "%{$this->search}%")
                        ->orWhere('model_type', 'like', "%{$this->search}%");
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(30);

        $distinctActions = AuditLog::distinct('action')->pluck('action');

        return view('livewire.admin.audit-dashboard', [
            'logs'             => $logs,
            'distinctActions'  => $distinctActions,
        ])->layout('layouts.app');
    }
}