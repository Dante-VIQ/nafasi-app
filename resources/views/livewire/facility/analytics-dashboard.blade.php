<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Facility Analytics</h1>
            <p class="text-sm text-gray-500">Performance data for the last {{ $days }} days</p>
        </div>
        <select wire:model.live="days" class="rounded-lg border-gray-300 text-sm">
            <option value="7">7 days</option>
            <option value="30">30 days</option>
            <option value="90">90 days</option>
        </select>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Total Bookings</p>
            <p class="text-3xl font-bold text-gray-900">{{ $totalBookings }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Completed</p>
            <p class="text-3xl font-bold text-green-600">{{ $completedBookings }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Cancelled</p>
            <p class="text-3xl font-bold text-red-600">{{ $cancelledBookings }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Times Recommended</p>
            <p class="text-3xl font-bold text-blue-600">{{ $facilitySearches }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Bookings by Day --}}
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Bookings by Day</h2>
            @if(count($bookingsByDay) > 0)
                <div class="flex items-end space-x-1 h-48">
                    @php $maxDay = max(array_column($bookingsByDay, 'total')) ?: 1; @endphp
                    @foreach($bookingsByDay as $day)
                        <div class="flex-1 flex flex-col items-center" title="{{ $day['date'] }}: {{ $day['total'] }} bookings">
                            <div class="w-full bg-blue-400 rounded-t" style="height: {{ ($day['total'] / $maxDay) * 100 }}%"></div>
                            <span class="text-xs text-gray-400 mt-1 rotate-45 origin-top-left whitespace-nowrap">{{ \Carbon\Carbon::parse($day['date'])->format('M d') }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-500">No booking data available.</p>
            @endif
        </div>

        {{-- Peak Hours --}}
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Peak Booking Hours</h2>
            @if(count($bookingsByHour) > 0)
                <div class="flex items-end space-x-1 h-48">
                    @php $maxHour = max(array_column($bookingsByHour, 'total')) ?: 1; @endphp
                    @foreach($bookingsByHour as $hour)
                        <div class="flex-1 flex flex-col items-center" title="{{ $hour['hour'] }}:00 — {{ $hour['total'] }} bookings">
                            <div class="w-full bg-green-400 rounded-t" style="height: {{ ($hour['total'] / $maxHour) * 100 }}%"></div>
                            <span class="text-xs text-gray-400 mt-1">{{ $hour['hour'] }}h</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-500">No booking data available.</p>
            @endif
        </div>
    </div>

    {{-- Top Reasons --}}
    <div class="bg-white rounded-xl shadow-sm p-6 mt-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Top Reasons for Visits</h2>
        @if(count($topReasons) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($topReasons as $reason)
                    <div class="flex justify-between items-center bg-gray-50 rounded-lg p-3">
                        <span class="text-sm text-gray-700">{{ $reason['reason'] }}</span>
                        <span class="text-sm font-medium text-gray-900">{{ $reason['total'] }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-gray-500">No reason data available. Patients aren't providing reasons when booking.</p>
        @endif
    </div>

    <div class="bg-white rounded-xl shadow-sm p-6 mt-6">
    <h2 class="text-lg font-semibold text-gray-900 mb-4">Recent Patient Journeys</h2>
    <div class="space-y-3">
        @forelse($recentJourneys as $journey)
            <div class="flex items-center gap-3 text-sm">
                <span class="text-xs text-gray-400">{{ \Carbon\Carbon::parse($journey['occurred_at'])->format('H:i') }}</span>
                <span class="px-2 py-0.5 text-xs rounded-full bg-blue-100 text-blue-700">{{ $journey['stage'] }}</span>
                <span class="text-gray-600 truncate">{{ $journey['metadata']['text'] ?? '—' }}</span>
            </div>
        @empty
            <p class="text-sm text-gray-500">No patient journeys recorded yet.</p>
        @endforelse
    </div>
</div>
</div>