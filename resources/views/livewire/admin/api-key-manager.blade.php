<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">API Key Management</h1>

    @if($newKeyPlain)
        <div class="bg-yellow-50 border border-yellow-300 rounded-lg p-4 mb-6">
            <p class="text-yellow-800 font-medium">🔑 New API Key (copy this now — it won't be shown again)</p>
            <code class="block mt-2 p-2 bg-white rounded text-sm">{{ $newKeyPlain }}</code>
        </div>
    @endif

    @if(session()->has('message'))
        <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-r-lg">
            <p class="text-green-700">{{ session('message') }}</p>
        </div>
    @endif

    <button wire:click="$toggle('showCreateForm')" class="bg-blue-600 text-white px-4 py-2 rounded-lg mb-6">
        + Generate API Key
    </button>

    @if($showCreateForm)
        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
            <h2 class="text-lg font-semibold mb-4">New API Key</h2>
            <form wire:submit.prevent="createKey" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium">Name *</label>
                    <input wire:model="name" class="mt-1 w-full rounded-lg border-gray-300" placeholder="Mobile App, Partner Dashboard...">
                </div>
                <div>
                    <label class="block text-sm font-medium">Tenant (optional)</label>
                    <select wire:model="tenantId" class="mt-1 w-full rounded-lg border-gray-300">
                        <option value="">Global</option>
                        @foreach($tenants as $tenant)
                            <option value="{{ $tenant['id'] }}">{{ $tenant['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium">Rate Limit (requests/min)</label>
                    <input type="number" wire:model="rateLimit" class="mt-1 w-full rounded-lg border-gray-300" value="60">
                </div>
                <div>
                    <label class="block text-sm font-medium">Expiry Date (optional)</label>
                    <input type="date" wire:model="expiresAt" class="mt-1 w-full rounded-lg border-gray-300">
                </div>
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg">Generate</button>
            </form>
        </div>
    @endif

    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tenant</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rate Limit</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Requests Today</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @foreach($keys as $key)
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium">{{ $key['name'] }}</td>
                        <td class="px-6 py-4 text-sm">{{ $key['tenant_id'] ?? 'Global' }}</td>
                        <td class="px-6 py-4 text-sm">{{ $key['rate_limit'] }}/min</td>
                        <td class="px-6 py-4 text-sm">{{ $key['requests_today'] }}</td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-0.5 text-xs rounded-full 
                                {{ $key['status'] === 'active' ? 'bg-green-100 text-green-700' : '' }}
                                {{ $key['status'] === 'suspended' ? 'bg-yellow-100 text-yellow-700' : '' }}
                                {{ $key['status'] === 'revoked' ? 'bg-red-100 text-red-700' : '' }}">
                                {{ ucfirst($key['status']) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            @if($key['status'] === 'active')
                                <button wire:click="suspendKey({{ $key['id'] }})" class="text-yellow-600 hover:underline text-xs mr-2">Suspend</button>
                                <button wire:click="revokeKey({{ $key['id'] }})" class="text-red-600 hover:underline text-xs">Revoke</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>