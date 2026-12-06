<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Inventory & Capabilities</h1>
        <button wire:click="$toggle('showAddForm')" class="bg-blue-600 text-white px-4 py-2 rounded-lg">
            + Add Item
        </button>
    </div>

    @if(session()->has('message'))
        <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-r-lg">
            <p class="text-green-700">{{ session('message') }}</p>
        </div>
    @endif

    @if($showAddForm)
        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
            <h2 class="text-lg font-semibold mb-4">Add Inventory Item</h2>
            <form wire:submit.prevent="addItem" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium">Item Type</label>
                    <select wire:model="item_type" class="mt-1 w-full rounded-lg border-gray-300">
                        <option value="drug">Drug</option>
                        <option value="equipment">Equipment</option>
                        <option value="supply">Supply</option>
                        <option value="vaccine">Vaccine</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium">Item Name *</label>
                    <input wire:model="item_name" class="mt-1 w-full rounded-lg border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium">Quantity</label>
                    <input type="number" wire:model="quantity" class="mt-1 w-full rounded-lg border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium">Minimum Stock</label>
                    <input type="number" wire:model="minimum_stock" class="mt-1 w-full rounded-lg border-gray-300">
                </div>
                <label class="flex items-center gap-2">
                    <input type="checkbox" wire:model="is_critical" class="rounded">
                    <span class="text-sm">Critical for routing</span>
                </label>
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg">Add</button>
            </form>
        </div>
    @endif

    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Item</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Quantity</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Stock Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Critical</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @foreach($inventory as $item)
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium">{{ $item['item_name'] }}</td>
                        <td class="px-6 py-4 text-sm">{{ $item['item_type'] }}</td>
                        <td class="px-6 py-4 text-sm">
                            <input type="number" value="{{ $item['quantity'] }}" 
                                   wire:change="updateQuantity({{ $item['id'] }}, $event.target.value)"
                                   class="w-20 rounded border-gray-300 text-sm">
                            {{ $item['unit'] }}
                        </td>
                        <td class="px-6 py-4">
                            @if($item['quantity'] === 0)
                                <span class="px-2 py-0.5 text-xs rounded-full bg-red-100 text-red-700">Out of Stock</span>
                            @elseif($item['quantity'] <= $item['minimum_stock'])
                                <span class="px-2 py-0.5 text-xs rounded-full bg-yellow-100 text-yellow-700">Low Stock</span>
                            @else
                                <span class="px-2 py-0.5 text-xs rounded-full bg-green-100 text-green-700">In Stock</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if($item['is_critical'])
                                <span class="text-red-600">●</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <button wire:click="toggleAvailability({{ $item['id'] }})" class="text-blue-600 hover:underline text-xs">
                                {{ $item['is_available'] ? 'Disable' : 'Enable' }}
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>