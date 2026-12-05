<div class="bg-white rounded-xl shadow-sm p-6">
    <h2 class="text-lg font-semibold text-gray-900 mb-4">Preferences & Personalization</h2>

    @if(session()->has('message'))
        <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-4 rounded-r-lg">
            <p class="text-green-700">{{ session('message') }}</p>
        </div>
    @endif

    <form wire:submit="save" class="space-y-6">
        {{-- Language --}}
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Preferred Language</label>
            <select wire:model="preferred_language" class="mt-1 block w-full rounded-lg border-gray-300">
                <option value="sw">Swahili</option>
                <option value="en">English</option>
                <option value="sheng">Sheng</option>
            </select>
        </div>

        {{-- Notifications --}}
        <div>
            <h3 class="text-sm font-semibold text-gray-700 mb-2">Notifications</h3>
            <div class="space-y-2">
                <label class="flex items-center gap-2">
                    <input type="checkbox" wire:model="sms_notifications" class="rounded">
                    <span class="text-sm">SMS notifications</span>
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" wire:model="email_notifications" class="rounded">
                    <span class="text-sm">Email notifications</span>
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" wire:model="push_notifications" class="rounded">
                    <span class="text-sm">Push notifications</span>
                </label>
            </div>
        </div>

        {{-- Location --}}
        <div>
            <label class="flex items-center gap-2">
                <input type="checkbox" wire:model="location_tracking" class="rounded">
                <span class="text-sm font-medium">Enable location tracking for faster routing</span>
            </label>
            <p class="text-xs text-gray-400 mt-1">🔒 Your location is only used when you search for help.</p>
        </div>

        {{-- Emergency Contact --}}
        <div class="border-t pt-4">
            <h3 class="text-sm font-semibold text-gray-700 mb-2">Emergency Contact (optional)</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm text-gray-600">Name</label>
                    <input type="text" wire:model="emergency_contact_name" class="mt-1 block w-full rounded-lg border-gray-300">
                </div>
                <div>
                    <label class="block text-sm text-gray-600">Phone</label>
                    <input type="text" wire:model="emergency_contact_phone" class="mt-1 block w-full rounded-lg border-gray-300">
                </div>
            </div>
        </div>

        {{-- Preferred Facility Type --}}
        <div>
            <label class="block text-sm font-medium text-gray-700">Preferred Facility Type (optional)</label>
            <select wire:model="preferred_facility_type" class="mt-1 block w-full rounded-lg border-gray-300">
                <option value="">No preference</option>
                <option value="hospital">Hospital</option>
                <option value="clinic">Clinic</option>
                <option value="pharmacy">Pharmacy</option>
                <option value="health_centre">Health Centre</option>
            </select>
        </div>

        <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
            Save Preferences
        </button>
    </form>
</div>