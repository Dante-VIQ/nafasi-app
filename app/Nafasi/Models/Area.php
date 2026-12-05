<?php

namespace App\Nafasi\Models;

use Illuminate\Database\Eloquent\Model;

class Area extends Model
{
    protected $table = 'nf_areas';

    protected $fillable = ['county', 'name', 'latitude', 'longitude'];

    protected $casts = ['latitude' => 'float', 'longitude' => 'float'];
}
