<div wire:poll.{{ $pollInterval }}ms="loadData">
    <div class="p-6">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Live Activity</h1>
            <span class="text-sm text-green-600 flex items-center gap-1">
                <span class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></span>
                Live
            </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Recent Searches --}}
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold mb-4">🔍 Recent Searches</h2>
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    @forelse($recentSearches as $search)
                        @php
                            $riskLevel = $search['risk_assessment']['level'] ?? 'routine';
                            $borderColor = $riskLevel === 'critical' ? 'border-red-500' : 'border-gray-300';
                        @endphp
                        <div class="border-l-2 {{ $borderColor }} pl-3">
                            <p class="text-sm text-gray-900">{{ $search['anonymized_text'] }}</p>
                            <div class="flex items-center gap-3 mt-1">
                                <span class="text-xs text-gray-500">{{ strtoupper($search['language']) }}</span>
                                <span class="text-xs text-gray-500">{{ round($search['confidence'] * 100) }}%
                                    confidence</span>
<span class="text-xs text-gray-400">{{ \Carbon\Carbon::parse($search['created_at'])->diffForHumans() }}</span>
                                
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No searches yet.</p>
                    @endforelse
                </div>
            </div>

            {{-- Recent Bookings --}}
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold mb-4">📅 Recent Bookings</h2>
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    @forelse($recentBookings as $booking)
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-sm font-medium">{{ $booking['patient_name'] }}</p>
<p class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($booking['scheduled_at'])->format('H:i') }}</p>
                            </div>
                            <span
                                class="px-2 py-0.5 text-xs rounded-full {{ $booking['status'] === 'confirmed' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">
                                {{ ucfirst($booking['status']) }}
                            </span>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No bookings today.</p>
                    @endforelse
                </div>
            </div>

            {{-- Emergency Dispatches --}}
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold mb-4">🚨 Emergency Dispatches</h2>
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    @forelse($recentDispatches as $dispatch)
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-sm font-medium">
                                    {{ ucfirst(str_replace('_', ' ', $dispatch['emergency_type'])) }}</p>
<p class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($dispatch['created_at'])->diffForHumans() }}</p>
                            </div>
                            <span
                                class="px-2 py-0.5 text-xs rounded-full {{ $dispatch['urgency'] === 'immediate' ? 'bg-red-100 text-red-700' : 'bg-orange-100 text-orange-700' }}">
                                {{ ucfirst($dispatch['urgency']) }}
                            </span>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No dispatches today.</p>
                    @endforelse
                </div>
            </div>

            {{-- Active Escalations --}}
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold mb-4">⚡ Active Escalations</h2>
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    @forelse($recentEscalations as $escalation)
                        <div class="border-l-2 border-red-500 pl-3">
                            <p class="text-sm text-gray-900">{{ $escalation['anonymized_text'] }}</p>
                            <p class="text-xs text-red-600 mt-1">{{ ucfirst($escalation['escalation_level']) }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No active escalations.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>