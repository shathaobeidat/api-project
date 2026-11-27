<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A recorded money movement. Nothing in this project talks to a payment
 * provider; rows here are records, and the admin can only record a vendor
 * payout that has already been transferred outside the system.
 */
class FinancialTransaction extends Model
{
    use SoftDeletes;

    public const TYPES = ['customer_payment', 'platform_commission', 'vendor_earning', 'vendor_payout'];
    public const STATUSES = ['pending', 'available', 'paid', 'failed'];

    protected $fillable = [
        'order_id', 'vendor_id', 'type', 'amount', 'status', 'payment_method', 'transaction_reference', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id')->withTrashed();
    }
}
