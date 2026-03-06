<?php

namespace App\Traits;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

trait HasCustomerPrice
{
    /**
     * Join customer-wise price and calculate final price
     */
    public function scopeWithCustomerPrice($query, $branch_id)
    {
        $customer_id = auth('customer')->id() ?? 0;
    
        return $query
            ->leftJoin('customer_price_master as cpm', function ($join) use ($branch_id) {
                $join->on('cpm.branch_id', '=', 'products.branch_id')
                     ->where('cpm.branch_id', $branch_id)
                     ->where('cpm.status', 1);
            })
    
            ->leftJoin('customer_price_customers as cpc', function ($join) use ($customer_id) {
                $join->on('cpc.master_id', '=', 'cpm.id')
                     ->where('cpc.customer_id', $customer_id);
            })
    
            ->leftJoin('customer_individual_prices as cip', function ($join) use ($customer_id) {
                $join->on('cip.master_id', '=', 'cpm.id')
                     ->on('cip.product_id', '=', 'products.id')
                     ->where('cip.customer_id', $customer_id)
                     ->where('cip.is_active', 1);
            })
    
            ->addSelect([
                'products.*',
                DB::raw('COALESCE(cip.customer_sale_price, products.unit_price) AS final_price')
            ]);
    }

}
