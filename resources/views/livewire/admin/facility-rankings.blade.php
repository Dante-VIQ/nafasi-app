<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Facility Rankings</h1>

    <div class="space-y-4">
        @foreach($rankings as $index => $facility)
            @php
                $medal = $index === 0 ? '🥇' : ($index === 1 ? '🥈' : ($index === 2 ? '🥉' : ($index + 1)));
            @endphp
            <div class="bg-white rounded-xl shadow-sm p-5 {{ $index < 3 ? 'border-l-4 border-yellow-400' : '' }}">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-3">
                        <span class="text-2xl">{{ $medal }}</span>
                        <div>
                            <h2 class="font-bold text-lg">{{ $facility['name'] }}</h2>
                            <p class="text-sm text-gray-500">Score: {{ $facility['total_score'] }}/100</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1">
                        @for($i = 1; $i <= 5; $i++)
                            <span class="{{ $i <= round($facility['avg_rating']) ? 'text-yellow-400' : 'text-gray-300' }}">★</span>
                        @endfor
                        <span class="text-sm text-gray-500 ml-1">({{ $facility['avg_rating'] }})</span>
                    </div>
                </div>

                {{-- Score bar --}}
                <div class="w-full bg-gray-200 rounded-full h-2.5 mb-4">
                    <div class="h-2.5 rounded-full {{ $facility['total_score'] >= 80 ? 'bg-green-500' : ($facility['total_score'] >= 60 ? 'bg-yellow-500' : 'bg-red-500') }}"
                         style="width: {{ $facility['total_score'] }}%"></div>
                </div>

                {{-- Breakdown --}}
                <div class="grid grid-cols-4 gap-3 text-center text-sm">
                    <div>
                        <p class="text-xs text-gray-500">Rating</p>
                        <p class="font-bold">{{ $facility['rating_score'] }}/40</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Response</p>
                        <p class="font-bold">{{ $facility['response_score'] }}/30</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Congestion</p>
                        <p class="font-bold">{{ $facility['congestion_score'] }}/20</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Activity</p>
                        <p class="font-bold">{{ $facility['activity_score'] }}/10</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>