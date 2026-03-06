<?php

namespace App\Http\Controllers\Customer;

use App\CPU\CartManager;
use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\CartShipping;
use App\Model\DeliveryCountryCode;
use App\Model\DeliveryZipCode;
use App\Model\ShippingAddress;
use App\Model\ShippingMethod;
use App\Traits\CommonTrait;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use function App\CPU\translate;
use App\Model\Cart;
use App\Model\DeliveryCharge;
use App\CPU\BackEndHelper;
use Carbon\Carbon;

class SystemController extends Controller
{
    use CommonTrait;
    public function set_payment_method($name)
    {
        if (auth('customer')->check() || session()->has('mobile_app_payment_customer_id')) {
            session()->put('payment_method', $name);
            return response()->json([
                'status' => 1
            ]);
        }
        return response()->json([
            'status' => 0
        ]);
    }

    public function set_shipping_method(Request $request)
    {
        if ($request['cart_group_id'] == 'all_cart_group') {
            foreach (CartManager::get_cart_group_ids() as $group_id) {
                $request['cart_group_id'] = $group_id;
                self::insert_into_cart_shipping($request);
            }
        } else {
            self::insert_into_cart_shipping($request);
        }

        return response()->json([
            'status' => 1
        ]);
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
    
    
    
    public function set_shipping__delivery_method(Request $request)
    {
        try{
            if ($request['cart_group_id'] == 'all_cart_group') {
                foreach (CartManager::get_cart_group_ids() as $group_id) {
                    $request['cart_group_id'] = $group_id;
                    self::insert_into_cart_shipping_deliverydate($request);
                }
            } else {
                self::insert_into_cart_shipping_deliverydate($request);
            }
    
            return response()->json([
                'status' => 1
            ]);
        }catch(\Exception $e){
                    
       }
    }

    public static function insert_into_cart_shipping_deliverydate($request)
    {
        try{
            $shipping = CartShipping::where(['cart_group_id' => $request['cart_group_id']])->first();
            if (isset($shipping) == false) {
                $shipping = new CartShipping();
            }
            $shipping['cart_group_id'] = $request['cart_group_id'];
            $shipping['delivery_date'] = Carbon::parse($request['id'])->format('Y-m-d');
            $shipping['exp_delivery_date'] = Carbon::parse($request['id'])->format('Y-m-d');
            $shipping['time_slot_id'] = NULL;
            $shipping->save();
        }catch(\Exception $e){
                    
        }
    }


    public function set_shipping__delivery_time_method(Request $request)
    {
        try{
            if ($request['cart_group_id'] == 'all_cart_group') {
                foreach (CartManager::get_cart_group_ids() as $group_id) {
                    $request['cart_group_id'] = $group_id;
                    self::insert_into_cart_shipping_deliverytime($request);
                }
            } else {
                self::insert_into_cart_shipping_deliverytime($request);
            }
    
            return response()->json([
                'status' => 1
            ]);
        }catch(\Exception $e){
                    
        }
    }

    public static function insert_into_cart_shipping_deliverytime($request)
    {
        try{
            $shipping = CartShipping::where(['cart_group_id' => $request['cart_group_id']])->first();
            if (isset($shipping) == false) {
                $shipping = new CartShipping();
            }
            $shipping['cart_group_id'] = $request['cart_group_id'];
            $shipping['time_slot_id'] = $request['id'];
            $shipping->save();
        }catch(\Exception $e){
                    
        }
    }
    
    

    /*
     * default theme
     * @return json
     */
    public function choose_shipping_address(Request $request)
    {
        $zip_restrict_status = Helpers::get_business_settings('delivery_zip_code_area_restriction');
        $country_restrict_status = Helpers::get_business_settings('delivery_country_restriction');

        $physical_product = $request->physical_product;
        $shipping = [];
        $billing = [];
        parse_str($request->shipping, $shipping);
        parse_str($request->billing, $billing);

        if (isset($shipping['save_address']) && $shipping['save_address'] == 'on') {

            if ($shipping['contact_person_name'] == null || $shipping['address'] == null || $shipping['city'] == null || $shipping['zip'] == null || $shipping['country'] == null ) {
                return response()->json([
                    'errors' => translate('Fill_all_required_fields_of_shipping_address')
                ], 403);
            }
            elseif ($country_restrict_status && !self::delivery_country_exist_check($shipping['country'])) {
                return response()->json([
                    'errors' => translate('Delivery_unavailable_in_this_country.')
                ], 403);
            }
            elseif ($zip_restrict_status && !self::delivery_zipcode_exist_check($shipping['zip'])) {
                return response()->json([
                    'errors' => translate('Delivery_unavailable_in_this_zip_code_area')
                ], 403);
            }

            $address_id = DB::table('shipping_addresses')->insertGetId([
                'customer_id' => auth('customer')->id(),
                'contact_person_name' => $shipping['contact_person_name'],
                'address_type' => $shipping['address_type'],
                'address' => $shipping['address'],
                'city' => $shipping['city'],
                'zip' => $shipping['zip'],
                'country' => $shipping['country'],
                'phone' => $shipping['phone'],
                'latitude' => $shipping['latitude'],
                'longitude' => $shipping['longitude'],
                'is_billing' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        }
        else if (isset($shipping['shipping_method_id']) && $shipping['shipping_method_id'] == 0) {

            if ($shipping['contact_person_name'] == null || $shipping['address'] == null || $shipping['city'] == null || $shipping['zip'] == null || $shipping['country'] == null ) {
                return response()->json([
                    'errors' => translate('Fill_all_required_fields_of_shipping/billing_address')
                ], 403);
            }
            elseif ($country_restrict_status && !self::delivery_country_exist_check($shipping['country'])) {
                return response()->json([
                    'errors' => translate('Delivery_unavailable_in_this_country')
                ], 403);
            }
            elseif ($zip_restrict_status && !self::delivery_zipcode_exist_check($shipping['zip'])) {
                return response()->json([
                    'errors' => translate('Delivery_unavailable_in_this_zip_code_area')
                ], 403);
            }

            $address_id = DB::table('shipping_addresses')->insertGetId([
                'customer_id' => 0,
                'contact_person_name' => $shipping['contact_person_name'],
                'address_type' => $shipping['address_type'],
                'address' => $shipping['address'],
                'city' => $shipping['city'],
                'zip' => $shipping['zip'],
                'country' => $shipping['country'],
                'phone' => $shipping['phone'],
                'latitude' => $shipping['latitude'],
                'longitude' => $shipping['longitude'],
                'is_billing' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        else {
            if (isset($shipping['shipping_method_id'])) {
                $address = ShippingAddress::find($shipping['shipping_method_id']);
                if (!$address->country || !$address->zip) {
                    return response()->json([
                        'errors' => translate('Please_update_country_and_zip_for_this_shipping_address')
                    ], 403);
                }
                elseif ($country_restrict_status && !self::delivery_country_exist_check($address->country)) {
                    return response()->json([
                        'errors' => translate('Delivery_unavailable_in_this_country')
                    ], 403);
                }
                elseif ($zip_restrict_status && !self::delivery_zipcode_exist_check($address->zip)) {
                    return response()->json([
                        'errors' => translate('Delivery_unavailable_in_this_zip_code_area')
                    ], 403);
                }
                $address_id = $shipping['shipping_method_id'];
            }else{
                $address_id =  0;
            }
        }

        if ($request->billing_addresss_same_shipping == 'false') {
            if (isset($billing['save_address_billing']) && $billing['save_address_billing'] == 'on') {

                if ($billing['billing_contact_person_name'] == null || $billing['billing_address'] == null || $billing['billing_city'] == null|| $billing['billing_zip'] == null || $billing['billing_country'] == null  ) {
                    return response()->json([
                        'errors' => translate('Fill_all_required_fields_of_billing_address')
                    ], 403);
                }
                elseif ($country_restrict_status && !self::delivery_country_exist_check($billing['billing_country'])) {
                    return response()->json([
                        'errors' => translate('Delivery_unavailable_in_this_country')
                    ], 403);
                }
                elseif ($zip_restrict_status && !self::delivery_zipcode_exist_check($billing['billing_zip'])) {
                    return response()->json([
                        'errors' => translate('Delivery_unavailable_in_this_zip_code_area')
                    ], 403);
                }

                $billing_address_id = DB::table('shipping_addresses')->insertGetId([
                    'customer_id' => auth('customer')->id(),
                    'contact_person_name' => $billing['billing_contact_person_name'],
                    'address_type' => $billing['billing_address_type'],
                    'address' => $billing['billing_address'],
                    'city' => $billing['billing_city'],
                    'zip' => $billing['billing_zip'],
                    'country' => $billing['billing_country'],
                    'phone' => $billing['billing_phone'],
                    'latitude' => $billing['billing_latitude'],
                    'longitude' => $billing['billing_longitude'],
                    'is_billing' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);


            }
            elseif ($billing['billing_method_id'] == 0) {

                if ($billing['billing_contact_person_name'] == null || $billing['billing_address'] == null || $billing['billing_city'] == null || $billing['billing_zip'] == null || $billing['billing_country'] == null  ) {
                    return response()->json([
                        'errors' => translate('Fill_all_required_fields_of_billing_address')
                    ], 403);
                }
                elseif ($country_restrict_status && !self::delivery_country_exist_check($billing['billing_country'])) {
                    return response()->json([
                        'errors' => translate('Delivery_unavailable_in_this_country')
                    ], 403);
                }
                elseif ($zip_restrict_status && !self::delivery_zipcode_exist_check($billing['billing_zip'])) {
                    return response()->json([
                        'errors' => translate('Delivery_unavailable_in_this_zip_code_area')
                    ], 403);
                }

                $billing_address_id = DB::table('shipping_addresses')->insertGetId([
                    'customer_id' => 0,
                    'contact_person_name' => $billing['billing_contact_person_name'],
                    'address_type' => $billing['billing_address_type'],
                    'address' => $billing['billing_address'],
                    'city' => $billing['billing_city'],
                    'zip' => $billing['billing_zip'],
                    'country' => $billing['billing_country'],
                    'phone' => $billing['billing_phone'],
                    'latitude' => $billing['billing_latitude'],
                    'longitude' => $billing['billing_longitude'],
                    'is_billing' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            else {
                $address = ShippingAddress::find($billing['billing_method_id']);
                if ($physical_product == 'yes') {
                    if (!$address->country || !$address->zip) {
                        return response()->json([
                            'errors' => translate('Update_country_and_zip_for_this_billing_address')
                        ], 403);
                    }
                    elseif ($country_restrict_status && !self::delivery_country_exist_check($address->country)) {
                        return response()->json([
                            'errors' => translate('Delivery_unavailable_in_this_country')
                        ], 403);
                    }
                    elseif ($zip_restrict_status && !self::delivery_zipcode_exist_check($address->zip)) {
                        return response()->json([
                            'errors' => translate('Delivery_unavailable_in_this_zip_code_area')
                        ], 403);
                    }
                }
                $billing_address_id = $billing['billing_method_id'];
            }
        }
        else {
            $billing_address_id = $shipping['shipping_method_id'];
        }

        session()->put('address_id', $address_id);
        session()->put('billing_address_id', $billing_address_id);

        return response()->json([], 200);
    }

    /*
     * except default theme
     * @return json
     */
    public function choose_shipping_address_other(Request $request){
        
        
        
        
        $shipping = [];
        $billing = [];
        parse_str($request->shipping, $shipping);
        parse_str($request->billing, $billing);
        $physical_product = $request->physical_product;
        $zip_restrict_status = Helpers::get_business_settings('delivery_zip_code_area_restriction');
        $country_restrict_status = Helpers::get_business_settings('delivery_country_restriction');
        $billing_input_by_customer=Helpers::get_business_settings('billing_input_by_customer');

        // shipping start
        $address_id = $shipping['shipping_method_id'] ?? 0;
        
        if (empty($shipping['contact_person_name'])) {
            return response()->json([
                'errors' => translate('Customer name is required')
            ], 403);
        }
        
        if (empty($shipping['phone'])) {
            return response()->json([
                'errors' => translate('Customer phone is required')
            ], 403);
        }

        if(isset($shipping['shipping_method_id'])) {
            $country_code = $shipping['country'];
            if(strtolower($country_code) == 'india'){
                if ($shipping['contact_person_name'] == null || !isset($shipping['address_type']) || $shipping['address'] == null || $shipping['city'] == null || !isset($shipping['zip']) || $shipping['zip'] == null || !isset($shipping['country']) || $shipping['country'] == null) {
                    return response()->json([
                        'errors' => translate('Fill_all_required_fields_of_shipping_address')
                    ], 403);
                }
            }else{
                if ($shipping['contact_person_name'] == null || !isset($shipping['address_type']) || $shipping['address'] == null || $shipping['city'] == null || !isset($shipping['country']) || $shipping['country'] == null) {
                    return response()->json([
                        'errors' => translate('Fill_all_required_fields_of_shipping_address')
                    ], 403);
                }
            }
            if ($country_restrict_status && !self::delivery_country_exist_check($shipping['country'])) {
                return response()->json([
                    'errors' => translate('Delivery_unavailable_in_this_country.')
                ], 403);
            } elseif ($zip_restrict_status && !self::delivery_zipcode_exist_check($shipping['zip'])) {
                return response()->json([
                    'errors' => translate('Delivery_unavailable_in_this_zip_code_area')
                ], 403);
            }
        }
        
        if (isset($shipping['save_address']) && $shipping['save_address'] == 'on') {
            if(!isset($shipping['area'])){
                return response()->json([
                    'errors' => translate('please_select_or_fill_the_area')
                ], 403);
            }
            if(!isset($shipping['city'])){
                return response()->json([
                    'errors' => translate('please_select_or_fill_the_city')
                ], 403);
            }
            $address_id = ShippingAddress::insertGetId([
                'customer_id' => auth('customer')->id(),
                'contact_person_name' => $shipping['contact_person_name'],
                'address_type' => $shipping['address_type'],
                'address' => $shipping['address'],
                'city' => $shipping['city'],
                'area' => $shipping['area'],
                'zip' => $shipping['zip'],
                'country' => $shipping['country'],
                'phone' => $shipping['phone'],
                'latitude' => $shipping['latitude'],
                'longitude' => $shipping['longitude'],
                'is_billing' => 0,
            ]);

        }elseif(isset($shipping['update_address']) && $shipping['update_address'] == 'on'){
            if(!isset($shipping['area'])){
                 return response()->json([
                    'errors' => translate('please_select_or_fill_the_area_code')
                ], 403);
            }
            $get_shipping = ShippingAddress::find($address_id);
            $get_shipping->contact_person_name = $shipping['contact_person_name'];
            $get_shipping->address_type = $shipping['address_type'];
            $get_shipping->address = $shipping['address'];
            $get_shipping->city = $shipping['city'];
            $get_shipping->area = $shipping['area'];
            $get_shipping->zip = $shipping['zip'];
            $get_shipping->country = $shipping['country'];
            $get_shipping->phone = $shipping['phone'];
            $get_shipping->latitude = $shipping['latitude'];
            $get_shipping->longitude = $shipping['longitude'];
            $get_shipping->save();

        }elseif(isset($shipping['shipping_method_id']) && !isset($shipping['update_address']) && !isset($shipping['save_address'])){
            if(!isset($shipping['area'])){
                 return response()->json([
                    'errors' => translate('please_select_or_fill_the_area_code')
                ], 403);
            }
            // $address_id = ShippingAddress::insertGetId([
            //     'customer_id' => 0,
            //     'contact_person_name' => $shipping['contact_person_name'],
            //     'address_type' => $shipping['address_type'],
            //     'address' => $shipping['address'],
            //     'city' => $shipping['city'],
            //     'area' => $shipping['area'],
            //     'zip' => $shipping['zip'],
            //     'country' => $shipping['country'],
            //     'phone' => $shipping['phone'],
            //     'latitude' => $shipping['latitude'],
            //     'longitude' => $shipping['longitude'],
            //     'is_billing' => 0,
            // ]);
            $address_id = ShippingAddress::all()->count() + 1;
            
            if (ShippingAddress::find($address_id)) {
                $address_id = ShippingAddress::orderBy('id', 'DESC')->first()->id + 1;
            }
            
            $address = [
                'id'  => $address_id,
                'customer_id' => 0,
                'contact_person_name' => $shipping['contact_person_name'] ?? NULL,
                'address_type' => $shipping['address_type'] ?? NULL,
                'address' => $shipping['address'] ?? NULL,
                'city' => $shipping['city'] ?? NULL,
                'area' => $shipping['area'] ?? NULL,
                'zip' => $shipping['zip'] ?? NULL,
                'country' => $shipping['country'] ?? NULL,
                'phone' => $shipping['phone'] ?? NULL,
                'latitude' => $shipping['latitude'] ?? NULL,
                'longitude' => $shipping['longitude'] ?? NULL,
                'is_billing' => 0,
            ];
            
            DB::table('shipping_addresses')->insertGetId($address);
            
        }
        // shipping end

        // billing start
        $billing_address_id = $address_id ?? 0;
        if ($request->billing_addresss_same_shipping == 'false' && isset($billing['billing_method_id']) && $billing_input_by_customer) {
            $billing_address_id = $billing['billing_method_id'];

            if ($physical_product == 'yes') {
                $country_code = $billing['billing_country'];
                if(strtolower($country_code) == 'india'){
                    if ($billing['billing_contact_person_name'] == null || !isset($billing['billing_address_type']) || !isset($billing['billing_address']) || $billing['billing_address'] == null || $billing['billing_city'] == null || !isset($billing['billing_zip']) || $billing['billing_zip'] == null || !isset($billing['billing_country']) || $billing['billing_country'] == null) {
                        return response()->json([
                            'errors' => translate('Fill_all_required_fields_of_billing_address')
                        ], 403);
    
                    }
                }else{
                    if ($billing['billing_contact_person_name'] == null || !isset($billing['billing_address_type']) || !isset($billing['billing_address']) || $billing['billing_address'] == null || $billing['billing_city'] == null || !isset($billing['billing_country']) || $billing['billing_country'] == null) {
                        return response()->json([
                            'errors' => translate('Fill_all_required_fields_of_billing_address')
                        ], 403);
    
                    }
                }
                if ($country_restrict_status && !self::delivery_country_exist_check($billing['billing_country'])) {
                    return response()->json([
                        'errors' => translate('Delivery_unavailable_in_this_country')
                    ], 403);

                } elseif ($zip_restrict_status && !self::delivery_zipcode_exist_check($billing['billing_zip'])) {
                    return response()->json([
                        'errors' => translate('Delivery_unavailable_in_this_zip_code_area')
                    ], 403);
                }
            }

            if (isset($billing['save_address_billing']) && $billing['save_address_billing'] == 'on') {

                $billing_address_id = ShippingAddress::insertGetId([
                    'customer_id' => auth('customer')->id(),
                    'contact_person_name' => $billing['billing_contact_person_name'],
                    'address_type' => $billing['billing_address_type'],
                    'address' => $billing['billing_address'],
                    'city' => $billing['billing_city'],
                    'area' => $billing['billing_area'],
                    'zip' => $billing['billing_zip'],
                    'country' => $billing['billing_country'],
                    'phone' => $billing['billing_phone'],
                    'latitude' => $billing['billing_latitude'],
                    'longitude' => $billing['billing_longitude'],
                    'is_billing' => 1,
                ]);

            }elseif(isset($billing['update_billing_address']) && $billing['update_billing_address'] == 'on'){
                $get_billing = ShippingAddress::find($billing_address_id);
                $get_billing->contact_person_name = $billing['billing_contact_person_name'];
                $get_billing->address_type = $billing['billing_address_type'];
                $get_billing->address = $billing['billing_address'];
                $get_billing->city = $billing['billing_city'];
                $get_billing->area = $billing['billing_area'];
                $get_billing->zip = $billing['billing_zip'];
                $get_billing->country = $billing['billing_country'];
                $get_billing->phone = $billing['billing_phone'];
                $get_billing->latitude = $billing['billing_latitude'];
                $get_billing->longitude = $billing['billing_longitude'];
                $get_billing->save();

            }elseif(!isset($billing['update_billing_address']) && !isset($billing['save_address_billing'])){
                $billing_address_id = ShippingAddress::insertGetId([
                    'customer_id' => 0,
                    'contact_person_name' => $billing['billing_contact_person_name'],
                    'address_type' => $billing['billing_address_type'],
                    'address' => $billing['billing_address'],
                    'city' => $billing['billing_city'],
                    'area' => $billing['billing_area'],
                    'zip' => $billing['billing_zip'],
                    'country' => $billing['billing_country'],
                    'phone' => $billing['billing_phone'],
                    'latitude' => $billing['billing_latitude'],
                    'longitude' => $billing['billing_longitude'],
                    'is_billing' => 1,
                ]);
            }
        }elseif($request->billing_addresss_same_shipping == 'false' && !isset($billing['billing_method_id']) && $physical_product != 'yes'){
            return response()->json([
                'errors' => translate('Fill_all_required_fields_of_billing_address')
            ], 403);
        }

        session()->put('address_id', $address_id);
        session()->put('billing_address_id', $billing_address_id);
        self::based_on_shipping_charges();

        return response()->json([], 200);
    }
    
    
    public function set_cart_wallet_amount_method(Request $request)
    {
        try{
            if ($request['cart_group_id'] == 'all_cart_group') {
                foreach (CartManager::get_cart_group_ids() as $group_id) {
                    $request['cart_group_id'] = $group_id;
                    self::insert_into_set_cart_wallet_amount_method($request);
                }
            } else {
                self::insert_into_set_cart_wallet_amount_method($request);
            }
    
            return response()->json([
                'status' => 1
            ]);
        }catch(\Exception $e){
                    
        }
    }

    public static function insert_into_set_cart_wallet_amount_method($request)
    {
        try{
            Cart::where(['cart_group_id' => $request['cart_group_id'],'customer_id'=>auth('customer')->id()])->update(['wallet_status'=>$request['wallet_status'],'wallet_amount'=>$request['wallet_amount']]);
            // CartShipping::where(['cart_group_id' => $request['cart_group_id']])->delete();
        }catch(\Exception $e){
                    
        }
        
    }
    
    public function set_cart__self_picking_type_method(Request $request)
    {
        try{
        if ($request['cart_group_id'] == 'all_cart_group') {
            foreach (CartManager::get_cart_group_ids() as $group_id) {
                $request['cart_group_id'] = $group_id;
                self::insert_into_set_cart__self_picking_type_method($request);
            }
        } else {
            self::insert_into_set_cart__self_picking_type_method($request);
        }

        return response()->json([
            'status' => 1
        ]);
        }catch(\Exception $e){
                    
        }
    }

    public static function insert_into_set_cart__self_picking_type_method($request)
    {
        try{
           Cart::where(['cart_group_id' => $request['cart_group_id'],'customer_id'=>auth('customer')->id()])->update(['self_shipping_type'=>$request['id']]);
           CartShipping::where(['cart_group_id' => $request['cart_group_id']])->update(['shipping_method_id' => 0, 'shipping_cost' => 0 ]);
           if($request['id'] != 'self_pickup'){
               self::based_on_shipping_charges();
            }else{
                 session()->put('radius_based_delivery_charge',0);
            }
        }catch(\Exception $e){
                    
        }
        
    }
    
    public static function based_on_shipping_charges(){
        if(session()->has('address_id')){
            $shipping_details=ShippingAddress::where('id',session()->get('address_id'))->first();
            $latitude = $shipping_details->latitude; // latitude of center point
            $longitude = $shipping_details->longitude;
           
                $default_location=Helpers::get_business_settings('default_location');
                $lat = isset($default_location)?$default_location['lat']:'';
                $lng = isset($default_location)?$default_location['lng']:'';
               
           $cart=CartManager::get_cart();
           try{    
               
                $distance = Helpers::calculateDistance($latitude, $longitude, $lat, $lng);
                if($distance>=0){
                    $delivery_charge=0;
                    if($cart->first()->self_shipping_type!='self_pickup' && Helpers::get_business_settings('radius_based_delivery_status')==1){
                        $free_shipping_limit_cost = Helpers::get_business_settings('free_delivery_order_amount');
                        $grand_total = CartManager::cart_grand_total_without_shipping_cost();
                        $total_amount = BackEndHelper::usd_to_currency($grand_total - (session()->has('coupon_discount') ? session('coupon_discount') : 0));
                        $cart_shipping_method=Helpers::get_business_settings('cart_shipping_method');
                        if(floatval($total_amount) < floatval($free_shipping_limit_cost)){
                            if(Helpers::get_business_settings('delivery_management')['status']==1){
                                $min_shipping_charge=Helpers::get_business_settings('delivery_management')['min_shipping_charge'];
                                $shipping_per_km=Helpers::get_business_settings('delivery_management')['shipping_per_km'];
                                $charge_per_kilometer=$min_shipping_charge/$shipping_per_km;
                                $delivery_charge=$charge_per_kilometer*$distance;
                                
                                
                            } elseif(Helpers::get_business_settings('delivery_management')['status']==2){
                                $deliveryCharge = DeliveryCharge::active()->where('from_kms', '<=', $distance)
                                                                    ->where('to_kms', '>=', $distance)
                                                                    ->first();
                                
                                if (!$deliveryCharge) {
                                    // If distance exceeds all defined ranges, pick the highest to_kms slab
                                    $deliveryCharge = DeliveryCharge::active()
                                        ->orderByDesc('to_kms')
                                        ->first();
                                }
                                $delivery_charge = $deliveryCharge ? $deliveryCharge->delivery_charge : 0;
                            } else{
                                $delivery_charge=Helpers::get_business_settings('delivery_charge');
                            }
                            session()->put('radius_based_delivery_charge',$delivery_charge);
                        }else{
                            session()->put('radius_based_delivery_charge',$delivery_charge);
                        }
                    }else{
                        session()->put('radius_based_delivery_charge',0);
                    }
                }
               
            } catch(\Exception $ex){
                    return response()->json([
                    'errors' => translate( $ex->getMessage())
                ], 403);
                   
            }
        }
    }

}
