<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Fiesta packages and AI Planner options. Not managed by this admin version. */
class Package extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'type', 'created_by_user_id', 'customer_id', 'name', 'description', 'event_type_id',
        'event_date', 'guest_count', 'budget', 'level', 'price', 'available_dates', 'planner_details',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'budget' => 'decimal:2',
            'price' => 'decimal:2',
            'available_dates' => 'array',
            'planner_details' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function eventType(): BelongsTo
    {
        return $this->belongsTo(EventType::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PackageItem::class);
    }
}
