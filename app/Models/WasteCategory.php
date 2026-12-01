<?php

namespace App\Models;

use App\Enums\WasteCondition;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'description',
    'condition',
    'requires_special_handling',
    'is_active',
    'created_at',
])]
class WasteCategory extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'condition' => WasteCondition::class,
            'requires_special_handling' => 'boolean',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /** @return HasMany<PickupRequest, $this> */
    public function pickupRequests(): HasMany
    {
        return $this->hasMany(PickupRequest::class, 'category_id');
    }
}
