<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One table, two kinds of row:
 *  - type "checkout": what the customer pays once (parent_order_id and vendor_id are null)
 *  - type "vendor":   a suborder per vendor inside that checkout (has parent_order_id and vendor_id)
 *
 * Sales are always measured on checkout rows so revenue is never counted twice.
 */
class Order extends Model
{
    use SoftDeletes;

    public const TYPE_CHECKOUT = 'checkout';
    public const TYPE_VENDOR = 'vendor';

    /** Fulfillment stages in the order they happen. Used to rank progress. */
    public const FULFILLMENT_STAGES = ['paid', 'preparing', 'ready', 'delivered', 'completed'];

    public const PAYMENT_STATUSES = ['pending', 'paid', 'failed', 'refunded'];

    protected $fillable = [
        'order_reference', 'parent_order_id', 'customer_id', 'vendor_id', 'type',
        'total_amount', 'status', 'payment_status', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    // ---- Scopes -------------------------------------------------------------

    public function scopeCheckouts(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_CHECKOUT);
    }

    public function scopeVendorSuborders(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_VENDOR);
    }

    // ---- Relationships ------------------------------------------------------

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'parent_order_id');
    }

    public function suborders(): HasMany
    {
        return $this->hasMany(Order::class, 'parent_order_id')->where('type', self::TYPE_VENDOR);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id')->withTrashed();
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class);
    }

    // ---- Helpers ------------------------------------------------------------

    /**
     * Overall fulfillment of a checkout = the least advanced stage among its
     * vendor suborders (a checkout is only "completed" when every vendor is done).
     * Returns null when the checkout has not been paid yet.
     */
    public function overallFulfillmentStatus(): ?string
    {
        if ($this->type === self::TYPE_VENDOR) {
            return in_array($this->status, self::FULFILLMENT_STAGES, true) ? $this->status : null;
        }

        if ($this->payment_status !== 'paid') {
            return null;
        }

        $ranks = $this->suborders
            ->pluck('status')
            ->map(fn ($status) => array_search($status, self::FULFILLMENT_STAGES, true))
            ->filter(fn ($rank) => $rank !== false);

        if ($ranks->isEmpty()) {
            return in_array($this->status, self::FULFILLMENT_STAGES, true) ? $this->status : null;
        }

        return self::FULFILLMENT_STAGES[$ranks->min()];
    }

    /** Stages that come before the given stage (used for "least advanced" filtering). */
    public static function stagesBefore(string $stage): array
    {
        $index = array_search($stage, self::FULFILLMENT_STAGES, true);

        return $index === false ? [] : array_slice(self::FULFILLMENT_STAGES, 0, $index);
    }
}
