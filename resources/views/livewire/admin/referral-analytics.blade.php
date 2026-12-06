<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Referral Chain Analytics</h1>
            <p class="text-sm text-gray-500">How patients move between facilities</p>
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
            <p class="text-sm text-gray-500">Total Referrals</p>
            <p class="text-3xl font-bold text-gray-900">{{ $totalReferrals }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Accepted</p>
            <p class="text-3xl font-bold text-green-600">{{ $acceptedReferrals }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Rejected</p>
            <p class="text-3xl font-bold text-red-600">{{ $rejectedReferrals }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Pending</p>
            <p class="text-3xl font-bold text-yellow-600">{{ $pendingReferrals }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Referrals by Day --}}
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Referrals by Day</h2>
            @if(count($referralsByDay) > 0)
                <div class="flex items-end space-x-1 h-48">
                    @php $maxDay = max(array_column($referralsByDay, 'total')) ?: 1; @endphp
                    @foreach($referralsByDay as $day)
                        <div class="flex-1 flex flex-col items-center" title="{{ $day['date'] }}: {{ $day['total'] }}">
                            <div class="w-full bg-purple-400 rounded-t" style="height: {{ ($day['total'] / $maxDay) * 100 }}%"></div>
                            <span class="text-xs text-gray-400 mt-1 rotate-45 origin-top-left whitespace-nowrap">{{ \Carbon\Carbon::parse($day['date'])->format('M d') }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-500">No referrals in this period.</p>
            @endif
        </div>

        {{-- Referrals by Type --}}
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Referrals by Type</h2>
            @foreach($referralsByType as $type)
                <div class="flex justify-between text-sm py-1">
                    <span>{{ ucfirst(str_replace('_', ' ', $type['referral_type'])) }}</span>
                    <span class="font-medium">{{ $type['total'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Top Referring Facilities --}}
    <div class="bg-white rounded-xl shadow-sm p-6 mt-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Top Referring Facilities</h2>
        <div class="space-y-3">
            @foreach($topReferringFacilities as $facility)
                <div class="flex justify-between items-center">
                    <span class="text-sm text-gray-700">{{ $facility['name'] }}</span>
                    <span class="text-sm font-medium">{{ $facility['total'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Top Receiving Facilities --}}
    <div class="bg-white rounded-xl shadow-sm p-6 mt-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Top Receiving Facilities</h2>
        <div class="space-y-3">
            @foreach($topReceivingFacilities as $facility)
                <div class="flex justify-between items-center">
                    <span class="text-sm text-gray-700">{{ $facility['name'] }}</span>
                    <span class="text-sm font-medium">{{ $facility['total'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>