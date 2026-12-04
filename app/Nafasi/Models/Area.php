<?php

namespace App\Nafasi\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class Area extends Model
{
    use CentralConnection;

    protected $table = 'nf_areas';

    protected $fillable = ['county', 'name', 'latitude', 'longitude'];

    protected $casts = ['latitude' => 'float', 'longitude' => 'float'];
}
