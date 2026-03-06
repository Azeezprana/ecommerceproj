<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class CustomerPriceCustomer extends Model
{
    protected $table = 'customer_price_customers';

    protected $fillable = [
        'master_id',
        'customer_id',
    ];

    public function master()
    {
        return $this->belongsTo(CustomerPriceMaster::class, 'master_id');
    }
}
