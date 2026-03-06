<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class CancelledHistory extends Model
{
    protected $table = 'cancelled_history';

    protected $fillable = [
        'order_id',
        'cancelled_by',
    ];
}
