<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $full_name
 * @property string|null $phone
 * @property string $email
 * @property string|null $avatar
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property UserRole $role
 * @property bool $is_active
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'phone', 'email', 'avatar', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            /* @chisel-2fa */
            'two_factor_confirmed_at' => 'datetime',
            /* @end-chisel-2fa */
        ];
    }

    /**
     * Alias full_name to name for DBML compatibility.
     *
     * @return Attribute<string|null, string>
     */
    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value, array $attributes) => $attributes['name'] ?? null,
            set: fn (string $value) => ['name' => $value],
        );
    }

    /** @return HasMany<Address, $this> */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class, 'user_id');
    }

    /** @return HasMany<PickupRequest, $this> */
    public function pickupRequests(): HasMany
    {
        return $this->hasMany(PickupRequest::class, 'requester_id');
    }

    /** @return HasMany<PickupRequest, $this> */
    public function cancelledPickupRequests(): HasMany
    {
        return $this->hasMany(PickupRequest::class, 'cancelled_by');
    }

    /** @return HasMany<TeamMember, $this> */
    public function teamMemberships(): HasMany
    {
        return $this->hasMany(TeamMember::class, 'user_id');
    }

    /** @return BelongsToMany<CollectionTeam, $this> */
    public function collectionTeams(): BelongsToMany
    {
        return $this->belongsToMany(CollectionTeam::class, 'team_members', 'user_id', 'team_id')
            ->withPivot(['id', 'joined_at', 'left_at']);
    }

    /** @return HasMany<PickupAssignment, $this> */
    public function assignedPickups(): HasMany
    {
        return $this->hasMany(PickupAssignment::class, 'assigned_by');
    }

    /** @return HasMany<RequestStatusLog, $this> */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(RequestStatusLog::class, 'changed_by');
    }

    /** @return HasMany<CollectionRecord, $this> */
    public function collectionRecords(): HasMany
    {
        return $this->hasMany(CollectionRecord::class, 'recorded_by');
    }

    /** @return HasMany<Notification, $this> */
    public function pickupNotifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }
}
