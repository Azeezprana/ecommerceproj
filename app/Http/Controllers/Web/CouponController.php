<?php

namespace App\Http\Controllers\Web;

use App\CPU\CartManager;
use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\Coupon;
use App\Model\Order;
use App\Model\Cart;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Model\CorporateUser;

class CouponController extends Controller
{
    public function apply(Request $request)
    {
        $branch_id = session()->get('branch_id') ?? 1;
        $couponLimit = Order::where(['customer_id'=> auth('customer')->id(), 'coupon_code'=> $request['code']])
            ->where('branch_id',$branch_id)
            ->groupBy('order_group_id')->get()->count();

        $coupon_f = Coupon::where(['code' => $request['code']])
            ->where('branch_id',$branch_id)
            ->where('status',1)
            ->whereDate('start_date', '<=', date('Y-m-d'))
            ->whereDate('expire_date', '>=', date('Y-m-d'))->first();
            
            $coupon_f;

        if(!$coupon_f){
            return response()->json([
                'status' => 0,
                'messages' => ['0' => 'Invalid Coupon']
            ]);
        }
        
        $customerId = auth('customer')->id();
        // ✅ Get latest corporate user record
        $corporateUser = CorporateUser::where('customer_id', $customerId)
            ->latest()
            ->first();
    
        $isCorporateUser = $corporateUser !== null;
        $corporateId = $corporateUser?->corporate_id;
    
        // ❌ Restrict corporate users from using public coupons
        if (
            $isCorporateUser &&
            empty($coupon_f->corporate_type) &&
            empty($coupon_f->corporate_id) &&
            $coupon_f->customer_id == 0
        ) {
            return response()->json([
                'status' => 0,
                'messages' => ['0' => 'Public coupons are not applicable for corporate customers.']
            ]);
        }
        
        // ✅ Corporate-based restriction check
        if (!empty($coupon_f->corporate_type) && !empty($coupon_f->corporate_id)) {
            $isLinked = CorporateUser::join('corporate_coupons', 'corporate_users.corporate_id', '=', 'corporate_coupons.id')
                ->where('corporate_users.customer_id', auth('customer')->id())
                ->where('corporate_coupons.status', 1)
                ->where('corporate_coupons.id', $coupon_f->corporate_id)
                ->exists();
        
            if (!$isLinked) {
                return response()->json([
                    'status' => 0,
                    'messages' => ['0' => 'This corporate coupon is not valid for you.']
                ]);
            }
        }
        

        
        if($coupon_f && $coupon_f->coupon_type == 'first_order'){
            $coupon = $coupon_f;
        }else{
            $coupon = $coupon_f->limit > $couponLimit ? $coupon_f : null;
        }
        

        if($coupon && $coupon->coupon_type == 'first_order'){
            $orders = 0;
            if($coupon->coupon_type == 'first_order' && !empty($coupon_f->corporate_type) && !empty($coupon_f->corporate_id)){
                $orders = Order::where(['customer_id'=> auth('customer')->id(),'coupon_code' => $request['code']])->count();
            }else{
                $orders = Order::where(['customer_id'=> auth('customer')->id()])->count();
            }
            
            if($orders>0){
                return response()->json([
                    'status' => 0,
                    'messages' => ['0' => "Sorry this coupon is not valid for this user!"]
                ]);
            }
        }
        
       

        if ($coupon && (($coupon->coupon_type == 'first_order') || ($coupon->coupon_type == 'discount_on_purchase' && ($coupon->customer_id == '0' || $coupon->customer_id == auth('customer')->id())))) {
            
            $total = 0;
            foreach (CartManager::get_cart() as $cart) {
                if($coupon->seller_id == '0' || (is_null($coupon->seller_id) && $cart->seller_is=='admin') || ($coupon->seller_id == $cart->seller_id && $cart->seller_is=='seller')){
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

                session()->put('coupon_code', $request['code']);
                session()->put('coupon_type', $coupon->coupon_type);
                session()->put('coupon_discount', $discount);
                session()->put('coupon_bearer', $coupon->coupon_bearer);
                session()->put('coupon_seller_id', $coupon->seller_id);
                if (!empty($coupon->corporate_id) && !empty($coupon->corporate_type)) {
                    session()->put('coupon_corporate_id', $coupon->corporate_id);
                    session()->put('coupon_corporate_name', $coupon->corporate_type);
                } else {
                    session()->forget('coupon_corporate_id');
                    session()->forget('coupon_corporate_name');
                }
               
                session()->forget('coupon_corporate_type');
                
                Cart::where('customer_id',auth('customer')->id())->update(['wallet_amount'=>0,'wallet_status'=>0,'loyalty_amount'=>0,'loyalty_status'=>0]);
                return response()->json([
                    'status' => 1,
                    'discount' => Helpers::currency_converter($discount),
                    'total' => Helpers::currency_converter($total - $discount),
                    'messages' => ['0' => 'Coupon Applied Successfully!']
                ]);
            }
        }
        elseif($coupon && $coupon->coupon_type == 'free_delivery' && ($coupon->customer_id == '0' || $coupon->customer_id == auth('customer')->id())){
            $total = 0;
            $shipping_fee = 0;
            foreach (CartManager::get_cart() as $cart) {
                if($coupon->seller_id == '0' || (is_null($coupon->seller_id) && $cart->seller_is=='admin') || ($coupon->seller_id == $cart->seller_id && $cart->seller_is=='seller')) {
                    $product_subtotal = $cart['price'] * $cart['quantity'];
                    $total += $product_subtotal;
                    if (is_null($coupon->seller_id) || $coupon->seller_id == '0' || $coupon->seller_id == $cart->seller_id) {
                        $shipping_fee += $cart['shipping_cost'];
                    }
                }
            }

            if ($total >= $coupon['min_purchase']) {
                session()->put('coupon_code', $request['code']);
                session()->put('coupon_type', $coupon->coupon_type);
                session()->put('coupon_discount', $shipping_fee);
                session()->put('coupon_bearer', $coupon->coupon_bearer);
                session()->put('coupon_seller_id', $coupon->seller_id);
                
                if (!empty($coupon->corporate_id) && !empty($coupon->corporate_type)) {
                    session()->put('coupon_corporate_id', $coupon->corporate_id);
                    session()->put('coupon_corporate_name', $coupon->corporate_type);
                } else {
                    session()->forget('coupon_corporate_id');
                    session()->forget('coupon_corporate_name');
                }
                session()->forget('coupon_corporate_type');
                
                Cart::where('customer_id',auth('customer')->id())->update(['wallet_amount'=>0,'wallet_status'=>0,'loyalty_amount'=>0,'loyalty_status'=>0]);
                return response()->json([
                    'status' => 1,
                    'discount' => Helpers::currency_converter($shipping_fee),
                    'total' => Helpers::currency_converter($total - $shipping_fee),
                    'messages' => ['0' => 'Coupon Applied Successfully!']
                ]);
            }
        }

        return response()->json([
            'status' => 0,
            'messages' => ['0' => 'Invalid Coupon']
        ]);
    }
}
