<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PlatformNotification extends Model
{
    protected $connection = 'mysql';

    protected $fillable = [
        'uuid', 'title', 'message', 'type', 'target_type',
        'target_id', 'is_active', 'expires_at', 'created_by',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'expires_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($notification) {
            $notification->uuid = (string) Str::uuid();
        });
    }

    /**
     * Scope: active notifications.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }
}