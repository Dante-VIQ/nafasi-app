<?php

namespace App\Nafasi\Models;

use Illuminate\Database\Eloquent\Model;

class IncidentEvent extends Model
{
    protected $table = 'nf_incident_events';

    public $timestamps = false;

    protected $fillable = ['incident_id', 'unit_id', 'user_id', 'event', 'at', 'provider_id'];

    protected $casts = ['at' => 'datetime'];

    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }
}
