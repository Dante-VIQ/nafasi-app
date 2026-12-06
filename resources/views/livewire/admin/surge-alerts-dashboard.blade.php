<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Predictive Surge Alerts</h1>

    @if(session()->has('message'))
        <div class="bg-green-100 text-green-700 p-3 rounded mb-4">{{ session('message') }}</div>
    @endif

    <div class="space-y-4">
        @forelse($alerts as $alert)
            @php
                $colors = [
                    'critical' => 'border-red-500 bg-red-50',
                    'high'     => 'border-orange-500 bg-orange-50',
                    'medium'   => 'border-yellow-500 bg-yellow-50',
                    'low'      => 'border-green-500 bg-green-50',
                ];
            @endphp
            <div class="border-l-4 {{ $colors[$alert['risk_level']] ?? 'border-gray-300' }} bg-white rounded-xl shadow-sm p-5">
                <div class="flex justify-between items-start">
                    <div>
                        <h2 class="font-semibold text-lg capitalize">{{ str_replace('_', ' ', $alert['alert_type']) }}</h2>
                        <p class="text-sm text-gray-600 mt-1">{{ $alert['message'] }}</p>
                        @if($alert['recommended_actions'])
                            <p class="text-sm text-gray-500 mt-2">
                                <strong>Recommended:</strong> {{ $alert['recommended_actions'] }}
                            </p>
                        @endif
                        <p class="text-xs text-gray-400 mt-2">
                            {{ $alert['expected_start_date'] }} — {{ $alert['expected_end_date'] }}
                        </p>
                    </div>
                    <button wire:click="dismiss({{ $alert['id'] }})" class="text-gray-400 hover:text-red-500">
                        ✕
                    </button>
                </div>
            </div>
        @empty
            <p class="text-gray-500">No active surge alerts.</p>
        @endforelse
    </div>
</div>