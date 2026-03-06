<?php

namespace App\Http\Controllers\api\v1;

use App\CPU\CartManager;
use App\CPU\Convert;
use App\CPU\Helpers;
use App\CPU\OrderManager;
use App\Http\Controllers\Controller;
use App\Model\Admin;
use App\Model\Cart;
use App\Model\Order;
use App\Model\OrderDetail;
use App\Model\Seller;
use App\Model\ShippingAddress;
use App\Traits\CommonTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use function App\CPU\translate;
use App\Model\RefundRequest;
use App\CPU\ImageManager;
use App\Model\DeliveryMan;
use App\CPU\CustomerManager;
use App\CPU\BackEndHelper;
use Carbon\Carbon;
use App\Model\TimeSlot;
use App\Model\BusinessSetting;
use App\Model\CartShipping;
use App\Model\CorporateUser;
use App\Model\Coupon;
use App\User;
use App\Model\Color;
use App\Model\Product;
use App\Model\Branch;
use App\CPU\WMSIntegration;

class OrderController extends Controller
{
    use CommonTrait;
    public function track_order(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        return response()->json(OrderManager::track_order($request['order_id']), 200);
    }
    // public function order_cancel(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'order_id' => 'required'
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json(['errors' => Helpers::error_processor($validator)], 403);
    //     }
    //     $order = Order::find($request->order_id);
        

    //     if (($order->payment_method == 'cash_on_delivery' || $order->payment_method == 'adcb') && ($order->order_status == 'pending' || $order->order_status == 'confirmed' || $order->order_status == 'processing')) {
          
    //          OrderManager::stock_update_on_order_status_change($order, 'canceled');
         
    //         if($order['payment_method'] == 'adcb'){ 
    //             $transaction_ref = str_replace("ADCB_", "", $order['transaction_ref']); 
    //             $refund_status=Helpers::adcb_refund_callback(BackEndHelper::usd_to_currency($order['order_amount']),$transaction_ref);
                
    //             if($refund_status == "APPROVED"){ 
    //                 $message ='amount_refuned_successfully'; 
    //             }else{
    //               $message = translate($refund_status);
    //             }
    //         }
            
    //         Order::where(['id' => $request->order_id])->update([
    //             'order_status' => 'canceled'
    //         ]);

    //         return response()->json(translate('order_canceled_successfully' .' '. $message), 200);
    //     }

    //     return response()->json(translate('status_not_changable_now'), 302);
    // }
    
    public function order_cancel(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id'
        ]);
    
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
    
        $order = Order::find($request->order_id);
    
        if (!$order) {
            return response()->json(translate('Order not found'), 404);
        }
        if ($order->customer_id) {
            $customer = User::find($order->customer_id);

            if ($customer) {
                $cancelledBy = [
                    'id'   => $customer->id,
                    'name' => $customer->f_name ?? '', 
                    'email' => $customer->email ?? '', 
                    'role' => "Customer",
                ];

                $order->cancelled_by = json_encode($cancelledBy);
                $order->save();

                OrderManager::addCancelledHistory($order->id, json_encode($cancelledBy));
            }
        }
        
        if (
            ($order->payment_method == 'cash_on_delivery' || $order->payment_method == 'adcb') &&
            in_array($order->order_status, ['pending', 'confirmed', 'processing'])
        ) {
          
            OrderManager::stock_update_on_order_status_change($order, 'canceled');
      
            $message = '';
    
           if($order['payment_method'] == 'adcb'){
                // Refund only the ADCB-paid portion
                $online_amount = $order['order_amount'] - $order['wallet_amount_paid'];
                $transaction_ref = str_replace("ADCB_", "", $order['transaction_ref']);
                
                $refund_status=Helpers::adcb_refund_callback(BackEndHelper::usd_to_currency($online_amount),$transaction_ref);
                
                if($refund_status == "APPROVED"){
                    
                    Toastr::success(translate('amount_refuned_successfully'));
                    
                    // Also refund wallet amount if applicable
                    if ($order['wallet_amount_paid'] > 0) {
                        CustomerManager::create_wallet_transaction(
                            $order['customer_id'],
                            $order['wallet_amount_paid'],
                            'add_fund_by_admin',
                            'cancelled_by_customer',
                           $order['id']
                        );
            
                        Toastr::success(translate('partial_amount_refuned_to_your_wallet_successfully'));
                    }
                    
                }else{
                    
                   Toastr::error(translate($refund_status)); 
                }
            }
            // Cash on Delivery logic
            if ($order['payment_method'] == 'cash_on_delivery') {
               
                if ($order['wallet_amount_paid'] > 0 && $order['payment_status'] == 'unpaid') {
                     
                    CustomerManager::create_wallet_transaction( 
                        $order['customer_id'],
                        $order['wallet_amount_paid'],
                        'add_fund_by_admin',
                        'cancelled_by_customer',
                       $order['id']
                    ); 
                    
                }
            
                if ($order['payment_status'] == 'paid') { 
                    CustomerManager::create_wallet_transaction(
                         $order['customer_id'],
                         $order['order_amount'], 
                        'add_fund_by_admin',
                        'cancelled_by_customer',
                       $order['id']
                    );  
                }
            }
            
            Order::where(['id' => $request->order_id])->update([
                        'order_status' => 'canceled',
                         'cancel_reason'=>$request['reason'],
                        'cancel_reason_id'=>$request['cancel_reason_id']
                    ]);
            try {

                $prana_tenant_id = Helpers::get_business_settings('prana_tenantId') ?? '';
            
                // Fetch branch safely
                $branch = Branch::where('id', $order['branch_id'])->first();
                $loc_code = $branch->loc_code ?? '';
            
                // Update inventory
                WMSIntegration::Inventory_Update_on_cancel_order($prana_tenant_id, $order['id'], $loc_code);
            
                // Correct function call (removed trailing comma)
                WMSIntegration::bb_inventory_update($order['id'], $loc_code);
            
            } catch (\Exception $ex) {
            
                // Always log errors instead of silently ignoring
                error_log(
                    "[" . date('Y-m-d H:i:s') . "] inventory_update_error: " . $ex->getMessage() . PHP_EOL,
                    3,
                    storage_path("logs/inventory_update.log")
                );
            }
            //Order::where('id',$request->order_id)->update(['order_status' => 'canceled']);
            
           
    
            return response()->json(translate("Order canceled successfully. $message"), 200);
        }
        Helpers::brand_master_order_status_messages($request->order_id, $order->customer_id, 'canceled');
        return response()->json(translate('Status not changeable now'), 302);
    }
    
    
    // public function place_order(Request $request)
    // {
    //     $now = Carbon::now();
        
    //     $user = Helpers::get_customer($request);
    //     session()->put('customer_id',$user->id); 
    //     $cart_group_ids = CartManager::get_cart_group_ids($request);
    //     $carts = Cart::whereIn('cart_group_id', $cart_group_ids)->get();
    //     $timeslot=($request['time_slot_id'] != null) ? $request['time_slot_id']:NULL;
    //     $express_order=($request['express_order'] != null) ? $request['express_order']:0;
    //     $selected_date=($request['delivery_date'] != null) ? $request['delivery_date']:NULL;
    //     $self_shipping_type=($request['order_delivery_type'] != null) ? $request['order_delivery_type']:null; 
    //     $radius_based_delivery_charge=($request['radius_based_delivery_charge'] != null) ? $request['radius_based_delivery_charge']:0; 
    //     $order_platform = $request['order_platform'] ?? 'Android';
    //     $corporate_user_id = $request['corporate_user_id'] ?? null;
    //     $corporate_user_name = $request['corporate_user_name'] ?? null;
    //     $payment_by=($request['payment_by'] != null) ? $request['payment_by']:"";
    //     $transaction_ref=($request['transaction_ref'] != null) ? $request['transaction_ref']:"";
    //     $order_platform=($request['order_platform'] != null) ? $request['order_platform']:"";
    //     $prompt_membership_flag = Helpers::get_business_settings('prompt_membership_flag') ?? 0;
        
        
        
    //     $sub_total =0;
    //     $total_tax =0;
    //     $discount  =0;
    //     $total_discount_on_product=0;
    //     $cart=CartManager::get_cart();
        
    //     if($cart->count() > 0){
    //         foreach($cart as $key => $cartItem){
    //             $sub_total+=$cartItem['price']*$cartItem['quantity'];
    //             $total_tax+=$cartItem['tax_model']=='exclude' ? ($cartItem['tax']*$cartItem['quantity']):0;
    //             $total_discount_on_product+=$cartItem['discount']*$cartItem['quantity'];
    //         }
    //         $type_of_d = 'anniversary_discounts';
    //         $amount = $sub_total-$total_discount_on_product;
    //         $amount = BackEndHelper::usd_to_currency($amount);
            
            
              
    //         $customerId = $user->id ?? 0;
    //                 $corporatedata = CorporateUser::join(
    //                 'anniversary_discounts',
    //                 'corporate_users.corporate_id',
    //                 '=',
    //                 'anniversary_discounts.customer_type'
    //             )
    //             ->where('corporate_users.customer_id', $customerId)
    //             ->where('anniversary_discounts.status', 1)
    //             ->where('anniversary_discounts.start_time', '<=', $now)
    //             ->where('anniversary_discounts.end_time', '>=', $now)
    //             ->first();
            
          
            
    //         if(!isset($corporatedata)){
    //              $type_of_d = 'standard_discount';
    //             $corporatedata = CorporateUser::join('corporate_coupons', 'corporate_users.corporate_id', '=', 'corporate_coupons.id')
    //             ->where('corporate_users.customer_id', $customerId)
    //             ->where('corporate_coupons.status', 1)
    //             ->first();
    //         }
             
                
    //         $coupon = optional($corporatedata)->corporate_id
    //             ? Coupon::where('corporate_id', $corporatedata->corporate_id)->first()
    //             : null;
            
    //         // Step 2: Get the coupon code safely
    //         $couponCode = optional($coupon)->code;
            
    //         // Step 3: Check if the logged-in customer has already used this coupon
    //         $hasUsedCoupon = false;
            
    //         if ($couponCode) {
    //             $hasUsedCoupon = Order::where('customer_id', $request->user()->id)
    //                 ->where('coupon_code', $couponCode)
    //                 ->groupBy('order_group_id')
    //                 ->exists(); // more efficient than count()
    //         }
            
    //         if($request->has('coupon_discount') && (empty($request->coupon_code)) && isset($corporatedata) && !empty($corporatedata) && $hasUsedCoupon ){
    //             if($corporatedata->discount_type == 'percentage'){
    //                 $discount = (($sub_total / 100) * $corporatedata->discount_amount);
    //             }else{
    //                 if ($sub_total > $corporatedata->discount_amount){
    //                     $discount = $corporatedata->discount_amount;
    //                 }
    //             }
                

    //             try{
    //                 session()->put('coupon_discount', $discount);
    //                 session()->put('coupon_corporate_id', $corporatedata->corporate_id);
    //                 session()->put('coupon_corporate_name', $corporatedata->corporate_name);
    //                 session()->put('coupon_corporate_type', 'corporate_coupon');
    //             }catch(\Exception $exception){
    //                 return response()->json($exception->getMessage());
    //             }
                
    //         }
            
    //     }
    
    //     if ($request->filled('corporate_user_id') && $request->filled('corporate_user_name')) {
    //         $corporate_user_id = $request->input('corporate_user_id');
    //         $corporate_user_name = $request->input('corporate_user_name');
        
    //         session()->put('coupon_corporate_id', $corporate_user_id);
    //         session()->put('coupon_corporate_name', $corporate_user_name);
    //     }
        
        
    //     session()->put('self_shipping_type',$self_shipping_type); 
    //     session()->forget('radius_based_delivery_charge');
    //     session()->put('radius_based_delivery_charge',$radius_based_delivery_charge);
        
    //     $time_slot_enable = BusinessSetting::where('type', 'delivery_time_slot_restriction')->first('value')->value;
    //     $area_wise_time_slots = BusinessSetting::where('type', 'area_wise_time_slots')->first('value')->value;
        
    //   if ($time_slot_enable == 1) {
        
    //         if (empty($selected_date)&& ($express_order == 0 || $express_order == null)) {
    //             return response()->json(['message' => translate('Select Delivery Date')], 403);
    //         }
        
    //         if ($prompt_membership_flag == 0 && empty($timeslot) && ($express_order == 0 || $express_order == null)) {
    //             return response()->json(['message' => translate('Select Delivery Time Slot')], 403);
    //         }
        
    //         // Format dates
    //         $selected_date = Carbon::parse($selected_date)->format('Y-m-d');
    //         $current_date  = Carbon::now()->format('Y-m-d');
    //         $current_time  = Carbon::now();
        
    //         // Past date check
    //         if ($selected_date < $current_date) {
    //             return response()->json([
    //                 'message' => translate('Selected delivery date is in the past. Please choose a valid date.')
    //             ], 403);
    //         }
        
    //         // If today, validate cutoff time
    //         // if ($selected_date === $current_date && $timeslot != null) {
    //         if ($selected_date === $current_date && $timeslot != null && ($express_order == 0 || $express_order == null)) {
    //             $time_slot = TimeSlot::find($timeslot);
        
    //             if ($time_slot && $time_slot->start_time) {
    //                 $slot_start_time = Carbon::createFromFormat('H:i:s', $time_slot->start_time);
        
    //                 // If cut_off_time is null, use default "00:00:00"
    //                 $cutoff_string = trim($time_slot->cut_off_time ?? '00:00:00');
    //                 [$cutoffHours, $cutoffMinutes, $cutoffSeconds] = explode(':', $cutoff_string);
        
    //                 $cutoff_time = $slot_start_time->copy()
    //                     ->subHours((int) $cutoffHours)
    //                     ->subMinutes((int) $cutoffMinutes)
    //                     ->subSeconds((int) $cutoffSeconds);
        
    //                 if ($current_time->gt($cutoff_time)) {
    //                     return response()->json(['message' => translate('Selected time slot is no longer available. Please choose another.')], 403);
    //                 }
    //             }
    //         }
    //     }


    //     $physical_product = false;
    //     foreach($carts as $cart){
    //         if($cart->product_type == 'physical'){
    //             $physical_product = true;
    //         }
    //     }

    //     if($physical_product) {
    //         $zip_restrict_status = Helpers::get_business_settings('delivery_zip_code_area_restriction');
    //         $country_restrict_status = Helpers::get_business_settings('delivery_country_restriction');

    //         if ($request->has('billing_address_id')) {
    //             $shipping_address = ShippingAddress::where(['customer_id' => $request->user()->id, 'id' => $request->input('billing_address_id')])->first();

    //             if (!$shipping_address) {
    //                 return response()->json(['message' => translate('address_not_found')], 200);
    //             }
    //             elseif ($country_restrict_status && !self::delivery_country_exist_check($shipping_address->country)) {
    //                 return response()->json(['message' => translate('Delivery_unavailable_for_this_country')], 403);

    //             } elseif ($zip_restrict_status && !self::delivery_zipcode_exist_check($shipping_address->zip)) {
    //                 return response()->json(['message' => translate('Delivery_unavailable_for_this_zip_code_area')], 403);
    //             }
                
    //             if (
    //                 empty($shipping_address->latitude) || 
    //                 empty($shipping_address->longitude) || 
    //                 $shipping_address->latitude == 0.0 || 
    //                 $shipping_address->longitude == 0.0
    //             ) {
    //                 return response()->json(['message' => translate('invalid_address_coordinates')], 403);
    //             }
    //         }
    //     }
        
    //     $express_order = $request['express_order'] ?? $request['radius_based_delivery_charge'] ?? 0;



    //     $unique_id = $request->user()->id . '-' . rand(000001, 999999) . '-' . time();
    //     $order_ids = [];
    //     foreach ($cart_group_ids as $group_id) {
    //         $data = [
    //           'payment_method'  => ($payment_by == 'razorpay' || $payment_by == 'razor_pay') ? 'razor_pay' : 'cash_on_delivery',
    //             'order_status'    => ($payment_by == 'razorpay' || $payment_by == 'razor_pay') ? 'confirmed' : 'pending',
    //             'payment_status'  => ($payment_by == 'razorpay' || $payment_by == 'razor_pay') ? 'paid' : 'unpaid',
    //             'transaction_ref' => ($payment_by == 'razorpay' || $payment_by == 'razor_pay') ? $transaction_ref : '',
    //             // 'payment_method' => 'cash_on_delivery',
    //             // 'order_status' => 'pending',
    //             // 'payment_status' => 'unpaid',
    //             // 'transaction_ref' => '',
    //             'order_group_id' => $unique_id,
    //             'cart_group_id' => $group_id,
    //             'request' => $request,
    //             'time_slot_id'=>$timeslot,
    //             'delivery_date'=>$selected_date,
    //             'express_order' => $express_order,
    //             'order_from' => 'APP',
    //             'order_platform' => $order_platform,
    //             'coupon_corporate_id' => $corporate_user_id,
    //             'coupon_corporate_name' => $corporate_user_name
              
    //         ];
    //         $order_id = OrderManager::generate_order($data);
            
           
    //         $order = Order::find($order_id);
    //         $order->billing_address = ($request['billing_address_id'] != null) ? $request['billing_address_id'] : $order['billing_address'];
    //         $order->billing_address_data = ($request['billing_address_id'] != null) ?  ShippingAddress::find($request['billing_address_id']) : $order['billing_address_data'];
    //         $order->order_note = ($request['order_note'] != null) ? $request['order_note'] : $order['order_note'];
    //         $order->save();

    //         array_push($order_ids, $order_id);
    //     }

    //     CartManager::cart_clean($request);

    //     return response()->json(translate('order_placed_successfully'), 200);
    // }
    
    function corporateCouponLog($title, $data = [])
    {
        error_log(
            "[" . date('Y-m-d H:i:s') . "] CORPORATE_COUPON :: {$title} :: " .
            json_encode($data, JSON_PRETTY_PRINT) .
            PHP_EOL,
            3,
            storage_path('logs/corporate-coupon.log')
        );
    }
    
    public function place_order(Request $request)
    {
        $now = Carbon::now();
        
        $user = Helpers::get_customer($request);
        session()->put('customer_id',$user->id); 
        $cart_group_ids = CartManager::get_cart_group_ids($request);
        $carts = Cart::whereIn('cart_group_id', $cart_group_ids)->get();
    
        $timeslot = ($request['time_slot_id'] != null) ? $request['time_slot_id'] : null;
        $express_order = ($request['express_order'] != null) ? $request['express_order'] : 0;
        $selected_date = ($request['delivery_date'] != null) ? $request['delivery_date'] : null;
        $self_shipping_type = ($request['order_delivery_type'] != null) ? $request['order_delivery_type'] : null; 
        $radius_based_delivery_charge = ($request['radius_based_delivery_charge'] != null) ? $request['radius_based_delivery_charge'] : 0; 
        $order_platform = $request['order_platform'] ?? 'Android';
        $corporate_user_id = $request['corporate_user_id'] ?? null;
        $corporate_user_name = $request['corporate_user_name'] ?? null;
        $payment_by = ($request['payment_by'] != null) ? $request['payment_by'] : "";
        $transaction_ref = ($request['transaction_ref'] != null) ? $request['transaction_ref'] : "";
        $order_platform = ($request['order_platform'] != null) ? $request['order_platform'] : "";
        $prompt_membership_flag = Helpers::get_business_settings('prompt_membership_flag') ?? 0;
    
        
        if ($prompt_membership_flag == 1) {
    
            // Force 24 hrs slot
            $timeslot = 0;
    
            // Get active full-day slot configuration
            //$slotConfig = TimeSlot::where('status', 1)->first();
    		$slotConfig = TimeSlot::where('status', 1)->orderBy('id', 'asc')->first();
    
    
            if ($slotConfig && $slotConfig->cut_off_time) {
    
                $cutOffTime = Carbon::createFromFormat(
                    'H:i:s',
                    $slotConfig->cut_off_time
                );
    
                // If order placed after cut-off → delivery tomorrow
                if (Carbon::now()->gte($cutOffTime)) {
                    $selected_date = Carbon::tomorrow()->format('Y-m-d');
                } else {
                    $selected_date = Carbon::today()->format('Y-m-d');
                }
            } else {
                // Safety fallback
                $selected_date = Carbon::today()->format('Y-m-d');
            }
    
            // Membership does not allow express delivery
            $express_order = 0;
        }
        
    
    //     $sub_total = 0;
    //     $total_tax = 0;
    //     $discount  = 0;
    //     $total_discount_on_product = 0;
    //     $cart = CartManager::get_cart();
    
    //     if($cart->count() > 0){
    // 		foreach($cart as $key => $cartItem){
    // 			$sub_total+=$cartItem['price']*$cartItem['quantity'];
    // 			$total_tax+=$cartItem['tax_model']=='exclude' ? ($cartItem['tax']*$cartItem['quantity']):0;
    // 			$total_discount_on_product+=$cartItem['discount']*$cartItem['quantity'];
    // 		}
    // 		$type_of_d = 'anniversary_discounts';
    // 		$amount = $sub_total-$total_discount_on_product;
    // 		$amount = BackEndHelper::usd_to_currency($amount);
    		
    		
    		  
    // 		$customerId = $user->id ?? 0;
    // 				$corporatedata = CorporateUser::join(
    // 				'anniversary_discounts',
    // 				'corporate_users.corporate_id',
    // 				'=',
    // 				'anniversary_discounts.customer_type'
    // 			)
    // 			->where('corporate_users.customer_id', $customerId)
    // 			->where('anniversary_discounts.status', 1)
    // 			->where('anniversary_discounts.start_time', '<=', $now)
    // 			->where('anniversary_discounts.end_time', '>=', $now)
    // 			->first();
    		
    	  
    		
    // 		if(!isset($corporatedata)){
    // 			 $type_of_d = 'standard_discount';
    // 			$corporatedata = CorporateUser::join('corporate_coupons', 'corporate_users.corporate_id', '=', 'corporate_coupons.id')
    // 			->where('corporate_users.customer_id', $customerId)
    // 			->where('corporate_coupons.status', 1)
    // 			->first();
    // 		}
    		 
    			
    // 		$coupon = optional($corporatedata)->corporate_id
    // 			? Coupon::where('corporate_id', $corporatedata->corporate_id)->first()
    // 			: null;
    		
    // 		// Step 2: Get the coupon code safely
    // 		$couponCode = optional($coupon)->code;
    		
    // 		// Step 3: Check if the logged-in customer has already used this coupon
    // 		$hasUsedCoupon = false;
    		
    // 		if ($couponCode) {
    // 			$hasUsedCoupon = Order::where('customer_id', $request->user()->id)
    // 				->where('coupon_code', $couponCode)
    // 				->groupBy('order_group_id')
    // 				->exists(); // more efficient than count()
    // 		}
    		
    // 		if($request->has('coupon_discount') && (empty($request->coupon_code)) && isset($corporatedata) && !empty($corporatedata) && $hasUsedCoupon ){
    // 			if($corporatedata->discount_type == 'percentage'){
    // 				$discount = (($sub_total / 100) * $corporatedata->discount_amount);
    // 			}else{
    // 				if ($sub_total > $corporatedata->discount_amount){
    // 					$discount = $corporatedata->discount_amount;
    // 				}
    // 			}
    			
    
    // 			try{
    // 				session()->put('coupon_discount', $discount);
    // 				session()->put('coupon_corporate_id', $corporatedata->corporate_id);
    // 				session()->put('coupon_corporate_name', $corporatedata->corporate_name);
    // 				session()->put('coupon_corporate_type', 'corporate_coupon');
    // 			}catch(\Exception $exception){
    // 				return response()->json($exception->getMessage());
    // 			}
    			
    // 		}
    		
    // 	}
    // 	if ($request->filled('corporate_user_id') && $request->filled('corporate_user_name')) {
    // 		$corporate_user_id = $request->input('corporate_user_id');
    // 		$corporate_user_name = $request->input('corporate_user_name');
    	
    // 		session()->put('coupon_corporate_id', $corporate_user_id);
    // 		session()->put('coupon_corporate_name', $corporate_user_name);
    // 	}
   
        $sub_total = 0;
        $total_tax = 0;
        $discount = 0;
        $total_discount_on_product = 0;
        
        /*
        |--------------------------------------------------------------------------
        | STEP 1: Get Cart
        |--------------------------------------------------------------------------
        */
        $cart = CartManager::get_cart();
        
        self::corporateCouponLog('Cart Retrieved', $cart);
        
        if (empty($cart) || !$cart->count()) {
            self::corporateCouponLog('Cart Empty - Exit', []);
            return;
        }
        
        /*
        |--------------------------------------------------------------------------
        | STEP 2: Calculate Cart Totals
        |--------------------------------------------------------------------------
        */
       
        foreach ($cart as $cartItem) {
            $price = $cartItem['price'] ?? 0;
            $qty = $cartItem['quantity'] ?? 0;
            $tax = $cartItem['tax'] ?? 0;
            $taxModel = $cartItem['tax_model'] ?? 'include';
            $itemDiscount = $cartItem['discount'] ?? 0;
        
            $sub_total += $price * $qty;
            $total_discount_on_product += $itemDiscount * $qty;
        
            if ($taxModel === 'exclude') {
                $total_tax += $tax * $qty;
            }
        }
        
        self::corporateCouponLog('Cart Totals Calculated', [
            'sub_total' => $sub_total,
            'total_tax' => $total_tax,
            'product_discount' => $total_discount_on_product
        ]);
        
        /*
        |--------------------------------------------------------------------------
        | STEP 3: Net Amount
        |--------------------------------------------------------------------------
        */
        $amount = max(0, $sub_total - $total_discount_on_product);
        $amount = BackEndHelper::usd_to_currency($amount);
        
        self::corporateCouponLog('Net Amount', [
            'amount' => $amount
        ]);
         
        /*
        |--------------------------------------------------------------------------
        | STEP 4: Customer Identification
        |--------------------------------------------------------------------------
        */
        $customerId = optional($user)->id ?? 0;
        $now = now();
        
        self::corporateCouponLog('Customer Identified', [
            'customer_id' => $customerId
        ]);
        
        /*
        |--------------------------------------------------------------------------
        | STEP 5: Anniversary Discount (Priority)
        |--------------------------------------------------------------------------
        */
        $type_of_d = 'anniversary_discounts';
        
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
        
        self::corporateCouponLog('Anniversary Discount Result', [
            'found' => !empty($corporatedata),
            'data' => $corporatedata
        ]);
        
        /*
        |--------------------------------------------------------------------------
        | STEP 6: Fallback Corporate Coupon
        |--------------------------------------------------------------------------
        */
        if (empty($corporatedata)) {
            $type_of_d = 'standard_discount';
        
            $corporatedata = CorporateUser::join(
                    'corporate_coupons',
                    'corporate_users.corporate_id',
                    '=',
                    'corporate_coupons.id'
                )
                ->where('corporate_users.customer_id', $customerId)
                ->where('corporate_coupons.status', 1)
                ->first();
        
            self::corporateCouponLog('Fallback Corporate Coupon', [
                'found' => !empty($corporatedata),
                'data' => $corporatedata
            ]);
        }
        
        /*
        |--------------------------------------------------------------------------
        | STEP 7: Resolve Coupon Code
        |--------------------------------------------------------------------------
        */
        // $couponCode = null;
        
        // if (!empty($corporatedata?->corporate_id)) {
        //     $couponCode = Coupon::where('corporate_id', $corporatedata->corporate_id)
        //         ->value('code');
        // }
        
        // self::corporateCouponLog('Coupon Code Resolved', [
        //     'coupon_code' => $couponCode
        // ]);
        
        // /*
        // |--------------------------------------------------------------------------
        // | STEP 8: Check Coupon Usage
        // |--------------------------------------------------------------------------
        // */
        // $hasUsedCoupon = false;
        
        // if ($couponCode && $customerId) {
        //     $hasUsedCoupon = Order::where('customer_id', $customerId)
        //         ->where('coupon_code', $couponCode)
        //         ->groupBy('order_group_id')
        //         ->exists();
        // }
        
        // self::corporateCouponLog('Coupon Usage Check', [
        //     'has_used' => $hasUsedCoupon
        // ]);
        
        // /*
        // |--------------------------------------------------------------------------
        // | STEP 9: Apply Discount
        // |--------------------------------------------------------------------------
        // */
        // if (
        //     !session()->has('coupon_discount') &&
        //     empty($request->coupon_code) &&
        //     !empty($corporatedata) &&
        //     !$hasUsedCoupon
        // ) {
        //     if ($corporatedata->discount_type === 'percentage') {
        //         $discount = ($sub_total * $corporatedata->discount_amount) / 100;
        //     } else {
        //         $discount = min($sub_total, $corporatedata->discount_amount);
        //     }
        
        //     session()->put('coupon_discount', $discount);
        //     session()->put('coupon_corporate_id', $corporatedata->corporate_id);
        //     session()->put('coupon_corporate_name', $corporatedata->corporate_name ?? '');
        //     session()->put('coupon_corporate_type', 'corporate_coupon');
        
        //     self::corporateCouponLog('Discount Applied', [
        //         'discount' => $discount,
        //         'type' => $type_of_d
        //     ]);
        // } else {
        //     self::corporateCouponLog('Discount Not Applied', [
        //         'session_exists' => session()->has('coupon_discount'),
        //         'manual_coupon' => $request->coupon_code ?? null,
        //         'has_used' => $hasUsedCoupon
        //     ]);
        // }
        
        
        /*
        |--------------------------------------------------------------------------
        | STEP 7: Resolve ALL Corporate Coupon Codes
        |--------------------------------------------------------------------------
        */
        $corporateCouponCodes = [];
        
        if (!empty($corporatedata?->corporate_id)) {
            $corporateCouponCodes = Coupon::where('corporate_id', $corporatedata->corporate_id)
                ->where('status', 1)
                ->pluck('code')
                ->toArray();
        }
        
        self::corporateCouponLog('Corporate Coupon Codes Resolved', [
            'coupon_codes' => $corporateCouponCodes
        ]);
        
        /*
        |--------------------------------------------------------------------------
        | STEP 8: Check If Customer Used ANY Corporate Coupon
        |--------------------------------------------------------------------------
        */
        $hasUsedAnyCorporateCoupon = false;
        
        if ($customerId && !empty($corporateCouponCodes)) {
            $hasUsedAnyCorporateCoupon = Order::where('customer_id', $customerId)
                ->whereIn('coupon_code', $corporateCouponCodes)
                ->exists();
        }
        
        self::corporateCouponLog('Corporate Coupon Usage Check', [
            'has_used_any' => $hasUsedAnyCorporateCoupon
        ]);
        
        /*
        |--------------------------------------------------------------------------
        | STEP 9: Apply Discount (CORRECTED LOGIC)
        |--------------------------------------------------------------------------
        */
        $canApplyDiscount =
            ($type_of_d === 'anniversary_discounts') ||
            $hasUsedAnyCorporateCoupon;
        
        if (
            $canApplyDiscount &&
            !session()->has('coupon_discount') &&
            empty($request->coupon_code) &&
            !empty($corporatedata)
        ) {
            $discount = ($corporatedata->discount_type === 'percentage')
                ? ($amount * $corporatedata->discount_amount / 100)
                : min($amount, $corporatedata->discount_amount);
        
            session()->put('coupon_discount', $discount);
            session()->put('coupon_corporate_id', $corporatedata->corporate_id);
            session()->put('coupon_corporate_name', $corporatedata->corporate_name ?? '');
            session()->put('coupon_corporate_type', 'corporate_coupon');
            session()->put('coupon_corporate_type_of_d', $type_of_d);
        
            self::corporateCouponLog('Discount Applied', [
                'discount' => $discount,
                'type_of_d' => $type_of_d,
                'used_any_coupon' => $hasUsedAnyCorporateCoupon
            ]);
        } else {
            self::corporateCouponLog('Discount Not Applied', [
                'can_apply' => $canApplyDiscount,
                'session_exists' => session()->has('coupon_discount'),
                'manual_coupon' => $request->coupon_code ?? null,
                'used_any_coupon' => $hasUsedAnyCorporateCoupon
            ]);
        }

        
        /*
        |--------------------------------------------------------------------------
        | STEP 10: Manual Corporate Override
        |--------------------------------------------------------------------------
        */
        if ($request->filled('corporate_user_id') && $request->filled('corporate_user_name')) {
            session()->put('coupon_corporate_id', $request->corporate_user_id);
            session()->put('coupon_corporate_name', $request->corporate_user_name);
        
            self::corporateCouponLog('Manual Corporate Override', [
                'corporate_user_id' => $request->corporate_user_id,
                'corporate_user_name' => $request->corporate_user_name
            ]);
        }

    
        session()->put('self_shipping_type', $self_shipping_type); 
        session()->forget('radius_based_delivery_charge');
        session()->put('radius_based_delivery_charge', $radius_based_delivery_charge);
    
        $time_slot_enable = BusinessSetting::where('type', 'delivery_time_slot_restriction')->first('value')->value;
        $area_wise_time_slots = BusinessSetting::where('type', 'area_wise_time_slots')->first('value')->value;
    
        if ($time_slot_enable == 1) {
    
            if (empty($selected_date) && ($express_order == 0 || $express_order == null)) {
                return response()->json(['message' => translate('Select Delivery Date')], 403);
            }
    
            if ($prompt_membership_flag == 0 && empty($timeslot) && ($express_order == 0 || $express_order == null)) {
                return response()->json(['message' => translate('Select Delivery Time Slot')], 403);
            }
    
            $selected_date = Carbon::parse($selected_date)->format('Y-m-d');
            $current_date  = Carbon::now()->format('Y-m-d');
            $current_time  = Carbon::now();
    
            if ($selected_date < $current_date) {
                return response()->json([
                    'message' => translate('Selected delivery date is in the past. Please choose a valid date.')
                ], 403);
            }
    
            if ($selected_date === $current_date && $timeslot != null && ($express_order == 0 || $express_order == null)) {
                $time_slot = TimeSlot::find($timeslot);
    
                if ($time_slot && $time_slot->start_time) {
    
                    $slot_start_time = Carbon::createFromFormat('H:i:s', $time_slot->start_time);
                    $cutoff_string = trim($time_slot->cut_off_time ?? '00:00:00');
                    [$h, $m, $s] = explode(':', $cutoff_string);
    
                    $cutoff_time = $slot_start_time->copy()
                        ->subHours((int)$h)
                        ->subMinutes((int)$m)
                        ->subSeconds((int)$s);
    
                    if ($current_time->gt($cutoff_time)) {
                        return response()->json([
                            'message' => translate('Selected time slot is no longer available. Please choose another.')
                        ], 403);
                    }
                }
            }
        }
    
        $physical_product = false;
    	foreach($carts as $cart){
    		if($cart->product_type == 'physical'){
    			$physical_product = true;
    		}
    	}
    
    	if($physical_product) {
    		$zip_restrict_status = Helpers::get_business_settings('delivery_zip_code_area_restriction');
    		$country_restrict_status = Helpers::get_business_settings('delivery_country_restriction');
    
    		if ($request->has('billing_address_id')) {
    			$shipping_address = ShippingAddress::where(['customer_id' => $request->user()->id, 'id' => $request->input('billing_address_id')])->first();
    
    			if (!$shipping_address) {
    				return response()->json(['message' => translate('address_not_found')], 200);
    			}
    			elseif ($country_restrict_status && !self::delivery_country_exist_check($shipping_address->country)) {
    				return response()->json(['message' => translate('Delivery_unavailable_for_this_country')], 403);
    
    			} elseif ($zip_restrict_status && !self::delivery_zipcode_exist_check($shipping_address->zip)) {
    				return response()->json(['message' => translate('Delivery_unavailable_for_this_zip_code_area')], 403);
    			}
    			
    			if (
    				empty($shipping_address->latitude) || 
    				empty($shipping_address->longitude) || 
    				$shipping_address->latitude == 0.0 || 
    				$shipping_address->longitude == 0.0
    			) {
    				return response()->json(['message' => translate('invalid_address_coordinates')], 403);
    			}
    		}
    	}
    	
    	//$express_order = $request['express_order'] ?? $request['radius_based_delivery_charge'] ?? 0;
    	$express_order = ($prompt_membership_flag == 1)
        ? 0
        : ($request['express_order'] ?? $request['radius_based_delivery_charge'] ?? 0);
    
    
    
    
    	$unique_id = $request->user()->id . '-' . rand(000001, 999999) . '-' . time();
    	$order_ids = [];
    	foreach ($cart_group_ids as $group_id) {
    		$data = [
    		   'payment_method'  => ($payment_by == 'razorpay' || $payment_by == 'razor_pay') ? 'razor_pay' : 'cash_on_delivery',
    			'order_status'    => ($payment_by == 'razorpay' || $payment_by == 'razor_pay') ? 'confirmed' : 'pending',
    			'payment_status'  => ($payment_by == 'razorpay' || $payment_by == 'razor_pay') ? 'paid' : 'unpaid',
    			'transaction_ref' => ($payment_by == 'razorpay' || $payment_by == 'razor_pay') ? $transaction_ref : '',
    			// 'payment_method' => 'cash_on_delivery',
    			// 'order_status' => 'pending',
    			// 'payment_status' => 'unpaid',
    			// 'transaction_ref' => '',
    			'order_group_id' => $unique_id,
    			'cart_group_id' => $group_id,
    			'request' => $request,
    			'time_slot_id'=>$timeslot,
    			'delivery_date'=>$selected_date,
    			'express_order' => $express_order,
    			'order_from' => 'APP',
    			'order_platform' => $order_platform,
    			'coupon_corporate_id' => $corporate_user_id,
    			'coupon_corporate_name' => $corporate_user_name
    		  
    		];
    		$order_id = OrderManager::generate_order($data);
    		
    	   
    		$order = Order::find($order_id);
    		$order->billing_address = ($request['billing_address_id'] != null) ? $request['billing_address_id'] : $order['billing_address'];
    		$order->billing_address_data = ($request['billing_address_id'] != null) ?  ShippingAddress::find($request['billing_address_id']) : $order['billing_address_data'];
    		$order->order_note = ($request['order_note'] != null) ? $request['order_note'] : $order['order_note'];
    		$order->save();
    
    		array_push($order_ids, $order_id);
    	}
    
        CartManager::cart_clean($request);
    
        return response()->json(translate('order_placed_successfully'), 200);
    }
    
    
    



    public function place_order_by_offline_payment(Request $request)
    {
         $user = Helpers::get_customer($request);
        session()->put('customer_id',$user->id); 
        $cart_group_ids = CartManager::get_cart_group_ids($request);
        $carts = Cart::whereIn('cart_group_id', $cart_group_ids)->get();
        $timeslot=($request['time_slot_id'] != null) ? $request['time_slot_id']:"";
        $selected_date=($request['delivery_date'] != null) ? $request['delivery_date']:"";
        $self_shipping_type=($request['order_delivery_type'] != null) ? $request['order_delivery_type']:null; 
        $radius_based_delivery_charge=($request['radius_based_delivery_charge'] != null) ? $request['radius_based_delivery_charge']:0; 
        $order_platform = $request['order_platform'] ?? 'Android';
        
        $sub_total = 0;
        $total_tax = 0;
        $discount = 0;
        $total_discount_on_product = 0;
        
        /*
        |--------------------------------------------------------------------------
        | STEP 1: Get Cart
        |--------------------------------------------------------------------------
        */
        $cart = CartManager::get_cart();
        
        self::corporateCouponLog('Cart Retrieved', $cart);
        
        if (empty($cart) || !$cart->count()) {
            self::corporateCouponLog('Cart Empty - Exit', []);
            return;
        }
        
        /*
        |--------------------------------------------------------------------------
        | STEP 2: Calculate Cart Totals
        |--------------------------------------------------------------------------
        */
       
        foreach ($cart as $cartItem) {
            $price = $cartItem['price'] ?? 0;
            $qty = $cartItem['quantity'] ?? 0;
            $tax = $cartItem['tax'] ?? 0;
            $taxModel = $cartItem['tax_model'] ?? 'include';
            $itemDiscount = $cartItem['discount'] ?? 0;
        
            $sub_total += $price * $qty;
            $total_discount_on_product += $itemDiscount * $qty;
        
            if ($taxModel === 'exclude') {
                $total_tax += $tax * $qty;
            }
        }
        
        self::corporateCouponLog('Cart Totals Calculated', [
            'sub_total' => $sub_total,
            'total_tax' => $total_tax,
            'product_discount' => $total_discount_on_product
        ]);
        
        /*
        |--------------------------------------------------------------------------
        | STEP 3: Net Amount
        |--------------------------------------------------------------------------
        */
        $amount = max(0, $sub_total - $total_discount_on_product);
        $amount = BackEndHelper::usd_to_currency($amount);
        
        self::corporateCouponLog('Net Amount', [
            'amount' => $amount
        ]);
         
        /*
        |--------------------------------------------------------------------------
        | STEP 4: Customer Identification
        |--------------------------------------------------------------------------
        */
        $customerId = optional($user)->id ?? 0;
        $now = now();
        
        self::corporateCouponLog('Customer Identified', [
            'customer_id' => $customerId
        ]);
        
        /*
        |--------------------------------------------------------------------------
        | STEP 5: Anniversary Discount (Priority)
        |--------------------------------------------------------------------------
        */
        $type_of_d = 'anniversary_discounts';
        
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
        
        self::corporateCouponLog('Anniversary Discount Result', [
            'found' => !empty($corporatedata),
            'data' => $corporatedata
        ]);
        
        /*
        |--------------------------------------------------------------------------
        | STEP 6: Fallback Corporate Coupon
        |--------------------------------------------------------------------------
        */
        if (empty($corporatedata)) {
            $type_of_d = 'standard_discount';
        
            $corporatedata = CorporateUser::join(
                    'corporate_coupons',
                    'corporate_users.corporate_id',
                    '=',
                    'corporate_coupons.id'
                )
                ->where('corporate_users.customer_id', $customerId)
                ->where('corporate_coupons.status', 1)
                ->first();
        
            self::corporateCouponLog('Fallback Corporate Coupon', [
                'found' => !empty($corporatedata),
                'data' => $corporatedata
            ]);
        }
        
        /*
        |--------------------------------------------------------------------------
        | STEP 7: Resolve Coupon Code
        |--------------------------------------------------------------------------
        */
        $couponCode = null;
        
        if (!empty($corporatedata?->corporate_id)) {
            $couponCode = Coupon::where('corporate_id', $corporatedata->corporate_id)
                ->value('code');
        }
        
        self::corporateCouponLog('Coupon Code Resolved', [
            'coupon_code' => $couponCode
        ]);
        
        /*
        |--------------------------------------------------------------------------
        | STEP 8: Check Coupon Usage
        |--------------------------------------------------------------------------
        */
        $hasUsedCoupon = false;
        
        if ($couponCode && $customerId) {
            $hasUsedCoupon = Order::where('customer_id', $customerId)
                ->where('coupon_code', $couponCode)
                ->groupBy('order_group_id')
                ->exists();
        }
        
        self::corporateCouponLog('Coupon Usage Check', [
            'has_used' => $hasUsedCoupon
        ]);
        
        /*
        |--------------------------------------------------------------------------
        | STEP 9: Apply Discount
        |--------------------------------------------------------------------------
        */
        if (
            !session()->has('coupon_discount') &&
            empty($request->coupon_code) &&
            !empty($corporatedata) &&
            !$hasUsedCoupon
        ) {
            if ($corporatedata->discount_type === 'percentage') {
                $discount = ($sub_total * $corporatedata->discount_amount) / 100;
            } else {
                $discount = min($sub_total, $corporatedata->discount_amount);
            }
        
            session()->put('coupon_discount', $discount);
            session()->put('coupon_corporate_id', $corporatedata->corporate_id);
            session()->put('coupon_corporate_name', $corporatedata->corporate_name ?? '');
            session()->put('coupon_corporate_type', 'corporate_coupon');
        
            self::corporateCouponLog('Discount Applied', [
                'discount' => $discount,
                'type' => $type_of_d
            ]);
        } else {
            self::corporateCouponLog('Discount Not Applied', [
                'session_exists' => session()->has('coupon_discount'),
                'manual_coupon' => $request->coupon_code ?? null,
                'has_used' => $hasUsedCoupon
            ]);
        }
        
        /*
        |--------------------------------------------------------------------------
        | STEP 10: Manual Corporate Override
        |--------------------------------------------------------------------------
        */
        if ($request->filled('corporate_user_id') && $request->filled('corporate_user_name')) {
            session()->put('coupon_corporate_id', $request->corporate_user_id);
            session()->put('coupon_corporate_name', $request->corporate_user_name);
        
            self::corporateCouponLog('Manual Corporate Override', [
                'corporate_user_id' => $request->corporate_user_id,
                'corporate_user_name' => $request->corporate_user_name
            ]);
        } 
        session()->put('self_shipping_type',$self_shipping_type); 
        session()->forget('radius_based_delivery_charge');
        session()->put('radius_based_delivery_charge',$radius_based_delivery_charge);

        $physical_product = false;
        foreach($carts as $cart){
            if($cart->product_type == 'physical'){
                $physical_product = true;
            }
        }

        if($physical_product) {
            $zip_restrict_status = Helpers::get_business_settings('delivery_zip_code_area_restriction');
            $country_restrict_status = Helpers::get_business_settings('delivery_country_restriction');

            if ($request->has('billing_address_id')) {
                $shipping_address = ShippingAddress::where(['customer_id' => $request->user()->id, 'id' => $request->input('billing_address_id')])->first();

                if (!$shipping_address) {
                    return response()->json(['message' => translate('address_not_found')], 200);
                }
                elseif ($country_restrict_status && !self::delivery_country_exist_check($shipping_address->country)) {
                    return response()->json(['message' => translate('Delivery_unavailable_for_this_country')], 403);

                } elseif ($zip_restrict_status && !self::delivery_zipcode_exist_check($shipping_address->zip)) {
                    return response()->json(['message' => translate('Delivery_unavailable_for_this_zip_code_area')], 403);
                }
                
                
                if (
                    empty($shipping_address->latitude) || 
                    empty($shipping_address->longitude) || 
                    $shipping_address->latitude == 0.0 || 
                    $shipping_address->longitude == 0.0
                ) {
                    return response()->json(['message' => translate('invalid_address_coordinates')], 403);
                }
            }
        }

        $unique_id = $request->user()->id . '-' . rand(000001, 999999) . '-' . time();
        $order_ids = [];
        foreach ($cart_group_ids as $group_id) {
            $data = [
                'payment_method' => 'offline_payment',
                'order_status' => 'pending',
                'payment_status' => 'unpaid',
                'transaction_ref' => $request->transaction_ref,
                'payment_by' => $request->payment_by,
                'payment_note' => $request->payment_note,
                'order_group_id' => $unique_id,
                'cart_group_id' => $group_id,
                'request' => $request,
                'time_slot_id'=>$timeslot,
                'delivery_date'=>$selected_date,
                'order_from' => 'APP',
                 'order_platform' => $order_platform,
                
            ]; 
            $order_id = OrderManager::generate_order($data);
            
            $order = Order::find($order_id);
            $order->billing_address = ($request['billing_address_id'] != null) ? $request['billing_address_id'] : $order['billing_address'];
            $order->billing_address_data = ($request['billing_address_id'] != null) ?  ShippingAddress::find($request['billing_address_id']) : $order['billing_address_data'];
            $order->order_note = ($request['order_note'] != null) ? $request['order_note'] : $order['order_note'];
            $order->save();

            array_push($order_ids, $order_id);
        }

        CartManager::cart_clean($request);

        return response()->json(translate('order_placed_successfully'), 200);
    }

    public function place_order_by_wallet(Request $request)
    {
        
         $now = Carbon::now();
         $user = Helpers::get_customer($request);
        session()->put('customer_id',$user->id); 
        $cart_group_ids = CartManager::get_cart_group_ids($request);
        $carts = Cart::whereIn('cart_group_id', $cart_group_ids)->get();
        $timeslot=($request['time_slot_id'] != null) ? $request['time_slot_id']:"";
        $express_order=($request['express_order'] != null) ? $request['express_order']:0;
        $selected_date=($request['delivery_date'] != null) ? $request['delivery_date']:"";
        $self_shipping_type=($request['order_delivery_type'] != null) ? $request['order_delivery_type']:null; 
        $radius_based_delivery_charge=($request['radius_based_delivery_charge'] != null) ? $request['radius_based_delivery_charge']:0;
        $order_platform = $request['order_platform'] ?? 'Android';
        $corporate_user_id = $request['corporate_user_id'] !=0 ?  ($request['corporate_user_id'] ?? null) : null;
        $corporate_user_name = $request['corporate_user_name'] ?? null;
        
        $sub_total = 0;
        $total_tax = 0;
        $discount = 0;
        $total_discount_on_product = 0;
        
        /*
        |--------------------------------------------------------------------------
        | STEP 1: Get Cart
        |--------------------------------------------------------------------------
        */
        $cart = CartManager::get_cart();
        
        self::corporateCouponLog('Cart Retrieved', $cart);
        
        if (empty($cart) || !$cart->count()) {
            self::corporateCouponLog('Cart Empty - Exit', []);
            return;
        }
        
        /*
        |--------------------------------------------------------------------------
        | STEP 2: Calculate Cart Totals
        |--------------------------------------------------------------------------
        */
       
        foreach ($cart as $cartItem) {
            $price = $cartItem['price'] ?? 0;
            $qty = $cartItem['quantity'] ?? 0;
            $tax = $cartItem['tax'] ?? 0;
            $taxModel = $cartItem['tax_model'] ?? 'include';
            $itemDiscount = $cartItem['discount'] ?? 0;
        
            $sub_total += $price * $qty;
            $total_discount_on_product += $itemDiscount * $qty;
        
            if ($taxModel === 'exclude') {
                $total_tax += $tax * $qty;
            }
        }
        
        self::corporateCouponLog('Cart Totals Calculated', [
            'sub_total' => $sub_total,
            'total_tax' => $total_tax,
            'product_discount' => $total_discount_on_product
        ]);
        
        /*
        |--------------------------------------------------------------------------
        | STEP 3: Net Amount
        |--------------------------------------------------------------------------
        */
        $amount = max(0, $sub_total - $total_discount_on_product);
        $amount = BackEndHelper::usd_to_currency($amount);
        
        self::corporateCouponLog('Net Amount', [
            'amount' => $amount
        ]);
         
        /*
        |--------------------------------------------------------------------------
        | STEP 4: Customer Identification
        |--------------------------------------------------------------------------
        */
        $customerId = optional($user)->id ?? 0;
        $now = now();
        
        self::corporateCouponLog('Customer Identified', [
            'customer_id' => $customerId
        ]);
        
        /*
        |--------------------------------------------------------------------------
        | STEP 5: Anniversary Discount (Priority)
        |--------------------------------------------------------------------------
        */
        $type_of_d = 'anniversary_discounts';
        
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
        
        self::corporateCouponLog('Anniversary Discount Result', [
            'found' => !empty($corporatedata),
            'data' => $corporatedata
        ]);
        
        /*
        |--------------------------------------------------------------------------
        | STEP 6: Fallback Corporate Coupon
        |--------------------------------------------------------------------------
        */
        if (empty($corporatedata)) {
            $type_of_d = 'standard_discount';
        
            $corporatedata = CorporateUser::join(
                    'corporate_coupons',
                    'corporate_users.corporate_id',
                    '=',
                    'corporate_coupons.id'
                )
                ->where('corporate_users.customer_id', $customerId)
                ->where('corporate_coupons.status', 1)
                ->first();
        
            self::corporateCouponLog('Fallback Corporate Coupon', [
                'found' => !empty($corporatedata),
                'data' => $corporatedata
            ]);
        }
        
        /*
        |--------------------------------------------------------------------------
        | STEP 7: Resolve Coupon Code
        |--------------------------------------------------------------------------
        */
        /*
        |--------------------------------------------------------------------------
        | STEP 7: Resolve ALL Corporate Coupon Codes
        |--------------------------------------------------------------------------
        */
        $corporateCouponCodes = [];
        
        if (!empty($corporatedata?->corporate_id)) {
            $corporateCouponCodes = Coupon::where('corporate_id', $corporatedata->corporate_id)
                ->where('status', 1)
                ->pluck('code')
                ->toArray();
        }
        
        self::corporateCouponLog('Corporate Coupon Codes Resolved', [
            'coupon_codes' => $corporateCouponCodes
        ]);
        
        /*
        |--------------------------------------------------------------------------
        | STEP 8: Check If Customer Used ANY Corporate Coupon
        |--------------------------------------------------------------------------
        */
        $hasUsedAnyCorporateCoupon = false;
        
        if ($customerId && !empty($corporateCouponCodes)) {
            $hasUsedAnyCorporateCoupon = Order::where('customer_id', $customerId)
                ->whereIn('coupon_code', $corporateCouponCodes)
                ->exists();
        }
        
        self::corporateCouponLog('Corporate Coupon Usage Check', [
            'has_used_any' => $hasUsedAnyCorporateCoupon
        ]);
        
        /*
        |--------------------------------------------------------------------------
        | STEP 9: Apply Discount (CORRECTED LOGIC)
        |--------------------------------------------------------------------------
        */
        $canApplyDiscount =
            ($type_of_d === 'anniversary_discounts') ||
            $hasUsedAnyCorporateCoupon;
        
        if (
            $canApplyDiscount &&
            !session()->has('coupon_discount') &&
            empty($request->coupon_code) &&
            !empty($corporatedata)
        ) {
            $discount = ($corporatedata->discount_type === 'percentage')
                ? ($amount * $corporatedata->discount_amount / 100)
                : min($amount, $corporatedata->discount_amount);
        
            session()->put('coupon_discount', $discount);
            session()->put('coupon_corporate_id', $corporatedata->corporate_id);
            session()->put('coupon_corporate_name', $corporatedata->corporate_name ?? '');
            session()->put('coupon_corporate_type', 'corporate_coupon');
            session()->put('coupon_corporate_type_of_d', $type_of_d);
        
            self::corporateCouponLog('Discount Applied', [
                'discount' => $discount,
                'type_of_d' => $type_of_d,
                'used_any_coupon' => $hasUsedAnyCorporateCoupon
            ]);
        } else {
            self::corporateCouponLog('Discount Not Applied', [
                'can_apply' => $canApplyDiscount,
                'session_exists' => session()->has('coupon_discount'),
                'manual_coupon' => $request->coupon_code ?? null,
                'used_any_coupon' => $hasUsedAnyCorporateCoupon
            ]);
        }

        
        /*
        |--------------------------------------------------------------------------
        | STEP 10: Manual Corporate Override
        |--------------------------------------------------------------------------
        */
        if ($request->filled('corporate_user_id') && $request->filled('corporate_user_name')) {
            session()->put('coupon_corporate_id', $request->corporate_user_id);
            session()->put('coupon_corporate_name', $request->corporate_user_name);
        
            self::corporateCouponLog('Manual Corporate Override', [
                'corporate_user_id' => $request->corporate_user_id,
                'corporate_user_name' => $request->corporate_user_name
            ]);
        }
        session()->put('self_shipping_type',$self_shipping_type); 
        session()->forget('radius_based_delivery_charge');
        session()->put('radius_based_delivery_charge',$radius_based_delivery_charge);
        
        $time_slot_enable = BusinessSetting::where('type', 'delivery_time_slot_restriction')->first('value')->value;
        $area_wise_time_slots = BusinessSetting::where('type', 'area_wise_time_slots')->first('value')->value;
        
        if ($time_slot_enable == 1) {
        
            if (empty($selected_date) && ($express_order == 0 || $express_order == null)) {
                return response()->json(['message' => translate('Select Delivery Date')], 403);
            }
        
            if (empty($timeslot) && ($express_order == 0 || $express_order == null)) {
                return response()->json(['message' => translate('Select Delivery Time Slot')], 403);
            }
        
            // Format dates
            $selected_date = Carbon::parse($selected_date)->format('Y-m-d');
            $current_date  = Carbon::now()->format('Y-m-d');
            $current_time  = Carbon::now();
        
            // Past date check
            if ($selected_date < $current_date) {
                return response()->json([
                    'message' => translate('Selected delivery date is in the past. Please choose a valid date.')
                ], 403);
            }
        
            // If today, validate cutoff time
            if ($selected_date === $current_date && $timeslot != null) {
                $time_slot = TimeSlot::find($timeslot);
        
                if ($time_slot && $time_slot->start_time) {
                    $slot_start_time = Carbon::createFromFormat('H:i:s', $time_slot->start_time);
        
                    // If cut_off_time is null, use default "00:00:00"
                    $cutoff_string = trim($time_slot->cut_off_time ?? '00:00:00');
                    
                    [$cutoffHours, $cutoffMinutes, $cutoffSeconds] = explode(':', $cutoff_string);
        
                    $cutoff_time = $slot_start_time->copy()
                        ->subHours((int) $cutoffHours)
                        ->subMinutes((int) $cutoffMinutes)
                        ->subSeconds((int) $cutoffSeconds);
        
                    if ($current_time->gt($cutoff_time)) {
                        return response()->json(['message' => translate('Selected time slot is no longer available. Please choose another.')], 403);
                    }
                }
            }
        }

        $cartTotal = 0;
        foreach($cart_group_ids as $cart_group_id){
            $cartTotal += CartManager::cart_grand_total($cart_group_id);
        }
        $user = Helpers::get_customer($request);
        if( $cartTotal > $user->wallet_balance)
        {
            return response()->json('inefficient balance in your wallet to pay for this order', 403);
        }else{
            $physical_product = false;
            foreach($carts as $cart){
                if($cart->product_type == 'physical'){
                    $physical_product = true;
                }
            }

            if($physical_product) {
                $zip_restrict_status = Helpers::get_business_settings('delivery_zip_code_area_restriction');
                $country_restrict_status = Helpers::get_business_settings('delivery_country_restriction');

                if ($request->has('billing_address_id')) {
                    $shipping_address = ShippingAddress::where(['customer_id' => $request->user()->id, 'id' => $request->input('billing_address_id')])->first();

                    if (!$shipping_address) {
                        return response()->json(['message' => translate('address_not_found')], 200);
                    }
                    elseif ($country_restrict_status && !self::delivery_country_exist_check($shipping_address->country)) {
                        return response()->json(['message' => translate('Delivery_unavailable_for_this_country')], 403);

                    } elseif ($zip_restrict_status && !self::delivery_zipcode_exist_check($shipping_address->zip)) {
                        return response()->json(['message' => translate('Delivery_unavailable_for_this_zip_code_area')], 403);
                    }
                    
                    if (
                        empty($shipping_address->latitude) || 
                        empty($shipping_address->longitude) || 
                        $shipping_address->latitude == 0.0 || 
                        $shipping_address->longitude == 0.0
                    ) {
                        return response()->json(['message' => translate('invalid_address_coordinates')], 403);
                    }
                }
            }

        
            $unique_id = $request->user()->id . '-' . rand(000001, 999999) . '-' . time();
            $order_ids = [];
            foreach ($cart_group_ids as $group_id) {
                $data = [
                    'payment_method' => 'pay_by_wallet',
                    'order_status' => 'confirmed',
                    'payment_status' => 'paid',
                    'transaction_ref' => '',
                    'order_group_id' => $unique_id,
                    'cart_group_id' => $group_id,
                    'request' => $request,
                    'time_slot_id'=>$timeslot,
                    'delivery_date'=>$selected_date,
                    'express_order' => $express_order,
                    'order_from' => 'APP',
                    'order_platform' => $order_platform,
                    'coupon_corporate_id' => $corporate_user_id,
                    'coupon_corporate_name' => $corporate_user_name
                  
                ];
                $order_id = OrderManager::generate_order($data);
                $order = Order::find($order_id);
                $order->billing_address = ($request['billing_address_id'] != null) ? $request['billing_address_id'] : $order['billing_address'];
                $order->billing_address_data = ($request['billing_address_id'] != null) ?  ShippingAddress::find($request['billing_address_id']) : $order['billing_address_data'];
                $order->order_note = ($request['order_note'] != null) ? $request['order_note'] : $order['order_note'];
                $order->save();

                array_push($order_ids, $order_id);
            }

            //CustomerManager::create_wallet_transaction($user->id, Convert::default($cartTotal), 'order_place','order payment');

            CartManager::cart_clean($request);

            return response()->json(translate('order_placed_successfully'), 200);
        }
    }

    public function refund_request(Request $request)
    {
        $order_details = OrderDetail::find($request->order_details_id);

        $user = $request->user();


        $loyalty_point_status = Helpers::get_business_settings('loyalty_point_status');
        if($loyalty_point_status == 1)
        {
            $loyalty_point = CustomerManager::count_loyalty_point_for_amount($request->order_details_id);

            if($user->loyalty_point < $loyalty_point)
            {
                return response()->json(['message'=>translate('you have not sufficient loyalty point to refund this order!!')], 202);
            }
        }

        if($order_details->delivery_status == 'delivered')
        {
            $order = Order::find($order_details->order_id);
            $total_product_price = 0;
            $refund_amount = 0;
            $data = [];
            foreach ($order->details as $key => $or_d) {
                $total_product_price += ($or_d->qty*$or_d->price) + $or_d->tax - $or_d->discount;
            }

            $subtotal = ($order_details->price * $order_details->qty) - $order_details->discount + $order_details->tax;

            $coupon_discount = ($order->discount_amount*$subtotal)/$total_product_price;

            $refund_amount = $subtotal - $coupon_discount;

            $data['product_price'] = $order_details->price;
            $data['quntity'] = $order_details->refund_qty;
            $data['product_total_discount'] = $order_details->discount;
            $data['product_total_tax'] = $order_details->tax;
            $data['subtotal'] = $subtotal;
            $data['coupon_discount'] = $coupon_discount;
            $data['refund_amount'] = $refund_amount;

            $refund_day_limit = Helpers::get_business_settings('refund_day_limit');
            $order_details_date = $order_details->created_at;
            $current = \Carbon\Carbon::now();
            $length = $order_details_date->diffInDays($current);
            $expired = false;
            $already_requested = false;
            if($order_details->refund_request != 0)
            {
                $already_requested = true;
            }
            if($length > $refund_day_limit )
            {
                $expired = true;
            }
            return response()->json(['already_requested'=>$already_requested,'expired'=>$expired,'refund'=>$data], 200);
        }else{
            return response()->json(['message'=>translate('You_can_request_for_refund_after_order_delivered')], 200);
        }

    }
     public function store_refund(Request $request)

    {



        $order_details = OrderDetail::find($request->order_details_id);

        $order = Order::find($order_details->order_id);

        

        $user = $request->user();



        $loyalty_point_status = Helpers::get_business_settings('loyalty_point_status');

        if($loyalty_point_status == 1)

        {

            $loyalty_point = CustomerManager::count_loyalty_point_for_amount($request->order_details_id);



            if($user->loyalty_point < $loyalty_point)

            {

                return response()->json(translate('you have not sufficient loyalty point to refund this order!!'), 200);

            }

        }

        

        if($order_details->refund_request == 0){



            $validator = Validator::make($request->all(), [

                'order_details_id' => 'required',

                'amount' => 'required',

                'refund_reason' => 'required'



            ]);

            

            if ($validator->fails()) {

                return response()->json(['errors' => Helpers::error_processor($validator)], 403);

            }

            $refund_request = new RefundRequest;

            $refund_request->order_details_id = $request->order_details_id;

            $refund_request->customer_id = $request->user()->id;

            $refund_request->status = 'pending';

            $refund_request->amount = $request->amount;

            $refund_request->product_id = $order_details->product_id;

            $refund_request->order_id = $order_details->order_id;
            
            $refund_request->branch_id = $order_details->branch_id;

            $refund_request->refund_reason = $request->refund_reason;
            
            



            if ($request->file('images')) {

                foreach ($request->file('images') as $img) {

                    $product_images[] = ImageManager::upload('refund/', 'png', $img);

                }

                $refund_request->images = json_encode($product_images);

            }

            $refund_request->save();

            

            if(!isset($order->refund_inv_no) || empty($order->refund_inv_no)){

                $order->refund_inv_no = 'RT - '.Order::whereNotNull('refund_inv_no')->count() + 1;

                $order->save();

            }

            // return response()->json('123');

            $order_details->refund_request = 1;
            
            $order_details->save();



            return response()->json(translate('refunded_request_updated_successfully!!'), 200);

        }else{

            return response()->json(translate('already_applied_for_refund_request!!'), 302);

        }



    }

    

     public function refund_generate_invoice($id)

    { 

        

        $order = Order::with('seller')->with('shipping')->with('refund_details')->where('id', $id)->first();

        $data["email"] = $order->customer !=null?$order->customer["email"]:\App\CPU\translate('email_not_found');

        $data["client_name"] = $order->customer !=null? $order->customer["f_name"] . ' ' . $order->customer["l_name"]:\App\CPU\translate('customer_not_found');

        $data["order"] = $order;

        $mpdf_view = \View::make('web-views.refund-invoice', compact('order'));

        

        //Helpers::gen_mpdf($mpdf_view, 'refund_invoice_', $order->id);

        $mpdf = new \Mpdf\Mpdf(['default_font' => 'FreeSerif', 'mode' => 'utf-8', 'format' => [190, 250]]);

        $mpdf->autoScriptToLang = true;

        $mpdf->autoLangToFont = true;

        $mpdf_view = $mpdf_view->render();

        $mpdf->WriteHTML($mpdf_view);

        $mpdf->Output();

    }

    

     public function update_refund_qty(Request $request)

    {

        $validator = Validator::make($request->all(), [

          'order_detail_id' => 'required', 

        ]);



        if ($validator->fails()) {

            return response()->json(['errors' => Helpers::error_processor($validator)], 403);

        }

         

            OrderDetail::where(['id' => $request->order_detail_id])->update([ 

                 'refund_qty'=>$request['refund_qty'], 

            ]);

             

            return response()->json(translate('Added Sussecfully'), 200); 

    }
    // public function store_refund(Request $request)
    // {

    //     $order_details = OrderDetail::find($request->order_details_id);

    //     $user = $request->user();


    //     $loyalty_point_status = Helpers::get_business_settings('loyalty_point_status');
    //     if($loyalty_point_status == 1)
    //     {
    //         $loyalty_point = CustomerManager::count_loyalty_point_for_amount($request->order_details_id);

    //         if($user->loyalty_point < $loyalty_point)
    //         {
    //             return response()->json(translate('you have not sufficient loyalty point to refund this order!!'), 200);
    //         }
    //     }

    //     if($order_details->refund_request == 0){

    //         $validator = Validator::make($request->all(), [
    //             'order_details_id' => 'required',
    //             'amount' => 'required',
    //             'refund_reason' => 'required'

    //         ]);
    //         if ($validator->fails()) {
    //             return response()->json(['errors' => Helpers::error_processor($validator)], 403);
    //         }
    //         $refund_request = new RefundRequest;
    //         $refund_request->order_details_id = $request->order_details_id;
    //         $refund_request->customer_id = $request->user()->id;
    //         $refund_request->status = 'pending';
    //         $refund_request->amount = $request->amount;
    //         $refund_request->product_id = $order_details->product_id;
    //         $refund_request->order_id = $order_details->order_id;
    //         $refund_request->refund_reason = $request->refund_reason;
    //         $refund_request->branch_id = $order_details->branch_id;

    //         if ($request->file('images')) {
    //             foreach ($request->file('images') as $img) {
    //                 $product_images[] = ImageManager::upload('refund/', 'png', $img);
    //             }
    //             $refund_request->images = json_encode($product_images);
    //         }
    //         $refund_request->save();

    //         $order_details->refund_request = 1;
    //         $order_details->save();

    //         return response()->json(translate('refunded_request_updated_successfully!!'), 200);
    //     }else{
    //         return response()->json(translate('already_applied_for_refund_request!!'), 302);
    //     }

    // }
    public function refund_details(Request $request)
    {
        $order_details = OrderDetail::find($request->id);
        $refund = RefundRequest::where('customer_id',$request->user()->id)
                                ->where('order_details_id',$order_details->id )->get();
        $refund = $refund->map(function($query){
            $query['images'] = json_decode($query['images']);
            return $query;
        });

        $order = Order::find($order_details->order_id);

            $total_product_price = 0;
            $refund_amount = 0;
            $data = [];
            foreach ($order->details as $key => $or_d) {
                $total_product_price += ($or_d->qty*$or_d->price) + $or_d->tax - $or_d->discount;
            }

            $subtotal = ($order_details->price * $order_details->qty) - $order_details->discount + $order_details->tax;

            $coupon_discount = ($order->discount_amount*$subtotal)/$total_product_price;

            $refund_amount = $subtotal - $coupon_discount;

            $data['product_price'] = $order_details->price;
            $data['quntity'] = $order_details->qty;
            $data['product_total_discount'] = $order_details->discount;
            $data['product_total_tax'] = $order_details->tax;
            $data['subtotal'] = $subtotal;
            $data['coupon_discount'] = $coupon_discount;
            $data['refund_amount'] = $refund_amount;
            $data['refund_request']=$refund;

        return response()->json($data, 200);
    }

    public function digital_product_download(Request $request, $id)
    {
        $order_data = OrderDetail::with('order.customer')->find($id);
        $customer_id = $request->user()->id;
        if($order_data->order->customer->id != $customer_id){
            return response()->json(['message'=>translate('Invalid customer')], 202);
        }

        if( $order_data->product->digital_product_type == 'ready_product' && $order_data->product->digital_file_ready) {
            $file_path = storage_path('app/public/product/digital-product/' .$order_data->product->digital_file_ready);
        }else{
            $file_path = storage_path('app/public/product/digital-product/' . $order_data->digital_file_after_sell);
        }

        return \response()->download($file_path);
    }
    
    public function add_order_note(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required',
            'note'=>'required',
            'cart_group_id' =>'required'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
         
            Cart::where(['id'=>$request->cart_id,'product_id' => $request->product_id,'customer_id' => $request->customer_id,'cart_group_id' => $request->cart_group_id ])->update([ 
                 'order_note'=>$request['note'], 
            ]);

            return response()->json(translate('Note Added Sussecfully'), 200); 
    }
    
    
    

    
    public function reorder_order_details(Request $request)
    {
        $customer_id = $request->customer_id;
        $order_id = $request->order_id;
    
        $customer = User::find($customer_id);
        $order_details = OrderDetail::where('order_id', $order_id)->get();
    
        $addedToCart = [];
        $skippedProducts = [];
    
        foreach ($order_details as $detail) {
            $variant = $detail->variant ?? '';
            $product = Product::active()->where('id', $detail->product_id)->first();
    
            if (!$product) {
                $skippedProducts[] = [
                    'product_id' => $detail->product_id,
                    'reason' => 'Product not found or inactive'
                ];
                continue;
            }
    
            // Skip free products
            if (!empty($product->is_free) && $product->is_free == 1) {
                $skippedProducts[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'reason' => 'Free product'
                ];
                continue;
            }
    
            // Handle variation & color
            $variation = json_decode($detail->variation, true) ?? [];
            $choices = [];
            $color = null;
    
            // Color handling
            if (isset($variation['color'])) {
                $colorModel = Color::where('name', $variation['color'])->first();
                $color = $colorModel ? $colorModel->code : null;
            }
    
            // Build choices array
            if (!empty($product->choice_options)) {
                foreach (json_decode($product->choice_options) as $choice) {
                    $title = $choice->title;
                    if (isset($variation[$title])) {
                        $choices[$title] = $variation[$title];
                    }
                }
            }
    
            // Determine available stock (variant-based or simple)
            $stockQty = 0;
            if ($variant && !empty($product->variation)) {
                $productVariations = json_decode($product->variation, true);
                foreach ($productVariations as $pv) {
                    if ($pv['type'] == $variant) {
                        $stockQty = $pv['qty'];
                        break;
                    }
                }
            } else {
                $stockQty = $product->current_stock ?? 0;
            }
    
            // Skip out of stock items
            $orderedQty = $detail->qty ?? 1;
            if ($stockQty < $orderedQty) {
                $skippedProducts[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'variant' => $variant,
                    'reason' => 'Out of stock (Available: ' . $stockQty . ')'
                ];
                continue;
            }
    
            // Prepare cart data
            $data = [
                'customer_id' => $customer_id,
                'color'       => $color,
                'variant'     => $variant ?? '',
                'variations'  => json_encode($variation ?? []),
                'choices'     => json_encode($choices ?? []),
                'product_id'  => $product->id,
                'quantity'    => $orderedQty,
            ];
    
            // Add to cart
            $cart = CartManager::reorder_add_to_cart($data);
            $addedToCart[] = $cart;
        }
    
        // Return response with added + skipped details
        return response()->json([
            'status' => 'success',
            'message' => 'Reorder processed successfully.',
            'added_to_cart' => $addedToCart,
            'skipped_products' => $skippedProducts
        ], 200);
    }
    
    
    public function checkProductsAvaible(Request $request)
    {
        $customer_id = $request->customer_id;
        $order_id = $request->order_id;
        $order_details = OrderDetail::where('order_id', $order_id)->get();
    
        $results = [];
    
        foreach ($order_details as $detail) {
            $variant = $detail->variant ?? '';
            $product = Product::find($detail->product_id);
    
            if (!$product) {
                $results[] = [
                    'product_id' => $detail->product_id,
                    'product_name' => 'Unknown Product',
                    'status' => 'not_found',
                    'message' => 'Product not found in active list.',
                ];
                continue;
            }
    
            $variation = json_decode($detail->variation, true) ?? [];
            $choices = [];
            $color = null;
    
            // Extract color if available
            if (isset($variation['color'])) {
                $colorModel = Color::where('name', $variation['color'])->first();
                $color = $colorModel ? $colorModel->code : null;
            }
    
            // Build choices array from product choice options
            if (!empty($product->choice_options)) {
                foreach (json_decode($product->choice_options) as $choice) {
                    $title = $choice->title;
                    if (isset($variation[$title])) {
                        $choices[$title] = $variation[$title];
                    }
                }
            }
    
            // Determine stock based on variant
            $stockQty = 0;
            if ($variant && isset($product->variation)) {
                $productVariations = json_decode($product->variation, true);
                foreach ($productVariations as $pv) {
                    if ($pv['type'] == $variant) {
                        $stockQty = $pv['qty'];
                        break;
                    }
                }
            } else {
                $stockQty = $product->current_stock ?? 0;
            }
    
            // Determine if it’s a free product (assuming a flag like 'is_free')
            $isFree = $product->free_product_status == 1 ? true : false;
    
            // Determine status
            $status = 'available';
            if ($isFree) {
                $status = 'free_product';
            } elseif ($stockQty < ($detail->qty ?? 1)) {
                $status = 'out_of_stock';
            }
    
            // Build result record
            $results[] = [
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'variant'      => $variant ?? '',
                'choices'      => $choices ?? [],
                'color'        => $color,
                'ordered_qty'  => $detail->qty ?? 1,
                'available_qty'=> $stockQty,
                'status'       => $status,
            ];
        }
    
        // Separate by status for clarity
        $available = array_values(array_filter($results, fn($p) => $p['status'] === 'available'));
        $outOfStock = array_values(array_filter($results, fn($p) => $p['status'] === 'out_of_stock'));
        $freeProducts = array_values(array_filter($results, fn($p) => $p['status'] === 'free_product'));
    
        return response()->json([
            'order_id' => $order_id,
            'customer_id' => $customer_id,
            'summary' => [
                'available_count' => count($available),
                'out_of_stock_count' => count($outOfStock),
                'free_product_count' => count($freeProducts),
            ],
            'details' => [
                'available' => $available,
                'out_of_stock' => $outOfStock,
                'free_products' => $freeProducts,
            ],
        ]);
    }
    
    
    
}
