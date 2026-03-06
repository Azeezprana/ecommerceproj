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
use App\Model\MagnatiPaymentTransaction;
use App\Model\Cart;
use App\CPU\BackEndHelper;
use App\Model\ShippingAddress;
use App\Model\CartShipping;
use App\Model\WalletTransaction;
use App\User;

class MagnatiController extends Controller
{
    public function createCheckout(Request $request)
    {
        try {
            $user = Helpers::get_customer();
            $address_id = session('address_id') ?? null;
            $billing_address_id = session('billing_address_id') ?? null;
    
            $address = ShippingAddress::find($address_id);
    
            $orderUID = 100000 + Order::count() + 1;
            if (Order::find($orderUID)) {
                $orderUID = Order::orderBy('id', 'DESC')->first()->id + 1;
            }
            
            $latestOrder = DB::table('magnati_payment_transactions')->orderBy('transaction_ref', 'DESC')->first();
            $t_id = $latestOrder ? ($latestOrder->transaction_ref + 1) : 1;
    
            $discount = session()->get('coupon_discount', 0);
            $cart_total = BackEndHelper::usd_to_currency(CartManager::cart_grand_total()) - $discount;
            $cart_count = Cart::where('customer_id', $user->id)->count();
            $productQty = DB::table('carts')->where('customer_id', $user->id)->sum('quantity');
            $cart_group_ids = CartManager::get_cart_group_ids();
            $cart_shipping_data = [];
    
            foreach ($cart_group_ids as $group_id) {
                $CartShipping = CartShipping::where('cart_group_id', $group_id)->first();
                $cart_shipping_data[] = $CartShipping;
            }
    
            $timestamp = now();
            
            $clientRequestId = uniqid('magnati_', true);
    
            $cartDetails = CartManager::get_cart();
            
            $insertData = [
                'customer_id'        => $user->id ?? null,
                'order_id'           => $orderUID,
                'store_id'           => '811676300198',
                'timeStamp'          => $timestamp,
                'session_id'         => $clientRequestId,
                'payment_method'     => 'magnati',
                'transaction_ref'    => $t_id,
                'order_status'       => 'pending',
                'log_details'        => '',
                'order_amount'       => $cart_total,
                'transaction_status' => 'N',
                'created_at'         => now(),
                'updated_at'         => now(),
                'no_of_items'        => $cart_count,
                'product_qty'        => $productQty,
                'cart_details'       => json_encode($cartDetails),
                'cart_shipping_details' => json_encode($cart_shipping_data),
                'address_id'         => $address_id,
                'billing_address_id' => $billing_address_id,
            ];
    
            DB::table('magnati_payment_transactions')->insert($insertData);
    
            // Log insert data
            error_log("[" . now() . "] Magnati Checkout DB Insert: " . json_encode($insertData) . PHP_EOL, 3, 'magnatiPaymentLog.txt');
    
            $config = Helpers::get_business_settings('magnati');
    
            if ($config && $config['status'] == 1) {
                $merchant_id = $config['merchant_id'];
                $username = $config['username'];
                $password = $config['password'];
                $checkout_url = $config['checkout_url'];
    
                $company_name = Str::limit(Helpers::get_business_settings('company_name'), 41, '');
                $company_web_logo = Helpers::get_business_settings('company_web_logo');
                $company_url = env('APP_URL');
                
                $requestBody = [
                    "apiOperation" => "INITIATE_CHECKOUT",
                    "interaction" => [
                        "operation" => "PURCHASE",
                        "merchant" => [
                            "name" => $company_name,
                            "logo" => asset("storage/app/public/company") . "/" . $company_web_logo,
                            "url" => $company_url
                        ],
                        "displayControl" => [
                            "billingAddress" => "READ_ONLY"
                        ],
                        "returnUrl" => env('APP_URL') . '/magnati/sucess-callback?order_id=' . $orderUID.'&transaction_id='.$t_id,
                        "cancelUrl" => env('APP_URL') . '/magnati/failure-callback?order_id=' . $orderUID.'&transaction_id='.$t_id,
                    ],
                    "billing" => [
                        "address" => [
                            "city" => $address ? ($address->city ?? "" ):'',
                            "country" => $address ? 'USA' : '',
                            "stateProvinceCode" => "NY",
                            "street" => $address ? ($address->address_type ?? "").' '.($address->address ?? "") : ''
                        ]
                    ],
                    "order" => [
                        "amount" => number_format($cart_total, 2, '.', ''),
                        "currency" => "AED",
                        "id" => "MAG" . $t_id,
                        "description" => "MAGNATI"
                    ]
                ];
    
                // Log request body
                error_log("[" . now() . "] Magnati Checkout Body Request: " . json_encode($requestBody) . PHP_EOL, 3, 'magnatiPaymentLog.txt');
    
                $curl = curl_init();
                curl_setopt_array($curl, array(
                    CURLOPT_URL => $checkout_url, // Use from config
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 30,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => json_encode($requestBody),
                    CURLOPT_HTTPHEADER => array(
                        'Content-Type: application/json',
                        'Authorization: Basic ' . base64_encode("$username:$password")
                    ),
                ));
    
                $response = curl_exec($curl);
                $error = curl_error($curl);
    
                curl_close($curl);
    
                if ($error) {
                    error_log("[" . now() . "] cURL Error: " . $error . PHP_EOL, 3, 'magnatiPaymentLog.txt');
                    return response()->json(['error' => 'Payment gateway error.'], 500);
                }
    
                // Log API response
                error_log("[" . now() . "] Magnati Checkout Response: " . $response . PHP_EOL, 3, 'magnatiPaymentLog.txt');
                
                $responseData = json_decode($response, true);

                if (isset($responseData['result']) && $responseData['result'] == 'SUCCESS' && isset($responseData['session']['id'])) {
                    
                    $sessionId = $responseData['session']['id'];
                    $successIndicator = $responseData['successIndicator'] ?? null;
                
                    // Store these values in DB
                    DB::table('magnati_payment_transactions')
                    ->where('transaction_ref', $t_id)
                    ->update([
                        'session_id'         => $sessionId,
                        'updated_at'         => now()
                    ]);
                    return view(VIEW_FILE_NAMES['magnati_payment'], compact('sessionId'));
                }
            } else {
                if (session()->get('payment_mode') == 'app') {
                    return redirect()->route('payment-failure');
                }
                return back();
            }
        } catch (\Exception $e) {
            error_log("[" . now() . "] Exception: " . $e->getMessage() . PHP_EOL, 3, 'magnatiPaymentLog.txt');
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    
    public function success_callback(Request $request)
    {
        $callback = 'success callback started';
        error_log("[" . now() . "] MAGNATI: $callback" . PHP_EOL, 3, 'magnatiPaymentLog.txt');
    
        $transactionId = $request->input('transaction_id');
        $orderId = $request->input('order_id');
    
        if (empty($orderId) || empty($transactionId)) {
            error_log("[" . now() . "] MAGNATI: Order ID or Transaction ID missing. Redirecting to payment fail page." . PHP_EOL, 3, 'magnatiPaymentLog.txt');
            return redirect()->route('payment-fail');
        }
    
        $tempTranData = DB::table('magnati_payment_transactions')
            ->where('transaction_ref', $transactionId)
            ->first();
        if($tempTranData->order_status =='confirmed'){
            error_log("[" . now() . "] MAGNATI: order transaction data found for transaction_ref: $transactionId" . PHP_EOL, 3, 'magnatiPaymentLog.txt');
            return view(VIEW_FILE_NAMES['order_complete']);
        }
        if (!$tempTranData) {
            error_log("[" . now() . "] MAGNATI: No transaction data found for tempTranData: $tempTranData" . PHP_EOL, 3, 'magnatiPaymentLog.txt');
            return redirect()->route('payment-fail');
        }
    
        // Store session data
        session()->put('customer_id', $tempTranData->customer_id);
        session()->put('address_id', $tempTranData->address_id);
        session()->put('billing_address_id', $tempTranData->billing_address_id);
        session()->put('self_shipping_type', 'delivery');
    
        $orderIds = [];
        $uniqueId = OrderManager::gen_unique_id();
        error_log("[" . now() . "] MAGNATI: Unique Order Group ID generated: $uniqueId" . PHP_EOL, 3, 'magnatiPaymentLog.txt');
    
        $cartGroupIds = CartManager::get_cart_group_ids();
        error_log("[" . now() . "] MAGNATI: Cart Group IDs: " . json_encode($cartGroupIds) . PHP_EOL, 3, 'magnatiPaymentLog.txt');
    
        foreach ($cartGroupIds as $groupId) {
            error_log("[" . now() . "] MAGNATI: Processing Group ID: $groupId" . PHP_EOL, 3, 'magnatiPaymentLog.txt');
    
            $cart = Cart::where('cart_group_id', $groupId)->first();
            $cartShipping = CartShipping::where('cart_group_id', $groupId)->first();
    
            error_log("[" . now() . "] MAGNATI: Cart Shipping for Group $groupId: " . json_encode($cartShipping) . PHP_EOL, 3, 'magnatiPaymentLog.txt');
    
            $orderData = [
                'payment_method' => 'magnati',
                'order_status' => 'confirmed',
                'payment_status' => 'paid',
                'transaction_ref' => 'MAG_' . $transactionId,
                'order_group_id' => $uniqueId,
                'cart_group_id' => $groupId,
                'order_from' => session()->get('order_from', 'web'),
                'delivery_date' => $cartShipping->delivery_date ?? null,
                'time_slot_id' => $cartShipping->time_slot_id ?? null,
            ];
    
            error_log("[" . now() . "] MAGNATI: Order Data for Group $groupId: " . json_encode($orderData) . PHP_EOL, 3, 'magnatiPaymentLog.txt');
    
            $orderId = OrderManager::generate_order($orderData);
            error_log("[" . now() . "] MAGNATI: Order Created - ID: $orderId for Group ID: $groupId" . PHP_EOL, 3, 'magnatiPaymentLog.txt');
    
            $orderIds[] = $orderId;
        }
    
        // Update transaction table
        $updateResult = DB::table('magnati_payment_transactions')
            ->where('transaction_ref', $transactionId)
            ->update([
                'order_status' => 'confirmed',
                'transaction_status' => 'Y',
                'updated_at' => now(),
                'log_details' => 'Payment Success'
            ]);
    
        error_log("[" . now() . "] MAGNATI: Transaction updated for transaction_ref: $transactionId. Update status: " . ($updateResult ? 'SUCCESS' : 'FAIL') . PHP_EOL, 3, 'magnatiPaymentLog.txt');
        error_log("[" . now() . "] MAGNATI: Final Order IDs: " . json_encode($orderIds) . PHP_EOL, 3, 'magnatiPaymentLog.txt');
    
        // Clear the cart
        CartManager::cart_clean();
        error_log("[" . now() . "] MAGNATI: Cart cleaned." . PHP_EOL, 3, 'magnatiPaymentLog.txt');
    
        // Redirect based on platform
        if (session('payment_mode') === 'app') {
            error_log("[" . now() . "] MAGNATI: Redirecting to payment-success route (App)" . PHP_EOL, 3, 'magnatiPaymentLog.txt');
            return redirect()->route('payment-success');
        }
    
        error_log("[" . now() . "] MAGNATI: Showing order complete view (Web)" . PHP_EOL, 3, 'magnatiPaymentLog.txt');
        return view(VIEW_FILE_NAMES['order_complete']);
    }

    
    public function failure_callback(Request $request)
    {
        $callback = 'failure callback';
        error_log("[" . date('Y-m-d H:i:s') . "] MAGNATI Checkout response: " . $callback . PHP_EOL, 3, 'magnatiPaymentLog.txt');
    
        if(!$request['order_id']&&!$request['transaction_id']){
            error_log("[" . date('Y-m-d H:i:s') . "] Order transaction ID missing. Redirecting to payment fail page." . PHP_EOL, 3, 'magnatiPaymentLog.txt');
            if (session('payment_mode') === 'app') {
                return redirect()->route('payment-fail');
            }
            return redirect()->route('payment-fail');
        }
        
        DB::table('magnati_payment_transactions')
            ->where('transaction_ref', $request['transaction_id'])
            ->update([
                'order_status' => 'failed',
                'log_details' => 'Payment Failure',
                'transaction_status' => 'N',
                'updated_at' => now(),
        ]);
    
        if (auth('customer')->check()) {
            error_log("[" . date('Y-m-d H:i:s') . "] Customer is authenticated. Redirecting to homepage with error toast." . PHP_EOL, 3, 'magnatiPaymentLog.txt');
            Toastr::error('Payment failed.');
            return redirect('/');
        }
    
        if (session('payment_mode') === 'app') {
            error_log("[" . date('Y-m-d H:i:s') . "] Payment mode is app. Redirecting to app payment-fail route." . PHP_EOL, 3, 'magnatiPaymentLog.txt');
            return redirect()->route('payment-fail');
        }
    
        error_log("[" . date('Y-m-d H:i:s') . "] Payment failed fallback response for unknown case." . PHP_EOL, 3, 'magnatiPaymentLog.txt');
        return response()->json(['message' => 'Payment failed'], 403);
    }

}