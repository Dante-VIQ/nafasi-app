<div wire:poll.{{ $pollInterval }}ms="loadStats">
    <div class="p-6">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">{{ tenant()->name ?? 'County Dashboard' }}</h1>
                <p class="text-sm text-gray-500">Real-time overview of your healthcare network</p>
            </div>
            <a href="{{ route('tenant.live') }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700">
                🔴 Live View
            </a>
        </div>

        {{-- Key Stats --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-white rounded-xl shadow-sm p-5">
                <p class="text-sm text-gray-500">Active Facilities</p>
                <p class="text-3xl font-bold text-gray-900">{{ $activeFacilities }}<span class="text-sm text-gray-400">/{{ $totalFacilities }}</span></p>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-5">
                <p class="text-sm text-gray-500">Users</p>
                <p class="text-3xl font-bold text-gray-900">{{ $totalUsers }}</p>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-5">
                <p class="text-sm text-gray-500">Bookings Today</p>
                <p class="text-3xl font-bold text-blue-600">{{ $bookingsToday }}</p>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-5">
                <p class="text-sm text-gray-500">Searches Today</p>
                <p class="text-3xl font-bold text-green-600">{{ $searchesToday }}</p>
            </div>
        </div>

        @if($criticalCasesToday > 0)
            <div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-8">
                <p class="text-red-700">
                    <strong>{{ $criticalCasesToday }} critical cases</strong> today require attention.
                </p>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Recent Searches --}}
            <div class="lg:col-span-2 bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Recent Searches</h2>
                <div class="space-y-3">
                    @forelse($recentSearches as $search)
                        @php
                            $riskLevel = $search['risk_assessment']['level'] ?? 'routine';
                            $borderColor = $riskLevel === 'critical' ? 'border-red-500' : 'border-gray-300';
                        @endphp
                        <div class="border-l-2 {{ $borderColor }} pl-3">
                            <p class="text-sm text-gray-900">{{ $search['anonymized_text'] }}</p>
                            <div class="flex items-center gap-3 mt-1">
                                <span class="text-xs text-gray-500">{{ round($search['confidence'] * 100) }}% confidence</span>
                                @if($riskLevel === 'critical')
                                    <span class="text-xs text-red-600 font-medium">Critical</span>
                                @endif
                                <span class="text-xs text-gray-400">{{ \Carbon\Carbon::parse($search['created_at'])->diffForHumans() }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No searches yet.</p>
                    @endforelse
                </div>
            </div>

            {{-- Congestion Summary --}}
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Facility Congestion</h2>
                <div class="space-y-3">
                    @foreach(['low', 'moderate', 'high', 'at_capacity'] as $status)
                        @php $count = $congestionSummary[$status] ?? 0; @endphp
                        <div class="flex items-center justify-between">
                            <span class="text-sm capitalize">{{ str_replace('_', ' ', $status) }}</span>
                            <span class="text-sm font-medium">{{ $count }}</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            @php $maxCongestion = max($congestionSummary ?: [0]) ?: 1; @endphp
                            <div class="h-2 rounded-full {{ $status === 'low' ? 'bg-green-500' : '' }}{{ $status === 'moderate' ? 'bg-yellow-500' : '' }}{{ $status === 'high' ? 'bg-orange-500' : '' }}{{ $status === 'at_capacity' ? 'bg-red-500' : '' }}"
                                 style="width: {{ ($count / $maxCongestion) * 100 }}%"></div>
                        </div>
                    @endforeach
                </div>

                <hr class="my-4">

                <h3 class="text-sm font-semibold text-gray-700 mb-2">Recent Dispatches</h3>
                @forelse($recentDispatches as $dispatch)
                    <div class="flex justify-between items-center text-sm py-1">
                        <span>{{ ucfirst(str_replace('_', ' ', $dispatch['emergency_type'])) }}</span>
                        <span class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($dispatch['created_at'])->diffForHumans() }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No dispatches yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>