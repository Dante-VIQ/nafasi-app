<?php

namespace App\Nafasi\Models;

use Illuminate\Database\Eloquent\Model;

class StatusSender extends Model
{
    protected $table = 'nf_status_senders';

    public $timestamps = false;

    protected $fillable = ['provider_id', 'phone'];
}
