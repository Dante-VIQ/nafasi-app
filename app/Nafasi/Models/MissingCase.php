<?php

namespace App\Nafasi\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

class MissingCase extends Model
{
    use MassPrunable;

    protected $table = 'nf_missing_cases';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'child_name' => 'encrypted', 'description' => 'encrypted', 'person_description' => 'encrypted',
        'last_seen_at' => 'datetime', 'expires_at' => 'datetime', 'closed_at' => 'datetime', 'created_at' => 'datetime',
        'person_authorised' => 'boolean',
    ];

    public function officer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function sightings()
    {
        return $this->hasMany(Sighting::class, 'case_id')->latest('created_at');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /** Only the bare record of a closed case is ever kept, and only for a while. */
    public function prunable()
    {
        return static::where('status', '!=', 'active')->where('closed_at', '<', now()->subDays(config('nafasi.missing.closed_keep_days')));
    }
}
