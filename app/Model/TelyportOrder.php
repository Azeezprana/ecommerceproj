<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class TelyportOrder extends Model
{
    protected $table = 'telyport_orders';

    protected $fillable = [
        'nrtc_order_id',
        'business_order_id',
        'telyport_order_id',
        'telyport_status',
        'telyport_message',
        'telyport_request_time',
        'payload_json',
        'response_json',
        'order_date',
        'delivery_date',
        'customer_name',
        'customer_phone',
        'customer_address',
        'pickup_address',
        'pickup_lat',
        'pickup_lng',
        'delivery_lat',
        'delivery_lng',
        'order_type',
        'package_size',
        'urgency_level',
        'is_fragile',
        'is_secure',
        'no_of_items',
        'item_types',
        'instructions',
    ];

    protected $casts = [
        'payload_json' => 'array',
        'response_json' => 'array',
        'telyport_request_time' => 'datetime',
        'order_date' => 'datetime',
        'delivery_date' => 'datetime',
        'is_fragile' => 'boolean',
        'is_secure' => 'boolean',
        'item_types' => 'array',
    ];
}
