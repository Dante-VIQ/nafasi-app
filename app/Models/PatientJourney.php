<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PatientJourney extends Model
{
    protected $connection = 'mysql';

    protected $fillable = [
        'uuid', 'tenant_id', 'session_id', 'patient_reference', 'stage',
        'facility_id', 'interaction_outcome_id', 'metadata', 'occurred_at',
    ];

    protected $casts = [
        'metadata'    => 'array',
        'occurred_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($journey) {
            $journey->uuid = (string) Str::uuid();
            $journey->occurred_at = $journey->occurred_at ?? now();
        });
    }
}