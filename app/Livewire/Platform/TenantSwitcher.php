<?php

namespace App\Livewire\Platform;

use Livewire\Component;
use App\Models\Tenant;

class TenantSwitcher extends Component
{
    public array $tenants = [];
    public ?string $currentTenantId = null;

    public function mount(): void
    {
        $this->loadTenants();
        $this->currentTenantId = tenant()?->id;
    }

    public function loadTenants(): void
    {
        $this->tenants = Tenant::where('status', 'active')
            ->orderBy('name')
            ->get()
            ->toArray();
    }

public function switchTenant(string $tenantId): void
{
    $tenant = Tenant::findOrFail($tenantId);

    // Store in session and initialise
    session(['tenant_id' => $tenantId]);
    tenancy()->initialize($tenant);

    $this->currentTenantId = $tenantId;

    // Redirect using Livewire's redirect helper
    $this->redirect('https://' . $tenant->domains()->first()?->domain . '/tenant/dashboard', navigate: true);
}

public function clearTenant(): void
{
    session()->forget('tenant_id');
    tenancy()->end();
    $this->currentTenantId = null;

    $this->redirect(route('platform.dashboard'), navigate: true);
}

    public function render()
    {
        return view('livewire.platform.tenant-switcher');
    }
}