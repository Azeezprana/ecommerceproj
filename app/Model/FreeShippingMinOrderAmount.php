<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FreeShippingMinOrderAmount extends Model
{
    protected $table = 'free_shipping_min_order_amount';

    protected $fillable = [
        'branch_id',
        'free_delivery_order_amount',
        'status'
    ];
    
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
