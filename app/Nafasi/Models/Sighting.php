<?php

namespace App\Nafasi\Models;

use Illuminate\Database\Eloquent\Model;

class Sighting extends Model
{
    protected $table = 'nf_sightings';

    public $timestamps = false;

    protected $fillable = ['place', 'seen_when', 'note', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];
}
