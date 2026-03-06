<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NetworkTransaction extends Model
{
    protected $table = 'network_transactions';

    protected $fillable = [
        'customer_id',
        'payment_status',
        'order_status',
        'paymentMethod',
        'orderRef',
        'paymentRef',
        'authorizationCode',
        'cardNo',
        'authorisedValue',
        'capturedValue',
        'order_id',
        'address_id',
        'billing_address_id',
        'coupon_code',
        'coupon_type',
        'coupon_bearer',
        'coupon_discount',
        'coupon_corporate_id',
        'coupon_corporate_name',
        'order_created',
        'is_processing',
        'cart_details',
        'JSON',
    ];

    // if your table doesn’t use updated_at / created_at columns automatically
    public $timestamps = true;
}
