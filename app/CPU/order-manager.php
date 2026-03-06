<?php

namespace App\CPU;

use App\Model\Admin;
use App\Model\AdminWallet;
use App\Model\Cart;
use App\Model\CartShipping;
use App\Model\Coupon;
use App\Model\Order;
use App\Model\OrderDetail;
use App\Model\OrderTransaction;
use App\Model\Product;
use App\Model\Seller;
use App\Model\SellerWallet;
use App\Model\ShippingType;
use App\Model\ShippingAddress;
use App\Model\Transaction;
use App\Traits\CommonTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\CPU\CustomerManager;
use App\Model\OrderValuePromo;
use Illuminate\Support\Arr;
use App\Model\Branch;
use App\Model\CancelledHistory;
use App\CPU\OrderLogHelper;
use App\Model\TimeSlot;
use App\User;
use App\Model\Referral;
use App\Model\ReferEarn; 
use App\Model\WalletTransaction;
use Google\Auth\OAuth2;
use App\CPU\WMSIntegration;

class OrderManager
{
    use CommonTrait;
    public static function track_order($order_id)
    {
        $order = Order::with(['delivery_man', 'order_status_history'=>function($query){
            return $query->latest();
        }])->where(['id' => $order_id])->first();
        $order['billing_address_data'] = json_decode($order['billing_address_data']);
        $order['shipping_address_data'] = json_decode($order['shipping_address_data']);
        return $order;
    }
    
    public static function addCancelledHistory($orderId, $cancelledBy)
    {
        return CancelledHistory::create([
            'order_id'     => $orderId,
            'cancelled_by' => $cancelledBy,
        ]);
    }

    public static function gen_unique_id()
    {
        return rand(1000, 9999) . '-' . Str::random(5) . '-' . time();
    }

    public static function order_summary($order)
    {
        $sub_total = 0;
        $total_tax = 0;
        $total_discount_on_product = 0;
        foreach ($order->details as $key => $detail) {
            $sub_total += $detail->price * $detail->qty;
            $total_tax += $detail->tax;
            $total_discount_on_product += $detail->discount;
        }
        $total_shipping_cost = $order['shipping_cost'];
        return [
            'subtotal' => $sub_total,
            'total_tax' => $total_tax,
            'total_discount_on_product' => $total_discount_on_product,
            'total_shipping_cost' => $total_shipping_cost,
        ];
    }

    public static function order_summary_before_place_order($cart, $coupon_discount)
    {
        $coupon_code = session()->has('coupon_code') ? session('coupon_code') : 0;
        $coupon = Coupon::where(['code' => $coupon_code])
            ->where('status',1)
            ->first();

        $sub_total = 0;
        $total_discount_on_product = 0;

        if($coupon && ($coupon->seller_id == NULL || $coupon->seller_id == '0' || $coupon->seller_id == $cart[0]->seller_id)){
            $coupon_discount = $coupon->coupon_type == 'free_delivery' ? 0 : $coupon_discount;
        }else{
            $coupon_discount = 0;
        }

        foreach ($cart as $item) {
            $sub_total += $item->price * $item->quantity;
            $total_discount_on_product += $item->discount * $item->quantity;
        }

        $order_total = $sub_total-$total_discount_on_product-$coupon_discount;
        return [
            'order_total' => $order_total
        ];
    }

    public static function stock_update_on_order_status_change($order, $status)
    {
        if ($status == 'returned' || $status == 'failed' || $status == 'canceled') {
            foreach ($order->details as $detail) {
                if ($detail['is_stock_decreased'] == 1) {
                    $product = Product::find($detail['product_id']);
                    $type = $detail['variant'];
                    $var_store = [];
                    foreach (json_decode($product['variation'], true) as $var) {
                        if ($type == $var['type']) {
                            $var['qty'] += $detail['qty'];
                        }
                        array_push($var_store, $var);
                    }
                    Product::where(['id' => $product['id']])->update([
                        'variation' => json_encode($var_store),
                        'current_stock' => $product['current_stock'] + $detail['qty'],
                    ]);
                    OrderDetail::where(['id' => $detail['id']])->update([
                        'is_stock_decreased' => 0,
                        'delivery_status' => $status
                    ]);
                }
            }
        } else {
            foreach ($order->details as $detail) {
                if ($detail['is_stock_decreased'] == 0) {
                    $product = Product::find($detail['product_id']);

                    $type = $detail['variant'];
                    $var_store = [];
                    foreach (json_decode($product['variation'], true) as $var) {
                        if ($type == $var['type']) {
                            $var['qty'] -= $detail['qty'];
                        }
                        array_push($var_store, $var);
                    }
                    Product::where(['id' => $product['id']])->update([
                        'variation' => json_encode($var_store),
                        'current_stock' => $product['current_stock'] - $detail['qty'],
                    ]);
                    OrderDetail::where(['id' => $detail['id']])->update([
                        'is_stock_decreased' => 1,
                        'delivery_status' => $status
                    ]);
                }
            }
        }
    }

    public static function wallet_manage_on_order_status_change($order, $received_by)
    {
        $order = Order::find($order['id']);
        $order_summary = OrderManager::order_summary($order);
        $order_amount = $order_summary['subtotal'] - $order_summary['total_discount_on_product'] - $order['discount_amount'];
        $commission = $order['admin_commission'];
        $shipping_model = Helpers::get_business_settings('shipping_method');

        if (AdminWallet::where('admin_id', 1)->first() == false) {
            DB::table('admin_wallets')->insert([
                'admin_id' => 1,
                'withdrawn' => 0,
                'commission_earned' => 0,
                'inhouse_earning' => 0,
                'delivery_charge_earned' => 0,
                'pending_amount' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        if (SellerWallet::where('seller_id', $order['seller_id'])->first() == false) {
            DB::table('seller_wallets')->insert([
                'seller_id' => $order['seller_id'],
                'withdrawn' => 0,
                'commission_given' => 0,
                'total_earning' => 0,
                'pending_withdraw' => 0,
                'delivery_charge_earned' => 0,
                'collected_cash' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if($order->coupon_code && $order->coupon_code != '0' && $order->seller_is == 'seller' && $order->discount_type == 'coupon_discount'){
            if($order->coupon_discount_bearer == 'inhouse'){
                $seller_wallet = SellerWallet::where('seller_id',$order->seller_id)->first();
                $seller_wallet->total_earning += $order->discount_amount;
                $seller_wallet->save();

                $paid_by = 'admin';
                $payer_id = 1;
                $payment_receiver_id = $order->seller_id;
                $paid_to = 'seller';

            }elseif($order->coupon_discount_bearer == 'seller'){
                $paid_by = 'seller';
                $payer_id = $order->seller_id;
                $payment_receiver_id = $order->seller_id;
                $paid_to = 'admin';
            }

            $transaction = new Transaction();
            $transaction->order_id = $order->id;
            $transaction->payment_for = 'coupon_discount';
            $transaction->payer_id = $payer_id;
            $transaction->payment_receiver_id = $payment_receiver_id;
            $transaction->paid_by = $paid_by;
            $transaction->paid_to = $paid_to;
            $transaction->payment_status = 'disburse';
            $transaction->amount = $order->discount_amount;
            $transaction->transaction_type = 'expense';
            $transaction->save();
        }

        if ($order['payment_method'] == 'cash_on_delivery' || $order['payment_method'] == 'offline_payment') {
            DB::table('order_transactions')->insert([
                'transaction_id' => OrderManager::gen_unique_id(),
                'customer_id' => $order['customer_id'],
                'seller_id' => $order['seller_id'],
                'seller_is' => $order['seller_is'],
                'order_id' => $order['id'],
                'order_amount' => $order_amount,
                'seller_amount' => $order_amount - $commission,
                'admin_commission' => $commission,
                'received_by' => $received_by,
                'status' => 'disburse',
                'delivery_charge' => $order['shipping_cost'],
                'tax' => $order_summary['total_tax'],
                'delivered_by' => $received_by,
                'payment_method' => $order['payment_method'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $wallet = AdminWallet::where('admin_id', 1)->first();
            $wallet->commission_earned += $commission;
            if ($shipping_model == 'inhouse_shipping') {
                $wallet->delivery_charge_earned += $order['shipping_cost'];
            }
            $wallet->save();

            if ($order['seller_is'] == 'admin') {
                $wallet = AdminWallet::where('admin_id', 1)->first();
                $wallet->inhouse_earning += $order_amount;
                if ($shipping_model == 'sellerwise_shipping') {
                    $wallet->delivery_charge_earned += $order['shipping_cost'];
                }
                $wallet->total_tax_collected += $order_summary['total_tax'];
                $wallet->save();
            } else {
                $wallet = SellerWallet::where('seller_id', $order['seller_id'])->first();
                $wallet->commission_given += $commission;
                $wallet->total_tax_collected += $order_summary['total_tax'];

                if ($shipping_model == 'sellerwise_shipping') {
                    $wallet->delivery_charge_earned += $order['shipping_cost'];
                    $wallet->collected_cash += $order['order_amount']; //total order amount
                } else {
                    $wallet->total_earning += ($order_amount - $commission) + $order_summary['total_tax'];
                }

                $wallet->save();
            }
        } else {
            $transaction = OrderTransaction::where(['order_id' => $order['id']])->first();
            $transaction->status = 'disburse';
            $transaction->save();

            $wallet = AdminWallet::where('admin_id', 1)->first();
            $wallet->commission_earned += $commission;
            $wallet->pending_amount -= $order['order_amount'];
            if ($shipping_model == 'inhouse_shipping') {
                $wallet->delivery_charge_earned += $order['shipping_cost'];
            }
            $wallet->save();

            if ($order['seller_is'] == 'admin') {
                $wallet = AdminWallet::where('admin_id', 1)->first();
                $wallet->inhouse_earning += $order_amount;
                if ($shipping_model == 'sellerwise_shipping') {
                    $wallet->delivery_charge_earned += $order['shipping_cost'];
                }
                $wallet->total_tax_collected += $order_summary['total_tax'];
                $wallet->save();
            } else {
                $wallet = SellerWallet::where('seller_id', $order['seller_id'])->first();
                $wallet->commission_given += $commission;

                if ($shipping_model == 'sellerwise_shipping') {
                    $wallet->delivery_charge_earned += $order['shipping_cost'];
                    $wallet->total_earning += ($order_amount - $commission) + $order_summary['total_tax'] + $order['shipping_cost'];
                } else {
                    $wallet->total_earning += ($order_amount - $commission) + $order_summary['total_tax'];
                }

                $wallet->total_tax_collected += $order_summary['total_tax'];
                $wallet->save();
            }
        }
    }

    public static function coupon_process($data, $coupon){
        $req = array_key_exists('request', $data) ? $data['request'] : null;
        $coupon_discount = 0;
        if(session()->has('coupon_discount')){
            $coupon_discount = session('coupon_discount');
        }elseif($req['coupon_discount']){
            $coupon_discount = $req['coupon_discount'];
        }

        $carts = $req ? CartManager::get_cart_for_api($req) : CartManager::get_cart();
        $group_id_wise_cart = CartManager::get_cart($data['cart_group_id']);
        $total_amount = 0;
        foreach($carts as $cart) {
            if (($coupon->seller_id == NULL && $cart->seller_is=='admin') || $coupon->seller_id == '0' || ($coupon->seller_id == $cart->seller_id && $cart->seller_is=='seller')) {
                $total_amount += ($cart['price'] * $cart['quantity']);

            }
        }

        if(($group_id_wise_cart[0]->seller_is=='admin' && $coupon->seller_id == NULL) || $coupon->seller_id == '0' || ($coupon->seller_id == $group_id_wise_cart[0]->seller_id && $group_id_wise_cart[0]->seller_is=='seller')){
            $cart_group_ids = CartManager::get_cart_group_ids($req ?? null);
            $discount = 0;

            if ($coupon->coupon_type == 'discount_on_purchase' || $coupon->coupon_type == 'first_order') {
                $group_id_percent = array();
                foreach ($cart_group_ids as $cart_group_id) {
                    $cart_group_data = $req ? CartManager::get_cart_for_api($req, $cart_group_id) : CartManager::get_cart($cart_group_id);
                    $cart_group_amount = 0;
                    if ($coupon->seller_id == NULL || $coupon->seller_id == '0' || $coupon->seller_id == $cart_group_data[0]->seller_id) {
                        $cart_group_amount = $cart_group_data->sum(function ($item) {
                            return ($item['price'] * $item['quantity']);
                        });
                    }
                    $percent = number_format(($cart_group_amount / $total_amount) * 100, 2);
                    $group_id_percent[$cart_group_id] = $percent;
                }
                $discount = ($group_id_percent[$data['cart_group_id']] * $coupon_discount) / 100;

            } elseif ($coupon->coupon_type == 'free_delivery') {
                $shippingMethod=Helpers::get_business_settings('shipping_method');

                $free_shipping_by_group_id = array();
                foreach ($cart_group_ids as $cart_group_id) {
                    $cart_group_data = $req ? CartManager::get_cart_for_api($req, $cart_group_id) : CartManager::get_cart($cart_group_id);

                    if( $shippingMethod == 'inhouse_shipping') {
                        $admin_shipping = \App\Model\ShippingType::where('seller_id', 0)->first();
                        $shipping_type = isset($admin_shipping) == true ? $admin_shipping->shipping_type : 'order_wise';
                    }else {

                        if ($cart_group_data[0]->seller_is == 'admin') {
                            $admin_shipping = \App\Model\ShippingType::where('seller_id', 0)->first();
                            $shipping_type = isset($admin_shipping) == true ? $admin_shipping->shipping_type : 'order_wise';
                        } else {
                            $seller_shipping = \App\Model\ShippingType::where('seller_id', $cart_group_data[0]->seller_id)->first();
                            $shipping_type = isset($seller_shipping) == true ? $seller_shipping->shipping_type : 'order_wise';
                        }
                    }

                    if($shipping_type == 'order_wise' && (($coupon->seller_id == null && $cart_group_data[0]->seller_is == 'admin') || $coupon->seller_id == '0' || $coupon->seller_id == $cart_group_data[0]->seller_id)) {
                        $free_shipping_by_group_id[$cart_group_id] = $cart_group_data[0]->cart_shipping->shipping_cost ?? 0;
                    }else{
                        if(($coupon->seller_id == null && $cart_group_data[0]->seller_is == 'admin') || $coupon->seller_id == '0' || $coupon->seller_id == $cart_group_data[0]->seller_id) {
                            $shipping_cost = CartManager::get_shipping_cost($data['cart_group_id']);
                            $free_shipping_by_group_id[$cart_group_id] = $shipping_cost;
                        }
                    }
                }
                $discount = (isset($free_shipping_by_group_id[$data['cart_group_id']]) && $free_shipping_by_group_id[$data['cart_group_id']]) ? $free_shipping_by_group_id[$data['cart_group_id']] : 0;
            }
            $calculate_data = array(
                'discount' => $discount,
                'coupon_bearer' => $coupon->coupon_bearer,
                'coupon_code' => $coupon->code,
            );
            return $calculate_data;
        }

        $calculate_data = array(
            'discount' => 0,
            'coupon_bearer' => 'inhouse',
            'coupon_code' => 0,
        );

        return $calculate_data;
    }

//     public static function generate_order($data)
//     {
        
//         $req = array_key_exists('request', $data) ? $data['request'] : null;
//         $coupon_process = array(
//             'discount' => 0,
//             'coupon_bearer' => 'inhouse',
//             'coupon_code' => 0,
//         );
//         if((isset($req['coupon_code']) && !empty($req['coupon_code']) && $req['coupon_code'] !="" && $req['coupon_code']) || session()->has('coupon_code')){
//             $coupon_code = $req['coupon_code'] ?? session('coupon_code');
//             $coupon = Coupon::where(['code' => $coupon_code])
//                 ->where('status',1)
//                 ->first();

//             $coupon_process = $coupon ? self::coupon_process($data, $coupon) : $coupon_process;
//         }
//         if (
//             (
//                 isset($data['coupon_corporate_id'], $data['coupon_corporate_name']) &&
//                 !empty($data['coupon_corporate_id']) &&
//                 !empty($data['coupon_corporate_name'])
//             )
//             ||
//             (
//                 session()->has('coupon_corporate_id') &&
//                 session()->has('coupon_corporate_name')
//             )
//         ) {
//             $coupon_process = [
//                 'discount' => session('coupon_discount', 0),
//                 'coupon_bearer' => 'inhouse',
//                 'coupon_code' => session('coupon_code',0),
//             ];
//         }

//         // $order_id = 100000 + Order::all()->count() + 1;
        
//         // if (Order::find($order_id)) {
//         //     $order_id = Order::orderBy('id', 'DESC')->first()->id + 1;
//         // }
        
//         $latestOrder = Order::orderBy('id', 'DESC')->first();
 
//         if ($latestOrder) {
//             $order_id = max(100680, $latestOrder->id + 1);
//         } else {
//             $order_id = 100000;
//         }
        
//         $address_id = session('address_id') ? session('address_id') : null;
        
//         $shipping_area = ShippingAddress::where('id', $address_id)->value('city');
        
//         $branch_id = Branch::whereJsonContains('areas', $shipping_area)->value('id') ?? 1;
        
//         $billing_address_id = session('billing_address_id') ? session('billing_address_id') : null;
//         $coupon_code = $coupon_process['coupon_code'];
//         $coupon_bearer = $coupon_process['coupon_bearer'];
//         $discount = $coupon_process['discount'];
//         $order_note = session()->has('order_note') ? session('order_note') : null;
//         $time_slot_id = session()->has('time_slot_id') ? session('time_slot_id') : null;
//         $selected_date = session()->has('selected_date') ? session('selected_date') : null;
//         $order_delivery_type = session()->has('self_shipping_type') ? session('self_shipping_type') : 'delivery'; 
//         $radius_based_delivery_charge = session()->has('radius_based_delivery_charge') ? session('radius_based_delivery_charge') : 0;
        
//         $corporate_id = session()->has('coupon_corporate_id') ? session('coupon_corporate_id') : null;
//         $corporate_type = session()->has('coupon_corporate_name') ? session('coupon_corporate_name') : null;
        
//         if($order_delivery_type == 'self_pickup'){
//             $shipping_area = ShippingAddress::where('id', $billing_address_id)->value('city');
//             $branch_id = Branch::whereJsonContains('areas', $shipping_area)->value('id') ?? 1;
//         }

//         $cart_group_id = $data['cart_group_id'];
//         $admin_commission = (int) str_replace(",","",Helpers::sales_commission_before_order($cart_group_id, $discount));

//         if ($req != null) {
//             if (session()->has('address_id') == false) {
//                 $address_id = $req->has('address_id') ? $req['address_id'] : null;
//             }
//         }
//         $user = Helpers::get_customer($req);

//         $seller_data = Cart::where(['cart_group_id' => $cart_group_id])->first();
//         $shipping_method = CartShipping::where(['cart_group_id' => $cart_group_id])->first();
//         if (isset($shipping_method)) {
//             $shipping_method_id = $shipping_method->shipping_method_id;
//         } else {
//             $shipping_method_id = 0;
//         }

//         $shipping_model = Helpers::get_business_settings('shipping_method');
//         if ($shipping_model == 'inhouse_shipping') {
//             $admin_shipping = ShippingType::where('seller_id', 0)->first();
//             $shipping_type = isset($admin_shipping) == true ? $admin_shipping->shipping_type : 'order_wise';
//         } else {
//             if ($seller_data->seller_is == 'admin') {
//                 $admin_shipping = ShippingType::where('seller_id', 0)->first();
//                 $shipping_type = isset($admin_shipping) == true ? $admin_shipping->shipping_type : 'order_wise';
//             } else {
//                 $seller_shipping = ShippingType::where('seller_id', $seller_data->seller_id)->first();
//                 $shipping_type = isset($seller_shipping) == true ? $seller_shipping->shipping_type : 'order_wise';
//             }
//         }
//         $wallet_amount = CartManager::get_cart_wallet_amount($cart_group_id);
//         $platform_charges = CartManager::get_platform_charges($cart_group_id);
        
//         $country_code = Helpers::get_business_settings('country_code');
//         $branch_id = $country_code =='IN' ? CartManager::get_cart($data['cart_group_id'])->first()?->branch_id : $branch_id;
//         $or = [
//             'id' => $order_id,
//             'verification_code' => rand(100000, 999999),
//             'customer_id' => $user->id,
//             'seller_id' => $seller_data->seller_id,
//             'seller_is' => $seller_data->seller_is,
//             'customer_type' => 'customer',
//             'payment_status' => $data['payment_status'],
//             'order_status' => $data['order_status'],
//             'payment_method' => $data['payment_method'],
//             'transaction_ref' => $data['transaction_ref'],
//             'payment_by' => isset($data['payment_by']) ? $data['payment_by'] : NULL,
//             'payment_note' => isset($data['payment_note']) ? $data['payment_note'] : NULL,
//             'order_group_id' => $data['order_group_id'],
//             'discount_amount' => $discount,
//             'discount_type' => $discount == 0 ? null : 'coupon_discount',
//             'coupon_code' => $coupon_code,
//             'coupon_discount_bearer' => $coupon_bearer,
//             'order_amount' => CartManager::cart_grand_total($cart_group_id) - $discount + $wallet_amount,
//             'admin_commission' => $admin_commission,
//             'shipping_address' => $address_id,
//             'shipping_address_data' => ShippingAddress::find($address_id),
//             'billing_address' => $billing_address_id,
//             'billing_address_data' => ShippingAddress::find($billing_address_id),
//             'shipping_cost' => CartManager::get_shipping_cost($data['cart_group_id']),
//             'shipping_method_id' => $shipping_method_id ?? 0,
//             'shipping_type' => $shipping_type ?? '',
//             'created_at' => now(),
//             'updated_at' => now(),
//             'order_generation_on' => $data['order_from'] ?? 'web',
//             'order_note' => $order_note,
//             'time_slot_id'=> $data['time_slot_id']??NULL,
//             'delivery_date'=>$data['delivery_date']??NULL,
//             'express_order'   => $data['express_order']??0,
//             'wallet_amount_paid' => $wallet_amount,
//             'shipping_delivery_type' => $order_delivery_type==null?'delivery':$order_delivery_type, 
//             'platform_charges' => $order_delivery_type == 'self_pickup' ? 0 : $platform_charges,
//             'order_platform' => $data['order_platform'] ?? 'web',
//             'branch_id' => $branch_id??1,
//             'corporate_id' => $corporate_id,
//             'corporate_type' => $corporate_type,
            
//         ];
        
// //        confirmed
//         DB::table('orders')->insertGetId($or);
        
//         self::add_order_status_history($order_id, auth('customer')->id(), $data['payment_status']=='paid'?'confirmed':'pending', 'customer');
//         $cart_total=CartManager::cart_total_price_without_exclude($data['cart_group_id']);
//         $disc_amount=0;
//         $plat_amount=0;
        
//         foreach (CartManager::get_cart($data['cart_group_id']) as $c) {
//             $product = Product::where(['id' => $c['product_id']])->first();
//             $price = $c['tax_model']=='include' ? $c['price']-$c['tax'] : $c['price'];
            
//             if($discount > 0){
//                 $disc_amount=CartManager::item_wise_coupon_discount($cart_total,$discount,($c['price']*$c['quantity']-($c['discount']*$c['quantity'])));
//             }
            
//             if($platform_charges > 0){
//                 $plat_amount=CartManager::item_wise_coupon_discount($cart_total,$platform_charges,($c['price']*$c['quantity']-($c['discount']*$c['quantity'])));
//             }
            
//             $or_d = [
//                 'order_id' => $order_id,
//                 'product_id' => $c['product_id'],
//                 'customer_id' => $user->id,
//                 'seller_id' => $c['seller_id'],
//                 'product_details' => $product,
//                 'qty' => $c['quantity'],
//                 'price' => $price,
//                 'tax' => $c['tax'] * $c['quantity'],
//                 'tax_model' => $c['tax_model'],
//                 'discount' => $c['discount'] * $c['quantity'],
//                 'coupon_discount' => $disc_amount??0,
//                 'discount_type' => 'discount_on_product',
//                 'variant' => $c['variant'],
//                 'variation' => $c['variations'],
//                 'delivery_status' => 'pending',
//                 'shipping_method_id' => null,
//                 'order_note' => $c['order_note'],
//                 'payment_status' => 'unpaid',
//                 'variant_skucode' =>$c['variant_skucode']??NULL,
//                 'created_at' => now(),
//                 'updated_at' => now(),
//                 'platform_charges'   => $plat_amount,
//                 'order_note' => $c['order_note'],
//                 'branch_id' => $branch_id ?? 1
//             ];

//             if ($c['variant'] != null) {
//                 $type = $c['variant'];
//                 $var_store = [];
//                 foreach (json_decode($product['variation'], true) as $var) {
//                     if ($type == $var['type']) {
//                         $var['qty'] -= $c['quantity'];
//                     }
//                     array_push($var_store, $var);
//                 }
//                 Product::where(['id' => $product['id']])->update([
//                     'variation' => json_encode($var_store),
//                 ]);
//             }

//             Product::where(['id' => $product['id']])->update([
//                 'current_stock' => $product['current_stock'] - $c['quantity']
//             ]);
            
//             DB::table('order_details')->insert($or_d);

//         }
        
//         $currentTime = date('Y-m-d H:i:s');
//         $grand_total = CartManager::cart_grand_total_without_shipping_cost($cart_group_id) - $discount;
//         $deletedProducts = [];
//         // Fetch all orders of the user that used any promo
//         $orders = Order::where('customer_id', $user->id)
//             ->whereNotNull('order_value_promo_id')
//             ->whereNotNull('order_promo_value')
//             ->get();
        
//         // Group by promo ID and value to track how many times a promo was used
//         $usedPromoCounts = $orders->groupBy(function ($order) {
//             return $order->order_value_promo_id . '_' . $order->order_promo_value;
//         })->map->count();
        
//         // Get valid promos based on current time and status
//         $promos = OrderValuePromo::where('status', 1)
//             ->where('start_time', '<=', $currentTime)
//             ->where('end_time', '>=', $currentTime)
//             ->orderBy('order_value', 'asc')
//             ->get();
        
//         // Filter promos based on limit
//         $filteredPromos = $promos->filter(function ($promo) use ($usedPromoCounts) {
//             $key = $promo->id . '_' . $promo->order_value;
//             $usedCount = $usedPromoCounts->get($key, 0);
//             return is_null($promo->order_limit) || $usedCount < $promo->order_limit;
//         })->values();
        
//         // Load associated free products for each promo
//         foreach ($filteredPromos as $promo) {
//             $product_ids = json_decode($promo->product_id, true);
            
//             $deletedProducts[] = DB::table('deleted_free_products')
//                         ->where('customer_id', $user->id)
//                         ->where('promo_id', $promo->id)
//                         ->whereNull('order_id')
//                         ->pluck('product_id')
//                         ->toArray();
//             $deletedProducts = Arr::flatten($deletedProducts);
                        
//             DB::table('deleted_free_products')
//                 ->where('promo_id', $promo->id)
//                 ->where('customer_id', $user->id)
//                 ->whereNull('order_id')
//                 ->whereIn('product_id', $product_ids) // correct syntax
//                 ->update(['order_id' => $order_id]); 
                
//             $promo->products = is_array($product_ids) && !empty($product_ids)
//                 ? Product::whereIn('id', $product_ids)->get()
//                 : collect();
//         }
        
//         // Apply the best matched promo based on grand total
//         if ($filteredPromos->isNotEmpty()) {
//             $maxPromo = $filteredPromos->filter(fn($promo) => $grand_total >= $promo->order_value)->last();
        
//             if ($maxPromo && $maxPromo->products->isNotEmpty()) {
                
//                     foreach ($maxPromo->products as $product) {
//                         if(!in_array($product->id, $deletedProducts)){
//                             $or_d = [
//                                 'order_id' => $order_id,
//                                 'product_id' => $product->id,
//                                 'customer_id' => $user->id,
//                                 'seller_id' => $seller_data->seller_id,
//                                 'product_details' => $product,
//                                 'qty' => $maxPromo->quantity,
//                                 'price' => 0,
//                                 'tax' => 0,
//                                 'tax_model' => $product->tax_model,
//                                 'discount' => 0,
//                                 'coupon_discount' => 0,
//                                 'discount_type' => 'discount_on_product',
//                                 'variant' => '',
//                                 'variation' => '[]',
//                                 'delivery_status' => 'pending',
//                                 'shipping_method_id' => null,
//                                 'payment_status' => 'unpaid',
//                                 'variant_skucode' => null,
//                                 'created_at' => now(),
//                                 'updated_at' => now(),
//                                 'free_product_status' => 1,
//                                 'branch_id' => $branch_id
//                             ];
            
//                             // Reduce product stock
//                             Product::where('id', $product->id)->decrement('current_stock', $maxPromo->quantity);
            
//                             // Insert into order_details
//                             DB::table('order_details')->insert($or_d);
//                         }
//                     }
                
        
//                 // Attach the promo info to the order
//                 Order::where('id', $order_id)->update([
//                     'order_value_promo_id' => $maxPromo->id,
//                     'order_promo_value' => $maxPromo->order_value
//                 ]);
                
//                 DB::table('deleted_free_products')
//                 ->where('customer_id', $user->id)
//                 ->whereNull('order_id')
//                 ->delete();
//             }
//         }
        
//         if ($or['payment_method'] != 'cash_on_delivery' && $or['payment_method'] != 'offline_payment') {
//             $order = Order::find($order_id);
//             $order_summary = OrderManager::order_summary($order);
//             $order_amount = $order_summary['subtotal'] - $order_summary['total_discount_on_product'] - $order['discount'];

//             DB::table('order_transactions')->insert([
//                 'transaction_id' => OrderManager::gen_unique_id(),
//                 'customer_id' => $order['customer_id'],
//                 'seller_id' => $order['seller_id'],
//                 'seller_is' => $order['seller_is'],
//                 'order_id' => $order_id,
//                 'order_amount' => $order_amount,
//                 'seller_amount' => $order_amount - $admin_commission,
//                 'admin_commission' => $admin_commission,
//                 'received_by' => 'admin',
//                 'status' => 'hold',
//                 'delivery_charge' => $order['shipping_cost'],
//                 'tax' => $order_summary['total_tax'],
//                 'delivered_by' => 'admin',
//                 'payment_method' => $or['payment_method'],
//                 'created_at' => now(),
//                 'updated_at' => now(),
//                 'branch_id' => $branch_id
//             ]);

//             if (AdminWallet::where('admin_id', 1)->first() == false) {
//                 DB::table('admin_wallets')->insert([
//                     'admin_id' => 1,
//                     'withdrawn' => 0,
//                     'commission_earned' => 0,
//                     'inhouse_earning' => 0,
//                     'delivery_charge_earned' => 0,
//                     'pending_amount' => 0,
//                     'created_at' => now(),
//                     'updated_at' => now(),
//                 ]);
//             }
//             DB::table('admin_wallets')->where('admin_id', $order['seller_id'])->increment('pending_amount', $order['order_amount']);
//         }

//         if ($seller_data->seller_is == 'admin') {
//             $seller = Admin::find($seller_data->seller_id);
//         } else {
//             $seller = Seller::find($seller_data->seller_id);
//         }
        
//         if($or['payment_method'] == 'pay_by_wallet'){
//             $order = Order::find($order_id);
//             CustomerManager::create_wallet_transaction($user->id, Convert::default($order->order_amount), 'order_place','order payment',$order_id);
//         }
        
//         if($wallet_amount>0){
//           CustomerManager::create_wallet_transaction($user->id, Convert::default($wallet_amount), 'order_place','order payment',$order_id);
//       }

//         try {
//             $brand_master = Helpers::get_business_settings('brand_master') ?? 0;
//             if($brand_master == 0){
//                 $emailServices_smtp = Helpers::get_business_settings('mail_config');
//                 if ($emailServices_smtp['status'] == 0) {
//                     $emailServices_smtp = Helpers::get_business_settings('mail_config_sendgrid');
//                 }
//                 if ($emailServices_smtp['status'] == 1) {
//                     Mail::to($user->email)->queue(new \App\Mail\OrderPlaced($order_id));
//                     //Mail::to($seller->email)->send(new \App\Mail\OrderReceivedNotifySeller($order_id));
//                 }
//             }
            
//             $fcm_token = $user->cm_firebase_token;
//             $seller_fcm_token = $seller->cm_firebase_token;
//             if ($data['payment_method'] != 'cash_on_delivery' && $or['payment_method'] != 'offline_payment') {
//                 $value = Helpers::order_status_update_message('confirmed');
//                 Helpers::brand_master_order_status_messages($order_id, $user->id, 'order_place');
//                 //Helpers::brand_master_order_status_messages($order_id, $user->id, 'confirmed');
//             } else {
//                 $value = Helpers::order_status_update_message('pending');
//                 Helpers::brand_master_order_status_messages($order_id, $user->id, 'order_place');
//                 //Helpers::brand_master_order_status_messages($order_id, $user->id, 'pending');
//             }
            

//             if ($value) {
//                 $data = [
//                     'title' => translate('order'),
//                     'description' => $value,
//                     'order_id' => $order_id,
//                     'image' => '',
//                 ];
//                 Helpers::send_push_notif_to_device($fcm_token, $data);
//                 Helpers::send_push_notif_to_device($seller_fcm_token, $data);
//             }

            
//         } catch (\Exception $exception) {
//           // return $exception->getMessage();
//         }

//         return $order_id;
//     }

        public static function generate_order($data)
        {
            // START LOG
            OrderLogHelper::log('generate_order_start', null, null, $data);
        
            $req = array_key_exists('request', $data) ? $data['request'] : null;
        
            $coupon_process = [
                'discount' => 0,
                'coupon_bearer' => 'inhouse',
                'coupon_code' => 0,
            ];
        
            // COUPON DETECTED
            if ((isset($req['coupon_code']) && !empty($req['coupon_code'])) || session()->has('coupon_code')) {
        
                $coupon_code = $req['coupon_code'] ?? session('coupon_code');
                $coupon = Coupon::where(['code' => $coupon_code])
                    ->where('status', 1)
                    ->first();
        
                $coupon_process = $coupon 
                    ? self::coupon_process($data, $coupon)
                    : $coupon_process;
        
                OrderLogHelper::log('coupon_processed', null, null, [
                    'coupon_code' => $coupon_code,
                    'coupon_process' => $coupon_process
                ]);
            }
        
            // CORPORATE COUPON HANDLING
            if (
                (
                    isset($data['coupon_corporate_id'], $data['coupon_corporate_name']) &&
                    !empty($data['coupon_corporate_id']) &&
                    !empty($data['coupon_corporate_name']) && $coupon_process['coupon_code'] == 0
                ) ||
                (
                    session()->has('coupon_corporate_id') &&
                    session()->has('coupon_corporate_name') && $coupon_process['coupon_code'] == 0
                )
            ) {
                $coupon_process = [
                    'discount' => session('coupon_discount', 0),
                    'coupon_bearer' => 'inhouse',
                    'coupon_code' => session('coupon_code', 0),
                ];
        
                OrderLogHelper::log('corporate_coupon_checked', null, null, $coupon_process);
            }
        
            // ORDER ID GENERATION
            $latestOrder = Order::orderBy('id', 'DESC')->first();
        
            if ($latestOrder) {
                $order_id = max(100680, $latestOrder->id + 1);
            } else {
                $order_id = 100000;
            }
        
            OrderLogHelper::log('order_id_generated', $order_id, null, [
                'latest_order' => $latestOrder
            ]);
        
            $address_id = session('address_id') ?: null;
            $shipping_area = ShippingAddress::where('id', $address_id)->value('city');
            $branch_id = Branch::whereJsonContains('areas', $shipping_area)->value('id') ?? 1;
            $billing_address_id = session('billing_address_id') ?: null;
        
            $coupon_code = $coupon_process['coupon_code'];
            $coupon_bearer = $coupon_process['coupon_bearer'];
            $discount = $coupon_process['discount'];
        
            $order_note = session('order_note');
            $time_slot_id = session('time_slot_id');
            $selected_date = session('selected_date');
        
            // $order_delivery_type = session('self_shipping_type') ?: 'delivery';
            $radius_based_delivery_charge = session('radius_based_delivery_charge') ?: 0;
        
            $corporate_id = session('coupon_corporate_id');
            $corporate_type = session('coupon_corporate_name');
        
            
        
            $cart_group_id = $data['cart_group_id'];
            $admin_commission = (int) str_replace(",", "", Helpers::sales_commission_before_order($cart_group_id, $discount));
        
            if ($req != null && !session()->has('address_id')) {
                $address_id = $req->has('address_id') ? $req['address_id'] : null;
            }
        
            $user = Helpers::get_customer($req);
        
            $seller_data = Cart::where(['cart_group_id' => $cart_group_id])->first();
            
            $order_delivery_type = $seller_data->self_shipping_type 
                ?? session('self_shipping_type') 
                ?? 'delivery';
                
            if ($order_delivery_type == 'self_pickup') {
                $shipping_area = ShippingAddress::where('id', $billing_address_id)->value('city');
                $branch_id = Branch::whereJsonContains('areas', $shipping_area)->value('id') ?? 1;
            }
        
            OrderLogHelper::log('address_branch_resolved', $order_id, null, [
                'address_id' => $address_id,
                'billing_address_id' => $billing_address_id,
                'shipping_area' => $shipping_area,
                'branch_id' => $branch_id,
                'delivery_type' => $order_delivery_type
            ]);
            $shipping_method = CartShipping::where(['cart_group_id' => $cart_group_id])->first();
            $shipping_method_id = $shipping_method->shipping_method_id ?? 0;
        
            $shipping_model = Helpers::get_business_settings('shipping_method');
        
            if ($shipping_model == 'inhouse_shipping') {
                $admin_shipping = ShippingType::where('seller_id', 0)->first();
                $shipping_type = $admin_shipping->shipping_type ?? 'order_wise';
            } else {
                $shippingObj = $seller_data->seller_is == 'admin'
                    ? ShippingType::where('seller_id', 0)->first()
                    : ShippingType::where('seller_id', $seller_data->seller_id)->first();
        
                $shipping_type = $shippingObj->shipping_type ?? 'order_wise';
            }
        
            $wallet_amount = CartManager::get_cart_wallet_amount($cart_group_id);
            $loyalty_amount = CartManager::get_cart_loyalty_amount($cart_group_id);
            $platform_charges = CartManager::get_platform_charges($cart_group_id);
            
            $user_route=User::where('id',$user->id)->first();
        
            OrderLogHelper::log('shipping_wallet_platform_resolved', $order_id, $user->id, [
                'shipping_type' => $shipping_type,
                'shipping_method' => $shipping_method_id,
                'wallet_amount' => $wallet_amount,
                'loyalty_amount' =>$loyalty_amount,
                'platform_charges' => $platform_charges
            ]);
            
            $slot = TimeSlot::find($data['time_slot_id'] ?? null);

            $timeSlotString = $slot ? "{$slot->start_time} - {$slot->end_time}" : null;
        
            // OVERRIDE BRANCH FOR INDIA
            $country_code = Helpers::get_business_settings('country_code');
            $branch_id = $country_code == 'IN'
                ? CartManager::get_cart($cart_group_id)->first()?->branch_id
                : $branch_id;
            
            $coupon_type = optional(Coupon::where('code', $coupon_code)->first())->coupon_type;
                
                
            $order_platform = $data['order_platform'] ?? 'web'; 
            // Free delivery coupon → shipping discount
            $order_wise_shipping_cost = $coupon_type === 'free_delivery' && $order_platform == 'web'
                ? $radius_based_delivery_charge
                : 0;
            
            
            // CALCULATE ORDER AMOUNT CLEANLY
            $shipping_discount = 0;
            
            if ($coupon_type === 'free_delivery') {
                $shipping_discount = CartManager::order_wise_shipping_discount() - $order_wise_shipping_cost;
            }
            // if ($data['payment_method'] == 'loyalty') {
            //     $loyalty_amount  = 0;        // wallet not used
            //     $wallet_amount = 0;
            // }
            $order_amount =
                  CartManager::cart_grand_total($cart_group_id)
                - $discount
                + $wallet_amount
                + $loyalty_amount
                + $shipping_discount;
        
            $or = [
                'id' => $order_id,
                'verification_code' => rand(100000, 999999),
                'customer_id' => $user->id,
                'seller_id' => $seller_data->seller_id,
                'seller_is' => $seller_data->seller_is,
                'customer_type' => 'customer',
                'payment_status' => $data['payment_status'],
                'order_status' => $data['order_status'],
                'payment_method' => $data['payment_method'],
                'transaction_ref' => $data['transaction_ref'],
                'payment_by' => $data['payment_by'] ?? null,
                'payment_note' => $data['payment_note'] ?? null,
                'order_group_id' => $data['order_group_id'],
                'discount_amount' => $discount + $order_wise_shipping_cost,
                'discount_type' => $discount == 0 ? null : 'coupon_discount',
                'coupon_code' => $coupon_code,
                'coupon_discount_bearer' => $coupon_bearer,
                'order_amount' => $order_amount,
                'admin_commission' => $admin_commission,
                'shipping_address' => $address_id,
                'shipping_address_data' => ShippingAddress::find($address_id),
                'billing_address' => $billing_address_id,
                'billing_address_data' => ShippingAddress::find($billing_address_id),
                'shipping_cost' => CartManager::get_shipping_cost($cart_group_id),
                'shipping_method_id' => $shipping_method_id,
                'shipping_type' => $shipping_type,
                'created_at' => now(),
                'updated_at' => now(),
                'order_generation_on' => $data['order_from'] ?? 'web',
                'order_note' => $order_note,
                'time_slot_id' => $data['time_slot_id'] ?? null,
                'delivery_date' => $data['delivery_date'] ?? null,
                'express_order' => $data['express_order'] ?? 0,
                'wallet_amount_paid' => $wallet_amount,
                'loyalty_amount_paid' => $loyalty_amount,
                'shipping_delivery_type' => $order_delivery_type ?: 'delivery',
                'platform_charges' => $platform_charges ?? 0,
                'order_platform' => $data['order_platform'] ?? 'web',
                'branch_id' => $branch_id ?? 1,
                'corporate_id' => $corporate_id,
                'corporate_type' => $corporate_type,
                'time_slot' => $timeSlotString,
                'dairy_route_id' => $user_route->route_id??NULL,
                'priority_wise_orders' => $user_route->priority??null,
            ];
        
            OrderLogHelper::log('order_insert_prepared', $order_id, $user->id, $or);
        
            DB::table('orders')->insertGetId($or);
            $notifySent = OrderManager::sendOrderNotification(
                        "New Order Created",
                        "Order has been placed successfully and is waiting for admin confirmation.", $branch_id ?? 1
                    );
        
            OrderLogHelper::log('order_inserted', $order_id, $user->id);
        
            self::add_order_status_history($order_id, auth('customer')->id(), $data['payment_status']=='paid' ? 'confirmed' : 'pending', 'customer');
        
            // CART ITEMS
            $cart_total = CartManager::cart_total_price_without_exclude($cart_group_id);
            $disc_amount = 0;
            $plat_amount = 0;
        
            foreach (CartManager::get_cart($cart_group_id) as $c) {
                $product = Product::find($c['product_id']);
                $price = $c['tax_model'] == 'include' ? $c['price'] - $c['tax'] : $c['price'];
        
                if ($discount+$order_wise_shipping_cost > 0) {
                    $disc_amount = CartManager::item_wise_coupon_discount($cart_total, $discount+$order_wise_shipping_cost, ($c['price'] * $c['quantity'] - ($c['discount'] * $c['quantity'])));
                }
        
                if ($platform_charges > 0) {
                    $plat_amount = CartManager::item_wise_coupon_discount($cart_total, $platform_charges, ($c['price'] * $c['quantity'] - ($c['discount'] * $c['quantity'])));
                }
        
                $or_d = [
                    'order_id' => $order_id,
                    'product_id' => $c['product_id'],
                    'customer_id' => $user->id,
                    'seller_id' => $c['seller_id'],
                    'product_details' => $product,
                    'qty' => $c['quantity'],
                    'price' => $price,
                    'tax' => $c['tax'] * $c['quantity'],
                    'tax_model' => $c['tax_model'],
                    'discount' => $c['discount'] * $c['quantity'],
                    'coupon_discount' => $disc_amount,
                    'discount_type' => 'discount_on_product',
                    'variant' => $c['variant'],
                    'variation' => $c['variations'],
                    'max_order_status' => $c['max_order_status'], // ✅ IMPORTANT
                    'delivery_status' => 'pending',
                    'shipping_method_id' => null,
                    'order_note' => $c['order_note'],
                    'payment_status' => 'unpaid',
                    'variant_skucode' => $c['variant_skucode'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'platform_charges' => $plat_amount,
                    'branch_id' => $branch_id,
                ];
        
                OrderLogHelper::log('order_detail_prepared', $order_id, $user->id, $or_d);
        
                if ($c['variant']) {
                    $var_store = [];
                    foreach (json_decode($product['variation'], true) as $var) {
                        if ($c['variant'] == $var['type']) {
                            $var['qty'] -= $c['quantity'];
                        }
                        $var_store[] = $var;
                    }
        
                    Product::where('id', $product['id'])->update([
                        'variation' => json_encode($var_store),
                    ]);
                }
        
                Product::where('id', $product['id'])->decrement('current_stock', $c['quantity']);
        
                OrderLogHelper::log('product_stock_updated', $order_id, $user->id, [
                    'product_id' => $product->id,
                    'qty_reduced' => $c['quantity']
                ]);
        
                DB::table('order_details')->insert($or_d);
        
                OrderLogHelper::log('order_detail_inserted', $order_id, $user->id, $or_d);
            }
        
            // PROMO HANDLING ------------------------------------------------------
        
            $currentTime = date('Y-m-d H:i:s');
            $grand_total = CartManager::cart_grand_total_without_shipping_cost($cart_group_id) - $discount;
            $deletedProducts = [];
        
            $orders = Order::where('customer_id', $user->id)
                ->whereNotNull('order_value_promo_id')
                ->whereNotNull('order_promo_value')
                ->get();
        
            $usedPromoCounts = $orders->groupBy(function ($order) {
                return $order->order_value_promo_id . '_' . $order->order_promo_value;
            })->map->count();
        
            $promos = OrderValuePromo::where('status', 1)
                ->where('branch_id', $branch_id)
                ->where('start_time', '<=', $currentTime)
                ->where('end_time', '>=', $currentTime)
                ->orderBy('order_value', 'asc')
                ->get();
        
            $filteredPromos = $promos->filter(function ($promo) use ($usedPromoCounts) {
                $key = $promo->id . '_' . $promo->order_value;
                $usedCount = $usedPromoCounts->get($key, 0);
                return is_null($promo->order_limit) || $usedCount < $promo->order_limit;
            })->values();
        
            OrderLogHelper::log('promo_list_filtered', $order_id, $user->id, [
                'grand_total' => $grand_total,
                'promos' => $filteredPromos
            ]);
        
            foreach ($filteredPromos as $promo) {
        
                $product_ids = json_decode($promo->product_id, true);
        
                $deletedProducts[] = DB::table('deleted_free_products')
                    ->where('customer_id', $user->id)
                    ->where('promo_id', $promo->id)
                    ->whereNull('order_id')
                    ->pluck('product_id')
                    ->toArray();
        
                $deletedProducts = Arr::flatten($deletedProducts);
        
                DB::table('deleted_free_products')
                    ->where('promo_id', $promo->id)
                    ->where('customer_id', $user->id)
                    ->whereNull('order_id')
                    ->whereIn('product_id', $product_ids)
                    ->update(['order_id' => $order_id]);
        
                $promo->products = is_array($product_ids) && !empty($product_ids)
                    ? Product::whereIn('id', $product_ids)->get()
                    : collect();
            }
        
            if ($filteredPromos->isNotEmpty()) {
        
                $maxPromo = $filteredPromos->filter(fn($promo) => $grand_total >= $promo->order_value)->last();
        
                if ($maxPromo && $maxPromo->products->isNotEmpty()) {
        
                    foreach ($maxPromo->products as $product) {
        
                        if (!in_array($product->id, $deletedProducts)) {
        
                            $or_d = [
                                'order_id' => $order_id,
                                'product_id' => $product->id,
                                'customer_id' => $user->id,
                                'seller_id' => $seller_data->seller_id,
                                'product_details' => $product,
                                'qty' => $maxPromo->quantity,
                                'price' => 0,
                                'tax' => 0,
                                'tax_model' => $product->tax_model,
                                'discount' => 0,
                                'coupon_discount' => 0,
                                'discount_type' => 'discount_on_product',
                                'variant' => '',
                                'variation' => '[]',
                                'delivery_status' => 'pending',
                                'shipping_method_id' => null,
                                'payment_status' => 'unpaid',
                                'variant_skucode' => null,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'free_product_status' => 1,
                                'branch_id' => $branch_id,
                                'max_order_status' => 1, // ✅ IMPORTANT
                            ];
        
                            Product::where('id', $product->id)->decrement('current_stock', $maxPromo->quantity);
        
                            DB::table('order_details')->insert($or_d);
        
                            OrderLogHelper::log('free_product_added', $order_id, $user->id, [
                                'promo_id' => $maxPromo->id,
                                'product_id' => $product->id
                            ]);
                        }
                    }
        
                    Order::where('id', $order_id)->update([
                        'order_value_promo_id' => $maxPromo->id,
                        'order_promo_value' => $maxPromo->order_value
                    ]);
        
                    DB::table('deleted_free_products')
                        ->where('customer_id', $user->id)
                        ->whereNull('order_id')
                        ->delete();
        
                    OrderLogHelper::log('promo_applied', $order_id, $user->id, [
                        'promo_id' => $maxPromo->id
                    ]);
                }
            }
        
            // NON COD PAYMENTS
            if ($or['payment_method'] != 'cash_on_delivery' && $or['payment_method'] != 'offline_payment') {
        
                $order = Order::find($order_id);
                $order_summary = OrderManager::order_summary($order);
                $order_amount = $order_summary['subtotal'] - $order_summary['total_discount_on_product'] - $order['discount'];
        
                DB::table('order_transactions')->insert([
                    'transaction_id' => OrderManager::gen_unique_id(),
                    'customer_id' => $order['customer_id'],
                    'seller_id' => $order['seller_id'],
                    'seller_is' => $order['seller_is'],
                    'order_id' => $order_id,
                    'order_amount' => $order_amount,
                    'seller_amount' => $order_amount - $admin_commission,
                    'admin_commission' => $admin_commission,
                    'received_by' => 'admin',
                    'status' => 'hold',
                    'delivery_charge' => $order['shipping_cost'],
                    'tax' => $order_summary['total_tax'],
                    'delivered_by' => 'admin',
                    'payment_method' => $or['payment_method'],
                    'created_at' => now(),
                    'updated_at' => now(),
                    'branch_id' => $branch_id
                ]);
        
                if (!AdminWallet::where('admin_id', 1)->exists()) {
                    DB::table('admin_wallets')->insert([
                        'admin_id' => 1,
                        'withdrawn' => 0,
                        'commission_earned' => 0,
                        'inhouse_earning' => 0,
                        'delivery_charge_earned' => 0,
                        'pending_amount' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
        
                DB::table('admin_wallets')->where('admin_id', $order['seller_id'])
                    ->increment('pending_amount', $order['order_amount']);
        
                OrderLogHelper::log('payment_transaction_created', $order_id, $user->id);
            }
            $order = Order::find($order_id);
            // WALLET PAYMENT HANDLING
            if ($or['payment_method'] == 'pay_by_wallet') {
                
                CustomerManager::create_wallet_transaction($user->id, Convert::default($order->order_amount), 'order_place', 'order payment', $order_id);
            }
        
            if ($wallet_amount > 0) {
                CustomerManager::create_wallet_transaction($user->id, Convert::default($wallet_amount), 'order_place', 'order payment', $order_id);
            }
            
            if ($loyalty_amount > 0) {

                $exchangeRate = Helpers::get_business_settings('loyalty_point_exchange_rate') ?: 1;
            
                // Convert currency → points
                $pointsUsed = (int) round($loyalty_amount * $exchangeRate);
            
                // Safety check
                if ($pointsUsed > $user->loyalty_point) {
                    $pointsUsed = $user->loyalty_point;
                }
            
                // 🧾 Create loyalty transaction log
                CustomerManager::create_loyalty_point_transaction(
                    $user->id,
                    $order_id,
                    $pointsUsed,
                    'point_to_order'
                );
                $order->loyalty_points = $pointsUsed ?? 0;
                $order->save();
            }

        
            OrderLogHelper::log('wallet_transaction_processed', $order_id, $user->id);
        
            // EMAIL + PUSH NOTIFICATIONS
            try {
                $brand_master = Helpers::get_business_settings('brand_master') ?? 0;
        
                if ($brand_master == 0) {
                    $emailServices_smtp = Helpers::get_business_settings('mail_config');
        
                    if ($emailServices_smtp['status'] == 0) {
                        $emailServices_smtp = Helpers::get_business_settings('mail_config_sendgrid');
                    }
        
                    if ($emailServices_smtp['status'] == 1) {
                        Mail::to($user->email)->queue(new \App\Mail\OrderPlaced($order_id));
                    }
                }
        
                $fcm_token = $user->cm_firebase_token;
        
                if ($data['payment_method'] != 'cash_on_delivery' && $or['payment_method'] != 'offline_payment') {
                    $value = Helpers::order_status_update_message('confirmed');
                    Helpers::brand_master_order_status_messages($order_id, $user->id, 'order_place');
                } else {
                    $value = Helpers::order_status_update_message('pending');
                    Helpers::brand_master_order_status_messages($order_id, $user->id, 'order_place');
                }
        
                if ($value) {
                    $data_push = [
                        'title' => translate('order'),
                        'description' => $value,
                        'order_id' => $order_id,
                        'image' => '',
                    ];
        
                    Helpers::send_push_notif_to_device($fcm_token, $data_push);
                }
        
                OrderLogHelper::log('notifications_sent', $order_id, $user->id);
        
            } catch (\Exception $exception) {
                OrderLogHelper::log('notification_error', $order_id, $user->id, [
                    'error' => $exception->getMessage()
                ]);
            }
        
            OrderLogHelper::log('generate_order_end', $order_id, $user->id);
            $referee  = Referral::where('referee_user_id',$user->id)->where('status', 'pending')->first();
        
            if($referee){
                $referEarn = ReferEarn::where([
                    'referral_code' => $referee->referral_code,
                    'user_type' => 'referrer'
                ])
                ->whereDate('start_date', '<=', now())
                ->whereDate('end_date', '>=', now())
                ->first();
                $randomCode = strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8));
              
                // if($referEarn){
                //     if($referEarn->referrer_type == 'wallet_credit'){
                         
                //         $current_wallet = $user->wallet_balance ?? 0;
                //         $reward_value = $referEarn->wallet_credit_amount;
                        
                //         // 1. Calculate new balance
                //         $new_wallet_balance = $current_wallet + $reward_value;
                        
                //         // 2. Update user wallet
                //         User::where('id', $referee->referrer_user_id)->update(['wallet_balance' => $new_wallet_balance]);
                        
                //         // 3. Log wallet transaction
                //         $transactionData = [
                //             'user_id' =>$referee->referrer_user_id,
                //             'transaction_id' => OrderManager::gen_unique_id(),
                //             'credit' => $reward_value,
                //             'debit' => 0.00,
                //             'admin_bonus' => 0.00,
                //             'balance' => $new_wallet_balance,
                //             'transaction_type' => 'add_wallet',
                //             'reference' => 'refer_and_earn',
                //             'created_at' => now(),
                //             'updated_at' => now(),
                //         ];
                         
                //         WalletTransaction::create($transactionData);
                //     }
                    
                //     if($referEarn->referrer_type == 'free_delivery_voucher'){
                //         $coupon = new Coupon();
                //         $coupon->coupon_type = 'free_delivery';
                //         $coupon->title = 'free_delivery_voucher';
                //         $coupon->code = $randomCode;
                //         $coupon->start_date = $referEarn->start_date;
                //         $coupon->expire_date = $referEarn->end_date;
                //         $coupon->status = 1;
                //         $coupon->min_purchase = Convert::usd($referEarn->minimum_order_amount);
                //         $coupon->coupon_bearer = 'inhouse';
                //         $coupon->seller_id = NULL;
                //         $coupon->customer_id = $referee->referrer_user_id;
                //         $coupon->limit = 1;
                //         $coupon->save();
                //     }
                    
                //     if($referEarn->referrer_type == 'discount_coupon'){ 
                //         $discount_type = $referEarn->discount_type == 'flat' ? 'amount' : 'percentage';
                //         $coupon = new Coupon();
                //         $coupon->coupon_type = 'discount_on_purchase';
                //         $coupon->title = 'discount_coupon';
                //         $coupon->code = $randomCode;
                //         $coupon->start_date = $referEarn->start_date;
                //         $coupon->expire_date = $referEarn->end_date;
                //         $coupon->status = 1;
                //         $coupon->min_purchase = Convert::usd($referEarn->minimum_order_amount);
                //         $coupon->coupon_bearer = 'inhouse';
                //         $coupon->seller_id = NULL;
                //         $coupon->customer_id = $referee->referrer_user_id;
                //         $coupon->limit = 1;
                //         $coupon->discount_type = $discount_type; 
                //         $coupon->discount = $discount_type == 'amount' ? Convert::usd($referEarn->discount_value) : $referEarn['discount'];
                //         $coupon->max_discount = '1000';
                //         $coupon->save();
                //     }
                // }
                if ($referEarn) {

                    $referrerUserId = $referee->referrer_user_id;
                    $referrer = User::find($referrerUserId);
                
                    // Safety check
                    if (!$referrer) {
                        return;
                    }
                
                    /** ==============================
                     * 1. WALLET CREDIT REWARD
                     * ============================== */
                    if ($referEarn->referrer_type === 'wallet_credit') {
                
                        $current_wallet = $referrer->wallet_balance ?? 0;
                        $reward_value = $referEarn->wallet_credit_amount ?? 0;
                
                        $new_wallet_balance = $current_wallet + $reward_value;
                
                        // Update wallet safely using increment
                        User::where('id', $referrerUserId)->update([
                            'wallet_balance' => $new_wallet_balance,
                        ]);
                
                        // Log wallet transaction
                        WalletTransaction::create([
                            'user_id'         => $referrerUserId,
                            'transaction_id'  => OrderManager::gen_unique_id(),
                            'credit'          => $reward_value,
                            'debit'           => 0.00,
                            'admin_bonus'     => 0.00,
                            'balance'         => $new_wallet_balance,
                            'transaction_type'=> 'add_wallet',
                            'reference'       => 'refer_and_earn',
                            'created_at'      => now(),
                            'updated_at'      => now(),
                        ]);
                    }
                
                
                    /** ==============================
                     * 2. FREE DELIVERY VOUCHER
                     * ============================== */
                    if ($referEarn->referrer_type === 'free_delivery_voucher') {
                
                        $coupon = new Coupon();
                        $coupon->coupon_type = 'free_delivery';
                        $coupon->title = $referEarn->title ?? 'free_delivery_voucher';
                        $coupon->code = $randomCode;
                        $coupon->start_date = $referEarn->start_date;
                        $coupon->expire_date = $referEarn->end_date;
                        $coupon->status = 1;
                        $coupon->min_purchase = Convert::usd($referEarn->minimum_order_amount);
                        $coupon->coupon_bearer = 'inhouse';
                        $coupon->seller_id = 0; // safer than NULL
                        $coupon->customer_id = $referrerUserId;
                        $coupon->limit = 1;
                        $coupon->save();
                    }
                
                
                    /** ==============================
                     * 3. DISCOUNT COUPON REWARD
                     * ============================== */
                    if ($referEarn->referrer_type === 'discount_coupon') {
                
                        $discount_type = $referEarn->discount_type === 'flat' ? 'amount' : 'percentage';
                
                        $coupon = new Coupon();
                        $coupon->coupon_type = 'discount_on_purchase';
                        $coupon->title = $referEarn->title ?? 'discount_coupon';
                        $coupon->code = $randomCode;
                        $coupon->start_date = $referEarn->start_date;
                        $coupon->expire_date = $referEarn->end_date;
                        $coupon->status = 1;
                        $coupon->min_purchase = Convert::usd($referEarn->minimum_order_amount);
                        $coupon->coupon_bearer = 'inhouse';
                        $coupon->seller_id = 0;
                        $coupon->customer_id = $referrerUserId;
                        $coupon->limit = 1;
                
                        // Correct discount assignment
                        $coupon->discount_type = $discount_type;
                        $coupon->discount = $discount_type === 'amount'
                            ? Convert::usd($referEarn->discount_value)
                            : $referEarn->discount_percentage;   // Corrected field
                
                        // Set correct max discount
                        $coupon->max_discount = $discount_type === 'percentage'
                            ? ($referEarn->max_discount_value ?? 1000)
                            : 0;
                
                        $coupon->save();
                    }
                }
            }
            
            if ($referee) {
                $referee->status = 'completed'; // or whatever your status value is
                $referee->save();
            }
            if (Helpers::get_business_settings('prompt_membership_flag') == 0) {
                try {
    
                    $prana_tenant_id = Helpers::get_business_settings('prana_tenantId') ?? '';
                
                    // Fetch branch safely
                    $branch = Branch::where('id', $branch_id)->first();
                    $loc_code = $branch->loc_code ?? '';
                
                    // Update inventory
                    WMSIntegration::Inventory_Update($prana_tenant_id, $order_id, $loc_code);
                
                    // Correct function call (removed trailing comma)
                    WMSIntegration::bb_inventory_update($order_id, $loc_code);
                
                } catch (\Exception $ex) {
                
                    // Always log errors instead of silently ignoring
                    error_log(
                        "[" . date('Y-m-d H:i:s') . "] inventory_update_error: " . $ex->getMessage() . PHP_EOL,
                        3,
                        storage_path("logs/inventory_update.log")
                    );
                }
            }
            
            return $order_id;
        }
        
        public static function sendOrderNotification($title, $body, $branchId = null)
        {
            // 2️⃣ Get Firebase config from DB
            $configRow = DB::table('business_settings')
                ->where('type', 'firebase_config_web')
                ->first();
    
            if (!$configRow || empty($configRow->value)) {
                return ["error" => "Firebase config not found in DB"];
            }
    
            $firebaseConfig = json_decode($configRow->value, true);
            $projectId = $firebaseConfig['projectId'] ?? null;
    
            if (!$projectId) {
                return ["error" => "Missing projectId in Firebase config"];
            }
    
            // 3️⃣ Load service account JSON
            $serviceAccountPath = storage_path('app/public/json/nature-milk_firebase.json');
            if (!file_exists($serviceAccountPath)) {
                return ["error" => "Service account JSON not found at {$serviceAccountPath}"];
            }
    
            $serviceAccount = json_decode(file_get_contents($serviceAccountPath), true);
    
            // 4️⃣ Generate OAuth2 Access Token
            $oauth = new OAuth2([
                'audience' => 'https://oauth2.googleapis.com/token',
                'issuer' => $serviceAccount['client_email'],
                'signingAlgorithm' => 'RS256',
                'signingKey' => $serviceAccount['private_key'],
                'tokenCredentialUri' => 'https://oauth2.googleapis.com/token',
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            ]);
    
            $oauth->setGrantType('urn:ietf:params:oauth:grant-type:jwt-bearer');
            $tokenData = $oauth->fetchAuthToken();
            $accessToken = $tokenData['access_token'] ?? null;
    
            if (!$accessToken) {
                return ["error" => "Failed to generate Firebase access token"];
            }
    
            $topics = ['admin_orders'];
            if ($branchId) {
                $topics[] = "branch_{$branchId}_orders";
            }
        
            // 5️⃣ Send notification to all topics
            $results = [];
            foreach ($topics as $topic) {
                $payload = [
                    "message" => [
                        "topic" => $topic,
                        "notification" => [
                            "title" => $title,
                            "body" => $body,
                        ],
                        "data" => [
                            "type" => "order_management",
                            "title" => $title,
                            "body" => $body,
                        ],
                        "webpush" => [
                            "notification" => [
                                "title" => $title,
                                "body" => $body,
                                "icon" => "/firebase-logo.png"
                            ],
                            "fcm_options" => [
                                "link" => "/admin/orders"
                            ]
                        ]
                    ]
                ];
        
                $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    "Authorization: Bearer " . $accessToken,
                    "Content-Type: application/json"
                ]);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        
                $response = curl_exec($ch);
                $error = curl_error($ch);
                curl_close($ch);
        
                $results[] = [
                    'topic' => $topic,
                    'response' => json_decode($response, true),
                    'error' => $error ?: null
                ];
            }
        
            // 6️⃣ Return results
            return [
                'sent_to' => $topics,
                'results' => $results,
            ];
        }
        
        public static function formatIndianMobile($mobile)
        {
            $mobile = preg_replace('/[^0-9]/', '', $mobile);
        
            if (strlen($mobile) == 12 && substr($mobile, 0, 2) == '91') {
                return '+'.$mobile;
            }
        
            if (strlen($mobile) == 10) {
                return '+91'.$mobile;
            }
        
            return null;
        }

        
        public static function sendOrderStatusWhatsapp($mobileNo, $status)
        {
            try {
        
                // Validate status
                if (!in_array($status, ['approved', 'rejected'])) {
                    return [
                        'status' => false,
                        'message' => 'Invalid status'
                    ];
                }
                
                $formattedMobile = self::formatIndianMobile($mobileNo);

                if (!$formattedMobile) {
                    return [
                        'status' => false,
                        'message' => 'Invalid mobile number format'
                    ];
                }
        
                // Get WhatsApp config
                $setting = DB::table('business_settings')
                    ->where('type', 'qikchat_whatsapp_config')
                    ->first();
        
                if (!$setting) {
                    return [
                        'status' => false,
                        'message' => 'WhatsApp configuration not found'
                    ];
                }
        
                $config = json_decode($setting->value, true);
        
                // Prepare WhatsApp template payload
                $payload = [
                    'to_contact' => $formattedMobile,
                    'type'       => 'template',
                    'template'   => [
                        'name'     => 'prompt_approve_reject',
                        'language' => 'en',
                        'components' => [
                            [
                                'type'       => 'body',
                                'parameters' => [
                                    [
                                        'type' => 'text',
                                        'text' => $status
                                    ]
                                ]
                            ]
                        ]
                    ]
                ];
        
                // Send WhatsApp message
                $response = Http::withHeaders([
                    'QIKCHAT-API-KEY' => $config['authkey'],
                    'Content-Type'   => 'application/json',
                ])->post($config['url'], $payload);
                error_log("[" . now() . "] order-sendOrderStatusWhatsapp" .json_encode($response). PHP_EOL, 3, 'orderPlaceLog.txt');
        
                if ($response->successful()) {
                    return [
                        'status' => true,
                        'message' => 'WhatsApp message sent successfully',
                        'response' => $response->json()
                    ];
                }
        
                return [
                    'status' => false,
                    'message' => 'WhatsApp API failed',
                    'response' => $response->json()
                ];
        
            } catch (\Exception $e) {
                return [
                    'status' => false,
                    'message' => $e->getMessage()
                ];
            }
        }


}
