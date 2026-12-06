<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\HelplineNotification;

class HelplineNotificationsDashboard extends Component
{
    public array $notifications = [];

    public function mount(): void
    {
        $this->loadNotifications();
    }

    public function loadNotifications(): void
    {
        $this->notifications = HelplineNotification::latest()
            ->take(50)
            ->get()
            ->toArray();
    }

    public function render()
    {
        return view('livewire.admin.helpline-notifications-dashboard')->layout('layouts.app');
    }
}