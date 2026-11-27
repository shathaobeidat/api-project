<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A purchased service line inside a vendor suborder. Name and prices are
 * snapshots taken at purchase time, so later service edits do not change history.
 */
class OrderItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_id', 'service_id', 'package_id', 'service_name_snapshot', 'quantity', 'event_date',
        'unit_price_snapshot', 'total_price_snapshot', 'status',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'unit_price_snapshot' => 'decimal:2',
            'total_price_snapshot' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}
