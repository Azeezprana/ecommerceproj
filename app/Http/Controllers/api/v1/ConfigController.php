<?php

namespace App\Http\Controllers\api\v1;

use App\CPU\Helpers;
use App\CPU\ProductManager;
use App\CPU\CartManager;
use App\Http\Controllers\Controller;
use App\Model\BusinessSetting;
use App\Model\Color;
use App\Model\Order;
use App\Model\Currency;
use App\Model\HelpTopic;
use Illuminate\Http\Request;
use App\Model\ShippingType;
use App\Model\Announcement;
use App\Model\Branch;
use App\Model\ExpressDelivery;
use App\Model\FreeShippingMinOrderAmount;
use App\Model\PlatformFeeSettings;
use App\Model\FreeProductDeleteIconBranchwise;

class ConfigController extends Controller
{
    public function configuration(Request $request)
    {
        
        $branch_id = $request->branch_id ?? 1;
        $currency = Currency::all();
        $announcements = Announcement::where('status',1)->get();
        $social_login = [];
        foreach (Helpers::get_business_settings('social_login') as $social) {
            $config = [
                'login_medium' => $social['login_medium'],
                'status' => (boolean)$social['status']
            ];
            array_push($social_login, $config);
        }

        $languages = Helpers::get_business_settings('pnc_language');
        $lang_array = [];
        foreach ($languages as $language) {
            array_push($lang_array, [
                'code' => $language,
                'name' => Helpers::get_language_name($language)
            ]);
        }
        // $payment = [
        //     'offline_payment' => Helpers::get_business_settings('offline_payment')['status'] == 1 ?? 0,
        //     'ssl_commerz_payment' => Helpers::get_business_settings('ssl_commerz_payment')['status'] == 1 ?? 0,
        //     'paypal' => Helpers::get_business_settings('paypal')['status'] == 1 ?? 0,
        //     'stripe' => Helpers::get_business_settings('stripe')['status'] == 1 ?? 0,
        //     'razor_pay' => Helpers::get_business_settings('razor_pay')['status'] == 1 ?? 0,
        //     'senang_pay' => Helpers::get_business_settings('senang_pay')['status'] == 1 ?? 0,
        //     'paytabs' => Helpers::get_business_settings('paytabs')['status'] == 1 ?? 0,
        //     'paystack' => Helpers::get_business_settings('paystack')['status'] == 1 ?? 0,
        //     'paymob_accept' => Helpers::get_business_settings('paymob_accept')['status'] == 1 ?? 0,
        //     'fawry_pay' => Helpers::get_business_settings('fawry_pay')['status'] == 1 ?? 0,
        //     'mercadopago' => Helpers::get_business_settings('mercadopago')['status'] == 1 ?? 0,
        //     'liqpay' => Helpers::get_business_settings('liqpay')['status'] == 1 ?? 0,
        //     'flutterwave' => Helpers::get_business_settings('flutterwave')['status'] == 1 ?? 0,
        //     'paytm' => Helpers::get_business_settings('paytm')['status'] == 1 ?? 0,
        //     'bkash' => Helpers::get_business_settings('bkash')['status'] == 1 ?? 0,
        //     'adcb' => Helpers::get_business_settings('adcb')['status'] == 1 ?? 0,
        //     'network_international' => Helpers::get_business_settings('network_international')['status'] == 1 ?? 0,
        //     'phonepe' => Helpers::get_business_settings('phonepe')['status'] == 1 ?? 0,
            
        // ];
        
        $payment_gateways = [
            'offline_payment',
            'ssl_commerz_payment',
            'paypal',
            'stripe',
            'razor_pay',
            'senang_pay',
            'paytabs',
            'paystack',
            'paymob_accept',
            'fawry_pay',
            'mercadopago',
            'liqpay',
            'flutterwave',
            'paytm',
            'bkash',
            'adcb',
            'network_international',
            'phonepe',
            'hdfc_smart_hub'
        ];
        
        $payment = [];
        
        foreach ($payment_gateways as $gateway) {
            $setting = Helpers::get_business_settings($gateway);
            $payment[$gateway] = isset($setting['status']) && $setting['status'] == 1 ? true : false;
        }

        $admin_shipping = ShippingType::where('seller_id',0)->first();
        $shipping_type = isset($admin_shipping)==true?$admin_shipping->shipping_type:'order_wise';

        $company_logo = asset("storage/app/public/company/").'/'.BusinessSetting::where(['type'=>'company_web_logo'])->first()->value;
        $expressRecord = ExpressDelivery::where('branch_id', $branch_id)->first();
        $express = [
            'express_delivery' => $expressRecord->express_delivery 
                                    ?? Helpers::get_business_settings('express_delivery') 
                                    ?? 0,
        
            'express_delivery_amount' => $expressRecord->express_delivery_amount 
                                    ?? Helpers::get_business_settings('express_delivery_amount') 
                                    ?? 0,
        
            'delivery_order_timeline_in_minutes' => $expressRecord->delivery_order_timeline_in_minutes 
                                    ?? Helpers::get_business_settings('delivery_order_timeline_in_minutes') 
                                    ?? 0,
        
            'express_order_start_time' => $expressRecord->express_order_start_time 
                                    ?? Helpers::get_business_settings('express_order_start_time') 
                                    ?? '',
        
            'express_order_end_time' => $expressRecord->express_order_end_time 
                                    ?? Helpers::get_business_settings('express_order_end_time') 
                                    ?? '',
        ];
        $freeshippingminordamt = FreeShippingMinOrderAmount::where('branch_id', $branch_id)->first();
        $platformfee = PlatformFeeSettings::where('branch_id', $branch_id)->first();
        $freeProuctDeleteIcon = FreeProductDeleteIconBranchwise::where('branch_id', $branch_id)->first();
        
       try{
            return response()->json([ 
             'brand_setting' => BusinessSetting::where('type', 'product_brand')->first()->value,
             'digital_product_setting' => BusinessSetting::where('type', 'digital_product')->first()->value,
            'system_default_currency' => (int)Helpers::get_business_settings('system_default_currency'),
            'digital_payment' => (boolean)Helpers::get_business_settings('digital_payment')['status'] ?? 0,
            'cash_on_delivery' => (boolean)Helpers::get_business_settings('cash_on_delivery')['status'] ?? 0,
            'seller_registration' => BusinessSetting::where('type', 'seller_registration')->first()->value,
            'pos_active' => BusinessSetting::where('type','seller_pos')->first()->value,
            'company_phone' => Helpers::get_business_settings('company_phone'),
            'company_name' => Helpers::get_business_settings('company_name'),
            'company_email' => Helpers::get_business_settings('company_email'),
            'company_logo' => $company_logo,
            'delivery_country_restriction' => Helpers::get_business_settings('delivery_country_restriction'),
            'delivery_zip_code_area_restriction' => Helpers::get_business_settings('delivery_zip_code_area_restriction'),
            'base_urls' => [
                'product_image_url' => ProductManager::product_image_path('product'),
                'product_thumbnail_url' => ProductManager::product_image_path('thumbnail'),
                'digital_product_url' => asset('storage/app/public/product/digital-product'),
                'brand_image_url' => asset('storage/app/public/brand'),
                'customer_image_url' => asset('storage/app/public/profile'),
                'banner_image_url' => asset('storage/app/public/banner'),
                'category_image_url' => asset('storage/app/public/category'),
                'review_image_url' => asset('storage/app/public'),
                'seller_image_url' => asset('storage/app/public/seller'),
                'shop_image_url' => asset('storage/app/public/shop'),
                'deals_image_url' => asset('storage/app/public/deal'),
                'notification_image_url' => asset('storage/app/public/notification'),
                'delivery_man_image_url' => asset('storage/app/public/delivery-man'),
            ],
            'static_urls' => [
                'contact_us' => route('contacts'),
                'brands' => route('brands'),
                'categories' => route('categories'),
                'customer_account' => route('user-account'),
            ],
            
            'about_us' => Helpers::get_business_settings('about_us'),
            'privacy_policy' => Helpers::get_business_settings('privacy_policy'),
            'faq' => HelpTopic::all(),
            'terms_&_conditions' => Helpers::get_business_settings('terms_condition'),
            'refund_policy' => Helpers::get_business_settings('refund-policy'),
            'return_policy' => Helpers::get_business_settings('return-policy'),
            'cancellation_policy' => Helpers::get_business_settings('cancellation-policy'),
            'currency_list' => $currency,
            'currency_symbol_position' => Helpers::get_business_settings('currency_symbol_position') ?? 'right',
            'business_mode'=> Helpers::get_business_settings('business_mode'),
            'maintenance_mode' => (boolean)Helpers::get_business_settings('maintenance_mode') ?? 0,
            'language' => $lang_array,
            'colors' => Color::all(),
            'unit' => Helpers::units(),
            'shipping_method' => Helpers::get_business_settings('shipping_method'),
            'email_verification' => (boolean)Helpers::get_business_settings('email_verification'),
            'phone_verification' => (boolean)Helpers::get_business_settings('phone_verification'),
            'country_code' => Helpers::get_business_settings('country_code'),
            'social_login' => $social_login,
            'currency_model' => Helpers::get_business_settings('currency_model'),
            'forgot_password_verification' => Helpers::get_business_settings('forgot_password_verification'),
            'announcement'=> Helpers::get_business_settings('announcement'),
            'multi_announcement'=> $announcements,
            'pixel_analytics'=> Helpers::get_business_settings('pixel_analytics'),
            'software_version'=>env('SOFTWARE_VERSION'),
            'decimal_point_settings'=>Helpers::get_business_settings('decimal_point_settings'),
            'inhouse_selected_shipping_type'=>$shipping_type,
            'billing_input_by_customer'=>Helpers::get_business_settings('billing_input_by_customer'),
            'minimum_order_limit'=>Helpers::get_business_settings('minimum_order_limit'),
            'wallet_status'=>Helpers::get_business_settings('wallet_status'),
            'loyalty_currency_conversion_status'=>Helpers::get_business_settings('loyalty_currency_conversion_status') ?? 0,
            'loyalty_point_status'=>Helpers::get_business_settings('loyalty_point_status'),
            'loyalty_point_exchange_rate'=>Helpers::get_business_settings('loyalty_point_exchange_rate'),
            'loyalty_point_minimum_point'=>Helpers::get_business_settings('loyalty_point_minimum_point'),
            'payment_methods' => $payment,
            'customer_app_version'=>Helpers::get_business_settings('customer_app_version'),
            'customer_app_ios_version'=>Helpers::get_business_settings('customer_app_ios_version'),
            'customer_app_version_checker'=>Helpers::get_business_settings('customer_app_version_checker'),
            'customer_app_ios_version_checker'=>Helpers::get_business_settings('customer_app_ios_version_checker'),
            'delivery_time_slot_restriction'=>Helpers::get_business_settings('delivery_time_slot_restriction'),
            'order_verification'=>Helpers::get_business_settings('order_verification'),
            'area_wise_time_slots'=>Helpers::get_business_settings('area_wise_time_slots'),
            'cart_shipping_method'=>Helpers::get_business_settings('cart_shipping_method'),
            'minimum_order_amount'=>Helpers::get_business_settings('minimum_order_amount'), 
            'cancellation_reasons'=>Helpers::get_business_settings('cancellation_reasons'),
            'time_slot_cut_off_time'=>Helpers::get_business_settings('time_slot_cut_off_time'),
            'modern_sign_up' => Helpers::get_business_settings('modern_sign_up'),
            'brand_home_setting' => Helpers::get_business_settings('brand_home_setting'),
            'self_pickup' => (int)Helpers::get_business_settings('self_pickup'),
            'delivery_charge' => Helpers::get_business_settings('delivery_charge'),
            'delivery_management' => Helpers::get_business_settings('delivery_management'),
            'radius_based_delivery_status' => Helpers::get_business_settings('radius_based_delivery_status'),
            'free_delivery_order_amount' => (float)($freeshippingminordamt->free_delivery_order_amount ?? Helpers::get_business_settings('free_delivery_order_amount') ?? 0),
            'default_location' => Helpers::get_business_settings('default_location'),
            'download_app_apple_stroe' => Helpers::get_business_settings('download_app_apple_stroe'),
            'download_app_google_stroe' => Helpers::get_business_settings('download_app_google_stroe'),
            'self_pickup_cod_payment_toggle' => (int)Helpers::get_business_settings('self_pickup_cod_payment_toggle'),
            'free_product_delete_icon' => (int)($freeProuctDeleteIcon->free_product_delete_icon ?? Helpers::get_business_settings('free_product_delete_icon') ?? 0),
            'platform_charges' => (float)($platformfee->platform_percentage ?? Helpers::get_business_settings('platform_percentage') ?? 0),
            'express_order_start_time' => $express['express_order_start_time'],
            'express_order_end_time' => $express['express_order_end_time'],
            'express_delivery' => $express['express_delivery'],
            'express_delivery_amount' => $express['express_delivery_amount'],
            'delivery_order_timeline_in_minutes' => $express['delivery_order_timeline_in_minutes'],
            'non_indian_flag' => Helpers::get_business_settings('country_code') == "IN" ? 0 : 1,
            'notify_me' => Helpers::get_business_settings('notify_me'),
            'negative_qty_allow_to_order' => (int)Helpers::get_business_settings('negative_qty_allow_to_order') ?? 0,
            'save_discount_show_on_strike_mrp' => Helpers::get_business_settings('save_discount_show_on_strike_mrp'),
            'cod_limit_order_amount' => Helpers::get_business_settings('cod_limit_order_amount'),
            'branches' => Branch::active()->get(),
            'razor_key' => data_get(
                Helpers::get_business_settings('razor_pay'),
                'razor_key',
                ''
            ),
            'phonepe_environment' => data_get(
                Helpers::get_business_settings('phonepe'),
                'environment',
                'SANDBOX'
            ),
            'phonepe_merchat_key' => data_get(
                Helpers::get_business_settings('phonepe'),
                'phonepe_merchant_id',
                ''
            ),
            'replacement_or_exchange_reasons' => Helpers::get_business_settings('replacement_or_exchange_reasons'),
            'review_option_disable' => Helpers::get_business_settings('review_option_disable'),
            'prompt_membership_flag' => Helpers::get_business_settings('prompt_membership_flag') ?? 0,
            'otpResendTime' => Helpers::get_business_settings('otp_resend_time') ?? 0,
            'area_creation_flag' => Helpers::get_business_settings('area_creation_flag') ?? 0,
            'replacement_day_limit' => (int)Helpers::get_business_settings('replacement_day_limit'),
            'refund_day_limit' => (int)Helpers::get_business_settings('refund_day_limit'),
            'replacement_request_terms_and_condition' => Helpers::get_business_settings('replacement_request_terms_and_condition'), 
        
        ]);
       }catch (\Exception $e) {
            return response()->json([
'success' => false,
'error' => $e->getMessage(),
'file' => $e->getFile(),
'line' => $e->getLine()
], 500);
    }
       
    }
    
    public function getUaeCities()
    {
        try {
            $cities = [
                ["name" => "Abu Dhabi", "code" => "AUH", "status" => 1],
                ["name" => "Dubai", "code" => "DXB", "status" => 1],
                ["name" => "Sharjah", "code" => "SHJ", "status" => 1],
                ["name" => "Al Ain", "code" => "AAN", "status" => 1],
                ["name" => "Ajman", "code" => "AJM", "status" => 1],
                ["name" => "Ras Al Khaimah", "code" => "RAK", "status" => 1],
                ["name" => "Fujairah", "code" => "FUJ", "status" => 1],
                ["name" => "Umm Al-Quwain", "code" => "UAQ", "status" => 1],
                // Uncomment below if needed:
                // ["name" => "Khor Fakkan", "code" => "KFK", "status" => 1],
                // ["name" => "Kalba", "code" => "KAL", "status" => 1],
                // ["name" => "Dibba Al-Fujairah", "code" => "DBF", "status" => 1],
                // ["name" => "Dibba Al-Hisn", "code" => "DBH", "status" => 1],
                // ["name" => "Madinat Zayed", "code" => "MDZ", "status" => 1],
                // ["name" => "Ruwais", "code" => "RUW", "status" => 1]
            ];
            return response()->json($cities, 200);
        } catch (\Exception $e) {
            return response()->json([], 200);
        }
    }


    public function getUaeAreas()
    {
        try {
            $uaeAreas = [
                    // ["code" => "AUH-1", "name" => "Al Khalidiyah", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    // ["code" => "AUH-2", "name" => "Al Mushrif", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    // ["code" => "AUH-3", "name" => "Al Reem Island", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    // ["code" => "AUH-4", "name" => "Al Raha Beach", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    // ["code" => "AUH-5", "name" => "Yas Island", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    // ["code" => "AUH-6", "name" => "Saadiyat Island", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    // ["code" => "AUH-7", "name" => "Mohammed Bin Zayed City", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    // ["code" => "AUH-8", "name" => "Khalifa City", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    
                    
                    ["code" => "AUH-1", "name" => "Abu Dhabi Mall", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-2", "name" => "Al Dafrah", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-3", "name" => "Al Ruwais", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-4", "name" => "Ghiyathi", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-5", "name" => "Al Sila", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-6", "name" => "Bateen Liwa", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-7", "name" => "Ruwais Adnoc", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-8", "name" => "Ruwais Housing Complex", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-9", "name" => "Hameem", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-10", "name" => "Al Dafrah Air Base", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-11", "name" => "Al Ghuwaifat", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-12", "name" => "Asab", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-13", "name" => "Beda Zayed", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-14", "name" => "Sweihan", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-15", "name" => "Bu Ghar", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-16", "name" => "Bu Hasa", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-17", "name" => "Gheweifat", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-18", "name" => "Bad Al Mutawah", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-19", "name" => "Madina zayed Western Region ", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                    ["code" => "AUH-20", "name" => "Abu Dhabi City", "status" => 1, "city_code" => "AUH", "city_name" => "Abu Dhabi"],
                   
                
                    ["code" => "DXB-1", "name" => "Downtown Dubai", "status" => 0, "city_code" => "DXB", "city_name" => "Dubai"],
                    ["code" => "DXB-2", "name" => "Jumeirah", "status" => 0, "city_code" => "DXB", "city_name" => "Dubai"],
                    ["code" => "DXB-3", "name" => "Dubai Marina", "status" => 0, "city_code" => "DXB", "city_name" => "Dubai"],
                    ["code" => "DXB-4", "name" => "Deira", "status" => 0, "city_code" => "DXB", "city_name" => "Dubai"],
                    ["code" => "DXB-5", "name" => "Bur Dubai", "status" => 0, "city_code" => "DXB", "city_name" => "Dubai"],
                    ["code" => "DXB-6", "name" => "Business Bay", "status" => 0, "city_code" => "DXB", "city_name" => "Dubai"],
                    ["code" => "DXB-7", "name" => "Al Barsha", "status" => 0, "city_code" => "DXB", "city_name" => "Dubai"],
                    ["code" => "DXB-8", "name" => "Al Nahda", "status" => 0, "city_code" => "DXB", "city_name" => "Dubai"],
                    ["code" => "DXB-9", "name" => "Dubai Silicon Oasis", "status" => 0, "city_code" => "DXB", "city_name" => "Dubai"],
                    ["code" => "DXB-10", "name" => "Jumeirah Lakes Towers (JLT)", "status" => 0, "city_code" => "DXB", "city_name" => "Dubai"],
                    ["code" => "DXB-11", "name" => "Jumeirah Village Circle (JVC)", "status" => 0, "city_code" => "DXB", "city_name" => "Dubai"],
                    ["code" => "DXB-12", "name" => "Al Quoz", "status" => 0, "city_code" => "DXB", "city_name" => "Dubai"],
                    ["code" => "DXB-13", "name" => "Mirdif", "status" => 0, "city_code" => "DXB", "city_name" => "Dubai"],
                    ["code" => "DXB-14", "name" => "International City", "status" => 0, "city_code" => "DXB", "city_name" => "Dubai"],
                    ["code" => "DXB-15", "name" => "Dubai", "status" => 1, "city_code" => "DXB", "city_name" => "Dubai"],
                
                    ["code" => "SHJ-1", "name" => "Al Nahda", "status" => 0, "city_code" => "SHJ", "city_name" => "Sharjah"],
                    ["code" => "SHJ-2", "name" => "Al Qasimia", "status" => 0, "city_code" => "SHJ", "city_name" => "Sharjah"],
                    ["code" => "SHJ-3", "name" => "Al Majaz", "status" => 0, "city_code" => "SHJ", "city_name" => "Sharjah"],
                    ["code" => "SHJ-4", "name" => "Al Khan", "status" => 0, "city_code" => "SHJ", "city_name" => "Sharjah"],
                    ["code" => "SHJ-5", "name" => "Muwaileh", "status" => 0, "city_code" => "SHJ", "city_name" => "Sharjah"],
                    ["code" => "SHJ-6", "name" => "Al Taawun", "status" => 0, "city_code" => "SHJ", "city_name" => "Sharjah"],
                    ["code" => "SHJ-7", "name" => "Al Rolla", "status" => 0, "city_code" => "SHJ", "city_name" => "Sharjah"],
                    ["code" => "SHJ-8", "name" => "Al Yarmook", "status" => 0, "city_code" => "SHJ", "city_name" => "Sharjah"],
                    ["code" => "SHJ-9", "name" => "Sharjah", "status" => 1, "city_code" => "SHJ", "city_name" => "Sharjah"],
                
                    ["code" => "AAN-1", "name" => "Al Jimi", "status" => 0, "city_code" => "AAN", "city_name" => "Al Ain"],
                    ["code" => "AAN-2", "name" => "Al Muwaiji", "status" => 0, "city_code" => "AAN", "city_name" => "Al Ain"],
                    ["code" => "AAN-3", "name" => "Al Towayya", "status" => 0, "city_code" => "AAN", "city_name" => "Al Ain"],
                    ["code" => "AAN-4", "name" => "Al Markhaniya", "status" => 0, "city_code" => "AAN", "city_name" => "Al Ain"],
                    ["code" => "AAN-5", "name" => "Al Foah", "status" => 0, "city_code" => "AAN", "city_name" => "Al Ain"],
                    ["code" => "AAN-6", "name" => "Al Bateen", "status" => 0, "city_code" => "AAN", "city_name" => "Al Ain"],
                    ["code" => "AAN-7", "name" => "Al Ain", "status" => 1, "city_code" => "AAN", "city_name" => "Al Ain"],
                
                    ["code" => "AJM-1", "name" => "Al Rashidiya", "status" => 0, "city_code" => "AJM", "city_name" => "Ajman"],
                    ["code" => "AJM-2", "name" => "Al Nuaimiya", "status" => 0, "city_code" => "AJM", "city_name" => "Ajman"],
                    ["code" => "AJM-3", "name" => "Al Jurf", "status" => 0, "city_code" => "AJM", "city_name" => "Ajman"],
                    ["code" => "AJM-4", "name" => "Al Rumaila", "status" => 0, "city_code" => "AJM", "city_name" => "Ajman"],
                    ["code" => "AJM-5", "name" => "Al Mowaihat", "status" => 0, "city_code" => "AJM", "city_name" => "Ajman"],
                    ["code" => "AJM-6", "name" => "Ajman", "status" => 1, "city_code" => "AJM", "city_name" => "Ajman"],
                
                    ["code" => "RAK-1", "name" => "Al Nakheel", "status" => 0, "city_code" => "RAK", "city_name" => "Ras Al Khaimah"],
                    ["code" => "RAK-2", "name" => "Al Rams", "status" => 0, "city_code" => "RAK", "city_name" => "Ras Al Khaimah"],
                    ["code" => "RAK-3", "name" => "Al Dhait", "status" => 0, "city_code" => "RAK", "city_name" => "Ras Al Khaimah"],
                    ["code" => "RAK-4", "name" => "Mina Al Arab", "status" => 0, "city_code" => "RAK", "city_name" => "Ras Al Khaimah"],
                    ["code" => "RAK-5", "name" => "Ras Al Khaimah", "status" => 1, "city_code" => "RAK", "city_name" => "Ras Al Khaimah"],
                
                    ["code" => "FUJ-1", "name" => "Al Faseel", "status" => 0, "city_code" => "FUJ", "city_name" => "Fujairah"],
                    ["code" => "FUJ-2", "name" => "Dibba Fujairah", "status" => 0, "city_code" => "FUJ", "city_name" => "Fujairah"],
                    ["code" => "FUJ-3", "name" => "Mirbah", "status" => 0, "city_code" => "FUJ", "city_name" => "Fujairah"],
                    ["code" => "FUJ-4", "name" => "Sakamkam", "status" => 0, "city_code" => "FUJ", "city_name" => "Fujairah"],
                    ["code" => "FUJ-5", "name" => "Fujairah", "status" => 1, "city_code" => "FUJ", "city_name" => "Fujairah"],
                
                    ["code" => "UAQ-1", "name" => "Al Salamah", "status" => 0, "city_code" => "UAQ", "city_name" => "Umm Al-Quwain"],
                    ["code" => "UAQ-2", "name" => "Al Raas", "status" => 0, "city_code" => "UAQ", "city_name" => "Umm Al-Quwain"],
                    ["code" => "UAQ-3", "name" => "Al Humrah", "status" => 0, "city_code" => "UAQ", "city_name" => "Umm Al-Quwain"],
                    ["code" => "UAQ-4", "name" => "Umm Al-Quwain", "status" => 1, "city_code" => "UAQ", "city_name" => "Umm Al-Quwain"],
                
                    ["code" => "KFK-1", "name" => "Al Mudifi", "status" => 0, "city_code" => "KFK", "city_name" => "Khor Fakkan"],
                    ["code" => "KFK-2", "name" => "Al Lulayyah", "status" => 0, "city_code" => "KFK", "city_name" => "Khor Fakkan"],
                    ["code" => "KFK-3", "name" => "Rugaylat", "status" => 0, "city_code" => "KFK", "city_name" => "Khor Fakkan"],
                
                    ["code" => "KAL-1", "name" => "Al Mahatta", "status" => 0, "city_code" => "KAL", "city_name" => "Kalba"],
                    ["code" => "KAL-2", "name" => "Al Hisn", "status" => 0, "city_code" => "KAL", "city_name" => "Kalba"],
                    ["code" => "KAL-3", "name" => "Suhaila", "status" => 0, "city_code" => "KAL", "city_name" => "Kalba"],
                
                    ["code" => "DBF-1", "name" => "Dibba Al-Bayah", "status" => 0, "city_code" => "DBF", "city_name" => "Dibba Al-Fujairah"],
                    ["code" => "DBF-2", "name" => "Dibba Muhallab", "status" => 0, "city_code" => "DBF", "city_name" => "Dibba Al-Fujairah"],
                
                    ["code" => "DBH-1", "name" => "Al Hisn", "status" => 0, "city_code" => "DBH", "city_name" => "Dibba Al-Hisn"],
                    ["code" => "DBH-2", "name" => "Dibba Corniche", "status" => 0, "city_code" => "DBH", "city_name" => "Dibba Al-Hisn"],
                
                    ["code" => "MDZ-1", "name" => "Al Dhafra", "status" => 0, "city_code" => "MDZ", "city_name" => "Madinat Zayed"],
                    ["code" => "MDZ-2", "name" => "Al Mirfa", "status" => 0, "city_code" => "MDZ", "city_name" => "Madinat Zayed"],
                
                    ["code" => "RUW-1", "name" => "Ghayathi", "status" => 0, "city_code" => "RUW", "city_name" => "Ruwais"],
                    ["code" => "RUW-2", "name" => "Al Sila", "status" => 0, "city_code" => "RUW", "city_name" => "Ruwais"],
                    ["code" => "RUW-3", "name" => "Jebel Dhanna", "status" => 0, "city_code" => "RUW", "city_name" => "Ruwais"]
            ];
            
            return response()->json($uaeAreas, 200);
        } catch (\Exception $e) {
            return response()->json([], 200);
        }
    }
    
    
    public function get_refund_replacement_configurations(Request $request)
    {
        // Validate request input
        $request->validate([
            'id' => 'required|integer|exists:orders,id',
        ]);
    
        // Retrieve order with related details
        $order = Order::with(['details.product'])->find($request->id);
    
        // Fetch business settings
        $refund_day_limit = (int) Helpers::get_business_settings('refund_day_limit');
        $replacement_day_limit = (int) Helpers::get_business_settings('replacement_day_limit');
        $replacement_or_exchange_reasons = Helpers::get_business_settings('replacement_or_exchange_reasons');
        $replacement_request_terms_and_condition = Helpers::get_business_settings('replacement_request_terms_and_condition');
    
        // Check if order exists
        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.'
            ], 404);
        }
    
        // Return response
        return response()->json([
            'success' => true,
            'message' => 'Refund and replacement configurations retrieved successfully.',
            'data' => [
                'order' => $order,
                'refund_day_limit' => $refund_day_limit,
                'replacement_day_limit' => $replacement_day_limit,
                'replacement_or_exchange_reasons' => $replacement_or_exchange_reasons,
                'replacement_request_terms_and_condition' => $replacement_request_terms_and_condition,
            ]
        ], 200);
    }
}

