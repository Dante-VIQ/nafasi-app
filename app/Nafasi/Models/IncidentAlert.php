<?php

namespace App\Nafasi\Models;

use Illuminate\Database\Eloquent\Model;

class IncidentAlert extends Model
{
    protected $table = 'nf_incident_alerts';

    public $timestamps = false;

    protected $fillable = ['incident_id', 'provider_id', 'phone', 'sent', 'sent_at', 'response', 'responded_at'];

    protected $casts = ['sent' => 'boolean', 'sent_at' => 'datetime', 'responded_at' => 'datetime'];

    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }
}
