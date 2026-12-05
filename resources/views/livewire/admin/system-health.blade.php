<div wire:poll.{{ $pollInterval }}ms="checkHealth">
    <div class="p-6">
        <h1 class="text-2xl font-bold mb-6">System Health Monitoring</h1>

        {{-- Health Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            {{-- Database --}}
            <div class="bg-white rounded-xl shadow-sm p-5">
                <div class="flex items-center gap-2 mb-3">
                    <span class="w-3 h-3 rounded-full {{ $health['database']['status'] === 'healthy' ? 'bg-green-500' : 'bg-red-500' }}"></span>
                    <h2 class="font-semibold">Database</h2>
                </div>
                <p class="text-sm text-gray-500">Status: <span class="font-medium">{{ ucfirst($health['database']['status'] ?? 'unknown') }}</span></p>
                @if(isset($health['database']['latency']))
                    <p class="text-sm text-gray-500">Latency: {{ $health['database']['latency'] }}</p>
                @endif
            </div>

            {{-- Tenants --}}
            <div class="bg-white rounded-xl shadow-sm p-5">
                <div class="flex items-center gap-2 mb-3">
                    <span class="w-3 h-3 rounded-full {{ ($health['tenants']['status'] ?? '') === 'healthy' ? 'bg-green-500' : 'bg-yellow-500' }}"></span>
                    <h2 class="font-semibold">Tenants</h2>
                </div>
                <p class="text-sm text-gray-500">
                    Healthy: {{ $health['tenants']['healthy'] ?? 0 }} / 
                    Unhealthy: {{ $health['tenants']['unhealthy'] ?? 0 }}
                </p>
                @if(!empty($health['tenants']['errors']))
                    <div class="mt-2">
                        @foreach($health['tenants']['errors'] as $error)
                            <p class="text-xs text-red-600">{{ $error }}</p>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- ML Service --}}
            <div class="bg-white rounded-xl shadow-sm p-5">
                <div class="flex items-center gap-2 mb-3">
                    <span class="w-3 h-3 rounded-full {{ ($health['ml_service']['status'] ?? '') === 'healthy' ? 'bg-green-500' : 'bg-red-500' }}"></span>
                    <h2 class="font-semibold">ML Service</h2>
                </div>
                <p class="text-sm text-gray-500">Status: <span class="font-medium">{{ ucfirst($health['ml_service']['status'] ?? 'unknown') }}</span></p>
            </div>

            {{-- Queue --}}
            <div class="bg-white rounded-xl shadow-sm p-5">
                <div class="flex items-center gap-2 mb-3">
                    <span class="w-3 h-3 rounded-full {{ ($health['queue']['status'] ?? '') === 'healthy' ? 'bg-green-500' : 'bg-yellow-500' }}"></span>
                    <h2 class="font-semibold">Queue</h2>
                </div>
                <p class="text-sm text-gray-500">Pending: {{ $health['queue']['pending'] ?? 0 }}</p>
                <p class="text-sm text-gray-500">Failed: {{ $health['queue']['failed'] ?? 0 }}</p>
            </div>

            {{-- Storage --}}
            <div class="bg-white rounded-xl shadow-sm p-5">
                <div class="flex items-center gap-2 mb-3">
                    <span class="w-3 h-3 rounded-full {{ ($health['storage']['status'] ?? '') === 'healthy' ? 'bg-green-500' : 'bg-yellow-500' }}"></span>
                    <h2 class="font-semibold">Storage</h2>
                </div>
                <p class="text-sm text-gray-500">Used: {{ $health['storage']['used_percent'] ?? 'N/A' }}%</p>
                <p class="text-sm text-gray-500">Free: {{ $health['storage']['free_gb'] ?? 'N/A' }} GB</p>
            </div>

            {{-- Error Rate --}}
            <div class="bg-white rounded-xl shadow-sm p-5">
                <div class="flex items-center gap-2 mb-3">
                    <span class="w-3 h-3 rounded-full {{ ($health['error_rate']['status'] ?? '') === 'healthy' ? 'bg-green-500' : 'bg-red-500' }}"></span>
                    <h2 class="font-semibold">Error Rate (1h)</h2>
                </div>
                <p class="text-sm text-gray-500">{{ $health['error_rate']['error_rate'] ?? 'N/A' }}%</p>
                <p class="text-sm text-gray-500">{{ $health['error_rate']['errors'] ?? 0 }} errors / {{ $health['error_rate']['total'] ?? 0 }} total</p>
            </div>
        </div>

        {{-- Refresh Button --}}
        <div class="mt-6">
            <button wire:click="checkHealth" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                🔄 Refresh Health Check
            </button>
        </div>
    </div>
</div>