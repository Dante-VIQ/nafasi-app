<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Regional Health Insights</h1>
            <p class="text-sm text-gray-500">Aggregated anonymized data across all tenants</p>
        </div>
        <select wire:model.live="days" class="rounded-lg border-gray-300 text-sm">
            <option value="7">7 days</option>
            <option value="30">30 days</option>
            <option value="90">90 days</option>
        </select>
    </div>

    {{-- Key Totals --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Total Interactions</p>
            <p class="text-3xl font-bold text-gray-900">{{ $totalInteractions }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Critical Cases</p>
            <p class="text-3xl font-bold text-red-600">{{ $totalCritical }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">High Risk Cases</p>
            <p class="text-3xl font-bold text-orange-600">{{ $totalHighRisk }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Active Tenants</p>
            <p class="text-3xl font-bold text-blue-600">{{ $totalTenants }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        {{-- Interactions by Day --}}
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Interactions by Day</h2>
            @if(count($interactionsByDay) > 0)
                <div class="flex items-end space-x-1 h-48">
                    @php $maxDay = max(array_column($interactionsByDay, 'total')) ?: 1; @endphp
                    @foreach($interactionsByDay as $day)
                        <div class="flex-1 flex flex-col items-center" title="{{ $day['date'] }}: {{ $day['total'] }}">
                            <div class="w-full bg-blue-400 rounded-t" style="height: {{ ($day['total'] / $maxDay) * 100 }}%"></div>
                            <span class="text-xs text-gray-400 mt-1 rotate-45 origin-top-left whitespace-nowrap">{{ \Carbon\Carbon::parse($day['date'])->format('M d') }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-500">No data available.</p>
            @endif
        </div>

        {{-- Critical by Day --}}
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Critical Cases by Day</h2>
            @if(count($criticalByDay) > 0)
                <div class="flex items-end space-x-1 h-48">
                    @php $maxCritical = max(array_column($criticalByDay, 'total')) ?: 1; @endphp
                    @foreach($criticalByDay as $day)
                        <div class="flex-1 flex flex-col items-center" title="{{ $day['date'] }}: {{ $day['total'] }} critical">
                            <div class="w-full bg-red-400 rounded-t" style="height: {{ ($day['total'] / $maxCritical) * 100 }}%"></div>
                            <span class="text-xs text-gray-400 mt-1 rotate-45 origin-top-left whitespace-nowrap">{{ \Carbon\Carbon::parse($day['date'])->format('M d') }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-500">No critical cases.</p>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        {{-- By Language --}}
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Language Distribution</h2>
            @foreach($byLanguage as $lang)
                <div class="flex justify-between text-sm py-1">
                    <span>{{ strtoupper($lang['language']) }}</span>
                    <span class="font-medium">{{ $lang['total'] }}</span>
                </div>
            @endforeach
        </div>

        {{-- By Risk Level --}}
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Risk Distribution</h2>
            @foreach($byRisk as $risk)
                <div class="flex justify-between text-sm py-1">
                    <span class="capitalize">{{ $risk['level'] }}</span>
                    <span class="font-medium">{{ $risk['total'] }}</span>
                </div>
            @endforeach
        </div>

        {{-- By Intent --}}
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Top Search Intents</h2>
            @foreach($byIntent as $intent)
                <div class="flex justify-between text-sm py-1">
                    <span>{{ $intent['intent'] ?? 'unknown' }}</span>
                    <span class="font-medium">{{ $intent['total'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- By Tenant --}}
    <div class="bg-white rounded-xl shadow-sm p-6 mt-8">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Activity by County/Region</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($byRegion as $region)
                <div class="flex justify-between items-center bg-gray-50 rounded-lg p-4">
                    <span class="font-medium">{{ \App\Models\Tenant::find($region['tenant_id'])?->name ?? $region['tenant_id'] }}</span>
                    <span class="text-gray-900 font-bold">{{ $region['total'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>