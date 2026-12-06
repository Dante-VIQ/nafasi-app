<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditLog extends Model
{
    protected $connection = 'mysql';

    protected $fillable = [
        'uuid', 'tenant_id', 'user_id', 'user_name', 'user_role',
        'action', 'model_type', 'model_id', 'metadata',
        'ip_address', 'user_agent',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function ($log) {
            $log->uuid = (string) Str::uuid();
        });
    }
}