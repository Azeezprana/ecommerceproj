<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CorporateCoupon extends Model
{
    use HasFactory;

    protected $table = 'corporate_coupons';

    protected $fillable = [
        'corporate_name',
        'email',
        'country',
        'city',
        'area',
        'address',
        'contact_person',
        'mobile_number',
        'estimated_employees',
        'discount_type',
        'discount_amount',
        'coupon_url',
        'other_details',
        'status',
    ];

    // If you want to automatically cast discount_amount to float
    protected $casts = [
        'discount_amount' => 'float',
        'estimated_employees' => 'integer',
    ];
}
