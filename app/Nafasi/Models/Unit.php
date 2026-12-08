<?php

namespace App\Nafasi\Models;

use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    public const FREE = 'free';

    public const ASSIGNED = 'assigned';

    public const EN_ROUTE = 'en_route';

    public const ON_SCENE = 'on_scene';

    public const TRANSPORTING = 'transporting';

    public const AT_HOSPITAL = 'at_hospital';

    public const OUT = 'out_of_service';

    public const STATUSES = [self::FREE, self::ASSIGNED, self::EN_ROUTE, self::ON_SCENE, self::TRANSPORTING, self::AT_HOSPITAL, self::OUT];

    public const KINDS = ['ambulance', 'fire_engine', 'police_vehicle'];

    protected $table = 'nf_units';

    public $timestamps = false;

    protected $fillable = ['code', 'name', 'kind', 'provider_id', 'phone', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'status_at' => 'datetime', 'located_at' => 'datetime', 'latitude' => 'float', 'longitude' => 'float'];

    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }

    public function incident()
    {
        return $this->belongsTo(Incident::class, 'current_incident_id');
    }

    /** Where the unit is thought to be: a recent position if there is one, otherwise its base. */
    public function position(): ?array
    {
        if ($this->latitude !== null && $this->located_at && $this->located_at->gt(now()->subHour())) {
            return [$this->latitude, $this->longitude, 'last position'];
        }

        return $this->provider ? [$this->provider->latitude, $this->provider->longitude, 'base'] : null;
    }
}
