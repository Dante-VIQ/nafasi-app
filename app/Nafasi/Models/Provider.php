<?php

namespace App\Nafasi\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/** Anyone who can help: a health facility, pharmacy, fire station, police post. */
class Provider extends Model
{
    protected $table = 'nf_providers';

    protected $fillable = [
        'code', 'name', 'type', 'county', 'latitude', 'longitude', 'phone', 'landmark',
        'capabilities', 'does_not_handle', 'payment', 'open_24h', 'opens_at', 'closes_at',
        'verified_on', 'is_active', 'overflow_provider_id',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'capabilities' => 'array',
        'does_not_handle' => 'array',
        'payment' => 'array',
        'open_24h' => 'boolean',
        'is_active' => 'boolean',
        'verified_on' => 'date',
    ];

    public function coverageAreas()
    {
        return $this->belongsToMany(Area::class, 'nf_area_provider', 'provider_id', 'area_id');
    }

    public function statusUpdates()
    {
        return $this->hasMany(StatusUpdate::class);
    }

    public function statusSenders()
    {
        return $this->hasMany(StatusSender::class);
    }

    public function latestStatus()
    {
        return $this->hasOne(StatusUpdate::class, 'provider_id')->ofMany(['reported_at' => 'max', 'id' => 'max']);
    }

    public function reportStatus(string $status, ?CarbonInterface $at = null): StatusUpdate
    {
        if (! in_array($status, StatusUpdate::STATUSES, true)) {
            throw new InvalidArgumentException("Unknown status [{$status}].");
        }

        return StatusUpdate::create(['provider_id' => $this->id, 'status' => $status, 'reported_at' => $at ?? now()]);
    }

    /** The reported status while it is still fresh, otherwise null (unconfirmed). */
    public function freshStatus(CarbonInterface $now): ?string
    {
        $latest = $this->latestStatus;

        if (! $latest || $latest->reported_at->lt($now->copy()->subHours(config('nafasi.status_fresh_hours')))) {
            return null;
        }

        return $latest->status;
    }

    /** False only when listed hours show it is closed. Unknown hours count as possibly open. */
    public function mayBeOpen(CarbonInterface $now): bool
    {
        if ($this->open_24h || ! $this->opens_at || ! $this->closes_at) {
            return true;
        }

        $time = $now->copy()->setTimezone(config('nafasi.timezone'))->format('H:i');

        return $this->opens_at <= $this->closes_at
            ? $time >= $this->opens_at && $time < $this->closes_at
            : $time >= $this->opens_at || $time < $this->closes_at; // overnight
    }
}
