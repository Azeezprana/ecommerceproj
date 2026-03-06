<?php

namespace App\Http\Controllers\api\v1;

use App\CPU\CartManager;
use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\Coupon;
use App\Model\Order;
use App\Model\Cart;
use App\Model\CorporateUser;
use Carbon\Carbon;
use Illuminate\Http\Request;
use function App\CPU\translate;

class CouponController extends Controller
{
    
    
    // public function list(Request $request)
    // {
    //     try {
    //         $branch_id = $request['branch_id'] ?? 1;
    //         $user = $request->user();
    //         $userId = $user ? $user->id : null;
    //         $today = Carbon::today()->toDateString();
    //         $coupons = collect();
    
    //         $isCorporate = false;
    //         $corporateIds = [];
    
    //         // ------------------ Step 1: Corporate user check ------------------
    //         if ($userId) {
    //             $corporateIds = CorporateUser::join('corporate_coupons', 'corporate_users.corporate_id', '=', 'corporate_coupons.id')
    //                 ->where('corporate_users.customer_id', $userId)
    //                 ->where('corporate_coupons.status', 1)
    //                 ->pluck('corporate_coupons.id')
    //                 //->where('branch_id', $branch_id)
    //                 ->toArray();
    
    //             $isCorporate = !empty($corporateIds);
    //         }
    
    //         // ------------------ Step 2: Customer-specific coupons ------------------
    //         if ($userId) {
    //             $customerCoupons = Coupon::with('seller')
    //                 ->where('status', 1)
    //                 ->where('visible_status', 1)
    //                 ->whereDate('start_date', '<=', $today)
    //                 ->whereDate('expire_date', '>=', $today)
    //                 ->where('customer_id', $userId)
    //                 ->where('branch_id', $branch_id)
    //                 ->get();
    
    //             $coupons = $coupons->merge($customerCoupons);
    //         }
    
    //         // ------------------ Step 3: Corporate coupons ------------------
    //         if ($isCorporate) {
    //             $corporateCoupons = Coupon::with('seller')
    //                 ->whereNotNull('corporate_type')
    //                 ->where('status', 1)
    //                 ->where('visible_status', 1)
    //                 ->whereDate('start_date', '<=', $today)
    //                 ->whereDate('expire_date', '>=', $today)
    //                 ->where('customer_id', 0)
    //                 ->whereIn('corporate_id', $corporateIds)
    //                 ->where('branch_id', $branch_id)
    //                 ->get();
    
    //             $coupons = $coupons->merge($corporateCoupons);
    //         }
    
    //         // ------------------ Step 4: Public coupons ------------------
    //         if (!$isCorporate || !$userId) {
    //             $publicCoupons = Coupon::with('seller')
    //                 ->whereNull('corporate_type')
    //                 ->where('status', 1)
    //                 ->where('visible_status', 1)
    //                 ->whereDate('start_date', '<=', $today)
    //                 ->whereDate('expire_date', '>=', $today)
    //                 ->where('customer_id', 0)
    //                 ->where('branch_id', $branch_id)
    //                 ->get();
    
    //             $coupons = $coupons->merge($publicCoupons);
    //         }
    
    //         // ------------------ Step 5: Return combined coupons ------------------
    //         $coupons = $coupons->unique('id')->shuffle()->values();
            
    //         $filteredCoupons = $coupons->filter(function ($coupon) use ($userId) {
    //             // If the coupon has a usage limit, check it
    //             if ($coupon->limit && $userId) {
    //                 $usedCount = \App\Model\Order::where('customer_id', $userId)
    //                     ->where('coupon_code', $coupon->code)
    //                     ->distinct('order_group_id')
    //                     ->count('order_group_id');
    
    //                 // Hide coupon if user already used it up
    //                 return $usedCount < $coupon->limit;
    //             }
    //             return true; // keep coupon if no limit
    //         });
            
    //         // Optional: Randomize the order
    //         $filteredCoupons = $filteredCoupons->shuffle()->values();
    
    //         return response()->json($filteredCoupons, 200);
    
    //     } catch (\Exception $e) {
    //         return response()->json(['errors' => $e->getMessage()], 403);
    //     }
    // }
    
    public function list(Request $request)
    {
        try {
            $branch_id = $request['branch_id'] ?? 1;
            $user = $request->user();
            $userId = $user ? $user->id : null;
            $today = Carbon::today()->toDateString();
            $coupons = collect();
    
            $isCorporate = false;
            $corporateIds = [];
    
            // ------------------ Step 1: Corporate user check ------------------
            if (!empty($userId)) {
                $corporateIds = CorporateUser::join('corporate_coupons', 'corporate_users.corporate_id', '=', 'corporate_coupons.id')
                    ->where('corporate_users.customer_id', $userId)
                    ->where('corporate_coupons.status', 1)
                    ->pluck('corporate_coupons.id')
                    ->toArray();
    
                $isCorporate = !empty($corporateIds);
            }
    
            // ------------------ Step 2: Customer-specific coupons ------------------
            if (!empty($userId)) {
                $customerCoupons = Coupon::with('seller')
                    ->where('status', 1)
                    ->where('visible_status', 1)
                    ->whereDate('start_date', '<=', $today)
                    ->whereDate('expire_date', '>=', $today)
                    ->where('customer_id', $userId)
                    ->where('branch_id', $branch_id)
                    ->get();
    
                $coupons = $coupons->merge($customerCoupons);
            }
    
            // ------------------ Step 3: Corporate coupons ------------------
            if (!empty($corporateIds)) {
                $corporateCoupons = Coupon::with('seller')
                    ->whereNotNull('corporate_type')
                    ->where('status', 1)
                    ->where('visible_status', 1)
                    ->whereDate('start_date', '<=', $today)
                    ->whereDate('expire_date', '>=', $today)
                    ->where('customer_id', 0)
                    ->whereIn('corporate_id', $corporateIds)
                    ->where('branch_id', $branch_id)
                    ->get();
    
                $coupons = $coupons->merge($corporateCoupons);
            }
    
            // ------------------ Step 4: Public coupons ------------------
            if (empty($userId) || !$isCorporate) {
                $publicCoupons = Coupon::with('seller')
                    ->whereNull('corporate_type')
                    ->where('status', 1)
                    ->where('visible_status', 1)
                    ->whereDate('start_date', '<=', $today)
                    ->whereDate('expire_date', '>=', $today)
                    ->where('customer_id', 0)
                    ->where('branch_id', $branch_id)
                    ->get();
    
                $coupons = $coupons->merge($publicCoupons);
            }
    
            // ------------------ Step 5: Unique & Shuffle ------------------
            $coupons = $coupons->unique('id')->shuffle()->values();
    
            // ------------------ Step 6: Filter by usage limit ------------------
            $filteredCoupons = $coupons->filter(function ($coupon) use ($userId) {
                if (!empty($coupon->limit) && !empty($userId)) {
                    $usedCount = \App\Model\Order::where('customer_id', $userId)
                        ->where('coupon_code', $coupon->code)
                        ->distinct('order_group_id')
                        ->count('order_group_id');
    
                    return $usedCount < $coupon->limit;
                }
                return true;
            })->values();
    
            // ------------------ Convert all NULL values to "" ------------------
            $cleanData = $filteredCoupons->map(function ($coupon) {
                return $this->convertNullToEmpty($coupon);
            });
    
            return response()->json($cleanData, 200);
    
        } catch (\Exception $e) {
            return response()->json(['errors' => $e->getMessage()], 403);
        }
    }
    
    /**
     * Recursively convert all null values into empty strings.
     */
    private function convertNullToEmpty($data)
    {
        $data = json_decode(json_encode($data), true); // Convert to array
    
        array_walk_recursive($data, function (&$value) {
            if (is_null($value)) {
                $value = "";
            }
        });
    
        return $data;
    }
    
    public function apply(Request $request)
    {
        // return $request;
        $branch_id = $request['branch_id'] ?? 1;
        $couponLimit = Order::where(['customer_id'=> $request->user()->id, 'coupon_code'=> $request['code']])
            ->groupBy('order_group_id')->get()->count();

        $coupon_f = Coupon::where(['code' => $request['code']])
            ->where('status',1)
            ->where('branch_id', $branch_id)
            ->whereDate('start_date', '<=', date('Y-m-d'))
            ->whereDate('expire_date', '>=', date('Y-m-d'))->first();

        if(!$coupon_f){
            return response()->json(translate('invalid_coupon'), 202);
        }
        if($coupon_f && $coupon_f->coupon_type == 'first_order'){
            $coupon = $coupon_f;
        }else{
            $coupon = $coupon_f->limit > $couponLimit ? $coupon_f : null;
        }

        if($coupon && $coupon->coupon_type == 'first_order'){
            $orders = Order::where(['customer_id'=> $request->user()->id])->count();
            if($orders>0){
                return response()->json(translate('sorry_this_coupon_is_not_valid_for_this_user'), 202);
            }
        }

        if ($coupon && (($coupon->coupon_type == 'first_order') || ($coupon->coupon_type == 'discount_on_purchase' && ($coupon->customer_id == '0' || $coupon->customer_id == $request->user()->id)))) {
            $total = 0;
            foreach (CartManager::get_cart_for_api($request) as $cart) {
                if((is_null($coupon->seller_id) && $cart->seller_is=='admin') || $coupon->seller_id == '0' || ($coupon->seller_id == $cart->seller_id && $cart->seller_is=='seller')){
                    $product_subtotal = $cart['price'] * $cart['quantity'];
                    $total += $product_subtotal;
                }
            }
            if ($total >= $coupon['min_purchase']) {
                if ($coupon['discount_type'] == 'percentage') {
                    $discount = (($total / 100) * $coupon['discount']) > $coupon['max_discount'] ? $coupon['max_discount'] : (($total / 100) * $coupon['discount']);
                } else {
                    $discount = $coupon['discount'];
                }
                Cart::where('customer_id',$request->user()->id)->update(['wallet_amount'=>0,'wallet_status'=>0,'loyalty_amount'=>0,'loyalty_status'=>0]);
                return response()->json([
                    'coupon_discount' => $discount,
                    'coupon_type' => $coupon->coupon_type
                ], 200);
            }
        }elseif($coupon && $coupon->coupon_type == 'free_delivery' && ($coupon->customer_id == '0' || $coupon->customer_id == $request->user()->id)){
            $total = 0;
            $shipping_fee = 0;
            // $shippingMethod=Helpers::get_business_settings('shipping_method');
            // $admin_shipping = \App\Model\ShippingType::where('seller_id', 0)->first();
            // $shipping_type = isset($admin_shipping) == true ? $admin_shipping->shipping_type : 'order_wise';

            // foreach (CartManager::get_cart_for_api($request) as $cart) {
            //     if($coupon->seller_id == '0' || (is_null($coupon->seller_id) && $cart->seller_is=='admin') || ($coupon->seller_id == $cart->seller_id && $cart->seller_is=='seller')) {
            //         $product_subtotal = $cart['price'] * $cart['quantity'];
            //         $total += $product_subtotal;
            //         if (is_null($coupon->seller_id) || $coupon->seller_id == '0' || $coupon->seller_id == $cart->seller_id) {
            //             $shipping_fee += $cart['shipping_cost'];
            //         }
            //     }
            //     if($shipping_type == 'order_wise' && ($coupon->seller_id=='0' || (is_null($coupon->seller_id) && $cart->seller_is=='admin') || ($coupon->seller_id == $cart->seller_id && $cart->seller_is=='seller'))) {
            //         $shipping_fee += CartManager::get_shipping_cost($cart->cart_group_id);
            //     }
            // }
            
            $shippingMethod = Helpers::get_business_settings('shipping_method');

            $admin_shipping = \App\Model\ShippingType::where('seller_id', 0)->first();
            $shipping_type = $admin_shipping ? $admin_shipping->shipping_type : 'order_wise';
            
            $processedCartGroups = []; // 👈 Track unique cart groups
            
            foreach (CartManager::get_cart_for_api($request) as $cart) {
            
                // Coupon applicability check
                $isCouponApplicable =
                    $coupon->seller_id == '0' ||
                    (is_null($coupon->seller_id) && $cart->seller_is == 'admin') ||
                    ($coupon->seller_id == $cart->seller_id && $cart->seller_is == 'seller');
            
                if ($isCouponApplicable) {
                    // Product subtotal
                    $product_subtotal = $cart->price * $cart->quantity;
                    $total += $product_subtotal;
            
                    // Item-wise shipping (if applicable)
                    if ($shipping_type != 'order_wise') {
                        $shipping_fee += $cart->shipping_cost;
                    }
                }
            
                // ✅ Order-wise shipping (add ONCE per cart_group_id)
                if (
                    $shipping_type == 'order_wise' &&
                    $isCouponApplicable &&
                    !in_array($cart->cart_group_id, $processedCartGroups)
                ) {
                    $shipping_fee += CartManager::get_shipping_cost($cart->cart_group_id);
                    $processedCartGroups[] = $cart->cart_group_id;
                }
            }


            if ($total >= $coupon['min_purchase']) {
                Cart::where('customer_id',$request->user()->id)->update(['wallet_amount'=>0,'wallet_status'=>0,'loyalty_amount'=>0,'loyalty_status'=>0]);
                return response()->json([
                    'coupon_discount' => $coupon->coupon_type == 'free_delivery' ? ($shipping_fee + ($request->shipping_fee ?? 0)) : $shipping_fee,
                    'coupon_type' => $coupon->coupon_type
                ], 200);
            }
        }

        return response()->json(translate('invalid_coupon'), 202);
    }
 

    
}
