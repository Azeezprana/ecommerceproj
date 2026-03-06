<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use App\Coupon;

class AbandonedCartCoupons extends Model
{
    protected $fillable = [
        'code', 'coupon_discount_type','coupon_discount_value','filters', 'associate_email',
        'expiry_days', 'test_email'
    ];

    protected $casts = [
        'filters' => 'array'
    ];

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }
}
