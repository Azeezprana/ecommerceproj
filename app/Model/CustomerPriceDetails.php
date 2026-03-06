<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class CustomerPriceDetails extends Model
{
    protected $table = 'customer_price_details';

    protected $fillable = [
        'master_id',
        'product_id',
        'mrp_price',
        'cost_price',
        'sale_price',
    ];

    public function master()
    {
        return $this->belongsTo(CustomerPriceMaster::class, 'master_id');
    }
}
