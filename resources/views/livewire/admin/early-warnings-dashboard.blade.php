<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Early Warning System</h1>

    @if(session()->has('message'))
        <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-r-lg">
            <p class="text-green-700">{{ session('message') }}</p>
        </div>
    @endif

    <div class="space-y-4">
        @forelse($warnings as $warning)
            @php
                $colors = [
                    'critical' => 'border-red-500 bg-red-50',
                    'high'     => 'border-orange-500 bg-orange-50',
                    'medium'   => 'border-yellow-500 bg-yellow-50',
                    'low'      => 'border-green-500 bg-green-50',
                ];
            @endphp
            <div class="border-l-4 {{ $colors[$warning['severity']] ?? 'border-gray-300' }} bg-white rounded-xl shadow-sm p-5">
                <div class="flex justify-between items-start">
                    <div>
                        <div class="flex items-center gap-3 mb-2">
                            <span class="px-2 py-0.5 text-xs rounded-full 
                                {{ $warning['severity'] === 'critical' ? 'bg-red-100 text-red-700' : '' }}
                                {{ $warning['severity'] === 'high' ? 'bg-orange-100 text-orange-700' : '' }}
                                {{ $warning['severity'] === 'medium' ? 'bg-yellow-100 text-yellow-700' : '' }}
                                {{ $warning['severity'] === 'low' ? 'bg-green-100 text-green-700' : '' }}">
                                {{ ucfirst($warning['severity']) }}
                            </span>
                            <span class="text-sm text-gray-500">{{ str_replace('_', ' ', $warning['warning_type']) }}</span>
                        </div>
                        <p class="text-gray-900">{{ $warning['description'] }}</p>
                        <p class="text-xs text-gray-400 mt-2">{{ \Carbon\Carbon::parse($warning['created_at'])->diffForHumans() }}</p>
                    </div>
                    <button wire:click="resolve({{ $warning['id'] }})" class="text-sm text-green-600 hover:text-green-800">
                        ✓ Resolve
                    </button>
                </div>
            </div>
        @empty
            <div class="bg-gray-50 rounded-xl p-8 text-center text-gray-500">
                No active warnings. All clear. ✅
            </div>
        @endforelse
    </div>
</div>