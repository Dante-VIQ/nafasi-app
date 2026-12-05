<div class="relative" x-data="{ open: false }">
    <button @click="open = !open"
            class="flex items-center gap-2 px-4 py-2 bg-white border rounded-lg shadow-sm text-sm text-gray-700 hover:bg-gray-50">
        <span>🏛️ {{ $currentTenantId ? \App\Models\Tenant::find($currentTenantId)?->name ?? 'Select Tenant' : 'Select Tenant' }}</span>
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div x-show="open" @click.outside="open = false"
         class="absolute right-0 mt-2 w-64 bg-white rounded-lg shadow-lg border py-1 z-50 max-h-96 overflow-y-auto">
        @foreach($tenants as $tenant)
            <button wire:click="switchTenant('{{ $tenant['id'] }}')"
                    class="w-full text-left px-4 py-2 text-sm hover:bg-gray-50 flex items-center justify-between">
                <span>{{ $tenant['name'] }}</span>
                @if($currentTenantId === $tenant['id'])
                    <span class="text-green-500">✓</span>
                @endif
            </button>
        @endforeach

        <hr class="my-1">

        <button wire:click="clearTenant"
                class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50">
            ✕ Clear Tenant
        </button>
    </div>
</div>