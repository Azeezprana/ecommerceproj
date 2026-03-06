<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

use App\User;
use App\CPU\CartManager;
use App\CPU\Helpers;
use App\CPU\BackEndHelper;

use App\Model\BusinessSetting;
use App\Model\Cart;
use App\Model\TimeSlot;
use App\Model\ShippingAddress;
use App\Model\Branch;
use App\Model\DeliveryCharge;
use App\Model\Order;
use App\Model\Coupon;
use App\Model\CorporateUser;

use Carbon\Carbon;

class CheckoutController extends Controller
{
    // public function checkout_api(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'user_id'               => 'required|integer',
    //         'shipping_address_id'   => 'nullable|integer',
    //         'coupon_code'           => 'nullable|string',
    //         'express_delivery'      => 'nullable|integer|in:0,1',
    //         'delivery_type'         => 'nullable|string',
    //         'shipping_method_id'    => 'nullable|integer',
    //         'branch_id'             => 'nullable|integer',
    //         'language_type'         => 'nullable|string',
    //         'time_slot_id'          => 'nullable|integer',
    //         'delivery_date'         => 'nullable|date',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status'  => 0,
    //             'message' => $validator->errors()->first(),
    //         ], 422);
    //     }

    //     $user = User::find($request->user_id);
    //     if (!$user) {
    //         return response()->json([
    //             'status'  => 0,
    //             'message' => 'User not found',
    //         ], 404);
    //     }

    //     // (Optional) persist for CartManager context
    //     session()->put('customer_id', $user->id);

    //     $cart_group_ids = CartManager::get_cart_group_ids();
    //     if (empty($cart_group_ids)) {
    //         return response()->json([
    //             'status'  => 0,
    //             'message' => 'No cart data available',
    //         ], 400);
    //     }

    //     // ---------- Settings ----------
    //     $free_shipping_limit_cost = CartManager::get_free_delivery_order_amount()
    //         ?? (Helpers::get_business_settings('free_delivery_order_amount') ?? 0);

    //     $express = CartManager::get_express_delivery();
      

    //     $settings = [
    //         'shipping_method'                 => Helpers::get_business_settings('shipping_method'),
    //         'cart_shipping_method'            => Helpers::get_business_settings('cart_shipping_method'),
    //         'free_shipping_limit_cost'        => $free_shipping_limit_cost,
    //         'radius_based_delivery_status'    => Helpers::get_business_settings('radius_based_delivery_status'),
    //         'time_slot_enable'                => optional(BusinessSetting::where('type','delivery_time_slot_restriction')->first())->value,
    //         'area_wise_time_slots'            => optional(BusinessSetting::where('type','area_wise_time_slots')->first())->value,
    //         'minimum_order_amount'            => optional(BusinessSetting::where('type','minimum_order_amount')->first())->value ?? 0,
    //         'express_delivery'                => $express['express_delivery'] ?? 0,
    //         'express_order_start_time'        => $express['express_order_start_time'] ?? '00:00',
    //         'express_order_end_time'          => $express['express_order_end_time'] ?? '23:59',
    //         'platform_fee'                    => CartManager::get_platform_charges() ?? 0,
    //     ];

    //     $now = Carbon::now();

    //     // ---------- Express Delivery Window ----------
    //     $currentTime     = $now->format('H:i');
    //     $isExpressWindow = $currentTime >= $settings['express_order_start_time']
    //         && $currentTime <= $settings['express_order_end_time'];

    //     if (intval($request->express_delivery) === 1) {
    //         if (intval($settings['express_delivery']) !== 1 || !$isExpressWindow) {
    //             return response()->json([
    //                 'status'  => 0,
    //                 'message' => 'Express delivery is not available at this time.',
    //             ], 400);
    //         }
    //     }

    //     // ---------- Time Slot Validation (only when enabled and NOT express) ----------
    //     if (
    //         intval($settings['time_slot_enable']) === 1 &&
    //         intval($settings['area_wise_time_slots']) === 0 &&
    //         intval($request->express_delivery) !== 1 && $request->has('delivery_date') && $request->has('time_slot_id')
    //     ) {
    //         if (!$request->delivery_date) {
    //             return response()->json(['status' => 0, 'message' => 'Please select delivery date.'], 400);
    //         }
    //         if (!$request->time_slot_id) {
    //             return response()->json(['status' => 0, 'message' => 'Please select delivery time slot.'], 400);
    //         }

    //         $timeSlot = TimeSlot::find($request->time_slot_id);
    //         if (!$timeSlot) {
    //             return response()->json(['status' => 0, 'message' => 'Invalid time slot selected.'], 400);
    //         }

    //         $selectedDate = Carbon::parse($request->delivery_date)->format('Y-m-d');
    //         $currentDate  = $now->format('Y-m-d');

    //         if ($selectedDate < $currentDate) {
    //             return response()->json(['status' => 0, 'message' => 'Selected delivery date is in the past.'], 400);
    //         }

    //         // Same-day cutoff validation
    //         if ($selectedDate === $currentDate && $timeSlot->start_time) {
    //             $slotStart = Carbon::createFromFormat('H:i:s', $timeSlot->start_time);
    //             $cutRaw    = trim($timeSlot->cut_off_time ?? '00:00:00');
    //             [$cutH, $cutM, $cutS] = array_map('intval', explode(':', $cutRaw));

    //             $cutoffTime = $slotStart->copy()->subHours($cutH)->subMinutes($cutM)->subSeconds($cutS);
    //             if ($now->gt($cutoffTime)) {
    //                 return response()->json([
    //                     'status'  => 0,
    //                     'message' => 'This time slot is no longer available. Please choose another slot.',
    //                 ], 400);
    //             }
    //         }
    //     }

    //     // ---------- Cart totals (item, discount, tax) ----------
    //     $cartLines = CartManager::get_cart();
    //     if ($cartLines->count() === 0) {
    //         return response()->json(['status' => 0, 'message' => 'Cart is empty.'], 400);
    //     }

    //     $item_price        = 0.0; // sum of price * qty
    //     $tax               = 0.0; // when tax_model == exclude
    //     $product_discount  = 0.0;

    //     foreach ($cartLines as $line) {
    //         $lineTotal    = ($line['price'] ?? 0) * ($line['quantity'] ?? 0);
    //         $item_price  += $lineTotal;
    //         if (($line['tax_model'] ?? 'exclude') === 'exclude') {
    //             $tax += ($line['tax'] ?? 0) * ($line['quantity'] ?? 0);
    //         }
    //         $product_discount += ($line['discount'] ?? 0) * ($line['quantity'] ?? 0);
    //     }

    //     $sub_after_discount = $item_price - $product_discount; // before tax & shipping
    //     $sub_after_discount_converted = BackEndHelper::usd_to_currency($sub_after_discount);

    //     // ---------- Minimum Order ----------
    //     if (floatval($settings['minimum_order_amount']) > floatval($sub_after_discount_converted)) {
    //         return response()->json([
    //             'status'  => 0,
    //             'message' => 'Minimum order amount is ' . $settings['minimum_order_amount'],
    //         ], 400);
    //     }

    //     // ---------- Shipping (radius-based) ----------
    //     $shippingCalc = self::based_on_shipping_charges($request);
    //     if (!$shippingCalc['ok']) {
    //         if ($shippingCalc['code'] === 'limit_crossed') {
    //             return response()->json([
    //                 'status'  => 0,
    //                 'message' => 'Address is out of service range..!',
    //             ], 403);
    //         }
    //         return response()->json([
    //             'status'  => 0,
    //             'message' => $shippingCalc['message'] ?? 'Unable to calculate shipping.',
    //         ], 400);
    //     }
    //     // $shipping_fee = $request->has('shipping_method_id')
    //     //     ? CartManager::get_shipping_cost()
    //     //     : ($shippingCalc['delivery_charge'] ?? 0);
        
    //     $shipping_fee = CartManager::get_shipping_cost();

    //     // ---------- Unified Discount Flow (Option C) ----------
    //     // Priority: coupon_code (if provided) → else anniversary → else corporate
    //     $discountInfo = $this->applyDiscounts($request, $user->id, $sub_after_discount);

    //     $platform_fee   = floatval($settings['platform_fee']);
    //     $coupon_discount = $discountInfo['discount_value'] ?? 0.0;

    //     // ---------- Final amount ----------
    //     // amount = (items - product_discount + tax + shipping + platform) - (applied discount)
    //     $amount = max(0, ($sub_after_discount + $tax + $shipping_fee + $platform_fee) - $coupon_discount);
    //     session()->forget('customer_id');
    //     // return response()->json([
    //     //     'status'  => 1,
    //     //     'message' => 'Checkout validation successful',
    //     //     'data'    => [
    //     //         'delivery_date'     => $request->delivery_date,
    //     //         'time_slot_id'      => $request->time_slot_id,
    //     //         'express_delivery'  => intval($request->express_delivery) === 1 ? 1 : 0,

    //     //         'item_price'        => round($item_price, 2),
    //     //         'product_discount'  => round($product_discount, 2),
    //     //         'tax'               => round($tax, 2),
    //     //         'shipping_fee'      => round($shipping_fee, 2),
    //     //         'platform_fee'      => round($platform_fee, 2),

    //     //         // Discount details
    //     //         'applied_discount_type'  => $discountInfo['type']  ?? null, // coupon | anniversary_discount | corporate_coupon | null
    //     //         'applied_discount_title' => $discountInfo['title'] ?? null,
    //     //         'applied_discount_code'  => $discountInfo['code']  ?? null,
    //     //         'coupon_discount'        => round($coupon_discount, 2),

    //     //         'amount'            => round($amount, 2),
    //     //     ],
    //     // ]);
    //     $html = view('checkout_summary_template', [
    //         'delivery_date'     => $request->delivery_date,
    //         'time_slot_id'      => $request->time_slot_id,
    //         'express'           => intval($request->express_delivery) === 1 ? 'Yes' : 'No',
    //         'item_price'        => round($item_price, 2),
    //         'product_discount'  => round($product_discount, 2),
    //         'tax'               => round($tax, 2),
    //         'shipping_fee'      => round($shipping_fee, 2),
    //         'platform_fee'      => round($platform_fee, 2),
    //         'discount_title'    => $discountInfo['title'] ?? 'No Discount',
    //         'coupon_discount'   => round($coupon_discount, 2),
    //         'amount'            => round($amount, 2),
    //     ])->render();

    // }
    
    public function checkout_api(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id'               => 'required|integer',
            'shipping_address_id'   => 'nullable|integer',
            'coupon_code'           => 'nullable|string',
            'express_delivery'      => 'nullable|integer|in:0,1',
            'delivery_type'         => 'nullable|string',
            'shipping_method_id'    => 'nullable|integer',
            'branch_id'             => 'nullable|integer',
            'language_type'         => 'nullable|string',
            'time_slot_id'          => 'nullable|integer',
            'delivery_date'         => 'nullable|date',
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'status'  => 0,
                'message' => $validator->errors()->first(),
            ], 422);
        }
    
        $user = User::find($request->user_id);
        if (!$user) {
            return response()->json([
                'status'  => 0,
                'message' => 'User not found',
            ], 404);
        }
    
        session()->put('customer_id', $user->id);
    
        $cart_group_ids = CartManager::get_cart_group_ids();
        if (empty($cart_group_ids)) {
            return response()->json([
                'status'  => 0,
                'message' => 'No cart data available',
            ], 400);
        }
    
        // ---------- Settings ----------
        $free_shipping_limit_cost = CartManager::get_free_delivery_order_amount()
            ?? (Helpers::get_business_settings('free_delivery_order_amount') ?? 0);
    
        $express = CartManager::get_express_delivery();
    
        $settings = [
            'shipping_method'                 => Helpers::get_business_settings('shipping_method'),
            'cart_shipping_method'            => Helpers::get_business_settings('cart_shipping_method'),
            'free_shipping_limit_cost'        => $free_shipping_limit_cost,
            'radius_based_delivery_status'    => Helpers::get_business_settings('radius_based_delivery_status'),
            'time_slot_enable'                => optional(BusinessSetting::where('type','delivery_time_slot_restriction')->first())->value,
            'area_wise_time_slots'            => optional(BusinessSetting::where('type','area_wise_time_slots')->first())->value,
            'minimum_order_amount'            => optional(BusinessSetting::where('type','minimum_order_amount')->first())->value ?? 0,
            'express_delivery'                => $express['express_delivery'] ?? 0,
            'express_order_start_time'        => $express['express_order_start_time'] ?? '00:00',
            'express_order_end_time'          => $express['express_order_end_time'] ?? '23:59',
            'platform_fee'                    => CartManager::get_platform_charges() ?? 0,
        ];
    
        $now = Carbon::now();
    
        // ---------- Express Delivery Window ----------
        $currentTime     = $now->format('H:i');
        $isExpressWindow = $currentTime >= $settings['express_order_start_time']
            && $currentTime <= $settings['express_order_end_time'];
    
        if (intval($request->express_delivery) === 1) {
            if (intval($settings['express_delivery']) !== 1 || !$isExpressWindow) {
                return response()->json([
                    'status'  => 0,
                    'message' => 'Express delivery is not available at this time.',
                ], 400);
            }
        }
    
        // ---------- Time Slot Validation ----------
        if (
            intval($settings['time_slot_enable']) === 1 &&
            intval($settings['area_wise_time_slots']) === 0 &&
            intval($request->express_delivery) !== 1 &&
            $request->has('delivery_date') &&
            $request->has('time_slot_id')
        ) {
            if (!$request->delivery_date) {
                return response()->json(['status' => 0, 'message' => 'Please select delivery date.'], 400);
            }
            if (!$request->time_slot_id) {
                return response()->json(['status' => 0, 'message' => 'Please select delivery time slot.'], 400);
            }
    
            $timeSlot = TimeSlot::find($request->time_slot_id);
            if (!$timeSlot) {
                return response()->json(['status' => 0, 'message' => 'Invalid time slot selected.'], 400);
            }
    
            $selectedDate = Carbon::parse($request->delivery_date)->format('Y-m-d');
            $currentDate  = $now->format('Y-m-d');
    
            if ($selectedDate < $currentDate) {
                return response()->json(['status' => 0, 'message' => 'Selected delivery date is in the past.'], 400);
            }
    
            // Same-day cutoff validation
            if ($selectedDate === $currentDate && $timeSlot->start_time) {
                $slotStart = Carbon::createFromFormat('H:i:s', $timeSlot->start_time);
                $cutRaw    = trim($timeSlot->cut_off_time ?? '00:00:00');
                [$cutH, $cutM, $cutS] = array_map('intval', explode(':', $cutRaw));
    
                $cutoffTime = $slotStart->copy()->subHours($cutH)->subMinutes($cutM)->subSeconds($cutS);
                if ($now->gt($cutoffTime)) {
                    return response()->json([
                        'status'  => 0,
                        'message' => 'This time slot is no longer available. Please choose another slot.',
                    ], 400);
                }
            }
        }
    
        // ---------- Cart totals ----------
        $cartLines = CartManager::get_cart();
        if ($cartLines->count() === 0) {
            return response()->json(['status' => 0, 'message' => 'Cart is empty.'], 400);
        }
    
        $item_price        = 0.0;
        $tax               = 0.0;
        $product_discount  = 0.0;
    
        foreach ($cartLines as $line) {
            $lineTotal    = ($line['price'] ?? 0) * ($line['quantity'] ?? 0);
            $item_price  += $lineTotal;
    
            if (($line['tax_model'] ?? 'exclude') === 'exclude') {
                $tax += ($line['tax'] ?? 0) * ($line['quantity'] ?? 0);
            }
    
            $product_discount += ($line['discount'] ?? 0) * ($line['quantity'] ?? 0);
        }
    
        $sub_after_discount = $item_price - $product_discount;
        $sub_after_discount_converted = BackEndHelper::usd_to_currency($sub_after_discount);
    
        if (floatval($settings['minimum_order_amount']) > floatval($sub_after_discount_converted)) {
            return response()->json([
                'status'  => 0,
                'message' => 'Minimum order amount is ' . $settings['minimum_order_amount'],
            ], 400);
        }
    
        // ---------- Shipping ----------
        $shippingCalc = self::based_on_shipping_charges($request);
    
        if (!$shippingCalc['ok']) {
            if ($shippingCalc['code'] === 'limit_crossed') {
                return response()->json([
                    'status'  => 0,
                    'message' => 'Address is out of service range..!',
                ], 403);
            }
    
            return response()->json([
                'status'  => 0,
                'message' => $shippingCalc['message'] ?? 'Unable to calculate shipping.',
            ], 400);
        }
    
        // ✔ Correct logic: if user selected shipping method → override cost
        $shipping_fee = $request->has('shipping_method_id')
            ? CartManager::get_shipping_cost()
            : ($shippingCalc['delivery_charge'] ?? 0);
    
        // ---------- Discount Flow ----------
        $discountInfo     = $this->applyDiscounts($request, $user->id, $sub_after_discount);
        $coupon_discount  = $discountInfo['discount_value'] ?? 0;
        $platform_fee     = floatval($settings['platform_fee']);
    
        // ---------- Final amount ----------
        $amount = max(
            0,
            ($sub_after_discount + $tax + $shipping_fee + $platform_fee) - $coupon_discount
        );
    
        session()->forget('customer_id');
    
        $timeSlotTitle = '';
        if ($request->time_slot_id) {
            $slot = \App\Model\TimeSlot::find($request->time_slot_id);
            $timeSlotTitle = $slot ? $slot->start_time . ' - ' . $slot->end_time : 'N/A';
        }
        
        $express = intval($request->express_delivery)==1 ? 'Yes' : 'No';
        
        $html = "
        <div style='
            font-family:Arial, sans-serif;
            background:#f4f6f8;
            padding:10px;
        '>
            <div style='
                max-width:600px;
                margin:auto;
                background:#fff;
                border-radius:12px;
                box-shadow:0 2px 10px rgba(0,0,0,0.08);
                padding:20px;
            '>
                <h2 style='margin-bottom:20px; color:#222; font-size:24px;'>Checkout Summary</h2>
        
                <div style='font-size:16px;'>
                    <p><strong>Delivery Date:</strong> ".($request->delivery_date ?? '--')."</p>";
        
        if ($request->time_slot_id) {
            $html .= "<p><strong>Time Slot:</strong> {$timeSlotTitle}</p>";
        }
        
        $html = "
            <div style='font-family:Arial, sans-serif; padding:10px; background:#f4f6f6;'>
            
                <div style='
                    max-width:600px;
                    margin:auto;
                    background:#fff;
                    border-radius:10px;
                    overflow:hidden;
                    box-shadow:0 2px 8px rgba(0,0,0,0.05);
                '>
            
                    <!-- Header -->
                    <div style='
                        background:#eef5f1;
                        padding:15px;
                        text-align:center;
                        font-size:22px;
                        font-weight:700;
                        color:#000;
                    '>
                        Order Summary
                    </div>
            
                    <!-- Body -->
                    <div style='padding:18px;'>
            
                        <table style='width:100%; font-size:16px; line-height:28px;'>
                            <tr>
                                <td>Sub Total :</td>
                                <td style='text-align:right; font-weight:600;'>
                                    ".\App\CPU\Helpers::currency_converter($item_price)."
                                </td>
                            </tr>
            
                            <tr>
                                <td>Platform Fee</td>
                                <td style='text-align:right;'>
                                    ".\App\CPU\Helpers::currency_converter($platform_fee)."
                                </td>
                            </tr>
            
                            <tr>
                                <td>Shipping Fee:</td>
                                <td style='text-align:right;'>
                                    ".\App\CPU\Helpers::currency_converter($shipping_fee)."
                                </td>
                            </tr>
            
                            <tr>
                                <td>Discount:</td>
                                <td style='text-align:right; color:#16a34a;'>
                                    - ".\App\CPU\Helpers::currency_converter($product_discount)."
                                </td>
                            </tr>
            
                            <tr>
                                <td>Coupon & Voucher</td>
                                <td style='text-align:right; color:#16a34a;'>
                                    - ".\App\CPU\Helpers::currency_converter($coupon_discount)."
                                </td>
                            </tr>
                        </table>
            
                        <hr style='border:0; border-top:1px solid #ddd; margin:15px 0;'>
            
                        <!-- Total -->
                        <table style='width:100%; font-size:18px; font-weight:700;'>
                            <tr>
                                <td>Total Payable:</td>
                                <td style='text-align:right; color:#000;'>
                                    ".\App\CPU\Helpers::currency_converter($amount)."
                                </td>
                            </tr>
                        </table>
            
                    </div>
                </div>
            
            </div>
            ";
            
        // return $html;
        
        return response()->json([
            'status'  => 1,
            'message' => 'Checkout validation successful',
        
            'data'    => [
                'delivery_date'        => $request->delivery_date,
                'time_slot_id'         => $request->time_slot_id,
                'express_delivery'     => intval($request->express_delivery),
        
                'item_price'           => round($item_price, 2),
                'product_discount'     => round($product_discount, 2),
                'tax'                  => round($tax, 2),
                'shipping_fee'         => round($shipping_fee, 2),
                'platform_fee'         => round($platform_fee, 2),
        
                'applied_discount_type'  => $discountInfo['type']  ?? null,
                'applied_discount_title' => $discountInfo['title'] ?? null,
                'applied_discount_code'  => $discountInfo['code']  ?? null,
                'coupon_discount'        => round($coupon_discount, 2),
        
                'amount'               => round($amount, 2),
            ],
        
            // 👇 API HTML
            'html_summary' => $html
        ]);
    }


    /**
     * Calculate shipping charges based on radius/coverage.
     * Returns:
     *   ['ok' => true, 'delivery_charge' => float]
     *   ['ok' => false, 'code' => 'limit_crossed'|'error', 'message' => string]
     */
    public static function based_on_shipping_charges(Request $request): array
    {
        try {
            if (!$request->has('shipping_address_id') || empty($request->shipping_address_id)) {
                // No address => assume pickup or zero (depending on your flow). Here we default 0.
                session()->put('radius_based_delivery_charge', 0);
                return ['ok' => true, 'delivery_charge' => 0.0];
            }

            $branch_id = $request->has('branch_id') ? intval($request->branch_id) : 1;
            $shipping  = ShippingAddress::find($request->shipping_address_id);
            if (!$shipping) {
                return ['ok' => false, 'code' => 'error', 'message' => 'Invalid shipping address.'];
            }

            $latitude  = $shipping->latitude;
            $longitude = $shipping->longitude;

            $branch = Branch::find($branch_id);
            if (!$branch) {
                return ['ok' => false, 'code' => 'error', 'message' => 'Invalid branch.'];
            }

            $coverage_area = $branch->coverage ?? (Helpers::get_business_settings('coverage_area') ?? 0);
            $lat = $branch->latitude;
            $lng = $branch->longitude;

            $cart = CartManager::get_cart();
            $distance = Helpers::calculateDistance($latitude, $longitude, $lat, $lng);

            if ($distance >= $coverage_area) {
                return ['ok' => false, 'code' => 'limit_crossed', 'message' => 'Out of coverage.'];
            }

            // Compute delivery charge only for delivery (not self_pickup) and only if radius based is ON
            $delivery_charge = 0.0;
            if (
                $cart->count() > 0 &&
                ($cart->first()->self_shipping_type ?? '') !== 'self_pickup' &&
                intval(Helpers::get_business_settings('radius_based_delivery_status')) === 1
            ) {
                // free shipping threshold (group-aware if supported)
                $free_shipping_limit_cost = CartManager::get_free_delivery_order_amount($cart->first()->cart_group_id ?? null);
                if (empty($free_shipping_limit_cost)) {
                    $free_shipping_limit_cost = Helpers::get_business_settings('free_delivery_order_amount') ?? 0;
                }

                $grand_total     = CartManager::cart_grand_total_without_shipping_cost();
                $coupon_discount = session('coupon_discount', 0);
                $total_amount    = BackEndHelper::usd_to_currency($grand_total - $coupon_discount);

                if (floatval($total_amount) < floatval($free_shipping_limit_cost)) {
                    $delivery_mgmt = Helpers::get_business_settings('delivery_management');

                    if (isset($delivery_mgmt['status']) && intval($delivery_mgmt['status']) === 1) {
                        // linear per-km
                        $min_shipping_charge = $delivery_mgmt['min_shipping_charge'] ?? 0;
                        $shipping_per_km     = $delivery_mgmt['shipping_per_km'] ?? 1; // avoid div/0
                        $charge_per_km       = $shipping_per_km > 0 ? ($min_shipping_charge / $shipping_per_km) : 0;
                        $delivery_charge     = $charge_per_km * $distance;

                    } elseif (isset($delivery_mgmt['status']) && intval($delivery_mgmt['status']) === 2) {
                        // slab based
                        $deliveryChargeSlab = DeliveryCharge::active()
                            ->where('from_kms', '<=', $distance)
                            ->where('to_kms', '>=', $distance)
                            ->first();

                        if (!$deliveryChargeSlab) {
                            $deliveryChargeSlab = DeliveryCharge::active()->orderByDesc('to_kms')->first();
                        }
                        $delivery_charge = $deliveryChargeSlab ? floatval($deliveryChargeSlab->delivery_charge) : 0.0;

                    } else {
                        // flat
                        $delivery_charge = floatval(Helpers::get_business_settings('delivery_charge') ?? 0);
                    }
                } else {
                    $delivery_charge = 0.0; // free shipping
                }
            }

            session()->put('radius_based_delivery_charge', $delivery_charge);
            return ['ok' => true, 'delivery_charge' => round($delivery_charge, 2)];

        } catch (\Exception $ex) {
            return ['ok' => false, 'code' => 'error', 'message' => $ex->getMessage()];
        }
    }

    /**
     * Unified discount applier (Option C).
     * Priority:
     *   1) If request has coupon_code -> apply normal coupon
     *   2) Else try anniversary discount
     *   3) Else try corporate coupon
     * Returns array:
     *   [
     *     'discount_value' => float,
     *     'type' => 'coupon'|'anniversary_discount'|'corporate_coupon'|null,
     *     'title' => string|null,
     *     'code' => string|null
     *   ]
     */
    private function applyDiscounts(Request $request, int $userId, float $baseAmount): array
    {
        // Reset previous discount session values to avoid double-discount
        session()->forget([
            'coupon_discount',
            'coupon_code',
            'coupon_type',
            'coupon_corporate_id',
            'coupon_corporate_name',
            'coupon_corporate_type',
            'coupon_corporate_type_of_d',
        ]);

        $now = Carbon::now();

        // 1) NORMAL COUPON PROVIDED
        if (!empty($request->coupon_code)) {
            $coupon = Coupon::where('code', $request->coupon_code)
                ->where('status', 1)
                ->whereDate('start_date', '<=', $now->toDateString())
                ->whereDate('expire_date', '>=', $now->toDateString())
                ->first();

            if (!$coupon) {
                // Invalid coupon; return 0 discount but tell caller that it was not applied
                return [
                    'discount_value' => 0.0,
                    'type'  => null,
                    'title' => null,
                    'code'  => null,
                ];
            }

            // Optional usage constraints
            // If your schema supports "once per customer"
            if (isset($coupon->coupon_type) && $coupon->coupon_type === 'once') {
                $alreadyUsed = Order::where('customer_id', $userId)
                    ->where('coupon_code', $coupon->code)
                    ->exists();
                if ($alreadyUsed) {
                    return [
                        'discount_value' => 0.0,
                        'type'  => null,
                        'title' => null,
                        'code'  => null,
                    ];
                }
            }

            // min purchase
            if (isset($coupon->min_purchase) && floatval($baseAmount) < floatval($coupon->min_purchase)) {
                return [
                    'discount_value' => 0.0,
                    'type'  => null,
                    'title' => null,
                    'code'  => null,
                ];
            }

            // compute discount
            if ($coupon->discount_type === 'percentage') {
                $discount = ($baseAmount * floatval($coupon->discount)) / 100;
                if (isset($coupon->max_discount) && $coupon->max_discount > 0) {
                    $discount = min($discount, floatval($coupon->max_discount));
                }
            } else {
                $discount = min(floatval($coupon->discount), $baseAmount);
            }

            session()->put('coupon_discount', $discount);
            session()->put('coupon_code', $coupon->code);
            session()->put('coupon_type', 'coupon');

            return [
                'discount_value' => round($discount, 2),
                'type'  => 'coupon',
                'title' => 'Coupon Discount',
                'code'  => $coupon->code,
            ];
        }

        // 2) ANNIVERSARY DISCOUNT (if any)
        $corporatedata = CorporateUser::join(
                'anniversary_discounts',
                'corporate_users.corporate_id',
                '=',
                'anniversary_discounts.customer_type'
            )
            ->where('corporate_users.customer_id', $userId)
            ->where('anniversary_discounts.status', 1)
            ->whereRaw('? BETWEEN anniversary_discounts.start_time AND anniversary_discounts.end_time', [$now])
            ->select('anniversary_discounts.discount_type', 'anniversary_discounts.discount_amount', 'corporate_users.corporate_id', 'corporate_users.corporate_name')
            ->first();

        if ($corporatedata) {
            if ($corporatedata->discount_type == 'percentage') {
                $discount = ($baseAmount * floatval($corporatedata->discount_amount)) / 100;
            } else {
                $discount = min(floatval($corporatedata->discount_amount), $baseAmount);
            }

            session()->put('coupon_discount', $discount);
            session()->put('coupon_corporate_id', $corporatedata->corporate_id);
            session()->put('coupon_corporate_name', $corporatedata->corporate_name);
            session()->put('coupon_corporate_type', 'anniversary_discount');

            return [
                'discount_value' => round($discount, 2),
                'type'  => 'anniversary_discount',
                'title' => 'Anniversary Discount',
                'code'  => null,
            ];
        }

        // 3) CORPORATE COUPON (generic corporate eligibility)
        $corporatedata = CorporateUser::join(
                'corporate_coupons',
                'corporate_users.corporate_id',
                '=',
                'corporate_coupons.id'
            )
            ->where('corporate_users.customer_id', $userId)
            ->where('corporate_coupons.status', 1)
            ->select('corporate_coupons.discount_type', 'corporate_coupons.discount_amount', 'corporate_users.corporate_id', 'corporate_users.corporate_name')
            ->first();

        if ($corporatedata) {
            if ($corporatedata->discount_type == 'percentage') {
                $discount = ($baseAmount * floatval($corporatedata->discount_amount)) / 100;
            } else {
                $discount = min(floatval($corporatedata->discount_amount), $baseAmount);
            }

            session()->put('coupon_discount', $discount);
            session()->put('coupon_corporate_id', $corporatedata->corporate_id);
            session()->put('coupon_corporate_name', $corporatedata->corporate_name);
            session()->put('coupon_corporate_type', 'corporate_coupon');

            return [
                'discount_value' => round($discount, 2),
                'type'  => 'corporate_coupon',
                'title' => 'Corporate Coupon',
                'code'  => null,
            ];
        }

        // No discount eligible
        return [
            'discount_value' => 0.0,
            'type'  => null,
            'title' => null,
            'code'  => null,
        ];
    }
}
