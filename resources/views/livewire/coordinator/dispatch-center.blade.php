<div wire:poll.{{ $pollInterval }}ms="loadData">
    <div class="p-6">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Dispatch Center</h1>
                <p class="text-sm text-gray-500">Live emergency coordination</p>
            </div>
            <span class="text-sm text-green-600 flex items-center gap-1">
                <span class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></span>
                Live
            </span>
        </div>

        {{-- Active Dispatches --}}
        <div class="mb-8">
            <h2 class="text-lg font-semibold text-red-700 mb-4">🚨 Active Dispatches</h2>
            @if(count($activeDispatches) > 0)
                <div class="space-y-4">
                    @foreach($activeDispatches as $dispatch)
                        <div class="bg-white border-l-4 border-red-500 rounded-xl shadow-sm p-5">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h3 class="font-bold text-lg">{{ ucfirst(str_replace('_', ' ', $dispatch['emergency_type'])) }}</h3>
                                    <p class="text-sm text-gray-600">{{ $dispatch['status'] }}</p>
                                </div>
                                <span class="text-sm text-gray-500">{{ \Carbon\Carbon::parse($dispatch['created_at'])->diffForHumans() }}</span>
                            </div>

                            @if(isset($dispatch['responder']))
                                <div class="mt-3 bg-blue-50 rounded-lg p-3">
                                    <p class="text-sm font-medium">👨‍⚕️ Responder: {{ $dispatch['responder']['name'] }}</p>
                                    <p class="text-xs text-gray-500">{{ $dispatch['responder']['qualification'] }}</p>
                                </div>
                            @endif

                            @if(isset($dispatch['rider']))
                                <div class="mt-2 bg-green-50 rounded-lg p-3">
                                    <p class="text-sm font-medium">🏍️ Rider: {{ $dispatch['rider']['name'] }}</p>
                                    <p class="text-xs text-gray-500">{{ $dispatch['rider']['motorbike_registration'] }}</p>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-gray-50 rounded-xl p-8 text-center text-gray-500">
                    No active dispatches. All clear. ✅
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Available Responders --}}
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">
                    👨‍⚕️ Responders ({{ count($availableResponders) }})
                </h2>
                <div class="space-y-2 max-h-96 overflow-y-auto">
                    @foreach($availableResponders as $responder)
                        <div class="flex justify-between items-center text-sm border-b pb-2">
                            <div>
                                <p class="font-medium">{{ $responder['name'] }}</p>
                                <p class="text-xs text-gray-500">{{ $responder['qualification'] }}</p>
                            </div>
                            <span class="text-xs text-gray-400">{{ implode(', ', $responder['capabilities']) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Available Riders --}}
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">
                    🏍️ Riders ({{ count($availableRiders) }})
                </h2>
                <div class="space-y-2 max-h-96 overflow-y-auto">
                    @foreach($availableRiders as $rider)
                        <div class="flex justify-between items-center text-sm border-b pb-2">
                            <p class="font-medium">{{ $rider['name'] }}</p>
                            <span class="text-xs text-gray-500">{{ $rider['motorbike_registration'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Facilities --}}
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">
                    🏥 Facilities ({{ count($facilities) }})
                </h2>
                <div class="space-y-2 max-h-96 overflow-y-auto">
                    @foreach($facilities as $facility)
                        <div class="flex justify-between items-center text-sm border-b pb-2">
                            <p class="font-medium">{{ $facility['name'] }}</p>
                            <span class="px-2 py-0.5 text-xs rounded-full 
                                {{ $facility['congestion_status'] === 'low' ? 'bg-green-100 text-green-700' : '' }}
                                {{ $facility['congestion_status'] === 'moderate' ? 'bg-yellow-100 text-yellow-700' : '' }}
                                {{ $facility['congestion_status'] === 'high' ? 'bg-red-100 text-red-700' : '' }}">
                                {{ $facility['congestion_status'] ? ucfirst($facility['congestion_status']) : 'Unknown' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>