<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

/**
 * A customer's rating of a purchased service line.
 *
 * Soft deletion is how an admin hides an inappropriate review: the row
 * (and its history) stays in the database but is excluded from normal queries.
 */
class Review extends Model
{
    use SoftDeletes;

    protected $fillable = ['order_item_id', 'customer_id', 'service_id', 'rating', 'comment'];

    /**
     * Business rule enforced on the backend for every way a review can be created:
     * a review is only valid for the customer who bought the service line, for that
     * same service, and only after the line has been completed.
     */
    protected static function booted(): void
    {
        static::saving(function (Review $review) {
            $item = OrderItem::with('order')->find($review->order_item_id);

            $isValid = $item
                && $item->status === 'completed'
                && $item->order
                && (int) $item->order->customer_id === (int) $review->customer_id
                && (int) $item->service_id === (int) $review->service_id;

            if (! $isValid) {
                throw ValidationException::withMessages([
                    'order_item_id' => 'A review can only be left by the customer who purchased this service, after it has been completed.',
                ]);
            }
        });
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id')->withTrashed();
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }
}
