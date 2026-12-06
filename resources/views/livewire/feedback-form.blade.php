<div>
    @if(!$submitted)
        <button wire:click="$toggle('showForm')" class="text-sm text-blue-600 hover:text-blue-800">
            ⭐ Rate your experience
        </button>

        @if($showForm)
            <div class="fixed inset-0 bg-gray-900/50 flex items-center justify-center z-50">
                <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 p-6">
                    <h3 class="text-lg font-semibold mb-4">Rate Your Experience</h3>

                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-2">Rating</label>
                        <div class="flex gap-2 text-3xl">
                            @for($i = 1; $i <= 5; $i++)
                                <button type="button" wire:click="$set('rating', {{ $i }})"
                                        class="{{ $rating >= $i ? 'text-yellow-400' : 'text-gray-300' }} hover:text-yellow-400">
                                    ★
                                </button>
                            @endfor
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-2">Comment (optional)</label>
                        <textarea wire:model="comment" rows="3"
                                  class="w-full rounded-lg border-gray-300"
                                  placeholder="Share your experience..."></textarea>
                        <p class="text-xs text-gray-400 mt-1">🔒 Your feedback is anonymous.</p>
                    </div>

                    <label class="flex items-center gap-2 mb-4">
                        <input type="checkbox" wire:model="wouldRecommend" class="rounded">
                        <span class="text-sm">I would recommend this service</span>
                    </label>

                    <div class="flex justify-end gap-3">
                        <button wire:click="$toggle('showForm')" class="px-4 py-2 border rounded-lg text-sm">Cancel</button>
                        <button wire:click="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg text-sm">Submit</button>
                    </div>
                </div>
            </div>
        @endif
    @else
        <div class="text-green-600 text-sm">✅ Thank you for your feedback!</div>
    @endif
</div>