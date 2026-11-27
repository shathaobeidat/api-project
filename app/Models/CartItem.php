<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A current cart line, linked directly to a user (there is no carts table). */
class CartItem extends Model
{
    use SoftDeletes;

    protected $fillable = ['user_id', 'item_type', 'service_id', 'package_id', 'quantity', 'event_date', 'guest_count'];

    protected function casts(): array
    {
        return ['event_date' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}
