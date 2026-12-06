<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\ApiKey;
use App\Models\Tenant;

class ApiKeyManager extends Component
{
    public array $keys = [];
    public array $tenants = [];
    public bool $showCreateForm = false;
    public ?string $newKeyPlain = null;

    // Form fields
    public string $name = '';
    public ?string $tenantId = null;
    public int $rateLimit = 60;
    public ?string $expiresAt = null;

    protected $rules = [
        'name'      => 'required|string|max:255',
        'tenantId'  => 'nullable|string',
        'rateLimit' => 'required|integer|min:1|max:1000',
    ];

    public function mount(): void
    {
        $this->loadKeys();
        $this->tenants = Tenant::where('status', 'active')->get()->toArray();
    }

    public function loadKeys(): void
    {
        $this->keys = ApiKey::latest()->get()->toArray();
    }

    public function createKey(): void
    {
        $this->validate();

        $generated = ApiKey::generateKey();

        ApiKey::create([
            'name'      => $this->name,
            'key_hash'  => $generated['hash'],
            'tenant_id' => $this->tenantId,
            'rate_limit' => $this->rateLimit,
            'expires_at' => $this->expiresAt ?: null,
            'created_by' => auth()->id(),
        ]);

        $this->newKeyPlain = $generated['plain'];
        $this->reset(['name', 'tenantId', 'rateLimit', 'expiresAt', 'showCreateForm']);
        $this->loadKeys();
    }

    public function suspendKey(int $keyId): void
    {
        ApiKey::findOrFail($keyId)->update(['status' => 'suspended']);
        session()->flash('message', 'API key suspended.');
        $this->loadKeys();
    }

    public function revokeKey(int $keyId): void
    {
        ApiKey::findOrFail($keyId)->update(['status' => 'revoked']);
        session()->flash('message', 'API key revoked.');
        $this->loadKeys();
    }

    public function render()
    {
        return view('livewire.admin.api-key-manager')->layout('layouts.app');
    }
}