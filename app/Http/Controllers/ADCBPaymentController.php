<?php

namespace App\Http\Controllers;

use App\CPU\CartManager;
use App\CPU\Convert;
use App\CPU\Helpers;
use App\CPU\OrderManager;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use App\Model\Order;
use Illuminate\Support\Facades\DB;
use App\Model\AdcbPaymentTransactions;
use App\Model\Cart;
use App\CPU\BackEndHelper;
use App\Model\ShippingAddress;
use App\Model\CartShipping;
use App\Model\WalletTransaction;
use App\Model\BusinessSetting;
use App\User;
use Session;
use function App\CPU\translate;
use Carbon\Carbon;
use App\Model\TimeSlot;

class ADCBPaymentController extends Controller
{
    private $base_url;
    private $app_key;
    private $app_secret;

    // public function __construct()
    // {
    //     $config=\App\CPU\Helpers::get_business_settings('adcb');
    //     // You can import it from your Database
    //     $hyperpay_app_key = $config['api_key']; // hyperpay Merchant API APP KEY
    //     $hyperpay_app_secret = $config['api_secret']; // hyperpay Merchant API APP SECRET
    //     $hyperpay_base_url = ($config['environment'] == 'live') ? 'https://prod.emea.api.fiservapps.com/exp/v1/checkouts' : 'https://prod.emea.api.fiservapps.com/sandbox/exp/v1/checkouts';
    //     $hyperpay_order_base_url = ($config['environment'] == 'live') ? 'https://prod.emea.api.fiservapps.com/ipp/payments-gateway/v2/orders/' : 'https://prod.emea.api.fiservapps.com/sandbox/ipp/payments-gateway/v2/orders/';

    //     $this->app_key = $hyperpay_app_key;
    //     $this->app_secret = $hyperpay_app_secret;
    //     $this->base_url = $hyperpay_base_url;
    //     $this->order_base_url = $hyperpay_order_base_url;
    // }
    
    public function __construct()
    {
        $config=\App\CPU\Helpers::get_business_settings('adcb');
        // You can import it from your Database
        $hyperpay_app_key = $config['api_key']; // hyperpay Merchant API APP KEY
        $hyperpay_app_secret = $config['api_secret']; // hyperpay Merchant API APP SECRET
        $hyperpay_base_url = ($config['environment'] == 'live') ? 'https://prod.emea.api.fiservapps.com/exp/v1/checkouts' : 'https://prod.emea.api.fiservapps.com/sandbox/exp/v1/checkouts';
        $hyperpay_order_base_url = ($config['environment'] == 'live') ? 'https://prod.emea.api.fiservapps.com/ipp/payments-gateway/v2/orders/' : 'https://prod.emea.api.fiservapps.com/sandbox/ipp/payments-gateway/v2/orders/';

        $this->app_key = 'guu7gs1XhGsCkq0YMcFsbXBandW8jUAu';
        $this->app_secret = 'm0CO2odX602aMeqJSbQsgjqYGLsNBU1NgGQ7xLkeYhM';
        $this->base_url = 'https://prod.emea.api.fiservapps.com/sandbox/exp/v1/checkouts';
        $this->order_base_url = 'https://prod.emea.api.fiservapps.com/sandbox/ipp/payments-gateway/v2/orders/';
    }
    
    
    
    
    
    public function createHyperpayCheckout()
    {
        try {
            $user = Helpers::get_customer();
            
            $coupon_code = session()->has('coupon_code') ? session('coupon_code') : 0;
            $coupon_type = session()->has('coupon_type') ? session('coupon_type') : null; 
            $coupon_bearer = session()->has('coupon_bearer') ? session('coupon_bearer') : 'inhouse';
            $coupon_discount = session()->has('coupon_discount') ? session('coupon_discount') : 0;
            $coupon_corporate_id = session()->has('coupon_corporate_id') ? session('coupon_corporate_id') : NULL;
            $coupon_corporate_name = session()->has('coupon_corporate_name') ? session('coupon_corporate_name') : NULL;
            
            $cart_group_ids = CartManager::get_cart_group_ids();
            $carts = Cart::whereIn('cart_group_id', $cart_group_ids)->get();
            $cart_shipping_ = CartShipping::whereIn('cart_group_id', $cart_group_ids)->get();
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Checkout Cart Request: " . json_encode($carts, true) . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Checkout Cart shipping Request: " . json_encode($cart_shipping_, true) . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
            $time_slot_enable = BusinessSetting::where('type', 'delivery_time_slot_restriction')->first('value')->value;
            $area_wise_time_slots = BusinessSetting::where('type', 'area_wise_time_slots')->first('value')->value;
            
            if ($time_slot_enable == 1 && $area_wise_time_slots == 1) {
                $cart_shipping_del_date = CartShipping::where('cart_group_id', $carts->first()->cart_group_id)->first();
                if ($cart_shipping_del_date == null || $cart_shipping_del_date->delivery_date == null) {
                    if(session()->has('payment_mode') && session('payment_mode') == 'app'){
                        return response()->json([
                            'message' => translate('Select Delivery Date.')
                        ], 403);
                    }else{
                       Toastr::info(translate('Select Delivery Date'));
                       return redirect('checkout-payment');
                    }
                    
                    return redirect('checkout-payment');
                }
            
                $cart_shipping_time_slot = CartShipping::where('cart_group_id', $carts->first()->cart_group_id)->first();
                if ($cart_shipping_time_slot == null || $cart_shipping_time_slot->time_slot_id == null) {
                    if(session()->has('payment_mode') && session('payment_mode') == 'app'){
                        return response()->json([
                            'message' => translate('Select Delivery Time Slot.')
                        ], 403);
                    }else{
                       Toastr::info(translate('Select Delivery Time Slot'));
                       return redirect('checkout-payment');
                    }
                    Toastr::info(translate('Select Delivery Time Slot'));
                    return redirect('checkout-payment');
                }
                
                $selected_date = $cart_shipping_del_date->delivery_date;
                $time_slot_id = $cart_shipping_time_slot->time_slot_id;
                
                $current_date = Carbon::now()->format('Y-m-d');
                $current_time = Carbon::now(); // only once
                if ($selected_date < $current_date) {
                    Toastr::info(translate('Selected delivery date is in the past. Please choose a valid date.'));
                    if(session()->has('payment_mode') && session('payment_mode') == 'app'){
                        return response()->json([
                            'message' => translate('Selected delivery date is in the past. Please choose a valid date.')
                        ], 403);
                    }else{
                        return redirect('checkout-payment');
                    }
                    
                    
                }
                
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
                            Toastr::info(translate('Selected time slot is no longer available. Please choose another.'));
                            if(session()->has('payment_mode') && session('payment_mode') == 'app'){
                                return response()->json([
                                    'message' => translate('Selected time slot is no longer available. Please choose another.')
                                ], 403);
                            }else{
                                return redirect('checkout-payment');
                            }
                        }
                    }
                }
            } else {
                if ($time_slot_enable == 1 && $area_wise_time_slots == 0) {
                    $cart_shipping_del_date = CartShipping::where('cart_group_id', $carts->first()->cart_group_id)->first();
                    if ($cart_shipping_del_date == null || $cart_shipping_del_date->delivery_date == null) {
                        if(session()->has('payment_mode') && session('payment_mode') == 'app'){
                            return response()->json([
                                'message' => translate('Select Delivery Date.')
                            ], 403);
                        }else{
                           Toastr::info(translate('Select Delivery Date'));
                           return redirect('shop-cart');
                        }
                        
                        return redirect('shop-cart');
                    }
                
                    $cart_shipping_time_slot = CartShipping::where('cart_group_id', $carts->first()->cart_group_id)->first();
                    if ($cart_shipping_time_slot == null || $cart_shipping_time_slot->time_slot_id == null) {
                        if(session()->has('payment_mode') && session('payment_mode') == 'app'){
                            return response()->json([
                                'message' => translate('Select Delivery Time Slot.')
                            ], 403);
                        }else{
                           Toastr::info(translate('Select Delivery Time Slot'));
                           return redirect('shop-cart');
                        }
                        Toastr::info(translate('Select Delivery Time Slot'));
                        return redirect('shop-cart');
                    }
                    
                    $selected_date = $cart_shipping_del_date->delivery_date;
                    $time_slot_id = $cart_shipping_time_slot->time_slot_id;
                    
                    $current_date = Carbon::now()->format('Y-m-d');
                    $current_time = Carbon::now(); // only once
                    if ($selected_date < $current_date) {
                        Toastr::info(translate('Selected delivery date is in the past. Please choose a valid date.'));
                        if(session()->has('payment_mode') && session('payment_mode') == 'app'){
                            return response()->json([
                                'message' => translate('Selected delivery date is in the past. Please choose a valid date.')
                            ], 403);
                        }else{
                            return redirect('shop-cart');
                        }
                        
                        
                    }
                    
                    if ($selected_date == $current_date && $time_slot_id != null) {
                        $time_slot = TimeSlot::whereNull('area')->find($time_slot_id); // Get time slot details
                        
                        

                        if (!$time_slot) {
                            Toastr::info(translate('Select Delivery Time Slot'));
                            return redirect('shop-cart');
                        }
                        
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
                                Toastr::info(translate('Selected time slot is no longer available. Please choose another.'));
                                if(session()->has('payment_mode') && session('payment_mode') == 'app'){
                                    return response()->json([
                                        'message' => translate('Selected time slot is no longer available. Please choose another.')
                                    ], 403);
                                }else{
                                    return redirect('shop-cart');
                                }
                            }
                        }
                    }
                }
            }
            
            $address_id = session('address_id') ? session('address_id') : null;
            $billing_address_id = session('billing_address_id') ? session('billing_address_id') : null;
            
            $address  = ShippingAddress::find($address_id);
            $orderUID = 100000 + Order::all()->count() + 1;
            if (Order::find($orderUID)) {
                $orderUID = Order::orderBy('id', 'DESC')->first()->id + 1;
            }
    
            // Order ID logic
            $latestOrder = DB::table('adcb_payment_transactions')->orderBy('transaction_ref', 'DESC')->first();
            $order_id = $latestOrder ? (now()->format('YmdHis') . rand(1000, 9999) + 1) : 10001;
            
           // Cart calculations
            $discount = session()->has('coupon_discount') ? session('coupon_discount') : 0;
            $cart_total = round(BackEndHelper::usd_to_currency(CartManager::cart_grand_total()) - $discount, 2);

            $cart_count = Cart::where('customer_id', $user->id)->count();
            $productQty = DB::table('carts')->where('customer_id', $user->id)->sum('quantity');
    
            // Clear & set session data
            session()->forget(['temp_order_id', 'product_qty', 'cart_details', 'no_of_items']);
            session()->put([
                'product_qty' => $productQty,
                'no_of_items' => $cart_count,
                'cart_details' => CartManager::get_cart(),
                'temp_order_id' => $order_id
            ]);
    
            // Generate security parameters
            $clientRequestId = Str::uuid()->toString();
            $timestamp = round(microtime(true) * 1000);
            
    
            // Request payload
            $requestBody = [
                "storeId" => "811676300198",
                "transactionType" => "SALE",
                "transactionOrigin" => "ECOM",
                "transactionAmount" => [
                    "total" => $cart_total,
                    "currency" => "AED"
                ],
                "checkoutSettings" => [
                   // "webHooksUrl" => env('APP_URL') . '/adcb/sucess-callback?adcb_order_id=' . $order_id,
                      //"webHooksUrl" => env('APP_URL') . '/adcb/sucess-callback?adcb_order_id=' . $order_id,
                    "webHooksUrl" => env('APP_URL') . '/adcb/sucess-callback-webhook?adcb_order_id=' . $order_id,
                    "redirectBackUrls" => [
                        "successUrl" => env('APP_URL') . '/adcb/sucess-callback?adcb_order_id=' . $order_id,
                        "failureUrl" => env('APP_URL') . '/adcb/failure-callback?adcb_order_id=' . $order_id,
                    ]
                ],
                "order" => [
                    "orderId" => (string) $order_id,
                    "orderDetails" => [
                        "invoiceNumber" => (string) $orderUID,
                    ],
                    "billing" => [
                         "person" => [
                             "firstName" => (string) $user->f_name ?? '',
                             "lastName"  => (string)  $user->l_name ?? ''
                        ],
                        "contact" => [
                            "mobilePhone"  => (string) $user->phone ?? '',
                            "email"       => (string)  $user->email ?? ''
                        ],
                        "address"  => [
                            "address1" => $address ? ($address->address_type ?? "").' '.($address->area ?? "") : '',
                            "city"  => $address ? ($address->city ?? "" ):'',
                            "country"  => $address ? ($address->country ?? "") : '',
                            "postalCode" => $address ? ($address->zip ?? "") : ''
                            // "address1" => 'ADU DUBAI',
                            // "city"  => 'DUBAI',
                            // "country"  => 'AE',
                            // "postalCode" => '000007'
                        ]
                    ]
                ]
            ];
            
            $jsonRequestBody = json_encode($requestBody, JSON_UNESCAPED_SLASHES);
            $rawSignature = $this->app_key . $clientRequestId . $timestamp . $jsonRequestBody;
            $messageSignature = base64_encode(hash_hmac('sha256', $rawSignature, $this->app_secret, true));
            
            // Store transaction in DB
            DB::table('adcb_payment_transactions')->insert([
                'customer_id'        => $user->id ?? null,
                'order_id'           => $order_id,
                'store_id'           => '811676300198',
                'timeStamp'          => $timestamp,
                'client_request_id'  => $clientRequestId,
                'payment_method'     => 'ADCB',
                'transaction_ref'    => $order_id,
                'order_status'       => 'pending',
                'log_details'        => '',
                'order_amount'       => $cart_total,
                'transaction_status' => 'N',
                'created_at'         => now(),
                'updated_at'         => now(),
                'no_of_items'        => $cart_count,
                'product_qty'        => $productQty,
                'cart_details'       => CartManager::get_cart(),
                'raw_signature'      => $rawSignature,
                'message_signature'  => $messageSignature,
                'address_id'         => $address_id,
                'billing_address_id' => $billing_address_id,
                'coupon_code'        => $coupon_code,
                'coupon_type'        => $coupon_type,
                'coupon_bearer'      => $coupon_bearer,
                'coupon_discount'    => $coupon_discount,
                'coupon_corporate_id' => $coupon_corporate_id,
                'coupon_corporate_name' => $coupon_corporate_name
            ]);
    
            // cURL request
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $this->base_url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => json_encode($requestBody, JSON_UNESCAPED_SLASHES),
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    "Api-Key: {$this->app_key}",
                    "Client-Request-Id: $clientRequestId",
                    "Timestamp: $timestamp",
                    "Message-Signature: $messageSignature"
                ],
            ]);
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Checkout Body Request: " . json_encode($requestBody, true) . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
            $response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Checkout response: " . $response . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
            // Handle response
            if ($httpCode == 200 || $httpCode == 201) {
                $responseData = json_decode($response, true);
                if (!empty($responseData['checkout']['checkoutId']) && !empty($responseData['checkout']['redirectionUrl'])) {
                    $checkout = $responseData['checkout'];
    
                    DB::table('adcb_payment_transactions')
                        ->where('transaction_ref', $order_id)
                        ->update([
                            'checkout_url' => $checkout['redirectionUrl'],
                            'checkout_id' => $checkout['checkoutId']
                        ]);
    
                    session()->put('adcb_checkout_Id', $checkout['checkoutId']);
                    session()->put('adcb_order_id', $order_id);
    
                    return redirect($checkout['redirectionUrl']);
                }
    
                Toastr::error('Invalid response from ADCB.');
                return back();
            }
    
            // Handle errors
            session()->forget(['adcb_order_id', 'temp_order_id']);
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Checkout error: " . $response . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
            Log::error("ADCB Checkout Error ($httpCode): " . $response);
            Toastr::error($response);
            return back();
        } catch (\Exception $ex) {
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Checkout error: " . $ex->getMessage() . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
            session()->forget(['adcb_order_id', 'temp_order_id']);
            Log::error('ADCB Checkout Error: ' . $ex->getMessage());
            return back()->withErrors($ex->getMessage());
        }
    }

    
    
    // public function success_callback(Request $request)
    // {
    //     try{
    //         $callback = 'success callback started';
    //         error_log("[" . date('Y-m-d H:i:s') . "] ADCB: $callback" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //         $ord_txn_id = $request->adcb_order_id ?? session()->get('adcb_order_id');
    //         error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Order Transaction ID Retrieved: " . ($ord_txn_id ?? 'NULL') . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //         if (!$ord_txn_id) {
    //             error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Missing transaction ID. Redirecting to payment fail." . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //             return redirect()->route('payment-fail');
    //         }
    //         $temp_tran_data = DB::table('adcb_payment_transactions')
    //             ->where('transaction_ref', $ord_txn_id)
    //             ->where('log_details', '!=', 'Payment Success')
    //             ->where('order_status', '!=', 'confirmed')
    //             ->first();
    //         session()->put('customer_id', $temp_tran_data->customer_id);
    //         session()->put('address_id', $temp_tran_data->address_id);
    //         session()->put('billing_address_id', $temp_tran_data->billing_address_id);
    //         session()->put('coupon_code', $temp_tran_data->coupon_code);
    //         session()->put('coupon_type', $temp_tran_data->coupon_type);
    //         session()->put('coupon_bearer', $temp_tran_data->coupon_bearer);
    //         session()->put('coupon_discount', $temp_tran_data->coupon_discount);
    //         if (!$temp_tran_data) {
    //             error_log("[" . date('Y-m-d H:i:s') . "] ADCB: No transaction found for transaction_ref: $ord_txn_id" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //             if (session()->has('payment_mode') && session('payment_mode') == 'app') {
    //                 error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Redirecting to 'payment-success' route (App mode)" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //                 return redirect()->route('payment-success');
    //             }
    //             error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Rendering 'order complete' view (Web mode)" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //             return view(VIEW_FILE_NAMES['order_complete']);
    //         } else {
    //             error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Fetched transaction data: " . json_encode($temp_tran_data) . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //         }
    //         $order_ids = [];
    //         $unique_id = OrderManager::gen_unique_id();
    //         error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Unique Order Group ID generated: $unique_id" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //         $cart_group_ids = CartManager::get_cart_group_ids();
    //         error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Cart Group IDs: " . json_encode($cart_group_ids) . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //         foreach ($cart_group_ids as $group_id) {
    //             error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Processing Group ID: $group_id" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //             $cart = Cart::where('cart_group_id', $group_id)->first();
    //             session()->put('self_shipping_type', 'delivery');
    //             $CartShipping = CartShipping::where('cart_group_id', $group_id)->first();
    //             error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Cart Shipping Details for $group_id: " . json_encode($CartShipping) . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //             $data = [
    //                 'payment_method' => 'adcb',
    //                 'order_status' => 'confirmed',
    //                 'payment_status' => 'paid',
    //                 'transaction_ref' => 'ADCB_' . $ord_txn_id,
    //                 'order_group_id' => $unique_id,
    //                 'cart_group_id' => $group_id,
    //                 'order_from' => session()->get('order_from', 'web'),
    //                 'delivery_date' => $CartShipping['delivery_date'] ?? null,
    //                 'time_slot_id' => $CartShipping['time_slot_id'] ?? null,
    //             ];
    //             error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Order Data for Group $group_id: " . json_encode($data) . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //             $order_id = OrderManager::generate_order($data);
    //             error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Order Created - ID: $order_id for Group ID: $group_id" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //             array_push($order_ids, $order_id);
    //         }
    //         $update = DB::table('adcb_payment_transactions')
    //             ->where('transaction_ref', $ord_txn_id)
    //             ->update([
    //                 'order_status' => 'confirmed',
    //                 'transaction_status' => 'Y',
    //                 'updated_at' => now(),
    //                 'log_details' => 'Payment Success'
    //             ]);
    //         error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Transaction updated with status for transaction_ref: $ord_txn_id. Update result: " . ($update ? 'SUCCESS' : 'FAIL') . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //         error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Final Order IDs: " . json_encode($order_ids) . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //         CartManager::cart_clean();
    //         error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Cart cleaned" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //         if (session()->has('payment_mode') && session('payment_mode') == 'app') {
    //             error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Redirecting to payment-success route (App)" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //             return redirect()->route('payment-success');
    //         }
    //         error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Showing order complete view (Web)" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    //         return view(VIEW_FILE_NAMES['order_complete']);
    //     }catch(\Exception $ex){
    //     //   Toastr::error($ex->getMessage());
    //       return redirect()->route('home');
    //     }
        
    // }
    
    public function success_callback(Request $request)
    {
        try {
            error_log("[" . now() . "] ADCB: success callback started" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
            $ord_txn_id = $request->adcb_order_id ?? session()->get('adcb_order_id');
            error_log("[" . now() . "] ADCB: Transaction ID: " . ($ord_txn_id ?? 'NULL') . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
            if (!$ord_txn_id) {
                error_log("[" . now() . "] ADCB: Missing transaction ID. Redirecting to payment fail." . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
                return redirect()->route('payment-fail');
            }
    
            // Lock the row to avoid race condition
            $temp_tran_data = DB::table('adcb_payment_transactions')
                ->where('transaction_ref', $ord_txn_id)
                ->lockForUpdate()
                ->first();
    
            if (
                !$temp_tran_data ||
                $temp_tran_data->order_created == 1 ||
                $temp_tran_data->order_status == 'confirmed'
            ) {
                error_log("[" . now() . "] ADCB: Transaction already handled or not found for $ord_txn_id" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
                return session('payment_mode') == 'app'
                    ? redirect()->route('payment-success')
                    : view(VIEW_FILE_NAMES['order_complete']);
            }
    
            if ($temp_tran_data->is_processing == 1) {
                error_log("[" . now() . "] ADCB: Transaction is already being processed for $ord_txn_id" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
                
                if (session()->has('payment_mode') && session('payment_mode') == 'app') {
                    error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Redirecting to payment-success route (App)" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
                    return redirect()->route('payment-success');
                }
                 return view(VIEW_FILE_NAMES['order_complete']);
    
                // return session('payment_mode') == 'app'
                //     ? redirect()->route('payment-success')
                //     : view(VIEW_FILE_NAMES['order_complete']);
            }
    
            // Mark as processing
            DB::table('adcb_payment_transactions')
                ->where('transaction_ref', $ord_txn_id)
                ->update(['is_processing' => 1, 'updated_at' => now()]);
    
            // Store session values
            session()->put('customer_id', $temp_tran_data->customer_id);
            session()->put('address_id', $temp_tran_data->address_id);
            session()->put('billing_address_id', $temp_tran_data->billing_address_id);
            session()->put('coupon_code', $temp_tran_data->coupon_code);
            session()->put('coupon_type', $temp_tran_data->coupon_type);
            session()->put('coupon_bearer', $temp_tran_data->coupon_bearer);
            session()->put('coupon_discount', $temp_tran_data->coupon_discount);
            session()->put('coupon_corporate_id', $temp_tran_data->coupon_corporate_id);
            session()->put('coupon_corporate_name', $temp_tran_data->coupon_corporate_name);
    
            error_log("[" . now() . "] ADCB: Fetched transaction data: " . json_encode($temp_tran_data) . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
            $order_ids = [];
            $unique_id = OrderManager::gen_unique_id();
            error_log("[" . now() . "] ADCB: Generated Order Group ID: $unique_id" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
            $cart_group_ids = CartManager::get_cart_group_ids();
            error_log("[" . now() . "] ADCB: Cart Group IDs: " . json_encode($cart_group_ids) . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
            foreach ($cart_group_ids as $group_id) {
                error_log("[" . now() . "] ADCB: Processing Cart Group ID: $group_id" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
                $cart = Cart::where('cart_group_id', $group_id)->first();
                session()->put('self_shipping_type', isset($cart->self_shipping_type) ? $cart->self_shipping_type : 'delivery');
    
                $CartShipping = CartShipping::where('cart_group_id', $group_id)->first();
                error_log("[" . now() . "] ADCB: Shipping Data for Group $group_id: " . json_encode($CartShipping) . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
                $data = [
                    'payment_method'    => 'adcb',
                    'order_status'      => 'confirmed',
                    'payment_status'    => 'paid',
                    'transaction_ref'   => 'ADCB_' . $ord_txn_id,
                    'order_group_id'    => $unique_id,
                    'cart_group_id'     => $group_id,
                    'order_from'        => session()->get('order_from', 'web'),
                    'delivery_date'     => $CartShipping['delivery_date'] ?? null,
                    'time_slot_id'      => $CartShipping['time_slot_id'] ?? null,
                ];
    
                error_log("[" . now() . "] ADCB: Creating Order with data: " . json_encode($data) . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
                $order_id = OrderManager::generate_order($data);
                $order_ids[] = $order_id;
    
                error_log("[" . now() . "] ADCB: Order Created - ID: $order_id for Group: $group_id" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
            }
    
            // Final update to mark success
            DB::table('adcb_payment_transactions')
                ->where('transaction_ref', $ord_txn_id)
                ->update([
                    'order_status'      => 'confirmed',
                    'transaction_status'=> 'Y',
                    'log_details'       => 'Payment Success',
                    'order_created'     => 1,
                    'is_processing'     => 0,
                    'updated_at'        => now(),
                ]);
    
            error_log("[" . now() . "] ADCB: Transaction marked as confirmed for $ord_txn_id" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
            error_log("[" . now() . "] ADCB: Orders Created: " . json_encode($order_ids) . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
            CartManager::cart_clean();
            error_log("[" . now() . "] ADCB: Cart cleaned" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
            
             if (session()->has('payment_mode') && session('payment_mode') == 'app') {
                error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Redirecting to payment-success route (App)" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
                return redirect()->route('payment-success');
            }
             return view(VIEW_FILE_NAMES['order_complete']);
            // return session('payment_mode') === 'app'
            //     ? redirect()->route('payment-success')
            //     : view(VIEW_FILE_NAMES['order_complete']);
    
        } catch (\Exception $ex) {
            error_log("[" . now() . "] ADCB: Exception: " . $ex->getMessage() . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
            if (!empty($ord_txn_id)) {
                DB::table('adcb_payment_transactions')
                    ->where('transaction_ref', $ord_txn_id)
                    ->update(['is_processing' => 0, 'updated_at' => now()]);
            }
    
            return redirect()->route('home');
        }
    }


    
    public function success_callback_old_uday(Request $request)
    {
        $callback = 'success callback started';
        error_log("[" . date('Y-m-d H:i:s') . "] ADCB: $callback" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
        $ord_txn_id = $request->adcb_order_id ?? session()->get('adcb_order_id');
        error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Order Transaction ID Retrieved: " . ($ord_txn_id ?? 'NULL') . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
        if (!$ord_txn_id) {
                return redirect()->route('payment-fail');
            }
            
            // Get current cart and stored cart details, ignoring `updated_at`
            $current_cart = json_decode(json_encode(CartManager::get_cart()), true);
            $session_cart = json_decode(json_encode(session()->get('cart_details')), true);
            foreach ($current_cart as &$item) {
                unset($item['updated_at']);
            }
            foreach ($session_cart as &$item) {
                unset($item['updated_at']);
            }
            
            
            
            // Check if cart details match after filtering out `updated_at`
            if ($current_cart !== $session_cart) {
                
                $order_id = session()->get('temp_order_id');
                $order_status = 'Failed';
        
                DB::table('adcb_payment_transactions')
                    ->where('transaction_ref', $ord_txn_id)
                    ->update([
                        'order_status' => 'failed',
                        'log_details' => 'Due to Products Mismatched: ' . json_encode($current_cart),
                        'transaction_status' => 'N',
                        'updated_at' => now(),
                    ]);
                
                session()->forget(['adcb_order_id', 'temp_order_id']);
                error_log("[" . date('Y-m-d H:i:s') . "] Hyperpay Checkout error: Due to Products Mismatched: " .  json_encode($current_cart) . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
                if (auth('customer')->check()) {
                    Toastr::error('Payment failed.');
                    return redirect('/');
                }
                return response()->json(['message' => 'Payment failed'], 403);
                // if (session('payment_mode') === 'app') {
                //     return redirect()->route('payment-fail');
                // }
        
                // return view('web-views.hdfc-payment-failed', compact('tracking_id', 'order_id', 'order_status'));
            }
            
            // Generate a unique order group ID
            $order_ids = [];
            $unique_id = OrderManager::gen_unique_id();
            
            foreach (CartManager::get_cart_group_ids() as $group_id) {
                $cart = Cart::where('cart_group_id', $group_id)->first();
                session()->put('self_shipping_type', isset($cart->self_shipping_type) ? $cart->self_shipping_type : 'delivery');
                $CartShipping = CartShipping::where('cart_group_id', $group_id)->first();
                $data = [
                    'payment_method' => 'adcb',
                    'order_status' => 'confirmed',
                    'payment_status' => 'paid',
                    'transaction_ref' => 'ADCB_' . $ord_txn_id ?? null,
                    'order_group_id' => $unique_id,
                    'cart_group_id' => $group_id,
                    'order_from'    => session()->has('order_from') ? session()->get('order_from') : 'web',
                    'delivery_date' => $CartShipping['delivery_date']??null,
                    'time_slot_id' => $CartShipping['time_slot_id']??null,
                ];
                
                $order_id = OrderManager::generate_order($data);
                array_push($order_ids, $order_id);
            }
            // CartManager::cart_clean();
        
            // Update transaction status
            DB::table('adcb_payment_transactions')
                ->where('transaction_ref', $ord_txn_id)
                ->update([
                    'order_status' => 'confirmed',
                    'transaction_status' => 'Y',
                    'updated_at' => now(),
                    'log_details' => 'Payment Success'
                ]);
        
            session()->forget(['adcb_order_id', 'temp_order_id', 'order_from']);
            CartManager::cart_clean();
             
        if (session()->has('payment_mode') && session('payment_mode') == 'app') {
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Redirecting to payment-success route (App)" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
            return redirect()->route('payment-success');
        }
    
        error_log("[" . date('Y-m-d H:i:s') . "] ADCB: Showing order complete view (Web)" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
        return view(VIEW_FILE_NAMES['order_complete']);
    }



    
    public function failure_callback(Request $request)
    {
        $callback = 'failure callback';
        error_log("[" . date('Y-m-d H:i:s') . "] ADCB Checkout response: " . $callback . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
        if ($request->has('adcb_order_id')) {
            $ord_txn_id = $request->adcb_order_id;
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Order ID from request: " . $ord_txn_id . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
        } else {
            $ord_txn_id = session()->get('adcb_order_id');
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Order ID from session: " . $ord_txn_id . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
        }
    
        if (!$ord_txn_id) {
            error_log("[" . date('Y-m-d H:i:s') . "] Order transaction ID missing. Redirecting to payment fail page." . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
            return redirect()->route('payment-fail');
        }
    
        $order_id = $ord_txn_id;
        $order_status = 'Failed';
    
        // Log transaction update attempt
        error_log("[" . date('Y-m-d H:i:s') . "] Updating transaction as failed in DB for transaction_ref: " . $ord_txn_id . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
        DB::table('adcb_payment_transactions')
            ->where('transaction_ref', $ord_txn_id)
            ->update([
                'order_status' => 'failed',
                'log_details' => 'Payment Failure',
                'transaction_status' => 'N',
                'updated_at' => now(),
            ]);
    
        // Clear session values
        session()->forget(['adcb_order_id', 'temp_order_id']);
        error_log("[" . date('Y-m-d H:i:s') . "] Session cleared for ADCB order." . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
        if (auth('customer')->check()) {
            error_log("[" . date('Y-m-d H:i:s') . "] Customer is authenticated. Redirecting to homepage with error toast." . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
            Toastr::error('Payment failed.');
            return redirect('/');
        }
    
        if (session('payment_mode') === 'app') {
            error_log("[" . date('Y-m-d H:i:s') . "] Payment mode is app. Redirecting to app payment-fail route." . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
            return redirect()->route('payment-fail');
        }
    
        error_log("[" . date('Y-m-d H:i:s') . "] Payment failed fallback response for unknown case." . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
        return response()->json(['message' => 'Payment failed'], 403);
    }
    
    public function get_order_details_callback($orderId){
        try{
            $apiKey = $this->app_key;
            $secret = $this->app_secret;
            $clientRequestId = Str::uuid()->toString();
            $timestamp = round(microtime(true) * 1000);
            $rawSignature = $apiKey . $clientRequestId . $timestamp;
            $messageSignature = base64_encode(hash_hmac('sha256', $rawSignature, $secret, true));
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $this->order_base_url . $orderId,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    "Api-Key: $apiKey",
                    "Client-Request-Id: $clientRequestId",
                    "Timestamp: $timestamp",
                    "Message-Signature: $messageSignature",
                    "Content-Type: application/json"
                ],
            ]);
            $response = curl_exec($curl);
            curl_close($curl);
            error_log("[" . date('Y-m-d H:i:s') . "] Hyperpay Checkout response:  " .  json_encode($response) . PHP_EOL, 3, 'adcbOrderDetailsPaymentLog.txt');
            return $response;
            
        } catch(\Exception $ex){
            error_log("[" . date('Y-m-d H:i:s') . "] Hyperpay Checkout error:  " .  $ex->getMessage() . PHP_EOL, 3, 'adcbOrderDetailsPaymentLog.txt');
            return $ex->getMessage();
        }
        
    }
    
    
    public function createADCBWalletCheckout(Request $request)
    {
        error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Checkout Initiated. Params: " . json_encode($request->all()) . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
        try {
            if ($request->has('customer_id')) {
                $user = User::find($request->customer_id);
            } else {
                $user = Helpers::get_customer();
            }
            $type = 'web';
            if(session()->has('payment_mode')=='app'){
                $type = 'app';
            }else{
                $type = 'web';
            }
    
            $amount = $request['amount'] ?? 0;
    
            $latestOrder = DB::table('adcb_wallet_payment_transactions')->orderBy('transaction_ref', 'DESC')->first();
            $order_id = $latestOrder ? ($latestOrder->transaction_ref + 1) : 20001;
    
            session()->forget(['temp_wallet_order_id']);
            session()->put([
                'temp_wallet_order_id' => $order_id,
                'temp_wallet_adcb_amount' => $amount
            ]);
    
            $clientRequestId = Str::uuid()->toString();
            $timestamp = round(microtime(true) * 1000);
    
            $requestBody = [
                "storeId" => "811676300198",
                "transactionType" => "SALE",
                "transactionOrigin" => "ECOM",
                "transactionAmount" => [
                    "total" => (double) $amount,
                    "currency" => "AED"
                ],
                "checkoutSettings" => [
                    "webHooksUrl" => env('APP_URL') . '/adcb/sucess-wallet-callback?adcb_order_id=' . $order_id . '&amount=' . $amount . '&type=' . $type,
                    "redirectBackUrls" => [
                        "successUrl" => env('APP_URL') . '/adcb/sucess-wallet-callback?adcb_order_id=' . $order_id . '&amount=' . $amount . '&type=' . $type,
                        "failureUrl" => env('APP_URL') . '/adcb/failure-wallet-callback?adcb_order_id=' . $order_id . '&amount=' . $amount . '&type=' . $type,
                    ]
                ],
                "order" => [
                    "orderId" => (string) $order_id
                ]
            ];
    
            $jsonRequestBody = json_encode($requestBody, JSON_UNESCAPED_SLASHES);
            $rawSignature = $this->app_key . $clientRequestId . $timestamp . $jsonRequestBody;
            $messageSignature = base64_encode(hash_hmac('sha256', $rawSignature, $this->app_secret, true));
    
            DB::table('adcb_wallet_payment_transactions')->insert([
                'customer_id' => $user->id ?? null,
                'order_id' => $order_id,
                'store_id' => '811676300198',
                'timeStamp' => $timestamp,
                'client_request_id' => $clientRequestId,
                'payment_method' => 'ADCB',
                'transaction_ref' => $order_id,
                'order_status' => 'pending',
                'log_details' => '',
                'order_amount' => $amount,
                'transaction_status' => 'N',
                'created_at' => now(),
                'updated_at' => now(),
                'no_of_items' => 0,
                'product_qty' => 0,
                'cart_details' => '',
                'raw_signature' => $rawSignature,
                'message_signature' => $messageSignature,
            ]);
    
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Request Body: " . $jsonRequestBody . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $this->base_url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => $jsonRequestBody,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    "Api-Key: {$this->app_key}",
                    "Client-Request-Id: $clientRequestId",
                    "Timestamp: $timestamp",
                    "Message-Signature: $messageSignature"
                ],
            ]);
    
            $response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);
    
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Response (HTTP $httpCode): " . $response . PHP_EOL, 3, 'adcbWalletPaymentLog.txt');
    
            if ($httpCode == 200 || $httpCode == 201) {
                $responseData = json_decode($response, true);
    
                if (!empty($responseData['checkout']['checkoutId']) && !empty($responseData['checkout']['redirectionUrl'])) {
                    $checkout = $responseData['checkout'];
    
                    DB::table('adcb_wallet_payment_transactions')
                        ->where('transaction_ref', $order_id)
                        ->update([
                            'checkout_url' => $checkout['redirectionUrl'],
                            'checkout_id' => $checkout['checkoutId']
                        ]);
    
                    session()->put('adcb_checkout_Id', $checkout['checkoutId']);
                    session()->put('adcb_order_id', $order_id);
    
                    error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Checkout Redirecting to: " . $checkout['redirectionUrl'] . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
                    return redirect($checkout['redirectionUrl']);
                }
    
                error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Invalid Response Structure." . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
                Toastr::error('Invalid response from ADCB Wallet.');
                return back();
            }
    
            session()->forget(['temp_wallet_order_id', 'temp_wallet_adcb_amount']);
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Error: Unexpected HTTP Code $httpCode. Response: " . $response . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
            Log::error("ADCB Wallet Checkout Error ($httpCode): " . $response);
            Toastr::error($response);
            return back();
        } catch (\Exception $ex) {
            session()->forget(['temp_wallet_order_id', 'temp_wallet_adcb_amount','payment_mode']);
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Exception: " . $ex->getMessage() . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
            Log::error('ADCB Wallet Checkout Exception: ' . $ex->getMessage());
            return back()->withErrors($ex->getMessage());
        }
    }

    
    public function wallet_success_callback(Request $request)
    {
        try {
            $ord_txn_id = $request->input('adcb_order_id');
            $amount = $request->input('amount');
            $type = $request->input('type');
    
            // Log incoming request
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Callback Initiated. Params: " . json_encode($request->all()) . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
            if (!$ord_txn_id || !$amount) {
                error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Error: Missing order ID or amount." . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
                Toastr::error('Payment Failed: Missing order details');
                if ($type == 'app') {
                    return redirect()->route('payment-fail');
                }
                return redirect()->route('wallet');
            }
    
            $txn = DB::table('adcb_wallet_payment_transactions')
                ->where('transaction_ref', $ord_txn_id)
                ->first();
    
            if (!$txn) {
                error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Error: Transaction not found. Order ID: {$ord_txn_id}" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
                Toastr::error('Payment Failed: Transaction not found');
                if ($type == 'app') {
                    return redirect()->route('payment-fail');
                }
                return redirect()->route('wallet');
            }
    
            if ($txn->order_amount != $amount) {
                DB::table('adcb_wallet_payment_transactions')->where('transaction_ref', $ord_txn_id)->update([
                    'order_status' => 'failed',
                    'transaction_status' => 'N',
                    'log_details' => 'Amount mismatch',
                    'updated_at' => now(),
                ]);
    
                session()->forget(['temp_wallet_order_id', 'temp_wallet_adcb_amount','payment_mode']);
    
                error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Error: Amount Mismatch. Order ID: {$ord_txn_id}, Expected: {$txn->order_amount}, Received: {$amount}" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
                if ($type == 'app') {
                    return redirect()->route('payment-fail');
                }
    
                Toastr::error('Payment Failed due to amount mismatch');
                return redirect()->route('wallet');
            }
    
            $user = User::find($txn->customer_id);
            if (!$user) {
                error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Error: User not found. Customer ID: {$txn->customer_id}" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
                Toastr::error('Payment Failed: User not found');
                if ($type == 'app') {
                    return redirect()->route('payment-fail');
                }
                return redirect()->route('wallet');
            }
    
            $usd_amount = BackEndHelper::currency_to_usd($amount);
            $new_balance = $user->wallet_balance + $usd_amount;
    
            User::where('id', $user->id)->update(['wallet_balance' => $new_balance]);
    
            WalletTransaction::insert([[
                'user_id' => $user->id,
                'transaction_id' => $ord_txn_id,
                'credit' => $usd_amount,
                'debit' => 0.00,
                'admin_bonus' => 0.00,
                'balance' => $new_balance,
                'transaction_type' => 'add_wallet',
                'reference' => 'ADCB_pay',
                'created_at' => now(),
                'updated_at' => now()
            ]]);
    
            DB::table('adcb_wallet_payment_transactions')
                ->where('transaction_ref', $ord_txn_id)
                ->update([
                    'order_status' => 'confirmed',
                    'transaction_status' => 'Y',
                    'log_details' => 'Payment Success',
                    'updated_at' => now()
                ]);
    
            session()->forget(['temp_wallet_order_id', 'temp_wallet_adcb_amount', 'payment_mode']);
    
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Payment Success. Order ID: {$ord_txn_id}, Credited USD: {$usd_amount}, New Wallet Balance: {$new_balance}" . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
            if ($type == 'app') {
                return redirect()->route('payment-success');
            }
    
            Toastr::success('Payment Success..!');
            return redirect()->route('wallet');
        } catch (\Exception $ex) {
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Error Exception: " . $ex->getMessage() . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
            Toastr::error('Unexpected error occurred. Please contact support.');
            return redirect()->route('wallet');
        }
    }

    
    public function wallet_failure_callback(Request $request)
    {
        try {
            $ord_txn_id = $request->input('adcb_order_id');
            $tracking_id = $ord_txn_id;
            $order_id = $tracking_id;
            $type = $request->input('type') ?? 'web';
    
            // Log start of failure callback
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Failure Callback Triggered. Params: " . json_encode($request->all()) . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
            if (!$ord_txn_id) {
                error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Failure: Missing order ID." . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
                Toastr::error('Payment Failed');
                if ($type == 'app') {
                    return redirect()->route('payment-fail');
                }
                return redirect()->route('wallet');
            }
    
            // Update the transaction status to failed
            DB::table('adcb_wallet_payment_transactions')
                ->where('transaction_ref', $ord_txn_id)
                ->update([
                    'order_status' => 'failed',
                    'log_details' => 'Payment Failure',
                    'transaction_status' => 'N',
                    'updated_at' => now(),
                ]);
    
            // Clear session data
            session()->forget(['temp_wallet_order_id', 'temp_wallet_adcb_amount','payment_mode']);
    
            // Log the update action
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Failure: Order ID {$ord_txn_id} marked as failed." . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
    
            if ($type == 'app') {
                return redirect()->route('payment-fail');
            }
    
            Toastr::error('Payment Failed');
            return redirect()->route('wallet');
        } catch (\Exception $ex) {
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Wallet Failure Callback Exception: " . $ex->getMessage() . PHP_EOL, 3, storage_path('logs/adcbPaymentLog.log'));
            Toastr::error('Unexpected error during payment failure handling.');
            return redirect()->route('wallet');
        }
    }

    
}

