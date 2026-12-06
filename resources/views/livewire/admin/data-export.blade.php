<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Data Export & Portability</h1>

    @if(session()->has('message'))
        <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-r-lg">
            <p class="text-green-700">{{ session('message') }}</p>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        {{-- Export Form --}}
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="text-lg font-semibold mb-4">Create Export</h2>
            <form wire:submit.prevent="export" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium">Tenant *</label>
                    <select wire:model="selectedTenantId" class="mt-1 w-full rounded-lg border-gray-300">
                        <option value="">Select tenant...</option>
                        @foreach($tenants as $tenant)
                            <option value="{{ $tenant['id'] }}">{{ $tenant['name'] }}</option>
                        @endforeach
                    </select>
                    @error('selectedTenantId') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium">Format</label>
                    <select wire:model="exportType" class="mt-1 w-full rounded-lg border-gray-300">
                        <option value="json">JSON (Full Export)</option>
                        <option value="csv">CSV (Specific Data)</option>
                    </select>
                </div>

                @if($exportType === 'csv')
                    <div>
                        <label class="block text-sm font-medium">Data Type</label>
                        <select wire:model="dataType" class="mt-1 w-full rounded-lg border-gray-300">
                            <option value="facilities">Facilities</option>
                            <option value="appointments">Appointments</option>
                            <option value="referrals">Referrals</option>
                            <option value="dispatches">Emergency Dispatches</option>
                        </select>
                    </div>
                @endif

                <button type="submit" class="w-full px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium">
                    Generate Export
                </button>
            </form>
        </div>

        {{-- Export History --}}
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="text-lg font-semibold mb-4">Export History</h2>
            <div class="space-y-3 max-h-96 overflow-y-auto">
                @forelse($exportHistory as $file)
                    <div class="flex justify-between items-center border-b pb-2">
                        <div>
                            <p class="text-sm font-medium">{{ $file['name'] }}</p>
                            <p class="text-xs text-gray-500">{{ round($file['size'] / 1024, 1) }} KB · {{ \Carbon\Carbon::createFromTimestamp($file['created'])->diffForHumans() }}</p>
                        </div>
                        <button wire:click="download('{{ $file['name'] }}')" class="text-blue-600 hover:text-blue-800 text-sm">⬇️ Download</button>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No exports yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>