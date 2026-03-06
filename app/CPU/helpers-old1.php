<?php

namespace App\CPU;

use App\Model\Admin;
use App\Model\BusinessSetting;
use App\Model\Category;
use App\Model\Color;
use App\Model\Coupon;
use App\Model\Currency;
use App\Model\Order;
use App\Model\OrderStatusHistory;
use App\Model\Review;
use App\Model\Seller;
use App\Model\ShippingMethod;
use App\Model\Shop;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use GuzzleHttp\Client as HTTPClinet;
use Google\Client as GoogleClinet;
use Illuminate\Support\Facades\Http as NewHTTP;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Model\Banner;
use App\Model\WalletTransaction;
use App\CPU\OrderManager;
use App\CPU\BackEndHelper;

class Helpers
{
    public static function status($id)
    {
        if ($id == 1) {
            $x = 'active';
        } elseif ($id == 0) {
            $x = 'in-active';
        }

        return $x;
    }
    
    

    public static function transaction_formatter($transaction)
    {
        if ($transaction['paid_by'] == 'customer') {
            $user = User::find($transaction['payer_id']);
            $payer = $user->f_name . ' ' . $user->l_name;
        } elseif ($transaction['paid_by'] == 'seller') {
            $user = Seller::find($transaction['payer_id']);
            $payer = $user->f_name . ' ' . $user->l_name;
        } elseif ($transaction['paid_by'] == 'admin') {
            $user = Admin::find($transaction['payer_id']);
            $payer = $user->name;
        }

        if ($transaction['paid_to'] == 'customer') {
            $user = User::find($transaction['payment_receiver_id']);
            $receiver = $user->f_name . ' ' . $user->l_name;
        } elseif ($transaction['paid_to'] == 'seller') {
            $user = Seller::find($transaction['payment_receiver_id']);
            $receiver = $user->f_name . ' ' . $user->l_name;
        } elseif ($transaction['paid_to'] == 'admin') {
            $user = Admin::find($transaction['payment_receiver_id']);
            $receiver = $user->name;
        }

        $transaction['payer_info'] = $payer;
        $transaction['receiver_info'] = $receiver;

        return $transaction;
    }

    public static function get_customer($request = null)
    {
        $user = null;
        if (auth('customer')->check()) {
            $user = auth('customer')->user(); // for web
        } elseif ($request != null && $request->user() != null) {
            $user = $request->user(); //for api
        } elseif (session()->has('customer_id')) {
            $user = User::find(session('customer_id'));
        }

        if ($user == null) {
            $user = 'offline';
        }

        return $user;
    }
    
    public static function sendWhatsappTemplate($mobileNumber, $customerName)
    {
        $url = 'https://wabacrmapi.elastic.ae/api/meta/v19.0/571247972744675/messages';
        $token = 'maGisMf10eUMFa6klZt4oCuSREFTSAktOnrEA5FVU5ERVJTQ09SRQZgkTNGRL72NyiSinUPTlUegbaa6DRCnH2s6k1MrH4a4ylsqcAooG1auFEZsOAAGV0uKKz64BS3qJoceapREFTSAw2T0iwTuPfVH8w6mBuWPkRQ1aIUqIBlcwjeODW5X8PADV6KE96J76M301AhMRpAma6w8z9MREFTSAqvy9IkYwgyUF9sXMrzz';
    
        $payload = [
            "to" => $mobileNumber,
            "recipient_type" => "individual",
            "type" => "template",
            "template" => [
                "language" => [
                    "policy" => "deterministic",
                    "code" => "en"
                ],
                "name" => "signup",
                "components" => [
                    [
                        "type" => "body",
                        "parameters" => [
                            [
                                "type" => "text",
                                "text" => $customerName
                            ]
                        ]
                    ]
                ]
            ]
        ];
    
        $headers = [
            "Content-Type: application/json",
            "Authorization: Bearer $token"
        ];
    
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
        $response = curl_exec($ch);
        curl_close($ch);
    
        return $response;
    }

    public static function coupon_discount($request)
    {
        $discount = 0;
        $user = Helpers::get_customer($request);
        $couponLimit = Order::where('customer_id', $user->id)
            ->where('coupon_code', $request['coupon_code'])->count();

        $coupon = Coupon::where(['code' => $request['coupon_code']])
            ->where('limit', '>', $couponLimit)
            ->where('status', '=', 1)
            ->whereDate('start_date', '<=', Carbon::parse()->toDateString())
            ->whereDate('expire_date', '>=', Carbon::parse()->toDateString())->first();

        if (isset($coupon)) {
            $total = 0;
            foreach (CartManager::get_cart(CartManager::get_cart_group_ids($request)) as $cart) {
                $product_subtotal = $cart['price'] * $cart['quantity'];
                $total += $product_subtotal;
            }
            if ($total >= $coupon['min_purchase']) {
                if ($coupon['discount_type'] == 'percentage') {
                    $discount = (($total / 100) * $coupon['discount']) > $coupon['max_discount'] ? $coupon['max_discount'] : (($total / 100) * $coupon['discount']);
                } else {
                    $discount = $coupon['discount'];
                }
            }
        }

        return $discount;
    }

    public static function default_lang()
    {
        if (strpos(url()->current(), '/api')) {
            $lang = App::getLocale();
        } elseif (session()->has('local')) {
            $lang = session('local');
        } else {
            $data = Helpers::get_business_settings('language');
            $code = 'en';
            $direction = 'ltr';
            foreach ($data as $ln) {
                if (array_key_exists('default', $ln) && $ln['default']) {
                    $code = $ln['code'];
                    if (array_key_exists('direction', $ln)) {
                        $direction = $ln['direction'];
                    }
                }
            }
            session()->put('local', $code);
            Session::put('direction', $direction);
            $lang = $code;
        }
        return $lang;
    }

    public static function rating_count($product_id, $rating)
    {
        return Review::where(['product_id' => $product_id, 'rating' => $rating])->whereNull('delivery_man_id')->count();
    }

    public static function get_business_settings($name)
    {
        $config = null;
        $check = ['currency_model', 'currency_symbol_position', 'system_default_currency', 'language', 'company_name', 'decimal_point_settings','product_brand','digital_product', 'company_email', 'recaptcha'];

        if (in_array($name, $check) == true && session()->has($name)) {
            $config = session($name);
        } else {
            $data = BusinessSetting::where(['type' => $name])->first();
            if (isset($data)) {
                $config = json_decode($data['value'], true);
                if (is_null($config)) {
                    $config = $data['value'];
                }
            }

            if (in_array($name, $check) == true) {
                session()->put($name, $config);
            }
        }

        return $config;
    }

    public static function get_settings($object, $type)
    {
        $config = null;
        foreach ($object as $setting) {
            if ($setting['type'] == $type) {
                $config = $setting;
            }
        }
        return $config;
    }

    public static function get_shipping_methods($seller_id, $type)
    {
        if ($type == 'admin') {
            return ShippingMethod::where(['status' => 1])->where(['creator_type' => 'admin'])->get();
        } else {
            return ShippingMethod::where(['status' => 1])->where(['creator_id' => $seller_id, 'creator_type' => $type])->get();
        }
    }

    public static function get_image_path($type)
    {
        $path = asset('storage/app/public/brand');
        return $path;
    }

    public static function set_data_format($data)
    {
        $colors = is_array($data['colors']) ? $data['colors'] : json_decode($data['colors']);
        $query_data = Color::whereIn('code', $colors)->pluck('name', 'code')->toArray();
        $color_final = [];
        foreach ($query_data as $key => $color) {
            $color_final[] = array(
                'name' => $color,
                'code' => $key,
            );
        }

        $variation = [];
        $data['category_ids'] = is_array($data['category_ids']) ? $data['category_ids'] : json_decode($data['category_ids']);
        $data['images'] = is_array($data['images']) ? $data['images'] : json_decode($data['images']);
        $data['color_image'] = isset($data['color_image']) ? (is_array($data['color_image']) ? $data['color_image'] : json_decode($data['color_image'])) : null;
        $data['colors_formatted'] = $color_final;
        $attributes = [];
        if ((is_array($data['attributes']) ? $data['attributes'] : json_decode($data['attributes'])) != null) {
            $attributes_arr = is_array($data['attributes']) ? $data['attributes'] : json_decode($data['attributes']);
            foreach ($attributes_arr as $attribute) {
                $attributes[] = (integer)$attribute;
            }
        }
        $data['attributes'] = $attributes;
        $data['choice_options'] = is_array($data['choice_options']) ? $data['choice_options'] : json_decode($data['choice_options']);
        $variation_arr = is_array($data['variation']) ? $data['variation'] : json_decode($data['variation'], true);
        foreach ($variation_arr as $var) {
            $variation[] = [
                'type' => $var['type'],
                'price' => (double)$var['price'],
                'sku' => $var['sku'],
                'qty' => (integer)$var['qty'],
            ];
        }
        $data['variation'] = $variation;

        return $data;
    }


    public static function product_data_formatting($data, $multi_data = false)
    {
        if($data) {
            $storage = [];
            if ($multi_data == true) {
                foreach ($data as $item) {
                    $storage[] = Helpers::set_data_format($item);
                }
                $data = $storage;
            } else {
                $data = Helpers::set_data_format($data);;
            }

            return $data;
        }
        return null;
    }

    public static function units()
    {
        $units = \App\Model\Unit::pluck('units')->toArray();

        // Predefined units
        $x = ['kg', 'pc', 'gms', 'ltrs', 'pack', 'bunch', 'box', 'bag', 'pot', 'ml', 'piece', 'juice'];
        
        // Merge both arrays, remove duplicates, and re-index
        $mergedUnits = array_values(array_unique(array_merge($x, $units)));
        
        return $mergedUnits;
    }

    public static function remove_invalid_charcaters($str)
    {
        return str_ireplace(['\'', '"', ',', ';', '<', '>', '?'], ' ', preg_replace('/\s\s+/', ' ', $str));
    }

    public static function saveJSONFile($code, $data)
    {
        ksort($data);
        $jsonData = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        file_put_contents(base_path('resources/lang/en/messages.json'), stripslashes($jsonData));
    }

    public static function combinations($arrays)
    {
        $result = [[]];
        foreach ($arrays as $property => $property_values) {
            $tmp = [];
            foreach ($result as $result_item) {
                foreach ($property_values as $property_value) {
                    $tmp[] = array_merge($result_item, [$property => $property_value]);
                }
            }
            $result = $tmp;
        }
        return $result;
    }

    public static function error_processor($validator)
    {
        $err_keeper = [];
        foreach ($validator->errors()->getMessages() as $index => $error) {
            $err_keeper[] = ['code' => $index, 'message' => $error[0]];
        }
        return $err_keeper;
    }

    public static function currency_load()
    {
        $default = Helpers::get_business_settings('system_default_currency');
        $current = \session('system_default_currency_info');
        if (session()->has('system_default_currency_info') == false || $default != $current['id']) {
            $id = Helpers::get_business_settings('system_default_currency');
            $currency = Currency::find($id);
            session()->put('system_default_currency_info', $currency);
            session()->put('currency_code', $currency->code);
            session()->put('currency_symbol', $currency->symbol);
            session()->put('currency_exchange_rate', $currency->exchange_rate);
        }
    }

    public static function currency_converter($amount)
    {
        $currency_model = Helpers::get_business_settings('currency_model');
        if ($currency_model == 'multi_currency') {
            if (session()->has('usd')) {
                $usd = session('usd');
            } else {
                $usd = Currency::where(['code' => 'USD'])->first()->exchange_rate;
                session()->put('usd', $usd);
            }
            $my_currency = \session('currency_exchange_rate');
            $rate = $my_currency / $usd;
        } else {
            $rate = 1;
        }

        return Helpers::set_symbol(round($amount * $rate, 2));
    }

    public static function language_load()
    {
        if (\session()->has('language_settings')) {
            $language = \session('language_settings');
        } else {
            $language = BusinessSetting::where('type', 'language')->first();
            \session()->put('language_settings', $language);
        }
        return $language;
    }

    public static function tax_calculation($price, $tax, $tax_type)
    {
        $amount = ($price / 100) * $tax;
        return $amount;
    }

    public static function get_price_range($product)
    {
        $lowest_price = $product->unit_price;
        $highest_price = $product->unit_price;

        foreach (json_decode($product->variation) as $key => $variation) {
            if ($lowest_price > $variation->price) {
                $lowest_price = round($variation->price, 2);
            }
            if ($highest_price < $variation->price) {
                $highest_price = round($variation->price, 2);
            }
        }

        $lowest_price = Helpers::currency_converter($lowest_price - Helpers::get_product_discount($product, $lowest_price));
        $highest_price = Helpers::currency_converter($highest_price - Helpers::get_product_discount($product, $highest_price));

        if ($lowest_price == $highest_price) {
            return $lowest_price;
        }
        return $lowest_price . ' - ' . $highest_price;
    }

    public static function get_product_discount($product, $price)
    {
        $discount = 0;
        if ($product['discount_type'] == 'percent') {
            $discount = ($price * $product['discount']) / 100;
        } elseif ($product['discount_type'] == 'flat') {
            $discount = $product['discount'];
        }

        return floatval($discount);
    }

    public static function module_permission_check($mod_name)
    {
        $user_role = auth('admin')->user()->role;
        $permission = $user_role->module_access;
        if (isset($permission) && $user_role->status == 1 && in_array($mod_name, (array)json_decode($permission)) == true) {
            return true;
        }

        if (auth('admin')->user()->admin_role_id == 1) {
            return true;
        }
        return false;
    }

    public static function convert_currency_to_usd($price)
    {
        $currency_model = Helpers::get_business_settings('currency_model');
        if ($currency_model == 'multi_currency') {
            Helpers::currency_load();
            $code = session('currency_code') == null ? 'USD' : session('currency_code');
            if($code == 'USD'){
                return $price;
            }
            $currency = Currency::where('code', $code)->first();
            $price = floatval($price) / floatval($currency->exchange_rate);

            $usd_currency = Currency::where('code', 'USD')->first();
            $price = $usd_currency->exchange_rate < 1 ? (floatval($price) * floatval($usd_currency->exchange_rate)) : (floatval($price) / floatval($usd_currency->exchange_rate));
        } else {
            $price = floatval($price);
        }

        return $price;
    }

    public static function convert_manual_currency_to_usd($price, $currency=null)
    {
        $currency_model = Helpers::get_business_settings('currency_model');
        if ($currency_model == 'multi_currency') {
            $code = $currency == null ? 'USD' : $currency;
            if($code == 'USD'){
                return $price;
            }
            $currency = Currency::where('code', $code)->first();
            $price = floatval($price) / floatval($currency->exchange_rate);

            $usd_currency = Currency::where('code', 'USD')->first();
            $price = $usd_currency->exchange_rate < 1 ? (floatval($price) * floatval($usd_currency->exchange_rate)) : (floatval($price) / floatval($usd_currency->exchange_rate));
        } else {
            $price = floatval($price);
        }

        return $price;
    }

    public static function order_status_update_message($status)
    {
        if ($status == 'pending') {
            $data = BusinessSetting::where('type', 'order_pending_message')->first()->value;
        } elseif ($status == 'confirmed') {
            $data = BusinessSetting::where('type', 'order_confirmation_msg')->first()->value;
        } elseif ($status == 'processing') {
            $data = BusinessSetting::where('type', 'order_processing_message')->first()->value;
        } elseif ($status == 'pic_assign') {
            $data = BusinessSetting::where('type', 'order_assigned_to_picker_message')->first()->value;
        } elseif ($status == 'pic_hold') {
            $data = BusinessSetting::where('type', 'oorder_hold_message')->first()->value;
        } elseif ($status == 'pic_completed') {
            $data = BusinessSetting::where('type', 'order_picking_completed_message')->first()->value;
        } elseif ($status == 'out_for_delivery') {
            $data = BusinessSetting::where('type', 'out_for_delivery_message')->first()->value;
        } elseif ($status == 'delivered') {
            $data = BusinessSetting::where('type', 'order_delivered_message')->first()->value;
        } elseif ($status == 'returned') {
            $data = BusinessSetting::where('type', 'order_returned_message')->first()->value;
        } elseif ($status == 'failed') {
            $data = BusinessSetting::where('type', 'order_failed_message')->first()->value;
        } elseif ($status == 'delivery_boy_delivered') {
            $data = BusinessSetting::where('type', 'delivery_boy_delivered_message')->first()->value;
        } elseif ($status == 'del_assign') {
            $data = BusinessSetting::where('type', 'delivery_boy_assign_message')->first()->value;
        } elseif ($status == 'ord_start') {
            $data = BusinessSetting::where('type', 'delivery_boy_start_message')->first()->value;
        } elseif ($status == 'expected_delivery_date') {
            $data = BusinessSetting::where('type', 'delivery_boy_expected_delivery_date_message')->first()->value;
        } elseif ($status == 'canceled') {
            $data = BusinessSetting::where('type', 'order_canceled')->first()->value;
        } elseif ($status == 'refund_to_digital') {
            $data = BusinessSetting::where('type', 'refund_to_digital_payment_message')->first()->value;
        } elseif ($status == 'refund_to_wallet') {
            $data = BusinessSetting::where('type', 'refund_to_wallet_payment_message')->first()->value;
        } else {
            $data = '{"status":"0","message":""}';
        }

        $res = json_decode($data, true);

        if ($res['status'] == 0) {
            return 0;
        }
        return $res['message'];
    }

    /**
     * Device wise notification send
     */
    // public static function send_push_notif_to_device($fcm_token, $data)
    // {
    //     $key = BusinessSetting::where(['type' => 'push_notification_key'])->first()->value;
    //     $url = "https://fcm.googleapis.com/fcm/send";
    //     $header = array("authorization: key=" . $key . "",
    //         "content-type: application/json"
    //     );

    //     if (isset($data['order_id']) == false) {
    //         $data['order_id'] = null;
    //     }

    //     $postdata = '{
    //         "to" : "' . $fcm_token . '",
    //         "data" : {
    //             "title" :"' . $data['title'] . '",
    //             "body" : "' . $data['description'] . '",
    //             "image" : "' . $data['image'] . '",
    //             "order_id":"' . $data['order_id'] . '",
    //             "is_read": 0
    //           },
    //           "notification" : {
    //             "title" :"' . $data['title'] . '",
    //             "body" : "' . $data['description'] . '",
    //             "image" : "' . $data['image'] . '",
    //             "order_id":"' . $data['order_id'] . '",
    //             "title_loc_key":"' . $data['order_id'] . '",
    //             "is_read": 0,
    //             "icon" : "new",
    //             "sound" : "default"
    //           }
    //     }';

    //     $ch = curl_init();
    //     $timeout = 120;
    //     curl_setopt($ch, CURLOPT_URL, $url);
    //     curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //     curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
    //     curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    //     curl_setopt($ch, CURLOPT_POSTFIELDS, $postdata);
    //     curl_setopt($ch, CURLOPT_HTTPHEADER, $header);

    //     // Get URL content
    //     $result = curl_exec($ch);
    //     // close handle to release resources
    //     curl_close($ch);

    //     return $result;
    // }

    // public static function send_push_notif_to_topic($data)
    // {
    //     $key = BusinessSetting::where(['type' => 'push_notification_key'])->first()->value;

    //     $url = "https://fcm.googleapis.com/fcm/send";
    //     $header = ["authorization: key=" . $key . "",
    //         "content-type: application/json",
    //     ];

    //     $image = asset('storage/app/public/notification') . '/' . $data['image'];
    //     $postdata = '{
    //         "to" : "/topics/sixvalley",
    //         "data" : {
    //             "title":"' . $data->title . '",
    //             "body" : "' . $data->description . '",
    //             "image" : "' . $image . '",
    //             "is_read": 0
    //           },
    //           "notification" : {
    //             "title":"' . $data->title . '",
    //             "body" : "' . $data->description . '",
    //             "image" : "' . $image . '",
    //             "title_loc_key":null,
    //             "is_read": 0,
    //             "icon" : "new",
    //             "sound" : "default"
    //           }
    //     }';

    //     $ch = curl_init();
    //     $timeout = 120;
    //     curl_setopt($ch, CURLOPT_URL, $url);
    //     curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //     curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
    //     curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    //     curl_setopt($ch, CURLOPT_POSTFIELDS, $postdata);
    //     curl_setopt($ch, CURLOPT_HTTPHEADER, $header);

    //     // Get URL content
    //     $result = curl_exec($ch);
    //     // close handle to release resources
    //     curl_close($ch);

    //     return $result;
    // }
    
    public static function send_push_notif_to_device($fcm_token, $data)
    {
        $key = BusinessSetting::where(['type' => 'push_notification_key'])->first()->value;
        // $url = "https://fcm.googleapis.com/fcm/send";
        // $header = array("authorization: key=" . $key . "",
        //     "content-type: application/json"
        // );

        // if (isset($data['order_id']) == false) {
        //     $data['order_id'] = null;
        // }

        // $postdata = '{
        //     "to" : "' . $fcm_token . '",
        //     "data" : {
        //         "title" :"' . $data['title'] . '",
        //         "body" : "' . $data['description'] . '",
        //         "image" : "' . $data['image'] . '",
        //         "order_id":"' . $data['order_id'] . '",
        //         "is_read": 0
        //       },
        //       "notification" : {
        //         "title" :"' . $data['title'] . '",
        //         "body" : "' . $data['description'] . '",
        //         "image" : "' . $data['image'] . '",
        //         "order_id":"' . $data['order_id'] . '",
        //         "title_loc_key":"' . $data['order_id'] . '",
        //         "is_read": 0,
        //         "icon" : "new",
        //         "sound" : "default"
        //       }
        // }';

        // $ch = curl_init();
        // $timeout = 120;
        // curl_setopt($ch, CURLOPT_URL, $url);
        // curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        // curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
        // curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        // curl_setopt($ch, CURLOPT_POSTFIELDS, $postdata);
        // curl_setopt($ch, CURLOPT_HTTPHEADER, $header);

        // // Get URL content
        // $result = curl_exec($ch);
        // // close handle to release resources
        // curl_close($ch);

        // return $result;
        $formattedBody = wordwrap($data['description'], 100, "\n", true);
        $filePath = storage_path('app/public/json/nature-milk_firebase.json');
        if (!File::exists($filePath)) {
            return response()->json(['error' => 'File not found'], 404);
        }
        $jsonString = File::get($filePath);
        $jsonData = json_decode($jsonString, true);
        $credentialsFilePath=$jsonData;
        $client = new GoogleClinet();
        $client->setAuthConfig($filePath);
        $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
        $apiurl = 'https://fcm.googleapis.com/v1/projects/'.$key.'/messages:send';
        $client->refreshTokenWithAssertion();
        $token = $client->getAccessToken();
        $access_token = $token['access_token'];
        //with device token
        $url = 'https://fcm.googleapis.com/v1/projects/'.$key.'/messages:send';
        $message = [
            'message' => [
                'token' => $fcm_token,
                'notification' => [
                    'title' => $data['title'],
                    'body' =>  $formattedBody,
                    
                ],
               
            ],
        ];
        $client = new HTTPClinet();
        $response = $client->request('POST', $url, [
            'headers' => [
                'Authorization' => 'Bearer '.$access_token,
                'Content-Type' => 'application/json',
            ],
            'json' => $message,
        ]);
        
        return $response;
    }
    
    public static function send_push_notif_to_device_wallet($fcm_token, $data)
    {
        $key = BusinessSetting::where(['type' => 'push_notification_key'])->first()->value;
        // $url = "https://fcm.googleapis.com/fcm/send";
        // $header = ["authorization: key=" . $key . "",
        //     "content-type: application/json",
        // ];
        $image = asset('public/assets/front-end/img/walletpng.png');
        $formattedBody = wordwrap($data['description'], 100, "\n", true);
        
        // $postdata = '{
        //     "to" : "' . $fcm_token . '",
        //     "data" : {
        //         "title" :"' . $data['title'] . '",
        //         "body" : "' . $data['description'] . '",
        //         "image" : "' . $image . '",
        //         "is_read": 0
        //       },
        //       "notification" : {
        //         "title" :"' . $data['title'] . '",
        //         "body" : "' . $data['description'] . '",
        //         "image" : "' . $image . '",
        //         "title_loc_key":null,
        //         "is_read": 0,
        //         "icon" : "new",
        //         "sound" : "default"
        //       }
        // }';

        

        // $ch = curl_init();
        // $timeout = 120;
        // curl_setopt($ch, CURLOPT_URL, $url);
        // curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        // curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
        // curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        // curl_setopt($ch, CURLOPT_POSTFIELDS, $postdata);
        // curl_setopt($ch, CURLOPT_HTTPHEADER, $header);

        // // Get URL content
        // $result = curl_exec($ch);
        // // close handle to release resources
        // curl_close($ch);

        // return $result;
        
        $filePath = storage_path('app/public/json/nature-milk_firebase.json');
        if (!File::exists($filePath)) {
            return response()->json(['error' => 'File not found'], 404);
        }
        $jsonString = File::get($filePath);
        $jsonData = json_decode($jsonString, true);
        $credentialsFilePath=$jsonData;
        $client = new GoogleClinet();
        $client->setAuthConfig($filePath);
        $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
        $apiurl = 'https://fcm.googleapis.com/v1/projects/'.$key.'/messages:send';
        $client->refreshTokenWithAssertion();
        $token = $client->getAccessToken();
        $access_token = $token['access_token'];
        //with device token
        $url = 'https://fcm.googleapis.com/v1/projects/'.$key.'/messages:send';
        $message = [
            'message' => [
                'token' => $fcm_token,
                'notification' => [
                    'title' => $data['title'],
                    'body' =>  $formattedBody,
                    'image' => $image
                ],
               
            ],
        ];
        $client = new HTTPClinet();
        $response = $client->request('POST', $url, [
            'headers' => [
                'Authorization' => 'Bearer '.$access_token,
                'Content-Type' => 'application/json',
            ],
            'json' => $message,
        ]);

        return $response;
    }
    
    // public static function send_push_notif_to_topic($data)
    // {
    //     $key = BusinessSetting::where(['type' => 'push_notification_key'])->first()->value;

    //     // $url = "https://fcm.googleapis.com/fcm/send";
    //     // $header = ["authorization: key=" . $key . "",
    //     //     "content-type: application/json",
    //     // ];
    //     $formattedBody = wordwrap($data->description, 100, "\n", true);
    //     $image = asset('storage/app/public/notification') . '/' . $data['image'];
    //     // $postdata = '{
    //     //     "to" : "/topics/sixvalley",
    //     //     "data" : {
    //     //         "title":"' . $data->title . '",
    //     //         "body" : "' . $data->description . '",
    //     //         "image" : "' . $image . '",
    //     //         "is_read": 0
    //     //       },
    //     //       "notification" : {
    //     //         "title":"' . $data->title . '",
    //     //         "body" : "' . $data->description . '",
    //     //         "image" : "' . $image . '",
    //     //         "title_loc_key":null,
    //     //         "is_read": 0,
    //     //         "icon" : "new",
    //     //         "sound" : "default"
    //     //       }
    //     // }';

    //     // $ch = curl_init();
    //     // $timeout = 120;
    //     // curl_setopt($ch, CURLOPT_URL, $url);
    //     // curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //     // curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
    //     // curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    //     // curl_setopt($ch, CURLOPT_POSTFIELDS, $postdata);
    //     // curl_setopt($ch, CURLOPT_HTTPHEADER, $header);

    //     // // Get URL content
    //     // $result = curl_exec($ch);
    //     // // close handle to release resources
    //     // curl_close($ch);

    //     // return $result;
    //     try{
    //         $filePath = storage_path('app/public/json/nature-milk_firebase.json');
    //         if (!File::exists($filePath)) {
    //             return response()->json(['error' => 'File not found'], 404);
    //         }
    //         $jsonString = File::get($filePath);
    //         $jsonData = json_decode($jsonString, true);
    //         $credentialsFilePath=$jsonData;
    //         $client = new GoogleClinet();
    //         $client->setAuthConfig($filePath);
    //         $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
    //         $apiurl = 'https://fcm.googleapis.com/v1/projects/'.$key.'/messages:send';
    //         $client->refreshTokenWithAssertion();
    //         $token = $client->getAccessToken();
    //         $access_token = $token['access_token'];
    //         $url = 'https://fcm.googleapis.com/v1/projects/'.$key.'/messages:send';
    //         $message = [
    //             'message'=>[
    //                 'topic' => 'sixvalley',
    //                     'notification' => [
    //                     'title' => $data['title'],
    //                     'body' => $formattedBody,
    //                     'image' => $image,
    //                     // 'title_loc_key' => null,
    //                     // 'is_read'=> 0,
    //                      //'icon' => "new",
    //                      //'sound' => "default"
    //                 ],
    //                 'data'=>[
    //                     'title' => $data['title'],
                        
    //                     ],
    //                 ]];
    
            
            
    //         $client = new HTTPClinet();
            
            
    //         $response = $client->request('POST', $url, [
    //             'headers' => [
    //                 'Authorization' => 'Bearer '.$access_token,
    //                 'Content-Type' => 'application/json',
    //             ],
    //             'json' => $message,
    //         ]);
    //         error_log("[" . date('Y-m-d H:i:s') . "] Notification Checkout response: " . $response . PHP_EOL, 3, 'notificationLog.txt');
    //         return $response;
    //     } catch(\Exception $ex){
    //         error_log("[" . date('Y-m-d H:i:s') . "] Notification Checkout response: " . $ex->getMessage() . PHP_EOL, 3, 'notificationLog.txt');
    //          return $ex->getMessage();
    //     }
        
    // }
    
    public static function send_push_notif_to_topic($data)
    {
        try {
            $key = BusinessSetting::where('type', 'push_notification_key')->first()->value;
    
            $filePath = storage_path('app/public/json/nature-milk_firebase.json');
            if (!File::exists($filePath)) {
                error_log("[" . now() . "] Error: Firebase JSON file not found." . PHP_EOL, 3, 'notificationLog.txt');
                return response()->json(['error' => 'File not found'], 404);
            }
    
            $client = new \Google\Client(); // Corrected: \Google\Client not GoogleClinet
            $client->setAuthConfig($filePath);
            $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
            $client->refreshTokenWithAssertion();
            $token = $client->getAccessToken();
            $access_token = $token['access_token'];
    
            $url = 'https://fcm.googleapis.com/v1/projects/' . $key . '/messages:send';
    
            $formattedBody = wordwrap($data['description'], 100, "\n", true);
            $image = asset('storage/app/public/notification') . '/' . $data['image'];
    
            $httpClient = new \GuzzleHttp\Client(); // Corrected: HTTPClinet to Client
    
            $message = [
                'message' => [
                    'topic' => 'all_users',
                    'notification' => [
                        'title' => $data['title'],
                        'body' => $formattedBody,
                        'image' => $image
                    ],
                    'data' => [
                        'title' => $data['title']
                    ]
                ]
            ];
    
            $response = $httpClient->request('POST', $url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $access_token,
                    'Content-Type' => 'application/json',
                ],
                'json' => $message,
            ]);
    
            $responseBody = $response->getBody()->getContents();
            error_log("[" . now() . "] Notification Topic Response: " . $responseBody . PHP_EOL, 3, 'notificationLog.txt');
    
            return true;
    
        } catch (\Exception $ex) {
            error_log("[" . now() . "] Error: " . $ex->getMessage() . PHP_EOL, 3, 'notificationLog.txt');
            return response()->json(['error' => $ex->getMessage()], 500);
        }
    }

    public static function get_seller_by_token($request)
    {
        $data = '';
        $success = 0;

        $token = explode(' ', $request->header('authorization'));
        if (count($token) > 1 && strlen($token[1]) > 30) {
            $seller = Seller::where(['auth_token' => $token['1']])->first();
            if (isset($seller)) {
                $data = $seller;
                $success = 1;
            }
        }

        return [
            'success' => $success,
            'data' => $data
        ];
    }

    public static function remove_dir($dir)
    {
        if (is_dir($dir)) {
            $objects = scandir($dir);
            foreach ($objects as $object) {
                if ($object != "." && $object != "..") {
                    if (filetype($dir . "/" . $object) == "dir") Helpers::remove_dir($dir . "/" . $object); else unlink($dir . "/" . $object);
                }
            }
            reset($objects);
            rmdir($dir);
        }
    }

    public static function currency_code()
    {
        Helpers::currency_load();
        if (session()->has('currency_symbol')) {
            $symbol = session('currency_symbol');
            $code = Currency::where(['symbol' => $symbol])->first()->code;
        } else {
            $system_default_currency_info = session('system_default_currency_info');
            $code = $system_default_currency_info->code;
        }
        return $code;
    }

    public static function get_language_name($key)
    {
        $values = Helpers::get_business_settings('language');
        foreach ($values as $value) {
            if ($value['code'] == $key) {
                $key = $value['name'];
            }
        }

        return $key;
    }

    public static function setEnvironmentValue($envKey, $envValue)
    {
        $envFile = app()->environmentFilePath();
        $str = file_get_contents($envFile);
        if (is_bool(env($envKey))) {
            $oldValue = var_export(env($envKey), true);
        } else {
            $oldValue = env($envKey);
        }

        if (strpos($str, $envKey) !== false) {
            $str = str_replace("{$envKey}={$oldValue}", "{$envKey}={$envValue}", $str);
        } else {
            $str .= "{$envKey}={$envValue}\n";
        }
        $fp = fopen($envFile, 'w');
        fwrite($fp, $str);
        fclose($fp);
        return $envValue;
    }

    public static function requestSender()
    {
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt_array($curl, array(
            CURLOPT_URL => route(base64_decode('YWN0aXZhdGlvbi1jaGVjaw==')),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
        ));
        $response = curl_exec($curl);
        $data = json_decode($response, true);
        return $data;
    }

    public static function sales_commission($order)
    {
        $discount_amount = 0;
        if ($order->coupon_code) {
            $coupon = Coupon::where(['code' => $order->coupon_code])->first();
            if ($coupon) {
                $discount_amount = $coupon->coupon_type == 'free_delivery' ? 0 : $order['discount_amount'];
            }
        }
        $order_summery = OrderManager::order_summary($order);
        $order_total = $order_summery['subtotal'] - $order_summery['total_discount_on_product'] - $discount_amount;
        $commission_amount = self::seller_sales_commission($order['seller_is'], $order['seller_id'], $order_total);

        return $commission_amount;
    }

    public static function sales_commission_before_order($cart_group_id, $coupon_discount)
    {
        $carts = CartManager::get_cart($cart_group_id);
        $cart_summery = OrderManager::order_summary_before_place_order($carts, $coupon_discount);
        $commission_amount = self::seller_sales_commission($carts[0]['seller_is'], $carts[0]['seller_id'], $cart_summery['order_total']);

        return $commission_amount;
    }

    public static function seller_sales_commission($seller_is, $seller_id, $order_total)
    {
        $commission_amount = 0;
        if ($seller_is == 'seller') {
            $seller = Seller::find($seller_id);
            if (isset($seller) && $seller['sales_commission_percentage'] !== null) {
                $commission = $seller['sales_commission_percentage'];
            } else {
                $commission = Helpers::get_business_settings('sales_commission');
            }
            $commission_amount = number_format(($order_total / 100) * $commission, 2);
        }
        return $commission_amount;
    }

    public static function categoryName($id)
    {
        return Category::select('name')->find($id)->name;
    }

    public static function set_symbol($amount)
    {
        $decimal_point_settings = Helpers::get_business_settings('decimal_point_settings');
        $position = Helpers::get_business_settings('currency_symbol_position');
        if (!is_null($position) && $position == 'left') {
            $string = currency_symbol() . ' ' . number_format($amount, (!empty($decimal_point_settings) ? $decimal_point_settings : 0));
        } else {
            $string = number_format($amount, !empty($decimal_point_settings) ? $decimal_point_settings : 0) . ' ' . currency_symbol();
        }
        return $string;
    }

    public static function pagination_limit()
    {
        $pagination_limit = BusinessSetting::where('type', 'pagination_limit')->first();
        if ($pagination_limit != null) {
            return $pagination_limit->value;
        } else {
            return 25;
        }
    }

    public static function gen_mpdf($view, $file_prefix, $file_postfix)
    {
        $mpdf = new \Mpdf\Mpdf(['default_font' => 'FreeSerif', 'mode' => 'utf-8', 'format' => [190, 250],'margin_left' => 3,
            'margin_right' => 3,
            'margin_top' => 3,
            'margin_bottom' => 3,]);
        /* $mpdf->AddPage('XL', '', '', '', '', 10, 10, 10, '10', '270', '');*/
        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont = true;

        $mpdf_view = $view;
        $mpdf_view = $mpdf_view->render();
        $mpdf->WriteHTML($mpdf_view);
        $mpdf->Output($file_prefix . $file_postfix . '.pdf', 'D');
    }
    
    
    public static function adcb_refund_callback($orderAmount, $orderId){
        try{
           
            $config=\App\CPU\Helpers::get_business_settings('adcb');
            
            $hyperpay_app_key = $config['api_key']; // hyperpay Merchant API APP KEY
            $hyperpay_app_secret = $config['api_secret']; // hyperpay Merchant API APP SECRET
            $hyperpay_base_url = ($config['environment'] == 'live') ? 'https://prod.emea.api.fiservapps.com/exp/v1/checkouts' : 'https://prod.emea.api.fiservapps.com/sandbox/exp/v1/checkouts';
            $hyperpay_order_base_url = ($config['environment'] == 'live') ? 'https://prod.emea.api.fiservapps.com/ipp/payments-gateway/v2/orders/' : 'https://prod.emea.api.fiservapps.com/sandbox/ipp/payments-gateway/v2/orders/';
            
            $refund_amount = $orderAmount;
            $orderId = $orderId;
            $apiKey = $config['api_key'];
            $secret = $config['api_secret'];
            $clientRequestId = Str::uuid()->toString();
            $timestamp = round(microtime(true) * 1000);
            $requestBody = [
                "requestType" => "ReturnTransaction",
                "storeId" => "811676308751",
                "transactionAmount" => [
                    "total" => $refund_amount,
                    "currency" => "AED"
                ],
            ];
            $jsonRequestBody = json_encode($requestBody, JSON_UNESCAPED_SLASHES);
            $rawSignature = $apiKey . $clientRequestId . $timestamp . $jsonRequestBody;
            $messageSignature = base64_encode(hash_hmac('sha256', $rawSignature, $secret, true));
            
            $curl = curl_init();
    
            curl_setopt_array($curl, [
              CURLOPT_URL => $hyperpay_order_base_url . $orderId,
              CURLOPT_RETURNTRANSFER => true,
              CURLOPT_ENCODING => '',
              CURLOPT_MAXREDIRS => 10,
              CURLOPT_TIMEOUT => 0,
              CURLOPT_FOLLOWLOCATION => true,
              CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
              CURLOPT_CUSTOMREQUEST => 'POST',
              CURLOPT_POSTFIELDS => json_encode($requestBody, JSON_UNESCAPED_SLASHES),
              CURLOPT_HTTPHEADER => [
                    "Api-Key: $apiKey",
                    "Client-Request-Id: $clientRequestId",
                    "Timestamp: $timestamp",
                    "Message-Signature: $messageSignature",
                    "Content-Type: application/json"
                ],
            ]);
            
            $response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);
            
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Checkout response:  " . json_encode($response) . PHP_EOL, 3, 'adcbRefundPaymentLog.txt');
    
            if ($httpCode !== 200) {
                $data = DB::table('adcb_payment_transactions')->where('transaction_ref',$orderId)->first();
                if(isset($data)){
                    DB::table('adcb_payment_transactions')->insert([
                        'customer_id'        => $data->customer_id ?? null,
                        'order_id'           => $orderId,
                        'store_id'           => '811676308751',
                        'timeStamp'          => $timestamp,
                        'client_request_id'  => $clientRequestId,
                        'payment_method'     => 'ADCB',
                        'transaction_ref'    => $orderId,
                        'order_status'       => 'refund_failed',
                        'log_details'        => '',
                        'order_amount'       => $refund_amount,
                        'transaction_status' => 'RF',
                        'created_at'         => now(),
                        'updated_at'         => now(),
                        'no_of_items'        => 1,
                        'product_qty'        => 1,
                        'cart_details'       => '',
                        'raw_signature'      => $rawSignature,
                        'message_signature'  => $messageSignature,
                    ]);
                }
                if ($response) {
                    $response = json_decode($response, true);
                    if (isset($response['transactionStatus']) && $response['transactionStatus'] === "APPROVED") {
                        return $response['transactionStatus'];
                    }else{
                        $errorMessage = $response['errorMessage'] ?? 'Transaction failed. Please try again.';
                        return $errorMessage;
                    }
                }
                
                return response()->json(['error' => 'Failed to fetch order details', 'response' => json_decode($response, true)], $httpCode);
            }
           
            if ($response) {
                $response = json_decode($response, true);
            
                if (isset($response['transactionStatus']) && $response['transactionStatus'] === "APPROVED") {
                   $data = DB::table('adcb_payment_transactions')->where('transaction_ref',$orderId)->first();
                   if(isset($data)){
                       DB::table('adcb_payment_transactions')->insert([
                            'customer_id'        => $data->customer_id ?? null,
                            'order_id'           => $orderId,
                            'store_id'           => '811676308751',
                            'timeStamp'          => $timestamp,
                            'client_request_id'  => $clientRequestId,
                            'payment_method'     => 'ADCB',
                            'transaction_ref'    => $orderId,
                            'order_status'       => 'refunded',
                            'log_details'        => '',
                            'order_amount'       => $refund_amount,
                            'transaction_status' => 'R',
                            'created_at'         => now(),
                            'updated_at'         => now(),
                            'no_of_items'        => 1,
                            'product_qty'        => 1,
                            'cart_details'       => '',
                            'raw_signature'      => $rawSignature,
                            'message_signature'  => $messageSignature,
                        ]);
                   }
                   
                   
                    return $response['transactionStatus'];
                    
                    return $response['approvalCode'] ?? 'No approval code available';
                } else {
                    $errorMessage = $response['errorMessage'] ?? 'Transaction failed. Please try again.';
                    return $errorMessage;
                }
            }
            return response()->json(json_decode($response, true));
        } catch(\Exception $ex){
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Checkout error:  " . $ex->getMessage() . PHP_EOL, 3, 'adcbRefundPaymentLog.txt');
            return  $ex->getMessage();
            return response()->json(['error' => 'Something went wrong', 'message' => $ex->getMessage()], 500);
        }
        
    }
    
    public static function bannerStatusUpdate(){
        $currentTime = Carbon::now()->format('Y-m-d H:i:s');// Use full DateTime comparison

        // Activate banners that fall within the scheduled time range
        Banner::where('start_time', '<=', $currentTime)
              ->where('end_time', '>=', $currentTime)
              ->update(['published' => 1]);

        // Deactivate banners that have expired
        Banner::where(function ($query) use ($currentTime) {
              $query->where('start_time', '>', $currentTime) // Future banners
                    ->orWhere('end_time', '<', $currentTime); // Expired banners
        })
         ->update(['published' => 0]);
              
        
        return 1;
    }
    
    public static function happy_hours_prices_update(){
        Helpers::bannerStatusUpdate();
        $currentTime = Carbon::now()->format('Y-m-d H:i:s');

        // Fetch active happy hour products
        $happyHours = DB::table('happy_hours as h')
            ->join('happy_hours_products as hp', 'h.id', '=', 'hp.happy_hour_id')
            ->where('h.status', 1)
            ->where('h.start_time', '<=', $currentTime)
            ->where('h.end_time', '>=', $currentTime)
            ->select('hp.product_id', 'hp.discount', 'hp.discount_type')
            ->get();
        
        // Update products based on whether current time is within happy hour
        if ($happyHours->isNotEmpty()) {
            // Update products within happy hour
            foreach ($happyHours as $happyHour) {
                DB::table('products')
                    ->where('id', $happyHour->product_id)
                    ->update([
                        'discount' => $happyHour->discount,
                        'discount_type' => $happyHour->discount_type
                    ]);
            }
        } else {
            // No active happy hours; update products with actual discounts
            $actualDiscounts = DB::table('happy_hours_products as hp')
                ->join('products as p', 'hp.product_id', '=', 'p.id')
                ->select('p.id as product_id', 'hp.actual_discount', 'hp.actual_discount_type')
                ->get();
        
            foreach ($actualDiscounts as $actualDiscount) {
                DB::table('products')
                    ->where('id', $actualDiscount->product_id)
                    ->update([
                        'discount' => $actualDiscount->actual_discount,
                        'discount_type' => $actualDiscount->actual_discount_type
                    ]);
            }
        }
        return 1;
    }
    
    
    public static function brand_master_order_status_messages($orderId, $customer_id, $status) {
        $user = User::find($customer_id);
        //$country_code = $user ? ($user->country_code ?? '971') : '';
        $phone = $user ? ($user->phone ?? '') : '';
        //$phone = $country_code . $phone;
        $userName = $user ? trim($user->f_name . ' ' . $user->l_name) : 'Customer';
        $track_url = route('track-order.result', ['order_id' => $orderId, 'phone_number' => $phone]);
        $rating_link = env('APP_URL') . '/account-order-details?id='.$orderId;
        
        $message = '';
        
        if ($status == "pending") {
            
            $message =   'Dear '.$userName.' Thank you for your order,Your order #' . $orderId . ' has been placed successfully. We`ll notify you once it`s confirmed. You can track your order here:'. $track_url;
            
            
        } elseif ($status == "confirmed") {
            
            $message = 'Great news, ' . $userName . '! Your order #' . $orderId . ' has been confirmed. We`ll notify you once it`s out for delivery. Stay tuned! Track here: ' . $track_url;
           
            
        } elseif ($status == "out_for_delivery") {
            
            $message = 'Dear '.$userName.' ,Your order #' . $orderId . ' is on its way, Our delivery partner will reach you soon. Keep your phone handy! Track here: '.$track_url;
            
            Helpers::brand_master_out_for_delivery_email_template($userName, $phone, $user->email, $message, $orderId, $track_url);
            
        } elseif ($status == "delivery_man_canceled") {
            
            $message = 'Dear ' . $userName . ', we regret to inform you that your order #' . $orderId . ' delivery has been cancelled due to [Reason]. We apologize for the inconvenience. For assistance, contact Customer Support Contact 800 NRTC [800 67823]';
            
            Helpers::brand_master_cancelled_by_us_email_template($userName, $phone, $user->email, $message, $orderId, $track_url);
            
        } elseif ($status == "cancelled" || $status == 'canceled') {
            
            $message = 'Dear ' . $userName . ', Your order #'.$orderId.' has been cancelled as per your request, If you need any help, reach out to us at 800 NRTC [800 67823]. Hope to serve you again soon!';
            Helpers::brand_master_cancelled_by_customer_email_template($userName, $phone, $user->email, $message, $orderId, $track_url);
            
        } elseif ($status == "delivered") {
            
            $message = 'Hello '.$userName.', your order #'.$orderId.' has been successfully delivered! We`d love to hear your feedback. Please rate your experience here: '.$rating_link.' Thank you for choosing NRTCFresh.com';
            
            Helpers::brand_master_delivery_completed_email_template($userName, $phone, $user->email, $message, $orderId, $rating_link);
            
        } elseif ($status == "returned") {
            
            $message = 'Your order #' . $orderId . ' has been returned.If you need any help, reach out to us at 800 NRTC [800 67823]. Hope to serve you again soon!';
            
        } elseif ($status == "failed") {
            
            $message = 'We`re sorry, but the delivery for order #' . $orderId . ' has failed. If you need any help, reach out to us at 800 NRTC [800 67823]. Hope to serve you again soon!';
            
        } elseif($status == "refund_to_digital") {
            $message = 'test';
        } elseif($status == "amount_date_update") {
            //order controller
        } else if($status == "refund_to_wallet"){
            
             $message = 'Dear '.$userName.' your request for refund is processed successfully. Thank you for your patience. Hope to serve you soon. ';
             
        } else if($status == "order_place"){
            
             $message = 'Dear '.$userName.' Thank you for your order, ! Your order #' . $orderId . 'has been placed successfully. We`ll notify you once it`s confirmed. Track your order here: ' . $track_url;
             
             Helpers::brand_master_order_place_email_template($userName, $phone, $user->email, $message, $orderId, $track_url);
             
        }else if($status == "sign_up"){
            
             $message = 'Dear '.$userName.' Welcome to the World of NRTC Fresh. We are delighted to have you on board to this exciting journey with our Fresh Offerings. You are now eligible for Special Joining Discount. Please use NRTCNEWAPP20 with first two purchases. Happy Shopping ! ';
             
             Helpers::brand_master_signup_email_template($userName,$phone,$user->email,$message);
             
        }else if($status == "wallet_recharge"){
            
             $message = 'Dear '.$userName.' you have successfully recharged your wallet. Your new wallet balance is AED ' .$wallet_amount;
             
             Helpers::brand_master_wallet_recharged_email_template($userName, $phone, $email, $message, $orderId, $rating_link);
             
        }else if($status == "refund_request"){
            
             $message = 'Dear '.$userName.' we have received your request for refund. Will keep you updated on the status.';
             
             Helpers::brand_master_refund_requested_by_customer_email_template($userName, $phone, $user->email, $message, $orderId, $track_url);
             
        }else if($status == "refund_proceed"){
            
             $message = 'Dear '.$userName.' your request for refund is processed successfully. Thank you for your patience. Hope to serve you soon';
             Helpers::brand_master_refund_processed_to_customer_email_template($userName, $phone, $user->email, $message, $orderId, $track_url);
        }
        
        Helpers::brand_master_sms($phone,$message);
        //Helpers::brand_master_whatspp_otp($phone,$message);
        
        return $message;
    }

    
    
    public static function brand_master_sms($mobileNumber, $message) {
        $payload = [
            "userID"        => "nrtcfresh",
            "password"      => "By8tckQ8",
            "mobileNumber"  => $mobileNumber,
            "message"       => $message ?? "Hello World",
            "senderId"      => "NRTC FRESH",
            "messageType"   => "text",
            "duplicateCheck"=> true,
            "outPut"        => "json",
            "sendMethod"    => "quick",
        ];
    
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => 'https://pranacommerceapi.azurewebsites.net/api/SMS/BrandMasterQuickSMS',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_MAXREDIRS      => 10,
            CURLOPT_TIMEOUT        => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST  => 'POST',
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Content-Type: application/json',
            ],
        ]);
    
        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
        error_log("[" . date('Y-m-d H:i:s') . "] response:  " . json_encode($response) . PHP_EOL, 3, 'nrtc.txt');
        return $error ? ['error' => $error] : json_decode($response, true);
    }
    
    
    public static function brand_master_whatspp_otp($receiver, $otp){
       
        $ch = curl_init();

        // Define the API endpoint and data
        $url = 'https://wabacrmapi.elastic.ae/api/meta/v19.0/571247972744675/messages';
        $data = array(
            "to" => $receiver,
            "recipient_type" => "individual",
            "type" => "template",
            "template" => array(
                "language" => array(
                    "policy" => "deterministic",
                    "code" => "en"
                ),
                "name" => "auth",
                "components" => array(
                    array(
                        "type" => "body",
                        "parameters" => array(
                            array(
                                "type" => "text",
                                "text" => $otp
                            )
                        )
                    ),
                    array(
                        "type" => "button",
                        "sub_type" => "url",
                        "index" => 0,
                        "parameters" => array(
                            array(
                                "type" => "text",
                                "text" => $otp
                            )
                        )
                    )
                )
            )
        );
        
        // Convert data to JSON
        $json_data = json_encode($data);
        
        // Set the request headers
        $headers = array(
            'Authorization: Bearer maGisMf10eUMFa6koZwIfQYofREFTSAw1LYZBQboljygWNBkc5RxWTPH25ro0pMqXVU5ERVJTQ09SRQbOaEgREFTSAUUREFTSASdAPAMtARCZ3txTW09AnnZVU5ERVJTQ09SRQArzBHREFTSAoLQFVU5ERVJTQ09SRQdcdKETl1W2AiEEnA0uQ',
            'Content-Type: application/json'
        );
        
        // Set cURL options
        curl_setopt_array($ch, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $json_data
        ));
        
        // Execute the cURL session and capture the response
        $response = curl_exec($ch);
        
        // Check for errors in cURL request
        if(curl_errno($ch)) {
           // echo 'Error:' . curl_error($ch);
        } else {
            //echo 'Response: ' . $response;
        }
        
        // Close the cURL session
         curl_close($ch);
        return $response;
    }
    
    // public static function update_wallet_balance($user){
    //     $wallet_balances = WALLET_BALANCES;  // Assuming this is an array
    //     $wallet_balance_info = collect($wallet_balances)->firstWhere('email', $user->email);
    //     $dataa='NRTC_WALLET';
    //     $ref_type='add_wallet';
    //     $data=[];
    //     User::where(['id'=>$user->id])->update(['wallet_balance'=>BackEndHelper::currency_to_usd($wallet_balance_info['wallet_balance'])]);
    //     array_push($data,[
    //         'user_id' => $user->id,
    //         'transaction_id' => OrderManager::gen_unique_id(),
    //         'credit' => BackEndHelper::currency_to_usd($wallet_balance_info['wallet_balance']),
    //         'debit' => 0.00,
    //         'admin_bonus' => 0.00,
    //         'balance' => BackEndHelper::currency_to_usd($wallet_balance_info['wallet_balance']),
    //         'transaction_type' => $ref_type,
    //         'reference' => $dataa,
    //         'created_at' => now(),
    //         'updated_at' => now()
    //     ]);
    //   WalletTransaction::insert($data);
    // }
    
   public static function brand_master_wallet_recharged_email_template($userName, $phone, $email, $message, $orderId, $rating_link) {
        // Set wallet balance (replace XXX.XX with actual value if available)
        $walletBalance = 'XXX.XX'; // Optionally make this a parameter
    
        $payload = [
            "WrapperApiKey" => "51beefcdf7c3a58f396d48447f58a88667328b8f",
            "smssenderid" => "NRTC FRESH",
            "smsmobilenumber" => $phone,
            "smstext" => "Dear $userName, you have successfully recharged your wallet. Your new wallet balance is AED $walletBalance.",
            "Toemail" => $email,
            "emailsubject" => "Your Wallet Has Been Recharged - NRTC Fresh",
            "emailtemplateid" => "NRTC",
            "emailtext" => '
                <div style="font-size: 16px; line-height: 1.6; color: #333; font-family: Arial, sans-serif;">
                    <h2 style="text-align: center; color: #4caf50; margin-top: 0;">Wallet Recharged Successfully</h2>
                    <p>Dear <strong>' . htmlspecialchars($userName) . '</strong>,</p>
                    <p>We\'re happy to let you know that your wallet has been successfully recharged.</p>
                    <p><strong>New Wallet Balance:</strong> AED ' . $walletBalance . '</p>
                    <p>Thank you for choosing <strong>NRTC Fresh</strong>! Enjoy a seamless shopping experience using your wallet balance.</p>
                    <p style="margin-top: 30px;">Warm regards,<br />
                    <strong>NRTC Fresh Team</strong></p>
                </div>'
        ];
    
        $curl = curl_init();
    
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://wrap.smshub.live/api/APIWrapper',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Cookie: SERVERNAME=s1'
            ),
        ));
    
        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
    
        // Log API call result
        $logFile = 'walletRechargeLog.txt'; // Or use Laravel's storage_path('logs/walletRechargeLog.txt')
        $timestamp = date('Y-m-d H:i:s');
    
        if ($error) {
            error_log("[$timestamp] cURL Error: $error\n", 3, $logFile);
        } else {
            error_log("[$timestamp] API Response: $response\n", 3, $logFile);
        }
    
        return $response;
    }

    public static function brand_master_refund_processed_to_customer_email_template($userName, $phone, $email, $message, $orderId, $rating_link) {
        $payload = [
            "WrapperApiKey" => "51beefcdf7c3a58f396d48447f58a88667328b8f",
            "smssenderid" => "NRTC FRESH",
            "smsmobilenumber" => $phone,
            "smstext" => "Dear $userName, your request for refund is processed successfully. Thank you for your patience. Hope to serve you soon.",
            "Toemail" => $email,
            "emailsubject" => "Your Refund Has Been Processed - NRTC Fresh",
            "emailtemplateid" => "NRTC",
            "emailtext" => '
                <div style="font-size: 16px; line-height: 1.6; color: #333; font-family: Arial, sans-serif;">
                    <h2 style="text-align: center; color: #4caf50; margin-top: 0;">Refund Processed</h2>
                    <p>Dear <strong>' . htmlspecialchars($userName) . '</strong>,</p>
                    <p>We`re pleased to inform you that your refund request has been processed successfully.</p>
                    <p>Thank you for your patience throughout the process. We truly value your trust and look forward to serving you again soon.</p>
                    <p style="margin-top: 30px;">Warm regards,<br />
                    <strong>NRTC Fresh Team</strong></p>
                </div>'
        ];
    
        $curl = curl_init();
    
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://wrap.smshub.live/api/APIWrapper',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Cookie: SERVERNAME=s1'
            ),
        ));
    
        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
    
        // Log the result
        $logFile = 'refundProcessedLog.txt'; // You can change to storage_path('logs/...')
        $timestamp = date('Y-m-d H:i:s');
    
        if ($error) {
            error_log("[$timestamp] cURL Error: $error\n", 3, $logFile);
        } else {
            error_log("[$timestamp] API Response: $response\n", 3, $logFile);
        }
    
        return $response;
    }

    
    public static function brand_master_refund_requested_by_customer_email_template($userName, $phone, $email, $message, $orderId, $rating_link) {
        $payload = [
            "WrapperApiKey" => "51beefcdf7c3a58f396d48447f58a88667328b8f",
            "smssenderid" => "NRTC FRESH",
            "smsmobilenumber" => $phone,
            "smstext" => "Dear $userName, we have received your request for refund. Will keep you updated on the status.",
            "Toemail" => $email,
            "emailsubject" => "Refund Request Received - NRTC Fresh",
            "emailtemplateid" => "NRTC",
            "emailtext" => '
                <div style="font-size: 16px; line-height: 1.6; color: #333; font-family: Arial, sans-serif;">
                    <h2 style="text-align: center; color: #4caf50; margin-top: 0;">Refund Request Received</h2>
                    <p>Dear <strong>' . htmlspecialchars($userName) . '</strong>,</p>
                    <p>We’ve received your request for a refund regarding your recent order.</p>
                    <p>Our team is currently reviewing your request and we’ll keep you updated on the status as soon as possible.</p>
                    <p>If you have any questions or additional details to share, feel free to contact our support team at <strong>800 NRTC (800 67823)</strong>.</p>
                    <p style="margin-top: 30px;">Thank you for your patience,<br />
                    <strong>NRTC Fresh Team</strong></p>
                </div>'
        ];
    
        $curl = curl_init();
    
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://wrap.smshub.live/api/APIWrapper',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Cookie: SERVERNAME=s1'
            ),
        ));
    
        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
    
        // Logging
        $logFile = 'refundRequestLog.txt';
        $timestamp = date('Y-m-d H:i:s');
    
        if ($error) {
            error_log("[$timestamp] cURL Error: $error\n", 3, $logFile);
        } else {
            error_log("[$timestamp] API Response: $response\n", 3, $logFile);
        }
    
        return $response;
    }

    
    public static function brand_master_delivery_completed_email_template($userName, $phone, $email, $message, $orderId, $rating_link) {
        $payload = [
            "WrapperApiKey" => "51beefcdf7c3a58f396d48447f58a88667328b8f",
            "smssenderid" => "NRTC FRESH",
            "smsmobilenumber" => $phone,
            "smstext" => "Hello $userName, your order #$orderId has been successfully delivered! We`d love to hear your feedback. Please rate your experience here: $rating_link. Thank you for choosing NRTCFresh.com",
            "Toemail" => $email,
            "emailsubject" => "We'd Like Your Feedback on Order",
            "emailtemplateid" => "NRTC",
            "emailtext" => '
                <div style="font-size: 16px; line-height: 1.6; color: #333; font-family: Arial, sans-serif;">
                    <h2 style="text-align: center; color: #4caf50; margin-top: 0;">How Was Your Experience?</h2>
                    <p>Hello <strong>' . htmlspecialchars($userName) . '</strong>,</p>
                    <p>Your order <strong>#' . htmlspecialchars($orderId) . '</strong> has been successfully delivered! We hope everything was fresh and delightful.</p>
                    <p>We`d love to hear your thoughts. Please take a moment to rate your experience:</p>
                    <div style="text-align: center; margin: 20px 0;">
                        <a href="' . htmlspecialchars($rating_link) . '" style="background-color: #4caf50; color: #ffffff; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold;">
                            Rate Your Experience
                        </a>
                    </div>
                    <p>Thank you for choosing <strong>NRTCFresh.com</strong>! We look forward to serving you again.</p>
                    <p style="margin-top: 30px;">Warm regards,<br />
                    <strong>NRTC Fresh Team</strong></p>
                </div>'
        ];
    
        $curl = curl_init();
    
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://wrap.smshub.live/api/APIWrapper',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Cookie: SERVERNAME=s1'
            ),
        ));
    
        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
    
        // Logging
        $logFile = 'orderDeliveryCompletedLog.txt';
        $timestamp = date('Y-m-d H:i:s');
    
        if ($error) {
            error_log("[$timestamp] cURL Error: $error\n", 3, $logFile);
        } else {
            error_log("[$timestamp] API Response: $response\n", 3, $logFile);
        }
    
        return $response;
    }

    
     public static function brand_master_cancelled_by_customer_email_template($userName, $phone, $email, $message, $orderId, $track_url) {
        $payload = [
            "WrapperApiKey" => "51beefcdf7c3a58f396d48447f58a88667328b8f",
            "smssenderid" => "NRTC FRESH",
            "smsmobilenumber" => $phone,
            "smstext" => "Dear $userName, your order #$orderId has been cancelled as per your request. If you need any help, reach out to us at 800 NRTC [800 67823]. Hope to serve you again soon!",
            "Toemail" => $email,
            "emailsubject" => "Order Cancelled - NRTC Fresh",
            "emailtemplateid" => "NRTC",
            "emailtext" => '
                <div style="font-size: 16px; line-height: 1.6; color: #333; font-family: Arial, sans-serif;">
                    <h2 style="text-align: center; color: #f57c00; margin-top: 0;">Cancelled Order by Customer</h2>
                    <p>Dear <strong>' . htmlspecialchars($userName) . '</strong>,</p>
                    <p>Your order <strong>#' . htmlspecialchars($orderId) . '</strong> has been successfully cancelled as per your request.</p>
                    <p>If you need any assistance or have any questions, please feel free to contact our support team:</p>
                    <div style="text-align: center; margin: 20px 0; font-weight: bold;">
                        800 NRTC<br />
                        800 67823
                    </div>
                    <p>We appreciate your trust in NRTC Fresh and look forward to serving you again soon.</p>
                    <p style="margin-top: 30px;">Warm regards,<br />
                    <strong>NRTC Fresh Team</strong></p>
                </div>'
        ];
    
        $curl = curl_init();
    
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://wrap.smshub.live/api/APIWrapper',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Cookie: SERVERNAME=s1'
            ),
        ));
    
        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
    
        // Logging
        $logFile = 'orderCancellationByCustomerLog.txt';
        $timestamp = date('Y-m-d H:i:s');
        if ($error) {
            error_log("[$timestamp] cURL Error: $error\n", 3, $logFile);
        } else {
            error_log("[$timestamp] API Response: $response\n", 3, $logFile);
        }
    
        return $response;
    }

    
    public static function brand_master_cancelled_by_us_email_template($userName, $phone, $email, $message, $orderId, $track_url) {
        $payload = [
            "WrapperApiKey" => "51beefcdf7c3a58f396d48447f58a88667328b8f",
            "smssenderid" => "NRTC FRESH",
            "smsmobilenumber" => $phone,
            "smstext" => "Dear $userName, we regret to inform you that your order #$orderId could not be processed. We apologize for the inconvenience. For assistance, contact Customer Support Contact 800 NRTC [800 67823]",
            "Toemail" => $email,
            "emailsubject" => "Order Cancelled NRTC Fresh",
            "emailtemplateid" => "NRTC",
            "emailtext" => '
                <div style="font-size: 16px; line-height: 1.6; color: #333; font-family: Arial, sans-serif;">
                    <h2 style="text-align: center; color: #e53935; margin-top: 0;">Cancelled Delivery by Us</h2>
                    <p>Dear <strong>' . htmlspecialchars($userName) . '</strong>,</p>
                    <p>We regret to inform you that your order <strong>#' . htmlspecialchars($orderId) . '</strong> could not be processed and has been cancelled.</p>
                    <p>We sincerely apologize for the inconvenience this may have caused.</p>
                    <p>If you need any assistance or further clarification, please reach out to our customer support team:</p>
                    <div style="text-align: center; margin: 20px 0; font-weight: bold;">
                        800 NRTC<br />
                        800 67823
                    </div>
                    <p>Thank you for choosing NRTC Fresh. We hope to serve you better in the future.</p>
                    <p style="margin-top: 30px;">Warm regards,<br />
                    <strong>NRTC Fresh Team</strong></p>
                </div>'
        ];
    
        $curl = curl_init();
    
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://wrap.smshub.live/api/APIWrapper',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Cookie: SERVERNAME=s1'
            ),
        ));
    
        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
    
        // Logging
        $logFile = 'orderCancellationLog.txt';
        $timestamp = date('Y-m-d H:i:s');
        if ($error) {
            error_log("[$timestamp] cURL Error: $error\n", 3, $logFile);
        } else {
            error_log("[$timestamp] API Response: $response\n", 3, $logFile);
        }
    
        return $response;
    }

    
    public static function brand_master_out_for_delivery_email_template($userName, $phone, $email, $message, $orderId, $track_url) {
        $payload = [
            "WrapperApiKey" => "51beefcdf7c3a58f396d48447f58a88667328b8f",
            "smssenderid" => "NRTC FRESH",
            "smsmobilenumber" => $phone,
            "smstext" => "Your order #$orderId is on its way. Our delivery partner will reach you soon. Keep your phone handy! Track here: $track_url",
            "Toemail" => $email,
            "emailsubject" => "Your Order is Out for Delivery!",
            "emailtemplateid" => "NRTC",
            "emailtext" => '
                <div style="font-size: 16px; line-height: 1.6; color: #333; font-family: Arial, sans-serif;">
                    <h2 style="text-align: center; color: #009688; margin-top: 0;">Out for Delivery</h2>
                    <p>Dear <strong>' . htmlspecialchars($userName) . '</strong>,</p>
                    <p>Good news! Your order <strong>#' . htmlspecialchars($orderId) . '</strong> is out for delivery.</p>
                    <p>Our delivery partner will reach you shortly. Please keep your phone handy for any coordination.</p>
                    <p>You can track your order in real-time using the link below:</p>
                    <div style="text-align: center; margin: 20px 0;">
                        <a href="' . htmlspecialchars($track_url) . '" style="background-color: #009688; color: #ffffff; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold;" target="_blank">Track My Order</a>
                    </div>
                    <p>Thank you for shopping with NRTC Fresh. We hope you enjoy your fresh delivery!</p>
                    <p style="margin-top: 30px;">Warm regards,<br />
                    <strong>NRTC Fresh Team</strong></p>
                </div>'
        ];
    
        $curl = curl_init();
    
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://wrap.smshub.live/api/APIWrapper',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Cookie: SERVERNAME=s1'
            ),
        ));
    
        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
    
        // Logging
        $logFile = 'orderDeliveryLog.txt';
        $timestamp = date('Y-m-d H:i:s');
        if ($error) {
            error_log("[$timestamp] cURL Error: $error\n", 3, $logFile);
        } else {
            error_log("[$timestamp] API Response: $response\n", 3, $logFile);
        }
    
        return $response;
    }

    
    public static function brand_master_order_place_email_template($userName, $phone, $email, $message, $orderId, $track_url) {
        $payload = [
            "WrapperApiKey" => "51beefcdf7c3a58f396d48447f58a88667328b8f",
            "smssenderid" => "NRTC FRESH",
            "smsmobilenumber" => $phone,
            "smstext" => "Dear $userName, Thank you for your order. Your order #$orderId has been placed successfully. We`ll notify you once it`s confirmed. You can track your order here: $track_url",
            "Toemail" => $email,
            "emailsubject" => "Your NRTC Fresh Order Has Been Placed!",
            "emailtemplateid" => "NRTC",
            "emailtext" => '
                <div style="font-size: 16px; line-height: 1.6; color: #333; font-family: Arial, sans-serif;">
                    <h2 style="text-align: center; color: #009688; margin-top: 0;">Order Placed</h2>
                    <p>Dear <strong>' . htmlspecialchars($userName) . '</strong>,</p>
                    <p>Thank you for your order!</p>
                    <p>Your order <strong>#' . htmlspecialchars($orderId) . '</strong> has been placed successfully. We`ll notify you as soon as it`s confirmed and on its way.</p>
                    <p>You can track your order status at any time by clicking the button below:</p>
                    <div style="text-align: center; margin: 20px 0;">
                        <a href="' . htmlspecialchars($track_url) . '" style="background-color: #009688; color: #ffffff; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold;" target="_blank">Track My Order</a>
                    </div>
                    <p>Thank you for choosing NRTC Fresh. We hope you enjoy your order!</p>
                    <p style="margin-top: 30px;">Warm regards,<br />
                    <strong>NRTC Fresh Team</strong></p>
                </div>'
        ];
    
        $curl = curl_init();
    
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://wrap.smshub.live/api/APIWrapper',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Cookie: SERVERNAME=s1'
            ),
        ));
    
        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
    
        // Log response or error
        $logFile = 'orderPlaceLog.txt';
        $timestamp = date('Y-m-d H:i:s');
        if ($error) {
            error_log("[$timestamp] cURL Error: $error\n", 3, $logFile);
        } else {
            error_log("[$timestamp] API Response: $response\n", 3, $logFile);
        }
    
        return $response;
    }

    
    public static function brand_master_signup_email_template($userName, $phone, $email, $message) {
        $emailText = '<div style="font-size: 16px; line-height: 1.6; color: #333; font-family: Arial, sans-serif;">
    <h2 style="text-align: center; color: #009688; margin-top: 0;">Welcome to NRTC Fresh</h2>
    
    <p>Dear <strong>' . htmlspecialchars($userName) . '</strong>,</p>
    
    <p>Welcome to the world of <strong>NRTC Fresh</strong>! We are delighted to have you on board and excited to accompany you on a journey filled with the freshest offerings in town.</p>
    
    <p>You are now eligible for an exclusive <strong>Special Joining Discount</strong>.</p>
    
    <p style="background-color: #e0f2f1; padding: 10px 15px; border-left: 4px solid #009688; font-size: 16px;">
    Use code <strong style="color: #00796b;">NRTCNEWAPP20</strong> on your <strong>first two purchases</strong>.
    </p>
    
    <p>Happy Shopping!</p>
    
    <p style="margin-top: 30px;">Warm regards,<br />
    <strong>NRTC Fresh Team</strong></p>
    </div>';
    
        $payload = [
            "WrapperApiKey" => "51beefcdf7c3a58f396d48447f58a88667328b8f",
            "smssenderid" => "NRTC FRESH",
            "smsmobilenumber" => $phone,
            "smstext" => "Dear $userName, Welcome to the World of NRTC Fresh. We are delighted to have you on board. You are now eligible for Special Joining Discount. Use code NRTCNEWAPP20 with your first two purchases. Happy Shopping!",
            "Toemail" => $email,
            "emailsubject" => "Welcome to NRTC Fresh – Enjoy Your Special Discount!",
            "emailtemplateid" => "NRTC",
            "emailtext" => $emailText
        ];
    
        $curl = curl_init();
    
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://wrap.smshub.live/api/APIWrapper',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Cookie: SERVERNAME=s1'
            ],
        ]);
    
        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
    
        // Logging
        $logFile = storage_path('logs/signup_email_log.txt');
        $timestamp = date('Y-m-d H:i:s');
    
        if ($error) {
            error_log("[$timestamp] cURL Error: $error" . PHP_EOL, 3, $logFile);
        } else {
            error_log("[$timestamp] Payload: " . json_encode($payload) . PHP_EOL, 3, $logFile);
            error_log("[$timestamp] API Response: $response" . PHP_EOL, 3, $logFile);
        }
    
        return $response;
    }

    
    public static function update_wallet_balance($user)
    {
        try {
            error_log("[" . date('Y-m-d H:i:s') . "] Starting wallet update for user: " . json_encode($user) . PHP_EOL, 3, 'signUpLog.txt');
    
            // Check if WALLET_BALANCES is defined and is an array
            if (!defined('WALLET_BALANCES') || !is_array(WALLET_BALANCES)) {
                \Log::error('WALLET_BALANCES is not defined or is not an array.');
                return;
            }
    
            $wallet_balances = WALLET_BALANCES;
    
            // Find the wallet balance info for the user
            $wallet_balance_info = collect($wallet_balances)->firstWhere('email', $user->email);
    
            if (!$wallet_balance_info || !isset($wallet_balance_info['wallet_balance'])) {
                \Log::error("Wallet balance not found for user: {$user->email}");
                error_log("[" . date('Y-m-d H:i:s') . "] Wallet balance not found for user: " . json_encode($user) . PHP_EOL, 3, 'signUpLog.txt');
                return;
            }
    
            // Convert to USD
            $wallet_balance_usd = BackEndHelper::currency_to_usd($wallet_balance_info['wallet_balance']);
    
            error_log("[" . date('Y-m-d H:i:s') . "] Converted wallet balance (USD): " . json_encode($wallet_balance_usd) . PHP_EOL, 3, 'signUpLog.txt');
    
            // Update user wallet balance in DB
            User::where('id', $user->id)->update(['wallet_balance' => $wallet_balance_usd]);
    
            // Prepare transaction data
            $transactionData = [
                'user_id' => $user->id,
                'transaction_id' => OrderManager::gen_unique_id(),
                'credit' => $wallet_balance_usd,
                'debit' => 0.00,
                'admin_bonus' => 0.00,
                'balance' => $wallet_balance_usd,
                'transaction_type' => 'add_wallet',
                'reference' => 'NRTC_WALLET',
                'created_at' => now(),
                'updated_at' => now(),
            ];
    
            error_log("[" . date('Y-m-d H:i:s') . "] Transaction data before insert: " . json_encode($transactionData) . PHP_EOL, 3, 'signUpLog.txt');
    
            // Insert transaction record
            WalletTransaction::create($transactionData);
    
            error_log("[" . date('Y-m-d H:i:s') . "] Transaction record created successfully." . PHP_EOL, 3, 'signUpLog.txt');
            \Log::info("Wallet balance updated successfully for user: {$user->email}");
            
        } catch (\Exception $e) {
            \Log::error("Exception in update_wallet_balance: " . $e->getMessage());
            error_log("[" . date('Y-m-d H:i:s') . "] Exception: " . $e->getMessage() . PHP_EOL, 3, 'signUpLog.txt');
        }
    }


    
    public static function calculateDistance($lat1, $lon1, $lat2, $lon2) {
        $earthRadius = 6371; // Radius of the Earth in km
    
        $lat1 = deg2rad($lat1);
        $lon1 = deg2rad($lon1);
        $lat2 = deg2rad($lat2);
        $lon2 = deg2rad($lon2);
    
        $dLat = $lat2 - $lat1;
        $dLon = $lon2 - $lon1;
    
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos($lat1) * cos($lat2) *
             sin($dLon / 2) * sin($dLon / 2);
    
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    
        $distance = $earthRadius * $c; // Distance in km
        return round($distance, 2); // Rounding to 2 decimal places
    }
   

}


if (!function_exists('currency_symbol')) {
    function currency_symbol()
    {
        Helpers::currency_load();
        if (\session()->has('currency_symbol')) {
            $symbol = \session('currency_symbol');
        } else {
            $system_default_currency_info = \session('system_default_currency_info');
            $symbol = $system_default_currency_info->symbol;
        }
        return $symbol;
    }
}
//formats currency
if (!function_exists('format_price')) {
    function format_price($price)
    {
        return number_format($price, 2) . currency_symbol();
    }
}

function translate($key)
{
    $local = Helpers::default_lang();
    App::setLocale($local);

    try {
        $lang_array = include(base_path('resources/lang/' . $local . '/messages.php'));
        $processed_key = ucfirst(str_replace('_', ' ', Helpers::remove_invalid_charcaters($key)));
        $key = Helpers::remove_invalid_charcaters($key);
        if (!array_key_exists($key, $lang_array)) {
            $lang_array[$key] = $processed_key;
            $str = "<?php return " . var_export($lang_array, true) . ";";
            file_put_contents(base_path('resources/lang/' . $local . '/messages.php'), $str);
            $result = $processed_key;
        } else {
            $result = __('messages.' . $key);
        }
    } catch (\Exception $exception) {
        $result = __('messages.' . $key);
    }

    return $result;
}

function auto_translator($q, $sl, $tl)
{
    $res = file_get_contents("https://translate.googleapis.com/translate_a/single?client=gtx&ie=UTF-8&oe=UTF-8&dt=bd&dt=ex&dt=ld&dt=md&dt=qca&dt=rw&dt=rm&dt=ss&dt=t&dt=at&sl=" . $sl . "&tl=" . $tl . "&hl=hl&q=" . urlencode($q), $_SERVER['DOCUMENT_ROOT'] . "/transes.html");
    $res = json_decode($res);
    return str_replace('_',' ',$res[0][0][0]);
}

function getLanguageCode(string $country_code): string
{
    $locales = array('af-ZA',
        'am-ET',
        'ar-AE',
        'ar-BH',
        'ar-DZ',
        'ar-EG',
        'ar-IQ',
        'ar-JO',
        'ar-KW',
        'ar-LB',
        'ar-LY',
        'ar-MA',
        'ar-OM',
        'ar-QA',
        'ar-SA',
        'ar-SY',
        'ar-TN',
        'ar-YE',
        'az-Cyrl-AZ',
        'az-Latn-AZ',
        'be-BY',
        'bg-BG',
        'bn-BD',
        'bs-Cyrl-BA',
        'bs-Latn-BA',
        'cs-CZ',
        'da-DK',
        'de-AT',
        'de-CH',
        'de-DE',
        'de-LI',
        'de-LU',
        'dv-MV',
        'el-GR',
        'en-AU',
        'en-BZ',
        'en-CA',
        'en-GB',
        'en-IE',
        'en-JM',
        'en-MY',
        'en-NZ',
        'en-SG',
        'en-TT',
        'en-US',
        'en-ZA',
        'en-ZW',
        'es-AR',
        'es-BO',
        'es-CL',
        'es-CO',
        'es-CR',
        'es-DO',
        'es-EC',
        'es-ES',
        'es-GT',
        'es-HN',
        'es-MX',
        'es-NI',
        'es-PA',
        'es-PE',
        'es-PR',
        'es-PY',
        'es-SV',
        'es-US',
        'es-UY',
        'es-VE',
        'et-EE',
        'fa-IR',
        'fi-FI',
        'fil-PH',
        'fo-FO',
        'fr-BE',
        'fr-CA',
        'fr-CH',
        'fr-FR',
        'fr-LU',
        'fr-MC',
        'he-IL',
        'hi-IN',
        'hr-BA',
        'hr-HR',
        'hu-HU',
        'hy-AM',
        'id-ID',
        'ig-NG',
        'is-IS',
        'it-CH',
        'it-IT',
        'ja-JP',
        'ka-GE',
        'kk-KZ',
        'kl-GL',
        'km-KH',
        'ko-KR',
        'ky-KG',
        'lb-LU',
        'lo-LA',
        'lt-LT',
        'lv-LV',
        'mi-NZ',
        'mk-MK',
        'mn-MN',
        'ms-BN',
        'ms-MY',
        'mt-MT',
        'nb-NO',
        'ne-NP',
        'nl-BE',
        'nl-NL',
        'pl-PL',
        'prs-AF',
        'ps-AF',
        'pt-BR',
        'pt-PT',
        'ro-RO',
        'ru-RU',
        'rw-RW',
        'sv-SE',
        'si-LK',
        'sk-SK',
        'sl-SI',
        'sq-AL',
        'sr-Cyrl-BA',
        'sr-Cyrl-CS',
        'sr-Cyrl-ME',
        'sr-Cyrl-RS',
        'sr-Latn-BA',
        'sr-Latn-CS',
        'sr-Latn-ME',
        'sr-Latn-RS',
        'sw-KE',
        'tg-Cyrl-TJ',
        'th-TH',
        'tk-TM',
        'tr-TR',
        'uk-UA',
        'ur-PK',
        'uz-Cyrl-UZ',
        'uz-Latn-UZ',
        'vi-VN',
        'wo-SN',
        'yo-NG',
        'zh-CN',
        'zh-HK',
        'zh-MO',
        'zh-SG',
        'zh-TW');

    foreach ($locales as $locale) {
        $locale_region = explode('-',$locale);
        if (strtoupper($country_code) == $locale_region[1]) {
            return $locale_region[0];
        }
    }

    return "en";
}

function hex2rgb( $colour ) {
    if ( $colour[0] == '#' ) {
        $colour = substr( $colour, 1 );
    }
    if ( strlen( $colour ) == 6 ) {
        list( $r, $g, $b ) = array( $colour[0] . $colour[1], $colour[2] . $colour[3], $colour[4] . $colour[5] );
    } elseif ( strlen( $colour ) == 3 ) {
        list( $r, $g, $b ) = array( $colour[0] . $colour[0], $colour[1] . $colour[1], $colour[2] . $colour[2] );
    } else {
        return false;
    }
    $r = hexdec( $r );
    $g = hexdec( $g );
    $b = hexdec( $b );
    return array( 'red' => $r, 'green' => $g, 'blue' => $b );
}

if(!function_exists('customer_info')) {
    function customer_info()
    {
        return User::where('id', auth('customer')->id())->first();

    }
}

if(!function_exists('order_status_history')) {
    function order_status_history($order_id, $status)
    {
        return OrderStatusHistory::where(['order_id' => $order_id, 'status' => $status])->latest()->pluck('created_at')->first();
    }
}

if(!function_exists('get_shop_name')) {
    function get_shop_name($seller_id){
        return Shop::where(['seller_id'=>$seller_id])->first()->name;
    }
}

if(!function_exists('hex_to_rgb')) {
    function hex_to_rgb($hex) {
        $result = preg_match('/^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i', $hex, $matches);
        $data = $result ? hexdec($matches[1]).', '.hexdec($matches[2]).', '.hexdec($matches[3]) : null;

        return $data;
    }
}
if(!function_exists('get_color_name')) {
    function get_color_name($code){
        return Color::where(['code'=>$code])->first()->name;
    }
}

if (!function_exists('cdn_asset')) {
    function cdn_asset($path, $secure = null)
    {
        return env('CDN_URL') . '/' . ltrim($path, '/');
    }
}




