<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceRule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'service_id', 'min_quantity', 'max_quantity', 'advance_notice_days', 'daily_limit', 'weekly_limit',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
