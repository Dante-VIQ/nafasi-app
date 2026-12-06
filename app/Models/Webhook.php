<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Webhook extends Model
{
    protected $connection = 'mysql';

    protected $fillable = [
        'uuid', 'tenant_id', 'name', 'url', 'event', 'secret',
        'is_active', 'success_count', 'failure_count',
        'last_triggered_at', 'last_success_at',
    ];

    protected $casts = [
        'is_active'         => 'boolean',
        'success_count'     => 'integer',
        'failure_count'     => 'integer',
        'last_triggered_at' => 'datetime',
        'last_success_at'   => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($webhook) {
            $webhook->uuid = (string) Str::uuid();
        });
    }
}