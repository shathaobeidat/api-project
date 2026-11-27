<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
 
class ServiceEventType extends Pivot
{
    protected $table = 'service_event_types';

    public $incrementing = true;
}
