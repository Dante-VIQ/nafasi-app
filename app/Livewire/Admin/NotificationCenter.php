<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Tenant;
use App\Models\PlatformNotification;
use App\Services\Notification\NotificationService;

class NotificationCenter extends Component
{
    public array $notifications = [];
    public array $tenants = [];
    public bool $showCreateForm = false;

    // Form fields
    public string $title = '';
    public string $message = '';
    public string $type = 'info';
    public string $targetType = 'all';
    public ?string $targetId = null;

    protected $rules = [
        'title'      => 'required|string|max:255',
        'message'    => 'required|string|max:2000',
        'type'       => 'required|in:info,warning,maintenance,alert',
        'targetType' => 'required|in:all,tenant',
        'targetId'   => 'nullable|string',
    ];

    public function mount(): void
    {
        $this->loadData();
    }

    public function loadData(): void
    {
        $this->notifications = PlatformNotification::latest()->take(50)->get()->toArray();
        $this->tenants = Tenant::where('status', 'active')->get()->toArray();
    }

    public function sendNotification(): void
    {
        $this->validate();

        app(NotificationService::class)->send(
            $this->title,
            $this->message,
            $this->type,
            $this->targetType,
            $this->targetId
        );

        $this->reset(['title', 'message', 'type', 'targetType', 'targetId', 'showCreateForm']);
        session()->flash('message', 'Notification sent successfully.');
        $this->loadData();
    }

    public function dismissNotification(int $notificationId): void
    {
        PlatformNotification::findOrFail($notificationId)->update(['is_active' => false]);
        session()->flash('message', 'Notification dismissed.');
        $this->loadData();
    }

    public function render()
    {
        return view('livewire.admin.notification-center')->layout('layouts.app');
    }
}