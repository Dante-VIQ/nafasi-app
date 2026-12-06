<div wire:poll.{{ $pollInterval }}ms="loadData">
    <div class="p-6">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Incident Command</h1>
                <p class="text-sm text-gray-500">Emergency operations center</p>
            </div>
            <span class="text-sm text-red-600 flex items-center gap-1">
                <span class="w-2 h-2 bg-red-500 rounded-full animate-pulse"></span>
                Live
            </span>
        </div>

        {{-- Key Metrics --}}
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-8">
            <div class="bg-red-50 rounded-xl p-5 text-center">
                <p class="text-sm text-red-700">Active Dispatches</p>
                <p class="text-4xl font-bold text-red-700">{{ $activeDispatches }}</p>
            </div>
            <div class="bg-orange-50 rounded-xl p-5 text-center">
                <p class="text-sm text-orange-700">Critical (24h)</p>
                <p class="text-4xl font-bold text-orange-700">{{ $criticalInteractions }}</p>
            </div>
            <div class="bg-green-50 rounded-xl p-5 text-center">
                <p class="text-sm text-green-700">Responders</p>
                <p class="text-4xl font-bold text-green-700">{{ $availableResponders }}</p>
            </div>
            <div class="bg-blue-50 rounded-xl p-5 text-center">
                <p class="text-sm text-blue-700">Riders</p>
                <p class="text-4xl font-bold text-blue-700">{{ $availableRiders }}</p>
            </div>
            <div class="bg-red-100 rounded-xl p-5 text-center">
                <p class="text-sm text-red-800">At Capacity</p>
                <p class="text-4xl font-bold text-red-800">{{ $facilitiesAtCapacity }}</p>
            </div>
        </div>

        {{-- Active Dispatches --}}
        <div class="bg-white rounded-xl shadow-sm p-6 mb-8">
            <h2 class="text-lg font-semibold text-red-700 mb-4">🚨 Active Dispatches</h2>
            @forelse($dispatches as $dispatch)
                <div class="border-l-4 border-red-500 bg-red-50 rounded-lg p-4 mb-3">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="font-bold">{{ ucfirst(str_replace('_', ' ', $dispatch['emergency_type'])) }}</p>
                            <p class="text-sm text-gray-600">Status: {{ $dispatch['status'] }}</p>
                        </div>
                        <span class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($dispatch['created_at'])->diffForHumans() }}</span>
                    </div>
                </div>
            @empty
                <p class="text-gray-500">No active dispatches.</p>
            @endforelse
        </div>

        {{-- Recent Critical Cases --}}
        <div class="bg-white rounded-xl shadow-sm p-6 mb-8">
            <h2 class="text-lg font-semibold text-orange-700 mb-4">⚠️ Recent Critical Cases</h2>
            @forelse($recentCritical as $case)
                <div class="flex justify-between items-center border-b pb-2 mb-2">
                    <p class="text-sm text-gray-900">{{ $case['anonymized_text'] }}</p>
                    <span class="text-xs text-gray-400">{{ \Carbon\Carbon::parse($case['created_at'])->diffForHumans() }}</span>
                </div>
            @empty
                <p class="text-gray-500">No critical cases in the last 24 hours.</p>
            @endforelse
        </div>

        {{-- Resource Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold mb-4">👨‍⚕️ Responders</h2>
                <div class="space-y-2 max-h-64 overflow-y-auto">
                    @foreach($responders as $responder)
                        <div class="flex justify-between text-sm">
                            <span>{{ $responder['name'] }}</span>
                            <span class="text-xs text-gray-500">{{ $responder['qualification'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold mb-4">🏍️ Riders</h2>
                <div class="space-y-2 max-h-64 overflow-y-auto">
                    @foreach($riders as $rider)
                        <div class="flex justify-between text-sm">
                            <span>{{ $rider['name'] }}</span>
                            <span class="text-xs text-gray-500">{{ $rider['motorbike_registration'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold mb-4">🏥 Facilities</h2>
                <div class="space-y-2 max-h-64 overflow-y-auto">
                    @foreach($facilities as $facility)
                        <div class="flex justify-between text-sm">
                            <span>{{ $facility['name'] }}</span>
                            <span class="px-2 py-0.5 text-xs rounded-full 
                                {{ $facility['congestion_status'] === 'low' ? 'bg-green-100 text-green-700' : '' }}
                                {{ $facility['congestion_status'] === 'moderate' ? 'bg-yellow-100 text-yellow-700' : '' }}
                                {{ $facility['congestion_status'] === 'high' ? 'bg-orange-100 text-orange-700' : '' }}
                                {{ $facility['congestion_status'] === 'at_capacity' ? 'bg-red-100 text-red-700' : '' }}">
                                {{ $facility['congestion_status'] ? ucfirst($facility['congestion_status']) : 'Unknown' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>