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
use App\Model\Branch;
use App\CPU\BackEndHelper;
use Carbon\Carbon;
use App\Model\Area;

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
                if ($shipping['contact_person_name'] == null || !isset($shipping['address_type']) || $shipping['address'] == null || $shipping['city'] == null || !isset($shipping['zip']) || $shipping['zip'] == null || !isset($shipping['country']) || $shipping['country'] == null || $shipping['apartment_number'] == null || !isset($shipping['apartment_number']) 
                    || $shipping['apartment_name'] == null || !isset($shipping['apartment_name'])) {
                    return response()->json([
                        'errors' => translate('Fill_all_required_fields_of_shipping_address')
                    ], 403);
                }
            }else{
                if ($shipping['contact_person_name'] == null || !isset($shipping['address_type']) || $shipping['address'] == null || $shipping['city'] == null || !isset($shipping['country']) || $shipping['country'] == null || $shipping['apartment_number'] == null || !isset($shipping['apartment_number']) || $shipping['apartment_name'] == null || !isset($shipping['apartment_name'])) {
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
            
            // Shipping latitude/longitude validation
            if (
                !isset($shipping['latitude']) || !isset($shipping['longitude']) ||
                $shipping['latitude'] === null || $shipping['longitude'] === null ||
                $shipping['latitude'] === '' || $shipping['longitude'] === '' ||
                (float)$shipping['latitude'] == 0.0 || (float)$shipping['longitude'] == 0.0
            ) {
                return response()->json([
                    'errors' => translate('Please choose the address location on map')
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
                'zip' => $shipping['zip'] ?? NULL,
                'apartment_number' => $shipping['apartment_number'],
                'flat_no' => $shipping['apartment_number'],
                'falt_no' => $shipping['apartment_number'],
                'apartment_name' => $shipping['apartment_name'],
                'landmark' => $shipping['landmark'],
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
            $get_shipping->zip = $shipping['zip'] ?? NULL;
            $get_shipping->apartment_number = $shipping['apartment_number'];
            $get_shipping->flat_no = $shipping['apartment_number'];
            $get_shipping->falt_no = $shipping['apartment_number'];
            $get_shipping->apartment_name = $shipping['apartment_name'];
            $get_shipping->landmark = $shipping['landmark'];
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
                'apartment_number' => $shipping['apartment_number'] ?? NULL,
                'flat_no' => $shipping['apartment_number'] ?? NULL,
                'falt_no' => $shipping['apartment_number'] ?? NULL,
                'apartment_name' => $shipping['apartment_name'] ?? NULL,
                'landmark' => $shipping['landmark'] ?? NULL,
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
                    if ($billing['billing_contact_person_name'] == null || !isset($billing['billing_address_type']) || !isset($billing['billing_address']) || $billing['billing_address'] == null || $billing['billing_city'] == null || !isset($billing['billing_zip']) || $billing['billing_zip'] == null || !isset($billing['billing_country']) || $billing['billing_country'] == null || !isset($billing['billing_apartment_number']) || $billing['billing_apartment_number'] == null || !isset($billing['billing_apartment_name']) || $billing['billing_apartment_name'] == null) {
                        return response()->json([
                            'errors' => translate('Fill_all_required_fields_of_billing_address')
                        ], 403);
    
                    }
                }else{
                    if ($billing['billing_contact_person_name'] == null || !isset($billing['billing_address_type']) || !isset($billing['billing_address']) || $billing['billing_address'] == null || $billing['billing_city'] == null || !isset($billing['billing_country']) || $billing['billing_country'] == null || !isset($billing['billing_apartment_number']) || $billing['billing_apartment_number'] == null || !isset($billing['billing_apartment_name']) || $billing['billing_apartment_name'] == null) {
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
                
                // Billing latitude/longitude validation
                if (
                    !isset($billing['billing_latitude']) || !isset($billing['billing_longitude']) ||
                    $billing['billing_latitude'] === null || $billing['billing_longitude'] === null ||
                    $billing['billing_latitude'] === '' || $billing['billing_longitude'] === '' ||
                    (float)$billing['billing_latitude'] == 0.0 || (float)$billing['billing_longitude'] == 0.0
                ) {
                    return response()->json([
                        'errors' => translate('Please choose the billing address location on map')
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
                    'zip' => $billing['billing_zip'] ?? NULL,
                    'apartment_number' => $billing['billing_apartment_number'],
                    'flat_no' => $billing['billing_apartment_number'],
                    'falt_no' => $billing['billing_apartment_number'],
                    'apartment_name' => $billing['billing_apartment_name'],
                    'landmark' => $billing['billing_landmark'],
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
                $get_billing->zip = $billing['billing_zip'] ?? NULL;
                $get_billing->apartment_number = $billing['billing_apartment_number'];
                $get_billing->flat_no = $billing['billing_apartment_number'];
                $get_billing->falt_no = $billing['billing_apartment_number'];
                $get_billing->apartment_name = $billing['billing_apartment_name'];
                $get_billing->landmark = $billing['billing_landmark'];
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
                    'zip' => $billing['billing_zip'] ?? NULL,
                    'apartment_number' => $billing['billing_apartment_number'],
                    'flat_no' => $billing['billing_apartment_number'],
                    'falt_no' => $billing['billing_apartment_number'],
                    'apartment_name' => $billing['billing_apartment_name'],
                    'landmark' => $billing['billing_landmark'],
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
        $data=self::based_on_shipping_charges();
        if($data == 'limit_crossed'){
           return response()->json([
                'errors' => translate('Address is out of service range..!')
            ], 403);
        }

        return response()->json([], 200);
    }
    
    public function validateAreaCoverage(Request $request)
    {
        $request->validate([
            'area_id'   => 'required|exists:areas,id',
            'latitude'  => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);
    
        $area = Area::findOrFail($request->area_id);
    
        $distance = Helpers::calculateDistance(
            $area->latitude,
            $area->longitude,
            $request->latitude,
            $request->longitude
        );
    
        if ($distance > $area->coverage) {
            return response()->json([
                'status' => false,
                'message' => 'Selected address is outside the delivery area'
            ], 422);
        }
    
        return response()->json([
            'status' => true,
            'message' => 'Address is within delivery area'
        ]);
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
            $branch_id = session()->get('branch_id') ?? 1;
            $shipping_details=ShippingAddress::where('id',session()->get('address_id'))->first();
            
            $latitude = $shipping_details->latitude; // latitude of center point
            $longitude = $shipping_details->longitude;
            
            $branch = Branch::where('id', $branch_id)->first();
            $coverage_area = $branch->coverage 
                ?? Helpers::get_business_settings('coverage_area');
           
                $default_location=Helpers::get_business_settings('default_location');
                $lat = isset($branch)?$branch['latitude']:'';
                $lng = isset($branch)?$branch['longitude']:'';
               
           $cart=CartManager::get_cart();
           try{    
               
                $distance = Helpers::calculateDistance($latitude, $longitude, $lat, $lng);
                $country_code = Helpers::get_business_settings('country_code') ?? 'IN';
                // if(($distance>=0 && ($country_code == 'AE'|| $country_code == 'UAE')) || ($distance<$coverage_area && ($country_code != 'AE'|| $country_code != 'UAE'))){
                if($distance<$coverage_area) {
                    $delivery_charge=0;
                    if($cart->first()->self_shipping_type!='self_pickup' && Helpers::get_business_settings('radius_based_delivery_status')==1){
                        // $free_shipping_limit_cost = Helpers::get_business_settings('free_delivery_order_amount');
                        $free_shipping_limit_cost = CartManager::get_free_delivery_order_amount(
                                $cart->first()->cart_group_id ?? null
                            );
                        if (empty($free_shipping_limit_cost)) {
                            $free_shipping_limit_cost = Helpers::get_business_settings('free_delivery_order_amount') ?? 0;
                        }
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
                }else{
                    return 'limit_crossed';
                }
               
            } catch(\Exception $ex){
                    return response()->json([
                    'errors' => translate( $ex->getMessage())
                ], 403);
                   
            }
        }
    }
    
    
    public function set_express_delivery(Request $request)
    {
        try {
            if ($request->cart_group_id == 'all_cart_group') {
                foreach (CartManager::get_cart_group_ids() as $group_id) {
                    $request['cart_group_id'] = $group_id;
                    self::insert_into_cart_express_delivery($request);
                }
            } else {
                self::insert_into_cart_express_delivery($request);
            }
    
            return response()->json(['status' => 1]);
        } catch (\Exception $e) {
            return response()->json(['status' => 0, 'message' => $e->getMessage()]);
        }
    }

    
    public static function insert_into_cart_express_delivery($request)
    {
        try {
            $express = CartManager::get_express_delivery($request['cart_group_id']);
            $express_order_start_time = $express['express_order_start_time'];
            $express_order_end_time = $express['express_order_end_time'];
            $currentTime = Carbon::now()->format('H:i');
            $shipping = CartShipping::where(['cart_group_id' => $request['cart_group_id']])->first();
            if (isset($shipping) == false) {
                $shipping = new CartShipping();
            }
            $shipping['shipping_method_id'] = NULL;
            $shipping['cart_group_id'] = $request['cart_group_id'];
            $shipping['express_delivery'] = $request['id'];
            $shipping['time_slot_id'] = $request['id'] ? NULL : $shipping['time_slot_id'];
            $shipping['delivery_date'] = $request['id'] 
                                        ? ($currentTime >= $express_order_start_time && $currentTime <= $express_order_end_time 
                                            ? date('Y-m-d', strtotime('today')) 
                                            : date('Y-m-d', strtotime('tomorrow')))
                                        : NULL;
            $shipping['shipping_cost'] = $request['id'] ? $express['express_delivery_amount'] : 0;
            $shipping->save();
            Cart::where(['cart_group_id' => $request['cart_group_id']])->update(['self_shipping_type'=>'delivery']);
        } catch (\Exception $e) {
            \Log::error('Error in insert_into_cart_express_delivery: ' . $e->getMessage());
        }
    }

}
