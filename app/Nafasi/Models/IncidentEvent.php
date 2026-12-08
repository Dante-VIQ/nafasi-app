<?php

namespace App\Nafasi\Models;

use Illuminate\Database\Eloquent\Model;

class IncidentEvent extends Model
{
    protected $table = 'nf_incident_events';

    public $timestamps = false;

    protected $fillable = ['incident_id', 'unit_id', 'user_id', 'event', 'at'];

    protected $casts = ['at' => 'datetime'];

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }
}
