<?php

namespace App\Services;

use App\CPU\BackEndHelper;
use App\CPU\CartManager;
use App\CPU\Helpers;
use App\Model\Cart;
use App\Model\CartShipping;
use App\Model\Order;
use App\Model\OrderValuePromo;
use App\Model\Product;
use App\Model\ShippingType;
use App\Model\TimeSlot;
use App\Model\Coupon;
use App\Model\CorporateUser;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CartPageService
{
    public function build(): array
    {
        $customerId = auth('customer')->id();
        $branchId   = session()->get('branch_id') ?? 1;
        $now        = Carbon::now();

        $cartItems = Cart::with([
            'product:id,name,slug,thumbnail,minimum_order_qty,product_type,tax_model',
            'seller'
        ])->where('customer_id', $customerId)->get();

        $cartGroups = $cartItems->groupBy('cart_group_id');

        $grandTotalUSD   = CartManager::cart_grand_total_without_shipping_cost();
        $couponUsd       = session('coupon_discount') ?? 0;
        $grandLessCoupon = $grandTotalUSD - $couponUsd;

        $total_amount_num = BackEndHelper::usd_to_currency($grandLessCoupon);
        $total_amount_fmt = Helpers::currency_converter($grandLessCoupon);

        $settings = [
            'shipping_method'            => Helpers::get_business_settings('shipping_method'),
            'time_slot_active'           => Helpers::get_business_settings('delivery_time_slot_restriction'),
            'area_wise_time_slots'       => Helpers::get_business_settings('area_wise_time_slots'),
            'self_pickup'                => Helpers::get_business_settings('self_pickup'),
            'radius_based_delivery'      => Helpers::get_business_settings('radius_based_delivery_status'),
            'cart_shipping_method'       => Helpers::get_business_settings('cart_shipping_method'),
            'free_product_delete_icon'   => Helpers::get_business_settings('free_product_delete_icon') ?? 0,
            'is_mrp_strike'              => Helpers::get_business_settings('save_discount_show_on_strike_mrp') ?? 0,
        ];

        $expressSettings = CartManager::get_express_delivery();
        $express = [
            'enabled'   => $expressSettings['express_delivery'],
            'amount'    => $expressSettings['express_delivery_amount'],
            'timeline'  => $expressSettings['delivery_order_timeline_in_minutes'],
            'start'     => $expressSettings['express_order_start_time'],
            'end'       => $expressSettings['express_order_end_time'],
        ];
        $currentHHMM = $now->format('H:i');
        $isExpressAvailable = $express['enabled'] == 1 && ($currentHHMM >= $express['start'] && $currentHHMM <= $express['end']);

        $firstCart        = optional($cartGroups->first())->first();
        $selfShippingType = optional($firstCart)->self_shipping_type ?: null;

        $slotKey = "time_slots:b{$branchId}:t" . ($selfShippingType === 'self_pickup' ? 'self_pickup' : 'customer');
        $timeSlots = Cache::remember($slotKey, 180, function () use ($branchId, $selfShippingType) {
            return TimeSlot::active()
                ->whereNull('area')
                ->where('branch_id', $branchId)
                ->where('time_slot_type', $selfShippingType === 'self_pickup' ? 'self_pickup' : 'customer')
                ->orderBy('start_time', 'asc')
                ->get();
        });

        $shippingType = 'order_wise';
        if ($settings['shipping_method'] === 'inhouse_shipping') {
            $adminShipping = ShippingType::where('seller_id', 0)->first();
            $shippingType  = $adminShipping->shipping_type ?? 'order_wise';
        } elseif ($firstCart) {
            if ($firstCart->seller_is === 'admin') {
                $adminShipping = ShippingType::where('seller_id', 0)->first();
                $shippingType  = $adminShipping->shipping_type ?? 'order_wise';
            } else {
                $sellerShipping = ShippingType::where('seller_id', $firstCart->seller_id)->first();
                $shippingType   = $sellerShipping->shipping_type ?? 'order_wise';
            }
        }

        $chosenShipping = $firstCart
            ? CartShipping::where('cart_group_id', $firstCart->cart_group_id)->first()
            : null;

        $free_shipping_limit_cost = CartManager::get_free_delivery_order_amount();
        if (!$free_shipping_limit_cost) {
            $free_shipping_limit_cost = Helpers::get_business_settings('free_delivery_order_amount') ?? 0;
        }

        $promos = $this->promos($customerId, $total_amount_num);
        $summary = $this->orderSummary($customerId, $branchId);
        $couponsForModal = $this->availableCoupons($customerId, $branchId);

        return compact(
            'cartGroups',
            'timeSlots',
            'settings',
            'shippingType',
            'chosenShipping',
            'express',
            'isExpressAvailable',
            'free_shipping_limit_cost',
            'promos',
            'total_amount_num',
            'total_amount_fmt',
            'summary',
            'couponsForModal',
            'firstCart' // <— included to avoid undefined variable in partial
        );
    }

    private function promos(int $customerId, $total_amount): object
    {
        $now = Carbon::now();

        $orders = Order::where('customer_id', $customerId)
            ->whereNotNull('order_value_promo_id')
            ->whereNotNull('order_promo_value')
            ->get();

        $usedCounts = $orders->groupBy(fn($o) => $o->order_value_promo_id . '_' . $o->order_promo_value)->map->count();

        $promos = OrderValuePromo::where('status', 1)
            ->where('start_time', '<=', $now)
            ->where('end_time', '>=', $now)
            ->orderBy('order_value', 'asc')
            ->get();

        if ($promos->isEmpty()) {
            return (object)['filtered'=>collect(), 'maxPromo'=>null, 'nextPromo'=>null];
        }

        $deletedByPromo = DB::table('deleted_free_products')
            ->select('promo_id', 'product_id')
            ->where('customer_id', $customerId)
            ->whereNull('order_id')
            ->get()
            ->groupBy('promo_id')
            ->map(fn($rows)=>$rows->pluck('product_id')->toArray());

        $filtered = $promos->filter(function ($p) use ($usedCounts) {
            $key = $p->id . '_' . $p->order_value;
            return ($usedCounts->get($key, 0) < $p->order_limit);
        })->values();

        $filtered->transform(function ($p) use ($deletedByPromo) {
            $ids = json_decode($p->product_id, true) ?: [];
            $p->products = Product::whereIn('id', $ids)->get();
            $p->deletedProducts = $deletedByPromo->get($p->id, []);
            return $p;
        });

        $maxPromo  = $filtered->filter(fn($p) => $total_amount >= $p->order_value)->last();
        $nextPromo = $filtered->filter(fn($p) => $total_amount < $p->order_value)->first();

        return (object) compact('filtered','maxPromo','nextPromo');
    }

    private function orderSummary(?int $customerId, int $branchId): array
    {
        $cart = CartManager::get_cart();

        $product_price_total = 0;
        $total_tax = 0;
        $total_discount_on_product = 0;

        foreach ($cart as $item) {
            $product_price_total += $item['price'] * $item['quantity'];
            $total_tax += $item['tax_model'] == 'exclude' ? ($item['tax'] * $item['quantity']) : 0;
            $total_discount_on_product += $item['discount'] * $item['quantity'];
        }

        $shipping_cost = CartManager::get_shipping_cost();
        $order_wise_shipping_discount = CartManager::order_wise_shipping_discount();
        $platform_charges = CartManager::get_platform_charges();

        $wallet_selection_amount = optional($cart->first())->wallet_amount ?? 0;
        $wallet_selection_status = optional($cart->first())->wallet_status;

        $user = $customerId ? \App\User::find($customerId) : null;
        $walletBalance = $user ? $user->wallet_balance : 0;

        $digital_payment = Helpers::get_business_settings('digital_payment');
        $wallet_status   = Helpers::get_business_settings('wallet_status');
        $grand_total     = CartManager::cart_grand_wallet_total_two();

        $deletedProducts = [];
        if ($customerId) {
            $deletedProducts = DB::table('deleted_free_products')
                ->where('customer_id', $customerId)
                ->whereNull('order_id')
                ->pluck('product_id')
                ->toArray();
        }

        return compact(
            'cart',
            'product_price_total',
            'total_tax',
            'total_discount_on_product',
            'shipping_cost',
            'order_wise_shipping_discount',
            'platform_charges',
            'wallet_selection_amount',
            'wallet_selection_status',
            'walletBalance',
            'digital_payment',
            'wallet_status',
            'grand_total',
            'deletedProducts'
        );
    }

    private function availableCoupons(?int $customerId, int $branchId): Collection
    {
        $coupons = collect();

        if ($customerId) {
            $corporateIds = CorporateUser::join('corporate_coupons', 'corporate_users.corporate_id', '=', 'corporate_coupons.id')
                ->where('corporate_users.customer_id', $customerId)
                ->where('corporate_coupons.status', 1)
                ->pluck('corporate_coupons.id')
                ->toArray();

            $isCorporate = !empty($corporateIds);

            $customerCoupons = Coupon::with('seller')
                ->where([
                    ['status', 1],
                    ['visible_status', 1],
                    ['customer_id', $customerId],
                    ['branch_id', $branchId],
                ])
                ->whereDate('start_date', '<=', now())
                ->whereDate('expire_date', '>=', now())
                ->inRandomOrder()
                ->get();
            $coupons = $coupons->merge($customerCoupons);

            if ($isCorporate) {
                $corp = Coupon::with('seller')
                    ->whereNotNull('corporate_type')
                    ->where([
                        ['status', 1],
                        ['visible_status', 1],
                        ['customer_id', 0],
                        ['branch_id', $branchId]
                    ])
                    ->whereIn('corporate_id', $corporateIds)
                    ->whereDate('start_date', '<=', now())
                    ->whereDate('expire_date', '>=', now())
                    ->inRandomOrder()
                    ->get();
                $coupons = $coupons->merge($corp);
            } else {
                $public = Coupon::with('seller')
                    ->whereNull('corporate_type')
                    ->where([
                        ['status', 1],
                        ['visible_status', 1],
                        ['customer_id', 0],
                        ['branch_id', $branchId]
                    ])
                    ->whereDate('start_date', '<=', now())
                    ->whereDate('expire_date', '>=', now())
                    ->inRandomOrder()
                    ->get();
                $coupons = $coupons->merge($public);
            }
        } else {
            $public = Coupon::with('seller')
                ->whereNull('corporate_type')
                ->where([
                    ['status', 1],
                    ['visible_status', 1],
                    ['customer_id', 0],
                    ['branch_id', $branchId]
                ])
                ->whereDate('start_date', '<=', now())
                ->whereDate('expire_date', '>=', now())
                ->inRandomOrder()
                ->get();
            $coupons = $coupons->merge($public);
        }

        return $coupons->unique('id')->values();
    }
}
