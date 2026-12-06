<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Incident Timeline & Forensics</h1>

    {{-- Search --}}
    <div class="bg-white rounded-lg shadow-sm p-6 mb-8">
        <label class="block text-sm font-medium mb-2">Session ID</label>
        <div class="flex gap-2">
            <input wire:model="sessionId" class="flex-1 rounded-lg border-gray-300 px-4 py-2"
                   placeholder="Enter session ID to trace...">
            <button wire:click="search" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                Trace
            </button>
        </div>
        @error('sessionId') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
    </div>

    @if($hasSearched)
        @if(count($events) > 0)
            <div class="relative">
                {{-- Vertical line --}}
                <div class="absolute left-4 top-0 bottom-0 w-px bg-gray-300"></div>

                <div class="space-y-6">
                    @foreach($events as $event)
                        <div class="relative pl-12">
                            {{-- Dot --}}
                            <div class="absolute left-2.5 top-1.5 w-3 h-3 rounded-full 
                                {{ $event['type'] === 'dispatch' ? 'bg-red-500' : '' }}
                                {{ $event['type'] === 'booking' ? 'bg-blue-500' : '' }}
                                {{ $event['type'] === 'journey' ? 'bg-green-500' : '' }}
                                {{ $event['type'] === 'interaction' ? 'bg-purple-500' : '' }}">
                            </div>

                            <div class="bg-white rounded-lg shadow-sm p-4">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h3 class="font-semibold">{{ $event['title'] }}</h3>
                                        @if($event['details'])
                                            <p class="text-sm text-gray-600 mt-1">{{ $event['details'] }}</p>
                                        @endif
                                    </div>
                                    <span class="text-xs text-gray-400">{{ \Carbon\Carbon::parse($event['timestamp'])->format('d M Y H:i:s') }}</span>
                                </div>

                                @if(!empty($event['metadata']))
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @foreach($event['metadata'] as $key => $value)
                                            @if($value)
                                                <span class="px-2 py-0.5 text-xs bg-gray-100 text-gray-600 rounded-full">
                                                    {{ str_replace('_', ' ', $key) }}: {{ is_array($value) ? json_encode($value) : $value }}
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="text-center py-12 text-gray-500">
                No events found for this session.
            </div>
        @endif
    @endif
</div>