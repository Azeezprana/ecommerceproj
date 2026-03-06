<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class AnniversaryDiscount extends Model
{
    
    
    protected $table = 'anniversary_discounts';
    
    public $timestamps = true;

    protected $fillable = [
        'offer_name',
        'customer_type',
        'discount_type',
        'discount',
        'start_time',
        'end_time',
    ];

    protected $casts = [
        'offer_name'    => 'string',
        'customer_type' => 'string',
        'discount_type' => 'string',
        'discount'      => 'decimal:2',
        'start_time'    => 'datetime',
        'end_time'      => 'datetime',
    ];
}