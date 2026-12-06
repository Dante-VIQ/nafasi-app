<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    protected $connection = 'mysql';

    protected $fillable = [
        'uuid', 'name', 'key_hash', 'tenant_id', 'status', 'rate_limit',
        'requests_today', 'request_date', 'last_used_at', 'expires_at', 'created_by',
    ];

    protected $casts = [
        'rate_limit'  => 'integer',
        'requests_today' => 'integer',
        'request_date'   => 'date',
        'last_used_at'   => 'datetime',
        'expires_at'     => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($apiKey) {
            $apiKey->uuid = (string) Str::uuid();
        });
    }

    /**
     * Generate a new API key and return the plain key.
     */
    public static function generateKey(): array
    {
        $plainKey = 'nafasi_' . Str::random(64);
        $hash = hash('sha256', $plainKey);

        return [
            'plain' => $plainKey,
            'hash'  => $hash,
        ];
    }
}