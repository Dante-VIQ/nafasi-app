<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">AI Training Data Governance</h1>
            <p class="text-sm text-gray-500">Manage and audit what the AI learns from</p>
        </div>
    </div>

    @if(session()->has('message'))
        <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-r-lg">
            <p class="text-green-700">{{ session('message') }}</p>
        </div>
    @endif

    {{-- Data Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Total Interactions</p>
            <p class="text-3xl font-bold text-gray-900">{{ $totalInteractions }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Verified Correct</p>
            <p class="text-3xl font-bold text-green-600">{{ $verifiedCorrect }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Verified Incorrect</p>
            <p class="text-3xl font-bold text-red-600">{{ $verifiedIncorrect }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Unverified</p>
            <p class="text-3xl font-bold text-yellow-600">{{ $unverified }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Anonymized Entries</p>
            <p class="text-2xl font-bold text-blue-600">{{ $anonymizedEntries }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Dictionary Entries</p>
            <p class="text-2xl font-bold text-purple-600">{{ $dictionaryEntries }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Learned from Outcomes</p>
            <p class="text-2xl font-bold text-green-600">{{ $learnedEntries }}</p>
        </div>
    </div>

    {{-- Potential PII Alerts --}}
    @if(count($potentialPii) > 0)
        <div class="bg-red-50 border border-red-200 rounded-xl p-6 mb-8">
            <h2 class="text-lg font-semibold text-red-700 mb-4">⚠️ Potential PII Detected</h2>
            <p class="text-sm text-red-600 mb-4">These interactions may contain personal information that should be reviewed.</p>
            <div class="space-y-2">
                @foreach($potentialPii as $item)
                    <div class="bg-white rounded-lg p-3 text-sm">
                        <p class="text-gray-900">{{ $item['anonymized_text'] }}</p>
                        <p class="text-xs text-gray-400 mt-1">{{ \Carbon\Carbon::parse($item['created_at'])->diffForHumans() }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Recent Training Data --}}
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Recent Training Data</h2>
        <div class="space-y-3">
            @forelse($recentTrainingData as $data)
                <div class="flex justify-between items-start border-b pb-3">
                    <div class="flex-1">
                        <p class="text-sm text-gray-900">{{ $data['anonymized_text'] }}</p>
                        <div class="flex items-center gap-3 mt-1">
                            <span class="text-xs text-gray-500">{{ strtoupper($data['language']) }}</span>
                            <span class="px-2 py-0.5 text-xs rounded-full 
                                {{ ($data['risk_assessment']['level'] ?? '') === 'critical' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-500' }}">
                                {{ $data['risk_assessment']['level'] ?? 'Unknown' }}
                            </span>
                        </div>
                    </div>
                    <div class="ml-4 flex items-center gap-2">
                        @if($data['was_correct'])
                            <span class="text-green-600 text-sm">✓</span>
                        @else
                            <span class="text-red-600 text-sm">✗</span>
                        @endif
                        <button wire:click="flagForReview({{ $data['id'] }})" class="text-xs text-yellow-600 hover:underline">Flag</button>
                        <button wire:click="excludeFromTraining({{ $data['id'] }})" class="text-xs text-red-600 hover:underline">Exclude</button>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500">No verified training data yet.</p>
            @endforelse
        </div>
    </div>
</div>