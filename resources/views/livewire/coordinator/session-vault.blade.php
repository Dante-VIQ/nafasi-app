<div wire:poll.{{ $pollInterval }}ms="loadSessions">
    <div class="p-6">
        <h1 class="text-2xl font-bold mb-6">Active Emergency Sessions</h1>

        <div class="space-y-4">
            @forelse($sessions as $session)
                <div class="bg-white border-l-4 border-red-500 rounded-xl shadow-sm p-5">
                    <div class="flex justify-between items-start">
                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <span class="px-2 py-0.5 text-xs rounded-full bg-red-100 text-red-700">
                                    {{ ucfirst($session['emergency_type'] ?? 'unknown') }}
                                </span>
                                <span class="text-xs text-gray-400">
                                    Expires {{ \Carbon\Carbon::parse($session['expires_at'])->diffForHumans() }}
                                </span>
                            </div>
                            <p class="text-sm text-gray-900">{{ $session['situation_text'] }}</p>
                            @if($session['latitude'] && $session['longitude'])
                                <p class="text-xs text-gray-500 mt-1">
                                    📍 {{ $session['latitude'] }}, {{ $session['longitude'] }}
                                </p>
                            @endif
                            @if($session['location_description'])
                                <p class="text-xs text-gray-500 mt-1">📍 {{ $session['location_description'] }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-gray-50 rounded-xl p-8 text-center text-gray-500">
                    No active emergency sessions.
                </div>
            @endforelse
        </div>
    </div>
</div>