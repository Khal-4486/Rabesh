<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'phone', 'email', 'password', 'role', 'status',
        'avatar_path', 'locale', 'fcm_token', 'last_login_at',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'status' => UserStatus::class,
        ];
    }

    // --- Role & status helpers (RBAC, SRS §2.13) ---
    public function hasRole(Role|string $role): bool
    {
        $role = $role instanceof Role ? $role : Role::from($role);

        return $this->role === $role;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function isCustomer(): bool { return $this->role === Role::Customer; }
    public function isMerchant(): bool { return $this->role === Role::Merchant; }
    public function isDriver(): bool { return $this->role === Role::Driver; }
    public function isAdmin(): bool { return $this->role === Role::Admin; }

    // --- Relationships ---
    public function merchantProfile(): HasOne
    {
        return $this->hasOne(MerchantProfile::class);
    }

    /** Listings this merchant owns. */
    public function parts(): HasMany
    {
        return $this->hasMany(Part::class, 'merchant_id');
    }

    public function customerOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function merchantOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'merchant_id');
    }

    public function driverOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'driver_id');
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class, 'customer_id');
    }

    public function partRequests(): HasMany
    {
        return $this->hasMany(PartRequest::class, 'customer_id');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class, 'merchant_id');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class, 'customer_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'customer_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    // --- FCM (push) ---
    public function routeNotificationForFcm(): ?string
    {
        return $this->fcm_token;
    }
}
