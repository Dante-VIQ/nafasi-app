<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TempSessionVault extends Model
{
    protected $connection = 'mysql';

    protected $fillable = [
        'uuid', 'session_id', 'tenant_id', 'emergency_type', 'situation_text',
        'latitude', 'longitude', 'location_description', 'contact_phone',
        'metadata', 'expires_at',
    ];

    protected $casts = [
        'latitude'   => 'float',
        'longitude'  => 'float',
        'metadata'   => 'array',
        'expires_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($vault) {
            $vault->uuid = (string) Str::uuid();
            // Auto-expire after 1 hour
            $vault->expires_at = $vault->expires_at ?? now()->addHour();
        });
    }
}
