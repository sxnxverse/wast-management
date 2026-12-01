<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'request_no',
    'requester_id',
    'address_id',
    'category_id',
    'status',
    'description',
    'estimated_quantity',
    'quantity_unit',
    'preferred_pickup_date',
    'preferred_time_start',
    'preferred_time_end',
    'scheduled_pickup_at',
    'completed_at',
    'information_request_note',
    'cancelled_by',
    'cancelled_at',
    'cancellation_reason',
])]
class PickupRequest extends Model
{
    protected function casts(): array
    {
        return [
            'status' => RequestStatus::class,
            'estimated_quantity' => 'decimal:2',
            'preferred_pickup_date' => 'date',
            'scheduled_pickup_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'address_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WasteCategory::class, 'category_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function images(): HasMany
    {
        return $this->hasMany(PickupRequestImage::class, 'pickup_request_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(PickupAssignment::class, 'pickup_request_id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(RequestStatusLog::class, 'pickup_request_id');
    }

    public function collectionRecord(): HasOne
    {
        return $this->hasOne(CollectionRecord::class, 'pickup_request_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'pickup_request_id');
    }
}
