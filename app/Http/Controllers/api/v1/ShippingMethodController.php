<?php

namespace App\Http\Controllers\api\v1;

use App\CPU\CartManager; 
use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\CartShipping;
use App\Model\Cart;
use App\Model\ShippingMethod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use function App\CPU\translate;
use App\Model\ShippingType;
use Carbon\Carbon;

class ShippingMethodController extends Controller
{
    public function get_shipping_method_info($id)
    {
        try {
            $shipping = ShippingMethod::find($id);
            return response()->json($shipping, 200);
        } catch (\Exception $e) {
            return response()->json(['errors' => $e], 403);
        }
    }

    public function shipping_methods_by_seller($id, $seller_is)
    {
        $seller_is = $seller_is == 'admin' ? 'admin' : 'seller';
        return response()->json(Helpers::get_shipping_methods($id, $seller_is), 200);
    }

    public function choose_for_order(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cart_group_id' => 'required',
            'id' => 'required'
        ], [
            'id.required' => translate('shipping_id_is_required')
        ]);

        if ($validator->errors()->count() > 0) {
            return response()->json(['errors' => Helpers::error_processor($validator)]);
        }

        if ($request['cart_group_id'] == 'all_cart_group') {
            foreach (CartManager::get_cart_group_ids($request) as $group_id) {
                $request['cart_group_id'] = $group_id;
                self::insert_into_cart_shipping($request);
            }
        } else {
            self::insert_into_cart_shipping($request);
        }

        return response()->json(translate('successfully_added'));
    }

    public static function insert_into_cart_shipping($request)
    {
        $shipping = CartShipping::where(['cart_group_id' => $request['cart_group_id']])->first();
        if (isset($shipping) == false) {
            $shipping = new CartShipping();
        }
        $shipping['cart_group_id'] = $request['cart_group_id'];
        $shipping['shipping_method_id'] = $request['id'];
        $shipping['shipping_cost'] = ShippingMethod::find($request['id'])->cost;
        $shipping->save();
    }

    public function chosen_shipping_methods(Request $request)
    {
        $group_ids = CartManager::get_cart_group_ids($request);
        return response()->json(CartShipping::whereIn('cart_group_id', $group_ids)->get(), 200);
    }

    public function check_shipping_type(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'seller_is' => 'required',
            'seller_id' => 'required'
        ]);

        if ($validator->errors()->count() > 0) {
            return response()->json(['errors' => Helpers::error_processor($validator)]);
        }

        if($request->seller_is == 'admin')
        {
            $admin_shipping = ShippingType::where('seller_id',0)->first();
            $shipping_type = isset($admin_shipping)==true?$admin_shipping->shipping_type:'order_wise';
            
        }
        else{
            $seller_shipping = ShippingType::where('seller_id',$request->seller_id)->first();
            $shipping_type = isset($seller_shipping)==true? $seller_shipping->shipping_type:'order_wise';
            
        }
        return response()->json(['shipping_type'=>$shipping_type], 200);
    }
    
    public function set_cart_wallet_amount(Request $request)
    {
        try{
       
        if ($request['cart_group_id'] == 'all_cart_group') { 
              return 852;
            foreach (CartManager::get_cart_group_ids() as $group_id) {
                $request['cart_group_id'] = $group_id;
                  
                self::insert_into_cart_wallet_amount($request);
            }
        } else { 
              
             self::insert_into_cart_wallet_amount($request);
          
        }

        return response()->json([
            'status' => 1
        ]);
        }catch(\Exception $e){
                    
                }
    }
    
    public static function insert_into_cart_wallet_amount($request)
    {
    try{ 
          Cart::where(['cart_group_id' => $request['cart_group_id']])->update(['wallet_status'=>$request['wallet_status'],'wallet_amount'=>$request['wallet_amount']]);
     
        }catch(\Exception $e){
                    
        }
    }
    
    public function cart_shipping_creation(Request $request)
    {  
        $cart_group_id = $request['cart_group_id'];
        $time_slot = $request['time_slot'];
        $date_slot = $request['date_slot']; 
        
        // Check if a shipping record already exists
        $shipping = CartShipping::where('cart_group_id', $cart_group_id)->first();
    
        if ($shipping) {
            // If a record exists, update the time slot and delivery date
            $shipping->time_slot_id = $time_slot;
            $shipping->delivery_date = $date_slot;
        } else {
            // If no record exists, create a new one
            $shipping = new CartShipping();
            $shipping->cart_group_id = $cart_group_id;
            $shipping->shipping_method_id = 0;
            $shipping->time_slot_id = $time_slot;
            $shipping->delivery_date = $date_slot;
        }
    
        // Save the new or updated record
        $shipping->save();
    
        // Fetch the updated data and return response
        $cartData = CartShipping::where('cart_group_id', $cart_group_id)->get();
    
        return response()->json($cartData, 200);
    }
    
    // public function express_delivery(Request $request)
    // { 
    //     $shipping_cost = $request->input('shipping_cost');
    //     $value = $request->input('value');
    //     $group_ids = CartManager::get_cart_group_ids($request);
    
    //     // Determine express_delivery_status based on the input value
    //     $express_delivery_status = $value ? 1 : 0;
    
    //     // Update shipping cost and express delivery status
    //     CartShipping::whereIn('cart_group_id', $group_ids)->update([
    //         'shipping_cost' => $express_delivery_status === 1 ? $shipping_cost : 0,
    //         'express_delivery' => $express_delivery_status,
            
    //     ]);
   
    //     if ($express_delivery_status === 0) {
    //         CartShipping::whereIn('cart_group_id', $group_ids)->update([
    //             'delivery_date' => NULL
    //         ]);
    //     }
      
    //     // Retrieve the updated cart shipping data
    //     $cartData = CartShipping::whereIn('cart_group_id', $group_ids)->get();
       
    //     if($cartData->isEmpty()){
           
    //         $express_order_start_time = Helpers::get_business_settings('express_order_start_time');
    //         $express_order_end_time = Helpers::get_business_settings('express_order_end_time');
    //         $currentTime = Carbon::now()->format('H:i'); 
    //         $shipping = new CartShipping();
    //         $shipping['shipping_method_id'] = 0;
    //         $shipping['cart_group_id'] = $request['cart_group_id'];
    //         $shipping['express_delivery'] = $express_delivery_status;
    //         $shipping['time_slot_id'] = $express_delivery_status ? NULL : $shipping['time_slot_id'];
    //         $shipping['delivery_date'] = ($express_delivery_status === 1) 
    //                                         ? (($currentTime >= $express_order_start_time && $currentTime <= $express_order_end_time) 
    //                                             ? date('Y-m-d', strtotime('today')) 
    //                                             : date('Y-m-d', strtotime('tomorrow'))) 
    //                                         : NULL;
    //         $shipping['shipping_cost'] = $express_delivery_status ? Helpers::get_business_settings('express_delivery_amount') : 0; 
    //         $shipping->save();
            
    //     }
        
    //      $cartData = CartShipping::whereIn('cart_group_id', $group_ids)->get();
    
    //     // Return the updated cart data as a response
    //     return response()->json($cartData, 200);
    // }
    
    public function express_delivery(Request $request)
    { 
        $shipping_cost = $request->input('shipping_cost');
        $value = $request->input('value');
        $group_ids = CartManager::get_cart_group_ids($request);
    
        // Determine express_delivery_status based on the input value
        $express_delivery_status = $value ? 1 : 0;
    
        // Update shipping cost and express delivery status
        CartShipping::whereIn('cart_group_id', $group_ids)->update([
            'shipping_cost' => $express_delivery_status === 1 ? $shipping_cost : 0,
            'express_delivery' => $express_delivery_status,
            
        ]);
   
        if ($express_delivery_status === 0) {
            CartShipping::whereIn('cart_group_id', $group_ids)->update([
                'delivery_date' => NULL
            ]);
        }
      
        // Retrieve the updated cart shipping data
        $cartData = CartShipping::whereIn('cart_group_id', $group_ids)->get();
       
        if($cartData->isEmpty()){
            $express = CartManager::get_express_delivery($group_ids);
            $express_order_start_time = $express['express_order_start_time'];
            $express_order_end_time = $express['express_order_end_time'];
            $currentTime = Carbon::now()->format('H:i'); 
            $shipping = new CartShipping();
            $shipping['shipping_method_id'] = 0;
            $shipping['cart_group_id'] = $request['cart_group_id'];
            $shipping['express_delivery'] = $express_delivery_status;
            $shipping['time_slot_id'] = $express_delivery_status ? NULL : $shipping['time_slot_id'];
            $shipping['delivery_date'] = ($express_delivery_status === 1) 
                                            ? (($currentTime >= $express_order_start_time && $currentTime <= $express_order_end_time) 
                                                ? date('Y-m-d', strtotime('today')) 
                                                : date('Y-m-d', strtotime('tomorrow'))) 
                                            : NULL;
            $shipping['shipping_cost'] = $express_delivery_status ? $express['express_delivery_amount'] : 0; 
            $shipping->save();
            
        }
        
         $cartData = CartShipping::whereIn('cart_group_id', $group_ids)->get();
    
        // Return the updated cart data as a response
        return response()->json($cartData, 200);
    }

}
