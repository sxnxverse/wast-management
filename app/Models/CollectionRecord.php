<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pickup_request_id',
    'collected_weight_kg',
    'collected_quantity',
    'quantity_unit',
    'collector_note',
    'latitude',
    'longitude',
    'recorded_by',
    'recorded_at',
])]
class CollectionRecord extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'collected_weight_kg' => 'decimal:2',
            'collected_quantity' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'recorded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<PickupRequest, $this> */
    public function pickupRequest(): BelongsTo
    {
        return $this->belongsTo(PickupRequest::class, 'pickup_request_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
