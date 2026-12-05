<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class EarlyWarning extends Model
{
    protected $connection = 'mysql';

    protected $fillable = [
        'uuid', 'tenant_id', 'warning_type', 'severity', 'description',
        'data', 'is_active', 'notification_sent', 'sent_at', 'resolved_at',
    ];

    protected $casts = [
        'data'               => 'array',
        'is_active'          => 'boolean',
        'notification_sent'  => 'boolean',
        'sent_at'            => 'datetime',
        'resolved_at'        => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($warning) {
            $warning->uuid = (string) Str::uuid();
        });
    }
}