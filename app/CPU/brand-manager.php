<?php

namespace App\CPU;

use App\Model\Brand;
use App\Model\Product;

class BrandManager
{
    public static function get_brands()
    {
        return Brand::withCount('brandProducts')->latest()->get();
    }

   public static function get_products($brand_id,$branch_id, $user_id = 0)
    {
        // return Helpers::product_data_formatting(Product::active()->where(['brand_id' => $brand_id,'branch_id',$branch_id])->get(), true);
        return Helpers::product_data_formatting(
            Product::active()
                ->withCustomerPrice($branch_id, $user_id)
                ->where([
                    'products.brand_id' => $brand_id,
                    'products.branch_id' => $branch_id
                ])->orderByRaw('(current_stock > 0) ASC')->get(), 
            true
        );
    }
    

    public static function get_active_brands(){
        return Brand::active()->withCount('brandProducts')->latest()->get();
       
    }
    
    
    
    public static function get_active_brands_new()
    {
        return Brand::active()
            ->withCount(['branchProducts'])   // <-- branch-based count
            ->latest()
            ->get();
    }
}
