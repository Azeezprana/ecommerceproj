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
use Google\Client as Google_Client;
use Illuminate\Support\Facades\Http as NewHTTP;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Model\Banner;
use App\Model\WalletTransaction;
use App\CPU\OrderManager;
use App\CPU\BackEndHelper;
use App\Model\Product;
use App\Model\BranchWiseRole;
use App\Model\NotifyMe;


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
        $brand_master = Helpers::get_business_settings('brand_master') ?? 0;
         if($brand_master == 0){
             return 0;
         }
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
    
    
    // public static function sendBrandMasterWhatsappTemplate($type, $mobileNumber, $customerName)
    // {
    //     if ($type == 'sign_up') {
    //         $url = 'https://wabacrmapi.elastic.ae/api/meta/v19.0/571247972744675/messages';
    
    //         $payload = [
    //             "to" => $mobileNumber, // Use passed-in WhatsApp number
    //             "recipient_type" => "individual",
    //             "type" => "template",
    //             "template" => [
    //                 "language" => [
    //                     "policy" => "deterministic",
    //                     "code" => "en"
    //                 ],
    //                 "name" => "signup",
    //                 "components" => [
    //                     [
    //                         "type" => "body",
    //                         "parameters" => [
    //                             [
    //                                 "type" => "text",
    //                                 "text" => $customerName
    //                             ]
    //                         ]
    //                     ]
    //                 ]
    //             ]
    //         ];
    
    //         $headers = [
    //             'Content-Type: application/json',
    //             'Authorization: Bearer YOUR_ACCESS_TOKEN_HERE' // Replace this
    //         ];
    
    //         $ch = curl_init($url);
    //         curl_setopt($ch, CURLOPT_POST, true);
    //         curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    //         curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    //         curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    
    //         $response = curl_exec($ch);
    
    //         $logMessage = "[" . date('Y-m-d H:i:s') . "] WhatsApp Template Response: ";
    //         if (curl_errno($ch)) {
    //             $logMessage .= 'Request Error: ' . curl_error($ch);
    //         } else {
    //             $logMessage .= $response;
    //         }
    
    //         error_log($logMessage . PHP_EOL, 3, 'notificationLog.txt');
    //         curl_close($ch);
    
    //         return $response;
    //     } else {
    //         $logMessage = "[" . date('Y-m-d H:i:s') . "] Invalid type passed to WhatsApp Template Sender: " . $type;
    //         error_log($logMessage . PHP_EOL, 3, 'notificationLog.txt');
    //         return 'Invalid type';
    //     }
    // }
    
    public static function sendBrandMasterWhatsappTemplate($type, $mobileNumber, $customerName, $orderId, $amount,$customer_id=null)
    {
        if ($type == 'sign_up') {
            $url = 'https://wabacrmapi.elastic.ae/api/meta/v19.0/571247972744675/messages';
    
            $payload = [
                "to" => $mobileNumber, // Use passed-in WhatsApp number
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
                'Content-Type: application/json',
                'Authorization: Bearer maGisMf10eUMFa6klZt4oCuSREFTSAktOnrEA5FVU5ERVJTQ09SRQZgkTNGRL72NyiSinUPTlUegbaa6DRCnH2s6k1MrH4a4ylsqcAooG1auFEZsOAAGV0uKKz64BS3qJoceapREFTSAw2T0iwTuPfVH8w6mBuWPkRQ1aIUqIBlcwjeODW5X8PADV6KE96J76M301AhMRpAma6w8z9MREFTSAqvy9IkYwgyUF9sXMrzz' // Replace this
            ];
    
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    
            $response = curl_exec($ch);
    
            $logMessage = "[" . date('Y-m-d H:i:s') . "] WhatsApp Template Response: ";
            if (curl_errno($ch)) {
                $logMessage .= 'Request Error: ' . curl_error($ch);
            } else {
                $logMessage .= $response;
            }
    
            error_log($logMessage . PHP_EOL, 3, 'notificationLog.txt');
            curl_close($ch);
    
            return $response;
        } else if($type == 'order_place'){
            $url = 'https://wabacrmapi.elastic.ae/api/meta/v19.0/571247972744675/messages';

            $payload = [
                "to" => $mobileNumber, // Example: "971526478393"
                "recipient_type" => "individual",
                "type" => "template",
                "template" => [
                    "language" => [
                        "policy" => "deterministic",
                        "code" => "en"
                    ],
                    "name" => "order_placed_",
                    "components" => [
                        [
                            "type" => "body",
                            "parameters" => [
                                [
                                    "type" => "text",
                                    "text" => $customerName
                                ],
                                [
                                    "type" => "text",
                                    "text" => $orderId
                                ]
                            ]
                        ],
                        [
                            "type" => "button",
                            "sub_type" => "url",
                            "index" => 0,
                            "parameters" => [
                                [
                                    "type" => "text",
                                    "text" => "track-order/result?order_id=$orderId"
                                ]
                            ]
                        ]
                    ]
                ]
            ];
        
            $headers = [
                'Content-Type: application/json',
                'Authorization: Bearer maGisMf10eUMFa6kWpDGYUvREFTSA5uxKWU3cjVWVDHSMw75eN4CpkTdKiUrj0gx5tya71EPK6vhZsMEFLaPNubnRNd0ASLkruo3pgJfEBX0wKBM9pvCerbJzXwu150wugwFv3aODHjvLxe2WOZy5VU5ERVJTQ09SRQ3AVU5ERVJTQ09SRQ9M2eaekZEvoazUWNli3nhVU5ERVJTQ09SRQAjPZtQIgdH2OWdtiKF8JkLTUREFTSADmngqOg00Zq47uhVJt5SREFTSAd2iiVU5ERVJTQ09SRQwFeWTyMXA' // Replace with actual token
            ];
        
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        
            $response = curl_exec($ch);
        
            $logMessage = "[" . date('Y-m-d H:i:s') . "] WhatsApp Order Template Response: ";
            if (curl_errno($ch)) {
                $logMessage .= 'Request Error: ' . curl_error($ch);
            } else {
                $logMessage .= $response;
            }
        
            error_log($logMessage . PHP_EOL, 3, 'notificationLog.txt');
            curl_close($ch);
        
            return $response;
        } else if($type == 'Confirmed'){
            $url = 'https://wabacrmapi.elastic.ae/api/meta/v19.0/571247972744675/messages';

            $payload = [
                "to" => $mobileNumber, // Example: "971526478393"
                "recipient_type" => "individual",
                "type" => "template",
                "template" => [
                    "language" => [
                        "policy" => "deterministic",
                        "code" => "en_GB"
                    ],
                    "name" => "order_confirmed",
                    "components" => [
                        [
                            "type" => "body",
                            "parameters" => [
                                [
                                    "type" => "text",
                                    "text" => $customerName
                                ],
                                [
                                    "type" => "text",
                                    "text" => $orderId
                                ]
                            ]
                        ],
                        [
                            "type" => "button",
                            "sub_type" => "url",
                            "index" => 0,
                            "parameters" => [
                                [
                                    "type" => "text",
                                    "text" => "track-order/result?order_id=$orderId"
                                ]
                            ]
                        ]
                    ]
                ]
            ];
        
            $headers = [
                'Content-Type: application/json',
                'Authorization: Bearer maGisMf10eUMFa6k9K3hIzKwdObFxRjVU5ERVJTQ09SRQb0Qu23XPRwmREFTSAGYncldFIZVkEU26DIvMpGwk6YBO4wYqsWdx5MOwBpeB61eo3WREFTSAd9NRWTPtZH81VU5ERVJTQ09SRQ1CK6pyEJ5F3oQeirlx8eIg7RStHREFTSANW2yL2KYCOzz34REFTSA2nkZhcmgLdasQARtCW2qF1GX4sU2PK8CkPN78ywjJw1mI39QHhDET3dCjVToi5lx27JLfQ9ta98eZuMA'
            ];
        
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        
            $response = curl_exec($ch);
        
            $logMessage = "[" . date('Y-m-d H:i:s') . "] WhatsApp Order Confirmed Response: ";
            if (curl_errno($ch)) {
                $logMessage .= 'Request Error: ' . curl_error($ch);
            } else {
                $logMessage .= $response;
            }
        
            error_log($logMessage . PHP_EOL, 3, 'notificationLog.txt');
            curl_close($ch);
        
            return $response;
        } else if($type == 'out_for_delivery'){
            $url = 'https://wabacrmapi.elastic.ae/api/meta/v19.0/571247972744675/messages';

            $payload = [
                "to" => $mobileNumber, // Example: "971526478393"
                "recipient_type" => "individual",
                "type" => "template",
                "template" => [
                    "language" => [
                        "policy" => "deterministic",
                        "code" => "en"
                    ],
                    "name" => "out_for_delivery",
                    "components" => [
                        [
                            "type" => "body",
                            "parameters" => [
                                [
                                    "type" => "text",
                                    "text" => $orderId
                                ]
                            ]
                        ],
                        [
                            "type" => "button",
                            "sub_type" => "url",
                            "index" => 0,
                            "parameters" => [
                                [
                                    "type" => "text",
                                    "text" => "track-order/result?order_id=$orderId"
                                ]
                            ]
                        ]
                    ]
                ]
            ];
        
            $headers = [
                'Content-Type: application/json',
                'Authorization: Bearer maGisMf10eUMFa6knW5jaGOFeFEDOa8zOP3Pj0hB6VkqwJHhREFTSA0OZd5rdDqQvPdwZkZuJrwNcXqfgt3zP7ggf0FB4E8UVItf6Umt1CAl6aDADSuKlgFgIzIcDPpWWuREFTSAclza94Sfs4eMQGeue5rXIaDw1Nzlxjwy7PiiAVNdKYtEHhA6i25A1A2KuTdsQ1hUvuMVU5ERVJTQ09SRQlJaY0IKaiwBOb0sSTvCxIYktFikREFTSAB6cPdZ5g'
            ];
        
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        
            $response = curl_exec($ch);
        
            // Optional logging
            $logMessage = "[" . date('Y-m-d H:i:s') . "] Out for Delivery Response: ";
            $logMessage .= curl_errno($ch) ? 'Error: ' . curl_error($ch) : $response;
            error_log($logMessage . PHP_EOL, 3, 'whatsapp_delivery_log.txt');
        
            curl_close($ch);
        
            return $response;
        } else if($type == 'order_cancelled_by_us'){
            $url = 'https://wabacrmapi.elastic.ae/api/meta/v19.0/571247972744675/messages';

            $payload = [
                "to" => $mobileNumber, // Example: "971526478393"
                "recipient_type" => "individual",
                "type" => "template",
                "template" => [
                    "language" => [
                        "policy" => "deterministic",
                        "code" => "en"
                    ],
                    "name" => "order_cancelled_by_us",
                    "components" => [
                        [
                            "type" => "body",
                            "parameters" => [
                                [
                                    "type" => "text",
                                    "text" => $customerName
                                ],
                                [
                                    "type" => "text",
                                    "text" => $orderId
                                ]
                            ]
                        ]
                    ]
                ]
            ];
        
            $headers = [
                'Content-Type: application/json',
                'Authorization: Bearer maGisMf10eUMFa6kvmaNmUURl4rl0PsuYkREFTSAmjuwhEQnKo7yREFTSAhzLA571fUp6ET9hI120VU5ERVJTQ09SRQDVREFTSArznM35IdLQvkvREFTSAhxg9BqMJq6xl3rs036Zp9TWLGMVMxJqvNLAo0K8kdUGRHrcjgKKzQsdABnbAqQoREFTSAcbQ3BVvdK7bbLkKEEvccO0deOMVKeQkI8uMy40DREFTSAaxzCONLYKpp1ygkpWxLw4U0n7qKYhtwfp4nEasUEw'
            ];
        
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        
            $response = curl_exec($ch);
        
            // Optional: error logging
            if (curl_errno($ch)) {
                error_log("WhatsApp Cancelled Message Error: " . curl_error($ch));
            }
        
            curl_close($ch);
        
            return $response;
        } else if($type == 'cancelled_by_customer'){
            $url = 'https://wabacrmapi.elastic.ae/api/meta/v19.0/571247972744675/messages';

            $payload = [
                "to" => $mobileNumber, // e.g., "971526478393"
                "recipient_type" => "individual",
                "type" => "template",
                "template" => [
                    "language" => [
                        "policy" => "deterministic",
                        "code" => "en"
                    ],
                    "name" => "cancelled_by_customer",
                    "components" => [
                        [
                            "type" => "body",
                            "parameters" => [
                                [
                                    "type" => "text",
                                    "text" => $customerName
                                ],
                                [
                                    "type" => "text",
                                    "text" => $orderId
                                ]
                            ]
                        ]
                    ]
                ]
            ];
        
            $headers = [
                'Content-Type: application/json',
                'Authorization: Bearer maGisMf10eUMFa6kL1uhEWlAPu1VU5ERVJTQ09SRQK9BCmo5n5anyomuokZlUlJJ2Cp2k73X2lo2Y9THSUsFA3lREFTSAjyPMjsI20REFTSAqIEZfRHKkdZcQIUjZb3VU5ERVJTQ09SRQ9REFTSAIQLP8lTwT4FjZcREFTSAohOXqlEIjIREFTSABFW0IlutDDC6nJazgM1Fy0lXVU5ERVJTQ09SRQIchTbVIb3DZiSVU5ERVJTQ09SRQGwmJn36qmZ9b0RsxFlBRhxyS860XQvt04eB1rxbb0e8ZHhaZuWefCgTGDQ'
            ];
        
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        
            $response = curl_exec($ch);
        
            // Optional: Handle errors
            if (curl_errno($ch)) {
                error_log("WhatsApp API Error: " . curl_error($ch));
            }
        
            curl_close($ch);
        
            return $response;
        } else if($type == 'refund_request_received'){
            $url = 'https://wabacrmapi.elastic.ae/api/meta/v19.0/571247972744675/messages';

            $payload = [
                "to" => $mobileNumber, // e.g., "971526478393"
                "recipient_type" => "individual",
                "type" => "template",
                "template" => [
                    "language" => [
                        "policy" => "deterministic",
                        "code" => "en"
                    ],
                    "name" => "refund_request_received",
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
                'Content-Type: application/json',
                'Authorization: Bearer maGisMf10eUMFa6k5tCHmQW8symJSyBuy7XX1nfg5yllMsWIuYnB3dgS8yNOftDCPNiREFTSAz0G9nqeXULcLz8KRU97w5ur73JeDGuREFTSA2W9CTOYow0SEaeXY2CNeTNPVJjUREFTSArwdr1YgejxZMWhSiQkmkkIYjfbZPwX4rD2ZweL0gySbXprPbN7hm90Zkp2UYd4AmJhF6dUngOZ8TTABK0publxkV5MVU5ERVJTQ09SRQhH30PYg3XwPg'
            ];
        
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        
            $response = curl_exec($ch);
        
            // Error handling (optional)
            if (curl_errno($ch)) {
                error_log("WhatsApp API Error: " . curl_error($ch));
            }
        
            curl_close($ch);
        
            return $response;
            
        } else if($type == 'refund_processed'){
            $url = 'https://wabacrmapi.elastic.ae/api/meta/v19.0/571247972744675/messages';

            $payload = [
                "to" => $mobileNumber, // Example: "971526478393"
                "recipient_type" => "individual",
                "type" => "template",
                "template" => [
                    "language" => [
                        "policy" => "deterministic",
                        "code" => "en"
                    ],
                    "name" => "refund_processed",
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
                'Content-Type: application/json',
                'Authorization: Bearer maGisMf10eUMFa6k39LPk9jqtzuIDsgNxoOywyLnyPxHEGREFTSAMVCx8B54z0iGzly4LHLvDIb7WIYVMjPREFTSANr2REFTSADSIriqQgCoKXhW8JoHHmajSCuZuZoi5uhrKddKREFTSA7DNrhKZMIlyhyVSji0llSM6T8QNCjc02r0Eqoc4Zw5F3hYLVtTlxdU8UB4tb0X2R1NtXtwWklvrlmGjrqOtsREFTSAZIiTiRqW4mIr7XKd7kQFpdA'
            ];
        
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        
            $response = curl_exec($ch);
        
            // Optional: log any errors
            if (curl_errno($ch)) {
                error_log('WhatsApp API Error: ' . curl_error($ch));
            }
        
            curl_close($ch);
        
            return $response;
            
        } else if($type == 'wallet_recharge'){
            $url = 'https://wabacrmapi.elastic.ae/api/meta/v19.0/571247972744675/messages';

            $payload = [
                "to" => $mobileNumber, // Example: "971526478393"
                "recipient_type" => "individual",
                "type" => "template",
                "template" => [
                    "language" => [
                        "policy" => "deterministic",
                        "code" => "en"
                    ],
                    "name" => "wallet_recharge",
                    "components" => [
                        [
                            "type" => "body",
                            "parameters" => [
                                [
                                    "type" => "text",
                                    "text" => $customerName
                                ],
                                [
                                    "type" => "text",
                                    "text" => $amount // Example: "250.00"
                                ]
                            ]
                        ]
                    ]
                ]
            ];
        
            $headers = [
                'Content-Type: application/json',
                'Authorization: Bearer maGisMf10eUMFa6kMW9RmI9pVVU5ERVJTQ09SRQ3qmaPZkjxmncjtkDdD5lCU11WeXSkuH0FRVMLnOEaFMIXP2D5DuqOP28QEHYWbbpdpDSAu0UTrLZrcFOVE64bb8uPvQ39VJPj5s57P6VtdAllYPoqZsD8Vf6LfBfUM1dEJYkcwYURS9arGhipV3GVU5ERVJTQ09SRQF0J1o3DDNREFTSAX7iiht2xAcdjh3QekdJCBe3tJt2MWQFLPVU5ERVJTQ09SRQN4P2Pl0pSbA'
            ];
        
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        
            $response = curl_exec($ch);
        
            // Log error if any
            if (curl_errno($ch)) {
                error_log('WhatsApp API Error: ' . curl_error($ch));
            }
        
            curl_close($ch);
        
            return $response;
            
        } else if($type == 'delivered'){
            $url = 'https://wabacrmapi.elastic.ae/api/meta/v19.0/571247972744675/messages';
            $token = 'maGisMf10eUMFa6kQtwV1ohuSuVU5ERVJTQ09SRQAbCZD7CKMxkP8e2RC5QYv88Fmpg8HcQHjSYqvVD253EALQYkjEYmREFTSAcXREFTSAVH8c9KRGLujOjQSEdksAPDREFTSAVIhxYfIszsv8REFTSAzQvmvlgIYVTGhccSjmY3sxjoDNEE6Ap3Y29jm6LlAzUof31R3kNX5gBuBmgf2cTRJZ0bJcLIsL7Lo2r0xmqtdcCDV';
            
            $data = [
                "to" => $mobileNumber,
                "recipient_type" => "individual",
                "type" => "template",
                "template" => [
                    "language" => [
                        "policy" => "deterministic",
                        "code" => "en"
                    ],
                    "name" => "order_feedback",
                    "components" => [
                        [
                            "type" => "body",
                            "parameters" => [
                                [
                                    "type" => "text",
                                    "text" => $customerName
                                ],
                                [
                                    "type" => "text",
                                    "text" => $orderId
                                ]
                            ]
                        ],
                        [
                            "type" => "button",
                            "sub_type" => "url",
                            "index" => 0,
                            "parameters" => [
                                [
                                    "type" => "text",
                                    "text" => "rate-order?order_id=" . $orderId . "&customer_id=" . $customer_id . rand(1000, 9999)
                                ]
                            ]
                        ]
                    ]
                ]
            ];
            
            $ch = curl_init($url);
            
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $token
            ]);
            
            $response = curl_exec($ch);
            
            if (curl_errno($ch)) {
                error_log('WhatsApp API Error: ' . curl_error($ch));
            } else {
                
            }
            
            curl_close($ch);
            return $response;
        }else {
            $logMessage = "[" . date('Y-m-d H:i:s') . "] Invalid type passed to WhatsApp Template Sender: " . $type;
            error_log($logMessage . PHP_EOL, 3, 'notificationLog.txt');
            return 'Invalid type';
        }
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
            $data = Helpers::get_business_settings('language')  ?? [];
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

    // public static function set_data_format($data)
    // {
    //     $colors = is_array($data['colors']) ? $data['colors'] : json_decode($data['colors']);
    //     $query_data = Color::whereIn('code', $colors)->pluck('name', 'code')->toArray();
    //     $color_final = [];
    //     foreach ($query_data as $key => $color) {
    //         $color_final[] = array(
    //             'name' => $color,
    //             'code' => $key,
    //         );
    //     }

    //     $variation = [];
    //     $data['category_ids'] = is_array($data['category_ids']) ? $data['category_ids'] : json_decode($data['category_ids']);
    //     $data['images'] = is_array($data['images']) ? $data['images'] : json_decode($data['images']);
    //     $data['color_image'] = isset($data['color_image']) ? (is_array($data['color_image']) ? $data['color_image'] : json_decode($data['color_image'])) : null;
    //     $data['colors_formatted'] = $color_final;
    //     $attributes = [];
    //     if ((is_array($data['attributes']) ? $data['attributes'] : json_decode($data['attributes'])) != null) {
    //         $attributes_arr = is_array($data['attributes']) ? $data['attributes'] : json_decode($data['attributes']);
    //         foreach ($attributes_arr as $attribute) {
    //             $attributes[] = (integer)$attribute;
    //         }
    //     }
    //     $data['attributes'] = $attributes;
    //     $data['choice_options'] = is_array($data['choice_options']) ? $data['choice_options'] : json_decode($data['choice_options']);
    //     $variation_arr = is_array($data['variation']) ? $data['variation'] : json_decode($data['variation'], true);
    //     foreach ($variation_arr as $var) {
    //         $variation[] = [
    //             'type' => $var['type'],
    //             'price' => (double)$var['price'],
    //             'sku' => $var['sku'],
    //             'qty' => (integer)$var['qty'],
    //         ];
    //     }
    //     $data['variation'] = $variation;

    //     return $data;
    // }
    
    public static function set_data_format($data)
    {
        // Handle colors
        $colors = is_array($data['colors']) ? $data['colors'] : json_decode($data['colors'], true);
        $query_data = Color::whereIn('code', $colors ?? [])->pluck('name', 'code')->toArray();
        $color_final = [];
        foreach ($query_data as $key => $color) {
            $color_final[] = [
                'name' => $color,
                'code' => $key,
            ];
        }
    
        // Basic casting
        $data['category_ids'] = is_array($data['category_ids']) ? $data['category_ids'] : json_decode($data['category_ids'], true);
        $data['images'] = is_array($data['images']) ? $data['images'] : json_decode($data['images'], true);
        $data['color_image'] = isset($data['color_image']) ? (is_array($data['color_image']) ? $data['color_image'] : json_decode($data['color_image'], true)) : null;
        $data['colors_formatted'] = $color_final;
    
        // Handle attributes
        $attributes = [];
        $attr_list = is_array($data['attributes']) ? $data['attributes'] : json_decode($data['attributes'], true);
        if ($attr_list != null) {
            foreach ($attr_list as $attribute) {
                $attributes[] = (int)$attribute;
            }
        }
        $data['attributes'] = $attributes;
    
        // Choice options
        $data['choice_options'] = is_array($data['choice_options']) ? $data['choice_options'] : json_decode($data['choice_options'], true);
    
        // Variations
        $variation = [];
        $variation_arr = is_array($data['variation']) ? $data['variation'] : json_decode($data['variation'], true);
        foreach ($variation_arr ?? [] as $var) {
            $variation[] = [
                'type' => $var['type'],
                'price' => (double)$var['price'],
                'sku' => $var['sku'],
                'qty' => (int)$var['qty'],
            ];
        }
        $data['variation'] = $variation;
    
        $pro_discount = !empty($data['resolved_discount_json'])
            ? json_decode($data['resolved_discount_json'], true)
            : null;
        
        if (!empty($pro_discount) && is_array($pro_discount)) {
        
            $data['discount'] = isset($pro_discount['discount'])
                ? (float)$pro_discount['discount']
                : 0;
        
            $data['discount_type'] = $pro_discount['discount_type'] ?? 'amount';
        
            $data['max_order_qty'] = isset($pro_discount['max_order_qty'])
                ? (int)$pro_discount['max_order_qty']
                : null;
        }
        
        // 1️⃣ Base price (customer price > unit price)
        $data['unit_price'] = isset($data['final_price']) && $data['final_price'] > 0
            ? (double)$data['final_price']
            : (double)$data['unit_price'];
            
        $data['discount'] = !empty($data['final_discount']) && $data['final_discount'] == 1 ? 0 : (double)$data['discount'] ;
            
        
    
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

    // public static function tax_calculation($price, $tax, $tax_type)
    // {
    //     $amount = ($price / 100) * $tax;
    //     return $amount;
    // }
    
    public static function tax_calculation($price, $tax_rate, $type = 'percent')
    {
        if ($type === 'percent') {
            return ($price * $tax_rate) / 100;
        }
    
        if ($type === 'percent_include') {
            return $price - ($price / (1 + ($tax_rate / 100)));
        }
    
        return 0;
    }

    // public static function get_price_range($product)
    // {
    //     $lowest_price = $product->unit_price;
    //     $highest_price = $product->unit_price;

    //     foreach (json_decode($product->variation) as $key => $variation) {
    //         if ($lowest_price > $variation->price) {
    //             $lowest_price = round($variation->price, 2);
    //         }
    //         if ($highest_price < $variation->price) {
    //             $highest_price = round($variation->price, 2);
    //         }
    //     }

    //     $lowest_price = Helpers::currency_converter($lowest_price - Helpers::get_product_discount($product, $lowest_price));
    //     $highest_price = Helpers::currency_converter($highest_price - Helpers::get_product_discount($product, $highest_price));

    //     if ($lowest_price == $highest_price) {
    //         return $lowest_price;
    //     }
    //     return $lowest_price . ' - ' . $highest_price;
    // }
    
    //Danayya 16122025
    // public static function get_price_range($product)
    // {
        
    //     $lowest_price = $product->unit_price;
    //     $highest_price = $product->unit_price;

    //     foreach (json_decode($product->variation) as $key => $variation) {
    //         if ($lowest_price > $variation->price) {
    //             $lowest_price = round($variation->price, 2);
    //         }
    //         if ($highest_price < $variation->price) {
    //             $highest_price = round($variation->price, 2);
    //         }
    //     }

    //     $lowest_price = Helpers::currency_converter($lowest_price - Helpers::get_product_discount($product, $lowest_price));
    //     $highest_price = Helpers::currency_converter($highest_price - Helpers::get_product_discount($product, $highest_price));

    //     if ($lowest_price == $highest_price) {
    //         return $lowest_price;
    //     }
    //     return $lowest_price . ' - ' . $highest_price;
    // }
    
    public static function get_price_range($product)
    {
        // 🔹 Base price (customer > unit)
        $basePrice = $product->final_price ?? $product->unit_price;
    
        $lowest_price  = $basePrice;
        $highest_price = $basePrice;
    
        if (!empty($product->variation)) {
            foreach (json_decode($product->variation) as $variation) {
    
                // Adjust variant price on top of base price
                $variantAdjustedPrice = $basePrice + ($variation->price - $product->unit_price);
    
                if ($lowest_price > $variantAdjustedPrice) {
                    $lowest_price = round($variantAdjustedPrice, 2);
                }
    
                if ($highest_price < $variantAdjustedPrice) {
                    $highest_price = round($variantAdjustedPrice, 2);
                }
            }
        }
    
        // Apply discount
        $lowest_price  -= Helpers::get_product_discount($product, $lowest_price);
        $highest_price -= Helpers::get_product_discount($product, $highest_price);
    
        // Currency convert
        $lowest_price  = Helpers::currency_converter($lowest_price);
        $highest_price = Helpers::currency_converter($highest_price);
    
        if ($lowest_price == $highest_price) {
            return $lowest_price;
        }
    
        return $lowest_price . ' - ' . $highest_price;
    }

    // public static function get_product_discount($product, $price)
    // {
    //     $discount = 0;
    //     if ($product['discount_type'] == 'percent') {
    //         $discount = ($price * $product['discount']) / 100;
    //     } elseif ($product['discount_type'] == 'flat') {
    //         $discount = $product['discount'];
    //     }

    //     return floatval($discount);
    // }
    
    // public static function get_product_discount($product, $price)
    // {
    //     $discountData = json_decode($product->resolved_discount_json, true);
    
    //     if (!$discountData || empty($discountData['discount'])) {
    //         return 0;
    //     }
    
    //     if ($discountData['discount_type'] === 'percent') {
    //         return floatval(($price * $discountData['discount']) / 100);
    //     }
    
    //     return floatval($discountData['discount']);
    // }
    
    // public static function get_product_discount($product, $price, $type=true)
    // {   
    //     $discountData = json_decode($product->resolved_discount_json, true);
        
        
    //     if($type==false){
    //         $discountData = $product;
    //     }
        
    
    //     if (!$discountData || empty($discountData['discount'])) {
    //         return 0;
    //     }
    
    //     if ($discountData['discount_type'] == 'percent') {
    //         return floatval(($price * $discountData['discount']) / 100);
    //     }
        
    //     $discountData['discount'] = $product->final_price ? 0 : $discountData['discount'];
        
    //     return floatval($discountData['discount']);
    // }
    
    // public static function get_product_discount($product, $price, $useResolvedDiscount = true)
    // {
    //     // ✅ If customer-specific price applied → NO product discount
    //     if (!empty($product->final_discount) && $product->final_discount == 1) {
    //         return 0.0;
    //     }
    
    //     // ✅ Load discount data
    //     if ($useResolvedDiscount) {
    //         $discountData = json_decode($product->resolved_discount_json ?? '', true);
    //     } else {
    //         // fallback if discount array passed manually
    //         $discountData = is_array($product) ? $product : [];
    //     }
    
    //     // ✅ Validate discount data
    //     if (
    //         empty($discountData) ||
    //         empty($discountData['discount']) ||
    //         empty($discountData['discount_type'])
    //     ) {
    //         return 0.0;
    //     }
    
    //     // ✅ Percentage discount
    //     if ($discountData['discount_type'] === 'percent') {
    //         return round(($price * $discountData['discount']) / 100, 2);
    //     }
    
    //     // ✅ Flat discount
    //     return round((float) $discountData['discount'], 2);
    // }
    
    public static function get_product_discount($product, $price, $useResolvedDiscount = true)
    {
        // Customer-specific price → no discount
        if (!empty($product->final_discount) && $product->final_discount == 1) {
            return 0.0;
        }
    
        // -----------------------------
        // DEAL DISCOUNT (resolved)
        // -----------------------------
        if ($useResolvedDiscount) {
            $discountData = json_decode($product->resolved_discount_json ?? '', true);
        }
        // -----------------------------
        // REGULAR PRODUCT DISCOUNT
        // -----------------------------
        else {
            $discountData = [
                'discount' => $product->discount ?? 0,
                'discount_type' => $product->discount_type ?? null,
            ];
        }
    
        if (
            empty($discountData['discount']) ||
            empty($discountData['discount_type'])
        ) {
            return 0.0;
        }
    
        if ($discountData['discount_type'] === 'percent') {
            return round(($price * $discountData['discount']) / 100, 2);
        }
    
        return round((float) $discountData['discount'], 2);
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
    
    public static function module_permission_check_branch($mod_name)
    {
        $user_role = auth('branch')->user()->role;
        $permission = $user_role->module_permission;
        if (isset($permission) && $user_role->status == 1 && in_array($mod_name, (array)json_decode($permission)) == true) {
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
        }elseif ($status == 'picking') {
            $data = BusinessSetting::where('type', 'picking_message')->first()->value;
        }elseif ($status == 'pic_assign') {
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
        try {
            // Retrieve push notification key from DB
            $key = BusinessSetting::where(['type' => 'push_notification_key'])->first()->value;
    
            // Format notification body
            $formattedBody = wordwrap($data['description'], 100, "\n", true);
    
            // Check service account credentials
            $filePath = storage_path('app/public/json/nature-milk_firebase.json');
            if (!File::exists($filePath)) {
                throw new \Exception('Service account JSON file not found at: ' . $filePath);
            }
    
            // Decode credentials content
            $jsonString = File::get($filePath);
            $jsonData = json_decode($jsonString, true);
            if (!$jsonData) {
                throw new \Exception('Failed to decode service account JSON.');
            }
    
            // Google Client Authentication
            $client = new Google_Client();
            $client->setAuthConfig($filePath);
            $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
            $client->refreshTokenWithAssertion();
            $token = $client->getAccessToken();
            if (!isset($token['access_token'])) {
                throw new \Exception('Could not obtain Google OAuth access token.');
            }
            $access_token = $token['access_token'];
    
            // Prepare FCM send URL and payload
            $apiurl = 'https://fcm.googleapis.com/v1/projects/' . $key . '/messages:send';
            $message = [
                'message' => [
                    'token' => $fcm_token,
                    'notification' => [
                        'title' => $data['title'],
                        'body' =>  $formattedBody,
                        'image' => $data['image'] ?? ''
                    ],
                ],
            ];
    
            // Send push notification via HTTP
            $httpClient = new HTTPClinet();
            $response = $httpClient->request('POST', $apiurl, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $access_token,
                    'Content-Type' => 'application/json',
                ],
                'json' => $message,
            ]);
    
            $body = $response->getBody()->getContents();
            return response()->json(['success' => true, 'response' => json_decode($body, true)]);
        } catch (\Exception $e) {
            // Log and return detailed error response
            \Log::error('Push Notification error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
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
    
            // $message = [
            //     'message' => [
            //         'topic' => 'all_users',
            //         'notification' => [
            //             'title' => $data['title'],
            //             'body' => $formattedBody,
            //             'image' => $image
            //         ],
            //         'data' => [
            //             'title' => $data['title']
            //         ]
            //     ]
            // ];
            
            // $message = [
            //     'message' => [
            //         'topic' => 'all_users',
            //         'notification' => [
            //             'title' => $data['title'],
            //             'body' => $formattedBody,
            //             'image' => $image,
            //              'sound' => 'custom_notification.caf',
            //         ],
            //         'data' => [
            //             'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
            //             'custom_key' => 'custom_value'
            //         ],
            //         'apns' => [
            //             'headers' => [
            //                 'apns-priority' => '10',
            //             ],
            //             'payload' => [
            //                 'aps' => [
            //                     'alert' => [
            //                         'title' => $data['title'],
            //                         'body' => $formattedBody,
            //                         'image' => $image
            //                     ],
            //                     'sound' => 'custom_notification.caf',
            //                     'badge' => 1,
            //                     'content-available' => 1
            //                 ]
            //             ]
            //         ]
            //     ]
            // ];
            
            $message = [
                        'message' => [
                            'topic' => 'all_users',
                    
                            // 1️⃣ Generic notification (what users actually see)
                            'notification' => [
                                'title' => $data['title'],
                                'body'  => $formattedBody,
                            ] + ($image ? ['image' => $image] : []),
                    
                            // 2️⃣ Android‑specific options
                            'android' => [
                                'notification' => [
                                    'sound'      => 'custom_notification',   // file in app/src/main/res/raw/
                                    'channel_id' => 'default',               // must exist on the device
                                ],
                            ],
                    
                            // 3️⃣ APNs / iOS‑specific options
                            'apns' => [
                                'headers' => [
                                    'apns-priority' => '10',
                                ],
                                'payload' => [
                                    'aps' => [
                                        'alert' => [
                                            'title' => $data['title'],
                                            'body'  => $formattedBody,
                                        ] + ($image ? ['mutable-content' => 1] : []),
                                        'sound'            => 'custom_notification.caf',
                                        'badge'            => 1,
                                        'content-available'=> 1,
                                    ],
                                ],
                            ],
                    
                            // 4️⃣ Custom key‑value data for your app logic
                            'data' => [
                                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                                'order_id'     => (string)($data['order_id'] ?? ''),
                                'custom_key'   => 'custom_value',
                            ],
                        ],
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
        $values = Helpers::get_business_settings('language') ?? [];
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
    
    public static function categoryStatusUpdate(){
        $currentTime = Carbon::now()->format('Y-m-d H:i:s');// Use full DateTime comparison

        // Activate banners that fall within the scheduled time range
        Category::where('start_time', '<=', $currentTime)
              ->where('end_time', '>=', $currentTime)
              ->update(['home_status' => 1]);

        // Deactivate banners that have expired
        Category::where(function ($query) use ($currentTime) {
              $query->where('start_time', '>', $currentTime) // Future banners
                    ->orWhere('end_time', '<', $currentTime); // Expired banners
        })
         ->update(['home_status' => 0]);
              
        
        return 1;
    }
    
    // public static function happy_hours_prices_update()
    // {
    //     Helpers::categoryStatusUpdate();
    //     Helpers::bannerStatusUpdate();
    
    //     $currentDateTime = now();
    //     $currentTimeOnly = $currentDateTime->format('H:i:s');
    //     $currentDate = $currentDateTime->toDateString();
    
    //     // // ===== 1. Happy Hours =====
    //     $happyHours = DB::table('happy_hours as h')
    //         ->join('happy_hours_products as hp', 'h.id', '=', 'hp.happy_hour_id')
    //         ->where('h.status', 1)
    //         ->where('h.start_time', '<=', $currentDateTime)
    //         ->where('h.end_time', '>=', $currentDateTime)
    //         ->select('hp.product_id', 'hp.discount', 'hp.discount_type')
    //         ->get();
    
    //     if ($happyHours->isNotEmpty()) {
    //         foreach ($happyHours as $item) {
    //             DB::table('products')->where('id', $item->product_id)->update([
    //                 'discount' => $item->discount,
    //                 'discount_type' => $item->discount_type,
    //             ]);
    //         }
    //     } else {
    //         $fallback = DB::table('happy_hours_products')->get();
    //         foreach ($fallback as $item) {
    //             DB::table('products')->where('id', $item->product_id)->update([
    //                 'discount' => 0,
    //                 'discount_type' => 'flat',
    //             ]);
    //         }
    //     }
    
    //     // ===== 2. Flash Deals =====
    //     $flashDeals = DB::table('flash_deals as f')
    //         ->join('flash_deal_products as fp', 'f.id', '=', 'fp.flash_deal_id')
    //         ->where([
    //             ['f.status', 1],
    //             ['f.deal_type', 'flash_deal'],
    //         ])
    //         ->whereDate('f.start_date', '<=', $currentDate)
    //         ->whereDate('f.end_date', '>=', $currentDate)
    //         ->whereRaw('TIME(TRIM(f.temp_start_time)) <= ?', [$currentTimeOnly])
    //         ->whereRaw('TIME(TRIM(f.temp_end_time)) >= ?', [$currentTimeOnly])
    //         ->select('fp.product_id', 'fp.discount', 'fp.discount_type')
    //         ->get();
    
    //     if ($flashDeals->isNotEmpty()) {
    //         foreach ($flashDeals as $item) {
    //             DB::table('products')->where('id', $item->product_id)->update([
    //                 'discount' => $item->discount,
    //                 'discount_type' => $item->discount_type == 'Amount' ? 'flat' : 'percent',
    //             ]);
    //         }
    //     } else {
    //         $fallback = DB::table('flash_deal_products')->join('flash_deals', 'flash_deals.id', '=', 'flash_deal_products.flash_deal_id')->where('flash_deals.deal_type','flash_deal')->get();
    //         foreach ($fallback as $item) {
    //             DB::table('products')->where('id', $item->product_id)->update([
    //                 'discount' => 0,
    //                 'discount_type' => 'flat',
    //             ]);
    //         }
    //     }
    
    //     // ===== 3. Feature Deals =====
    //     $featureDeals = DB::table('flash_deals as f')
    //         ->join('flash_deal_products as fp', 'f.id', '=', 'fp.flash_deal_id')
    //         ->where([
    //             ['f.status', 1],
    //             ['f.deal_type', 'feature_deal'],
    //         ])
    //         ->whereDate('f.start_date', '<=', $currentDate)
    //         ->whereDate('f.end_date', '>=', $currentDate)
    //         ->whereRaw('TIME(TRIM(f.temp_start_time)) <= ?', [$currentTimeOnly])
    //         ->whereRaw('TIME(TRIM(f.temp_end_time)) >= ?', [$currentTimeOnly])
    //         ->select('fp.product_id', 'fp.discount', 'fp.discount_type')
    //         ->get();
    
    //     if ($featureDeals->isNotEmpty()) {
    //         foreach ($featureDeals as $item) {
    //             DB::table('products')->where('id', $item->product_id)->update([
    //                 'discount' => $item->discount,
    //                 'discount_type' => $item->discount_type == 'Amount' ? 'flat' : 'percent',
    //             ]);
    //         }
    //     } else {
    //         $fallback = DB::table('flash_deal_products')->join('flash_deals', 'flash_deals.id', '=', 'flash_deal_products.flash_deal_id')->where('flash_deals.deal_type','feature_deal')->get();
    //         foreach ($fallback as $item) {
    //             DB::table('products')->where('id', $item->product_id)->update([
    //                 'discount' => 0,
    //                 'discount_type' => 'flat',
    //             ]);
    //         }
    //     }
    
    //     return 1;
    // }
    
    public static function happy_hours_prices_update()
    {
        try {
            // Helpers::categoryStatusUpdate();
            // Helpers::bannerStatusUpdate();
    
            // $logFile = storage_path('logs/discount_update_log.txt');
            // $currentDateTime = now();
            // $currentTimeOnly = $currentDateTime->format('H:i:s');
            // $currentDate = $currentDateTime->toDateString();
            // Product::where('status', 1)->update([
            //     'discount' => 0,
            //     'discount_type' => 'flat',
            // ]);
            // error_log("[" . now() . "] Starting happy_hours_prices_update\n", 3, $logFile);
            // error_log("[" . now() . "] Current DateTime: {$currentDateTime}, Time Only: {$currentTimeOnly}, Date Only: {$currentDate}\n", 3, $logFile);
    
            // // ===== 1. Happy Hours =====
            // $happyHours = DB::table('happy_hours as h')
            //     ->join('happy_hours_products as hp', 'h.id', '=', 'hp.happy_hour_id')
            //     ->where('h.status', 1)
            //     ->where('h.start_time', '<=', $currentDateTime)
            //     ->where('h.end_time', '>=', $currentDateTime)
            //     ->select('hp.product_id', 'hp.discount', 'hp.discount_type')
            //     ->get();
    
            // if ($happyHours->isNotEmpty()) {
            //     error_log("[" . now() . "] Found " . $happyHours->count() . " Happy Hour Products\n", 3, $logFile);
            //     foreach ($happyHours as $item) {
            //         DB::table('products')->where('id', $item->product_id)->update([
            //             'discount' => $item->discount,
            //             'discount_type' => $item->discount_type,
            //         ]);
            //         error_log("[" . now() . "] Updated Happy Hour - Product ID: {$item->product_id}, Discount: {$item->discount}, Type: {$item->discount_type}\n", 3, $logFile);
            //     }
            // } 
    
            // // ===== 2. Flash Deals =====
            // $flashDeals = DB::table('flash_deals as f')
            //     ->join('flash_deal_products as fp', 'f.id', '=', 'fp.flash_deal_id')
            //     ->where([
            //         ['f.status', 1],
            //         ['f.deal_type', 'flash_deal'],
            //     ])
            //     ->whereDate('f.start_date', '<=', $currentDate)
            //     ->whereDate('f.end_date', '>=', $currentDate)
            //     ->whereRaw('TIME(TRIM(f.temp_start_time)) <= ?', [$currentTimeOnly])
            //     ->whereRaw('TIME(TRIM(f.temp_end_time)) >= ?', [$currentTimeOnly])
            //     ->select('fp.product_id', 'fp.discount', 'fp.discount_type')
            //     ->get();
    
            // if ($flashDeals->isNotEmpty()) {
            //     error_log("[" . now() . "] Found " . $flashDeals->count() . " Flash Deal Products\n", 3, $logFile);
            //     foreach ($flashDeals as $item) {
            //         $discountType = $item->discount_type == 'Amount' ? 'flat' : 'percent';
            //         DB::table('products')->where('id', $item->product_id)->update([
            //             'discount' => $item->discount,
            //             'discount_type' => $discountType,
            //         ]);
            //         error_log("[" . now() . "] Updated Flash Deal - Product ID: {$item->product_id}, Discount: {$item->discount}, Type: {$discountType}\n", 3, $logFile);
            //     }
            // } 
    
            // // ===== 3. Feature Deals =====
            // $featureDeals = DB::table('flash_deals as f')
            //     ->join('flash_deal_products as fp', 'f.id', '=', 'fp.flash_deal_id')
            //     ->where([
            //         ['f.status', 1],
            //         ['f.deal_type', 'feature_deal'],
            //     ])
            //     ->whereDate('f.start_date', '<=', $currentDate)
            //     ->whereDate('f.end_date', '>=', $currentDate)
            //     ->whereRaw('TIME(TRIM(f.temp_start_time)) <= ?', [$currentTimeOnly])
            //     ->whereRaw('TIME(TRIM(f.temp_end_time)) >= ?', [$currentTimeOnly])
            //     ->select('fp.product_id', 'fp.discount', 'fp.discount_type')
            //     ->get();
    
            // if ($featureDeals->isNotEmpty()) {
            //     error_log("[" . now() . "] Found " . $featureDeals->count() . " Feature Deal Products\n", 3, $logFile);
            //     foreach ($featureDeals as $item) {
            //         $discountType = $item->discount_type == 'Amount' ? 'flat' : 'percent';
            //         DB::table('products')->where('id', $item->product_id)->update([
            //             'discount' => $item->discount,
            //             'discount_type' => $discountType,
            //         ]);
            //         error_log("[" . now() . "] Updated Feature Deal - Product ID: {$item->product_id}, Discount: {$item->discount}, Type: {$discountType}\n", 3, $logFile);
            //     }
            // }
    
            // error_log("[" . now() . "] Completed happy_hours_prices_update successfully.\n\n", 3, $logFile);
            return 1;
    
        } catch (\Exception $e) {
            error_log("[" . now() . "] ERROR in happy_hours_prices_update: " . $e->getMessage() . "\n", 3, $logFile);
            return 0;
        }
    }

    
    
    public static function brand_master_order_status_messages($orderId, $customer_id, $status)
    {
        $logTime = date('Y-m-d H:i:s');
        $logFile = 'brandMasterStatusLog.txt';
        
        $default_location= Helpers::get_business_settings('default_location');

        $latitude = isset($default_location)?$default_location['lat']:'';

        $longitude = isset($default_location)?$default_location['lng']:'';

        $shop_address= Helpers::get_business_settings('shop_address');
    
        error_log("[$logTime] --- brand_master_order_status_messages START ---" . PHP_EOL, 3, $logFile);
        error_log("[$logTime] Inputs => Order ID: $orderId, Customer ID: $customer_id, Status: $status" . PHP_EOL, 3, $logFile);
    
        $user = User::find($customer_id);
        $phone = $user ? ($user->phone ?? '') : '';
        $userName = $user ? trim($user->f_name . ' ' . $user->l_name) : 'Customer';
        $email = $user->email ?? '';
        
        if (strpos($phone, '%252B') === 0) {
            $formattedPhone = $phone;
        } elseif (strpos($phone, '+') === 0) {
             
            $formattedPhone = '%252B' . substr($phone, 1);
        } else {
             $formattedPhone = '%252B' . $phone;
        }
        
        $track_url = 'https://nrtcfresh.com/track-order/result?order_id=' . $orderId . '&phone_number=' . $formattedPhone;
        $sms_track_url = 'https://nrtcfresh.com/track-order/result?order_id=' . $orderId . '&phone_number=' . $formattedPhone;
        $rating_link = 'https://nrtcfresh.com/rate-order?order_id=' . $orderId . '&customer_id=' . $customer_id . rand(1000, 9999);
        
        // $track_url = 'https://pranago.com/nrtcfreshtwo/track-order/result?order_id=' . $orderId . '&phone_number=' . $formattedPhone;
        // $sms_track_url = 'https://pranago.com/nrtcfreshtwo/track-order/result?order_id=' . $orderId . '&phone_number=' . $formattedPhone;
        // $rating_link = 'https://pranago.com/nrtcfreshtwo/rate-order?order_id=' . $orderId . '&customer_id=' . $customer_id . rand(1000, 9999);
    
        $message = '';
        
        $amount =0;
        
        
        $brand_master = Helpers::get_business_settings('brand_master') ?? 0;
        if($brand_master == 0){
            return 0;
        }
        
        switch ($status) {
            case "pending":
                $message = "Dear $userName. Thank you for shopping with us.Your order number is #$orderId. You will be notified once it is confirmed. Track your order here: [Order Tracking Link]: $sms_track_url";
                Helpers::brand_master_sms($phone, $message);
                Helpers::sendBrandMasterWhatsappTemplate('pending', $phone, $userName, $orderId, $amount);
                break;
    
            case "confirmed":
                $message = "Great news $userName! Your order #$orderId is confirmed.We will notify once it is out for delivery. Stay tuned! Track here: : $sms_track_url";
                 Helpers::brand_master_sms($phone, $message);
                 Helpers::sendBrandMasterWhatsappTemplate('Confirmed', $phone, $userName, $orderId, $amount);
                break;
    
            case "out_for_delivery":
                $message = "Dear $userName ,Your order #$orderId is on its way, Our delivery partner will reach you soon. Keep your phone handy! Track here: $track_url";
                Helpers::brand_master_out_for_delivery_email_template($userName, $phone, $email, $message, $orderId, $track_url,$sms_track_url);
                Helpers::sendBrandMasterWhatsappTemplate('out_for_delivery', $phone, $userName, $orderId, $amount);
                error_log("[$logTime] Triggered: brand_master_out_for_delivery_email_template" . PHP_EOL, 3, $logFile);
                break;
    
            case "delivery_man_canceled":
                $message = "Dear $userName, we regret to inform you that your order #$orderId delivery has been cancelled due to [Reason]. We apologize for the inconvenience. For assistance, contact Customer Support Contact NRTC [800 67823]";
                Helpers::brand_master_cancelled_by_us_email_template($userName, $phone, $email, $message, $orderId, $track_url,$sms_track_url);
                Helpers::sendBrandMasterWhatsappTemplate('order_cancelled_by_us', $phone, $userName, $orderId, $amount);
                error_log("[$logTime] Triggered: brand_master_cancelled_by_us_email_template" . PHP_EOL, 3, $logFile);
                break;
    
            case "cancelled":
                $message = "Dear $userName, Your order #$orderId has been cancelled as per your request, If you need any help, reach out to us at NRTC [800 67823]. Hope to serve you again soon!";
                Helpers::brand_master_cancelled_by_customer_email_template($userName, $phone, $email, $message, $orderId, $track_url,$sms_track_url);
                Helpers::sendBrandMasterWhatsappTemplate('cancelled_by_customer', $phone, $userName, $orderId, $amount);
                error_log("[$logTime] Triggered: brand_master_cancelled_by_customer_email_template" . PHP_EOL, 3, $logFile);
                break;
    
         
            case "canceled":
                $message = "Dear $userName, Your order #$orderId has been cancelled as per your request, If you need any help, reach out to us at NRTC [800 67823]. Hope to serve you again soon!";
                Helpers::brand_master_cancelled_by_customer_email_template($userName, $phone, $email, $message, $orderId, $track_url,$sms_track_url);
                Helpers::sendBrandMasterWhatsappTemplate('cancelled_by_customer', $phone, $userName, $orderId, $amount);
                error_log("[$logTime] Triggered: brand_master_cancelled_by_customer_email_template" . PHP_EOL, 3, $logFile);
                break;
    
            case "delivered":
                $message = "Dear $userName, your order #$orderId has been successfully delivered! We would love to know your feedback. Please rate your experience here: $rating_link"; 
                Helpers::brand_master_delivery_completed_email_template($userName, $phone, $email, $message, $orderId, $rating_link,$sms_track_url);
                Helpers::sendBrandMasterWhatsappTemplate('delivered', $phone, $userName, $orderId, $amount, $customer_id);
                error_log("[$logTime] Triggered: brand_master_delivery_completed_email_template" . PHP_EOL, 3, $logFile);
                break;
    
            case "returned":
                $message = "Your order #$orderId has been returned. If you need any help, reach out to us at NRTC [800 67823]. Hope to serve you again soon!";
                 Helpers::brand_master_sms($phone, $message);
                 Helpers::sendBrandMasterWhatsappTemplate('returned', $phone, $userName, $orderId, $amount);
                break;
    
            case "failed":
                $message = "We`re sorry, but the delivery for order #$orderId has failed. If you need any help, reach out to us at NRTC [800 67823]. Hope to serve you again soon!";
                 Helpers::brand_master_sms($phone, $message);
                 Helpers::sendBrandMasterWhatsappTemplate('failed', $phone, $userName, $orderId, $amount);
                break;
    
            case "refund_to_digital":
                $message = "test";
                break;
    
            case "amount_date_update":
                error_log("[$logTime] Note: status 'amount_date_update' - no message sent." . PHP_EOL, 3, $logFile);
                break;
    
            case "refund_to_wallet":
                $message = "Dear $userName your request for refund is processed successfully. Thank you for your patience. Hope to serve you soon.";
                 Helpers::brand_master_sms($phone, $message);
                break;
    
            case "order_place":
                $message = "Dear $userName Thank you for your order! Your order #$orderId has been placed successfully. We`ll notify you once it`s confirmed. Track your order here: $track_url";
                Helpers::brand_master_order_place_email_template($userName, $phone, $email, $message, $orderId, $track_url,$sms_track_url);
                Helpers::sendBrandMasterWhatsappTemplate('order_place', $phone, $userName, $orderId, $amount);
                error_log("[$logTime] Triggered: brand_master_order_place_email_template" . PHP_EOL, 3, $logFile);
                break;
    
            case "sign_up":
                $message = "Dear $userName Welcome to the World of NRTC Fresh. You are now eligible for Special Joining Discount. Use NRTCNEWAPP20 on your first two purchases. Happy Shopping!";
                Helpers::brand_master_signup_email_template($userName, $phone, $email, $message);
                Helpers::sendBrandMasterWhatsappTemplate('sign_up', $phone, $userName, $orderId, $amount);
                error_log("[$logTime] Triggered: brand_master_signup_email_template" . PHP_EOL, 3, $logFile);
                break;
    
            case "wallet_recharge":
                $wallet_amount = $user->wallet_balance; // You must fetch or pass actual amount
                $message = "Dear $userName you have successfully recharged your wallet. Your new wallet balance is AED $wallet_amount";
                Helpers::brand_master_wallet_recharged_email_template($userName, $phone, $email, $message, $orderId, $rating_link, $wallet_amount);
                Helpers::sendBrandMasterWhatsappTemplate('wallet_recharge', $phone, $userName, $orderId, $wallet_amount);
                error_log("[$logTime] Triggered: brand_master_wallet_recharged_email_template" . PHP_EOL, 3, $logFile);
                break;
    
            case "refund_request":
                $message = "Dear $userName we have received your request for refund. Will keep you updated on the status.";
                Helpers::brand_master_refund_requested_by_customer_email_template($userName, $phone, $email, $message, $orderId, $track_url);
                Helpers::sendBrandMasterWhatsappTemplate('refund_request_received', $phone, $userName, $orderId, $amount);
                error_log("[$logTime] Triggered: brand_master_refund_requested_by_customer_email_template" . PHP_EOL, 3, $logFile);
                break;
    
            case "refund_proceed":
                $message = "Dear $userName your request for refund is processed successfully. Thank you for your patience. Hope to serve you soon.";
                Helpers::brand_master_refund_processed_to_customer_email_template($userName, $phone, $email, $message, $orderId, $track_url);
                Helpers::sendBrandMasterWhatsappTemplate('refund_processed', $phone, $userName, $orderId, $amount);
                error_log("[$logTime] Triggered: brand_master_refund_processed_to_customer_email_template" . PHP_EOL, 3, $logFile);
                break;
                
            case "self_pick_up_confirmed":
                
                $logFile = 'whatsappSelfPickupLog.txt';
                $timestamp = date('Y-m-d H:i:s');
                
                error_log("[$timestamp] Starting self-pickup confirmation process for Order ID: $orderId\n", 3, $logFile);
            
                $order = Order::with('timeSlot')->where('id', $orderId)->first();
            
                if ($order) {
                    $otpCode = $order->verification_code;
                    $pickupDate = date('d M Y',strtotime($order->delivery_date)) ?? '';
            
                    $startTime = optional($order->timeSlot)->start_time;
                    $endTime = optional($order->timeSlot)->end_time;
            
                    $pickupTimeSlot = '';
                    if ($startTime && $endTime) {
                        $pickupTimeSlot = date('h:i A', strtotime($startTime)) . ' - ' . date('h:i A', strtotime($endTime));
                    }
            
                    $googleMapsLink = isset($latitude, $longitude) ? "https://maps.google.com/?q={$latitude},{$longitude}" : '';
            
                    $message = "Hi $userName! Your self-pickup order #$orderId is confirmed. We’ll notify you when it's ready for pickup. Track status here: $sms_track_url";
            
                    // Log the data before sending
                    error_log("[$timestamp] Details: Name=$userName, Phone=$phone, Email=$email\n", 3, $logFile);
                    error_log("[$timestamp] OTP=$otpCode, PickupDate=$pickupDate, TimeSlot=$pickupTimeSlot\n", 3, $logFile);
                    error_log("[$timestamp] Message: $message\n", 3, $logFile);
                    error_log("[$timestamp] Google Map Link: $googleMapsLink\n", 3, $logFile);
            
                    // Send Email + SMS (log inside method assumed)
                    $emailSmsResponse = Helpers::brand_master_self_pickup_order_confirmation_email_template(
                        $userName,
                        $phone,
                        $email,
                        $orderId,
                        $pickupDate,
                        $pickupTimeSlot,
                        $otpCode,
                        $googleMapsLink
                    );
                    error_log("[$timestamp] Email/SMS Response: $emailSmsResponse\n", 3, $logFile);
            
                    // Send WhatsApp Template (log inside method assumed)
                    $whatsappResponse = Helpers::send_self_pickup_whatsapp_template(
                        $phone,
                        $orderId,
                        $pickupDate,
                        $pickupTimeSlot,
                        $otpCode
                    );
                    error_log("[$timestamp] WhatsApp Response: $whatsappResponse\n", 3, $logFile);
                } else {
                    error_log("[$timestamp] ERROR: Order ID $orderId not found.\n", 3, $logFile);
                }
            
                break;

            case "self_pick_up_ready":

               
                
                $order = Order::with('timeSlot')->where('id', $orderId)->first();
                if ($order) {
                    $otp = $order->verification_code;
                    
                    $pickupAddress = $shop_address; // or use reverse geocode as shown above
                    
                    $pickupDate = date('d M Y',strtotime($order->delivery_date)) ?? '';
            
                    $startTime = optional($order->timeSlot)->start_time;
                    $endTime = optional($order->timeSlot)->end_time;
            
                    $pickupTimeSlot = '';
                    if ($startTime && $endTime) {
                        $pickupTimeSlot = date('h:i A', strtotime($startTime)) . ' - ' . date('h:i A', strtotime($endTime));
                    }
                    
                    $message = "Hi $userName! ✅ Your self-pickup order #$orderId is ready for collection at $pickupAddress.";
                    $message .= " Use this OTP: $otp to collect your order. 📦 Track here: $sms_track_url";
                    
                    Helpers::send_ready_for_pickup_email_sms(
                        $userName,
                        $phone,
                        $email,
                        $orderId,
                        $pickupTimeSlot,
                        $otp
                    );
                    
                    // Send WhatsApp Template (log inside method assumed)
                    Helpers::send_self_pickup_whatsapp_template(
                        $phone,
                        $orderId,
                        $pickupDate,
                        $pickupTimeSlot,
                        $otp
                    );
                }
                
                //Helpers::brand_master_sms($phone, $message);
            
                break;

            case "self_pick_up_paid_order_cancel":

                
                $order = Order::with('timeSlot')->where('id', $orderId)->first();
                if ($order) {
                    $pickupDate = date('d M Y',strtotime($order->delivery_date)) ?? '';
            
                    $startTime = optional($order->timeSlot)->start_time;
                    $endTime = optional($order->timeSlot)->end_time;
            
                    $pickupTimeSlot = '';
                    if ($startTime && $endTime) {
                        $pickupTimeSlot = date('h:i A', strtotime($startTime)) . ' - ' . date('h:i A', strtotime($endTime));
                    }
                    
                    $message = "Dear $userName, your online payment order has been cancelled. The refund has been issued to your wallet. Thank you for your patience. We look forward to serving you again.";
                    Helpers::send_self_pickup_order_cancellation(
                        $userName,
                        $phone,
                        $email,
                        $orderId,
                        $pickupDate,
                        $startTime,
                        $endTime
                    );
                    Helpers::send_self_pickup_cancellation_whatsapp_template(
                        $phone,
                        $orderId,
                        $pickupDate,
                       $pickupTimeSlot
                    );
                }
                
                //Helpers::brand_master_sms($phone, $message);
                break;

            

            case "self_pick_up_unpaid_order_cancel":

                $message = "Dear $userName, your Cash on Delivery (COD) order has expired. Please place a new order at your convenience. We look forward to serving you.";
                $order = Order::with('timeSlot')->where('id', $orderId)->first();
                if ($order) {
                    $pickupDate = date('d M Y',strtotime($order->delivery_date)) ?? '';
            
                    $startTime = optional($order->timeSlot)->start_time;
                    $endTime = optional($order->timeSlot)->end_time;
            
                    $pickupTimeSlot = '';
                    if ($startTime && $endTime) {
                        $pickupTimeSlot = date('h:i A', strtotime($startTime)) . ' - ' . date('h:i A', strtotime($endTime));
                    }
                    Helpers::send_self_pickup_order_cancellation(
                        $userName,
                        $phone,
                        $email,
                        $orderId,
                        $pickupDate,
                        $startTime,
                        $endTime
                    );
                    Helpers::send_self_pickup_cancellation_whatsapp_template(
                        $phone,
                        $orderId,
                        $pickupDate,
                       $pickupTimeSlot
                    );
                }
                //Helpers::brand_master_sms($phone, $message);
                break;

            case "self_pick_up_otp_resend":

                $otp = Order::where('id',$orderId)->first()->verification_code;
                $message = "Hi $userName, your OTP for picking up order #$orderId is: $otp 🔐\n\nPlease provide this OTP at the counter to complete your pickup. Thank you!";
                Helpers::brand_master_sms($phone, $message);
                break;

                

            case "self_pick_up_cod_order_placed":

                

                $otp = Order::where('id',$orderId)->first()->verification_code;
                $googleMapsLink = "https://maps.google.com/?q={$latitude},{$longitude}";
                // Optional: Fetch pickup address if needed
                $pickupAddress = $shop_address; // or use reverse geocode as shown above
                $message = "Dear $userName, your order #$orderId has been placed successfully using Cash on Delivery.\n\n" .
                           "🔒 OTP: $otp\n" .
                           "📍 Pickup Location: $pickupAddress\n" .
                           "🗺️ Directions: $googleMapsLink\n\n" .
                           "Please keep the OTP ready while collecting your order. Thank you for choosing us!";

                Helpers::brand_master_sms($phone, $message);

            case "self_pick_up_online_order_placed":

                $otp = Order::where('id',$orderId)->first()->verification_code;
                $googleMapsLink = "https://maps.google.com/?q={$latitude},{$longitude}";
                // Optional: Fetch pickup address if needed

                $pickupAddress = $shop_address; // or use reverse geocode as shown above

                $message = "Dear $userName, your order #$orderId has been placed successfully using Online Payment.\n\n" .

                           "🔒 OTP: $otp\n" .

                           "📍 Pickup Location: $pickupAddress\n" .

                           "🗺️ Directions: $googleMapsLink\n\n" .

                           "Please keep the OTP ready while collecting your order. Thank you for choosing us!";
                Helpers::brand_master_sms($phone, $message);
    
            default:
                $message = "";
                error_log("[$logTime] WARNING: Unknown status '$status'. Fallback message triggered." . PHP_EOL, 3, $logFile);
                error_log("[$logTime] Payment failed fallback response for unknown case." . PHP_EOL, 3, $logFile);
                break;
        }
    
        error_log("[$logTime] Final Message: $message" . PHP_EOL, 3, $logFile);
    
        // Send SMS
        //Helpers::brand_master_sms($phone, $message);
        error_log("[$logTime] SMS Sent to $phone" . PHP_EOL, 3, $logFile);
    
        error_log("[$logTime] --- brand_master_order_status_messages END ---" . PHP_EOL . PHP_EOL, 3, $logFile);
    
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
    
   public static function brand_master_wallet_recharged_email_template($userName, $phone, $email, $message, $orderId, $rating_link, $amount) {
        // Set wallet balance (replace XXX.XX with actual value if available)
        $walletBalance = $amount; // Optionally make this a parameter
    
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
                    <p>If you have any questions or additional details to share, feel free to contact our support team at <strong>NRTC (800 67823)</strong>.</p>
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

    
    public static function brand_master_delivery_completed_email_template($userName, $phone, $email, $message, $orderId, $rating_link,$sms_track_url) {
        $payload = [
            "WrapperApiKey" => "51beefcdf7c3a58f396d48447f58a88667328b8f",
            "smssenderid" => "NRTC FRESH",
            "smsmobilenumber" => $phone,
            "smstext" => "Hello $userName, your order #$orderId has been successfully delivered! We Would love to hear your feedback. Please rate your experience here: $rating_link. Thank you for choosing NRTCFresh.com",
            "Toemail" => $email,
            "emailsubject" => "We Would Like Your Feedback on Order",
            "emailtemplateid" => "NRTC",
            "emailtext" => '
                <div style="font-size: 16px; line-height: 1.6; color: #333; font-family: Arial, sans-serif;">
                    <h2 style="text-align: center; color: #4caf50; margin-top: 0;">How Was Your Experience?</h2>
                    <p>Hello <strong>' . htmlspecialchars($userName) . '</strong>,</p>
                    <p>Your order <strong>#' . htmlspecialchars($orderId) . '</strong> has been successfully delivered! We hope everything was fresh and delightful.</p>
                    <p>We would love to hear your thoughts. Please take a moment to rate your experience:</p>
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

    
     public static function brand_master_cancelled_by_customer_email_template($userName, $phone, $email, $message, $orderId, $track_url,$sms_track_url) {
        $payload = [
            "WrapperApiKey" => "51beefcdf7c3a58f396d48447f58a88667328b8f",
            "smssenderid" => "NRTC FRESH",
            "smsmobilenumber" => $phone,
            "smstext" => "Dear $userName, your order #$orderId has been cancelled as per your request. If you need any help, reach out to us at NRTC [800 67823]. Hope to serve you again soon!",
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
                        NRTC<br />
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

    
    public static function brand_master_cancelled_by_us_email_template($userName, $phone, $email, $message, $orderId, $track_url,$sms_track_url) {
        $payload = [
            "WrapperApiKey" => "51beefcdf7c3a58f396d48447f58a88667328b8f",
            "smssenderid" => "NRTC FRESH",
            "smsmobilenumber" => $phone,
            "smstext" => "Dear $userName, we regret to inform you that your order #$orderId could not be processed. We apologize for the inconvenience. For assistance, contact Customer Support Contact NRTC [800 67823]",
            "Toemail" => $email,
            "emailsubject" => "Order Cancelled NRTC Fresh",
            "emailtemplateid" => "NRTC",
            "emailtext" => '
                <div style="font-size: 16px; line-height: 1.6; color: #333; font-family: Arial, sans-serif;">
                    <h2 style="text-align: center; color: #e53935; margin-top: 0;">Cancelled Delivery by Us</h2>
                    <p>We sincerely apologize for the inconvenience this may have caused.</p>
                    <p>If you need any assistance or further clarification, please reach out to our customer support team:</p>
                    <div style="text-align: center; margin: 20px 0; font-weight: bold;">
                        NRTC<br />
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

    
    public static function brand_master_out_for_delivery_email_template($userName, $phone, $email, $message, $orderId, $track_url,$sms_track_url) {
        $payload = [
            "WrapperApiKey" => "51beefcdf7c3a58f396d48447f58a88667328b8f",
            "smssenderid" => "NRTC FRESH",
            "smsmobilenumber" => $phone,
            "smstext" => "Your order #$orderId is on its way. Our delivery partner will reach you soon. Keep your phone handy! Track here: $sms_track_url",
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

    
    public static function brand_master_order_place_email_template($userName, $phone, $email, $message, $orderId, $track_url,$sms_track_url) {
        $payload = [
            "WrapperApiKey" => "51beefcdf7c3a58f396d48447f58a88667328b8f",
            "smssenderid" => "NRTC FRESH",
            "smsmobilenumber" => $phone,
            "smstext" => "Dear $userName, Thank you for your order. Your order #$orderId has been placed successfully. We will notify you once it is confirmed.
            You can track your order here: $sms_track_url",
            "Toemail" => $email,
            "emailsubject" => "Your NRTC Fresh Order Has Been Placed!",
            "emailtemplateid" => "NRTC",
            "emailtext" => '
                <div style="font-size: 16px; line-height: 1.6; color: #333; font-family: Arial, sans-serif;">
                    <h2 style="text-align: center; color: #009688; margin-top: 0;">Order Placed</h2>
                    <p>Dear <strong>' . htmlspecialchars($userName) . '</strong>,</p>
                    <p>Thank you for your order!</p>
                    <p>Your order <strong>#' . htmlspecialchars($orderId) . '</strong> has been placed successfully. We will notify you as soon as it`s confirmed and on its way.</p>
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
    
    
    public static function brand_master_self_pickup_order_confirmation_email_template($userName, $phone, $email, $orderId, $pickupDate, $pickupTimeSlot, $otpCode, $mapLink)
    {
        $payload = [
            "WrapperApiKey" => "51beefcdf7c3a58f396d48447f58a88667328b8f",
            "smssenderid" => "NRTC FRESH",
            "smsmobilenumber" => $phone,
            "smstext" => "Your Order# $orderId is confirmed for self collection on $pickupDate between $pickupTimeSlot. Share OTP $otpCode at Pick-up Point. Location: $mapLink",
            "Toemail" => $email,
            "emailsubject" => "NRTC Order Confirmation - Self Pickup.",
            "emailtemplateid" => "NRTC",
            "emailtext" => '
                <div style="font-size: 16px; line-height: 1.6; color: #333; font-family: Arial, sans-serif;">
                    <h2 style="text-align: center; color: #009688; margin-top: 0;">NRTC Order Confirmation - Self Pickup</h2>
                    <p>Dear <strong>' . htmlspecialchars($userName) . '</strong>,</p>
                    <p>Your Order <strong>' . htmlspecialchars($orderId) . '</strong> is confirmed for Self Collection on <strong>' . htmlspecialchars($pickupDate) . '</strong> between <strong>' . htmlspecialchars($pickupTimeSlot) . '</strong>.</p>
                    <p>Please share this <strong>OTP</strong> at pickup location: <strong>' . htmlspecialchars($otpCode) . '</strong>.</p>
                    <p><br />You can view pick up location by clicking the button below:</p>
                    <div style="text-align: center; margin: 20px 0;">
                        <a href="' . htmlspecialchars($mapLink) . '" style="background-color: #009688; color: #ffffff; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold;" target="_blank">Locate on Map</a>
                    </div>
                    <p>Thank you for choosing NRTC Fresh.</p>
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
        $logFile = 'selfPickupConfirmationLog.txt';
        $timestamp = date('Y-m-d H:i:s');
    
        if ($error) {
            error_log("[$timestamp] cURL Error: $error\n", 3, $logFile);
        } else {
            error_log("[$timestamp] API Response: $response\n", 3, $logFile);
        }
    
        return $response;
    }
    
    public static function send_ready_for_pickup_email_sms(
        $userName,
        $phone,
        $email,
        $orderId,
        $pickupTimeSlot,
        $otpCode
    ) {
        $mapLink = "https://maps.app.goo.gl/3mDGDiii3GjvDQpJ7";
        $shortMapLink = "https://c1c.in/P5Gq";
    
        $payload = [
            "WrapperApiKey" => "51beefcdf7c3a58f396d48447f58a88667328b8f",
            "smssenderid" => "NRTC FRESH",
            "smsmobilenumber" => $phone,
            "smstext" => "Your Order# $orderId is confirmed for self collection on Today between $pickupTimeSlot. Share OTP $otpCode at Pick-up Point. Location: $shortMapLink",
            "Toemail" => $email,
            "emailsubject" => "NRTC Order Ready for Self-Pickup!",
            "emailtemplateid" => "NRTC",
            "emailtext" => '
                <div style="font-size: 16px; line-height: 1.6; color: #333; font-family: Arial, sans-serif;">
                    <h2 style="text-align: center; color: #009688; margin-top: 0;">NRTC Order Ready For Self-Pickup!</h2>
    
                    <p>Dear <strong>' . htmlspecialchars($userName) . '</strong>,</p>
    
                    <p>Your Order <strong>' . htmlspecialchars($orderId) . '</strong> is confirmed for Self-Collection Today between <strong>' . htmlspecialchars($pickupTimeSlot) . '</strong>.</p>
    
                    <p>Please share this <strong>OTP</strong> at pickup location: <strong>' . htmlspecialchars($otpCode) . '</strong>.</p>
    
                    <p><br />You can view pick up location by clicking the button below:</p>
    
                    <div style="text-align: center; margin: 20px 0;">
                        <a href="' . htmlspecialchars($mapLink) . '" style="background-color: #009688; color: #ffffff; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold;" target="_blank">Locate on Map</a>
                    </div>
    
                    <p>Thank you for choosing NRTC Fresh.</p>
    
                    <p style="margin-top: 30px;">Warm regards,<br />
                    <strong>NRTC Fresh Team</strong></p>
                </div>'
        ];
    
        $curl = curl_init();
    
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://wrap.smshub.live/api/APIWrapper',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Cookie: SERVERNAME=s1',
            ],
        ]);
    
        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
    
        // Log response or error
        $logFile = 'selfPickupReadyLog.txt';
        $timestamp = date('Y-m-d H:i:s');
    
        if ($error) {
            error_log("[$timestamp] cURL Error: $error\n", 3, $logFile);
        } else {
            error_log("[$timestamp] API Response: $response\n", 3, $logFile);
        }
    
        return $response;
    }
    
    
    public static function send_self_pickup_order_cancellation(
        $userName,
        $phone,
        $email,
        $orderId,
        $pickupDateFormatted, // e.g., "27Jun25"
        $pickupStartTime,     // e.g., "15:00"
        $pickupEndTime        // e.g., "17:00"
    ) {
        $payload = [
            "WrapperApiKey" => "51beefcdf7c3a58f396d48447f58a88667328b8f",
            "smssenderid" => "NRTC FRESH",
            "smsmobilenumber" => $phone,
            "smstext" => "We regret to inform that your Order# $orderId is cancelled since not collected on $pickupDateFormatted between $pickupStartTime & $pickupEndTime. Hope to serve you soon",
            "Toemail" => $email,
            "emailsubject" => "NRTC Self-Pickup Order Cancelled",
            "emailtemplateid" => "NRTC",
            "emailtext" => '
                <div style="font-size: 16px; line-height: 1.6; color: #333; font-family: Arial, sans-serif;">
                    <h2 style="text-align: center; color: #f57c00; margin-top: 0;">NRTC Self-Pickup Order Cancelled</h2>
    
                    <p>Dear <strong>' . htmlspecialchars($userName) . '</strong>,</p>
    
                    <p>We regret to inform that your <strong>#' . htmlspecialchars($orderId) . '</strong> is cancelled since not collected on 
                    <strong>' . htmlspecialchars($pickupDateFormatted) . '</strong> between 
                    <strong>' . htmlspecialchars($pickupStartTime) . ' & ' . htmlspecialchars($pickupEndTime) . '</strong>.</p>
    
                    <p>We appreciate your trust in NRTC Fresh and look forward to serving you again soon.</p>
    
                    <p style="margin-top: 30px;">Warm regards,<br />
                    <strong>NRTC Fresh Team</strong></p>
                </div>'
        ];
    
        $curl = curl_init();
    
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://wrap.smshub.live/api/APIWrapper',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Cookie: SERVERNAME=s1',
            ],
        ]);
    
        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
    
        // Log it
        $logFile = 'selfPickupCancellationLog.txt';
        $timestamp = date('Y-m-d H:i:s');
    
        if ($error) {
            error_log("[$timestamp] cURL Error: $error\n", 3, $logFile);
        } else {
            error_log("[$timestamp] API Response: $response\n", 3, $logFile);
        }
    
        return $response;
    }


    
    
    public static function send_self_pickup_whatsapp_template($whatsappNumber, $orderNo, $pickupDate, $pickupTime, $otpCode)
    {
        $payload = [
            "to" => $whatsappNumber,
            "recipient_type" => "individual",
            "type" => "template",
            "template" => [
                "language" => [
                    "policy" => "deterministic",
                    "code" => "en"
                ],
                "name" => "self_collection_clone",
                "components" => [
                    [
                        "type" => "body",
                        "parameters" => [
                            [
                                "type" => "text",
                                "text" => $orderNo
                            ],
                            [
                                "type" => "text",
                                "text" => $pickupDate
                            ],
                            [
                                "type" => "text",
                                "text" => $pickupTime
                            ],
                            [
                                "type" => "text",
                                "text" => $otpCode
                            ]
                        ]
                    ]
                ]
            ]
        ];
    
        $curl = curl_init();
    
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://wabacrmapi.elastic.ae/api/meta/v19.0/571247972744675/messages',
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
                'Authorization: Bearer maGisMf10eUMFa6k2RziR3D68dfw8iOkzsDvOnrJRjREFTSA8VU5ERVJTQ09SRQ7DFsRorU9l3xryehIgd8Jcx2kCHCJs5WYREFTSAmZBUYt7ELSlQYYfqFkxjukxP2vREFTSA7GjFtIx0Pn79jXcP2iG1knugwp1gOu42KYsjQRH418CFF5TBZp6pvgtsHMi6aipQRCyajKBG9WKJbv6dxvJFFk3hQRbbTkI9e5dBIt2rENQCJsmMhREFTSAptvvNXcsSg'
            ],
        ]);
    
        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
    
        // Logging
        $logFile = 'whatsappSelfPickupLog.txt';
        $timestamp = date('Y-m-d H:i:s');
    
        if ($error) {
            error_log("[$timestamp] cURL Error: $error\n", 3, $logFile);
        } else {
            error_log("[$timestamp] API Response: $response\n", 3, $logFile);
        }
    
        return $response;
    }
    
    public static function send_self_pickup_cancellation_whatsapp_template(
        $whatsappNumber,
        $orderNo,
        $pickupDate,
        $pickupTimeSlot
    ) {
        $payload = [
            "to" => $whatsappNumber,
            "recipient_type" => "individual",
            "type" => "template",
            "template" => [
                "language" => [
                    "policy" => "deterministic",
                    "code" => "en"
                ],
                "name" => "self_collection_cancelled",
                "components" => [
                    [
                        "type" => "body",
                        "parameters" => [
                            [
                                "type" => "text",
                                "text" => $orderNo
                            ],
                            [
                                "type" => "text",
                                "text" => $pickupDate
                            ],
                            [
                                "type" => "text",
                                "text" => $pickupTimeSlot
                            ]
                        ]
                    ]
                ]
            ]
        ];
    
        $curl = curl_init();
    
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://wabacrmapi.elastic.ae/api/meta/v19.0/571247972744675/messages',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer maGisMf10eUMFa6k2RziR3D68dfw8iOkzsDvOnrJRjREFTSA8VU5ERVJTQ09SRQ7DFsRorU9l3xryehIgd8Jcx2kCHCJs5WYREFTSAmZBUYt7ELSlQYYfqFkxjukxP2vREFTSA7GjFtIx0Pn79jXcP2iG1knugwp1gOu42KYsjQRH418CFF5TBZp6pvgtsHMi6aipQRCyajKBG9WKJbv6dxvJFFk3hQRbbTkI9e5dBIt2rENQCJsmMhREFTSAptvvNXcsSg'
            ],
        ]);
    
        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
    
        // Logging
        $logFile = 'whatsappSelfPickupCancellationLog.txt';
        $timestamp = date('Y-m-d H:i:s');
    
        if ($error) {
            error_log("[$timestamp] cURL Error: $error\n", 3, $logFile);
        } else {
            error_log("[$timestamp] API Response: $response\n", 3, $logFile);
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
   
    // public static function notify_me_notification($product)
    // {
    //     if ($product->current_stock > 0) {
    //         $notifications = NotifyMe::where('product_id', $product->id)
    //                                  ->where('notified', 0)
    //                                  ->get();
    
    //         $variants = json_decode($product->variation, true); // For variant comparison
    
    //         foreach ($notifications as $req) {
    //             // If product is simple (no variant), or variant exists and is in stock
    //             $validVariant = true;
    
    //             if ($req->variant_skucode && !empty($variants)) {
    //                 $match = collect($variants)->firstWhere('sku', $req->variant_skucode);
    //                 $validVariant = $match && $match['qty'] > 0;
    //             }
    
    //             if ($validVariant && $req->customer_id) {
    //                 $user = User::find($req->customer_id);
    
    //                 if ($user && $user->cm_firebase_token) {
    //                     $data = [
    //                         'title'       => $product->name, 
    //                         'description' => "🎉 Good news! {$product->name} is back in stock! 🛒 Tap to shop now!", 
    //                         'order_id'    => '',
    //                         'image' => env('APP_URL') . '/' . \App\CPU\ProductManager::product_image_path('thumbnail') . '/' . $product->thumbnail,

    //                     ];
    
    //                     Helpers::send_push_notif_to_device($user->cm_firebase_token, $data);
    //                 }
    
    //                 $req->notified = 1;
    //                 $req->save();
    //             }
    //         }
    //     }
    // }
    
    public static function notify_me_notification($product)
    {
        try {
            \Log::channel('notifyme')->info("NotifyMe Start: Product ID {$product->id}");
    
            if ($product->current_stock > 0) {
    
                $notifications = NotifyMe::where('product_id', $product->id)
                    ->where('notified', 0)
                    ->get();
    
                \Log::channel('notifyme')->info("Found notifications: " . $notifications->count());
    
                $variants = json_decode($product->variation, true) ?? [];
    
                foreach ($notifications as $req) {
    
                    \Log::channel('notifyme')->info("Checking request ID {$req->id}");
    
                    $validVariant = true;
    
                    if (!empty($req->variant_skucode) && !empty($variants)) {
    
                        $match = collect($variants)->firstWhere('sku', $req->variant_skucode);
    
                        if (!$match) {
                            \Log::channel('notifyme')->warning("Variant not found: {$req->variant_skucode}");
                            $validVariant = false;
                        } else {
                            $qty = $match['qty'] ?? 0;
                            $validVariant = $qty > 0;
                        }
                    }
    
                    if ($validVariant && $req->customer_id) {
    
                        $user = User::find($req->customer_id);
    
                        if (!$user) {
                            \Log::channel('notifyme')->warning("User not found: {$req->customer_id}");
                            continue;
                        }
    
                        if ($user->cm_firebase_token) {
    
                            $imageUrl = url(\App\CPU\ProductManager::product_image_path('thumbnail') . '/' . $product->thumbnail);
    
                            $data = [
                                'title'       => $product->name,
                                'description' => "🎉 Good news! {$product->name} is back in stock!",
                                'order_id'    => '',
                                'image'       => $imageUrl,
                            ];
                            \Log::channel('notifyme')->info("Image URL: " . $imageUrl);

                            \Log::channel('notifyme')->info("Sending push notification to user ID {$user->id}");
    
                            Helpers::send_push_notif_to_device($user->cm_firebase_token, $data);
                        }
    
                        $req->notified = 1;
                        $req->save();
                    }
                }
            }
    
        } catch (\Exception $e) {
            \Log::channel('notifyme')->error("NotifyMe ERROR: " . $e->getMessage());
            \Log::channel('notifyme')->error($e->getTraceAsString());
        }
    }

    
    public static function check_status_phone_pe_api($current_merchant_id,$transaction_id,$access_token){
        
        
        
        $phonepe=Helpers::get_business_settings('phonepe');
        $phonepe_version = $phonepe['version'] ?? 'v2';
        $salt_key_index=$phonepe['phonepe_salt_key_index'];
        $salt_key=$phonepe['phonepe_salt_key'];
        $production_url=$phonepe['phonepe_url'];
        $production_end_url=$phonepe['phonepe_end_point_url'];
        $access_token_url = $phonepe['token_url'];
        $order_status_check_url = $phonepe['status_check_url'];
        
        if($phonepe_version == 'v1'){
            $current_merchant_id = $phonepe['phonepe_merchant_id'];
            $url=$current_merchant_id.'/'.$transaction_id;
        
            
            $str=str_replace('pay', 'status', $production_url);
            $sample='/pg/v1/status/'.$url.''.$salt_key;
            $hash_data=hash('sha256', $sample);
            $x_verify=$hash_data.'###1';
            
            $curl = curl_init();
    
            curl_setopt_array($curl, array(
              CURLOPT_URL => $str.'/'.$url,
              CURLOPT_RETURNTRANSFER => true,
              CURLOPT_ENCODING => '',
              CURLOPT_MAXREDIRS => 10,
              CURLOPT_TIMEOUT => 0,
              CURLOPT_FOLLOWLOCATION => true,
              CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
              CURLOPT_CUSTOMREQUEST => 'GET',
              CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'accept: application/json',
                'X-VERIFY: '.$x_verify.'',
                'X-MERCHANT-ID: '.$current_merchant_id.''
              ),
            ));
            
            $response = curl_exec($curl);
            
            curl_close($curl);
            return $response;
        }else{
            
            $curl = curl_init();

            curl_setopt_array($curl, array(
              CURLOPT_URL => $order_status_check_url.'/'.$current_merchant_id.'/status?details=false',
              //CURLOPT_URL => 'https://api.phonepe.com/apis/pg/checkout/v2/order/'.$current_merchant_id.'/status?details=false',
              CURLOPT_RETURNTRANSFER => true,
              CURLOPT_ENCODING => '',
              CURLOPT_MAXREDIRS => 10,
              CURLOPT_TIMEOUT => 0,
              CURLOPT_FOLLOWLOCATION => true,
              CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
              CURLOPT_CUSTOMREQUEST => 'GET',
              CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Authorization: O-Bearer '.$access_token
              ),
            ));
            
            $response = curl_exec($curl);
            
            curl_close($curl);
            return $response;
        }
        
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
    $local = Helpers::default_lang()  ?? 'en';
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

if (!function_exists('refund_status_history')) {
    function refund_status_history($orderDetailId, $status)
    {
        return \App\Model\RefundStatus::where('refund_request_id', $orderDetailId)
            ->where('status', $status)
            ->latest('created_at')
            ->value('created_at');
    }
}

if (!function_exists('replacement_status_history')) {
    function replacement_status_history($orderDetailId, $status)
    {
        return \App\Model\ReplaceableRequest::where('replaceable_request_id', $orderDetailId)
            ->where('status', $status)
            ->latest('created_at')
            ->value('created_at');
    }
}




