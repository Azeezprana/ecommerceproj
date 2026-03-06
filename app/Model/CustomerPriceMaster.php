<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class CustomerPriceMaster extends Model
{
    protected $table = 'customer_price_master';

    protected $fillable = [
        'branch_id',
        'customer_type_id',
        'created_by',
        'status',
    ];

    public function customers()
    {
        return $this->hasMany(CustomerPriceCustomer::class, 'master_id');
    }

    public function details()
    {
        return $this->hasMany(CustomerPriceDetails::class, 'master_id');
    }

    public function individualPrices()
    {
        return $this->hasMany(CustomerIndividualPrice::class, 'master_id');
    }
}
