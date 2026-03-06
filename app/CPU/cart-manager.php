<?php

namespace App\CPU;

use App\Model\Cart;
use App\Model\CartShipping;
use App\Model\Color;
use App\Model\Product;
use App\Model\Shop;
use Barryvdh\Debugbar\Twig\Extension\Debug;
use Cassandra\Collection;
use Illuminate\Support\Str;
use App\Model\ShippingType;
use App\Model\CategoryShippingCost;
use App\CPU\BackEndHelper;
use App\Http\Controllers\Customer\SystemController;
use Carbon\Carbon;
use App\Model\OrderDetail;
use App\Model\PlatformFeeSettings;
use App\Model\FreeShippingMinOrderAmount;
use App\Model\FreeProductDeleteIconBranchwise;
use App\Model\NotifyMe;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Model\BusinessSetting;

class CartManager
{
    // public static function cart_to_db()
    // {
    //     $user = Helpers::get_customer();
    //     if (session()->has('offline_cart')) {
    //         $cart = session('offline_cart');
    //         $storage = [];
    //         foreach ($cart as $item) {
    //             $db_cart = Cart::where(['customer_id' => $user->id, 'seller_id' => $item['seller_id'], 'seller_is' => $item['seller_is']])->first();
    //             $storage[] = [
    //                 'customer_id' => $user->id,
    //                 'cart_group_id' => isset($db_cart) ? $db_cart['cart_group_id'] : str_replace('offline', $user->id, $item['cart_group_id']),
    //                 'product_id' => $item['product_id'],
    //                 'color' => $item['color'],
    //                 'tax_model' => $item['tax_model'],
    //                 'choices' => $item['choices'],
    //                 'variations' => $item['variations'],
    //                 'variant' => $item['variant'],
    //                 'quantity' => $item['quantity'],
    //                 'price' => $item['price'],
    //                 'tax' => $item['tax'],
    //                 'discount' => $item['discount'],
    //                 'slug' => $item['slug'],
    //                 'name' => $item['name'],
    //                 'thumbnail' => $item['thumbnail'],
    //                 'seller_id' => ($item['seller_is'] == 'admin') ? 1 : $item['seller_id'],
    //                 'seller_is' => $item['seller_is'],
    //                 'shop_info' => $item['shop_info'],
    //                 'shipping_cost'=>$item['shipping_cost'],
    //                 'shipping_type'=>$item['shipping_type'],
    //                 'created_at' => now(),
    //                 'updated_at' => now(),
    //             ];
    //         }
    //         Cart::insert($storage);
    //         session()->put('offline_cart', collect([]));
    //     }
    // }
    
    public static function cart_to_db()
    {
        $user = Helpers::get_customer();
    
        if (session()->has('offline_cart')) {
            $cart = session('offline_cart');
            $insertData = [];
    
            foreach ($cart as $item) {
                $existing = Cart::where([
                    'customer_id' => $user->id,
                    'product_id' => $item['product_id'],
                    'variant' => $item['variant'],
                    'seller_id' => $item['seller_id'],
                    'seller_is' => $item['seller_is'],
                    'max_order_status' => $item['max_order_status'],
                ])->first();
    
                $commonData = [
                    'color' => $item['color'],
                    'tax_model' => $item['tax_model'],
                    'choices' => $item['choices'],
                    'variations' => $item['variations'],
                    'quantity' => $item['quantity'], // override quantity
                    'price' => $item['price'],
                    'tax' => $item['tax'],
                    'discount' => $item['discount'],
                    'slug' => $item['slug'],
                    'name' => $item['name'],
                    'thumbnail' => $item['thumbnail'],
                    'seller_id' => ($item['seller_is'] == 'admin') ? 1 : $item['seller_id'],
                    'seller_is' => $item['seller_is'],
                    'shop_info' => $item['shop_info'],
                    'shipping_cost' => $item['shipping_cost'],
                    'shipping_type' => $item['shipping_type'],
                    'updated_at' => now(),
                    'branch_id' => $item['branch_id']
                ];
    
                if ($existing) {
                    DB::table('carts')
                        ->where('id', $existing->id)
                        ->update($commonData);
                } else {
                    // Find existing cart group ID or generate new
                    $db_cart = Cart::where([
                        'customer_id' => $user->id,
                        'seller_id' => $item['seller_id'],
                        'seller_is' => $item['seller_is'],
                        'max_order_status' => $item['max_order_status'],
                    ])->first();
    
                    $insertData[] = array_merge($commonData, [
                        'customer_id' => $user->id,
                        'cart_group_id' => isset($db_cart) ? $db_cart['cart_group_id'] : str_replace('offline', $user->id, $item['cart_group_id']),
                        'product_id' => $item['product_id'],
                        'variant' => $item['variant'],
                        'created_at' => now(),
                    ]);
                }
            }
    
            if (!empty($insertData)) {
                Cart::insert($insertData);
            }
    
            // Clear offline cart from session
            session()->put('offline_cart', collect([]));
        }
    }





    public static function get_cart($group_id = null)
    {
        $user = Helpers::get_customer();
        if (session()->has('offline_cart') && $user == 'offline') {
            $cart = session('offline_cart');
            if ($group_id != null) {
                return $cart->where('cart_group_id', $group_id)->get();
            } else {
                return $cart;
            }
        }

        if ($group_id == null) {
            $cart = Cart::whereIn('cart_group_id', CartManager::get_cart_group_ids())->get();
        } else {
            $cart = Cart::where('cart_group_id', $group_id)->get();
        }

        return $cart;
    }

    public static function get_cart_for_api($request, $group_id=null)
    {
        if ($group_id == null) {
            $cart = Cart::whereIn('cart_group_id', CartManager::get_cart_group_ids($request))->get();
        } else {
            $cart = Cart::where('cart_group_id', $group_id)->get();
        }

        return $cart;
    }

    public static function get_cart_group_ids($request = null)
    {
        $user = Helpers::get_customer($request);
        if ($user == 'offline') {
            if (session()->has('offline_cart') == false) {
                session()->put('offline_cart', collect([]));
            }
            $cart = session('offline_cart');
            $cart_ids = array_unique($cart->pluck('cart_group_id')->toArray());
        } else {
            CartManager::update_cart_prices($user->id);
            $cart_ids = Cart::where(['customer_id' => $user->id])->groupBy('cart_group_id')->pluck('cart_group_id')->toArray();
        }
        return $cart_ids;
    }
    
    public static function get_shipping_cost($group_id = null)
    {
        SystemController::based_on_shipping_charges();
        $cost = 0;
        $radius_based_delivery_charge = session()->has('radius_based_delivery_charge') 
            ? session('radius_based_delivery_charge') 
            : 0;
    
        // $free_delivery_order_amount = Helpers::get_business_settings('free_delivery_order_amount');
        $free_delivery_order_amount = CartManager::get_free_delivery_order_amount($group_id);
    
        if (Helpers::get_business_settings('radius_based_delivery_status') == 0) {
            $radius_based_delivery_charge = 0;
        }
    
        if ($group_id == null) {
            $cart_group_ids = CartManager::get_cart_group_ids();
    
            $cart_shipping_cost = Cart::where('self_shipping_type', '!=', 'self_pickup')
                ->where(['product_type' => 'physical'])
                ->whereIn('cart_group_id', $cart_group_ids)
                ->sum('shipping_cost');
    
            $order_wise_shipping_cost = CartShipping::whereHas('cart', function ($query) {
                    $query->where(['product_type' => 'physical']);
                })
                ->whereIn('cart_group_id', $cart_group_ids)
                ->sum('shipping_cost');
    
            $total = CartManager::cart_grand_total_without_shipping_cost();
            // 🧠 Free delivery only affects NON-express orders
            if ($total > $free_delivery_order_amount) {
                CartShipping::whereIn('cart_group_id', $cart_group_ids)
                    ->where(function ($query) {
                        $query->whereNull('express_delivery')
                              ->orWhere('express_delivery', 0);
                    })
                    ->whereHas('cart', function ($query) {
                        $query->where('product_type', 'physical');
                    })
                    ->update(['shipping_cost' => 0]);
    
                // Don't reset cost for express deliveries
                $non_express_shipping_cost = CartShipping::whereIn('cart_group_id', $cart_group_ids)
                    ->where(function ($query) {
                        $query->whereNull('express_delivery')
                              ->orWhere('express_delivery', 0);
                    })
                    ->sum('shipping_cost');
    
                $express_shipping_cost = CartShipping::whereIn('cart_group_id', $cart_group_ids)
                    ->where('express_delivery', 1)
                    ->sum('shipping_cost');
    
                $order_wise_shipping_cost = $non_express_shipping_cost + $express_shipping_cost;
            }
    
            $cost = $order_wise_shipping_cost + $cart_shipping_cost + $radius_based_delivery_charge;
        } else {
            $data = CartShipping::whereHas('cart', function ($query) {
                    $query->where(['product_type' => 'physical']);
                })
                ->where('cart_group_id', $group_id)
                ->first();
    
            $order_wise_shipping_cost = isset($data) ? $data->shipping_cost : 0;
            $cart_shipping_cost = Cart::where('self_shipping_type', '!=', 'self_pickup')
                ->where(['cart_group_id' => $group_id, 'product_type' => 'physical'])
                ->sum('shipping_cost');
    
            $total = CartManager::cart_grand_total_without_shipping_cost($group_id);
    
            if ($total > $free_delivery_order_amount) {
                // ❌ Do not affect express deliveries
                CartShipping::where('cart_group_id', $group_id)
                    ->where(function ($query) {
                        $query->whereNull('express_delivery')
                              ->orWhere('express_delivery', 0);
                    })
                    ->whereHas('cart', function ($query) {
                        $query->where('product_type', 'physical');
                    })
                    ->update(['shipping_cost' => 0]);
    
                // Include express delivery cost if exists
                $express_shipping_cost = CartShipping::where('cart_group_id', $group_id)
                    ->where('express_delivery', 1)
                    ->sum('shipping_cost');
    
                $order_wise_shipping_cost = $express_shipping_cost;
            }
    
            $cost = $order_wise_shipping_cost + $cart_shipping_cost + $radius_based_delivery_charge;
        }
    
        return $cost;
    }
    
    public static function get_express_delivery($cart_group_id = null)
    {
        // Get cart for branch
        $cart = CartManager::get_cart($cart_group_id);
    
        // If no cart (like header or product page)
        if (!$cart || $cart->isEmpty()) {
            return [
                'express_delivery' => Helpers::get_business_settings('express_delivery') ?? 0,
                'express_delivery_amount' => Helpers::get_business_settings('express_delivery_amount') ?? 0,
                'delivery_order_timeline_in_minutes' => Helpers::get_business_settings('delivery_order_timeline_in_minutes') ?? 0,
                'express_order_start_time' => Helpers::get_business_settings('express_order_start_time') ?? '',
                'express_order_end_time' => Helpers::get_business_settings('express_order_end_time') ?? '',
            ];
        }
    
        // Get branch ID
        $branch_id = $cart[0]->branch_id ?? 1;
    
        // If no branch, fallback
        if (!$branch_id) {
            return [
                'express_delivery' => Helpers::get_business_settings('express_delivery') ?? 0,
                'express_delivery_amount' => Helpers::get_business_settings('express_delivery_amount') ?? 0,
                'delivery_order_timeline_in_minutes' => Helpers::get_business_settings('delivery_order_timeline_in_minutes') ?? 0,
                'express_order_start_time' => Helpers::get_business_settings('express_order_start_time') ?? '',
                'express_order_end_time' => Helpers::get_business_settings('express_order_end_time') ?? '',
            ];
        }
    
        // Fetch from table
        $record = \App\Model\ExpressDelivery::where('branch_id', $branch_id)->first();
    
        return [
            'express_delivery' => $record->express_delivery ?? Helpers::get_business_settings('express_delivery') ?? 0,
            'express_delivery_amount' => $record->express_delivery_amount ?? Helpers::get_business_settings('express_delivery_amount') ?? 0,
            'delivery_order_timeline_in_minutes' => $record->delivery_order_timeline_in_minutes ?? Helpers::get_business_settings('delivery_order_timeline_in_minutes') ?? 0,
            'express_order_start_time' => $record->express_order_start_time ?? Helpers::get_business_settings('express_order_start_time') ?? '',
            'express_order_end_time' => $record->express_order_end_time ?? Helpers::get_business_settings('express_order_end_time') ?? '',
        ];
    }

    
    public static function get_free_delivery_order_amount($cart_group_id = null)
    {
       // Retrieve cart
        $cart = CartManager::get_cart($cart_group_id);
    
        // If no cart found return fallback
        if ($cart->isEmpty()) {
            return max(0, Helpers::get_business_settings('free_delivery_order_amount') ?? 0);
        }
    
        // Extract branch id
        $branch_id = $cart[0]->branch_id ?? 1;
    
        // If no branch found return fallback
        if (!$branch_id) {
            return max(0, Helpers::get_business_settings('free_delivery_order_amount') ?? 0);
        }
    
        // Fetch from new branch-wise table
        $record = FreeShippingMinOrderAmount::where('branch_id', $branch_id)->first();
    
        // If found use this, else fallback to business settings
        return $record && $record->free_delivery_order_amount !== null
            ? max(0, $record->free_delivery_order_amount)
            : max(0, Helpers::get_business_settings('free_delivery_order_amount') ?? 0);
    }

    
    // public static function get_shipping_cost($group_id = null)
    // {
    //     SystemController::based_on_shipping_charges();  
    //     $cost = 0;
    //     $free_delivery_order_amount = Helpers::get_business_settings('free_delivery_order_amount');
    //     $radius_based_delivery_charge = session()->has('radius_based_delivery_charge') ? session('radius_based_delivery_charge') : 0;
        
    
    //     if (Helpers::get_business_settings('radius_based_delivery_status') == 0) {
    //         $radius_based_delivery_charge = 0;
    //     }
    
    //     if ($group_id == null) {
    //         $cart_group_ids = CartManager::get_cart_group_ids();
    
    //         $cart_shipping_cost = Cart::where('self_shipping_type', '!=', 'self_pickup')
    //             ->where('product_type', 'physical')
    //             ->whereIn('cart_group_id', $cart_group_ids)
    //             ->sum('shipping_cost');
    
    //         $order_wise_shipping_cost = CartShipping::whereHas('cart', function ($query) {
    //                 $query->where('product_type', 'physical');
    //             })
    //             ->whereIn('cart_group_id', $cart_group_ids)
    //             ->sum('shipping_cost');
    
    //         $total = CartManager::cart_grand_total_without_shipping_cost();
    
    //         if ($total > $free_delivery_order_amount) {
    //             // Set order-wise shipping cost to 0 in DB
    //             CartShipping::whereIn('cart_group_id', $cart_group_ids)
    //                 ->whereHas('cart', function ($query) {
    //                     $query->where('product_type', 'physical');
    //                 })
    //                 ->update(['shipping_cost' => 0]);
    
    //             $order_wise_shipping_cost = 0;
    //         }
    
    //         $cost = $order_wise_shipping_cost + $cart_shipping_cost + $radius_based_delivery_charge;
    
    //     } else {
    //         $data = CartShipping::whereHas('cart', function ($query) {
    //                 $query->where('product_type', 'physical');
    //             })
    //             ->where('cart_group_id', $group_id)
    //             ->first();
    
    //         $order_wise_shipping_cost = $data ? $data->shipping_cost : 0;
    
    //         $cart_shipping_cost = Cart::where('self_shipping_type', '!=', 'self_pickup')
    //             ->where('product_type', 'physical')
    //             ->where('cart_group_id', $group_id)
    //             ->sum('shipping_cost');
    
    //         $total = CartManager::cart_grand_total_without_shipping_cost($group_id);
    
    //         if ($total > $free_delivery_order_amount) {
    //             // Update shipping cost to 0 in DB for this group
    //             CartShipping::where('cart_group_id', $group_id)
    //                 ->whereHas('cart', function ($query) {
    //                     $query->where('product_type', 'physical');
    //                 })
    //                 ->update(['shipping_cost' => 0]);
    
    //             $order_wise_shipping_cost = 0;
    //         }
    
    //         $cost = $order_wise_shipping_cost + $cart_shipping_cost + $radius_based_delivery_charge;
    //     }
        
    //     return $cost;
    // }

    
    //Danayya modified
    // public static function get_shipping_cost($group_id = null)
    // {
    //     $cost = 0;
    //     $free_delivery_order_amount=Helpers::get_business_settings('free_delivery_order_amount');
    //     $radius_based_delivery_charge = session()->has('radius_based_delivery_charge') ? session('radius_based_delivery_charge') : 0;
    //     if(Helpers::get_business_settings('radius_based_delivery_status')==0){
    //         $radius_based_delivery_charge=0;
    //     }
    //     if ($group_id == null) {
    //         $cart_shipping_cost = Cart::where('self_shipping_type','!=','self_pickup')->where(['product_type'=>'physical'])->whereIn('cart_group_id', CartManager::get_cart_group_ids())->sum('shipping_cost');
    //         $order_wise_shipping_cost = CartShipping::whereHas('cart', function ($query){
    //                 $query->where(['product_type'=>'physical']);
    //             })
    //             ->whereIn('cart_group_id', CartManager::get_cart_group_ids())->sum('shipping_cost');
    //         $total = CartManager::cart_grand_total_without_shipping_cost();
    //         if($total > $free_delivery_order_amount){
    //             $order_wise_shipping_cost = 0;
    //         }
    //         $cost = $order_wise_shipping_cost + $cart_shipping_cost+$radius_based_delivery_charge;
    //     } else {
    //         $data = CartShipping::whereHas('cart', function ($query){
    //             $query->where(['product_type'=>'physical']);
    //         })->where('cart_group_id', $group_id)->first();

    //         $order_wise_shipping_cost = isset($data) ? $data->shipping_cost : 0;
    //         $cart_shipping_cost = Cart::where('self_shipping_type','!=','self_pickup')->where(['cart_group_id'=> $group_id,'product_type'=>'physical'])->sum('shipping_cost');
    //         $total = CartManager::cart_grand_total_without_shipping_cost($group_id);
    //         if($total > $free_delivery_order_amount){
    //             $order_wise_shipping_cost = 0;
    //         }
    //         $cost = $order_wise_shipping_cost + $cart_shipping_cost+$radius_based_delivery_charge;
    //     }
    //     return $cost;
    // }

    // public static function get_shipping_cost($group_id = null)
    // {
    //     $cost = 0;
    //     if ($group_id == null) {
    //         $cart_shipping_cost = Cart::where(['product_type'=>'physical'])->whereIn('cart_group_id', CartManager::get_cart_group_ids())->sum('shipping_cost');
    //         $order_wise_shipping_cost = CartShipping::whereHas('cart', function ($query){
    //                 $query->where(['product_type'=>'physical']);
    //             })
    //             ->whereIn('cart_group_id', CartManager::get_cart_group_ids())->sum('shipping_cost');
    //         $cost = $order_wise_shipping_cost + $cart_shipping_cost;
    //     } else {
    //         $data = CartShipping::whereHas('cart', function ($query){
    //             $query->where(['product_type'=>'physical']);
    //         })->where('cart_group_id', $group_id)->first();

    //         $order_wise_shipping_cost = isset($data) ? $data->shipping_cost : 0;
    //         $cart_shipping_cost = Cart::where(['cart_group_id'=> $group_id,'product_type'=>'physical'])->sum('shipping_cost');
    //         $cost = $order_wise_shipping_cost + $cart_shipping_cost;
    //     }
    //     return $cost;
    // }

    public static function order_wise_shipping_discount()
    {
        if (auth('customer')->check()) {
            $shippingMethod=\App\CPU\Helpers::get_business_settings('shipping_method');
            $cart_group_ids = CartManager::get_cart_group_ids();

            $amount = 0;
            if(count($cart_group_ids) > 0){

                foreach($cart_group_ids as $cart){
                    $cart_data = Cart::where('cart_group_id', $cart)->first();
                    if( $shippingMethod == 'inhouse_shipping') {
                        $admin_shipping = \App\Model\ShippingType::where('seller_id', 0)->first();
                        $shipping_type = isset($admin_shipping) == true ? $admin_shipping->shipping_type : 'order_wise';
                    }else{
                        if ($cart_data->seller_is == 'admin') {
                            $admin_shipping = \App\Model\ShippingType::where('seller_id', 0)->first();
                            $shipping_type = isset($admin_shipping) == true ? $admin_shipping->shipping_type : 'order_wise';
                        } else {
                            $seller_shipping = \App\Model\ShippingType::where('seller_id', $cart_data->seller_id)->first();
                            $shipping_type = isset($seller_shipping) == true ? $seller_shipping->shipping_type : 'order_wise';
                        }
                    }

                    if($shipping_type == 'order_wise' && session('coupon_type') == 'free_delivery' && (session('coupon_seller_id')=='0' || (is_null(session('coupon_seller_id')) && $cart_data->seller_is=='admin') || (session('coupon_seller_id') == $cart_data->seller_id && $cart_data->seller_is=='seller'))){
                        $amount += CartManager::get_shipping_cost($cart);
                    }
                }
            }

            return $amount;

        }
    }

    public static function cart_total($cart)
    {
        $total = 0;
        if (!empty($cart)) {
            foreach ($cart as $item) {
                $product_subtotal = $item['price'] * $item['quantity'];
                $total += $product_subtotal;
            }
        }
        return $total;
    }

    public static function cart_total_applied_discount($cart)
    {
        $total = 0;
        if (!empty($cart)) {
            foreach ($cart as $item) {
                $product_subtotal = ($item['price'] - $item['discount']) * $item['quantity'];
                $total += $product_subtotal;
            }
        }
        return $total;
    }

    public static function cart_total_with_tax($cart)
    {
        $total = 0;
        if (!empty($cart)) {
            foreach ($cart as $item) {
                $product_subtotal = ($item['price'] * $item['quantity']) + ($item['tax'] * $item['quantity']);
                $total += $product_subtotal;
            }
        }
        return $total;
    }

    public static function cart_grand_total($cart_group_id = null)
    {
        $cart = CartManager::get_cart($cart_group_id);
        $plat_form_charges = CartManager::get_platform_charges($cart_group_id);
        // $express_delivery = optional(
        //     CartShipping::where('cart_group_id', $cart->first()->cart_group_id)->first()
        // )->express_delivery ?? 0;
        $wallet_amount=$cart->first()->wallet_amount??0;
        $loyality_amount=$cart->first()->loyalty_amount??0;
        $shipping_cost = CartManager::get_shipping_cost($cart_group_id);
        $total = 0;
        if (!empty($cart)) {
            foreach ($cart as $item) {
                $tax = $item['tax_model']=='include'? 0 : $item['tax'];
                $product_subtotal = ($item['price'] * $item['quantity'])
                    + ($tax * $item['quantity'])
                    - $item['discount'] * $item['quantity'];
                $total += $product_subtotal;
            }
            $total += $shipping_cost - $wallet_amount - $loyality_amount + $plat_form_charges;
        }
        $order_wise_shipping_cost = 0;
        if(isset($coupon_type)){
            $order_wise_shipping_cost = $coupon_type === 'free_delivery'
                ? CartManager::order_wise_shipping_discount()
                : 0;
        }
        return $total - $order_wise_shipping_cost;
    }
    
    public static function get_cart_loyalty_amount($cart_group_id = null){
        $cart = CartManager::get_cart($cart_group_id);
        $loyalty_amount=$cart->first()->loyalty_amount??0;
        return $loyalty_amount;
    }
    
    public static function get_cart_wallet_amount($cart_group_id = null){
        $cart = CartManager::get_cart($cart_group_id);
        $wallet_amount=$cart->first()->wallet_amount??0;
        return $wallet_amount;
    }
    
    public static function item_wise_coupon_discount($totalPrice,$discountAmount,$itemPrice){
        $itemPercentage = ($itemPrice / $totalPrice) * 100;
        $itemDiscount = ($itemPercentage / 100) * $discountAmount;
        return $itemDiscount;
    }
    
    public static function cart_total_price_without_exclude($cart_group_id = null)
    {
        $cart = CartManager::get_cart($cart_group_id = null);
        $total = 0;
        if (!empty($cart)) {
            foreach ($cart as $item) {
                $tax = 0;
                $product_subtotal = ($item['price'] * $item['quantity'])
                    + ($tax * $item['quantity'])
                    - $item['discount'] * $item['quantity'];
                $total += $product_subtotal;
            }
            
        }
        return $total;
    }
    
    public static function cart_grand_wallet_total($cart_group_id = null)
    {
        $cart = CartManager::get_cart($cart_group_id);
        $shipping_cost = CartManager::get_shipping_cost($cart_group_id);
        $total = 0;
        if (!empty($cart)) {
            foreach ($cart as $item) {
                $tax = $item['tax_model']=='include'? 0 : $item['tax'];
                $product_subtotal = ($item['price'] * $item['quantity'])
                    + ($tax * $item['quantity'])
                    - $item['discount'] * $item['quantity'];
                $total += $product_subtotal;
            }
            $total += $shipping_cost;
        }
        return $total;
    }
    
    
    public static function cart_grand_wallet_total_two($cart_group_id = null)
    {
        $discount_amount = 0;
        if(session()->has('coupon_discount')){
            $discount_amount =session()->get('coupon_discount');
        }
        $cart = CartManager::get_cart($cart_group_id);
        $shipping_cost = CartManager::get_shipping_cost($cart_group_id);
        $total = 0;
        if (!empty($cart)) {
            foreach ($cart as $item) {
                $tax = $item['tax_model']=='include'? 0 : $item['tax'];
                $product_subtotal = ($item['price'] * $item['quantity'])
                    + ($tax * $item['quantity'])
                    - $item['discount'] * $item['quantity'];
                $total += $product_subtotal;
            }
            $total += $shipping_cost-$discount_amount;
        }
        return $total;
    }
    
    public static function cart_grand_total_with_loyalty_with_out_wallet($cart_group_id = null)
    {
        $discount_amount = 0;
        if(session()->has('coupon_discount')){
            $discount_amount =session()->get('coupon_discount');
        }
        $cart = CartManager::get_cart($cart_group_id);
        $loyalty_amount = CartManager::get_cart_loyalty_amount($cart_group_id);
        $shipping_cost = CartManager::get_shipping_cost($cart_group_id);
        $total = 0;
        if (!empty($cart)) {
            foreach ($cart as $item) {
                $tax = $item['tax_model']=='include'? 0 : $item['tax'];
                $product_subtotal = ($item['price'] * $item['quantity'])
                    + ($tax * $item['quantity'])
                    - $item['discount'] * $item['quantity'];
                $total += $product_subtotal;
            }
            $total += $shipping_cost-$discount_amount - $loyalty_amount;
        }
        return $total;
    }
    
    public static function cart_grand_total_with_wallet_with_out_loyality($cart_group_id = null)
    {
        $discount_amount = 0;
        if(session()->has('coupon_discount')){
            $discount_amount =session()->get('coupon_discount');
        }
        $cart = CartManager::get_cart($cart_group_id);
        $wallet_amount = CartManager::get_cart_wallet_amount($cart_group_id);
        $shipping_cost = CartManager::get_shipping_cost($cart_group_id);
        $total = 0;
        if (!empty($cart)) {
            foreach ($cart as $item) {
                $tax = $item['tax_model']=='include'? 0 : $item['tax'];
                $product_subtotal = ($item['price'] * $item['quantity'])
                    + ($tax * $item['quantity'])
                    - $item['discount'] * $item['quantity'];
                $total += $product_subtotal;
            }
            $total += $shipping_cost-$discount_amount - $wallet_amount;
        }
        return $total;
    }

    public static function cart_clean($request = null)
    {
        $cart_ids = CartManager::get_cart_group_ids($request);
        CartShipping::whereIn('cart_group_id', $cart_ids)->delete();
        Cart::whereIn('cart_group_id', $cart_ids)->delete();

        session()->forget('coupon_code');
        session()->forget('coupon_type');
        session()->forget('coupon_bearer');
        session()->forget('coupon_discount');
        session()->forget('payment_method');
        session()->forget('shipping_method_id');
        session()->forget('address_id');
        session()->forget('billing_address_id');
        session()->forget('order_id');
        session()->forget('cart_group_id');
        session()->forget('order_note');
        
        session()->forget('coupon_corporate_id');
        session()->forget('coupon_corporate_name');
        session()->forget('coupon_corporate_type');
        session()->forget('coupon_corporate_type_of_d');
    }

    // public static function add_to_cart($request, $from_api = false)
    // {
        
    //     $str = '';
    //     $strvariant = '';
    //     $variations = [];
    //     $price = 0;

    //     $user = Helpers::get_customer($request);
    //     $product = Product::find($request->id);

    //     //check the color enabled or disabled for the product
    //     if ($request->has('color')) {
    //         $str = Color::where('code', $request['color'])->first()->name;
    //         $variations['color'] = $str;
    //     }

    //     //Gets all the choice values of customer choice option and generate a string like Black-S-Cotton
    //     $choices = [];
    //     foreach (json_decode($product->choice_options) as $key => $choice) {
    //         $choices[$choice->name] = $request[$choice->name];
    //         $variations[$choice->title] = $request[$choice->name];
    //         if ($str != null) {
    //             $str .= '-' . str_replace(' ', '', $request[$choice->name]);
    //         } else {
    //             $str .= str_replace(' ', '', $request[$choice->name]);
    //         }
    //     }
        
    //     $variation = [];
    //     foreach (json_decode($product->variation) as $key => $variation) {
    //         if($variation->type == $request[$choice->name]){
    //             if ($strvariant != null) {
    //                 $strvariant .= '-' . str_replace(' ', '', $variation->sku);
    //                 // $parts = explode('-', $strvariant);
    //                 $parts = $strvariant;
    //             } else {
    //                 $strvariant .= str_replace(' ', '', $variation->sku);
    //                 // $parts = explode('-', $strvariant);
    //                 $parts = $strvariant;
    //             }
    //         }
            
    //     }

    //     if ($user == 'offline') {
    //         if (session()->has('offline_cart')) {
    //             $cart = session('offline_cart');
    //             $check = $cart->where('product_id', $request->id)->where('variant', $str)->first();
    //             if (isset($check) == false) {
    //                 $cart = collect();
    //                 $cart['id'] = time();
    //             } else {
    //                 return [
    //                     'status' => 0,
    //                     'message' => translate('already_added!')
    //                 ];
    //             }
    //         } else {
    //             $cart = collect();
    //             session()->put('offline_cart', $cart);
    //         }
    //     } else {
    //         $cart = Cart::where(['product_id' => $request->id, 'customer_id' => $user->id, 'variant' => $str])->first();
    //         if (isset($cart) == false) {
    //             $cart = new Cart();
    //         } else {
    //             return [
    //                 'status' => 0,
    //                 'message' => translate('already_added!')
    //             ];
    //         }
    //     }

    //     $cart['color']          = $request->has('color') ? $request['color'] : null;
    //     $cart['product_id']     = $product->id;
    //     $cart['product_type']   = $product->product_type;
    //     $cart['choices']        = json_encode($choices);

    //     //chek if out of stock
    //     if (($product['product_type'] == 'physical') && ($product['current_stock'] < $request['quantity'])) {
    //         return [
    //             'status' => 0,
    //             'message' => translate('out_of_stock!')
    //         ];
    //     }

    //     $cart['variations'] = json_encode($variations);
    //     $cart['variant'] = $str;
    //     $cart['variant_skucode']= $parts ?? NULL;       //$parts[1]??NULL;

    //     //Check the string and decreases quantity for the stock
    //     if ($str != null) {
    //         $count = count(json_decode($product->variation));
    //         for ($i = 0; $i < $count; $i++) {
    //             if (json_decode($product->variation)[$i]->type == $str) {
    //                 $price = json_decode($product->variation)[$i]->price;
    //                 if (json_decode($product->variation)[$i]->qty < $request['quantity']) {
    //                     return [
    //                         'status' => 0,
    //                         'message' => translate('out_of_stock!')
    //                     ];
    //                 }
    //             }
    //         }
    //     } else {
    //         $price = $product->unit_price;
    //     }
        
    //     // 1. Calculate discount
    //     $pro_discount = json_decode($product->resolved_discount_json, true);
    //     if ($pro_discount['discount_type'] === 'percent') {
    //         $discount = ($price * $pro_discount['discount']) / 100;
    //     } else {
    //         $discount = $pro_discount['discount'];
    //     }
        
    //     $discounted_price = $price - $discount;
        
        
    //     if ($product['tax_model'] === 'exclude') {
    //         $tax = Helpers::tax_calculation($discounted_price, $product['tax'], 'percent');
    //         $final_price = $discounted_price + $tax;
    //     } elseif ($product['tax_model'] === 'include') {
    //         $tax = Helpers::tax_calculation($discounted_price, $product['tax'], 'percent_include');
    //         $final_price  = $discounted_price; // Already includes tax
    //     }
        
        
    //     //$tax = Helpers::tax_calculation($price, $product['tax'], 'percent');

    //     //generate group id
    //     if ($user == 'offline') {
    //         $check = session('offline_cart');
    //         $cart_check = $check->where('seller_id', ($product->added_by == 'admin') ? 1 : $product->user_id)
    //             ->where('seller_is', $product->added_by)->first();
    //     } else {
    //         $cart_check = Cart::where([
    //             'customer_id' => $user->id,
    //             'seller_id' => ($product->added_by == 'admin') ? 1 : $product->user_id,
    //             'seller_is' => $product->added_by])->first();
    //     }

    //     if (isset($cart_check)) {
    //         $cart['cart_group_id'] = $cart_check['cart_group_id'];
    //     } else {
    //         $cart['cart_group_id'] = ($user == 'offline' ? 'offline' : $user->id) . '-' . Str::random(5) . '-' . time();
    //     }
    //     //generate group id end

    //     $cart['customer_id'] = $user->id ?? 0;
    //     $cart['quantity'] = $request['quantity'];
    //     /*$data['shipping_method_id'] = $shipping_id;*/
    //     $cart['price'] = $price;
    //     $cart['tax'] = $tax;
    //     $cart['tax_model'] = $product->tax_model;
    //     $cart['slug'] = $product->slug;
    //     $cart['name'] = $product->name;
    //     $cart['discount'] = Helpers::get_product_discount($product, $price);
    //     /*$data['shipping_cost'] = $shipping_cost;*/
    //     $cart['thumbnail'] = $product->thumbnail;
    //     $cart['seller_id'] = ($product->added_by == 'admin') ? 1 : $product->user_id;
    //     $cart['seller_is'] = $product->added_by;
    //     $cart['shipping_cost'] = $product->product_type == 'physical' ? CartManager::get_shipping_cost_for_product_category_wise($product,$request['quantity']):0;
    //     if ($product->added_by == 'seller') {
    //         $cart['shop_info'] = Shop::where(['seller_id' => $product->user_id])->first()->name;
    //     } else {
    //         $cart['shop_info'] = Helpers::get_business_settings('company_name');
    //     }

    //     $shippingMethod = Helpers::get_business_settings('shipping_method');

    //     if($shippingMethod == 'inhouse_shipping')
    //     {
    //         $admin_shipping = ShippingType::where('seller_id',0)->first();
    //         $shipping_type = isset($admin_shipping)==true?$admin_shipping->shipping_type:'order_wise';

    //     }else{
    //         if($product->added_by == 'admin'){
    //             $admin_shipping = ShippingType::where('seller_id',0)->first();
    //             $shipping_type = isset($admin_shipping)==true?$admin_shipping->shipping_type:'order_wise';
    //         }else{
    //             $seller_shipping = ShippingType::where('seller_id',$product->user_id)->first();
    //             $shipping_type = isset($seller_shipping)==true? $seller_shipping->shipping_type:'order_wise';
    //         }
    //     }
    //     $cart['shipping_type']=$shipping_type;

    //     if ($user == 'offline') {
    //         $offline_cart = session('offline_cart');
    //         $offline_cart->push($cart);
    //         session()->put('offline_cart', $offline_cart);
    //     } else {
    //         $cart->save();
    //     }

    //     return [
    //         'status' => 1,
    //         'message' => translate('successfully_added!')
    //     ];
    // }
    
    //02012026
    // public static function add_to_cart($request, $from_api = false)
    // {
    //     $logFile = 'add_to_cart.txt';
    
    //     error_log("[" . date('Y-m-d H:i:s') . "] ===== Start add_to_cart =====" . PHP_EOL, 3, $logFile);
    //     error_log("[" . date('Y-m-d H:i:s') . "] Incoming Request: " . json_encode($request->all()) . PHP_EOL, 3, $logFile);
    //     error_log("[" . date('Y-m-d H:i:s') . "] From API: " . json_encode($from_api) . PHP_EOL, 3, $logFile);
    
    //     $user = Helpers::get_customer($request);
        
    //     $product = Product::find($request->id);
    //     $product = Product::query()
    //         ->withCustomerPrice($product->branch_id, $user->id ?? 0)
    //         ->where('products.id', $request->id)
    //         ->active()
    //         ->firstOrFail();
    //     $requested_qty = $request['quantity'];
    
    //     error_log("[" . date('Y-m-d H:i:s') . "] User: " . ($user != 'offline' ? $user->id : 'offline') . PHP_EOL, 3, $logFile);
    //     error_log("[" . date('Y-m-d H:i:s') . "] Product ID: {$product->id}, Requested Qty: {$requested_qty}" . PHP_EOL, 3, $logFile);
    
    //     // Load resolved discount and max order qty
    //     $resolved_discount = json_decode($product->resolved_discount_json, true);
    //     $max_order_qty  = $resolved_discount['max_order_qty'] ?? 0;
    //     $start_date = isset($resolved_discount['start_date']) ? Carbon::parse($resolved_discount['start_date']) : null;
    //     $end_date = isset($resolved_discount['end_date']) ? Carbon::parse($resolved_discount['end_date']) : null;
    
    //     error_log("[" . date('Y-m-d H:i:s') . "] Resolved Discount: " . json_encode($resolved_discount) . PHP_EOL, 3, $logFile);
    //     error_log("[" . date('Y-m-d H:i:s') . "] Max Order Qty: {$max_order_qty}, Start: {$start_date}, End: {$end_date}" . PHP_EOL, 3, $logFile);
    
    //     // Calculate total qty customer already ordered during promo period
    //     $previous_order_qty = 0;
    //     if ($user != 'offline' && $start_date && $end_date) {
    //         $previous_order_qty = OrderDetail::where('product_id', $product->id)
    //             ->whereHas('order', function($q) use ($user, $start_date, $end_date) {
    //                 $q->where('customer_id', $user->id)
    //                   ->whereBetween('created_at', [$start_date, $end_date]);
    //             })
    //             ->sum('qty');
    //     }
    
    //     error_log("[" . date('Y-m-d H:i:s') . "] Previous Ordered Qty (within promo): {$previous_order_qty}" . PHP_EOL, 3, $logFile);
    
    //     $remaining_qty_for_resolved_discount = max(0, $max_order_qty - $previous_order_qty);
    
    //     error_log("[" . date('Y-m-d H:i:s') . "] Remaining Qty Allowed for Resolved Discount: {$remaining_qty_for_resolved_discount}" . PHP_EOL, 3, $logFile);
    
    //     if ($remaining_qty_for_resolved_discount > 0 && $requested_qty > $remaining_qty_for_resolved_discount) {
    
    //         $first_request = $request;
    //         $first_request['quantity'] = $remaining_qty_for_resolved_discount;
    //         $first_request['max_order_status'] = 0;
    //         error_log("[" . date('Y-m-d H:i:s') . "] First Request (within limit): " . json_encode($first_request) . PHP_EOL, 3, $logFile);
    //         $cart_first = self::create_single_cart_item($first_request, $user, $product, true);
    
    //         $second_request = $request;
    //         $second_request['quantity'] = $requested_qty - $remaining_qty_for_resolved_discount;
    //         $second_request['max_order_status'] = 1;
    //         error_log("[" . date('Y-m-d H:i:s') . "] Second Request (exceed limit): " . json_encode($second_request) . PHP_EOL, 3, $logFile);
    //         $cart_second = self::create_single_cart_item($second_request, $user, $product, false);
    
    //         error_log("[" . date('Y-m-d H:i:s') . "] Returning TWO line items due to order limit." . PHP_EOL, 3, $logFile);
    
    //         return [
    //             'status' => 1,
    //             'message' => translate('successfully_added_two_line_items_due_to_order_limit'),
    //         ];
    
    //     } elseif ($remaining_qty_for_resolved_discount > 0) {
    
    //         $request['quantity'] = $requested_qty;
    //         $request['max_order_status'] = 0;
    //         error_log("[" . date('Y-m-d H:i:s') . "] Single Request (within resolved discount): " . json_encode($request) . PHP_EOL, 3, $logFile);
    
    //         $response = self::create_single_cart_item($request, $user, $product, true);
    //         error_log("[" . date('Y-m-d H:i:s') . "] Response: " . json_encode($response) . PHP_EOL, 3, $logFile);
    //         return $response;
    
    //     } else {
    
    //         $request['quantity'] = $requested_qty;
    //         $request['max_order_status'] = 1;
    //         error_log("[" . date('Y-m-d H:i:s') . "] Single Request (product discount only): " . json_encode($request) . PHP_EOL, 3, $logFile);
    
    //         if ($max_order_qty > 0) {
    //             $response = self::create_single_cart_item($request, $user, $product, false);
    //         } else {
    //             $response = self::create_single_cart_item($request, $user, $product, true);
    //         }
    
    //         error_log("[" . date('Y-m-d H:i:s') . "] Response: " . json_encode($response) . PHP_EOL, 3, $logFile);
    //         return $response;
    //     }
    // }
    
    public static function add_to_cart($request, $from_api = false)
    {
        $logFile = 'add_to_cart.txt';
    
        error_log("[" . now() . "] ===== Start add_to_cart =====" . PHP_EOL, 3, $logFile);
    
        $user = Helpers::get_customer($request);
    
        $baseProduct = Product::findOrFail($request->id);
    
        $product = Product::query()
            ->withCustomerPrice($baseProduct->branch_id, $user->id ?? 0)
            ->where('products.id', $request->id)
            ->active()
            ->firstOrFail();
    
        $requested_qty = (int) $request->quantity;
    
        // --------------------------------------------------
        // RESOLVED DISCOUNT DATA
        // --------------------------------------------------
        $resolved_discount = json_decode($product->resolved_discount_json, true);
    
        $has_limit = isset($resolved_discount['max_order_qty'])
            && (int)$resolved_discount['max_order_qty'] > 0;
    
        $max_order_qty = $has_limit ? (int)$resolved_discount['max_order_qty'] : null;
    
        $start_date = isset($resolved_discount['start_date'])
            ? Carbon::parse($resolved_discount['start_date'])
            : null;
    
        $end_date = isset($resolved_discount['end_date'])
            ? Carbon::parse($resolved_discount['end_date'])
            : null;
    
        // --------------------------------------------------
        // PREVIOUS ORDER QTY (ONLY IF LIMITED)
        // --------------------------------------------------
        $previous_order_qty = 0;
    
        if ($has_limit && $user != 'offline' && $start_date && $end_date) {
            $previous_order_qty = OrderDetail::where('product_id', $product->id)
                ->whereHas('order', function ($q) use ($user, $start_date, $end_date) {
                    $q->where('customer_id', $user->id)
                      ->whereBetween('created_at', [$start_date, $end_date]);
                })
                ->sum('qty');
        }
    
        // --------------------------------------------------
        // UNLIMITED DEAL (max_order_qty = 0 / null)
        // --------------------------------------------------
        if (!$has_limit) {
            $request['max_order_status'] = 0; // DEAL
            return self::create_single_cart_item($request, $user, $product, true);
        }
    
        // --------------------------------------------------
        // LIMITED DEAL
        // --------------------------------------------------
        $remaining_qty = max(0, $max_order_qty - $previous_order_qty);
    
        // SPLIT CASE
        if ($remaining_qty > 0 && $requested_qty > $remaining_qty) {
    
            // DEAL LINE
            $first = clone $request;
            $first['quantity'] = $remaining_qty;
            $first['max_order_status'] = 0;
            self::create_single_cart_item($first, $user, $product, true);
    
            // NORMAL LINE
            $second = clone $request;
            $second['quantity'] = $requested_qty - $remaining_qty;
            $second['max_order_status'] = 1;
            self::create_single_cart_item($second, $user, $product, false);
    
            return [
                'status' => 1,
                'message' => translate('successfully_added_two_line_items_due_to_order_limit'),
            ];
        }
    
        // ONLY DEAL QTY LEFT
        if ($remaining_qty > 0) {
            $request['max_order_status'] = 0;
            return self::create_single_cart_item($request, $user, $product, true);
        }
    
        // ONLY NORMAL DISCOUNT
        $request['max_order_status'] = 1;
        return self::create_single_cart_item($request, $user, $product, false);
    }



    
    //30-09-2025
    // public static function add_to_cart($request, $from_api = false)
    // {
    //     $user = Helpers::get_customer($request);
    //     $product = Product::find($request->id);
    //     $requested_qty = $request['quantity'];
    
    //     // Load resolved discount and max order qty
    //     $resolved_discount = json_decode($product->resolved_discount_json, true);
    //     $max_order_qty  = $resolved_discount['max_order_qty'] ?? 0;
    //     $start_date = isset($resolved_discount['start_date']) ? Carbon::parse($resolved_discount['start_date']) : null;
    //     $end_date = isset($resolved_discount['end_date']) ? Carbon::parse($resolved_discount['end_date']) : null;
    
    //     // Calculate total qty customer already ordered during promo period
    //     $previous_order_qty = 0;
    //     if ($user != 'offline' && $start_date && $end_date) {
    //         $previous_order_qty = OrderDetail::where('product_id', $product->id)
    //             ->whereHas('order', function($q) use ($user, $start_date, $end_date) {
    //                 $q->where('customer_id', $user->id)
    //                   ->whereBetween('created_at', [$start_date, $end_date]);
    //             })
    //             ->sum('qty');
    //     }
        
        

        
    //     $remaining_qty_for_resolved_discount = max(0, $max_order_qty - $previous_order_qty);
    
        
    //     if ($remaining_qty_for_resolved_discount > 0 && $requested_qty > $remaining_qty_for_resolved_discount) {
          
    //         $first_request = $request;
    //         $first_request['quantity'] = $remaining_qty_for_resolved_discount;
    //         $first_request['max_order_status'] = 0;
    //         error_log("[" . date('Y-m-d H:i:s') . "] First Request: " . json_encode($first_request) . PHP_EOL, 3, 'add_to_cart.txt');
    //         $cart_first = self::create_single_cart_item($first_request, $user, $product, true);
    
    //         $second_request = $request;
    //         $second_request['quantity'] = $requested_qty - $remaining_qty_for_resolved_discount;
    //         $second_request['max_order_status'] = 1;
    //         error_log("[" . date('Y-m-d H:i:s') . "] Second Request: " . json_encode($second_request) . PHP_EOL, 3, 'add_to_cart.txt');
    //         $cart_second = self::create_single_cart_item($second_request, $user, $product, false);
    
    //         return [
    //             'status' => 1,
    //             'message' => translate('successfully_added_two_line_items_due_to_order_limit'),
    //             // 'cart_keys' => [$cart_first['cart_key'], $cart_second['cart_key']],
    //             // 'cart_key' => $cart_first['cart_key'],
    //         ];
    //     } elseif ($remaining_qty_for_resolved_discount > 0) {
            
    //         $request['quantity'] = $requested_qty;
    //         $request['max_order_status'] = 0;
    //         error_log("[" . date('Y-m-d H:i:s') . "] Single Request (resolved discount): " . json_encode($request) . PHP_EOL, 3, 'add_to_cart.txt');
    //         return self::create_single_cart_item($request, $user, $product, true);
    //     } else {
            
    //         $request['quantity'] = $requested_qty;
    //         $request['max_order_status'] = 1;
    //         error_log("[" . date('Y-m-d H:i:s') . "] Single Request (product discount): " . json_encode($request) . PHP_EOL, 3, 'add_to_cart.txt');
    //         if($max_order_qty>0){
    //             return self::create_single_cart_item($request, $user, $product, false);
    //         }else{
    //             return self::create_single_cart_item($request, $user, $product, true);
    //         }
            
    //     }
    // }
    
    // public static function add_to_cart($request, $from_api = false)
    // {
    //     $user = Helpers::get_customer($request);
    //     $product = Product::find($request->id);
    //     $requested_qty = $request['quantity'];
    
    //     // Load resolved discount and max order qty
    //     $resolved_discount = json_decode($product->resolved_discount_json, true);
    //     $max_order_qty  = $resolved_discount['max_order_qty'] ?? 0;
    //     $start_date = isset($resolved_discount['start_date']) ? Carbon::parse($resolved_discount['start_date']) : null;
    //     $end_date = isset($resolved_discount['end_date']) ? Carbon::parse($resolved_discount['end_date']) : null;
    
    //     // Calculate total qty customer already ordered during promo period
    //     $previous_order_qty = 0;
    //     if ($user != 'offline' && $start_date && $end_date) {
    //         $previous_order_qty = OrderDetail::where('product_id', $product->id)
    //             ->whereHas('order', function($q) use ($user, $start_date, $end_date) {
    //                 $q->where('customer_id', $user->id)
    //                   ->whereBetween('created_at', [$start_date, $end_date]);
    //             })
    //             ->sum('qty');
    //     }
        
    //     $remaining_qty_for_resolved_discount = max(0, $max_order_qty - $previous_order_qty);
    
        
    //     if ($remaining_qty_for_resolved_discount > 0 && $requested_qty > $remaining_qty_for_resolved_discount) {
          
    //         $first_request = $request;
    //         $first_request['quantity'] = $remaining_qty_for_resolved_discount;
    //         $first_request['max_order_status'] = 0;
    //         error_log("[" . date('Y-m-d H:i:s') . "] First Request: " . json_encode($first_request) . PHP_EOL, 3, 'add_to_cart.txt');
    //         $cart_first = self::create_single_cart_item($first_request, $user, $product, true);
    
    //         $second_request = $request;
    //         $second_request['quantity'] = $requested_qty - $remaining_qty_for_resolved_discount;
    //         $second_request['max_order_status'] = 1;
    //         error_log("[" . date('Y-m-d H:i:s') . "] Second Request: " . json_encode($second_request) . PHP_EOL, 3, 'add_to_cart.txt');
    //         $cart_second = self::create_single_cart_item($second_request, $user, $product, false);
    
    //         return [
    //             'status' => 1,
    //             'message' => translate('successfully_added_two_line_items_due_to_order_limit'),
    //             'cart_keys' => [$cart_first['cart_key'], $cart_second['cart_key']],
    //             'cart_key' => $cart_first['cart_key'],
    //         ];
    //     } elseif ($remaining_qty_for_resolved_discount > 0) {
            
    //         $request['quantity'] = $requested_qty;
    //         $request['max_order_status'] = 0;
    //         error_log("[" . date('Y-m-d H:i:s') . "] Single Request (resolved discount): " . json_encode($request) . PHP_EOL, 3, 'add_to_cart.txt');
    //         return self::create_single_cart_item($request, $user, $product, true);
    //     } else {
            
    //         $request['quantity'] = $requested_qty;
    //         $request['max_order_status'] = 1;
    //         error_log("[" . date('Y-m-d H:i:s') . "] Single Request (product discount): " . json_encode($request) . PHP_EOL, 3, 'add_to_cart.txt');
    //         if($max_order_qty>0){
    //             return self::create_single_cart_item($request, $user, $product, false);
    //         }else{
    //             return self::create_single_cart_item($request, $user, $product, true);
    //         }
            
    //     }
    // }
    
    
    
    private static function create_single_cart_item($request, $user, $product, $apply_resolved_discount)
    {
        try {
            error_log("[" . date('Y-m-d H:i:s') . "] create_single_cart_item started for quantity: " . $request['quantity'] . PHP_EOL, 3, 'add_to_cart.txt');
    
            $notify = BusinessSetting::where('type', 'notify_me')->pluck('value')->first() ?? 0;
            $negative_qty_allow_to_order = Helpers::get_business_settings('negative_qty_allow_to_order') ?? 0;
            $str = '';
            $strvariant = '';
            $variations = [];
            $price = 0;
    
            // Color variations
            if ($request->has('color')) {
                $str = Color::where('code', $request['color'])->first()->name;
                error_log("Color found: " . $str . PHP_EOL, 3, 'add_to_cart.txt');
                $variations['color'] = $str;
            }
    
            // Choices variations
            $choices = [];
            foreach (json_decode($product->choice_options) as $choice) {
                $choices[$choice->name] = $request[$choice->name];
                $variations[$choice->title] = $request[$choice->name];
                $str .= ($str != '') ? '-' . str_replace(' ', '', $request[$choice->name]) : str_replace(' ', '', $request[$choice->name]);
            }
            error_log("Variant string built: " . $str . PHP_EOL, 3, 'add_to_cart.txt');
            
            // Variant SKU code
            foreach (json_decode($product->variation) as $variation) {
                if ($variation->type == $request[$choice->name]) {
                    $strvariant = ($strvariant != '') ? $strvariant . '-' . str_replace(' ', '', $variation->sku) : str_replace(' ', '', $variation->sku);
                }
            }
            error_log("Variant SKU code: " . $strvariant . PHP_EOL, 3, 'add_to_cart.txt');
            
            if ($user == 'offline') {
                // if (session()->has('offline_cart')) {
                //     $cart = session('offline_cart');
                //     $check = $cart->where('product_id', $request->id)->where('variant', $str)->where('max_order_status' , $request['max_order_status'] ?? 0)->first();
                //     if ($check) {
                //         error_log("Item already added in offline cart." . PHP_EOL, 3, 'add_to_cart.txt');
                //         return [
                //             'status' => 0,
                //             'message' => translate('already_added!')
                //         ];
                //     }
                // } else {
                //     $cart = collect();
                //     session()->put('offline_cart', $cart);
                // }
                if (session()->has('offline_cart')) {
                    $cart = session('offline_cart');
                    $check = $cart->where('product_id', $request->id)->where('variant', $str)->where('max_order_status' , $request['max_order_status'] ?? 0)->first();
                    if (isset($check) == false) {
                        $cart = collect();
                        $cart['id'] = time();
                    } else {
                        return [
                            'status' => 0,
                            'message' => translate('already_added!')
                        ];
                    }
                } else {
                    $cart = collect();
                    session()->put('offline_cart', $cart);
                }
            } else {
               

                
                $cart = Cart::where(['product_id' => $request->id, 'customer_id' => $user->id, 'variant' => $str,'max_order_status' => $request['max_order_status'] ?? 0])->first();
                if ($cart) {
                    error_log("Item already added in online cart." . PHP_EOL, 3, 'add_to_cart.txt');
                    return [
                        'status' => 0,
                        'message' => translate('already_added!')
                    ];
                }
                $cart = new Cart();
            }
    
            $cart['color'] = $request->has('color') ? $request['color'] : null;
            $cart['product_id'] = $product->id;
            $cart['product_type'] = $product->product_type;
            $cart['choices'] = json_encode($choices);
    
            if ($product['product_type'] == 'physical') {
                if ($product['current_stock'] < $request['quantity'] && $negative_qty_allow_to_order == 0) {
                    
                    // Added for notify me 
                    $customerId = $user->id ?? 0;
                    if (!is_null($customerId) && intval($notify) == 1) {
                        $existingNotification = NotifyMe::where('product_id', $product->id)
                                                        ->where('customer_id', $customerId)
                                                        ->where('notified', 0)
                                                        ->first();
                    
                        if (!$existingNotification) {
                            NotifyMe::create([
                                'product_id' => $product->id,
                                'variant_skucode' => null,
                                'customer_id' => $customerId,
                                'notified' => 0,
                            ]);
                    
                            return [
                                'status' => 0,
                                'message' => translate("This item is out of stock. We have registered your request to notify you once it's available.")
                            ];
                        }
                    
                        return [
                            'status' => 0,
                            'message' => translate('Thank you! You have already requested a notification for this item.')
                        ];
                    }
                    
                    error_log("Out of stock for quantity requested: " . $request['quantity'] . PHP_EOL, 3, 'add_to_cart.txt');
                    return [
                        'status' => 0,
                        'message' => translate('out_of_stock!')
                    ];
                }
            }
    
            $cart['variations'] = json_encode($variations);
            $cart['variant'] = $str;
            $cart['variant_skucode'] = $strvariant ?: NULL;
            
            $basePrice = $product->final_price ?? $product->unit_price;
    
            
            
            if ($str != null) {

                foreach (json_decode($product->variation) as $variant) {
            
                    if ($variant->type == $str) {
            
                        // ✅ CUSTOMER PRICE + VARIANT DIFFERENCE
                        $price = $basePrice + ($variant->price - $product->unit_price);
            
                        // ---------- STOCK CHECK (UNCHANGED) ----------
                        if ($variant->qty < $request['quantity'] && $negative_qty_allow_to_order == 0) {
            
                            $customerId = $user->id ?? 0;
            
                            if (!is_null($customerId) && intval($notify) == 1) {
            
                                $existingNotification = NotifyMe::where('product_id', $product->id)
                                    ->where('customer_id', $customerId)
                                    ->where('variant_skucode', $variant->sku)
                                    ->where('notified', 0)
                                    ->first();
            
                                if (!$existingNotification) {
                                    NotifyMe::create([
                                        'product_id'       => $product->id,
                                        'customer_id'      => $customerId,
                                        'variant_skucode'  => $variant->sku,
                                        'notified'         => 0
                                    ]);
            
                                    return [
                                        'status'  => 0,
                                        'message' => translate(
                                            'This item is out of stock. We have registered your request to notify you once it\'s available.'
                                        )
                                    ];
                                }
            
                                return [
                                    'status'  => 0,
                                    'message' => translate('Thank you! You have already requested a notification for this item.')
                                ];
                            }
            
                            return [
                                'status'  => 0,
                                'message' => translate('out_of_stock!')
                            ];
                        }
                    }
                }
            
            } else {
                // ✅ CUSTOMER PRICE FALLBACK
                $price = $basePrice;
            }

            error_log("Price calculated: " . $price . PHP_EOL, 3, 'add_to_cart.txt');
    
            // ---------------- DISCOUNT ----------------
            if ($apply_resolved_discount) {
                $discount = Helpers::get_product_discount($product, $price, true);
            } else {
                $discount = Helpers::get_product_discount($product, $price, false);
            }
    
            if (!empty($product->final_discount) && $product->final_discount == 1) {
                $discount = 0;
            }

            $discounted_price = $price - $discount;
    
            if ($product['tax_model'] == 'exclude') {
                $tax = Helpers::tax_calculation($discounted_price, $product['tax'], 'percent');
                $final_price = $discounted_price + $tax;
            } elseif ($product['tax_model'] === 'include') {
                $tax = Helpers::tax_calculation($discounted_price, $product['tax'], 'percent_include');
                $final_price = $discounted_price;  // tax included
            } else {
                $tax = 0;
                $final_price = $discounted_price;
            }
            error_log("Tax calculated: " . $tax . PHP_EOL, 3, 'add_to_cart.txt');
    
            // Cart grouping logic
            if ($user == 'offline') {
                $check = session('offline_cart');
                $cart_check = $check->where('seller_id', ($product->added_by == 'admin') ? 1 : $product->user_id)
                    ->where('seller_is', $product->added_by)->first();
            } else {
                $cart_check = Cart::where([
                    'customer_id' => $user->id,
                    'seller_id' => ($product->added_by == 'admin') ? 1 : $product->user_id,
                    'seller_is' => $product->added_by
                ])->first();
            }
    
            if (isset($cart_check)) {
                $cart['cart_group_id'] = $cart_check['cart_group_id'];
            } else {
                $cart['cart_group_id'] = ($user == 'offline' ? 'offline' : $user->id) . '-' . Str::random(5) . '-' . time();
            }
            $cart['branch_id'] = $product->branch_id ?? 1;
            $cart['max_order_status'] = $request['max_order_status'] ?? 0;
            $cart['customer_id'] = $user->id ?? 0;
            $cart['quantity'] = $request['quantity'];
            $cart['mrp_price'] = $product->mrp_price;
            $cart['price'] = $price;
            $cart['mrp_price'] = $product->mrp_price??0;
            $cart['tax'] = $tax;
            $cart['tax_model'] = $product->tax_model;
            $cart['slug'] = $product->slug;
            $cart['name'] = $product->name;
            $cart['discount'] = $discount;
            $cart['thumbnail'] = $product->thumbnail;
            $cart['seller_id'] = ($product->added_by == 'admin') ? 1 : $product->user_id;
            $cart['seller_is'] = $product->added_by;
    
            $cart['shipping_cost'] = $product->product_type == 'physical'
                ? CartManager::get_shipping_cost_for_product_category_wise($product, $request['quantity'])
                : 0;
    
            if ($product->added_by == 'seller') {
                $cart['shop_info'] = Shop::where(['seller_id' => $product->user_id])->first()->name;
            } else {
                $cart['shop_info'] = Helpers::get_business_settings('company_name');
            }
    
            $shippingMethod = Helpers::get_business_settings('shipping_method');
            if ($shippingMethod == 'inhouse_shipping') {
                $admin_shipping = ShippingType::where('seller_id', 0)->first();
                $shipping_type = isset($admin_shipping) ? $admin_shipping->shipping_type : 'order_wise';
            } else {
                if ($product->added_by == 'admin') {
                    $admin_shipping = ShippingType::where('seller_id', 0)->first();
                    $shipping_type = isset($admin_shipping) ? $admin_shipping->shipping_type : 'order_wise';
                } else {
                    $seller_shipping = ShippingType::where('seller_id', $product->user_id)->first();
                    $shipping_type = isset($seller_shipping) ? $seller_shipping->shipping_type : 'order_wise';
                }
            }
            $cart['shipping_type'] = $shipping_type;
    
            if ($user == 'offline') {
                // $offline_cart = session('offline_cart');
                // $offline_cart->push($cart);
                // session()->put('offline_cart', $offline_cart);
                // $cart_key = $cart['id'];
                
                $offline_cart = collect(session('offline_cart', []));
        
                // If multiple branches exist in cart
                $branchesInCart = $offline_cart->pluck('branch_id')->unique();
            
                if ($branchesInCart->count() > 0 && !$branchesInCart->contains($product->branch_id)) {
                    // Remove all items except current branch
                    $offline_cart = $offline_cart->filter(function ($item) use ($product) {
                        return $item['branch_id'] == $product->branch_id;
                    });
            
                    // Flash notification to show in frontend
                    session()->flash('branch_switched', translate('Products from other branches have been removed. The current item has been added to your cart.'));
                }
            
                // Add new product
                $offline_cart->push($cart);
                session()->put('offline_cart', $offline_cart);
            
                $cart_key = $cart['id'];
            } else {
                $existing_cart = Cart::where('customer_id', $user->id)->get();

                if ($existing_cart->count() > 0) {
                    // Get unique branch IDs in the cart
                    $branchesInCart = $existing_cart->pluck('branch_id')->unique();
            
                    // If multiple branches or not matching current branch
                    if ($branchesInCart->count() > 1 || !$branchesInCart->contains($product->branch_id)) {
            
                        // Delete all other branch products
                        \App\Model\Cart::where('customer_id', $user->id)
                            ->where('branch_id', '!=', $product->branch_id)
                            ->delete();
                        $cart->save();
                        $cart_key = $cart->id;
                        // Optional message
                        return [
                            'status' => 2,
                            'message' => translate('Products from other branches have been removed successfully. The current item has been added to your cart.'),
                            'cart_key' => $cart->id,
                        ];
                    }
                }
            
                // Add new product
                $cart->save();
                $cart_key = $cart->id;
                // $cart->save();
                // $cart_key = $cart->id;
            }
    
            //error_log("Cart saved with key: " . $cart_key . PHP_EOL, 3, 'add_to_cart.txt');
    
            return [
                'status' => 1,
                'message' => translate('successfully_added!'),
                'cart_key' => $cart_key,
            ];
        } catch (\Exception $ex) {
            error_log("Exception in create_single_cart_item: " . $ex->getMessage() . PHP_EOL, 3, 'add_to_cart.txt');
            return [
                'status' => 0,
                'message' => translate($ex->getMessage())
            ];
        }
    }

    // public static function update_cart_qty($request)
    // {
    //     $user = Helpers::get_customer($request);
    //     $status = 1;
    //     $qty = 0;
    //     $cart = Cart::where(['id' => $request->key, 'customer_id' => $user->id])->first();
    //     $cart_group_id =$cart->cart_group_id;
    //     $free_shipping_limit_cost = Helpers::get_business_settings('free_delivery_order_amount');
    //     $grand_total = CartManager::cart_grand_total_without_shipping_cost();
    //     $total_amount = BackEndHelper::usd_to_currency($grand_total - (session()->has('coupon_discount') ? session('coupon_discount') : 0));
    //     if (floatval($total_amount) > floatval($free_shipping_limit_cost)) {
    //         DB::table('cart_shippings')->updateOrInsert(
    //             ['cart_group_id' => $cart_group_id], // Search condition
    //             [
    //                 'shipping_cost' => 0,
    //                 'shipping_method_id' => 0,
    //                 'updated_at' => now(), // Add if your table has timestamps
    //                 'created_at' => now(), // Only used on insert
    //             ]
    //         );
    //     }
        
    //     $product = Product::find($cart['product_id']);
    //     $count = count(json_decode($product->variation));
    //     if ($count) {
    //         for ($i = 0; $i < $count; $i++) {
    //             if (json_decode($product->variation)[$i]->type == $cart['variant']) {
    //                 if (json_decode($product->variation)[$i]->qty < $request->quantity) {
    //                     $status = 0;
    //                     $qty = $cart['quantity'];
    //                 }
    //             }
    //         }
    //     } else if (($product['product_type'] == 'physical') && $product['current_stock'] < $request->quantity) {
    //         $status = 0;
    //         $qty = $cart['quantity'];
    //     }

    //     if ($status) {
    //         $qty = $request->quantity;
    //         $cart['quantity'] = $request->quantity;
    //         $cart['shipping_cost'] =  CartManager::get_shipping_cost_for_product_category_wise($product,$request->quantity);
    //     }

    //     $cart->save();

    //     return [
    //         'status' => $status,
    //         'qty' => $qty,
    //         'message' => $status == 1 ? translate('successfully_updated!') : translate('sorry_stock_is_limited')
    //     ];
    // }

    public static function update_cart_qty($request)
    {
        $user = Helpers::get_customer($request);
        $cart = Cart::where(['id' => $request->key, 'customer_id' => $user->id])->first();
        if (!$cart) {
            return [
                'status' => 0,
                'qty'    => 0,
                'message'=> translate('Cart item not found'),
            ];
        }
        $product = Product::find($cart->product_id);
    
        // load promo limit
        $resolved = json_decode($product->resolved_discount_json, true);
        $max_order_qty = $resolved['max_order_qty'] ?? 0;
        $start_date = isset($resolved['start_date']) ? Carbon::parse($resolved['start_date']) : null;
        $end_date   = isset($resolved['end_date'])   ? Carbon::parse($resolved['end_date'])   : null;
    
        // qty already bought by this customer during promo window
        $previous_order_qty = 0;
        if ($max_order_qty > 0 && $start_date && $end_date) {
            $previous_order_qty = OrderDetail::where('product_id', $product->id)
                ->whereHas('order', function ($q) use ($user, $start_date, $end_date) {
                    $q->where('customer_id', $user->id)
                      ->whereBetween('created_at', [$start_date, $end_date]);
                })
                ->sum('qty');
        }
    
        // qty available for resolved discount
        $remaining = max(0, $max_order_qty - $previous_order_qty);
    
        // current requested new quantity for this cart row
        $newQty = (int) $request->quantity;
    
        // find other cart row for this same product (if any) with opposite max_order_status
        $otherLine = Cart::where([
            'customer_id' => $user->id,
            'product_id'  => $product->id,
            'variant'     => $cart->variant
        ])
        ->where('id', '<>', $cart->id)
        ->where('max_order_status', $cart->max_order_status == 0 ? 1 : 0)
        ->first();
    
        /**
         * HANDLE INCREASES (when newQty > old)
         */
        if ($max_order_qty > 0 && $newQty > $cart->quantity) {
            if ($cart->max_order_status == 0) {
                // compute allowed qty in promo row
                $canPromo = min($remaining, $newQty);
                if ($canPromo < $newQty) {
                    // overflow part -> goes to regular row
                    $overflow = $newQty - $canPromo;
                
                    // only set promo qty if > 0
                    if ($canPromo > 0) {
                        $cart->quantity = $canPromo;
                    } else {
                        $cart->quantity = 0; // optional, or keep old qty
                    }
                
                    if ($overflow > 0) {
                        if ($otherLine) {
                            // just increase existing second row
                            $otherLine->quantity += $overflow;
                            $otherLine->save();
                        } elseif ($canPromo > 0) {
                            // clone row as new line only if promo not fully exhausted
                            $clone = $cart->replicate(['id']);
                            if ($product->discount_type == 'flat') {
                                $clone->discount = $product->discount ?? 0;
                            } else {
                                $discount = Helpers::get_product_discount($product, $clone->price, false);
                                $clone->discount = $discount ?? 0;
                            }
                
                            $clone->quantity = $overflow;
                            $clone->max_order_status = 1;
                            $clone->save();
                        } else {
                            // promo fully exhausted → move qty directly into regular row
                            $cart->max_order_status = 1;
                            $cart->quantity = $overflow;
                        }
                    }
                } else {
                    // all fits into promo row
                    $cart->quantity = $newQty;
                }

            } else {
                // we are editing the regular row directly, just set new qty
                $cart->quantity = $newQty;
            }
        }
    
        /**
         * HANDLE DECREASES (when newQty < old)
         * priority: deduct from regular row (max_order_status = 1) first
         */
        elseif ($max_order_qty > 0 && $newQty < $cart->quantity) {
            $diff = $cart->quantity - $newQty;
    
            if ($cart->max_order_status == 0 && $otherLine) {
                // try to reduce other line first
                $reduce = min($otherLine->quantity, $diff);
                $otherLine->quantity -= $reduce;
                if ($otherLine->quantity == 0) $otherLine->delete();
                else $otherLine->save();
    
                // left over reduce from this row
                $cart->quantity = $cart->quantity - ($diff - $reduce);
            } else {
                $cart->quantity = $newQty;
            }
        } else {
            // no promo rule, simply assign
            $cart->quantity = $newQty;
        }
    
        // after adjusting, run your stock/variant validation & shipping recalculation
        if ($product->product_type == 'physical' && $product->current_stock < $cart->quantity) {
            return ['status'=>0,'qty'=>$cart->quantity,'message'=>translate('sorry_stock_is_limited')];
        }
    
        $cart->shipping_cost = CartManager::get_shipping_cost_for_product_category_wise($product, $cart->quantity);
        $cart->save();
    
        return ['status'=>1,'qty'=>$cart->quantity,'message'=>translate('successfully_updated!')];
    }




    public static function get_shipping_cost_for_product_category_wise($product,$qty)
    {
        $shippingMethod = Helpers::get_business_settings('shipping_method');
        $cost = 0;

        if($shippingMethod == 'inhouse_shipping')
        {
            $admin_shipping = ShippingType::where('seller_id',0)->first();
            $shipping_type = isset($admin_shipping)==true?$admin_shipping->shipping_type:'order_wise';

        }else{
            if($product->added_by == 'admin'){
                $admin_shipping = ShippingType::where('seller_id',0)->first();
                $shipping_type = isset($admin_shipping)==true?$admin_shipping->shipping_type:'order_wise';
            }else{
                $seller_shipping = ShippingType::where('seller_id',$product->user_id)->first();
                $shipping_type = isset($seller_shipping)==true? $seller_shipping->shipping_type:'order_wise';
            }
        }

        if($shipping_type == 'category_wise')
        {
            $categoryID = 0;
            foreach(json_decode($product->category_ids) as $ct)
            {
                if($ct->position == 1)
                {
                    $categoryID = $ct->id;
                }
            }

            if ($shippingMethod == 'inhouse_shipping') {
                $category_shipping_cost = CategoryShippingCost::where('seller_id',0)->where('category_id',$categoryID)->first();
            } else {
                if($product->added_by == 'admin'){
                    $category_shipping_cost = CategoryShippingCost::where('seller_id',0)->where('category_id',$categoryID)->first();
                }else{
                    $category_shipping_cost = CategoryShippingCost::where('seller_id',$product->user_id)->where('category_id',$categoryID)->first();
                }
            }



            if($category_shipping_cost->multiply_qty == 1)
            {
                $cost = $qty * $category_shipping_cost->cost;
            }else{
                $cost = $category_shipping_cost->cost;
            }


        }else if($shipping_type == 'product_wise'){

            if($product->multiply_qty == 1)
            {
                $cost = $qty * $product->shipping_cost;
            }else{
                $cost = $product->shipping_cost;
            }
        }else{
            $cost = 0;
        }

        return $cost;
    }
    
    public static function cart_grand_total_without_shipping_cost($cart_group_id = null)
    {
        $cart = CartManager::get_cart($cart_group_id);
        //$shipping_cost = CartManager::get_shipping_cost($cart_group_id);
        $shipping_cost = 0;
        $total = 0;
        if (!empty($cart)) {
            foreach ($cart as $item) {
                $tax = $item['tax_model']=='include'? 0 : $item['tax'];
                $product_subtotal = ($item['price'] * $item['quantity'])
                    + ($tax * $item['quantity'])
                    - $item['discount'] * $item['quantity'];
                $total += $product_subtotal;
            }
            $total += $shipping_cost;
        }
        return $total;
    }
    
     public static function get_platform_charges($cart_group_id = null)
    {
        $cart = CartManager::get_cart($cart_group_id);
        // $platform_percentage = Helpers::get_business_settings('platform_percentage') ?? 0; 
        // return max(0, $platform_percentage);
        // Take branch_id from first cart item
        $branch_id = $cart[0]->branch_id ?? 1;
    
        $platformRecord = PlatformFeeSettings::where('branch_id', $branch_id)->first();
        if ($platformRecord && $platformRecord->platform_percentage !== null) {
            return max(0, $platformRecord->platform_percentage);
        }
    
        // Fallback to business settings if branch value not available
        $fallback = Helpers::get_business_settings('platform_percentage') ?? 0;
    
        return max(0, $fallback);
    }
    
    // public static function update_cart_prices($user_id)
    // {
    //     $cart_items = Cart::where('customer_id', $user_id)->get();
    
    //     foreach ($cart_items as $cart) {
    //         $existsNormal = Cart::where('customer_id', $user_id)
    //             ->where('product_id', $cart->product_id)
    //             ->where('variant', $cart->variant)
    //             ->where('max_order_status', 1)
    //             ->exists();
    //         // $product = Product::find($cart->product_id);
    //         $product = Product::query()
    //         ->withCustomerPrice($cart->branch_id, $user_id ?? 0)
    //         ->where('products.branch_id', $cart->branch_id)
    //         ->where('products.id', $cart->product_id)
    //         ->active()
    //         ->firstOrFail();
    
    //         if (!$product) continue;
    
    //         $variant_key = $cart->variant;
    //         $variation_price = null;
    //         $current_stock = $product->current_stock;
    
    //         if ($variant_key && $product->variation) {
    //             foreach (json_decode($product->variation) as $variant) {
    //                 if ($variant->type == $variant_key) {
    //                     $variation_price = $variant->price;
    //                     $current_stock = $variant->qty;
    //                     break;
    //                 }
    //             }
    //         }
    
    //         $price = $variation_price ?? $product->unit_price;
    
    //         // Check discount
    //         $discount = 0;
    //         // $pro_discount = $cart->max_order_status==1 && ()? $product : json_decode($product->resolved_discount_json, true);
    //         // if ($pro_discount['discount_type'] === 'percent') {
    //         //     $discount = ($price * $pro_discount['discount']) / 100;
    //         // } else {
    //         //     $discount = $pro_discount['discount'];
    //         // }
    //         if ($cart->max_order_status == 0 && $existsNormal) {
    //             $discount = Helpers::get_product_discount($product, $price, false);
    //         }else{
    //             $discount = Helpers::get_product_discount($product, $price, true);
    //         }
    
    //         $discounted_price = $price - $discount;
    
    //         if ($product->tax_model === 'exclude') {
    //             $tax = Helpers::tax_calculation($discounted_price, $product->tax, 'percent');
    //             $final_price = $discounted_price + $tax;
    //         } else {
    //             $tax = Helpers::tax_calculation($discounted_price, $product->tax, 'percent_include');
    //             $final_price = $discounted_price;
    //         }
    
    //         // Update cart item
    //         $cart->price = $price;
    //         $cart->discount = $discount;
    //         $cart->tax = $tax;
    //         $cart->save();
    //     }
    // }
    
    // public static function update_cart_prices($user_id)
    // {
    //     $cart_items = Cart::where('customer_id', $user_id)->get();
    
    //     foreach ($cart_items as $cart) {
    
    //         $existsNormal = Cart::where('customer_id', $user_id)
    //             ->where('product_id', $cart->product_id)
    //             ->where('variant', $cart->variant)
    //             ->where('max_order_status', 1)
    //             ->exists();
    
    //         // 🔑 Load product WITH customer price
    //         $product = Product::query()
    //             ->withCustomerPrice($cart->branch_id, $user_id)
    //             ->where('products.id', $cart->product_id)
    //             ->where('products.branch_id', $cart->branch_id)
    //             ->active()
    //             ->first();
    
    //         if (!$product) {
    //             continue;
    //         }
    
    //         // ✅ CUSTOMER BASE PRICE
    //         $basePrice = $product->final_price ?? $product->unit_price;
    
    //         $variant_key     = $cart->variant;
    //         $variation_price = null;
    //         $current_stock   = $product->current_stock;
    
    //         // 🔁 VARIANT HANDLING
    //         if ($variant_key && $product->variation) {
    //             foreach (json_decode($product->variation) as $variant) {
    //                 if ($variant->type === $variant_key) {
    //                     $variation_price = $variant->price;
    //                     $current_stock   = $variant->qty;
    //                     break;
    //                 }
    //             }
    //         }
    
    //         // ✅ FINAL PRICE CALCULATION
    //         if ($variation_price !== null) {
    //             // customer price + variant difference
    //             $price = $basePrice + ($variation_price - $product->unit_price);
    //         } else {
    //             $price = $basePrice;
    //         }
    
    //         // 🛑 SAFETY
    //         if ($price < 0) {
    //             $price = 0;
    //         }
    
    //         // 💸 DISCOUNT LOGIC (UNCHANGED)
    //         if ($cart->max_order_status == 0 && $existsNormal) {
    //             $discount = Helpers::get_product_discount($product, $price, false);
    //         } else {
    //             $discount = Helpers::get_product_discount($product, $price, true);
    //         }
    
    //         $discounted_price = $price - $discount;
    
    //         // 🧾 TAX CALCULATION
    //         if ($product->tax_model === 'exclude') {
    //             $tax = Helpers::tax_calculation($discounted_price, $product->tax, 'percent');
    //             $final_price = $discounted_price + $tax;
    //         } else {
    //             $tax = Helpers::tax_calculation($discounted_price, $product->tax, 'percent_include');
    //             $final_price = $discounted_price;
    //         }
    
    //         // 💾 UPDATE CART
    //         $cart->price    = round($price, 2);
    //         $cart->discount = round($discount, 2);
    //         $cart->tax      = round($tax, 2);
    //         $cart->save();
    //     }
    // }
    
    //     price_change_status	Meaning
    // 0	No change
    // 2	Product deleted / inactive
    // 3	Variant disabled
    // 4	Out of stock
    // 5	Price increased
    // 6	Price decreased
    
    
    public static function update_cart_prices($user_id)
    {
        $logFile = storage_path('logs/updatecartprices.log');
    
        error_log(
            "\n===== UPDATE CART PRICES START | user_id={$user_id} =====\n",
            3,
            $logFile
        );
    
        $cart_items = Cart::where('customer_id', $user_id)->get();
    
        foreach ($cart_items as $cart) {
    
            error_log(
                "[CART] id={$cart->id}, product_id={$cart->product_id}, variant={$cart->variant}\n",
                3,
                $logFile
            );
    
            $old_price    = $cart->price;
            $old_discount = $cart->discount;
            $old_tax      = $cart->tax;
    
            $product = Product::query()
                ->withCustomerPrice($cart->branch_id, $user_id)
                ->where('products.id', $cart->product_id)
                ->where('products.branch_id', $cart->branch_id)
                ->active()
                ->first();
    
            // ❌ PRODUCT REMOVED / INACTIVE
            if (!$product) {
                error_log("[ERROR] Product removed or inactive\n", 3, $logFile);
                $cart->price_change_status = 2;
                $cart->save();
                continue;
            }
    
            // 🔹 BASE PRICE
            $basePrice = $product->final_price ?? $product->unit_price;
            $variant_price = null;
            $current_stock = $product->current_stock;
    
            error_log("[PRICE] basePrice={$basePrice}\n", 3, $logFile);
    
            if ($cart->variant && $product->variation) {
                foreach (json_decode($product->variation) as $variant) {
                    if ($variant->type === $cart->variant) {
    
                        if (isset($variant->variantStatus) && $variant->variantStatus == 0) {
                            error_log("[ERROR] Variant disabled: {$cart->variant}\n", 3, $logFile);
                            $cart->price_change_status = 3;
                            $cart->save();
                            continue 2;
                        }
    
                        $variant_price = $variant->price;
                        $current_stock = $variant->qty;
    
                        error_log(
                            "[VARIANT] price={$variant_price}, stock={$current_stock}\n",
                            3,
                            $logFile
                        );
                        break;
                    }
                }
            }
    
            // ❌ OUT OF STOCK
            if ($product->product_type === 'physical' && $current_stock < 1) {
                error_log("[ERROR] Out of stock\n", 3, $logFile);
                $cart->price_change_status = 4;
                $cart->save();
                continue;
            }
            
            if ($product->product_type === 'physical' && $current_stock > 0) {
                error_log("[StockIN] StockIN\n", 3, $logFile);
                $cart->price_change_status = 0;
            }
    
            // 🔹 FINAL PRICE
            $price = $variant_price !== null
                ? $basePrice + ($variant_price - $product->unit_price)
                : $basePrice;
    
            if ($price < 0) {
                $price = 0;
            }
    
            error_log("[FINAL PRICE] {$price}\n", 3, $logFile);
    
            // 🔹 DISCOUNT
            $useResolvedDiscount = ($cart->max_order_status == 0);
    
            $discount = Helpers::get_product_discount(
                $product,
                $price,
                $useResolvedDiscount
            );
    
            error_log(
                "[DISCOUNT] amount={$discount}, resolved=" . ($useResolvedDiscount ? 'yes' : 'no') . "\n",
                3,
                $logFile
            );
    
            // 🔹 TAX
            if ($product->tax_model == 'exclude') {
                $tax = Helpers::tax_calculation($price - $discount, $product->tax, 'percent');
            } else {
                $tax = Helpers::tax_calculation($price - $discount, $product->tax, 'percent_include');
            }
    
            error_log("[TAX] {$tax}\n", 3, $logFile);
    
            // 🔔 PRICE CHANGE DETECTION
            if (round($price, 2) != round($old_price, 2)) {
                $cart->price_change_status = ($price > $old_price) ? 5 : 6;
                $cart->old_price = $old_price;
                $cart->price_variation = round($price - $old_price, 2);
    
                error_log(
                    "[PRICE CHANGE] old={$old_price}, new={$price}, diff={$cart->price_variation}\n",
                    3,
                    $logFile
                );
            }
    
            $cart->price    = round($price, 2);
            $cart->discount = round($discount, 2);
            $cart->tax      = round($tax, 2);
            $cart->save();
    
            error_log("[SAVED]\n", 3, $logFile);
        }
    
        error_log(
            "===== UPDATE CART PRICES END | user_id={$user_id} =====\n",
            3,
            $logFile
        );
    }


    
    public static function update_offline_cart_prices()
    {
        if (!session()->has('offline_cart')) return;
    
        $cart_items = session('offline_cart');
        $updated_cart = collect();
    
        foreach ($cart_items as $cart) {
            $product = Product::find($cart['product_id']);
            if (!$product) continue;
    
            $variant_key = $cart['variant'];
            $price = $product->unit_price;
    
            if ($variant_key && $product->variation) {
                foreach (json_decode($product->variation) as $variant) {
                    if ($variant->type == $variant_key) {
                        $price = $variant->price;
                        break;
                    }
                }
            }
    
           
            $useResolvedDiscount = ($cart->max_order_status == 0);
    
            $discount = Helpers::get_product_discount(
                $product,
                $price,
                $useResolvedDiscount
            );
    
            $discounted_price = $price - $discount;
    
            $tax = $product->tax_model === 'exclude'
                ? Helpers::tax_calculation($discounted_price, $product->tax, 'percent')
                : Helpers::tax_calculation($discounted_price, $product->tax, 'percent_include');
    
            $cart['price'] = $price;
            $cart['discount'] = $discount;
            $cart['tax'] = $tax;
    
            $updated_cart->push($cart);
        }
    
        session()->put('offline_cart', $updated_cart);
    }


    public static function reorder_add_to_cart($data, $from_api = false)
    {
        $price = 0;
        session()->forget('address_id');
        $user = auth('customer');
        $product = Product::find($data['product_id']);
    
        // Remove any old subscription cart for the same product
        Cart::where([
            'product_id' => $data['product_id'],
            'customer_id' => $data['customer_id'],
            'subscribe_status' => 1
        ])->delete();
    
        // Check quantity limit within duration
        $max_qty_duration_check = Helpers::get_business_settings('max_qty_limit_in_duration');
        $negative_qty_allow_to_order = Helpers::get_business_settings('negative_qty_allow_to_order');
        if ($max_qty_duration_check == 1) {
            if ($product->maximum_no_of_qty != 0 && $product->duration_of_max_no_of_qty != 0) {
                $current_day = date('Y-m-d', strtotime(now()));
                $before_date = date('Y-m-d', strtotime('-' . $product->duration_of_max_no_of_qty . ' day'));
    
                $all_update = DB::table('orders as o')
                    ->join('order_details as od', 'o.id', '=', 'od.order_id')
                    ->selectRaw('SUM(od.qty) AS product_quantity')
                    ->where('o.customer_id', $data['customer_id'])
                    ->where('od.product_id', $data['product_id'])
                    ->whereBetween(DB::raw('DATE(od.created_at)'), [$before_date, $current_day])
                    ->get();
    
                $cal_qty = 0;
                foreach ($all_update as $rec_data) {
                    $cal_qty += $rec_data->product_quantity;
                }
    
                $bal_qty = $product->maximum_no_of_qty - $cal_qty;
                if ($bal_qty <= 0 || $bal_qty < $data['quantity']) {
                    return [
                        'status' => 0,
                        'message' => translate('you are eligible for only ' . max($bal_qty, 0) . ' quantity!')
                    ];
                }
            }
        }
    
        // Existing cart check
        $cart = Cart::where([
            'product_id' => $data['product_id'],
            'customer_id' => $data['customer_id'],
            'variant' => $data['variant']
        ])->first();
    
        if (!$cart) {
            $cart = new Cart();
        } else {
            $status = 1;
            $product = Product::find($cart['product_id']);
            $variations = json_decode($product->variation);
    
            if (count($variations)) {
                foreach ($variations as $variation) {
                    if ($variation->type == $cart['variant']) {
                        if (isset($variation->variantStatus) && $variation->variantStatus == 0) {
                            return [
                                'status' => 0,
                                'message' => translate('Temporarily not available!')
                            ];
                        }
                        if ($variation->qty < $data['quantity'] && $negative_qty_allow_to_order == 0) {
                            return [
                                'status' => 0,
                                'message' => translate('out_of_stock!')
                            ];
                        }
                    }
                }
            } elseif ($product['product_type'] == 'physical' && $product['current_stock'] < $data['quantity'] && $negative_qty_allow_to_order == 0) {
                return [
                    'status' => 0,
                    'message' => translate('out_of_stock!')
                ];
            }
    
            $cart['quantity'] = $data['quantity'];
            $cart['shipping_cost'] = CartManager::get_shipping_cost_for_product_category_wise($product, $data['quantity']);
            $cart->save();
            return 0;
        }
    
        // ✅ Out of stock check before adding to cart
        if ($product['product_type'] == 'physical' && $product['current_stock'] < $data['quantity'] && $negative_qty_allow_to_order == 0) {
            return [
                'status' => 0,
                'message' => translate('out_of_stock!')
            ];
        }
    
        $cart['color'] = $data['color'] ?? null;
        $cart['product_id'] = $product->id;
        $cart['product_type'] = $product->product_type;
        $cart['choices'] = $data['choices'] ?? [];
        $cart['variations'] = $data['variations'];
        $cart['variant'] = $data['variant'];
        $cart['variant_skucode'] = null;
    
        // Variant-level validation
        $price = $product->unit_price;
        $variations = json_decode($product->variation);
    
        if ($data['variant'] != null && count($variations)) {
            foreach ($variations as $variation) {
                if ($variation->type == $data['variant']) {
                    if (isset($variation->variantStatus) && $variation->variantStatus == 0) {
                        return [
                            'status' => 0,
                            'message' => translate('Temporarily unavailable!')
                        ];
                    }
                    if ($variation->qty < $data['quantity'] && $negative_qty_allow_to_order == 0) {
                        return [
                            'status' => 0,
                            'message' => translate('out_of_stock!')
                        ];
                    }
                    $price = $variation->price;
                }
            }
        }
    
        $tax = Helpers::tax_calculation($price, $product['tax'], 'percent');
    
        // Generate group id
        if ($user == 'offline') {
            $check = session('offline_cart');
            $cart_check = $check->where('seller_id', ($product->added_by == 'admin') ? 1 : $product->user_id)
                ->where('seller_is', $product->added_by)->first();
        } else {
            $cart_check = Cart::where([
                'customer_id' => $data['customer_id'],
                'seller_id' => ($product->added_by == 'admin') ? 1 : $product->user_id,
                'seller_is' => $product->added_by
            ])->first();
        }
    
        $cart['cart_group_id'] = isset($cart_check)
            ? $cart_check['cart_group_id']
            : (($user == 'offline' ? 'offline' : $data['customer_id']) . '-' . Str::random(5) . '-' . time());
    
        $cart['customer_id'] = $data['customer_id'] ?? 0;
        $cart['quantity'] = $data['quantity'];
        $cart['price'] = $price;
        $cart['purchase_price'] = $product->purchase_price;
        $cart['mrp_price'] = $product->mrp_price;
        $cart['tax'] = $tax;
        $cart['tax_model'] = $product->tax_model;
        $cart['slug'] = $product->slug;
        $cart['name'] = $product->name;
        $cart['discount'] = Helpers::get_product_discount($product, $price);
        $cart['thumbnail'] = $product->thumbnail;
        $cart['seller_id'] = ($product->added_by == 'admin') ? 1 : $product->user_id;
        $cart['seller_is'] = $product->added_by;
        $cart['shipping_cost'] = $product->product_type == 'physical'
            ? CartManager::get_shipping_cost_for_product_category_wise($product, $data['quantity'])
            : 0;
    
        $cart['shop_info'] = $product->added_by == 'seller'
            ? Shop::where(['seller_id' => $product->user_id])->first()->name
            : Helpers::get_business_settings('company_name');
    
        // Determine shipping type
        $shippingMethod = Helpers::get_business_settings('shipping_method');
        if ($shippingMethod == 'inhouse_shipping') {
            $admin_shipping = ShippingType::where('seller_id', 0)->first();
            $shipping_type = $admin_shipping->shipping_type ?? 'order_wise';
        } else {
            if ($product->added_by == 'admin') {
                $admin_shipping = ShippingType::where('seller_id', 0)->first();
                $shipping_type = $admin_shipping->shipping_type ?? 'order_wise';
            } else {
                $seller_shipping = ShippingType::where('seller_id', $product->user_id)->first();
                $shipping_type = $seller_shipping->shipping_type ?? 'order_wise';
            }
        }
    
        $cart['shipping_type'] = $shipping_type;
        $cart['max_order_status'] = $data['max_order_status'] ?? 1;
        $cart['branch_id'] = $product->branch_id;
        try {
            $cart->save();
        } catch (\Exception $e) {
            return 0;
        }
    
        return [
            'status' => 1,
            'message' => translate('successfully_added!')
        ];
    }
    
    
    public static function get_free_delete_product_icon($cart_group_id = null)
    {
       // Retrieve cart
        $cart = CartManager::get_cart($cart_group_id);
    
        // If no cart found return fallback
        if ($cart->isEmpty()) {
            return max(0, Helpers::get_business_settings('free_product_delete_icon') ?? 0);
        }
    
        // Extract branch id
        $branch_id = $cart[0]->branch_id ?? 1;
    
        // If no branch found return fallback
        if (!$branch_id) {
            return max(0, Helpers::get_business_settings('free_product_delete_icon') ?? 0);
        }
    
        // Fetch from new branch-wise table
        $record = FreeProductDeleteIconBranchwise::where('branch_id', $branch_id)->first();
    
        // If found use this, else fallback to business settings
        return $record && $record->free_product_delete_icon	 !== null
            ? max(0, $record->free_product_delete_icon	)
            : max(0, Helpers::get_business_settings('free_product_delete_icon') ?? 0);
    }

}
