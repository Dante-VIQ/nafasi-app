<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Backup & Recovery</h1>
        <button wire:click="backupAll" wire:loading.attr="disabled" class="bg-blue-600 text-white px-4 py-2 rounded-lg">
            <span wire:loading.remove wire:target="backupAll">🔄 Backup All Tenants</span>
            <span wire:loading wire:target="backupAll">Backing up...</span>
        </button>
    </div>

    @if($backupMessage)
        <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6 rounded-r-lg">
            <p class="text-blue-700">{{ $backupMessage }}</p>
        </div>
    @endif

    {{-- Tenant Backup Status --}}
    <div class="bg-white rounded-xl shadow-sm p-6 mb-8">
        <h2 class="text-lg font-semibold mb-4">Tenant Backup Status</h2>
        <div class="space-y-3">
            @foreach($tenants as $tenant)
                <div class="flex justify-between items-center border-b pb-2">
                    <div>
                        <p class="font-medium">{{ $tenant['name'] }}</p>
                        <p class="text-xs text-gray-500">Last backup: {{ $tenant['latest_backup'] }}</p>
                    </div>
                    <span class="text-sm text-gray-500">{{ $tenant['size'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Backup Files --}}
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-lg font-semibold mb-4">Backup Files</h2>
        <div class="space-y-3 max-h-96 overflow-y-auto">
            @forelse($backups as $backup)
                <div class="flex justify-between items-center border-b pb-2">
                    <div>
                        <p class="text-sm font-medium">{{ $backup['name'] }}</p>
                        <p class="text-xs text-gray-500">{{ round($backup['size'] / 1024, 1) }} KB · {{ \Carbon\Carbon::createFromTimestamp($backup['created'])->diffForHumans() }}</p>
                    </div>
                    <button wire:click="download('{{ $backup['name'] }}')" class="text-blue-600 hover:text-blue-800 text-sm">⬇️ Download</button>
                </div>
            @empty
                <p class="text-gray-500">No backups available.</p>
            @endforelse
        </div>
    </div>
</div>