<?php

namespace App\Http\Controllers\api\v1;

use App\CPU\Helpers;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Model\FlashDeal;
use App\Model\FlashDealProduct;
use App\Model\Product;

class FlashDealController extends Controller
{
    // public function get_flash_deal()
    // {
    //     $currentDate = Carbon::now()->toDateString();     // e.g., 2025-05-27
    //     $currentTime = Carbon::now()->toTimeString();
    //     try {
    //         $flash_deals = FlashDeal::where('deal_type','flash_deal')
    //             ->where(['status' => 1])
    //             ->whereDate('start_date', '<=', $currentDate)
    //             ->whereDate('end_date', '>=', $currentDate)
    //             ->whereTime('start_time', '<=', $currentTime)
    //             ->whereTime('end_time', '>=', $currentTime)->first();
    //         return response()->json($flash_deals, 200);
    //     } catch (\Exception $e) {
    //         return response()->json(['errors' => $e], 403);
    //     }
    // }
    
    
    public function get_flash_deal(Request $request)
    {
        // return 123;
        try {
            $branchId = $request->branch_id ?? 1;
    
            $currentDate = Carbon::now()->toDateString();   
            $currentTime = Carbon::now()->format('H:i:s');
    
            $flash_deal = FlashDeal::where('deal_type', 'flash_deal')
                ->where('status', 1)
                ->where('branch_id', $branchId)
                ->whereDate('start_date', '<=', $currentDate)
                ->whereDate('end_date', '>=', $currentDate)
                ->whereRaw('TIME(TRIM(start_time)) <= ?', [$currentTime])
                ->whereRaw('TIME(TRIM(end_time)) >= ?', [$currentTime])
                ->first();
    
            return response()->json($flash_deal, 200);
    
        } catch (\Exception $e) {
            return response()->json([
                'errors' => $e->getMessage()
            ], 500);
        }
    }
    
    
    // public function get_flash_deal()
    // {
    //     $currentDate = Carbon::now()->toDateString();     // e.g., 2025-05-27
    //     $currentTime = Carbon::now()->toTimeString();
    //     $currentTimetwo = now()->format('H:i:s');
    //     try {
    //         $flash_deals = FlashDeal::where('deal_type','flash_deal')
    //             ->where(['status' => 1])
    //             ->whereDate('start_date', '<=', date('Y-m-d'))
    //             ->whereDate('end_date', '>=', date('Y-m-d'))
    //             ->whereRaw('TIME(TRIM(start_time)) <= ?', [$currentTimetwo])
    //             ->whereRaw('TIME(TRIM(end_time)) >= ?', [$currentTimetwo])
                
    //             ->first();
    //         return response()->json($flash_deals, 200);
    //     } catch (\Exception $e) {
    //         return response()->json(['errors' => $e], 403);
    //     }
    // }
    

    // public function get_products($deal_id)
    // {
    //     $products = [];
    
    //     $flashDealProducts = FlashDealProduct::with(['product' => function($query) {
    //                                 $query->active()->with(['rating']);
    //                             }])
    //                             ->whereHas('product', function($q) {
    //                                 $q->active();
    //                             })
    //                             ->where('flash_deal_id', $deal_id)
    //                             ->get();
    
    //     foreach ($flashDealProducts as $fdp) {
    //         if ($fdp->product) {
    //             $productData = Helpers::product_data_formatting($fdp->product, false);
    //             $productData['discount'] = $fdp->discount;
    //             $productData['discount_type'] = $fdp->discount_type;
    //             $products[] = $productData;
    //         }
    //     }
    
    //     return response()->json($products, 200);
    // }
    
    public function get_products($deal_id, $user_id, $branchId)
    {
        $products = [];
    
        $flashDealProducts = FlashDealProduct::with([
            'product' => function ($query) use ($branchId, $user_id) {
                $query->active()
                      ->where('products.branch_id', $branchId)
                      ->withCustomerPrice($branchId, $user_id)
                      ->with(['rating']);
            }
        ])
        ->where('flash_deal_id', $deal_id)
        ->whereHas('product', function ($q) use ($branchId) {
            $q->active()->where('products.branch_id', $branchId);
        })
        ->get();
    
        foreach ($flashDealProducts as $fdp) {
            if ($fdp->product) {
                $productData = Helpers::product_data_formatting($fdp->product, false);
    
                // 🔥 Flash deal overrides
                $productData['discount'] = $fdp->discount;
                $productData['discount_type'] = $fdp->discount_type;
    
                $products[] = $productData;
            }
        }
    
        return response()->json($products, 200);
    }

}
