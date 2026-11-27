<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Customer, vendor and admin accounts. A vendor's business profile and
 * approval status are stored on the same row (there is no vendors table).
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLE_CUSTOMER = 'customer';
    public const ROLE_VENDOR = 'vendor';
    public const ROLE_ADMIN = 'admin';

    /**
     * role, is_active and vendor_approval_status are deliberately NOT fillable:
     * they are only ever changed by explicit admin actions, never by mass assignment.
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'business_name',
        'business_description',
        'business_address',
        'business_city',
        'business_logo_url',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isVendor(): bool
    {
        return $this->role === self::ROLE_VENDOR;
    }

    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    // ---- Scopes -------------------------------------------------------------

    public function scopeCustomers(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_CUSTOMER);
    }

    public function scopeVendors(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_VENDOR);
    }

    // ---- Relationships ------------------------------------------------------

    /** Services published by this vendor. */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'vendor_id');
    }

    /** Orders placed by this customer (checkouts and their vendor suborders). */
    public function customerOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    /** Main checkouts placed by this customer. */
    public function checkouts(): HasMany
    {
        return $this->customerOrders()->where('type', Order::TYPE_CHECKOUT);
    }

    /** Vendor suborders this vendor must fulfil. */
    public function vendorOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'vendor_id');
    }

    public function vendorTransactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class, 'vendor_id');
    }

    public function blockedDates(): HasMany
    {
        return $this->hasMany(BlockedDate::class, 'vendor_id');
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'customer_id');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }
}
