<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExpressDelivery extends Model
{
    use HasFactory;

    protected $table = 'express_delivery';

    protected $fillable = [
        'branch_id',
        'express_delivery',
        'delivery_order_timeline_in_minutes',
        'express_delivery_amount',
        'express_order_start_time',
        'express_order_end_time',
        'status',
    ];
    
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
