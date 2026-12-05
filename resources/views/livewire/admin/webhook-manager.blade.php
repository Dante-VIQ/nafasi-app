<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Webhook Integrations</h1>
        <button wire:click="$toggle('showCreateForm')" class="bg-blue-600 text-white px-4 py-2 rounded-lg">
            + New Webhook
        </button>
    </div>

    @if(session()->has('message'))
        <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-r-lg">
            <p class="text-green-700">{{ session('message') }}</p>
        </div>
    @endif

    @if($showCreateForm)
        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
            <h2 class="text-lg font-semibold mb-4">Create Webhook</h2>
            <form wire:submit.prevent="createWebhook" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium">Name *</label>
                    <input wire:model="name" class="mt-1 w-full rounded-lg border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium">URL *</label>
                    <input wire:model="url" class="mt-1 w-full rounded-lg border-gray-300" placeholder="https://your-system.com/webhook">
                </div>
                <div>
                    <label class="block text-sm font-medium">Event *</label>
                    <select wire:model="event" class="mt-1 w-full rounded-lg border-gray-300">
                        <option value="booking_created">Booking Created</option>
                        <option value="emergency_dispatched">Emergency Dispatched</option>
                        <option value="referral_created">Referral Created</option>
                        <option value="facility_registered">Facility Registered</option>
                        <option value="crisis_detected">Crisis Detected</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium">Tenant *</label>
                    <select wire:model="tenantId" class="mt-1 w-full rounded-lg border-gray-300">
                        <option value="">Select tenant...</option>
                        @foreach($tenants as $tenant)
                            <option value="{{ $tenant['id'] }}">{{ $tenant['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg">Create</button>
            </form>
        </div>
    @endif

    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Event</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tenant</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Success</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Failures</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @foreach($webhooks as $webhook)
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium">{{ $webhook['name'] }}</td>
                        <td class="px-6 py-4 text-sm">{{ $webhook['event'] }}</td>
                        <td class="px-6 py-4 text-sm">{{ $webhook['tenant_id'] }}</td>
                        <td class="px-6 py-4 text-sm text-green-600">{{ $webhook['success_count'] }}</td>
                        <td class="px-6 py-4 text-sm text-red-600">{{ $webhook['failure_count'] }}</td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-0.5 text-xs rounded-full {{ $webhook['is_active'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                {{ $webhook['is_active'] ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <button wire:click="toggleActive({{ $webhook['id'] }})" class="text-blue-600 hover:underline text-xs">
                                {{ $webhook['is_active'] ? 'Disable' : 'Enable' }}
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>