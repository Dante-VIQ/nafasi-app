<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserPreference extends Model
{
    protected $connection = 'mysql';

    protected $fillable = [
        'user_id', 'preferred_language', 'sms_notifications',
        'email_notifications', 'push_notifications', 'location_tracking',
        'emergency_contact_name', 'emergency_contact_phone',
        'preferred_facility_type', 'notification_preferences',
    ];

    protected $casts = [
        'sms_notifications'      => 'boolean',
        'email_notifications'    => 'boolean',
        'push_notifications'     => 'boolean',
        'location_tracking'      => 'boolean',
        'notification_preferences' => 'array',
    ];

    /**
     * Get or create preferences for a user.
     */
    public static function forUser(int $userId): self
    {
        return self::firstOrCreate(['user_id' => $userId], [
            'preferred_language' => 'sw',
            'sms_notifications'  => true,
        ]);
    }
}