<div wire:poll.{{ $pollInterval }}ms="loadData">
    <div class="p-6">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Capacity & Load Balancing</h1>
                <p class="text-sm text-gray-500">Real-time facility congestion across the network</p>
            </div>
            <span class="text-sm text-green-600 flex items-center gap-1">
                <span class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></span>
                Live
            </span>
        </div>

        {{-- Congestion Summary --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-green-50 rounded-xl p-5">
                <p class="text-sm text-green-700">Low Wait</p>
                <p class="text-3xl font-bold text-green-700">{{ $congestionSummary['low'] ?? 0 }}</p>
            </div>
            <div class="bg-yellow-50 rounded-xl p-5">
                <p class="text-sm text-yellow-700">Moderate</p>
                <p class="text-3xl font-bold text-yellow-700">{{ $congestionSummary['moderate'] ?? 0 }}</p>
            </div>
            <div class="bg-orange-50 rounded-xl p-5">
                <p class="text-sm text-orange-700">High</p>
                <p class="text-3xl font-bold text-orange-700">{{ $congestionSummary['high'] ?? 0 }}</p>
            </div>
            <div class="bg-red-50 rounded-xl p-5">
                <p class="text-sm text-red-700">At Capacity</p>
                <p class="text-3xl font-bold text-red-700">{{ $congestionSummary['at_capacity'] ?? 0 }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Overloaded Facilities --}}
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold text-red-700 mb-4">⚠️ Overloaded Facilities</h2>
                <div class="space-y-3">
                    @forelse($overloadedFacilities as $facility)
                        <div class="flex justify-between items-center border-l-4 border-red-500 pl-3">
                            <div>
                                <p class="text-sm font-medium">{{ $facility['name'] }}</p>
                                <p class="text-xs text-gray-500">{{ ucfirst(str_replace('_', ' ', $facility['facility_type'])) }}</p>
                            </div>
                            <span class="px-2 py-0.5 text-xs rounded-full 
                                {{ $facility['congestion_status'] === 'high' ? 'bg-orange-100 text-orange-700' : 'bg-red-100 text-red-700' }}">
                                {{ $facility['congestion_status'] === 'high' ? 'High' : 'Full' }}
                            </span>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No overloaded facilities. 🎉</p>
                    @endforelse
                </div>
            </div>

            {{-- Available Facilities --}}
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold text-green-700 mb-4">✅ Available Capacity</h2>
                <div class="space-y-3">
                    @forelse($availableFacilities as $facility)
                        <div class="flex justify-between items-center border-l-4 border-green-500 pl-3">
                            <div>
                                <p class="text-sm font-medium">{{ $facility['name'] }}</p>
                                <p class="text-xs text-gray-500">{{ ucfirst(str_replace('_', ' ', $facility['facility_type'])) }}</p>
                            </div>
                            <span class="px-2 py-0.5 text-xs rounded-full 
                                {{ $facility['congestion_status'] === 'low' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">
                                {{ $facility['congestion_status'] === 'low' ? 'Low' : 'Moderate' }}
                            </span>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No facilities with available capacity.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Suggested Routing --}}
        @php $suggested = $this->suggestFacility(); @endphp
        @if($suggested)
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-6 mt-8">
                <h2 class="text-lg font-semibold text-blue-900 mb-2">💡 Current Best Routing</h2>
                <p class="text-blue-800">
                    Route new patients to <strong>{{ $suggested['name'] }}</strong> — currently low wait time.
                </p>
            </div>
        @endif

        {{-- All Facilities Table --}}
        <div class="bg-white rounded-xl shadow-sm p-6 mt-8">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">All Facilities</h2>
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Congestion</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Routing Priority</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Last Updated</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach($facilities as $facility)
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium">{{ $facility['name'] }}</td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ ucfirst(str_replace('_', ' ', $facility['facility_type'])) }}</td>
                            <td class="px-6 py-4">
                                @php
                                    $colors = [
                                        'low' => 'bg-green-100 text-green-700',
                                        'moderate' => 'bg-yellow-100 text-yellow-700',
                                        'high' => 'bg-orange-100 text-orange-700',
                                        'at_capacity' => 'bg-red-100 text-red-700',
                                    ];
                                @endphp
                                <span class="px-2 py-0.5 text-xs rounded-full {{ $colors[$facility['congestion_status']] ?? 'bg-gray-100 text-gray-500' }}">
                                    {{ $facility['congestion_status'] ? ucfirst($facility['congestion_status']) : 'Unknown' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm">{{ $facility['routing_priority'] }}</td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $facility['updated_at'] ? \Carbon\Carbon::parse($facility['updated_at'])->diffForHumans() : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>