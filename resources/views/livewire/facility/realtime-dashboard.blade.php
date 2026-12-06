<div wire:poll.{{ $pollInterval }}ms="loadData">
    <div class="p-6">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">{{ $facility['name'] ?? 'Facility' }} — Live View</h1>
            <span class="text-sm text-green-600 flex items-center gap-1">
                <span class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></span>
                Live
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Congestion Control --}}
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold mb-4">Current Status</h2>
                <p class="text-sm text-gray-500 mb-4">Patients see this when searching.</p>
                <div class="grid grid-cols-2 gap-2">
                    @foreach(['low', 'moderate', 'high', 'at_capacity'] as $status)
                        <button wire:click="updateCongestion('{{ $status }}')"
                                class="px-4 py-3 rounded-lg text-sm font-medium {{ $congestionStatus === $status ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700' }}">
                            {{ ucfirst(str_replace('_', ' ', $status)) }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Today's Bookings --}}
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold mb-4">📅 Today's Appointments ({{ count($todayBookings) }})</h2>
                <div class="space-y-2 max-h-96 overflow-y-auto">
                    @forelse($todayBookings as $booking)
                        <div class="flex justify-between items-center border-b pb-2">
                            <div>
                                <p class="text-sm font-medium">{{ $booking['patient_name'] }}</p>
                                <p class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($booking['scheduled_at'])->format('H:i') }}</p>
                            </div>
                            <span class="text-xs text-gray-500">{{ ucfirst($booking['status']) }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No appointments today.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Active Dispatches --}}
        @if(count($activeDispatches) > 0)
            <div class="bg-red-50 border border-red-200 rounded-xl p-6 mt-6">
                <h2 class="text-lg font-semibold text-red-700 mb-4">🚨 Active Dispatches</h2>
                @foreach($activeDispatches as $dispatch)
                    <div class="flex justify-between items-center border-b border-red-100 pb-2 mb-2">
                        <span class="text-sm font-medium">{{ ucfirst(str_replace('_', ' ', $dispatch['emergency_type'])) }}</span>
                        <span class="text-xs text-red-600">{{ $dispatch['status'] }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>