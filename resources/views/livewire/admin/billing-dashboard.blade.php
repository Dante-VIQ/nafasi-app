<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Billing & Subscriptions</h1>

    @if(session()->has('message'))
        <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-r-lg">
            <p class="text-green-700">{{ session('message') }}</p>
        </div>
    @endif

    {{-- Filter --}}
    <div class="bg-white rounded-lg shadow-sm p-4 mb-6">
        <select wire:model.live="filterStatus" class="rounded-lg border-gray-300 text-sm">
            <option value="">All Statuses</option>
            <option value="trialing">Trialing</option>
            <option value="active">Active</option>
            <option value="past_due">Past Due</option>
            <option value="cancelled">Cancelled</option>
        </select>
    </div>

    {{-- Subscriptions Table --}}
    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tenant</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Plan</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Period End</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse($subscriptions as $subscription)
                    @php
                        $tenant = collect($tenants)->firstWhere('id', $subscription['tenant_id']);
                    @endphp
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium">{{ $tenant['name'] ?? $subscription['tenant_id'] }}</td>
                        <td class="px-6 py-4 text-sm capitalize">{{ $subscription['plan'] }}</td>
                        <td class="px-6 py-4 text-sm">{{ $subscription['currency'] }} {{ $subscription['amount'] }}</td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-0.5 text-xs rounded-full 
                                {{ $subscription['status'] === 'active' ? 'bg-green-100 text-green-700' : '' }}
                                {{ $subscription['status'] === 'trialing' ? 'bg-blue-100 text-blue-700' : '' }}
                                {{ $subscription['status'] === 'past_due' ? 'bg-red-100 text-red-700' : '' }}
                                {{ $subscription['status'] === 'cancelled' ? 'bg-gray-100 text-gray-600' : '' }}">
                                {{ ucfirst($subscription['status']) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            {{ $subscription['current_period_end'] ? \Carbon\Carbon::parse($subscription['current_period_end'])->format('d M Y') : '—' }}
                        </td>
                        <td class="px-6 py-4 text-right">
                            @if($subscription['status'] === 'trialing' || $subscription['status'] === 'past_due')
                                <button wire:click="activateSubscription({{ $subscription['id'] }})" class="text-green-600 hover:underline text-xs mr-2">Activate</button>
                            @endif
                            @if($subscription['status'] === 'active')
                                <button wire:click="markPastDue({{ $subscription['id'] }})" class="text-yellow-600 hover:underline text-xs mr-2">Past Due</button>
                                <button wire:click="cancelSubscription({{ $subscription['id'] }})" class="text-red-600 hover:underline text-xs">Cancel</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">No subscriptions found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>