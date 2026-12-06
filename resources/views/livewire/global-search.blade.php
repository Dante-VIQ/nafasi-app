<div>
    <div class="mb-4">
        <div class="flex gap-2">
            <input type="text" wire:model.live="query" wire:keydown.enter="search"
                   placeholder="Search facilities, alerts, services..."
                   class="flex-1 rounded-lg border-gray-300 shadow-sm focus:border-blue-500 px-4 py-3">
            <button wire:click="search" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium">
                Search
            </button>
        </div>
        @error('query') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>

    @if($hasSearched)
        <div class="mb-3 flex justify-between items-center">
            <h3 class="text-lg font-semibold">Results ({{ $results['total'] ?? 0 }})</h3>
            <button wire:click="resetSearch" class="text-sm text-gray-500 hover:text-gray-700">✕ Clear</button>
        </div>

        {{-- Facilities --}}
        @if(!empty($results['facilities']))
            <h4 class="text-sm font-semibold text-gray-500 uppercase mt-4 mb-2">🏥 Facilities</h4>
            @foreach($results['facilities'] as $facility)
                <div class="bg-white rounded-lg shadow-sm p-4 mb-2">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="font-medium">{{ $facility['name'] }}</p>
                            <p class="text-sm text-gray-500">{{ ucfirst(str_replace('_', ' ', $facility['facility_type'])) }} · {{ $facility['location'] }}</p>
                        </div>
                        <span class="px-2 py-0.5 text-xs rounded-full 
                            {{ ($facility['congestion'] ?? '') === 'low' ? 'bg-green-100 text-green-700' : '' }}
                            {{ ($facility['congestion'] ?? '') === 'moderate' ? 'bg-yellow-100 text-yellow-700' : '' }}
                            {{ ($facility['congestion'] ?? '') === 'high' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-500' }}">
                            {{ $facility['congestion'] ? ucfirst($facility['congestion']) : 'Unknown' }}
                        </span>
                    </div>
                </div>
            @endforeach
        @endif

        {{-- Missing Persons --}}
        @if(!empty($results['alerts']))
            <h4 class="text-sm font-semibold text-gray-500 uppercase mt-4 mb-2">🚨 Missing Persons</h4>
            @foreach($results['alerts'] as $alert)
                <div class="bg-red-50 rounded-lg p-4 mb-2">
                    <p class="font-medium">{{ $alert['name'] }}</p>
                    <p class="text-sm text-gray-600">{{ $alert['description'] }}</p>
                    @if($alert['last_seen'])
                        <p class="text-xs text-gray-500 mt-1">📍 Last seen: {{ $alert['last_seen'] }}</p>
                    @endif
                </div>
            @endforeach
        @endif

        {{-- Surge Alerts --}}
        @if(!empty($results['surge']))
            <h4 class="text-sm font-semibold text-gray-500 uppercase mt-4 mb-2">⚠️ Health Alerts</h4>
            @foreach($results['surge'] as $alert)
                <div class="bg-yellow-50 rounded-lg p-4 mb-2">
                    <p class="font-medium">{{ ucfirst(str_replace('_', ' ', $alert['alert_type'])) }}</p>
                    <p class="text-sm text-gray-600">{{ $alert['message'] }}</p>
                </div>
            @endforeach
        @endif

        {{-- No Results --}}
        @if(($results['total'] ?? 0) === 0)
            <div class="text-center py-8 text-gray-500">
                No results found for "{{ $query }}".
            </div>
        @endif
    @endif
</div>