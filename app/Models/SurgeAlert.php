<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SurgeAlert extends Model
{
    protected $connection = 'mysql';

    protected $fillable = [
        'uuid', 'tenant_id', 'alert_type', 'risk_level', 'message',
        'recommended_actions', 'expected_start_date', 'expected_end_date',
        'is_active', 'notification_sent', 'sent_at',
    ];

    protected $casts = [
        'expected_start_date' => 'date',
        'expected_end_date'   => 'date',
        'is_active'           => 'boolean',
        'notification_sent'   => 'boolean',
        'sent_at'             => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($alert) {
            $alert->uuid = (string) Str::uuid();
        });
    }
}