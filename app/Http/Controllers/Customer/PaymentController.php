<?php

namespace App\Http\Controllers\Customer;

use App\CPU\CartManager;
use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\CartShipping;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Model\Cart;
use App\Model\ShippingType;
use App\Model\ShippingAddress;
use App\CPU\BackEndHelper;
use App\Model\CorporateUser;
use App\Model\Coupon;
use App\Model\Order;
use Carbon\Carbon;

class PaymentController extends Controller
{
    public function payment(Request $request)
    {
        // return response()->json(['errors' => ['code' => 'order-payment', 'message' => $request->payment_method]], 403);
        $validator = Validator::make($request->all(), [
            'billing_address_id' => 'required',
            'customer_id' => 'required',
        ]);

        if ($validator->errors()->count() > 0) {
            return response()->json(['errors' => Helpers::error_processor($validator)]);
        }

        session()->put('customer_id', $request['customer_id']);
        session()->put('order_note', $request['order_note']);
        session()->put('address_id', $request['address_id']);
        session()->put('billing_address_id', $request['billing_address_id']);
        session()->put('coupon_code', $request['coupon_code']);
        session()->put('coupon_discount', $request['coupon_discount']);
        session()->put('payment_mode', 'app');
        session()->put('order_from', 'app');
         $now = Carbon::now();
        $discount=0;
        $sub_total=0;
        $total_tax=0;
        $total_discount_on_product=0;
        $cart=CartManager::get_cart();
        if($cart->count() > 0){
            foreach($cart as $key => $cartItem){
                $sub_total+=$cartItem['price']*$cartItem['quantity'];
                $total_tax+=$cartItem['tax_model']=='exclude' ? ($cartItem['tax']*$cartItem['quantity']):0;
                $total_discount_on_product+=$cartItem['discount']*$cartItem['quantity'];
            }
            $type_of_d = 'anniversary_discounts';
            $amount = $sub_total-$total_discount_on_product;
            $amount = BackEndHelper::usd_to_currency($amount);
            
            $customerId = $request['customer_id'] ?? 0;
             $corporatedata = CorporateUser::join(
                    'anniversary_discounts',
                    'corporate_users.corporate_id',
                    '=',
                    'anniversary_discounts.customer_type'
                )
                ->where('corporate_users.customer_id', $customerId)
                ->where('anniversary_discounts.status', 1)
                ->where('anniversary_discounts.start_time', '<=', $now)
                ->where('anniversary_discounts.end_time', '>=', $now)
                ->first();
                
            if(!isset($corporatedata)){
                 $type_of_d = 'standard_discount';
                $corporatedata = CorporateUser::join('corporate_coupons', 'corporate_users.corporate_id', '=', 'corporate_coupons.id')
                ->where('corporate_users.customer_id', $customerId)
                ->where('corporate_coupons.status', 1)
                ->first();
            }
            
            $corporateCouponCodes = Coupon::where('corporate_id', $corporatedata->corporate_id)
                ->where('status', 1)
                ->pluck('code')
                ->toArray();

            $hasUsedAnyCorporateCoupon = false;
            if (!empty($corporateCouponCodes)) {
                $hasUsedAnyCorporateCoupon = Order::where('customer_id', $request['customer_id'])
                    ->whereIn('coupon_code', $corporateCouponCodes)
                    ->exists();
            }
            
            // $coupon = optional($corporatedata)->corporate_id
            //     ? Coupon::where('corporate_id', $corporatedata->corporate_id)->first()
            //     : null;
            
            // // Step 2: Get the coupon code safely
            // $couponCode = optional($coupon)->code;
            
            // // Step 3: Check if the logged-in customer has already used this coupon
            // $hasUsedCoupon = false;
            
            // if ($couponCode) {
            //     $hasUsedCoupon = Order::where('customer_id', $request['customer_id'])
            //         ->where('coupon_code', $couponCode)
            //         ->groupBy('order_group_id')
            //         ->exists(); // more efficient than count()
            // }
            if($request->has('coupon_discount') && (empty($request->coupon_code)) && isset($corporatedata) && !empty($corporatedata) && ($hasUsedAnyCorporateCoupon || $type_of_d = 'anniversary_discounts')){
                if($corporatedata->discount_type == 'percentage'){
                    $discount = (($sub_total / 100) * $corporatedata->discount_amount);
                }else{
                    if ($sub_total > $corporatedata->discount_amount){
                        $discount = $corporatedata->discount_amount;
                    }
                }
                session()->put('coupon_discount', $discount);
                session()->put('coupon_corporate_id', $corporatedata->corporate_id);
                session()->put('coupon_corporate_name', $corporatedata->corporate_name);
                session()->put('coupon_corporate_type', 'corporate_coupon');
                session()->put('coupon_corporate_type_of_d', $type_of_d);
            }
 
        }
        
        if ($request->filled('corporate_user_id') && $request->filled('corporate_user_name')) {
            $corporate_user_id = $request->input('corporate_user_id');
            $corporate_user_name = $request->input('corporate_user_name');
        
            session()->put('coupon_corporate_id', $corporate_user_id);
            session()->put('coupon_corporate_name', $corporate_user_name);
        }

        $payment_method = $request->payment_method;
        $discount = $request['coupon_discount'] ?? 0;
        if ($discount > 0) {
            session()->put('coupon_code', $request['coupon_code']);
            session()->put('coupon_discount', $discount);
        }

        $cart_group_ids = CartManager::get_cart_group_ids();
        $shippingMethod = Helpers::get_business_settings('shipping_method');
        $cartShippingMethod = Helpers::get_business_settings('cart_shipping_method');
        $carts = Cart::whereIn('cart_group_id', $cart_group_ids)->get();
        $physical_product = false;
        foreach($carts as $cart)
        {
            if($cart->product_type == 'physical'){
                $physical_product = true;
            }

            if ($shippingMethod == 'inhouse_shipping') {
                $admin_shipping = ShippingType::where('seller_id',0)->first();
                $shipping_type = isset($admin_shipping)==true?$admin_shipping->shipping_type:'order_wise';
            } else {
                if($cart->seller_is == 'admin'){
                    $admin_shipping = ShippingType::where('seller_id',0)->first();
                    $shipping_type = isset($admin_shipping)==true?$admin_shipping->shipping_type:'order_wise';
                }else{
                    $seller_shipping = ShippingType::where('seller_id',$cart->seller_id)->first();
                    $shipping_type = isset($seller_shipping)==true?$seller_shipping->shipping_type:'order_wise';
                }
            }

            if($shipping_type == 'order_wise' && $cartShippingMethod == 1 ){
                $cart_shipping = CartShipping::where('cart_group_id', $cart->cart_group_id)->first();
                if (!isset($cart_shipping) && $physical_product) {
                    return response()->json(['errors' => ['code' => 'shipping-method', 'message' => 'Data not found']], 403);
                }
            }
        }
        
        if ($request->has('billing_address_id')) {
            $shipping_address = ShippingAddress::where(['customer_id' => $request['customer_id'], 'id' => $request['billing_address_id']])->first();
            if (!$shipping_address) {
                
                return response()->json(['errors' => ['code' => 'address-page', 'message' => 'Address Not Found']], 403);
            }
            
            if (
                empty($shipping_address->latitude) || 
                empty($shipping_address->longitude) || 
                $shipping_address->latitude == 0.0 || 
                $shipping_address->longitude == 0.0
            ) {
                
                return response()->json(['errors' => ['code' => 'address-page', 'message' => 'Invalid Address Coordinates.']], 403);
            }
        }

        $customer = User::find($request['customer_id']);

        if (isset($customer)) {
            return view(VIEW_FILE_NAMES['mobile_app_payment_view'], compact('payment_method'));
        }

        return response()->json(['errors' => ['code' => 'order-payment', 'message' => 'Data not found']], 403);
    }

    public function success()
    {
        return response()->json(['message' => 'Payment succeeded'], 200);
    }

    public function fail()
    {
        return response()->json(['message' => 'Payment failed'], 403);
    }
    
    
    public function wallet_paymentby_payment_method(Request $request)
    {
        
        $validator = Validator::make($request->all(), [
            'wallet_amount_to_add' => 'required',
            'payment_method' => 'required',
        ]);

        if ($validator->errors()->count() > 0) {
            return response()->json(['errors' => Helpers::error_processor($validator)]);
        }
        // $transaction_id=Str::random(2).rand(10000000, 999999999);
        session()->put('customer_id', auth('customer')->id());
         
        $payment_method = $request->payment_method;
        $amount = $request->wallet_amount_to_add;
        //$amount = 500;
        session()->forget('wallet_recharge_amount');
        session()->put('wallet_recharge_amount', $amount);
        $customer = User::find(auth('customer')->id());
 
        if (isset($customer)) {
            $customer_id = $customer->id;
            return view(VIEW_FILE_NAMES['mobile_app_wallet_payment_view'], compact('payment_method','amount','customer_id'));
           
        }
        return response()->json(['errors' => ['code' => 'order-payment', 'message' => 'Data not found']], 403);
    }
    
    public function wallet_payment(Request $request)
    {
        
        $validator = Validator::make($request->all(), [
            'customer_id' => 'required',
        ]);

        if ($validator->errors()->count() > 0) {
            return response()->json(['errors' => Helpers::error_processor($validator)]);
        }

        session()->put('cust_id',$request['customer_id']);
        $payment_method = $request['payment_method'];
        $user = User::find($request['customer_id']);
        $amount=$request['amount'];
        session()->forget('wallet_recharge_amount');
        session()->put('wallet_recharge_amount', $amount);
        session()->put('payment_mode', 'app');
        
        if (isset($user)) {
            $customer_id = $user->id;
            return view(VIEW_FILE_NAMES['mobile_app_view_wallet_payment'], compact('payment_method','amount','customer_id'));
        }

        return response()->json(['errors' => ['code' => 'order-payment', 'message' => 'Data not found']], 403);
    }
}
