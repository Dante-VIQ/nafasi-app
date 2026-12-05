<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Patient Ratings</h1>

    <div class="grid grid-cols-3 gap-4 mb-8">
        <div class="bg-white rounded-xl shadow-sm p-5 text-center">
            <p class="text-sm text-gray-500">Average Rating</p>
            <p class="text-4xl font-bold text-yellow-500">{{ number_format($averageRating, 1) }} ★</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 text-center">
            <p class="text-sm text-gray-500">Total Reviews</p>
            <p class="text-4xl font-bold text-gray-900">{{ $totalRatings }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 text-center">
            <p class="text-sm text-gray-500">Would Recommend</p>
            <p class="text-4xl font-bold text-green-600">{{ $totalRatings > 0 ? round(($recommendCount / $totalRatings) * 100) : 0 }}%</p>
        </div>
    </div>

    <div class="space-y-3">
        @foreach($ratings as $rating)
            <div class="bg-white rounded-lg shadow-sm p-4">
                <div class="flex justify-between items-start">
                    <div class="flex items-center gap-1">
                        @for($i = 1; $i <= 5; $i++)
                            <span class="{{ $i <= $rating['rating'] ? 'text-yellow-400' : 'text-gray-300' }}">★</span>
                        @endfor
                    </div>
                    <span class="text-xs text-gray-400">{{ \Carbon\Carbon::parse($rating['rated_at'])->diffForHumans() }}</span>
                </div>
                @if($rating['comment'])
                    <p class="text-sm text-gray-600 mt-2">{{ $rating['comment'] }}</p>
                @endif
            </div>
        @endforeach
    </div>
</div>