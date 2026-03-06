<?php

namespace App\Http\Controllers\Web;


use App\CPU\CartManager;
use App\CPU\Helpers;
use App\CPU\ProductManager;
use App\Http\Controllers\Controller;
use App\Model\Cart;
use App\Model\Color;
use App\Model\Order;
use App\Model\OrderDetail;
use App\Model\Product;
use App\Model\ShippingType;
use App\Model\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Model\DeletedFreeProduct;
use Illuminate\Support\Facades\DB;
use App\Model\OrderValuePromo;
use App\Services\CartRedemptionService;
use Illuminate\Support\Facades\Log;

class CartController extends Controller
{
    public function __construct(
        private OrderDetail $order_details,
        private Product $product,
    ) {

    }
    
    public function delete_free_product(Request $request)
    {
        try {
            $user_id = auth('customer')->id();
            $product = Product::find($request->product_id);
    
            DB::table('deleted_free_products')->updateOrInsert(
                [
                    'customer_id' => $user_id,
                    'product_id'  => $request->product_id,
                    'promo_id'    => $request->promo_id,
                    'order_id'    => null,
                ],
                [
                    
                    'product_details' => $product ? json_encode($product) : null,
                    'updated_at'     => now(),
                    'deleted_at'     => now(),
                ]
            );
    
            return response()->json([
                'status'  => 1,
                'message' => 'Free product removed successfully'
            ], 200);
    
        } catch (\Exception $e) {
            \Log::error('Delete Free Product Error: ' . $e->getMessage());
    
            return response()->json([
                'status'  => 0,
                'message' => 'Something went wrong.'
            ], 500);
        }
    }
    
    
    public function add_free_product(Request $request)
    {
        try {
            $user_id = auth('customer')->id();
            $currentTimeOVP = now();
    
            // Get customer promo usage
            $orders = Order::where('customer_id', $user_id)
                ->whereNotNull('order_value_promo_id')
                ->whereNotNull('order_promo_value')
                ->get();
    
            $usedPromoCounts = $orders->groupBy(function ($order) {
                return $order->order_value_promo_id . '_' . $order->order_promo_value;
            })->map->count();
    
            // Get active promos
            $promos = OrderValuePromo::where('status', 1)
                ->where('start_time', '<=', $currentTimeOVP)
                ->where('end_time', '>=', $currentTimeOVP)
                ->orderBy('order_value', 'asc')
                ->get();
    
            // Filter valid promos
            $filteredPromos = $promos->filter(function ($promo) use ($usedPromoCounts) {
                $key = $promo->id . '_' . $promo->order_value;
                $usedCount = $usedPromoCounts->get($key, 0);
                return $usedCount < $promo->order_limit;
            })->values();
    
            foreach ($filteredPromos as $promo) {
                $promoProductIds = json_decode($promo->product_id, true);
    
                // Get deleted products of this promo for this user
                $deletedProducts = DB::table('deleted_free_products')
                    ->where('customer_id', $user_id)
                    ->where('promo_id', $promo->id)
                    ->whereIn('product_id', $promoProductIds)
                    ->whereNull('order_id') // not yet used in an order
                    ->pluck('product_id')
                    ->toArray();
    
                // Compare & delete only if product exists in promo’s product list
                $toDelete = array_intersect($deletedProducts, $promoProductIds);
    
                if (!empty($toDelete)) {
                    DB::table('deleted_free_products')
                        ->where('customer_id', $user_id)
                        ->where('promo_id', $promo->id)
                        ->whereNull('order_id')
                        ->whereIn('product_id', $toDelete)
                        ->delete();
                }
            }
    
            return response()->json([
                'status' => 1,
                'message' => 'All deleted free products added successfully'
            ], 200);
    
        } catch (\Exception $e) {
            return response()->json([
                'status' => 0,
                'message' => 'Something went wrong.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    //Danayya 16122025
    // public function variant_price(Request $request)
    // {
        
    //     $notify = Helpers::get_business_settings('notify_me') ?? 0;
    //     $product = Product::find($request->id);
    //     $branch_id = $product->branch_id ?? 1;
    //     $customerId = Auth::guard('customer')->id() ?? 0;
    //     $str = '';
    //     $quantity = 0;
    //     $price = 0;
        
    //     $tax = 0;
    //     $discount = 0;
        
    //     $product = Product::query()
    //     ->withCustomerPrice($branch_id, $customerId)
    //     ->where('products.id', $request->id)
    //     ->firstOrFail();
        
    //     $pro_discount = json_decode($product->resolved_discount_json, true);
        
    //     $basePrice = $product->final_price ?? $product->unit_price;

    //     if ($request->has('color')) {
    //         $str = Color::where('code', $request['color'])->first()->name;
    //     }

    //     foreach (json_decode(Product::find($request->id)->choice_options) as $key => $choice) {
    //         if ($str != null) {
    //             $str .= '-' . str_replace(' ', '', $request[$choice->name]);
    //         } else {
    //             $str .= str_replace(' ', '', $request[$choice->name]);
    //         }
    //     }

    //     if ($str != null) {
    //         $count = count(json_decode($product->variation));
    //         for ($i = 0; $i < $count; $i++) {
    //             if (json_decode($product->variation)[$i]->type == $str) {
                    
    //                 $price = json_decode($product->variation)[$i]->price;
    //                 if ($pro_discount['discount_type'] === 'percent') {
    //                     $discount = ($price * $pro_discount['discount']) / 100;
    //                 } else {
    //                     $discount = $pro_discount['discount'];
    //                 }
                    
    //                 $discounted_price = $price - $discount;
                    
                    
    //                 // if ($product['tax_model'] === 'exclude') {
    //                 //     $tax = Helpers::tax_calculation($discounted_price, $product['tax'], 'percent');
    //                 // } elseif ($product['tax_model'] === 'include') {
    //                 //     $tax = Helpers::tax_calculation($discounted_price, $product['tax'], 'percent_include');
    //                 // }
                    
    //                 $tax = $product->tax_model=='exclude' ? Helpers::tax_calculation($discounted_price, $product['tax'], 'percent'):0;
    //                 $update_tax = $tax * $request->quantity;
    //                 $discount = Helpers::get_product_discount($product, json_decode($product->variation)[$i]->price);
    //                 $price = json_decode($product->variation)[$i]->price - $discount + $tax;
    //                 $quantity = json_decode($product->variation)[$i]->qty;
    //             }
    //         }
    //     } else {
            
    //         $price = $basePrice;
    //         if ($pro_discount['discount_type'] === 'percent') {
    //             $discount = ($price * $pro_discount['discount']) / 100;
    //         } else {
    //             $discount = $pro_discount['discount'];
    //         }
            
    //         $discounted_price = $price - $discount;
            
            
    //         // if ($product['tax_model'] === 'exclude') {
    //         //     $tax = Helpers::tax_calculation($discounted_price, $product['tax'], 'percent');
    //         // } elseif ($product['tax_model'] === 'include') {
    //         //     $tax = Helpers::tax_calculation($discounted_price, $product['tax'], 'percent_include');
    //         // }
            
    //         $tax = $product->tax_model=='exclude' ? Helpers::tax_calculation($discounted_price, $product['tax'], 'percent') : 0;
    //         $update_tax = $tax * $request->quantity;
    //         $discount = Helpers::get_product_discount($product, $basePrice);
    //         $price = $basePrice - $discount + $tax;
    //         $quantity = $product->current_stock;
    //     }

    //     $delivery_info = [];
    //     if(theme_root_path() == 'theme_fashion') {
    //         $delivery_info = ProductManager::get_products_delivery_charge($product, $request->quantity);
    //     }

    //     return [
    //         'price' => \App\CPU\Helpers::currency_converter($price * $request->quantity),
    //         'discount' => \App\CPU\Helpers::currency_converter($discount),
    //         'tax' => $product->tax_model=='exclude' ? \App\CPU\Helpers::currency_converter($tax) : 'incl.',
    //         'update_tax' => $product->tax_model=='exclude' ? \App\CPU\Helpers::currency_converter($update_tax) : 'incl.', // for others theme
    //         'quantity' => $product['product_type'] == 'physical' ? $quantity : 100,
    //         'delivery_cost' => isset($delivery_info['delivery_cost']) ? \App\CPU\Helpers::currency_converter($delivery_info['delivery_cost']):0,
    //         'notify_me' => $notify
    //     ];
    // }
    
    public function variant_price(Request $request)
    {
        $notify = Helpers::get_business_settings('notify_me') ?? 0;
    
        $customerId = Auth::guard('customer')->id() ?? 0;
    
        // 🔹 Load product WITH customer price
        $product = Product::query()
            ->withCustomerPrice(session('branch_id') ?? 1, $customerId)
            ->where('products.id', $request->id)
            ->firstOrFail();
    
        $branch_id = $product->branch_id ?? 1;
    
        // 🔹 Base price (customer price > unit price)
        $basePrice = $product->final_price ?? $product->unit_price;
    
        $str = '';
        $quantity = 0;
        $price = 0;
        $tax = 0;
        $discount = 0;
    
        $pro_discount = json_decode($product->resolved_discount_json, true);
    
        /* ================= COLOR + VARIANT STRING ================= */
        if ($request->has('color')) {
            $color = Color::where('code', $request['color'])->first();
            if ($color) {
                $str = $color->name;
            }
        }
    
        if ($product->choice_options) {
            foreach (json_decode($product->choice_options) as $choice) {
                $value = str_replace(' ', '', $request[$choice->name] ?? '');
                $str = $str ? $str . '-' . $value : $value;
            }
        }
    
        /* ================= VARIANT PRICE ================= */
        if ($str && $product->variation) {
            foreach (json_decode($product->variation) as $variant) {
                if ($variant->type === $str) {
    
                    // 🔹 Adjust variant price on top of customer base price
                    $variantPrice = $variant->price;
                    $price = $basePrice + ($variantPrice - $product->unit_price);
    
                    // Discount
                    $discount = Helpers::get_product_discount($product, $price);
                    $discounted_price = $price - $discount;
    
                    // Tax
                    $tax = $product->tax_model === 'exclude'
                        ? Helpers::tax_calculation($discounted_price, $product->tax, 'percent')
                        : 0;
    
                    $price = $discounted_price + $tax;
                    $quantity = $variant->qty;
                    break;
                }
            }
        }
        /* ================= NON-VARIANT PRICE ================= */
        else {
            $price = $basePrice;
    
            $discount = Helpers::get_product_discount($product, $price);
            $discounted_price = $price - $discount;
    
            $tax = $product->tax_model === 'exclude'
                ? Helpers::tax_calculation($discounted_price, $product->tax, 'percent')
                : 0;
    
            $price = $discounted_price + $tax;
            $quantity = $product->current_stock;
        }
    
        /* ================= DELIVERY ================= */
        $delivery_info = [];
        if (theme_root_path() === 'theme_fashion') {
            $delivery_info = ProductManager::get_products_delivery_charge($product, $request->quantity);
        }
    
        /* ================= RESPONSE ================= */
        return [
            'price'        => Helpers::currency_converter($price * $request->quantity),
            'discount'     => Helpers::currency_converter($discount),
            'tax'          => $product->tax_model === 'exclude'
                                ? Helpers::currency_converter($tax)
                                : 'incl.',
            'update_tax'   => $product->tax_model === 'exclude'
                                ? Helpers::currency_converter($tax * $request->quantity)
                                : 'incl.',
            'quantity'     => $product->product_type === 'physical' ? $quantity : 100,
            'delivery_cost'=> isset($delivery_info['delivery_cost'])
                                ? Helpers::currency_converter($delivery_info['delivery_cost'])
                                : 0,
            'notify_me'    => $notify
        ];
    }


    public function addToCart(Request $request)
    {
        $cart = CartManager::add_to_cart($request);
        session()->forget('coupon_code');
        session()->forget('coupon_type');
        session()->forget('coupon_bearer');
        session()->forget('coupon_discount');
        session()->forget('coupon_seller_id');
        
        session()->forget('coupon_corporate_id');
        session()->forget('coupon_corporate_name');
        session()->forget('coupon_corporate_type');
        session()->forget('coupon_corporate_type_of_d');
        return response()->json($cart);
    }

    public function updateNavCart()
    {
        return response()->json(['data' => view(VIEW_FILE_NAMES['products_cart_partials'])->render(), 'mobile_nav' => view(VIEW_FILE_NAMES['products_mobile_nav_partials'])->render()]);
    }

    //removes from Cart
    public function removeFromCart(Request $request)
    {
        $user = Helpers::get_customer();
        if ($user == 'offline') {
            if (session()->has('offline_cart') == false) {
                session()->put('offline_cart', collect([]));
            }
            $cart = session('offline_cart');

            $new_collection = collect([]);
            foreach ($cart as $item) {
                if ($item['id'] !=  $request->key) {
                    $new_collection->push($item);
                }
            }

            session()->put('offline_cart', $new_collection);
            return response()->json([$new_collection, 'message'=>translate('Item_has_been_removed_from_cart')]);
        } else {
            Cart::where(['id' => $request->key, 'customer_id' => auth('customer')->id()])->delete();
        }
        
        if(Auth::guard('customer')->check()){
            if (Cart::where('customer_id', auth('customer')->id())->count() == 0) {
                session()->forget([
                    'address_id',
                    'billing_address_id' 
                ]);
            }
            Cart::where('customer_id',auth('customer')->id())->update(['wallet_amount'=>0,'wallet_status'=>0,'loyalty_amount'=>0,'loyalty_status'=>0]);
        }
        
        session()->forget('coupon_code');
        session()->forget('coupon_type');
        session()->forget('coupon_bearer');
        session()->forget('coupon_discount');
        session()->forget('coupon_seller_id');
        session()->forget('shipping_method_id');
        session()->forget('order_note');
        
        session()->forget('coupon_corporate_id');
        session()->forget('coupon_corporate_name');
        session()->forget('coupon_corporate_type');
        session()->forget('coupon_corporate_type_of_d');

        return response()->json(['data' => view(VIEW_FILE_NAMES['products_cart_details_partials'])->render(), 'message'=>translate('Item_has_been_removed_from_cart')]);
    }

    //updated the quantity for a cart item
    public function updateQuantity(Request $request)
    {
        $response = CartManager::update_cart_qty($request);
        
        if(Auth::guard('customer')->check()){
            Cart::where('customer_id',auth('customer')->id())->update(['wallet_amount'=>0,'wallet_status'=>0,'loyalty_amount'=>0,'loyalty_status'=>0]);
        }

        session()->forget('coupon_code');
        session()->forget('coupon_type');
        session()->forget('coupon_bearer');
        session()->forget('coupon_discount');
        session()->forget('coupon_seller_id');
        
        session()->forget('coupon_corporate_id');
        session()->forget('coupon_corporate_name');
        session()->forget('coupon_corporate_type');
        session()->forget('coupon_corporate_type_of_d');

        if ($response['status'] == 0) {
            return response()->json($response);
        }
        return response()->json(view(VIEW_FILE_NAMES['products_cart_details_partials'])->render());
    }

    //updated the quantity for a cart item
    // public function updateQuantity_guest(Request $request)
    // {

    //     $sub_total=0;
    //     if(Auth::guard('customer')->check()){
    //         Cart::where('customer_id',auth('customer')->id())->update(['wallet_amount'=>0,'wallet_status'=>0]);
    //     }
    //     if(Auth::guard('customer')->check())
    //     {
    //         $response = CartManager::update_cart_qty($request);
    //         $cart=CartManager::get_cart();
    //         session()->forget('coupon_code');
    //         session()->forget('coupon_type');
    //         session()->forget('coupon_bearer');
    //         session()->forget('coupon_discount');
    //         session()->forget('coupon_seller_id');
            
    //         session()->forget('coupon_corporate_id');
    //         session()->forget('coupon_corporate_name');
    //         session()->forget('coupon_corporate_type');
    //         session()->forget('coupon_corporate_type_of_d');

    //         $product = Cart::find($request->key);
    //         $quantity_price = Helpers::currency_converter($product['price']*(int)$product['quantity']);
    //         $discount_price = Helpers::currency_converter(($product['price']-$product['discount'])*(int)$product['quantity']);

    //         foreach($cart as $cartItem)
    //         {
    //             $sub_total+=($cartItem['price']-$cartItem['discount'])*$cartItem['quantity'];
    //         }
    //         $total_price = Helpers::currency_converter($sub_total);

    //         if ($response['status'] == 0) {
    //             return response()->json([
    //                 'status'=>$response['status'],
    //                 'message'=> $response['message'],
    //                 'qty'=>$response['status'] == 0 ? $response['qty']:$request->quantity,
    //             ]);
    //         }

    //         return response()->json([
    //             'status'=>$response['status'],
    //             'message'=> translate('successfully_updated!'),
    //             'qty'=>$response['status'] == 0 ? $response['qty']:$request->quantity,
    //             'total_price'=>$total_price,
    //             'discount_price'=>$discount_price,
    //             'quantity_price'=>$quantity_price,
    //         ]);
    //     }else{
    //         $cart=CartManager::get_cart();
    //         $offline_cart = session()->get('offline_cart');
    //         $quantity_price = 0;
    //         $discount_price = 0;
    //         $status = 1;
    //         $message = translate('successfully_updated!');

    //         $new_cart = collect();
    //         foreach ($offline_cart as $key => $value) {
    //             if ($value["id"] == $request->key) {

    //                 $product = Product::find($value['product_id']);
    //                 $count = count(json_decode($product->variation));

    //                 if ($count) {
    //                     for ($i = 0; $i < $count; $i++) {
    //                         if (json_decode($product->variation)[$i]->type == $value['variant']) {
    //                             if (json_decode($product->variation)[$i]->qty < $request->quantity) {
    //                                 $status = 0;
    //                                 $qty = $value['quantity'];
    //                                 $message = translate('sorry_stock_is_limited');
    //                             }
    //                         }
    //                     }
    //                 } else if (($product['product_type'] == 'physical') && $product['current_stock'] < $request->quantity) {
    //                     $status = 0;
    //                     $qty = $value['quantity'];
    //                     $message = translate('sorry_stock_is_limited');
    //                 }
    //                 if ($status) {
    //                     $qty = $request->quantity;
    //                     $value["quantity"] = $request->quantity;
    //                 }

    //                 $quantity_price = Helpers::currency_converter($value['price']*(int)$qty);
    //                 $discount_price = Helpers::currency_converter(($value['price']-$value['discount'])*(int)$qty);
    //             }
    //             $new_cart->push($value);
    //         }

    //         foreach($cart as $cartItem)
    //         {
    //             $sub_total+=($cartItem['price']-$cartItem['discount'])*$cartItem['quantity'];
    //         }
    //         $total_price = Helpers::currency_converter($sub_total);

    //         session()->put('offline_cart', $new_cart);

    //         return response()->json([
    //             'status'=>$status,
    //             'message'=> $message,
    //             'qty'=>$qty,
    //             'total_price'=>$total_price,
    //             'discount_price'=>$discount_price,
    //             'quantity_price'=>$quantity_price,
    //         ]);
    //     }
    // }
    
    public function updateQuantity_guest(Request $request)
    {
        $sub_total = 0;
        $added_new_row = false; // track new row
        if (!$request->ajax()) {
            return response()->json(['status' => 0, 'message' => 'Invalid request type'], 400);
        }
    
        // LOGGED-IN USERS
        if (Auth::guard('customer')->check()) {
            Cart::where('customer_id',auth('customer')->id())->update(['wallet_amount'=>0,'wallet_status'=>0,'loyalty_amount'=>0,'loyalty_status'=>0]);
    
            $response = CartManager::update_cart_qty($request);
            $cart = CartManager::get_cart();
    
            session()->forget([
                'coupon_code','coupon_type','coupon_bearer','coupon_discount',
                'coupon_seller_id','coupon_corporate_id','coupon_corporate_name','coupon_corporate_type'
            ]);
    
            $product = Cart::find($request->key);
            if (!$product) {
                return response()->json(['status' => 0, 'message' => 'Cart item not found']);
            }
    
            $quantity_price = Helpers::currency_converter($product['price'] * (int)$product['quantity']);
            $discount_price = Helpers::currency_converter(($product['price'] - $product['discount']) * (int)$product['quantity']);
    
            foreach ($cart as $cartItem) {
                $sub_total += ($cartItem['price'] - $cartItem['discount']) * $cartItem['quantity'];
            }
            $total_price = Helpers::currency_converter($sub_total);
            $cart_rows = [];
            foreach ($cart as $c) {
                $cart_rows[] = [
                    'id'            => $c['id'],
                    'product_id'    => $c['product_id'],
                    'qty'           => $c['quantity'],
                    'price'         => Helpers::currency_converter($c['price']),
                    'discount'      => Helpers::currency_converter($c['discount']),
                    'discount_price'=> Helpers::currency_converter(($c['price'] - $c['discount']) * $c['quantity']),
                    'line_total'    => Helpers::currency_converter(($c['price'] - $c['discount']) * $c['quantity']),
                    'name'          => $c['name'] ?? '',
                ];
            }
            
            // return response()->json([
            //     'status'      => $response['status'],
            //     'message'     =>  $response['status'] == 0 ? $response['message'] : translate('successfully_updated!'),
            //     'cart'        => $cart_rows,   // << full snapshot
            //     'total_price' => $total_price,
            // ]);
            return response()->json([
                'status'        => $response['status'],
                'message'       => $response['status'] == 0 ? $response['message'] : translate('successfully_updated!'),
                'qty'           => $response['status'] == 0 ? $response['qty'] : $request->quantity,
                'total_price'   => $total_price,
                'discount_price'=> $discount_price,
                'quantity_price'=> $quantity_price,
                'refresh'       => $added_new_row ? 1 : 0, // ✅ new flag
            ]);
        }
    
        // --------------------  GUEST CART UPDATE --------------------
        $offline_cart = collect(session()->get('offline_cart', []));
        $status  = 1;
        $message = translate('successfully_updated!');
        $qty     = (int)$request->quantity;
        $quantity_price = 0;
        $discount_price = 0;
    
        $new_cart = collect();
    
        foreach ($offline_cart as $item) {
            if ($item['id'] == $request->key) {
                $product = Product::find($item['product_id']);
                if (!$product) {
                    return response()->json(['status' => 0, 'message' => 'Product not found']);
                }
    
                // -------- STOCK CHECK (as before) --------
                $count = count(json_decode($product->variation));
                if ($count) {
                    foreach (json_decode($product->variation) as $variation) {
                        if ($variation->type == $item['variant'] && $variation->qty < $qty) {
                            $status = 0; $qty = $item['quantity'];
                            $message = translate('sorry_stock_is_limited');
                        }
                    }
                } elseif ($product['product_type'] == 'physical' && $product['current_stock'] < $qty) {
                    $status = 0; $qty = $item['quantity'];
                    $message = translate('sorry_stock_is_limited');
                }
    
                // -------- RESOLVED DISCOUNT LOGIC (for guests) --------
                if ($status) {
                    // decode promo
                    $resolved = json_decode($product->resolved_discount_json, true);
                    $max_order_qty = $resolved['max_order_qty'] ?? 0;
    
                    // for guests treat "previous order qty" as 0, but
                    // also check if another offline_cart row exists for same product
                    $previous_cart_qty = $offline_cart
                        ->where('product_id', $product->id)
                        ->where('id', '<>', $item['id'])
                        ->sum('quantity');
    
                    $remaining = $max_order_qty > 0
                        ? max(0, $max_order_qty - $previous_cart_qty)
                        : 0;
    
                    $newQty = $qty;
    
                    if ($max_order_qty > 0 && $newQty > $remaining) {
                        // part fits in promo, overflow goes to normal row
                        $promoQty   = $remaining;
                        $overflow   = $newQty - $promoQty;
    
                        // update this row as promo
                        $item['quantity'] = $promoQty;
                        $item['max_order_status'] = 0;
                        $item['discount'] = $product->discount_type == 'flat'
                            ? ($product->discount ?? 0)
                            : (Helpers::get_product_discount($product, $item['price'], false) ?? 0);
    
                        // clone overflow row
                        if ($overflow > 0) {
                            $clone = $item;
                            $clone['id'] = uniqid();          // new key
                            $clone['quantity'] = $overflow;
                            $clone['max_order_status'] = 1;
                            // normal discount (if any)
                            $clone['discount'] = $product->discount_type == 'flat'
                                ? ($product->discount ?? 0)
                                : (Helpers::get_product_discount($product, $item['price'], false) ?? 0);
                            $new_cart->push($clone);
                            $added_new_row = true; // ✅ mark
                        }
                        $qty = $promoQty;
                    } else {
                        // all normal OR fits within promo
                        $item['quantity'] = $newQty;
                        $item['max_order_status'] = ($max_order_qty > 0 && $newQty <= $remaining) ? 0 : 1;
                        $item['discount'] = $product->discount_type == 'flat'
                            ? ($product->discount ?? 0)
                            : (Helpers::get_product_discount($product, $item['price'], false) ?? 0);
                    }
    
                    $quantity_price = Helpers::currency_converter($item['price'] * (int)$item['quantity']);
                    $discount_price = Helpers::currency_converter(($item['price'] - $item['discount']) * (int)$item['quantity']);
                }
            }
            $new_cart->push($item);
        }
    
        // -------- TOTALS --------
        foreach ($new_cart as $c) {
            $sub_total += ($c['price'] - $c['discount']) * $c['quantity'];
        }
        $total_price = Helpers::currency_converter($sub_total);
    
        session()->put('offline_cart', $new_cart);
        $cart_rows = [];
        foreach ($new_cart as $c) {
            $cart_rows[] = [
                'id'            => $c['id'],
                'product_id'    => $c['product_id'],
                'qty'           => $c['quantity'],
                'price'         => Helpers::currency_converter($c['price']),
                'discount'      => Helpers::currency_converter($c['discount']),
                'discount_price'=> Helpers::currency_converter(($c['price'] - $c['discount']) * $c['quantity']),
                'line_total'    => Helpers::currency_converter(($c['price'] - $c['discount']) * $c['quantity']),
                'name'          => $c['name'] ?? '',
            ];
        }
        
        // return response()->json([
        //     'status'      => $status,
        //     'message'     => $message,
        //     'cart'        => $cart_rows,   // << full snapshot
        //     'total_price' => $total_price,
        // ]);

        return response()->json([
            'status'        => $status,
            'message'       => $message,
            'qty'           => $qty,
            'total_price'   => $total_price,
            'discount_price'=> $discount_price,
            'quantity_price'=> $quantity_price,
            'refresh'       => $added_new_row ? 1 : 0, // ✅ new flag
        ]);
    }
    
    //updated the quantity for a cart item
    public function updateOrderNotes(Request $request)
    {
        $request->validate([
            'cart_id' => 'required|exists:carts,id',
            'order_note' => 'nullable|string'
        ]);
    
        Cart::where('id', $request->cart_id)->update([
            'order_note' => $request->order_note,
            'updated_at' => now()
        ]);
    
        return response()->json(['success' => true, 'message' => 'Note updated']);
    }


    // public function order_again(Request $request){
    //     $order_products = $this->order_details->where('order_id', $request->order_id)->get();
    //     $order_product_count = $order_products->count();
    //     $add_to_cart_count = 0;
    //     $tax = 0;

    //     foreach ($order_products as $order_product) {
    //         $product = $this->product->active()->find($order_product->product_id);
    //         if($product) {
    //             $product_valid = true;
    //             if (($product['product_type'] == 'physical') && ($product['current_stock'] < $order_product['qty']) && ($product['min_qty'] >= $order_product['qty'])) {
    //                 $product_valid = false;
    //             }

    //             if ($product_valid) {
    //                 $color = null;
    //                 $choices = [];
    //                 if ($order_product->variation) {
    //                     $variation = json_decode($order_product->variation, true);

    //                     if (isset($variation['color']) && $variation['color']) {
    //                         $color = Color::where('name', $variation['color'])->first()->code;
    //                         $i = 1;
    //                         foreach ($variation as $key => $var) {
    //                             if ($key != 'color') {
    //                                 $choices['choice_' . $i] = $var;
    //                                 $i++;
    //                             }
    //                         }
    //                     } else {
    //                         $i = 1;
    //                         foreach ($variation as $key => $var) {
    //                             $choices['choice_' . $i] = $var;
    //                             $i++;
    //                         }
    //                     }
    //                 }

    //                 $user = Helpers::get_customer($request);
    //                 //generate group id
    //                 $cart_check = Cart::where([
    //                     'customer_id' => $user->id,
    //                     'seller_id' => ($product->added_by == 'admin') ? 1 : $product->user_id,
    //                     'seller_is' => $product->added_by])->first();

    //                 if (isset($cart_check)) {
    //                     $cart_group_id = $cart_check['cart_group_id'];
    //                 } else {
    //                     $cart_group_id = $user->id . '-' . Str::random(5) . '-' . time();
    //                 }
    //                 //generate group id end

    //                 $price = 0;
    //                 if (json_decode($product->variation)) {
    //                     $count = count(json_decode($product->variation));

    //                     for ($i = 0; $i < $count; $i++) {
    //                         if (json_decode($product->variation)[$i]->type == $order_product->variant) {
    //                             $price = json_decode($product->variation)[$i]->price;
    //                             if (json_decode($product->variation)[$i]->qty < $order_product->quantity) {
    //                                 $product_valid = false;
    //                             }
    //                         }
    //                     }
    //                 } else {
    //                     $price = $product->unit_price;
    //                 }
                    
    //                 $pro_discount = json_decode($product->resolved_discount_json, true);
    //                 if ($pro_discount['discount_type'] === 'percent') {
    //                     $discount = ($price * $pro_discount['discount']) / 100;
    //                 } else {
    //                     $discount = $pro_discount['discount'];
    //                 }
                    
    //                 $discounted_price = $price - $discount;
                    
                    
    //                 if ($product['tax_model'] === 'exclude') {
    //                     $tax = Helpers::tax_calculation($discounted_price, $product['tax'], 'percent');
                        
    //                 } elseif ($product['tax_model'] === 'include') {
    //                     $tax = Helpers::tax_calculation($discounted_price, $product['tax'], 'percent_include');
                        
    //                 }

    //                 //$tax = Helpers::tax_calculation($price, $product['tax'], 'percent');
    //                 if ($product_valid && $price != 0) {
    //                     $cart_exist = Cart::where(['customer_id'=>$user->id, 'variations'=>$order_product->variation, 'product_id'=>$order_product->product_id])->first();
    //                     if(!$cart_exist){
    //                         $cart = new Cart();
    //                         $cart['cart_group_id'] = $cart_group_id;
    //                         $cart['color'] = $color;
    //                         $cart['product_id'] = $order_product->product_id;
    //                         $cart['product_type'] = $product->product_type;
    //                         $cart['choices'] = json_encode($choices);
    //                         $cart['variations'] = $order_product->variation;
    //                         $cart['variant'] = $order_product->variant;
    //                         $cart['customer_id'] = $user->id ?? 0;
    //                         $cart['quantity'] = $product->minimum_order_qty;
    //                         $cart['price'] = $price;
    //                         $cart['tax'] = $tax;
    //                         $cart['tax_model'] = $product->tax_model;
    //                         $cart['slug'] = $product->slug;
    //                         $cart['name'] = $product->name;
    //                         $cart['discount'] = Helpers::get_product_discount($product, $price);
    //                         $cart['thumbnail'] = $product->thumbnail;
    //                         $cart['seller_id'] = ($product->added_by == 'admin') ? 1 : $product->user_id;
    //                         $cart['seller_is'] = $product->added_by;
    //                         $cart['shipping_cost'] = $product->product_type == 'physical' ? CartManager::get_shipping_cost_for_product_category_wise($product, $order_product->qty) : 0;
    //                         if ($product->added_by == 'seller') {
    //                             $cart['shop_info'] = Shop::where(['seller_id' => $product->user_id])->first()->name;
    //                         } else {
    //                             $cart['shop_info'] = Helpers::get_business_settings('company_name');
    //                         }

    //                         $shippingMethod = Helpers::get_business_settings('shipping_method');

    //                         if ($shippingMethod == 'inhouse_shipping') {
    //                             $admin_shipping = ShippingType::where('seller_id', 0)->first();
    //                             $shipping_type = isset($admin_shipping) == true ? $admin_shipping->shipping_type : 'order_wise';

    //                         } else {
    //                             if ($product->added_by == 'admin') {
    //                                 $admin_shipping = ShippingType::where('seller_id', 0)->first();
    //                                 $shipping_type = isset($admin_shipping) == true ? $admin_shipping->shipping_type : 'order_wise';
    //                             } else {
    //                                 $seller_shipping = ShippingType::where('seller_id', $product->user_id)->first();
    //                                 $shipping_type = isset($seller_shipping) == true ? $seller_shipping->shipping_type : 'order_wise';
    //                             }
    //                         }

    //                         $cart['shipping_type'] = $shipping_type;
    //                         $cart->save();

    //                         $add_to_cart_count++;
    //                     }
    //                 }
    //             }
    //         }
    //     }

    //     if($order_product_count == $add_to_cart_count){
    //         session()->forget('coupon_code');
    //         session()->forget('coupon_type');
    //         session()->forget('coupon_bearer');
    //         session()->forget('coupon_discount');
    //         session()->forget('coupon_seller_id');
    //         session()->forget('shipping_method_id');
    //         session()->forget('order_note');
            
    //         session()->forget('coupon_corporate_id');
    //         session()->forget('coupon_corporate_name');
    //         session()->forget('coupon_corporate_type');
    //         session()->forget('coupon_corporate_type_of_d');

    //         return [
    //             'status' => 1,
    //             'message' => translate('added_to_cart_successfully!')
    //         ];
    //     }elseif($add_to_cart_count>0){
    //         return [
    //             'status' => 1,
    //             'message' => translate($add_to_cart_count.'_item_added_to_cart_successfully!')
    //         ];
    //     }{
    //         return [
    //             'status' => 0,
    //             'message' => translate('all_items_were_not_added_to_cart_as_they_are_currently_unavailable_for_purchase!')
    //         ];
    //     }
    // }
    
    public function order_again(Request $request)
    {
        $order_products = $this->order_details
            ->where('order_id', $request->order_id)
            ->get();
    
        $order_product_count = $order_products->count();
        $add_to_cart_count = 0;
    
        $customerId = auth('customer')->id() ?? 0;
        $user = Helpers::get_customer($request);
    
        foreach ($order_products as $order_product) {
    
            // ✅ Always load product using order product id
            $product = Product::query()
                ->withCustomerPrice($order_product->branch_id, $customerId)
                ->where('products.id', $order_product->product_id)
                ->active()
                ->first();
    
            if (!$product) {
                continue;
            }
    
            /* ---------------- STOCK CHECK ---------------- */
            $product_valid = true;
    
            if (
                $product->product_type === 'physical' &&
                $product->current_stock < $order_product->qty
            ) {
                $product_valid = false;
            }
    
            if (!$product_valid) {
                continue;
            }
    
            /* ---------------- VARIATION HANDLING ---------------- */
            $price = $product->final_price ?? $product->unit_price;
            $variant_qty = $product->current_stock;
    
            if ($order_product->variant && $product->variation) {
                foreach (json_decode($product->variation, true) as $variant) {
                    if ($variant['type'] === $order_product->variant) {
                        $price = $variant['price'];
                        $variant_qty = $variant['qty'];
                        break;
                    }
                }
    
                if ($variant_qty < $order_product->qty) {
                    continue;
                }
            }
            
            $resolved_discount = json_decode($product->resolved_discount_json, true);
                
            if ($resolved_discount && isset($resolved_discount['discount'])) {
                if ($resolved_discount['discount_type'] === 'percent') {
                    $discount = ($price * $resolved_discount['discount']) / 100;
                } else {
                    $discount = $resolved_discount['discount'];
                }
            } else {
                $discount = Helpers::get_product_discount($product, $price, true);
            }
    
            /* ---------------- DISCOUNT ---------------- */
            $discount = Helpers::get_product_discount($product, $price);
    
            $discounted_price = $price - $discount;
    
            /* ---------------- TAX ---------------- */
            if ($product->tax_model === 'exclude') {
                $tax = Helpers::tax_calculation($discounted_price, $product->tax, 'percent');
            } else {
                $tax = 0;
            }
    
            /* ---------------- CART GROUP ---------------- */
            $cart_check = Cart::where([
                'customer_id' => $user->id,
                'seller_id'   => $product->added_by === 'admin' ? 1 : $product->user_id,
                'seller_is'   => $product->added_by,
            ])->first();
    
            $cart_group_id = $cart_check
                ? $cart_check->cart_group_id
                : $user->id . '-' . Str::random(5) . '-' . time();
    
            /* ---------------- DUPLICATE CHECK ---------------- */
            $cart_exist = Cart::where([
                'customer_id' => $user->id,
                'product_id'  => $product->id,
                'variant'     => $order_product->variant,
            ])->first();
    
            if ($cart_exist) {
                continue;
            }
    
            /* ---------------- ADD TO CART ---------------- */
            $cart = new Cart();
            $cart->cart_group_id = $cart_group_id;
        $cart->product_id = $product->id;
        $cart->product_type = $product->product_type;
        $cart->variations = $order_product->variation;
        $cart->variant = $order_product->variant;
        $cart->customer_id = $user->id;
        $cart->quantity = $product->minimum_order_qty; // ✅ ordered qty
        $cart->price = $price;
        $cart->discount = $discount;
        $cart->tax = $tax;
        $cart->tax_model = $product->tax_model;
        $cart->slug = $product->slug;
        $cart->name = $product->name;
        $cart->thumbnail = $product->thumbnail;
        $cart->seller_id = $product->added_by === 'admin' ? 1 : $product->user_id;
        $cart->seller_is = $product->added_by;
        $cart->branch_id = $order_product->branch_id ?? 1;
        $cart['max_order_status'] = 0;

        $cart->shipping_cost = $product->product_type === 'physical'
            ? CartManager::get_shipping_cost_for_product_category_wise($product, $order_product->qty)
            : 0;

        $cart->shop_info = $product->added_by === 'seller'
            ? optional(Shop::where('seller_id', $product->user_id)->first())->name
            : Helpers::get_business_settings('company_name');

        $cart->shipping_type = optional(
            ShippingType::where('seller_id', $product->added_by === 'admin' ? 0 : $product->user_id)->first()
        )->shipping_type ?? 'order_wise';

        $cart->save();

        $add_to_cart_count++;
    }

    /* ---------------- RESPONSE ---------------- */
    if ($add_to_cart_count === $order_product_count) {
        session()->forget([
            'coupon_code','coupon_type','coupon_bearer','coupon_discount',
            'coupon_seller_id','shipping_method_id','order_note',
            'coupon_corporate_id','coupon_corporate_name',
            'coupon_corporate_type','coupon_corporate_type_of_d'
        ]);

        return ['status' => 1, 'message' => translate('added_to_cart_successfully!')];
    }

    if ($add_to_cart_count > 0) {
        return [
            'status' => 1,
            'message' => translate($add_to_cart_count . '_item_added_to_cart_successfully!')
        ];
    }

    return [
        'status' => 0,
        'message' => translate('all_items_were_not_added_to_cart_as_they_are_currently_unavailable_for_purchase!')
    ];
}

    function update_variation(Request $request){
        $product = Product::find($request->product_id);
        $user = Helpers::get_customer($request);
        $str = '';
        $variations = [];
        $price = 0;
        $discount = 0;
        $tax = 0;
        
        $pro_discount = json_decode($product->resolved_discount_json, true);
        
        if ($request->has('color')) {
            $str = Color::where('code', $request['color'])->first()->name;
            $variations['color'] = $str;
        }
        //Gets all the choice values of customer choice option and generate a string like Black-S-Cotton
        $choices = [];
        foreach (json_decode($product->choice_options) as $key => $choice) {
            $choices[$choice->name] = $request[$choice->name];
            $variations[$choice->title] = $request[$choice->name];
            if ($str != null) {
                $str .= '-' . str_replace(' ', '', $request[$choice->name]);
            } else {
                $str .= str_replace(' ', '', $request[$choice->name]);
            }
        }
        if ($str != null) {
            $count = count(json_decode($product->variation));
            for ($i = 0; $i < $count; $i++) {
                if (json_decode($product->variation)[$i]->type == $str) {
                    
                    $price = json_decode($product->variation)[$i]->price;
                    if ($pro_discount['discount_type'] === 'percent') {
                        $discount = ($price * $pro_discount['discount']) / 100;
                    } else {
                        $discount = $pro_discount['discount'];
                    }
                    
                    $discounted_price = $price - $discount;
                    
                    
                    // if ($product['tax_model'] === 'exclude') {
                    //     $tax = Helpers::tax_calculation($discounted_price, $product['tax'], 'percent');
                    // } elseif ($product['tax_model'] === 'include') {
                    //     $tax = Helpers::tax_calculation($discounted_price, $product['tax'], 'percent_include');
                    // }
                    
                    $tax = $product->tax_model=='exclude' ? Helpers::tax_calculation($discounted_price, $product['tax'], 'percent'):0;
                    $discount = Helpers::get_product_discount($product, json_decode($product->variation)[$i]->price);
                    $price = json_decode($product->variation)[$i]->price - $discount + $tax;
                    $quantity = json_decode($product->variation)[$i]->qty;
                }
            }
        } else {
            
            $price = $product->unit_price;
            if ($pro_discount['discount_type'] === 'percent') {
                $discount = ($price * $pro_discount['discount']) / 100;
            } else {
                $discount = $pro_discount['discount'];
            }
            
            $discounted_price = $price - $discount;
            
            
            // if ($product['tax_model'] === 'exclude') {
            //     $tax = Helpers::tax_calculation($discounted_price, $product['tax'], 'percent');
            // } elseif ($product['tax_model'] === 'include') {
            //     $tax = Helpers::tax_calculation($discounted_price, $product['tax'], 'percent_include');
            // }
            
            $tax = $product->tax_model=='exclude' ? Helpers::tax_calculation($discounted_price, $product['tax'], 'percent') : 0;
            $discount = Helpers::get_product_discount($product, $product->unit_price);
            $price = $product->unit_price - $discount + $tax;
            $quantity = $product->current_stock;
        }
        $cart = Cart::where(['product_id' => $request->product_id, 'customer_id' => $user->id, 'variant' => $str])->first();
        if (isset($cart) == false) {
            $cart = Cart::find($request->id);
            $cart['color']          = $request->has('color') ? $request['color'] : null;
            $cart['choices']        = json_encode($choices);

            $cart['variations']     = json_encode($variations);
            $cart['variant']        = $str;

            //Check the string and decreases quantity for the stock
            if ($str != null) {
                $count = count(json_decode($product->variation));
                for ($i = 0; $i < $count; $i++) {
                    if (json_decode($product->variation)[$i]->type == $str) {
                        $price = json_decode($product->variation)[$i]->price;
                        if (json_decode($product->variation)[$i]->qty < $request['quantity']) {
                            return [
                                'status' => 0,
                                'message' => translate('out_of_stock!')
                            ];
                        }
                    }
                }
            } else {
                $price = $product->unit_price;
            }
            $cart['price'] = $price;
            $cart['discount'] = $discount;
            $cart['tax'] = $tax;
            $cart['quantity'] = $request['quantity'];
            $cart->save();

            return [
                'status' => 1,
                'message' => translate('successfully_added!'),
                'price' => \App\CPU\Helpers::currency_converter($price),
                'discount' => \App\CPU\Helpers::currency_converter($discount*$request['quantity']),
                'data' => view(VIEW_FILE_NAMES['products_cart_details_partials'])->render()
            ];
        } else {
            return [
                'status' => 0,
                'message' => translate('already_added!')
            ];
        }
    }
    public function remove_all_cart(){
        Cart::where('customer_id', auth('customer')->id())->delete();
        return redirect()->back();
    }
    
    public function checkVariation($id)
    {
        $product = Product::select('variation', 'slug')->findOrFail($id);
        $hasVariation = !empty($product->variation) && $product->variation != '[]';
    
        return response()->json([
            'has_variation' => $hasVariation,
            'url' => route('quick-view') // or whatever your quick view URL is
        ]);
    }
    
    
    public function validateCart(Request $request)
    {
        $customerId = auth('customer')->id();
    
        $cartItems = Cart::where('customer_id', $customerId)->get();
    
        $issues = [];
    
        foreach ($cartItems as $item) {
    
            $product = Product::find($item->product_id);
    
            /* =====================================================
             | PRODUCT DELETED / INACTIVE
             |===================================================== */
            if (!$product || $product->status == 0) {
    
                $item->delete();
    
                $issues[] = [
                    'cart_id' => $item->id,
                    'type'    => $item->gift_status == 1
                                    ? 'free_product_removed'
                                    : 'product_deleted',
                    'message' => $item->gift_status == 1
                                    ? translate('Free promotional item was removed as the offer expired')
                                    : translate('Product is no longer available and was removed from your cart')
                ];
                continue;
            }
    
            /* =====================================================
             | VARIANT VALIDATION
             |===================================================== */
            $variantStock = null;
            $variantPrice = null;
            $variantFound = false;
    
            if (!empty($item->variant) && !empty($product->variation)) {
    
                foreach (json_decode($product->variation, true) as $v) {
    
                    if ($v['type'] === $item->variant) {
                        $variantFound = true;
    
                        // Variant disabled
                        if (isset($v['variantStatus']) && $v['variantStatus'] == 0) {
                            $item->delete();
    
                            $issues[] = [
                                'cart_id' => $item->id,
                                'type'    => 'variant_disabled',
                                'message' => translate('Selected variant is temporarily unavailable')
                            ];
                            continue 2;
                        }
    
                        $variantStock = $v['qty'] ?? 0;
                        $variantPrice = $v['price'] ?? null;
                    }
                }
    
                // Variant removed
                if (!$variantFound) {
                    $item->delete();
    
                    $issues[] = [
                        'cart_id' => $item->id,
                        'type'    => 'variant_removed',
                        'message' => translate('Selected variant is no longer available')
                    ];
                    continue;
                }
            }
    
            /* =====================================================
             | STOCK CHECK (VARIANT / PRODUCT)
             |===================================================== */
            $availableStock = $variantStock ?? $product->current_stock;
    
            if ($product->product_type === 'physical') {
    
                if ($availableStock <= 0) {
                    $item->delete();
    
                    $issues[] = [
                        'cart_id' => $item->id,
                        'type'    => 'out_of_stock',
                        'message' => translate('This product is currently out of stock and was removed')
                    ];
                    continue;
                }
    
                if ($item->quantity > $availableStock) {
                    $item->update(['quantity' => $availableStock]);
    
                    $issues[] = [
                        'cart_id'        => $item->id,
                        'type'           => 'qty_adjusted',
                        'available_qty'  => $availableStock,
                        'message'        => translate(
                            'Quantity adjusted to :qty due to limited stock',
                            ['qty' => $availableStock]
                        )
                    ];
                }
            }
    
            /* =====================================================
             | PRICE CHANGE (INCREASE / DECREASE)
             |===================================================== */
            $latestPrice = $variantPrice ?? $product->unit_price;
    
            if ((float)$item->price !== (float)$latestPrice) {
    
                $type = $latestPrice > $item->price
                    ? 'price_increased'
                    : 'price_decreased';
    
                $issues[] = [
                    'cart_id'   => $item->id,
                    'type'      => $type,
                    'old_price' => $item->price,
                    'new_price' => $latestPrice,
                    'message'   => $type === 'price_increased'
                        ? translate(
                            'Price increased from :old to :new',
                            [
                                'old' => currency_converter($item->price),
                                'new' => currency_converter($latestPrice)
                            ]
                        )
                        : translate(
                            'Good news! Price dropped from :old to :new',
                            [
                                'old' => currency_converter($item->price),
                                'new' => currency_converter($latestPrice)
                            ]
                        )
                ];
    
                $item->update([
                    'old_price'          => $item->price,
                    'price'              => $latestPrice,
                    'price_variation'    => $latestPrice - $item->price,
                    'price_change_status'=> 1
                ]);
            }
    
            /* =====================================================
             | MAX PURCHASE QTY LIMIT
             |===================================================== */
            if (
                $item->maximum_no_of_qty &&
                $item->quantity > $item->maximum_no_of_qty
            ) {
                $item->update([
                    'quantity' => $item->maximum_no_of_qty
                ]);
    
                $issues[] = [
                    'cart_id' => $item->id,
                    'type'    => 'qty_limit',
                    'message' => translate('Quantity reduced due to purchase limit')
                ];
            }
        }
    
        return response()->json([
            'success' => empty($issues),
            'issues'  => $issues
        ]);
    }
    
    
    public function applyRedemption(Request $request)
    {
        try {
            $validated = $request->validate([
                'use_loyalty' => 'required|boolean',
                'use_wallet'  => 'required|boolean',
            ]);
            
            $user = Auth::guard('customer')->user();

            if (!$user) {
                return ['success' => false, 'message' => 'Unauthorized'];
            }
    
            $result = \App\Services\CartRedemptionService::apply(
                (bool) $validated['use_loyalty'],
                (bool) $validated['use_wallet'],
                $user
            );
    
            if (!$result['success']) {
                return response()->json([
                    'status'  => 0,
                    'message' => $result['message'] ?? 'Unable to apply redemption'
                ], 400);
            }
    
            return response()->json([
                'status' => 1,
                'data'   => [
                    'loyalty_applied'    => $result['loyalty_applied'],
                    'loyalty_amount'     => $result['loyalty_amount'],
                    'wallet_applied'     => $result['wallet_applied'],
                    'wallet_used_amount' => \App\CPU\Helpers::currency_converter($result['wallet_used_amount']),
                ]
            ]);
    
        } catch (\Throwable $e) {
    
            Log::error('Redemption apply failed', [
                'customer_id' => auth('customer')->id(),
                'error'       => $e->getMessage(),
            ]);
    
            return response()->json([
                'status'  => 0,
                'message' => 'Something went wrong. Please try again.'
            ], 500);
        }
    }

}
