<?php

namespace App\Nafasi\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class StatusUpdate extends Model
{
    use CentralConnection;

    public const AVAILABLE = 'available';

    public const BUSY = 'busy';

    public const CANNOT_RECEIVE = 'cannot_receive';

    public const STATUSES = [self::AVAILABLE, self::BUSY, self::CANNOT_RECEIVE];

    public $timestamps = false;

    protected $table = 'nf_status_updates';

    protected $fillable = ['provider_id', 'status', 'reported_at'];

    protected $casts = ['reported_at' => 'datetime'];
}
