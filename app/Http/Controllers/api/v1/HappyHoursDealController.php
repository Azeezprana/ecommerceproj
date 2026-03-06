<?php

namespace App\Http\Controllers\api\v1;

use Carbon\Carbon;
use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\HappyHour;
use App\Model\HappyHourProduct;
use App\Model\Product;
use Illuminate\Http\Request;

class HappyHoursDealController extends Controller
{
    // public function get_happy_hours()
    // {
    //     $currentTime = Carbon::now()->format('Y-m-d H:i:s');
    //     try {
    //         $happy_hours = HappyHour::where('deal_type','happy_hours')
    //             ->where(['status' => 1])
    //             ->where('start_time', '<=', $currentTime)
    //             ->where('end_time', '>=', $currentTime)
    //             ->first();
    //         return response()->json($happy_hours, 200);
    //     } catch (\Exception $e) {
    //         return response()->json(['errors' => $e], 403);
    //     }

    // }
    
    
    public function get_happy_hours(Request $request)
    {
       
        
        $branchId = $request->branch_id ?? 1;
        $currentTime = Carbon::now()->format('Y-m-d H:i:s');
        $currentTimetwo = now()->format('H:i:s');
        try {
            $happy_hours = HappyHour::where('deal_type','happy_hours')
                ->where(['status' => 1])
                ->where('branch_id', $branchId)
                ->whereDate('start_time', '<=', date('Y-m-d'))
                ->whereDate('end_time', '>=', date('Y-m-d'))
                ->whereRaw('TIME(TRIM(start_time)) <= ?', [$currentTimetwo])
                ->whereRaw('TIME(TRIM(end_time)) >= ?', [$currentTimetwo])
                ->first();
            return response()->json($happy_hours, 200);
        } catch (\Exception $e) {
            return response()->json(['errors' => $e], 403);
        }

    }
    
    
  public function get_products(Request $request, $productID)
    {
        try {
            $userId   = (int) $request->query('user_id', 0);
            $branchId = (int) $request->query('branch_id', 1);
    
            $products = [];
    
            $happyHourProducts = HappyHourProduct::with([
                    'product.rating'
                ])
                ->where('happy_hour_id', $productID)
                ->get();
    
            foreach ($happyHourProducts as $hhp) {
    
                // SAFETY CHECK
                if (!$hhp->product || $hhp->product->status != 1) {
                    continue;
                }
    
                try {
                    $productData = Helpers::product_data_formatting(
                        $hhp->product,
                        false
                    );
    
                    $productData['discount'] = $hhp->discount;
                    $productData['discount_type'] = $hhp->discount_type;
    
                    $products[] = $productData;
    
                } catch (\Exception $e) {
                    \Log::error('Product formatting error', [
                        'product_id' => $hhp->product_id,
                        'error' => $e->getMessage()
                    ]);
                }
            }
    
            return response()->json([
                'status'    => 'success',
                'deal_id'   => (int) $productID,
                'user_id'   => $userId,
                'branch_id' => $branchId,
                'products'  => $products,
            ], 200);
    
        } catch (\Exception $e) {
    
            \Log::error('Happy hour products API error', [
                'deal_id' => $productID,
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString()
            ]);
    
            return response()->json([
                'status'  => 'error',
                'message' => 'Something went wrong while fetching products',
            ], 500);
        }
    }


    // public function get_products($deal_id)
    // {
    //     $products = [];
    
    //     $happyHourProducts = HappyHourProduct::with(['product' => function($query) {
    //                                 $query->active()->with(['rating']);
    //                             }])
    //                             ->whereHas('product', function($q) {
    //                                 $q->active();
    //                             })
    //                             ->where('happy_hour_id', $deal_id)
    //                             ->get();
    
    //     foreach ($happyHourProducts as $hhp) {
    //         if ($hhp->product) {
    //             $productData = Helpers::product_data_formatting($hhp->product, false);
    //             $productData['discount'] = $hhp->discount;
    //             $productData['discount_type'] = $hhp->discount_type;
    //             $products[] = $productData;
    //         }
    //     }
    
    //     return response()->json($products, 200);
    // }

}
