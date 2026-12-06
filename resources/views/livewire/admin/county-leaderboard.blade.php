<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">County Performance Leaderboard</h1>
            <p class="text-sm text-gray-500">Comparative analytics across all counties</p>
        </div>
        <select wire:model.live="days" class="rounded-lg border-gray-300 text-sm">
            <option value="7">7 days</option>
            <option value="30">30 days</option>
            <option value="90">90 days</option>
        </select>
    </div>

    {{-- Leaderboard --}}
    <div class="space-y-4">
        @foreach($counties as $index => $county)
            @php
                $medal = $index === 0 ? '🥇' : ($index === 1 ? '🥈' : ($index === 2 ? '🥉' : ($index + 1)));
            @endphp
            <div class="bg-white rounded-xl shadow-sm p-6 {{ $index < 3 ? 'border-l-4 border-yellow-400' : '' }}">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-4">
                        <span class="text-3xl">{{ $medal }}</span>
                        <div>
                            <h2 class="text-xl font-bold text-gray-900">{{ $county['name'] }}</h2>
                            <p class="text-sm text-gray-500">Score: {{ $county['score'] }}/100</p>
                        </div>
                    </div>
                </div>

                {{-- Score bar --}}
                <div class="w-full bg-gray-200 rounded-full h-3 mb-4">
                    <div class="h-3 rounded-full {{ $county['score'] >= 80 ? 'bg-green-500' : ($county['score'] >= 60 ? 'bg-yellow-500' : 'bg-red-500') }}"
                         style="width: {{ $county['score'] }}%"></div>
                </div>

                {{-- Metrics grid --}}
                <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                    <div class="text-center">
                        <p class="text-xs text-gray-500">Interactions</p>
                        <p class="text-xl font-bold text-gray-900">{{ $county['total_interactions'] }}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-xs text-gray-500">AI Accuracy</p>
                        <p class="text-xl font-bold {{ $county['ai_accuracy'] >= 80 ? 'text-green-600' : 'text-yellow-600' }}">
                            {{ $county['ai_accuracy'] }}%
                        </p>
                    </div>
                    <div class="text-center">
                        <p class="text-xs text-gray-500">Facilities</p>
                        <p class="text-xl font-bold text-gray-900">{{ $county['facilities'] }}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-xs text-gray-500">Bookings</p>
                        <p class="text-xl font-bold text-blue-600">{{ $county['bookings'] }}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-xs text-gray-500">Avg Response</p>
                        <p class="text-xl font-bold {{ ($county['avg_response_time'] ?? 99) <= 15 ? 'text-green-600' : 'text-orange-600' }}">
                            {{ $county['avg_response_time'] ? $county['avg_response_time'] . ' min' : '—' }}
                        </p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>