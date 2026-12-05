<?php

namespace App\Nafasi;

/** One set of rules for provider details, whether typed in or imported. */
class ProviderRules
{
    public const TYPES = ['hospital', 'health_centre', 'dispensary', 'pharmacy', 'maternity_home', 'ambulance_service', 'fire_station', 'police_station', 'gbv_centre', 'mental_health', 'child_protection'];

    public static function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
            'name' => 'required|string|max:150',
            'type' => 'required|in:'.implode(',', self::TYPES),
            'county' => 'required|string|max:60',
            'latitude' => ['bail', 'required', Coordinate::latitude()],
            'longitude' => ['bail', 'required', Coordinate::longitude()],
            'phone' => ['required', 'regex:/^\+?[0-9 ]{3,20}$/'],
            'landmark' => 'nullable|string|max:150',
            'capabilities' => 'required|array',
            'capabilities.*' => 'in:'.implode(',', config('nafasi.capabilities')),
            'does_not_handle' => 'nullable|array',
            'does_not_handle.*' => 'in:'.implode(',', array_keys(config('nafasi.needs'))),
            'open_24h' => 'nullable|boolean',
            'opens_at' => 'nullable|date_format:H:i|required_with:closes_at',
            'closes_at' => 'nullable|date_format:H:i|required_with:opens_at|different:opens_at',
            'verified_on' => 'nullable|date_format:Y-m-d|before_or_equal:today',
        ];
    }
}
