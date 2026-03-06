<?php

namespace App\Http\Controllers\api\v1;

use Carbon\Carbon;
use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\HappyHour;
use App\Model\HappyHourProduct;
use App\Model\Product;

class HappyHoursDealController extends Controller
{
    public function get_happy_hours()
    {
        $currentTime = Carbon::now()->format('H:i:s');
        try {
            $happy_hours = HappyHour::where('deal_type','happy_hours')
                ->where(['status' => 1])
                // ->whereTime('start_time', '<=', $currentTime)
                // ->whereTime('end_time', '>=', $currentTime)
                ->first();
            return response()->json($happy_hours, 200);
        } catch (\Exception $e) {
            return response()->json(['errors' => $e], 403);
        }

    }

    public function get_products($deal_id)
    {
        $p_ids = HappyHourProduct::with(['product'])
                                    ->whereHas('product',function($q){
                                        $q->active();
                                    })
                                    ->where(['happy_hour_id' => $deal_id])
                                    ->pluck('product_id')->toArray();

        if (count($p_ids) > 0) {
            return response()->json(Helpers::product_data_formatting(Product::with(['rating'])->whereIn('id', $p_ids)->get(), true), 200);
        }

        return response()->json([], 200);
    }
}
