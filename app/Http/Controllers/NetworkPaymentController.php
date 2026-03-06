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

class NetworkPaymentController extends Controller
{
    private $merchant_key;
    private $access_token_url;
    private $outlet_reference;
    private $hosted_session_key;
    private $cart_details;


    public function __construct()
    {
        $config=\App\CPU\Helpers::get_business_settings('network_international');
        
        $this->hosted_session_key = $config['hosted_session_key'];
        $this->merchant_key = $config['merchant_key'];
        $this->outlet_reference = $config['outlet_reference'];
        $this->access_token_url = ($config['environment'] == 'live') ? 'https://api-gateway.sandbox.ngenius-payments.com/identity/auth/access-token' : 'https://api-gateway.sandbox.ngenius-payments.com/identity/auth/access-token';
    }
    
    public function initiate_payment_page(Request $request)
    {
        $hosted_session_key = $this->hosted_session_key;
        $merchant_key = $this->merchant_key;
        $outlet_reference = $this->outlet_reference;
        
        
        try{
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
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Checkout Cart Request: " . json_encode($carts, true) . PHP_EOL, 3, 'networkPaymentLog.txt');
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Checkout Cart shipping Request: " . json_encode($cart_shipping_, true) . PHP_EOL, 3, 'networkPaymentLog.txt');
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
            $order_id = $latestOrder ? ($latestOrder->transaction_ref + 1) : 10001;
            

           // Cart calculations
            $discount = session()->has('coupon_discount') ? session('coupon_discount') : 0;
            $cart_total = round(BackEndHelper::usd_to_currency(CartManager::cart_grand_total()), 2);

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
            
            $customer_email = $user->email ?? '';
            $currency = Helpers::currency_code();
            
            $cart_total = $cart_total * 100;
            
            return view(VIEW_FILE_NAMES['network_pay'], compact('hosted_session_key', 'merchant_key', 'outlet_reference', 'cart_total', 'customer_email', 'currency'));
        }
        catch (\Exception $ex) {
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Checkout error: " . $ex->getMessage() . PHP_EOL, 3, 'adcbPaymentLog.txt');
            session()->forget(['adcb_order_id', 'temp_order_id']);
            Log::error('ADCB Checkout Error: ' . $ex->getMessage());
            return back()->withErrors($ex->getMessage());
        }
    }
    
    private function getNgeniusAccessToken(?string $basicKey = null): string
    { 
        $apiKey = $basicKey ?: $this->merchant_key;

        if (!$apiKey) {
            throw new \RuntimeException('N-Genius Basic API key not configured on server');
        }
        
        $authHeader = stripos($apiKey, 'Basic ') === 0 ? $apiKey : "Basic {$apiKey}";

        $chauth = curl_init();
        curl_setopt_array($chauth, [
            CURLOPT_URL => $this->access_token_url,
            CURLOPT_HTTPHEADER => [
                "Authorization: {$authHeader}",
                "Content-Type: application/vnd.ni-identity.v1+json"
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(new \stdClass()),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
        ]);

        $authResponse = curl_exec($chauth);
        if ($authResponse === false) {
            $err = curl_error($chauth);
            curl_close($chauth);
            throw new \RuntimeException("Auth request failed: {$err}");
        }
        $status = curl_getinfo($chauth, CURLINFO_HTTP_CODE);
        curl_close($chauth);

        if ($status !== 200) {
            throw new \RuntimeException("Auth failed with HTTP {$status}: {$authResponse}");
        }

        $json = json_decode($authResponse, true);
        if (!isset($json['access_token'])) {
            throw new \RuntimeException('Auth token missing in response');
        }

        return $json['access_token'];
    }
    
    public function createWebSdkOrder(Request $request)
    {
        $data = $request->all();
        if (!isset($data['action']) || !isset($data['amount']) || !isset($data['outletRef']) || !isset($data['apiKey']))
            return response()->json(['error' => 'Missing required data'], 400);

        $action = $data['action'];  
        $amount = $data['amount'];
        $outletRef = $data['outletRef'];
        $apikey = $data['apiKey'];
        $email = $data['email'] ?? 'customer@example.com';
        $sessionId = $data['sessionId'] ?? null;

        // 1. Get Access Token (using the apiKey from request to preserve behavior)
        try {
            $access_token = $this->getNgeniusAccessToken();
        } catch (\Throwable $e) {
            \Log::error('N-Genius token error', ['msg' => $e->getMessage()]);
            return response()->json([
                'error' => 'Failed to get access token',
                'detail' => $e->getMessage(),
            ], 502);
        }

        // 2. (Your future coupon logic spot for AUTH)
        $finalAmount = $amount;
        $discountValue = 0;
        $discountApplied = false;

        // 3. Create Hosted Session Order
        if (!$sessionId) {
            $sessionId = uniqid();
        }

        $postData = [
            'action' => $action,
            'emailAddress' => $email,
            'amount' => ['currencyCode' => $data['currency'], 'value' => $finalAmount]
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api-gateway.sandbox.ngenius-payments.com/transactions/outlets/$outletRef/payment/hosted-session/$sessionId");
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer $access_token",
            "Content-Type: application/vnd.ni-payment.v2+json",
            "Accept: application/vnd.ni-payment.v2+json"
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
        $result = json_decode(curl_exec($ch), true);
        
        curl_close($ch);
        
        if (!isset($result['state']))
            return response()->json(['error' => 'Invalid response from gateway'], 500);

        $result['discountApplied'] = $discountApplied;
        $result['discountAmount'] = $discountValue;
        $result['amountAfterDiscount'] = $finalAmount;
        $result['accessToken'] = $access_token;

        return response()->json($result);
    }

    public function getOrderDetails(Request $request)
    {
        // 1) validate
        $validated = $request->validate([
            'outletRef' => 'required|string',
            'orderRef' => 'required|string',
        ]);

        $outletRef = $validated['outletRef'];
        $orderRef = $validated['orderRef'];

        // 2) Server-side API key
        $apiKey = $this->merchant_key;
        if (!$apiKey) {
            return response()->json(['error' => 'Server API key not configured'], 500);
        }

        // 3) Get access token (server-side)
        try {
            $accessToken = $this->getNgeniusAccessToken();
        } catch (\Throwable $e) {
            \Log::error('N-Genius token error', ['msg' => $e->getMessage()]);
            return response()->json([
                'error' => 'Failed to get access token',
                'detail' => $e->getMessage(),
            ], 502);
        }

        // 4) Retrieve order
        $url = "https://api-gateway.sandbox.ngenius-payments.com/transactions/outlets/{$outletRef}/orders/{$orderRef}";

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer {$accessToken}",
                "Accept: application/vnd.ni-payment.v2+json"
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
        ]);

        $response = curl_exec($ch);
        if ($response === false) {
            $err = curl_error($ch);
            curl_close($ch);
            return response()->json(['error' => 'Order request failed', 'detail' => $err], 502);
        }

        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $json = json_decode($response, true);
        if ($statusCode !== 200) {
            return response()->json([
                'error' => 'Failed to fetch order',
                'status' => $statusCode,
                'body' => $json ?? $response,
            ], 502);
        }

        return response()->json($json, 200);
    }

    private function computeDiscountFromCoupon(string $cardName, int $authValue): array
    {
        $cardName = trim(mb_strtoupper($cardName));
        $today = now()->toDateString();
        $coupon = [];
        
        // $existing_coupon = session()->has('coupon_discount') ? session('coupon_discount') : 0;
        // if($existing_coupon <= 0)
        // {
        //     $coupon = DB::table('coupons')
        //         ->whereRaw('UPPER(title) LIKE ?', ['%' . $cardName . '%'])
        //         ->where('status', 1)
        //         ->where('start_date', '<=', $today)
        //         ->where('expire_date', '>=', $today)
        //         ->where('min_purchase', '<=', $authValue) // adjust if stored in major units
        //         ->first();
    
        //     if (!$coupon) {
        //         return [
        //             'applied' => false,
        //             'discountValue' => 0,
        //             'finalAmount' => $authValue,
        //             'coupon' => null,
        //         ];
        //     }
    
        //     $discountType = $coupon->discount_type; // 'percentage' or 'amount'
        //     $maxDiscount = isset($coupon->max_discount) ? (int) $coupon->max_discount : null; // minor units
        //     $rawDiscount = 0;
    
        //     if ($discountType === 'percentage') {
        //         $rawDiscount = (int) floor(($authValue * (float) $coupon->discount) / 100);
        //     } else { // 'amount'
        //         $rawDiscount = (int) $coupon->discount;
        //     }
    
        //     if ($maxDiscount !== null && $maxDiscount > 0) {
        //         $rawDiscount = min($rawDiscount, $maxDiscount);
        //     }
    
        //     $rawDiscount = max(0, min($rawDiscount, $authValue));
        //     $finalAmount = $authValue - $rawDiscount;
            
        //     $coupon_code = $coupon->code;
        //     $coupon_bearer = $coupon->coupon_bearer;
        //     $coupon_discount = $coupon->discount;
        //     $coupon_type = $coupon->coupon_type;
        //     $seller_id  = $coupon->seller_id;


        //     session()->forget(['coupon_code', 'coupon_bearer', 'coupon_discount', 'coupon_type']);
        //         session()->put([
        //             'coupon_code' => $coupon_code,
        //             'coupon_bearer' => $coupon_bearer,
        //             'coupon_discount' => $coupon_discount,
        //             'coupon_type' => $coupon_type,
        //             'seller_id' => $seller_id
        //         ]);
        // }
        
        $coupon_code = session()->has('coupon_code') ? session('coupon_code') : 0;
        $coupon_type = session()->has('coupon_type') ? session('coupon_type') : null; 
        $coupon_bearer = session()->has('coupon_bearer') ? session('coupon_bearer') : 'inhouse';
        $coupon_discount = session()->has('coupon_discount') ? session('coupon_discount') : 0;
        

        $coupon_code_upper = mb_strtoupper($coupon_code);

        
        if (str_contains($coupon_code_upper, $cardName)) {
            $finalAmount = round(BackEndHelper::usd_to_currency(CartManager::cart_grand_total()) - $coupon_discount, 2) * 100;
             
        } else {
            session()->forget(['coupon_code', 'coupon_bearer', 'coupon_discount', 'coupon_type']);
            $finalAmount = $authValue;
        }

        return [
            'applied' => $coupon_discount > 0,
            'discountValue' => $coupon_discount,
            'finalAmount' => $finalAmount,
            'coupon' => (array) $coupon,
        ];
    }

    public function captureAuthorisedPayment(Request $request)
    {
        $validated = $request->validate([
            'outletRef' => 'required|string',
            'orderRef' => 'required|string',
            'paymentIndex' => 'nullable|integer|min:0',
            'forceAmount' => 'nullable|integer|min:1',
        ]);

        $outletRef = $validated['outletRef'];
        $orderRef = $validated['orderRef'];
        $paymentIndex = $validated['paymentIndex'] ?? null;
        $forceAmount = $validated['forceAmount'] ?? null;

        // 1) Access token (server-side)
        try {
            $accessToken = $this->getNgeniusAccessToken();
        } catch (\Throwable $e) {
            \Log::error('N-Genius token error', ['msg' => $e->getMessage()]);
            return response()->json([
                'error' => 'Failed to get access token',
                'detail' => $e->getMessage(),
            ], 502);
        }

        // 2) Fetch order
        $orderUrl = "https://api-gateway.sandbox.ngenius-payments.com/transactions/outlets/{$outletRef}/orders/{$orderRef}";

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $orderUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer {$accessToken}",
                "Accept: application/vnd.ni-payment.v2+json",
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
        ]);
        $orderRaw = curl_exec($ch);
        if ($orderRaw === false) {
            $err = curl_error($ch);
            curl_close($ch);
            return response()->json(['error' => 'Order request failed', 'detail' => $err], 502);
        }
        $orderStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $order = json_decode($orderRaw, true);
        if ($orderStatus !== 200 || !is_array($order)) {
            return response()->json([
                'error' => 'Failed to fetch order before capture',
                'status' => $orderStatus,
                'body' => $order ?? $orderRaw,
            ], 502);
        }

        $payments = $order['_embedded']['payment'] ?? [];
        if (empty($payments)) {
            return response()->json(['error' => 'No payment entries found on order'], 400);
        }

        // Choose payment
        if ($paymentIndex !== null && isset($payments[$paymentIndex])) {
            $payment = $payments[$paymentIndex];
        } else {
            $payment = collect($payments)->first(function ($p) {
                return in_array($p['state'] ?? '', ['AUTHORISED'], true);
            }) ?? end($payments);
        }

        $paymentRef = $payment['reference'] ?? null;
        if (!$paymentRef) {
            return response()->json(['error' => 'payment reference missing; cannot capture'], 400);
        }

        $authAmount = (int) ($payment['amount']['value'] ?? 0); 
        $currency = (string) ($payment['amount']['currencyCode'] ?? 'AED');
        $cardName = (string) ($payment['paymentMethod']['name'] ?? '');

        if ($authAmount <= 0) {
            return response()->json(['error' => 'Invalid authorised amount on payment'], 400);
        }

        // 3) Capture amount (coupon unless forceAmount provided)
        $discountInfo = [
            'applied' => false,
            'discountValue' => 0,
            'finalAmount' => $authAmount,
            'coupon' => null,
        ];

        
        $coupon_code = session()->has('coupon_code') ? session('coupon_code') : 0;
        $coupon_type = session()->has('coupon_type') ? session('coupon_type') : null; 
        $coupon_bearer = session()->has('coupon_bearer') ? session('coupon_bearer') : 'inhouse';
        $coupon_discount = session()->has('coupon_discount') ? session('coupon_discount') : 0;
        

        if ($coupon_discount > 0 && $coupon_discount !== null ) {
            $discountInfo = $this->computeDiscountFromCoupon($cardName, $authAmount);
            $finalCapture = $discountInfo['finalAmount'];
            
        } else {
            $finalCapture = $authAmount;
        }

        if ($finalCapture <= 0) {
            return response()->json(['error' => 'Calculated capture amount is <= 0'], 400);
        }

        // 4) Capture call
        $captureUrl = "https://api-gateway.sandbox.ngenius-payments.com/transactions/outlets/{$outletRef}/orders/{$orderRef}/payments/{$paymentRef}/captures";
        $captureBody = [
            'amount' => [
                'currencyCode' => $currency,
                'value' => (int) $finalCapture,
            ],
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $captureUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer {$accessToken}",
                "Content-Type: application/vnd.ni-payment.v2+json",
                "Accept: application/vnd.ni-payment.v2+json",
            ],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($captureBody),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
        ]);
        $capRaw = curl_exec($ch);
        if ($capRaw === false) {
            $err = curl_error($ch);
            curl_close($ch);
            return response()->json(['error' => 'Capture request failed', 'detail' => $err], 502);
        }
        $capStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $capJson = json_decode($capRaw, true);

        if ($capStatus !== 201 && $capStatus !== 200) {
            return response()->json([
                'error' => 'Capture failed',
                'status' => $capStatus,
                'requestBody' => $captureBody,
                'responseBody' => $capJson ?? $capRaw,
            ], 502);
        }
        
        $user = Helpers::get_customer();
        
        DB::table('network_transactions')->insert([
            'customer_id'      => $user->id ?? null,
            'payment_status'     => $capJson['state'] ?? 'CAPTURED',
            'order_status'     => 'pending',
            'paymentMethod'    => $payment['paymentMethod']['name'] ?? null,
            'orderRef'         => $orderRef,
            'paymentRef'       => $paymentRef,
            'authorizationCode'=> $payment['authResponse']['authorizationCode'] ?? null,
            'cardNo'           => $payment['paymentMethod']['pan'] ?? null,
            'authorisedValue'  => $authAmount,
            'capturedValue'    => $finalCapture,
            'order_id'         => session()->get('temp_order_id'),
            'address_id'           =>session()->get('address_id'),
            'billing_address_id'   =>session()->get('billing_address_id'),
            'coupon_code'          =>session()->get('coupon_code'),
            'coupon_type'          =>session()->get('coupon_type'),
            'coupon_bearer'        =>session()->get('coupon_bearer'),
            'coupon_discount'      =>session()->get('coupon_discount'),
            'coupon_corporate_id'      =>session()->get('coupon_corporate_id'),
            'coupon_corporate_name'      =>session()->get('coupon_corporate_name'),
            'cart_details'     => json_encode(session()->get('cart_details')),
            'JSON'             => json_encode($capJson),
            'created_at'       => Carbon::now(),
            'updated_at'       => Carbon::now(),
        ]);
        
        return response()->json([
            'message' => 'Capture submitted',
            'orderRef' => $orderRef,
            'paymentRef' => $paymentRef,
            'currency' => $currency,
            'authorisedValue' => $authAmount,
            'discount' => $discountInfo,
            'capturedValue' => (int) $finalCapture,
            'captureResponse' => $capJson,
        ], 200);
        
    }

    public function success_callback(Request $request)
    {
        try {
            error_log("[" . now() . "] NETWORK: success callback started" . PHP_EOL, 3, 'networkPaymentLog.txt');
    
            $ord_txn_id = $request->order_ref;
            error_log("[" . now() . "] NETWORK: Transaction ID: " . ($ord_txn_id ?? 'NULL') . PHP_EOL, 3, 'networkPaymentLog.txt');
    
            if (!$ord_txn_id) {
                error_log("[" . now() . "] NETWORK: Missing transaction ID. Redirecting to payment fail." . PHP_EOL, 3, 'networkPaymentLog.txt');
                return redirect()->route('payment-fail');
            }
            
            $temp_tran_data = DB::table('network_transactions')
                ->where('orderRef', $ord_txn_id)
                ->lockForUpdate()
                ->first();
  
            if (
                !$temp_tran_data ||
                $temp_tran_data->order_status == 'confirmed'
            ) {
                error_log("[" . now() . "] NETWORK: Transaction already handled or not found for $ord_txn_id" . PHP_EOL, 3, 'networkPaymentLog.txt');
    
                return session('payment_mode') == 'app'
                    ? redirect()->route('payment-success')
                    : view(VIEW_FILE_NAMES['order_complete']);
            }
    
            // if ($temp_tran_data->order_status == 'pending') {
            //     error_log("[" . now() . "] NETWORK: Transaction is already being processed for $ord_txn_id" . PHP_EOL, 3, 'networkPaymentLog.txt');
                
            //     if (session()->has('payment_mode') && session('payment_mode') == 'app') {
            //         error_log("[" . date('Y-m-d H:i:s') . "] NETWORK: Redirecting to payment-success route (App)" . PHP_EOL, 3, 'networkPaymentLog.txt');
            //         return redirect()->route('payment-success');
            //     }
            //      return view(VIEW_FILE_NAMES['order_complete']);
            // }
            
            if ($temp_tran_data->is_processing == 1) {
                error_log("[" . now() . "] NETWORK: Transaction is already being processed for $ord_txn_id" . PHP_EOL, 3, 'networkPaymentLog.txt');
                
                if (session()->has('payment_mode') && session('payment_mode') == 'app') {
                    error_log("[" . date('Y-m-d H:i:s') . "] NETWORK: Redirecting to payment-success route (App)" . PHP_EOL, 3, 'networkPaymentLog.txt');
                    return redirect()->route('payment-success');
                }
                 return view(VIEW_FILE_NAMES['order_complete']);
            }
    
            // Mark as processing
            DB::table('network_transactions')
                ->where('orderRef', $ord_txn_id)
                ->update(['is_processing' => 1,'updated_at' => now()]);
                
    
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
    
            error_log("[" . now() . "] NETWORK: Fetched transaction data: " . json_encode($temp_tran_data) . PHP_EOL, 3, 'networkPaymentLog.txt');
    
            $order_ids = [];
            $unique_id = OrderManager::gen_unique_id();
            error_log("[" . now() . "] NETWORK: Generated Order Group ID: $unique_id" . PHP_EOL, 3, 'networkPaymentLog.txt');
    
            $cart_group_ids = CartManager::get_cart_group_ids();
            error_log("[" . now() . "] NETWORK: Cart Group IDs: " . json_encode($cart_group_ids) . PHP_EOL, 3, 'networkPaymentLog.txt');
    
            foreach ($cart_group_ids as $group_id) {
                error_log("[" . now() . "] NETWORK: Processing Cart Group ID: $group_id" . PHP_EOL, 3, 'networkPaymentLog.txt');
    
                $cart = Cart::where('cart_group_id', $group_id)->first();
                session()->put('self_shipping_type', isset($cart->self_shipping_type) ? $cart->self_shipping_type : 'delivery');
    
                $CartShipping = CartShipping::where('cart_group_id', $group_id)->first();
                error_log("[" . now() . "] NETWORK: Shipping Data for Group $group_id: " . json_encode($CartShipping) . PHP_EOL, 3, 'networkPaymentLog.txt');
    
                $data = [
                    'payment_method'    => 'network',
                    'order_status'      => 'confirmed',
                    'payment_status'    => 'paid',
                    'transaction_ref'   => 'network_' . $ord_txn_id,
                    'order_group_id'    => $unique_id,
                    'cart_group_id'     => $group_id,
                    'order_from'        => session()->get('order_from', 'web'),
                    'delivery_date'     => $CartShipping['delivery_date'] ?? null,
                    'time_slot_id'      => $CartShipping['time_slot_id'] ?? null,
                ];
    
                error_log("[" . now() . "] NETWORK: Creating Order with data: " . json_encode($data) . PHP_EOL, 3, 'networkPaymentLog.txt');
    
                $order_id = OrderManager::generate_order($data);
                $order_ids[] = $order_id;
    
                error_log("[" . now() . "] NETWORK: Order Created - ID: $order_id for Group: $group_id" . PHP_EOL, 3, 'networkPaymentLog.txt');
            }
    
            // Final update to mark success
            DB::table('network_transactions')
                ->where('orderRef', $ord_txn_id)
                ->update([
                    'order_status'      => 'confirmed',
                    'updated_at'        => now(),
                    'order_created'     => 1,
                    'is_processing'     => 0,
                ]);
    
            error_log("[" . now() . "] NETWORK: Transaction marked as confirmed for $ord_txn_id" . PHP_EOL, 3, 'networkPaymentLog.txt');
            error_log("[" . now() . "] NETWORK: Orders Created: " . json_encode($order_ids) . PHP_EOL, 3, 'networkPaymentLog.txt');
    
            CartManager::cart_clean();
            error_log("[" . now() . "] NETWORK: Cart cleaned" . PHP_EOL, 3, 'networkPaymentLog.txt');
            
             if (session()->has('payment_mode') && session('payment_mode') == 'app') {
                error_log("[" . date('Y-m-d H:i:s') . "] NETWORK: Redirecting to payment-success route (App)" . PHP_EOL, 3, 'networkPaymentLog.txt');
                return redirect()->route('payment-success');
            }
             return view(VIEW_FILE_NAMES['order_complete']);

        } catch (\Exception $ex) {
            error_log("[" . now() . "] NETWORK: Exception: " . $ex->getMessage() . PHP_EOL, 3, 'networkPaymentLog.txt');
    
            if (!empty($ord_txn_id)) {
                DB::table('network_transactions')
                    ->where('orderRef', $ord_txn_id)
                    ->update(['updated_at' => now()]);
            }
    
            return redirect()->route('home');
        }
    }
}

