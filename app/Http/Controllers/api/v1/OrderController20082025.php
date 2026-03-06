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
                    
            //Order::where('id',$request->order_id)->update(['order_status' => 'canceled']);
            
           
    
            return response()->json(translate("Order canceled successfully. $message"), 200);
        }
        Helpers::brand_master_order_status_messages($request->order_id, $order->customer_id, 'canceled');
        return response()->json(translate('Status not changeable now'), 302);
    }
    public function place_order(Request $request)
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
        session()->put('self_shipping_type',$self_shipping_type); 
        session()->forget('radius_based_delivery_charge');
        session()->put('radius_based_delivery_charge',$radius_based_delivery_charge);
        
        $time_slot_enable = BusinessSetting::where('type', 'delivery_time_slot_restriction')->first('value')->value;
        $area_wise_time_slots = BusinessSetting::where('type', 'area_wise_time_slots')->first('value')->value;
        
        if ($time_slot_enable == 1) {
            
            if ($selected_date == null || $selected_date== "") {
                
                return response()->json(['message' => translate('Select Delivery Date')], 403);
            }
        
            
            if ($timeslot == null || $timeslot == "") {
               
                return response()->json(['message' => translate('Select Delivery Time Slot')], 403);
            }
            
           
            $time_slot_id = $timeslot;
            
            $selected_date = date('Y-m-d',strtotime($selected_date));
            $current_date = Carbon::now()->format('Y-m-d');
            $current_time = Carbon::now(); // only once
           
            if ($selected_date == $current_date && $time_slot_id != null) {
                $time_slot = TimeSlot::find($time_slot_id); // Get time slot details
            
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
            }
        }

        $unique_id = $request->user()->id . '-' . rand(000001, 999999) . '-' . time();
        $order_ids = [];
        foreach ($cart_group_ids as $group_id) {
            $data = [
                'payment_method' => 'cash_on_delivery',
                'order_status' => 'pending',
                'payment_status' => 'unpaid',
                'transaction_ref' => '',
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
         $user = Helpers::get_customer($request);
        session()->put('customer_id',$user->id); 
        $cart_group_ids = CartManager::get_cart_group_ids($request);
        $carts = Cart::whereIn('cart_group_id', $cart_group_ids)->get();
        $timeslot=($request['time_slot_id'] != null) ? $request['time_slot_id']:"";
        $selected_date=($request['delivery_date'] != null) ? $request['delivery_date']:"";
        $self_shipping_type=($request['order_delivery_type'] != null) ? $request['order_delivery_type']:null; 
        $radius_based_delivery_charge=($request['radius_based_delivery_charge'] != null) ? $request['radius_based_delivery_charge']:0;
         $order_platform = $request['order_platform'] ?? 'Android';
        session()->put('self_shipping_type',$self_shipping_type); 
        session()->forget('radius_based_delivery_charge');
        session()->put('radius_based_delivery_charge',$radius_based_delivery_charge);
        
        $time_slot_enable = BusinessSetting::where('type', 'delivery_time_slot_restriction')->first('value')->value;
        $area_wise_time_slots = BusinessSetting::where('type', 'area_wise_time_slots')->first('value')->value;
        
        if ($time_slot_enable == 1) {
            
            if ($selected_date == null || $selected_date== "") {
                
                return response()->json(['message' => translate('Select Delivery Date')], 403);
            }
        
            
            if ($timeslot == null || $timeslot == "") {
               
                return response()->json(['message' => translate('Select Delivery Time Slot')], 403);
            }
            
           
            $time_slot_id = $timeslot;
            
            $selected_date = date('Y-m-d',strtotime($selected_date));
            $current_date = Carbon::now()->format('Y-m-d');
            $current_time = Carbon::now(); // only once
           
            if ($selected_date == $current_date && $time_slot_id != null) {
                $time_slot = TimeSlot::find($time_slot_id); // Get time slot details
            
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
            $data['quntity'] = $order_details->qty;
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
            $refund_request->refund_reason = $request->refund_reason;
            $refund_request->branch_id = $order_details->branch_id;

            if ($request->file('images')) {
                foreach ($request->file('images') as $img) {
                    $product_images[] = ImageManager::upload('refund/', 'png', $img);
                }
                $refund_request->images = json_encode($product_images);
            }
            $refund_request->save();

            $order_details->refund_request = 1;
            $order_details->save();

            return response()->json(translate('refunded_request_updated_successfully!!'), 200);
        }else{
            return response()->json(translate('already_applied_for_refund_request!!'), 302);
        }

    }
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
}
