<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\DealOfTheDay;
use App\Model\Product;
use App\CPU\Helpers;

class DealOfTheDayController extends Controller
{
    public function get_deal_of_the_day_product(Request $request, $branch_id = null, $user_id = 0)
    {
        $branch_id = $branch_id ?? 1;
    
        $deal_of_the_day = DealOfTheDay::where('deal_of_the_days.status', 1)->first();
    
        if ($deal_of_the_day) {
    
            // ✅ Use where + first() (NOT find)
            $product = Product::query()
                ->active()
                ->withCustomerPrice($branch_id, $user_id)
                ->where('products.branch_id', $branch_id)
                ->where('products.id', $deal_of_the_day->product_id)
                ->first();
    
            // 🔄 Fallback if deal product not found
            if (!$product) {
                $product = Product::query()
                    ->active()
                    ->withCustomerPrice($branch_id, $user_id)
                    ->where('products.branch_id', $branch_id)
                    ->inRandomOrder()
                    ->first();
            }
    
        } else {
    
            // 🔄 No deal exists → random product
            $product = Product::query()
                ->active()
                ->withCustomerPrice($branch_id, $user_id)
                ->where('products.branch_id', $branch_id)
                ->inRandomOrder()
                ->first();
        }
    
        // 🛡️ Safety check
        if (!$product) {
            return response()->json(null, 404);
        }
    
        // ✅ Format response
        $product = Helpers::product_data_formatting($product);
    
        return response()->json($product, 200);
    }

}
