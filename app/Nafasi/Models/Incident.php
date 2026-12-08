<?php

namespace App\Nafasi\Models;

use App\Nafasi\Location;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

class Incident extends Model
{
    use MassPrunable;

    public const PRIORITIES = ['critical', 'urgent', 'routine'];

    protected $table = 'nf_incidents';

    public $timestamps = false;

    protected $fillable = ['ref', 'need', 'priority', 'area_id', 'latitude', 'longitude', 'landmark'];

    protected $casts = ['created_at' => 'datetime', 'dispatched_at' => 'datetime', 'closed_at' => 'datetime', 'latitude' => 'float', 'longitude' => 'float', 'last_alert_at' => 'datetime', 'callback_phone' => 'encrypted'];

    public function area()
    {
        return $this->belongsTo(Area::class);
    }

    public function destination()
    {
        return $this->belongsTo(Provider::class, 'destination_provider_id');
    }

    public function events()
    {
        return $this->hasMany(IncidentEvent::class)->orderBy('at')->orderBy('id');
    }

    public function alerts()
    {
        return $this->hasMany(IncidentAlert::class);
    }

    public function units()
    {
        return $this->hasMany(Unit::class, 'current_incident_id');
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['open', 'dispatched'], true);
    }

    public function location(): ?Location
    {
        if ($this->latitude !== null) {
            return Location::at($this->latitude, $this->longitude);
        }

        return $this->area ? Location::inArea($this->area) : null;
    }

    /** Incidents are not kept for long. */
    public function prunable()
    {
        return static::where('created_at', '<', now()->subDays(config('nafasi.dispatch.incident_keep_days')));
    }
}
