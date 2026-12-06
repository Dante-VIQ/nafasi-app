<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Webhook;
use App\Models\Tenant;

class WebhookManager extends Component
{
    public array $webhooks = [];
    public array $tenants = [];
    public bool $showCreateForm = false;

    public string $name = '';
    public string $url = '';
    public string $event = 'booking_created';
    public ?string $tenantId = null;
    public ?string $secret = null;

    protected $rules = [
        'name'     => 'required|string|max:255',
        'url'      => 'required|url|max:500',
        'event'    => 'required|string',
        'tenantId' => 'required|string',
    ];

    public function mount(): void
    {
        $this->loadData();
    }

    public function loadData(): void
    {
        $this->webhooks = Webhook::latest()->take(50)->get()->toArray();
        $this->tenants = Tenant::where('status', 'active')->get()->toArray();
    }

    public function createWebhook(): void
    {
        $this->validate();

        Webhook::create([
            'name'      => $this->name,
            'url'       => $this->url,
            'event'     => $this->event,
            'tenant_id' => $this->tenantId,
            'secret'    => $this->secret ?: \Illuminate\Support\Str::random(32),
        ]);

        $this->reset(['name', 'url', 'event', 'tenantId', 'secret', 'showCreateForm']);
        session()->flash('message', 'Webhook created.');
        $this->loadData();
    }

    public function toggleActive(int $webhookId): void
    {
        $webhook = Webhook::findOrFail($webhookId);
        $webhook->update(['is_active' => !$webhook->is_active]);
        $this->loadData();
    }

    public function render()
    {
        return view('livewire.admin.webhook-manager')->layout('layouts.app');
    }
}