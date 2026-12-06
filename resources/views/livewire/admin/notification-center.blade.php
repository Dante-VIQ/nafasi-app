<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Notification Center</h1>
        <button wire:click="$toggle('showCreateForm')" class="bg-blue-600 text-white px-4 py-2 rounded-lg">
            + New Notification
        </button>
    </div>

    @if(session()->has('message'))
        <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-r-lg">
            <p class="text-green-700">{{ session('message') }}</p>
        </div>
    @endif

    {{-- Create Form --}}
    @if($showCreateForm)
        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
            <h2 class="text-lg font-semibold mb-4">Send Notification</h2>
            <form wire:submit.prevent="sendNotification" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium">Title *</label>
                    <input wire:model="title" class="mt-1 w-full rounded-lg border-gray-300">
                    @error('title') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium">Message *</label>
                    <textarea wire:model="message" rows="4" class="mt-1 w-full rounded-lg border-gray-300"></textarea>
                    @error('message') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium">Type</label>
                        <select wire:model="type" class="mt-1 w-full rounded-lg border-gray-300">
                            <option value="info">Info</option>
                            <option value="warning">Warning</option>
                            <option value="maintenance">Maintenance</option>
                            <option value="alert">Alert</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Target</label>
                        <select wire:model="targetType" class="mt-1 w-full rounded-lg border-gray-300">
                            <option value="all">All Tenants</option>
                            <option value="tenant">Specific Tenant</option>
                        </select>
                    </div>
                </div>
                @if($targetType === 'tenant')
                    <div>
                        <label class="block text-sm font-medium">Select Tenant</label>
                        <select wire:model="targetId" class="mt-1 w-full rounded-lg border-gray-300">
                            <option value="">Select...</option>
                            @foreach($tenants as $tenant)
                                <option value="{{ $tenant['id'] }}">{{ $tenant['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="$toggle('showCreateForm')" class="px-4 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg">Send</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Notifications List --}}
    <div class="space-y-3">
        @forelse($notifications as $notification)
            @php
                $colors = [
                    'info'        => 'border-blue-500 bg-blue-50',
                    'warning'     => 'border-yellow-500 bg-yellow-50',
                    'maintenance' => 'border-orange-500 bg-orange-50',
                    'alert'       => 'border-red-500 bg-red-50',
                ];
            @endphp
            <div class="border-l-4 {{ $colors[$notification['type']] ?? 'border-gray-300' }} bg-white rounded-lg shadow-sm p-4">
                <div class="flex justify-between items-start">
                    <div>
                        <h3 class="font-semibold">{{ $notification['title'] }}</h3>
                        <p class="text-sm text-gray-600 mt-1">{{ $notification['message'] }}</p>
                        <p class="text-xs text-gray-400 mt-2">
                            Target: {{ $notification['target_type'] }} | {{ \Carbon\Carbon::parse($notification['created_at'])->diffForHumans() }}
                        </p>
                    </div>
                    <button wire:click="dismissNotification({{ $notification['id'] }})" class="text-gray-400 hover:text-red-500">✕</button>
                </div>
            </div>
        @empty
            <p class="text-gray-500">No notifications sent.</p>
        @endforelse
    </div>
</div>