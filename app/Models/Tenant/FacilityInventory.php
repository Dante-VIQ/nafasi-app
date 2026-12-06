<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

class FacilityInventory extends Model
{
    use BelongsToTenant;

    protected $connection = 'tenant';

    protected $table = 'facility_inventory';

    protected $fillable = [
        'facility_id', 'item_type', 'item_name', 'category', 'quantity',
        'minimum_stock', 'unit', 'is_available', 'is_critical',
        'last_restocked_at', 'expires_at',
    ];

    protected $casts = [
        'quantity'          => 'integer',
        'minimum_stock'     => 'integer',
        'is_available'      => 'boolean',
        'is_critical'       => 'boolean',
        'last_restocked_at' => 'datetime',
        'expires_at'        => 'datetime',
    ];

    public function facility()
    {
        return $this->belongsTo(Facility::class);
    }

    /**
     * Check if stock is low.
     */
    public function isLowStock(): bool
    {
        return $this->quantity <= $this->minimum_stock;
    }
}