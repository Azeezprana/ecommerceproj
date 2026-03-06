<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class CustomerIndividualPrice extends Model
{
    protected $table = 'customer_individual_prices';

    protected $fillable = [
        'master_id',
        'customer_id',
        'product_id',
        'customer_sale_price',
        'is_active',
    ];

    public function master()
    {
        return $this->belongsTo(CustomerPriceMaster::class, 'master_id');
    }
}
