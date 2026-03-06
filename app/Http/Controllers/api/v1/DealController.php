<?php

namespace App\Http\Controllers\api\v1;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\FlashDeal;
use Illuminate\Http\Request;
use App\Model\FlashDealProduct;
use App\Model\Product;

class DealController extends Controller
{
    public function get_featured_deal(Request $request)
    {
        // return 123;
        $branchId = $request->branch_id ?? 1;
        $currentTimetwo = now()->format('H:i:s');
        $featured_deal = FlashDeal::where(['status' => 1])
            ->where(['deal_type' => 'feature_deal'])
            ->where('branch_id', $branchId)
            ->whereDate('start_date', '<=', date('Y-m-d'))
            ->whereDate('end_date', '>=', date('Y-m-d'))
            ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTimetwo])
            ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTimetwo])->first();
    
        $products = [];
    
        if ($featured_deal) {
            $flashDealProducts = FlashDealProduct::with(['product' => function($query) {
                    $query->active()->with(['rating', 'tags']);
                }])
                ->whereHas('product', function ($q) {
                    $q->active();
                })
                ->where('flash_deal_id', $featured_deal->id)
                ->get();
    
            foreach ($flashDealProducts as $fdp) {
                if ($fdp->product) {
                    $productData = Helpers::product_data_formatting($fdp->product, false);
                    $productData['discount'] = $fdp->discount;
                    $productData['discount_type'] = $fdp->discount_type;
                    $products[] = $productData;
                }
            }
        }
    
        return response()->json($products, 200);
    }


}
