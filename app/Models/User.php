<?php

namespace App\Models;

use App\Nafasi\Models\Provider;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** Staff only: administrators and people who update a provider's status. */
class User extends Authenticatable
{
    // `role` and `provider_id` are left out on purpose: they are never mass assigned.
    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed'];

    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }

    public function isFacilityAdmin(): bool
    {
        return $this->role === 'facility_admin' && $this->provider_id !== null;
    }

    public function canDispatch(): bool
    {
        return in_array($this->role, ['admin', 'dispatcher'], true);
    }

    /** Police or child-protection officer: the only people who can issue a missing-child alert. */
    public function isOfficer(): bool
    {
        return $this->role === 'officer' && in_array($this->agency, ['police', 'child_protection'], true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
