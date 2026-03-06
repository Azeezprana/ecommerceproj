<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

use App\CPU\CartManager;
use App\CPU\Helpers;
use App\CPU\OrderManager;
use App\CPU\BackEndHelper;

use App\Model\Cart;
use App\Model\Order;
use App\Model\CartShipping;
use App\Model\BusinessSetting;
use App\Model\TimeSlot;

class HDFCOnlineController extends Controller
{
    /* =====================================================
     * INITIATE PAYMENT
     * ===================================================== */
    public function smartHubPayment(Request $request)
    {
        try {
            $mode = session('payment_mode', 'web');

            /* -------------------------------
             | AUTH
             |-------------------------------- */
            $user = Helpers::get_customer();
            if (!$user) {
                return $this->fail('Unauthorized', $mode);
            }

            /* -------------------------------
             | CHECKOUT VALIDATION (ALL HERE)
             |-------------------------------- */
            $validation = $this->validateCheckout($mode);
            if ($validation !== true) {
                return $validation;
            }

            /* -------------------------------
             | COUPON (SESSION)
             |-------------------------------- */
            $coupon_code           = session('coupon_code', null);
            $coupon_type           = session('coupon_type', null);
            $coupon_bearer         = session('coupon_bearer', 'inhouse');
            $coupon_discount       = session('coupon_discount', 0);
            $coupon_corporate_id   = session('coupon_corporate_id', null);
            $coupon_corporate_name = session('coupon_corporate_name', null);

            /* -------------------------------
             | CART & AMOUNT
             |-------------------------------- */
            $cartTotal = CartManager::cart_grand_total() - $coupon_discount;
            $amount    = round(BackEndHelper::usd_to_currency($cartTotal), 2);

            if ($amount <= 0) {
                return $this->fail('Invalid order amount', $mode);
            }

            /* -------------------------------
             | IDS
             |-------------------------------- */
            $orderId    = ((Order::max('id') ?? 100000) + 1) . random_int(100000, 999999);
            $trackingId = 'HDFC' . now()->format('YmdHis') . random_int(100, 999);
            
            /* -------------------------------
             | CART META (IMPORTANT)
             |-------------------------------- */
            $cartItems = CartManager::get_cart();
            
            $noOfItems = count($cartItems);
            
            $productQty = collect($cartItems)->sum('quantity');
            
            $cartDetails = json_encode($cartItems);

            /* -------------------------------
             | STORE TRANSACTION
             |-------------------------------- */
            DB::table('hdfc_payment_transactions')->insert([
                'customer_id'        => $user->id,
                'order_id'           => $orderId,
                'transaction_ref'    => $trackingId,
                'payment_method'     => 'HDFC',
                'order_status'       => 'pending',
                'transaction_status' => 'INIT',
                'order_amount'       => $amount,
                'created_at'         => now(),
                'updated_at'         => now(),
                // ✅ MISSING FIELDS (NOW ADDED)
                'no_of_items'        => $noOfItems,
                'product_qty'        => $productQty,
                'cart_details'       => $cartDetails,
            ]);

            session()->put([
                'transaction_id' => $trackingId,
                'temp_order_id'  => $orderId,
                'p_method'       => 'hdfc',
            ]);

            /* -------------------------------
             | HDFC CONFIG
             |-------------------------------- */
            $hdfc = Helpers::get_business_settings('hdfc_smart_hub');

            $payload = [
                "order_id" => $trackingId,
                "amount" => $amount,
                "customer_id" => (string) $user->id,
                "customer_email" => $user->email,
                "customer_phone" => $user->phone,
                "payment_page_client_id" => "hdfcmaster",
                "action" => "paymentPage",
                "currency" => "INR",
                "return_url" => url('/hdfc/smart-hub/callback'),
                "description" => "Complete your payment",
                "first_name" => trim($user->f_name),
                "last_name" => trim($user->l_name),
            ];

            /* -------------------------------
             | CURL
             |-------------------------------- */
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $hdfc['payment_url'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'version: ' . $hdfc['version'],
                    'x-merchantid: ' . $hdfc['merchant_id'],
                    'x-customerid: ' . $hdfc['customer_id'],
                    'Authorization: Basic ' . base64_encode($hdfc['api_key']),
                ],
            ]);

            $responseBody = curl_exec($curl);
            curl_close($curl);

            $response = json_decode($responseBody, true);

            if (!isset($response['status'], $response['payment_links']['web'])) {
                return $this->fail('Payment initiation failed', $mode);
            }

            /* -------------------------------
             | SUCCESS
             |-------------------------------- */
            // if ($mode === 'app') {
            //     return response()->json([
            //         'success' => true,
            //         'payment_url' => $response['payment_links']['web'],
            //         'transaction_id' => $trackingId,
            //         'gateway' => 'HDFC',
            //         'amount' => $amount,
            //     ]);
            // }

            return redirect($response['payment_links']['web']);

        } catch (\Throwable $e) {
            Log::error($e->getMessage());
            return $this->fail('Something went wrong', session('payment_mode', 'web'));
        }
    }

    /* =====================================================
     * CALLBACK
     * ===================================================== */
    // public function smartHubCallback(Request $request)
    // {
        
    //     Log::channel('hdfc_smarthub')->info('HDFC CALLBACK RECEIVED', [
    //         'request_ip' => $request->ip(),
    //         'headers'    => $request->headers->all(),
    //         'payload'    => $request->all(),
    //         'mode'       => session('payment_mode', 'web'),
    //     ]);
    //     $mode = session('payment_mode', 'web');
    
    //     try {
    //         $trackingId = $request->input('order_id');
    //         if (!$trackingId) {
    //             return $this->fail('Tracking ID missing', $mode);
    //         }
    
    //         $transaction = DB::table('hdfc_payment_transactions')
    //             ->where('transaction_ref', $trackingId)
    //             ->first();
    
    //         if (!$transaction) {
    //             return $this->fail('Transaction not found', $mode);
    //         }
    
    //         /* ==================================================
    //          | 1️⃣ ORDER ALREADY CREATED → EXIT SAFELY
    //          |================================================== */
    //         if ($transaction->order_created == 1) {
    
    //             if ($mode === 'app') {
    //                 return response()->json([
    //                     'success' => true,
    //                     'message' => 'Order already created',
    //                     'transaction_id' => $trackingId,
    //                     'gateway' => 'HDFC',
    //                     'amount' => $transaction->order_amount,
    //                 ]);
    //             }
    
    //             return view(VIEW_FILE_NAMES['order_complete'], [
    //                 'transaction_id' => $trackingId,
    //                 'payment_gateway' => 'HDFC',
    //                 'amount' => $transaction->order_amount,
    //             ]);
    //         }
    
    //         /* ==================================================
    //          | 2️⃣ VERIFY PAYMENT STATUS
    //          |================================================== */
    //         $statusResponse = $this->fetchHdfcStatus($trackingId);
    //         $status = $statusResponse['status'] ?? 'FAILED';
    
    //         DB::table('hdfc_payment_transactions')
    //             ->where('transaction_ref', $trackingId)
    //             ->update([
    //                 'tracking_id' => $trackingId,
    //                 'transaction_status' => $status,
    //                 'order_status' => $status,
    //                 'log_details' => json_encode($statusResponse),
    //                 'updated_at' => now(),
    //             ]);
    
    //         if ($status !== 'CHARGED') {
    //             return $this->paymentFailed($transaction, $mode);
    //         }
    
    //         /* ==================================================
    //          | 3️⃣ CREATE ORDER (ONLY ONCE)
    //          |================================================== */
    //         DB::beginTransaction();
    
    //         try {
    //             $uniqueId = OrderManager::gen_unique_id();
    
    //             $cartShipping = CartShipping::whereIn(
    //                 'cart_group_id',
    //                 CartManager::get_cart_group_ids()
    //             )->get();
    
    //             foreach (CartManager::get_cart_group_ids() as $groupId) {
    
    //                 $shipping = $cartShipping->firstWhere('cart_group_id', $groupId);
    
    //                 OrderManager::generate_order([
    //                     'payment_method' => 'hdfc',
    //                     'order_status' => 'confirmed',
    //                     'payment_status' => 'paid',
    //                     'transaction_ref' => $trackingId,
    //                     'order_group_id' => $uniqueId,
    //                     'cart_group_id' => $groupId,
    //                     'delivery_date' => $shipping?->delivery_date,
    //                     'time_slot_id'  => $shipping?->time_slot_id,
    //                     'express_order' => (!$shipping || (!$shipping->delivery_date && !$shipping->time_slot_id))
    //                         ? 1
    //                         : ($shipping->express_delivery ?? 0),
    //                     'order_from' => session('order_from', 'WEB'),
    //                 ]);
    //             }
    
    //             CartManager::cart_clean();
    
    //             // 🔐 MARK ORDER AS CREATED
    //             DB::table('hdfc_payment_transactions')
    //                 ->where('transaction_ref', $trackingId)
    //                 ->update([
    //                     'order_created' => 1,
    //                 ]);
    
    //             DB::commit();
    
    //         } catch (\Throwable $e) {
    //             DB::rollBack();
    
    //             Log::error('Order generation failed', [
    //                 'transaction_id' => $trackingId,
    //                 'error' => $e->getMessage(),
    //             ]);
    
    //             return $this->orderFailed($transaction, $mode);
    //         }
    
    //         /* ==================================================
    //          | 4️⃣ SUCCESS RESPONSE
    //          |================================================== */
    //         if ($mode === 'app') {
    //             return response()->json([
    //                 'success' => true,
    //                 'message' => 'Order placed successfully',
    //                 'transaction_id' => $trackingId,
    //                 'gateway' => 'HDFC',
    //                 'amount' => $transaction->order_amount,
    //             ]);
    //         }
    
    //         return view(VIEW_FILE_NAMES['order_complete'], [
    //             'transaction_id' => $trackingId,
    //             'payment_gateway' => 'HDFC',
    //             'amount' => $transaction->order_amount,
    //         ]);
    
    //     } catch (\Throwable $e) {
    //         Log::error($e->getMessage());
    //         return $this->fail('Callback error', $mode);
    //     }
    // }
    
    public function smartHubCallback(Request $request)
    {
        $mode = session('payment_mode', 'web');
    
        /* ==================================================
         | STEP 0️⃣ RAW CALLBACK LOG
         |================================================== */
        Log::channel('hdfc_smarthub')->info('STEP 0: CALLBACK RECEIVED', [
            'ip'      => $request->ip(),
            'headers' => $request->headers->all(),
            'payload' => $request->all(),
            'mode'    => $mode,
            'time'    => now()->toDateTimeString(),
        ]);
    
        try {
    
            /* ==================================================
             | STEP 1️⃣ TRACKING ID VALIDATION
             |================================================== */
            $trackingId = $request->input('order_id');
    
            if (!$trackingId) {
                Log::channel('hdfc_smarthub')->warning('STEP 1 FAILED: Tracking ID missing', [
                    'payload' => $request->all(),
                ]);
                return $this->fail('Tracking ID missing', $mode);
            }
    
            Log::channel('hdfc_smarthub')->info('STEP 1: Tracking ID found', [
                'transaction_ref' => $trackingId,
            ]);
    
            /* ==================================================
             | STEP 2️⃣ FETCH TRANSACTION RECORD
             |================================================== */
            $transaction = DB::table('hdfc_payment_transactions')
                ->where('transaction_ref', $trackingId)
                ->first();
    
            if (!$transaction) {
                Log::channel('hdfc_smarthub')->error('STEP 2 FAILED: Transaction not found', [
                    'transaction_ref' => $trackingId,
                ]);
                return $this->fail('Transaction not found', $mode);
            }
    
            Log::channel('hdfc_smarthub')->info('STEP 2: Transaction loaded', [
                'transaction' => $transaction,
            ]);
    
            /* ==================================================
             | STEP 3️⃣ ORDER ALREADY CREATED (IDEMPOTENCY)
             |================================================== */
            if ($transaction->order_created == 1) {
    
                Log::channel('hdfc_smarthub')->info('STEP 3: Order already created – skipping', [
                    'transaction_ref' => $trackingId,
                ]);
    
                if ($mode === 'app') {
                    return response()->json([
                        'success' => true,
                        'message' => 'Order already created',
                        'transaction_id' => $trackingId,
                        'gateway' => 'HDFC',
                        'amount' => $transaction->order_amount,
                    ]);
                }
    
                return view(VIEW_FILE_NAMES['order_complete'], [
                    'transaction_id' => $trackingId,
                    'payment_gateway' => 'HDFC',
                    'amount' => $transaction->order_amount,
                ]);
            }
    
            /* ==================================================
             | STEP 4️⃣ FETCH PAYMENT STATUS FROM HDFC
             |================================================== */
            Log::channel('hdfc_smarthub')->info('STEP 4: Fetching HDFC payment status', [
                'transaction_ref' => $trackingId,
            ]);
    
            $statusResponse = $this->fetchHdfcStatus($trackingId);
            $status = $statusResponse['status'] ?? 'FAILED';
    
            Log::channel('hdfc_smarthub')->info('STEP 4: HDFC status response', [
                'transaction_ref' => $trackingId,
                'status'          => $status,
                'response'        => $statusResponse,
            ]);
    
            /* ==================================================
             | STEP 5️⃣ UPDATE TRANSACTION STATUS
             |================================================== */
            DB::table('hdfc_payment_transactions')
                ->where('transaction_ref', $trackingId)
                ->update([
                    'tracking_id'        => $trackingId,
                    'transaction_status' => $status,
                    'order_status'       => $status,
                    'log_details'        => json_encode($statusResponse),
                    'updated_at'         => now(),
                ]);
    
            Log::channel('hdfc_smarthub')->info('STEP 5: Transaction table updated', [
                'transaction_ref' => $trackingId,
                'status'          => $status,
            ]);
    
            /* ==================================================
             | STEP 6️⃣ PAYMENT FAILED
             |================================================== */
            if ($status !== 'CHARGED') {
    
                Log::channel('hdfc_smarthub')->warning('STEP 6: Payment failed', [
                    'transaction_ref' => $trackingId,
                    'status'          => $status,
                ]);
    
                return $this->paymentFailed($transaction, $mode);
            }
    
            /* ==================================================
             | STEP 7️⃣ CREATE ORDER (DB TRANSACTION)
             |================================================== */
            DB::beginTransaction();
    
            try {
                $uniqueId = OrderManager::gen_unique_id();
    
                Log::channel('hdfc_smarthub')->info('STEP 7: Order generation started', [
                    'order_group_id' => $uniqueId,
                    'transaction_ref' => $trackingId,
                ]);
    
                $cartShipping = CartShipping::whereIn(
                    'cart_group_id',
                    CartManager::get_cart_group_ids()
                )->get();
    
                foreach (CartManager::get_cart_group_ids() as $groupId) {
    
                    $shipping = $cartShipping->firstWhere('cart_group_id', $groupId);
    
                    OrderManager::generate_order([
                        'payment_method'  => 'hdfc',
                        'order_status'    => 'confirmed',
                        'payment_status'  => 'paid',
                        'transaction_ref' => $trackingId,
                        'order_group_id'  => $uniqueId,
                        'cart_group_id'   => $groupId,
                        'delivery_date'   => $shipping?->delivery_date,
                        'time_slot_id'    => $shipping?->time_slot_id,
                        'express_order'   => (!$shipping || (!$shipping->delivery_date && !$shipping->time_slot_id))
                            ? 1
                            : ($shipping->express_delivery ?? 0),
                        'order_from' => session('order_from', 'WEB'),
                    ]);
                }
    
                CartManager::cart_clean();
    
                DB::table('hdfc_payment_transactions')
                    ->where('transaction_ref', $trackingId)
                    ->update(['order_created' => 1]);
    
                DB::commit();
    
                Log::channel('hdfc_smarthub')->info('STEP 7 SUCCESS: Order created', [
                    'transaction_ref' => $trackingId,
                    'order_group_id'  => $uniqueId,
                ]);
    
            } catch (\Throwable $e) {
                DB::rollBack();
    
                Log::channel('hdfc_smarthub')->error('STEP 7 FAILED: Order creation error', [
                    'transaction_ref' => $trackingId,
                    'error'            => $e->getMessage(),
                    'trace'            => $e->getTraceAsString(),
                ]);
    
                return $this->orderFailed($transaction, $mode);
            }
    
            /* ==================================================
             | STEP 8️⃣ FINAL SUCCESS RESPONSE
             |================================================== */
            Log::channel('hdfc_smarthub')->info('STEP 8: Callback completed successfully', [
                'transaction_ref' => $trackingId,
                'amount'          => $transaction->order_amount,
            ]);
    
            if ($mode === 'app') {
                return response()->json([
                    'success' => true,
                    'message' => 'Order placed successfully',
                    'transaction_id' => $trackingId,
                    'gateway' => 'HDFC',
                    'amount' => $transaction->order_amount,
                ]);
            }
    
            return view(VIEW_FILE_NAMES['order_complete'], [
                'transaction_id' => $trackingId,
                'payment_gateway' => 'HDFC',
                'amount' => $transaction->order_amount,
            ]);
    
        } catch (\Throwable $e) {
    
            /* ==================================================
             | STEP 9️⃣ UNHANDLED CALLBACK ERROR
             |================================================== */
            Log::channel('hdfc_smarthub')->critical('STEP 9: CALLBACK CRASH', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
    
            return $this->fail('Callback error', $mode);
        }
    }



    /* =====================================================
     * CHECKOUT VALIDATION (DELIVERY SLOT)
     * ===================================================== */
    private function validateCheckout(string $mode)
    {
        $cartGroupIds = CartManager::get_cart_group_ids();
        $carts = Cart::whereIn('cart_group_id', $cartGroupIds)->get();

        if ($carts->isEmpty()) {
            return $this->fail('Cart is empty', $mode);
        }

        $timeSlotEnable = BusinessSetting::where('type', 'delivery_time_slot_restriction')->value('value');
        $areaWiseSlots  = BusinessSetting::where('type', 'area_wise_time_slots')->value('value');

        if ($timeSlotEnable != 1) {
            return true;
        }

        $shipping = CartShipping::where('cart_group_id', $carts->first()->cart_group_id)->first();

        if (!$shipping || !$shipping->delivery_date) {
            return $this->fail('Select Delivery Date', $mode);
        }

        if (!$shipping->time_slot_id) {
            return $this->fail('Select Delivery Time Slot', $mode);
        }

        $selectedDate = $shipping->delivery_date;
        $currentDate  = Carbon::now()->format('Y-m-d');

        if ($selectedDate < $currentDate) {
            return $this->fail('Selected delivery date is in the past', $mode);
        }

        if ($selectedDate == $currentDate) {
            $slotQuery = TimeSlot::query();
            if ($areaWiseSlots == 0) {
                $slotQuery->whereNull('area');
            }

            $slot = $slotQuery->find($shipping->time_slot_id);
            if (!$slot) {
                return $this->fail('Invalid time slot', $mode);
            }

            $start = Carbon::createFromFormat('H:i:s', $slot->start_time);
            [$h, $m, $s] = explode(':', $slot->cut_off_time ?? '00:00:00');

            $cutoff = $start->copy()
                ->subHours((int)$h)
                ->subMinutes((int)$m)
                ->subSeconds((int)$s);

            if (Carbon::now()->gt($cutoff)) {
                return $this->fail('Selected time slot is no longer available', $mode);
            }
        }

        return true;
    }

    /* =====================================================
     * HDFC STATUS CHECK
     * ===================================================== */
    private function fetchHdfcStatus(string $trackingId): array
    {
        $hdfc = Helpers::get_business_settings('hdfc_smart_hub');

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $hdfc['order_status_url'] . $trackingId,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'version: ' . $hdfc['version'],
                'x-merchantid: ' . $hdfc['merchant_id'],
                'x-customerid: ' . $hdfc['customer_id'],
                'Authorization: Basic ' . base64_encode($hdfc['api_key']),
            ],
        ]);

        $response = curl_exec($curl);
        curl_close($curl);

        return json_decode($response, true) ?? [];
    }

    /* =====================================================
     * FAILURE HANDLERS
     * ===================================================== */
    private function paymentFailed($transaction, string $mode)
    {
        return $this->fail('Payment failed', $mode, $transaction);
    }

    private function orderFailed($transaction, string $mode)
    {
        return $this->fail('Order could not be generated. Refund will be processed.', $mode, $transaction);
    }

    private function fail(string $message, string $mode, $transaction = null)
    {
        if ($mode === 'app') {
            return response()->json([
                'success' => false,
                'message' => $message,
                'transaction_id' => $transaction->transaction_ref ?? null,
                'gateway' => 'HDFC',
                'amount' => $transaction->order_amount ?? null,
            ], 400);
        }

        return view(VIEW_FILE_NAMES['order_failed'], [
            'reason' => $message,
            'transaction_id' => $transaction->transaction_ref ?? null,
            'payment_gateway' => 'HDFC',
            'amount' => $transaction->order_amount ?? null,
        ]);
    }
}
