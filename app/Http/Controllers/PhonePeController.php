<?php

namespace App\Http\Controllers;

use App\CPU\CartManager;
use App\CPU\Helpers;
use App\CPU\OrderManager;
use App\Model\Order;
use App\Model\Product;
use App\Model\OrderTransaction;
use App\Model\WalletTransaction;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\URL;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Session;
use App\User;
use App\Model\PhonepePayment;
use App\Model\CartShipping;
use App\Model\Cart;
use App\Model\BusinessSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use App\Model\ShippingType;
use App\CPU\BackEndHelper;
use Illuminate\Support\Facades\File;
use App\Model\CorporateUser;
use App\Model\ShippingAddress;

class PhonePeController extends Controller
{
    // public function createPayment(Request $request)
    // {
    //     try {
    //         $phonepe = Helpers::get_business_settings('phonepe');
    
    //         $merchant_id = $phonepe['phonepe_merchant_id'];
    //         $salt_key = $phonepe['phonepe_salt_key'];
    //         $access_token_url = $phonepe['token_url'];
    //         error_log("[" . date('Y-m-d H:i:s') . "] Payment mode is app. Redirecting to app payment-fail route." . PHP_EOL, 3, 'phonepepelog.txt');
    //         $CREATE_SDK_URL = "https://api-preprod.phonepe.com/apis/pg-sandbox/checkout/v2/sdk/order";
    
    //         // REQUIRED VALUES
    //         $latestOrder = DB::table('phonepe_payments')->orderBy('merchant_transaction_id', 'DESC')->first();
    //         $tid2 = $latestOrder ? ($latestOrder->merchant_transaction_id + 1) : 100000001;
    //         $tid ='MT'.$tid2;
            
    //         $TXN_AMOUNT = (int) ($request->amount * 100); // paise
    //         $redirect_url = route('phonepe.callback');
    //         $order_id = $request->order_id;
    //         $customer_id = auth()->id();
    //         error_log("[" . date('Y-m-d H:i:s') . "] Payment mode is app. Redirecting to app payment-fail route." . PHP_EOL, 3, 'adcbPaymentLog.txt');
    //         /* ------------------------------------------------
    //           STEP 1: GET ACCESS TOKEN
    //         ------------------------------------------------ */
    
    //         $tokenCurl = curl_init();
    //         curl_setopt_array($tokenCurl, [
    //             CURLOPT_URL => $access_token_url,
    //             CURLOPT_RETURNTRANSFER => true,
    //             CURLOPT_POST => true,
    //             CURLOPT_POSTFIELDS => http_build_query([
    //                 'client_id' => $merchant_id,
    //                 'client_secret' => $salt_key,
    //                 'grant_type' => 'client_credentials'
    //             ]),
    //             CURLOPT_HTTPHEADER => [
    //                 'Content-Type: application/x-www-form-urlencoded'
    //             ]
    //         ]);
    
    //         $tokenResponse = curl_exec($tokenCurl);
    
    //         if (curl_errno($tokenCurl)) {
    //             throw new \Exception(curl_error($tokenCurl));
    //         }
    
    //         curl_close($tokenCurl);
    
    //         $tokenData = json_decode($tokenResponse, true);
    
    //         if (!isset($tokenData['access_token'])) {
    //             throw new \Exception('Unable to fetch PhonePe access token');
    //         }
    
    //         $accessToken = $tokenData['access_token'];
    
    //         /* ------------------------------------------------
    //           STEP 2: CREATE SDK ORDER
    //         ------------------------------------------------ */
    
    //         $postData = [
    //             "merchantOrderId" => $tid,
    //             "amount" => $TXN_AMOUNT,
    //             "expireAfter" => 1200,
    //             "metaInfo" => new \stdClass(),
    //             "paymentFlow" => [
    //                 "type" => "PG_CHECKOUT",
    //             ]
    //         ];
    
    //         $payCurl = curl_init();
    //         curl_setopt_array($payCurl, [
    //             CURLOPT_URL => $CREATE_SDK_URL,
    //             CURLOPT_RETURNTRANSFER => true,
    //             CURLOPT_POST => true,
    //             CURLOPT_POSTFIELDS => json_encode($postData),
    //             CURLOPT_HTTPHEADER => [
    //                 'Content-Type: application/json',
    //                 'Authorization: Bearer ' . $accessToken
    //             ]
    //         ]);
    
    //         $response = curl_exec($payCurl);
    
    //         if (curl_errno($payCurl)) {
    //             throw new \Exception(curl_error($payCurl));
    //         }
    
    //         curl_close($payCurl);
    
    //         $responseData = json_decode($response, true);
    
    //         // ✅ FIXED: response is FLAT
    //         if (!isset($responseData['token'])) {
    //             throw new \Exception('PhonePe SDK order creation failed');
    //         }
    
    //         /* ------------------------------------------------
    //           STEP 3: SAVE TO DB
    //         ------------------------------------------------ */
    
    //         DB::table('phonepe_payments')->insert([
    //             'merchant_id' => $merchant_id,
    //             'merchant_transaction_id' => $tid,
    //             'customer_id' => $customer_id,
    //             'order_id' => $responseData['orderId'],
    //             'amount' => $TXN_AMOUNT / 100,
    //             'access_token' => $responseData['token'],
    //             'status' => 'PENDING',
    //             'log_detail' => json_encode($responseData),
    //             'created_at' => now(),
    //             'payment_mode' => 'app'
    //         ]);
    
    //         /* ------------------------------------------------
    //           STEP 4: RETURN DATA TO FLUTTER
    //         ------------------------------------------------ */
    
    //         return response()->json([
    //             'status' => 1,
    //             'message' => 'Payment initiated',
    //             'data' => [
    //                 'merchantTransactionId' => $tid,
    //                 'orderId' => $responseData['orderId'],
    //                 'token' => $responseData['token'],
    //             ]
    //         ]);
    
    //     } catch (\Throwable $e) {
    
    //         \Log::error('PhonePe Create Payment Error', [
    //             'error' => $e->getMessage(),
    //         ]);
    
    //         return response()->json([
    //             'status' => 0,
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }
    // }
    
    //working one 
    // public function createPayment(Request $request)
    // {
    //     try {
    
    //         File::append(
    //             storage_path('logs/phonelog.txt'),
    //             now() . " - PhonePe createPayment API started" . PHP_EOL
    //         );
    
    //         /* ------------------------------------------------
    //           LOAD CONFIG
    //         ------------------------------------------------ */
    
    //         $phonepe = Helpers::get_business_settings('phonepe');
    
    //         $merchant_id = $phonepe['phonepe_merchant_id'];
    //         $salt_key = $phonepe['phonepe_salt_key'];
    //         $access_token_url = $phonepe['token_url'];
    //         $CREATE_SDK_URL = "https://api-preprod.phonepe.com/apis/pg-sandbox/checkout/v2/sdk/order";
    
    //         File::append(
    //             storage_path('logs/phonelog.txt'),
    //             now() . " - Config loaded. Merchant ID: {$merchant_id}" . PHP_EOL
    //         );
    
    //         /* ------------------------------------------------
    //           GENERATE TRANSACTION ID
    //         ------------------------------------------------ */
    
    //         $latestOrder = DB::table('phonepe_payments')
    //             ->orderBy('merchant_transaction_id', 'DESC')
    //             ->first();
    
    //         $tid2 = $latestOrder ? ((int) filter_var($latestOrder->merchant_transaction_id, FILTER_SANITIZE_NUMBER_INT) + 1) : 100000001;
    //         $tid = 'MT' . $tid2;
    
    //         $TXN_AMOUNT = (int) ($request->amount);
    //         $order_id = Order::orderBy('id', 'DESC')->first()->id ?? 100001;
    //         $customer_id = $request->user_id ?? 0;
    
    //         File::append(
    //             storage_path('logs/phonelog.txt'),
    //             now() . " - Transaction generated. TID: {$tid}, Amount: {$TXN_AMOUNT}" . PHP_EOL
    //         );
    
    //         /* ------------------------------------------------
    //           STEP 1: GET ACCESS TOKEN
    //         ------------------------------------------------ */
    
    //         $tokenCurl = curl_init();
    //         curl_setopt_array($tokenCurl, [
    //             CURLOPT_URL => $access_token_url,
    //             CURLOPT_RETURNTRANSFER => true,
    //             CURLOPT_POST => true,
    //             CURLOPT_POSTFIELDS => http_build_query([
    //                 'client_id' => $merchant_id,
    //                 'client_secret' => $salt_key,
    //                 'client_version' => 1,
    //                 'grant_type' => 'client_credentials'
    //             ]),
    //             CURLOPT_HTTPHEADER => [
    //                 'Content-Type: application/x-www-form-urlencoded'
    //             ]
    //         ]);
    
    //         $tokenResponse = curl_exec($tokenCurl);
    
    //         if (curl_errno($tokenCurl)) {
    //             throw new \Exception(curl_error($tokenCurl));
    //         }
    
    //         curl_close($tokenCurl);
    
    //         $tokenData = json_decode($tokenResponse, true);
    
    //         File::append(
    //             storage_path('logs/phonelog.txt'),
    //             now() . " - Access token response: " . json_encode($tokenData) . PHP_EOL
    //         );
    
    //         if (!isset($tokenData['access_token'])) {
    //             throw new \Exception('Unable to fetch PhonePe access token');
    //         }
    
    //         $accessToken = $tokenData['access_token'];
    
    //         /* ------------------------------------------------
    //           STEP 2: CREATE SDK ORDER
    //         ------------------------------------------------ */
    
    //         $postData = [
    //             "merchantOrderId" => $tid,
    //             "amount" => $TXN_AMOUNT,
    //             "expireAfter" => 1200,
    //             "metaInfo" => new \stdClass(),
    //             "paymentFlow" => [
    //                 "type" => "PG_CHECKOUT"
    //             ]
    //         ];
    
    //         File::append(
    //             storage_path('logs/phonelog.txt'),
    //             now() . " - SDK Order Request Payload: " . json_encode($postData) . PHP_EOL
    //         );
    
    //         $payCurl = curl_init();
    //         curl_setopt_array($payCurl, [
    //             CURLOPT_URL => $CREATE_SDK_URL,
    //             CURLOPT_RETURNTRANSFER => true,
    //             CURLOPT_POST => true,
    //             CURLOPT_POSTFIELDS => json_encode($postData),
    //             CURLOPT_HTTPHEADER => [
    //                 'Content-Type: application/json',
    //                 'Authorization: O-Bearer ' . $accessToken
    //             ]
    //         ]);
    
    //         $response = curl_exec($payCurl);
    
    //         if (curl_errno($payCurl)) {
    //             throw new \Exception(curl_error($payCurl));
    //         }
    
    //         curl_close($payCurl);
    
    //         $responseData = json_decode($response, true);
    
    //         File::append(
    //             storage_path('logs/phonelog.txt'),
    //             now() . " - SDK Order Response: " . json_encode($responseData) . PHP_EOL
    //         );
    
    //         if (!isset($responseData['token'])) {
    //             throw new \Exception('PhonePe SDK order creation failed');
    //         }
    
    //         /* ------------------------------------------------
    //           STEP 3: SAVE TO DATABASE
    //         ------------------------------------------------ */
    
    //         DB::table('phonepe_payments')->insert([
    //             'merchant_id' => $merchant_id,
    //             'merchant_transaction_id' => $tid,
    //             'customer_id' => $customer_id,
    //             'order_id' => $responseData['orderId'],
    //             'amount' => $TXN_AMOUNT / 100,
    //             'access_token' => $responseData['token'],
    //             'status' => 'PENDING',
    //             'log_detail' => json_encode($responseData),
    //             'created_at' => now(),
    //             'payment_mode' => 'app'
    //         ]);
    
    //         File::append(
    //             storage_path('logs/phonelog.txt'),
    //             now() . " - Transaction saved in DB. OrderID: {$responseData['orderId']}" . PHP_EOL
    //         );
    
    //         /* ------------------------------------------------
    //           STEP 4: RETURN TO FLUTTER
    //         ------------------------------------------------ */
    
    //         File::append(
    //             storage_path('logs/phonelog.txt'),
    //             now() . " - Returning response to Flutter" . PHP_EOL
    //         );
    
    //         return response()->json([
    //             'status' => 1,
    //             'message' => 'Payment initiated',
    //             'data' => [
    //                 'merchantTransactionId' => $tid,
    //                 'orderId' => $responseData['orderId'],
    //                 'token' => $responseData['token'],
    //             ]
    //         ]);
    
    //     } catch (\Throwable $e) {
    
    //         File::append(
    //             storage_path('logs/phonelog.txt'),
    //             now() . " - ERROR: " . $e->getMessage() . PHP_EOL
    //         );
    
    //         return response()->json([
    //             'status' => 0,
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }
    // }
    
    // public function createPayment(Request $request)
    // {
    //     try {
    
    //         /* ------------------------------------------------
    //           1. VALIDATION
    //         ------------------------------------------------ */
    //         $validator = Validator::make($request->all(), [
    //             'customer_id' => 'required|integer',
    //             'billing_address_id' => 'required|integer',
    //             'amount' => 'required|numeric|min:1'
    //         ]);
    
    //         if ($validator->fails()) {
    //             return response()->json([
    //                 'status' => 0,
    //                 'errors' => Helpers::error_processor($validator)
    //             ], 422);
    //         }
    
    //         File::append(
    //             storage_path('logs/phonelog.txt'),
    //             now() . " - createPayment STARTED" . PHP_EOL
    //         );
    
    //         /* ------------------------------------------------
    //           2. SESSION SETUP
    //         ------------------------------------------------ */
    //         session()->put([
    //             'customer_id' => $request->customer_id,
    //             'order_note' => $request->order_note,
    //             'address_id' => $request->address_id,
    //             'billing_address_id' => $request->billing_address_id,
    //             'coupon_code' => $request->coupon_code,
    //             'coupon_discount' => $request->coupon_discount,
    //             'payment_mode' => 'app',
    //             'order_from' => 'app'
    //         ]);
    
    //         /* ------------------------------------------------
    //           3. CART + COUPON LOGIC (FIXED)
    //         ------------------------------------------------ */
    //         $now = Carbon::now();
    //         $discount = 0;
    //         $sub_total = 0;
    //         $total_discount_on_product = 0;
    
    //         $cart = CartManager::get_cart();
    
    //         if ($cart->count() > 0) {
    //             foreach ($cart as $item) {
    //                 $sub_total += $item['price'] * $item['quantity'];
    //                 $total_discount_on_product += $item['discount'] * $item['quantity'];
    //             }
    
    //             $type_of_d = 'anniversary_discounts';
    
    //             $corporatedata = CorporateUser::join(
    //                     'anniversary_discounts',
    //                     'corporate_users.corporate_id',
    //                     '=',
    //                     'anniversary_discounts.customer_type'
    //                 )
    //                 ->where('corporate_users.customer_id', $request->customer_id)
    //                 ->where('anniversary_discounts.status', 1)
    //                 ->where('anniversary_discounts.start_time', '<=', $now)
    //                 ->where('anniversary_discounts.end_time', '>=', $now)
    //                 ->first();
    
    //             if (!$corporatedata) {
    //                 $type_of_d = 'standard_discount';
    //                 $corporatedata = CorporateUser::join(
    //                         'corporate_coupons',
    //                         'corporate_users.corporate_id',
    //                         '=',
    //                         'corporate_coupons.id'
    //                     )
    //                     ->where('corporate_users.customer_id', $request->customer_id)
    //                     ->where('corporate_coupons.status', 1)
    //                     ->first();
    //             }
    
    //             if ($corporatedata) {
    //                 if ($corporatedata->discount_type === 'percentage') {
    //                     $discount = ($sub_total * $corporatedata->discount_amount) / 100;
    //                 } else {
    //                     $discount = min($corporatedata->discount_amount, $sub_total);
    //                 }
    
    //                 session()->put([
    //                     'coupon_discount' => $discount,
    //                     'coupon_corporate_id' => $corporatedata->corporate_id,
    //                     'coupon_corporate_name' => $corporatedata->corporate_name,
    //                     'coupon_corporate_type' => 'corporate_coupon',
    //                     'coupon_corporate_type_of_d' => $type_of_d
    //                 ]);
    //             }
    //         }
    
    //         /* ------------------------------------------------
    //           4. ADDRESS VALIDATION
    //         ------------------------------------------------ */
    //         $shipping_address = ShippingAddress::where([
    //             'customer_id' => $request->customer_id,
    //             'id' => $request->address_id
    //         ])->first();
    
    //         if (!$shipping_address) {
    //             return response()->json([
    //                 'errors' => ['code' => 'address', 'message' => 'Address Not Found']
    //             ], 403);
    //         }
    
    //         if (
    //             empty($shipping_address->latitude) ||
    //             empty($shipping_address->longitude) ||
    //             $shipping_address->latitude == 0 ||
    //             $shipping_address->longitude == 0
    //         ) {
    //             return response()->json([
    //                 'errors' => ['code' => 'address', 'message' => 'Invalid Address Coordinates']
    //             ], 403);
    //         }
    
    //         /* ------------------------------------------------
    //           5. LOAD PHONEPE CONFIG
    //         ------------------------------------------------ */
    //         $phonepe = Helpers::get_business_settings('phonepe');
    
    //         $merchantId  = $phonepe['phonepe_merchant_id'];
    //         $saltKey    = $phonepe['phonepe_salt_key'];
    //         $tokenUrl   = $phonepe['token_url'];
    //         $sdkUrl     = 'https://api-preprod.phonepe.com/apis/pg-sandbox/checkout/v2/sdk/order';
    
    //         /* ------------------------------------------------
    //           6. GENERATE TRANSACTION ID
    //         ------------------------------------------------ */
    //         $merchantTransactionId = 'MT' . now()->format('YmdHis') . rand(1000, 9999);
    
    //         /* ------------------------------------------------
    //           7. AMOUNT IN PAISE
    //         ------------------------------------------------ */
    //         $amountPaise = (int) round($request->amount);
    
    //         File::append(
    //             storage_path('logs/phonelog.txt'),
    //             now() . " - TXN: {$merchantTransactionId} | Paise: {$amountPaise}" . PHP_EOL
    //         );
    
    //         /* ------------------------------------------------
    //           8. GET ACCESS TOKEN
    //         ------------------------------------------------ */
    //         $tokenCurl = curl_init();
    //         curl_setopt_array($tokenCurl, [
    //             CURLOPT_URL => $tokenUrl,
    //             CURLOPT_RETURNTRANSFER => true,
    //             CURLOPT_POST => true,
    //             CURLOPT_POSTFIELDS => http_build_query([
    //                 'client_id' => $merchantId,
    //                 'client_secret' => $saltKey,
    //                 'client_version' => 1,
    //                 'grant_type' => 'client_credentials'
    //             ]),
    //             CURLOPT_HTTPHEADER => [
    //                 'Content-Type: application/x-www-form-urlencoded'
    //             ],
    //             CURLOPT_TIMEOUT => 30
    //         ]);
    
    //         $tokenResponse = curl_exec($tokenCurl);
    //         if (curl_errno($tokenCurl)) {
    //             throw new \Exception(curl_error($tokenCurl));
    //         }
    //         curl_close($tokenCurl);
    
    //         $tokenData = json_decode($tokenResponse, true);
    
    //         if (empty($tokenData['access_token'])) {
    //             throw new \Exception('PhonePe access token failed');
    //         }
    
    //         /* ------------------------------------------------
    //           9. CREATE SDK ORDER
    //         ------------------------------------------------ */
    //         $payload = [
    //             "merchantOrderId" => $merchantTransactionId,
    //             "amount" => $amountPaise,
    //             "expireAfter" => 1200,
    //             "metaInfo" => new \stdClass(),
    //             "paymentFlow" => ["type" => "PG_CHECKOUT"]
    //         ];
    
    //         $payCurl = curl_init();
    //         curl_setopt_array($payCurl, [
    //             CURLOPT_URL => $sdkUrl,
    //             CURLOPT_RETURNTRANSFER => true,
    //             CURLOPT_POST => true,
    //             CURLOPT_POSTFIELDS => json_encode($payload),
    //             CURLOPT_HTTPHEADER => [
    //                 'Content-Type: application/json',
    //                 'Authorization: O-Bearer ' . $tokenData['access_token']
    //             ],
    //             CURLOPT_TIMEOUT => 30
    //         ]);
    
    //         $orderResponse = curl_exec($payCurl);
    //         if (curl_errno($payCurl)) {
    //             throw new \Exception(curl_error($payCurl));
    //         }
    //         curl_close($payCurl);
    
    //         $orderData = json_decode($orderResponse, true);
    
    //         if (
    //             empty($orderData['success']) ||
    //             empty($orderData['orderId']) ||
    //             empty($orderData['token'])
    //         ) {
    //             throw new \Exception('PhonePe SDK order failed');
    //         }
    
    //         /* ------------------------------------------------
    //           10. SAVE PAYMENT
    //         ------------------------------------------------ */
    //         DB::table('phonepe_payments')->insert([
    //             'merchant_id' => $merchantId,
    //             'merchant_transaction_id' => $merchantTransactionId,
    //             'transaction_id' => $orderData['orderId'] ?? null,
    //             'customer_id' => $request->customer_id,
    //             'order_id' => $orderData['orderId'],
    //             'amount' => $request->amount,
    //             'access_token' => $orderData['token'],
    //             'status' => 'initiated',
    //             'address_id' => $address_id,
    //             'billing_id' => $billing_address_id,
    //             'cart_details' => json_encode(CartManager::get_cart()),
    //             'cart_shipping_details' => json_encode(CartShipping::whereIn('cart_group_id', $cart_group_ids)->get()),
    //             'payment_mode' => 'app',
    //             'log_detail' => json_encode($orderData),
    //             'created_at' => now(),
    //             'coupon_code' =>  session()->has('coupon_code') ? session('coupon_code') : 0
    //         ]);
    
    //         /* ------------------------------------------------
    //           11. RESPONSE TO FLUTTER
    //         ------------------------------------------------ */
    //         return response()->json([
    //             'status' => 1,
    //             'message' => 'Payment initiated',
    //             'data' => [
    //                 'merchantTransactionId' => $merchantTransactionId,
    //                 'orderId' => $orderData['orderId'],
    //                 'token' => $orderData['token']
    //             ]
    //         ]);
    
    //     } catch (\Throwable $e) {
    
    //         File::append(
    //             storage_path('logs/phonelog.txt'),
    //             now() . " - ERROR: " . $e->getMessage() . PHP_EOL
    //         );
    
    //         return response()->json([
    //             'status' => 0,
    //             'message' => $e->getMessage()
    //         ], 500);
    //     }
    // }
    
    public function createPayment(Request $request)
    {
        try {
    
            File::append(
                storage_path('logs/phonelog.txt'),
                now() . " - REQUEST: " . json_encode($request->all()) . PHP_EOL
            );
    
            /* ------------------------------------------------
               1. VALIDATION
            ------------------------------------------------ */
            $validator = Validator::make($request->all(), [
                'customer_id' => 'required|integer',
                'billing_address_id' => 'required|integer',
                'amount' => 'required|numeric|min:1',
                'shipping_cost' => 'required|numeric|min:0'
            ]);
    
            if ($validator->fails()) {
                File::append(
                    storage_path('logs/phonelog.txt'),
                    now() . " - VALIDATION FAILED: " . json_encode($validator->errors()) . PHP_EOL
                );
    
                return response()->json([
                    'status' => 0,
                    'errors' => Helpers::error_processor($validator)
                ], 422);
            }
            
            $shipping_cost = Helpers::get_business_settings('radius_based_delivery_status') == 1 ? $request->shipping_cost : 0;
            /* ------------------------------------------------
               2. SESSION SETUP
            ------------------------------------------------ */
            session()->put([
                'customer_id' => $request->customer_id,
                'order_note' => $request->order_note,
                'address_id' => $request->address_id,
                'billing_address_id' => $request->billing_address_id,
                'coupon_code' => $request->coupon_code,
                'coupon_discount' => $request->coupon_discount,
                'payment_mode' => 'app',
                'order_from' => 'app',
                'radius_based_delivery_charge' => $shipping_cost
            ]);
    
            File::append(
                storage_path('logs/phonelog.txt'),
                now() . " - SESSION SET" . PHP_EOL
            );
    
            /* ------------------------------------------------
               3. ADDRESS VALIDATION
            ------------------------------------------------ */
            $shipping_address = ShippingAddress::where([
                'customer_id' => $request->customer_id,
                'id' => $request->billing_address_id
            ])->first();
    
            if (!$shipping_address) {
                File::append(
                    storage_path('logs/phonelog.txt'),
                    now() . " - ADDRESS NOT FOUND" . PHP_EOL
                );
    
                return response()->json([
                    'status' => 0,
                    'message' => 'Address Not Found'
                ], 403);
            }
            
            
            /* ------------------------------------------------
               3.1 CART SHIPPING (EXPRESS / NORMAL)
            ------------------------------------------------ */
            
            $cart_group_ids = CartManager::get_cart_group_ids();
            $currentTime = Carbon::now()->format('H:i');
            
            foreach ($cart_group_ids as $cartGroupId) {
                
                // Fetch express delivery window
                $express = CartManager::get_express_delivery($cartGroupId);
            
                $express_order_start_time = $express['express_order_start_time'] ?? null;
                $express_order_end_time   = $express['express_order_end_time'] ?? null;
            
                $shipping = CartShipping::where('cart_group_id', $cartGroupId)->first();
            
                if (!$shipping) {
                    $shipping = new CartShipping();
                    $shipping->cart_group_id = $cartGroupId;
                }
            
                // EXPRESS DELIVERY
                if (!empty($request->express_delivery) && $request->express_delivery == 1) {
            
                    $shipping->express_delivery = 1;
                    $shipping->time_slot_id = NULL;
            
                    if (
                        $express_order_start_time &&
                        $express_order_end_time &&
                        $currentTime >= $express_order_start_time &&
                        $currentTime <= $express_order_end_time
                    ) {
                        $shipping->delivery_date = Carbon::today()->format('Y-m-d');
                    } else {
                        $shipping->delivery_date = Carbon::tomorrow()->format('Y-m-d');
                    }
            
                    $shipping->exp_delivery_date = $shipping->delivery_date;
            
                    File::append(
                        storage_path('logs/phonelog.txt'),
                        now() . " - EXPRESS SHIPPING SET | CartGroup: {$cartGroupId} | Date: {$shipping->delivery_date}" . PHP_EOL
                    );
            
                }
                // NORMAL DELIVERY (TIME SLOT)
                else {
            
                    $shipping->express_delivery = 0;
                    $shipping->time_slot_id = $request->time_slot_id ?? null;
            
                    if (!empty($request->delivery_date)) {
                        $shipping->delivery_date = Carbon::parse($request->delivery_date)->format('Y-m-d');
                    }
            
                    File::append(
                        storage_path('logs/phonelog.txt'),
                        now() . " - NORMAL SHIPPING SET | CartGroup: {$cartGroupId} | Slot: {$shipping->time_slot_id}" . PHP_EOL
                    );
                }
            
                $shipping->save();
            }

    
            /* ------------------------------------------------
               4. LOAD PHONEPE CONFIG
            ------------------------------------------------ */
            $phonepe = Helpers::get_business_settings('phonepe');
    
            $merchantId = $phonepe['phonepe_merchant_id'];
            $saltKey   = $phonepe['phonepe_salt_key'];
            $tokenUrl  = $phonepe['token_url'];
            $sdkUrl  = $phonepe['sdk_url'];
            //$sdkUrl    = 'https://api-preprod.phonepe.com/apis/pg-sandbox/checkout/v2/sdk/order';
    
            File::append(
                storage_path('logs/phonelog.txt'),
                now() . " - CONFIG LOADED: {$merchantId}" . PHP_EOL
            );
    
            /* ------------------------------------------------
               5. TRANSACTION ID
            ------------------------------------------------ */
            $merchantTransactionId = 'MT' . now()->format('YmdHis') . rand(1000, 9999);
    
            /* ------------------------------------------------
               6. AMOUNT (PAISE)
            ------------------------------------------------ */
            $amountPaise = (int) round($request->amount * 100);
    
            File::append(
                storage_path('logs/phonelog.txt'),
                now() . " - AMOUNT: {$request->amount} | PAISE: {$amountPaise}" . PHP_EOL
            );
    
            /* ------------------------------------------------
               7. ACCESS TOKEN
            ------------------------------------------------ */
            $tokenCurl = curl_init();
            curl_setopt_array($tokenCurl, [
                CURLOPT_URL => $tokenUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query([
                    'client_id' => $merchantId,
                    'client_secret' => $saltKey,
                    'client_version' => 1,
                    'grant_type' => 'client_credentials'
                ]),
                CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded']
            ]);
    
            $tokenResponse = curl_exec($tokenCurl);
            curl_close($tokenCurl);
    
            File::append(
                storage_path('logs/phonelog.txt'),
                now() . " - TOKEN RESPONSE: {$tokenResponse}" . PHP_EOL
            );
    
            $tokenData = json_decode($tokenResponse, true);
    
            if (empty($tokenData['access_token'])) {
                throw new \Exception('Token generation failed');
            }
    
            /* ------------------------------------------------
               8. CREATE SDK ORDER
            ------------------------------------------------ */
            $payload = [
                "merchantOrderId" => $merchantTransactionId,
                "amount" => $amountPaise,
                "expireAfter" => 1200,
                "metaInfo" => new \stdClass(),
                "paymentFlow" => ["type" => "PG_CHECKOUT"]
            ];
    
            File::append(
                storage_path('logs/phonelog.txt'),
                now() . " - SDK REQUEST: " . json_encode($payload) . PHP_EOL
            );
    
            $payCurl = curl_init();
            curl_setopt_array($payCurl, [
                CURLOPT_URL => $sdkUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: O-Bearer ' . $tokenData['access_token']
                ]
            ]);
    
            $orderResponse = curl_exec($payCurl);
            curl_close($payCurl);
    
            File::append(
                storage_path('logs/phonelog.txt'),
                now() . " - SDK RESPONSE: {$orderResponse}" . PHP_EOL
            );
    
            $orderData = json_decode($orderResponse, true);
    
            if (
                empty($orderData['orderId']) ||
                empty($orderData['token'])
            ) {
                throw new \Exception('SDK order creation failed');
            }
    
            /* ------------------------------------------------
               9. SAVE DB
            ------------------------------------------------ */
            DB::table('phonepe_payments')->insert([
                'merchant_id' => $merchantId,
                'merchant_transaction_id' => str_replace('MT', '', $merchantTransactionId),
                'transaction_id' => $merchantTransactionId,
                'customer_id' => $request->customer_id,
                'order_id' => $orderData['orderId'],
                'amount' => $request->amount,
                'access_token' => $tokenData['access_token'],
                'status' => 'initiated',
                'address_id' => $request->address_id,
                'billing_id' => $request->billing_address_id,
                'cart_details' => json_encode(CartManager::get_cart()),
                'payment_mode' => 'app',
                'log_detail' => json_encode($orderData),
                'created_at' => now(),
                'coupon_code' =>  session()->has('coupon_code') ? session('coupon_code') : 0
            ]);
    
            File::append(
                storage_path('logs/phonelog.txt'),
                now() . " - PAYMENT SAVED" . PHP_EOL
            );
    
            /* ------------------------------------------------
               10. RESPONSE
            ------------------------------------------------ */
            return response()->json([
                'status' => 1,
                'message' => 'Payment initiated',
                'data' => [
                    'merchantTransactionId' => $merchantTransactionId,
                    'orderId' => $orderData['orderId'],
                    'token' => $orderData['token']
                ]
            ]);
    
        } catch (\Throwable $e) {
    
            File::append(
                storage_path('logs/phonelog.txt'),
                now() . " - EXCEPTION: " . $e->getMessage() . PHP_EOL
            );
    
            return response()->json([
                'status' => 0,
                'message' => $e->getMessage()
            ], 500);
        }
    }







    public function callback(Request $request)
    {
        Log::info("PhonePe Callback", $request->all());
        return response()->json(['status' => 'OK']);
    }
    
    
    public function initiate_payment(Request $request)
    {
       
        try {
            $order_id = Order::orderBy('id', 'DESC')->first()->id ?? 100001;
            $discount = session()->get('coupon_discount', 0);
            
            $value = CartManager::cart_grand_total() - $discount;
            $user = Helpers::get_customer();
    
            $tid = 'MT' . random_int(1000000000, 9999999999)+$order_id;
            $TXN_AMOUNT = round($value, 2) * 100;
    
            // App URLs
            $redirect_url = env('APP_URL') . "/phonepe-callback/";
            $call_back_url = $redirect_url;
    
            // PhonePe Settings
            $phonepe = Helpers::get_business_settings('phonepe');
            $salt_key_index = $phonepe['phonepe_salt_key_index'];
            $salt_key = $phonepe['phonepe_salt_key'];
            $merchant_id = $phonepe['phonepe_merchant_id'];
            $phone_version = $phonepe['version'] ?? 'v2';
            $production_url = $phonepe['phonepe_url'];
            $access_token_url = $phonepe['token_url'];
            $order_status_check_url = $phonepe['status_check_url'];
            $production_end_url = $phonepe['phonepe_end_point_url'];
     
            $CUST_ID = $user['id'];
            
            $cart_group_ids = CartManager::get_cart_group_ids();
            //$latestOrder = DB::table('phonepe_payments')->orderBy('merchant_transaction_id', 'DESC')->first();
            //$tid2 = $latestOrder ? ($latestOrder->merchant_transaction_id + 1) : 100000001;
            
            $payment_mode = session()->has('payment_mode') ? 'app' : 'web'; 
            
            $address_id = session('address_id') ? session('address_id') : null;
            $billing_address_id = session('billing_address_id') ? session('billing_address_id') : null;
            //$tid ='MT'.$tid2;
            
            $tid = 'MT' . now()->format('YmdHis') . rand(1000, 9999);
             
            $carts = Cart::whereIn('cart_group_id', $cart_group_ids)->get();
            
            $time_slot_enable = BusinessSetting::where('type', 'delivery_time_slot_restriction')->first('value')->value;
            $area_wise_time_slots = BusinessSetting::where('type', 'area_wise_time_slots')->first('value')->value;
            
            if ($time_slot_enable == 1 && $area_wise_time_slots == 1) {
                $cart_shipping_del_date = CartShipping::where('cart_group_id', $carts->first()->cart_group_id)->first();
                if (!$cart_shipping_del_date || (!$cart_shipping_del_date->delivery_date && $cart_shipping_del_date->express_delivery == 0)) {
                    if (session('payment_mode') === 'app') {
                        error_log("[" . date('Y-m-d H:i:s') . "] Payment mode is app. Redirecting to app payment-fail route." . PHP_EOL, 3, 'adcbPaymentLog.txt');
                        return redirect()->route('payment-fail');
                    }
                    Toastr::info(translate('Select Delivery Date'));
                    return redirect('checkout-payment');
                }
            
                
                if (!$cart_shipping_del_date->time_slot_id && $cart_shipping_del_date->express_delivery == 0) {
                    if (session('payment_mode') === 'app') {
                        error_log("[" . date('Y-m-d H:i:s') . "] Payment mode is app. Redirecting to app payment-fail route." . PHP_EOL, 3, 'adcbPaymentLog.txt');
                        return redirect()->route('payment-fail');
                    }
                    Toastr::info(translate('Select Delivery Time Slot'));
                    return redirect('checkout-payment');
                }
            }
            
            if ($phone_version == 'v1') {
                $accessToken = 'empty';
                $redirect_url = env('APP_URL') . "/phonepe-callback?customer_id={$CUST_ID}&transaction_id={$tid}&access_token={$accessToken}&payment_mode={$payment_mode}";
                $data = json_encode([
                    "merchantId" => $merchant_id,
                    "merchantTransactionId" => $tid,
                    "merchantUserId" => $CUST_ID,
                    "amount" => $TXN_AMOUNT,
                    "redirectUrl" => $redirect_url,
                    "redirectMode" => "POST",
                    "callbackUrl" => $call_back_url,
                    "mobileNumber" => $user->phone ?? '9999999999',
                    "paymentInstrument" => ["type" => "PAY_PAGE"]
                ]);
            
                $base64_encode_data = base64_encode($data);
                $sample = $base64_encode_data . '/pg/v1/pay' . $salt_key;
                $x_verify = hash('sha256', $sample) . '###' . $salt_key_index;
    
                $curl = curl_init();
                curl_setopt_array($curl, [
                    CURLOPT_URL => $production_url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => json_encode(['request' => $base64_encode_data]),
                    CURLOPT_HTTPHEADER => [
                        'Content-Type: application/json',
                        'X-VERIFY: ' . $x_verify
                    ],
                ]);
    
                $response = curl_exec($curl);
                curl_close($curl);
    
                error_log("[" . now() . "] PhonePe v1 Response: $response\n", 3, 'phonepeLog.txt');
               
                $response_data = json_decode($response, true);
                if ($response_data['success'] ?? false) {
                    DB::table('phonepe_payments')->insert([
                        'merchant_id' => $merchant_id,
                        'merchant_transaction_id' => str_replace('MT', '', $tid),
                        'transaction_id' => $response_data['data']['merchantTransactionId'] ?? null,
                        'customer_id' => $CUST_ID,
                        'order_id' => $order_id,
                        'amount' => $TXN_AMOUNT / 100,
                        'access_token' => $accessToken ?? null,
                        'version' => $phone_version,
                        'status' => 'initiated',
                        'address_id' => $address_id,
                        'billing_id' => $billing_address_id,
                        'cart_details' => json_encode(CartManager::get_cart()),
                        'cart_shipping_details' => json_encode(CartShipping::whereIn('cart_group_id', $cart_group_ids)->get()),
                        'log_detail' => json_encode($response_data),
                        'payment_mode' => $payment_mode,
                        'coupon_code' =>  session()->has('coupon_code') ? session('coupon_code') : 0
                    ]);
                    Session::put('p_method', 'phone_pe');
                    Session::put('current_merchant_id', $response_data['data']['merchantId']);
                    Session::put('transaction_id', $response_data['data']['merchantTransactionId']);
    
                    return redirect($response_data['data']['instrumentResponse']['redirectInfo']['url']);
                }
    
                return back()->with('error', 'PhonePe v1 payment initiation failed.');
            } else {
                // v2 Flow: Token Fetch
                
                
                
                
                $tokenCurl = curl_init();
                $postFields = http_build_query([
                    'client_id' => $merchant_id,
                    'client_version' => '1',
                    'client_secret' => $salt_key,
                    'grant_type' => 'client_credentials'
                ]);
    
                curl_setopt_array($tokenCurl, [
                    CURLOPT_URL => $access_token_url,
                    //CURLOPT_URL => 'https://api.phonepe.com/apis/identity-manager/v1/oauth/token',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $postFields,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded']
                ]);
    
                $tokenResponse = curl_exec($tokenCurl);
                curl_close($tokenCurl);
                error_log("[" . now() . "] PhonePe v2 Token Response: $tokenResponse\n", 3, 'phonepeLog.txt');
    
                $tokenData = json_decode($tokenResponse, true);
    
                if (isset($tokenData['access_token'])) {
                    

                    $accessToken = $tokenData['access_token'];
                    $redirect_url = env('APP_URL') . "/phonepe-callback?customer_id={$CUST_ID}&transaction_id={$tid}&payment_mode={$payment_mode}&access_token={$accessToken}";
    
                    $postData = [
                        "merchantOrderId" => $tid,
                        "amount" => $TXN_AMOUNT,
                        "paymentFlow" => [
                            "type" => "PG_CHECKOUT",
                            "message" => "Payment message used for collect requests",
                            "merchantUrls" => ["redirectUrl" => $redirect_url]
                        ]
                    ];
    
                    error_log("[" . now() . "] v2 Payment Request Payload: " . json_encode($postData) . "\n", 3, 'phonepeLog.txt');
    
                    $payCurl = curl_init();
                    curl_setopt_array($payCurl, [
                        CURLOPT_URL => $production_url,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_POST => true,
                        CURLOPT_POSTFIELDS => json_encode($postData),
                        CURLOPT_HTTPHEADER => [
                            'Content-Type: application/json',
                            'Authorization: O-Bearer ' . $accessToken
                        ]
                    ]);
    
                    $response = curl_exec($payCurl);
                    if (curl_errno($payCurl)) {
                        error_log("[" . now() . "] CURL Error: " . curl_error($payCurl) . "\n", 3, 'phonepeLog.txt');
                    }
                    curl_close($payCurl);
    
                    error_log("[" . now() . "] PhonePe v2 Payment Response: $response\n", 3, 'phonepeLog.txt');
    
                    $responseData = json_decode($response, true);
                    if (isset($responseData['redirectUrl'])) {
                        $address_id = session('address_id') ? session('address_id') : null;
                        $billing_address_id = session('billing_address_id') ? session('billing_address_id') : null;
                        
                           
                        DB::table('phonepe_payments')->insert([
                            'merchant_id' => $merchant_id,
                            'merchant_transaction_id' => str_replace('MT', '', $tid),
                            'transaction_id' => $response_data['data']['merchantTransactionId'] ?? null,
                            'customer_id' => $CUST_ID,
                            'order_id' => $order_id,
                            'amount' => $TXN_AMOUNT / 100,
                            'access_token' => $accessToken ?? null,
                            'version' => $phone_version,
                            'status' => 'initiated',
                            'address_id' => $address_id,
                            'billing_id' => $billing_address_id,
                            'cart_details' => json_encode(CartManager::get_cart()),
                            'cart_shipping_details' => json_encode(CartShipping::whereIn('cart_group_id', $cart_group_ids)->get()),
                            'log_detail' => json_encode($responseData),
                            'payment_mode' => $payment_mode,
                            'coupon_code' =>  session()->has('coupon_code') ? session('coupon_code') : 0
                        ]);
                        
                        
                        
                        Session::put('p_method', 'phone_pe');
                        Session::put('current_merchant_id', $tid);
                        Session::put('transaction_id', $responseData['orderId']);
                        Session::put('access_token', $accessToken);
    
                        return redirect()->away($responseData['redirectUrl']);
                    }
    
                    return back()->with('error', 'PhonePe v2 payment failed to generate redirect URL.');
                }
    
                error_log("[" . now() . "] Token fetch failed: $tokenResponse\n", 3, 'phonepeLog.txt');
                return back()->with('error', 'Unable to fetch PhonePe access token.');
            }
        } catch (\Exception $e) {
            error_log("[" . now() . "] Exception in initiate_payment: " . $e->getMessage() . "\n", 3, 'phonepeLog.txt');
            //return $e->getMessage();
            return back()->with('error', 'An unexpected error occurred during payment.');
        }
    }

    
    
    
    
    
    
    
    public function initiate_payment_mobile(Request $request)
    {
        
        $order_id = Order::orderBy('id', 'DESC')->first()->id ?? 100001;
        $discount = session()->has('coupon_discount') ? session('coupon_discount') : 0;
        $value = CartManager::cart_grand_total() - $discount;
        $user = Helpers::get_customer();

        $paramList = array();
        $ORDER_ID = $order_id;
        $CUST_ID = $user['id'];
        $INDUSTRY_TYPE_ID = $request["INDUSTRY_TYPE_ID"];
        $CHANNEL_ID = $request["CHANNEL_ID"];
        $TXN_AMOUNT = round($value, 2);

        $tid='MT'.random_int(100000000000, 999999999999);

        //production
        $salt_key_index=1;
        $salt_key='df964f46-1a12-4771-9ebb-4589f9a2d7e9';
        $merchant_id='PRANACOMMONLINE';
        $production_url='https://api.phonepe.com/apis/hermes/pg/v1/pay';

        //pre-production
        $salt_key_index=1;
        $salt_key='4bca49a4-5e12-4d0b-8273-918b61b14314';
        $merchant_id='PHONEPEPGTEST53';
        $pre_production_url='https://api-preprod.phonepe.com/apis/merchant-simulator/pg/v1/pay';

        $redirect_url=env('APP_URL')."/phonepe-payment-mobile-initial/";//'http://127.0.0.1:8000/payment-success-cancel';

        $call_back_url=env('APP_URL')."/phonepe-payment-mobile-initial/";//'http://127.0.0.1:8000/payment-success-cancel';

        

        $mobileNumber=$user->phone;
        $phonepe=Helpers::get_business_settings('phonepe');
        //production
        $salt_key_index=$phonepe['phonepe_salt_key_index'];
        $salt_key=$phonepe['phonepe_salt_key'];
        $merchant_id=$phonepe['phonepe_merchant_id'];
        $production_url=$phonepe['phonepe_url'];
        $production_end_url=$phonepe['phonepe_end_point_url'];
        $data='{
            "merchantId": "'.$merchant_id.'",
            "merchantTransactionId": "'.$tid.'",
            "merchantUserId": "'.$CUST_ID.'",
            "amount": '.$TXN_AMOUNT.',
            "redirectUrl": "'.$redirect_url.'",
            "redirectMode": "POST",
            "callbackUrl": "'.$redirect_url.'",
            "mobileNumber": "9866968480",
            "paymentInstrument": {
              "type": "PAY_PAGE"
            }
          }';

        $base64_encode_data=base64_encode($data);
        $sample=$base64_encode_data.'/pg/v1/pay'.$salt_key;
        $hash_data=hash('sha256', $sample);
        $x_verify=$hash_data.'###'.$salt_key_index;
        $curl = curl_init();

        curl_setopt_array($curl, array(
        CURLOPT_URL => $production_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS =>'{
            "request":"'.$base64_encode_data.'"
        }',
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json',
            'X-VERIFY: '.$x_verify.''
        ),
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        if($response!=null||$response==''){
            $response_data=json_decode($response, true);
            if($response_data['success']==true){
                $res_code=$response_data['code'];
                $res_mess=$response_data['message'];
                $res_merchant_id=$response_data['data']['merchantId'];
                $res_transaction_id=$response_data['data']['merchantTransactionId'];
                Session()->forget('p_method');
                Session()->forget('transaction_id');
                Session()->put('p_method','phone_pe');
                Session()->put('current_merchant_id',$res_merchant_id);
                Session()->put('transaction_id',$res_transaction_id);
                $res_instr_type=$response_data['data']['instrumentResponse']['type'];
                $res_redirect_url=$response_data['data']['instrumentResponse']['redirectInfo']['url'];
                $res_redirect_method=$response_data['data']['instrumentResponse']['redirectInfo']['method'];
                return redirect($res_redirect_url);
                //return view('web-views.phone-pe-payment-view',compact('res_redirect_url'));
                //('web-views.phone-pe-payment-view',compact('res_redirect_method','res_redirect_url'));
            }
            return response()->json(['status' =>'success','message' =>$response]);
        }
        echo $response;
    }
    
    
    public function phonepe_wallet_recharge(Request $request)
    {
        $TXN_AMOUNT = round(Session()->get('wallet_recharge_amount'))*100;
        $user = Helpers::get_customer();
        $CUST_ID = $user['id'];
        $tid='MT'.random_int(100000000000, 999999999999);

        //production
        $salt_key_index=1;
        $salt_key='df964f46-1a12-4771-9ebb-4589f9a2d7e9';
        $merchant_id='PRANACOMMONLINE';
        $production_url='https://api.phonepe.com/apis/hermes/pg/v1/pay';

        //pre-production
        $salt_key_index=1;
        $salt_key='4bca49a4-5e12-4d0b-8273-918b61b14314';
        $merchant_id='PHONEPEPGTEST53';
        $pre_production_url='https://api-preprod.phonepe.com/apis/merchant-simulator/pg/v1/pay';

        $redirect_url=env('APP_URL')."/phonepe-wallet-rcg-payment-success/";//'http://127.0.0.1:8000/payment-success-cancel';

        $call_back_url=env('APP_URL')."/phonepe-wallet-rcg-payment-success/";//'http://127.0.0.1:8000/payment-success-cancel';

        $mobileNumber=$user->phone;
        $phonepe=Helpers::get_business_settings('phonepe');
        //production
        $salt_key_index=$phonepe['phonepe_salt_key_index'];
        $salt_key=$phonepe['phonepe_salt_key'];
        $merchant_id=$phonepe['phonepe_merchant_id'];
        $production_url=$phonepe['phonepe_url'];
        $production_end_url=$phonepe['phonepe_end_point_url'];
        $data='{
            "merchantId": "'.$merchant_id.'",
            "merchantTransactionId": "'.$tid.'",
            "merchantUserId": "'.$CUST_ID.'",
            "amount": '.$TXN_AMOUNT.',
            "redirectUrl": "'.$redirect_url.'",
            "redirectMode": "POST",
            "callbackUrl": "'.$redirect_url.'",
            "mobileNumber": "9866968480",
            "paymentInstrument": {
              "type": "PAY_PAGE"
            }
          }';

        $base64_encode_data=base64_encode($data);
        $sample=$base64_encode_data.'/pg/v1/pay'.$salt_key;
        $hash_data=hash('sha256', $sample);
        $x_verify=$hash_data.'###'.$salt_key_index;
        $curl = curl_init();

        curl_setopt_array($curl, array(
        CURLOPT_URL => $production_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS =>'{
            "request":"'.$base64_encode_data.'"
        }',
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json',
            'X-VERIFY: '.$x_verify.''
        ),
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        if($response!=null||$response==''){
            $response_data=json_decode($response, true);
            if($response_data['success']==true){
                $res_code=$response_data['code'];
                $res_mess=$response_data['message'];
                $res_merchant_id=$response_data['data']['merchantId'];
                $res_transaction_id=$response_data['data']['merchantTransactionId'];
                Session()->forget('p_method');
                Session()->forget('transaction_id');
                Session()->put('p_method','phone_pe');
                Session()->put('current_merchant_id',$res_merchant_id);
                Session()->put('transaction_id',$res_transaction_id);
                $res_instr_type=$response_data['data']['instrumentResponse']['type'];
                $res_redirect_url=$response_data['data']['instrumentResponse']['redirectInfo']['url'];
                $res_redirect_method=$response_data['data']['instrumentResponse']['redirectInfo']['method'];
                return redirect($res_redirect_url);
                //return view('web-views.phone-pe-payment-view',compact('res_redirect_url'));
                //('web-views.phone-pe-payment-view',compact('res_redirect_method','res_redirect_url'));
            }
            return response()->json(['status' =>'success','message' =>$response]);
        }
        echo $response;
    }
    
    
    public function phone_pay_success(Request $request)
    {
        $phonepe = Helpers::get_business_settings('phonepe');
        $phonepe_version = $phonepe['version'] ?? 'v2';
       
        if ($request->has(['customer_id', 'transaction_id'])) {
            if($request->has(['coupon_code', 'coupon_discount','order_from','shipping_cost'])){
                $shipping_cost = Helpers::get_business_settings('radius_based_delivery_status') == 1 ? $request->shipping_cost : 0;
                session()->put([
                    'customer_id' => $request->customer_id,
                    'order_note' => $request->order_note,
                    'coupon_code' => $request->coupon_code,
                    'coupon_discount' => $request->coupon_discount,
                    'payment_mode' => 'app',
                    'order_from' => $request->order_from,
                    'radius_based_delivery_charge' => $shipping_cost
                ]);
            }
            $currentTime = now();
            $transactionId2 = str_replace('MT', '', $request['transaction_id']);
            
            $tran_data = DB::table('phonepe_payments')
                ->where([
                    'merchant_transaction_id' => $transactionId2,
                    'customer_id' => $request->customer_id
                ])->first();
             
            if (!$tran_data) {
                error_log("[$currentTime] No transaction data found for: $transactionId2\n", 3, 'phonepeLog.txt');
                return $this->handleFailure($tran_data);
            }
            
            $merchantId = $transactionId = $request['transaction_id'];
            $accessToken = $tran_data->access_token;
            
            error_log("[$currentTime] PhonePe Request: merchant_id=$merchantId, transaction_id=$transactionId, access_token=$accessToken\n", 3, 'phonepeLog.txt');
            
            $response = Helpers::check_status_phone_pe_api($merchantId, $transactionId, $accessToken);
            
            error_log("[$currentTime] PhonePe API Raw Response: $response\n", 3, 'phonepeLog.txt');
    
            $data = json_decode($response, true);
    
            if ($phonepe_version == 'v2') {
                return $this->handlePhonePeV2($data, $tran_data, $transactionId2, $request->customer_id, $currentTime);
            } else {
                return $this->handlePhonePeV1($data, $currentTime);
            }
        }
       
        error_log("[" . now() . "] PhonePe payment request missing fields.\n", 3, 'phonepeLog.txt');
        return $this->handleFailure(null);
    }
    
    private function handlePhonePeV2($data, $tran_data, $transactionId2, $customer_id, $currentTime)
    {
        error_log("[$currentTime] PhonePe v2 Decoded Response: " . print_r($data, true) . "\n", 3, 'phonepeLog.txt');
    
        if ($tran_data->status == 'initiated') {
            $state = $data['state'] ?? null;
            if (in_array($state, ['COMPLETED', 'SUCCESS'])) {
                DB::table('phonepe_payments')->where([
                    'merchant_transaction_id' => $transactionId2,
                    'customer_id' => $customer_id
                ])->update(['status' => 'success']);
    
                $this->storeSessionData($tran_data);
                $transactionRef = $data['paymentDetails'][0]['transactionId'] ?? null;
    
                $this->processOrders('phone_pe', 'confirmed', 'paid', $transactionRef, $currentTime);
                $this->clearSessionData();
    
                if ($tran_data->payment_mode == 'app') {
                    return response()->json([
                        'status' => 1,
                        'message' => 'Payment success',
                        'transaction_ref' => $transactionRef
                    ]);
                    //return redirect()->route('payment-success');
                }
    
                Toastr::success('Order placed successfully!');
                return view(VIEW_FILE_NAMES['order_complete']);
            } else {
                DB::table('phonepe_payments')->where([
                    'merchant_transaction_id' => $transactionId2,
                    'customer_id' => $customer_id
                ])->update(['status' => 'failed']);
    
                error_log("[$currentTime] PhonePe v2 payment failed: $state\n", 3, 'phonepeLog.txt');
                return $this->handleFailure($tran_data);
            }
        } elseif ($tran_data->status == 'success') {
            Toastr::success('Payment already received. If you have any queries, please contact us.');
            return redirect('/');
        }
    
        return $this->handleFailure($tran_data);
    }
    
    private function handlePhonePeV1($data, $currentTime)
    {
        error_log("[$currentTime] PhonePe v1 Decoded Response: " . print_r($data, true) . "\n", 3, 'phonepeLog.txt');
    
        $payment_status = $data['success'] ?? false;
        $payment_code = $data['code'] ?? null;
        $transactionRef = $data['data']['transactionId'] ?? null;
    
        if ($payment_status && $payment_code == "PAYMENT_SUCCESS") {
            $this->processOrders('phone_pe', 'confirmed', 'paid', $transactionRef, $currentTime);
            Session()->forget('current_merchant_id');
    
            if (session('payment_mode') === 'app') {
                return redirect()->route('payment-success');
            }
    
            Toastr::success('Order placed successfully!');
            return view(VIEW_FILE_NAMES['order_complete']);
        }
    
        error_log("[$currentTime] PhonePe v1 payment failed: status=$payment_status, code=$payment_code\n", 3, 'phonepeLog.txt');
        return $this->handleFailure(null);
    }
    
    private function storeSessionData($tran_data)
    {
        session()->put('customer_id', $tran_data->customer_id);
        session()->put('address_id', $tran_data->address_id);
        session()->put('billing_address_id', $tran_data->billing_id);
        session()->put('payment_mode', $tran_data->payment_mode);
        session()->put('coupon_code', $tran_data->coupon_code);
    }
    
    private function clearSessionData()
    {
        session()->forget([
            'current_merchant_id',
            'customer_id',
            'address_id',
            'billing_address_id',
            'payment_mode',
            'coupon_code',
            'radius_based_delivery_charge'
        ]);
    }
    
    private function processOrders($payment_method, $order_status, $payment_status, $transactionRef, $currentTime)
    {
        $unique_id = OrderManager::gen_unique_id();
        $cart_group_ids = CartManager::get_cart_group_ids();
        $CartShipping = CartShipping::whereIn('cart_group_id', $cart_group_ids)->get();
    
        foreach ($cart_group_ids as $group_id) {
            $shipping = $CartShipping->firstWhere('cart_group_id', $group_id);
    
            $order_data = [
                'payment_method' => $payment_method,
                'order_status' => $order_status,
                'payment_status' => $payment_status,
                'transaction_ref' => $transactionRef,
                'order_group_id' => $unique_id,
                'cart_group_id' => $group_id,
                'delivery_date' => $shipping->delivery_date ?? null,
                'time_slot_id' => $shipping->time_slot_id ?? null,
                'express_order' => (!isset($shipping->delivery_date) && !isset($shipping->time_slot_id))
                    ? 1
                    : ($shipping['express_delivery'] ?? null),
                'order_from' => session()->get('order_from') ?? 'WEB',
            ];
    
            error_log("[$currentTime] Order before Placed: " . json_encode($order_data) . "\n", 3, 'phonepeLog.txt');
            OrderManager::generate_order($order_data);
        }
    
        CartManager::cart_clean();
    }
    
    private function handleFailure($tran_data)
    {
        if (($tran_data->payment_mode ?? session('payment_mode')) === 'app') {
            return response()->json([
                'status' => 0,
                'message' => 'Payment failed',
                'transaction_ref' => ""
            ]);
            //return redirect()->route('payment-fail');
        }
    
        Toastr::error('Payment failed!');
        return redirect('/');
    }
    
    public function success()
    {
        return response()->json(['message' => 'Payment succeeded'], 200);
    }

    public function fail()
    {
        return response()->json(['message' => 'Payment failed'], 403);
    }
    
    


}
