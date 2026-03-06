<?php

namespace App\CPU;

use App\Model\CustomerWalletHistory;
use App\Model\SupportTicket;
use App\Model\Transaction;
use App\Model\BusinessSetting;
use App\Model\WalletTransaction;
use App\Model\LoyaltyPointTransaction;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\CPU\Helpers;
use App\Model\OrderDetail;
use Google\Auth\OAuth2;

class CustomerManager
{
    public static function create_support_ticket($data)
    {
        $support = new SupportTicket();
        $support->customer_id = $data['customer_id'];
        $support->subject = $data['subject'];
        $support->type = $data['type'];
        $support->priority = $data['priority'] ?? 'low';
        $support->description = $data['description'];
        $support->status = $data['status'] ?? 'pending';
        $support->platform = 'app';
        $support->save();

        return $support;
    }
    
    public static function sendSupportTicketNotification($title, $body)
    {
        // 2️⃣ Get Firebase config from DB (same as orders)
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
    
        // 3️⃣ Load your service account (stored JSON)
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
    
        // 6️⃣ Prepare FCM message payload (topic)
        $topic = "admin_support_tickets";
    
        $payload = [
            "message" => [
                "topic" => $topic,
                "notification" => [
                    "title" => $title,
                    "body"  => $body,
                ],
                "data" => [
                    "type" => "support_ticket",
                    "title" => $title,
                    "body" => $body,
                ],
                "webpush" => [
                    "notification" => [
                        "title" => $title,
                        "body" => $body,
                        "icon" => "/firebase-logo.png",
                    ],
                    "fcm_options" => [
                        "link" => "/admin/support-tickets",
                    ],
                ],
            ],
        ];
    
        // 7️⃣ Send request to FCM v1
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
    
        return [
            'topic' => $topic,
            'response' => json_decode($response, true),
            'error' => $error ?: null
        ];
    }

    public static function user_transactions($customer_id, $customer_type)
    {
        return Transaction::where(['payer_id' => $customer_id])->orWhere(['payment_receiver_id' => $customer_type])->get();
    }

    public static function user_wallet_histories($user_id)
    {
        return CustomerWalletHistory::where(['customer_id' => $user_id])->get();
    }

    public static function create_wallet_transaction($user_id, float $amount, $transaction_type, $referance, $order_id=null)
    {
        if(BusinessSetting::where('type','wallet_status')->first()->value != 1) return false;
        $user = User::find($user_id);
        $current_balance = $user->wallet_balance;

        $wallet_transaction = new WalletTransaction();
        $wallet_transaction->user_id = $user->id;
        $wallet_transaction->transaction_id = \Str::uuid();
        $wallet_transaction->reference = $referance;
        $wallet_transaction->transaction_type = $transaction_type;

        $debit = 0.0;
        $credit = 0.0;

        if(in_array($transaction_type, ['add_fund_by_admin','add_fund','order_refund','loyalty_point']))
        {
            $credit = $amount;
            if($transaction_type == 'add_fund')
            {
                $wallet_transaction->admin_bonus = Convert::usd($amount*BusinessSetting::where('type','wallet_add_fund_bonus')->first()->value/100);
            }
            else if($transaction_type == 'loyalty_point')
            {
                $credit = (($amount / BusinessSetting::where('type','loyalty_point_exchange_rate')->first()->value)*Convert::default(1));
                // $credit= $credit*Convert::default(1);
            }
        }
        else if($transaction_type == 'order_place')
        {
            $debit = $amount;
        }
        $wallet_transaction->order_id = $order_id ?? NULL;
        $wallet_transaction->credit = Convert::usd($credit);
        $wallet_transaction->debit = Convert::usd($debit);
        $wallet_transaction->balance = $current_balance + Convert::usd($credit) - Convert::usd($debit);
        $wallet_transaction->created_at = now();
        $wallet_transaction->updated_at = now();
        $user->wallet_balance = $current_balance + Convert::usd($credit) - Convert::usd($debit);

        try{
            DB::beginTransaction();
            $user->save();
            $wallet_transaction->save();
            if($transaction_type == 'add_fund'){
                Helpers::brand_master_order_status_messages('', $user->id, 'wallet_recharge');
            }
            DB::commit();
            if(in_array($transaction_type, ['loyalty_point','order_place','add_fund_by_admin'])) return $wallet_transaction;
            return true;
        }catch(\Exception $ex)
        {
            info($ex);
            DB::rollback();

            return false;
        }
        return false;
    }

    public static function create_loyalty_point_transaction($user_id, $referance, $amount, $transaction_type)
    {
        $settings = array_column(BusinessSetting::whereIn('type',['loyalty_point_status','loyalty_point_exchange_rate','loyalty_point_item_purchase_point'])->get()->toArray(), 'value','type');
        if($settings['loyalty_point_status'] != 1)
        {
            return true;
        }

        $credit = 0;
        $debit = 0;
        $user = User::find($user_id);
        
        $loyalty_point_transaction = new LoyaltyPointTransaction();
        $loyalty_point_transaction->user_id = $user->id;
        $loyalty_point_transaction->transaction_id = \Str::uuid();
        $loyalty_point_transaction->reference = $referance;
        $loyalty_point_transaction->transaction_type = $transaction_type;
        
        if($transaction_type=='order_place')
        {
            $credit = (int)($amount * $settings['loyalty_point_item_purchase_point']/100);
        }
        else if($transaction_type=='point_to_wallet')
        {
            $debit = $amount;
        }else if($transaction_type=='refund_order')
        {
            $debit = $amount;
        } else if($transaction_type == 'point_to_order'){
            $debit = $amount;
        } else if($transaction_type == 'point_refund_canceled'){
            $credit = $amount;
        } else if($transaction_type == 'point_refund_returned'){
            $credit = $amount;
        } else if($transaction_type == 'point_refund_failed'){
            $credit = $amount;
        }
        
        $current_balance = $user->loyalty_point + $credit - $debit;
        $loyalty_point_transaction->balance = $current_balance;
        $loyalty_point_transaction->credit = $credit;
        $loyalty_point_transaction->debit = $debit;
        $loyalty_point_transaction->created_at = now();
        $loyalty_point_transaction->updated_at = now();
        $user->loyalty_point = $current_balance;
        
        try{
            DB::beginTransaction();
            $user->save();
            $loyalty_point_transaction->save();
            DB::commit();
            return true;
        }catch(\Exception $ex)
        {
            info($ex);
            DB::rollback();

            return false;
        }
        return false;
    }

    // public static function count_loyalty_point_for_amount($id)
    // {
    //     $order_details = OrderDetail::find($id);
    //     $loyalty_point_status = Helpers::get_business_settings('loyalty_point_status');
    //     $loyalty_point = 0;
    //     if($loyalty_point_status == 1)
    //     {
    //         $loyalty_point_item_purchase_point = Helpers::get_business_settings('loyalty_point_item_purchase_point');
    //         $subtotal = ($order_details->price * $order_details->qty) - $order_details->discount + $order_details->tax;
            
    //         $loyalty_point = (int)(Convert::default($subtotal) * $loyalty_point_item_purchase_point /100);
            
    //         return $loyalty_point;
    //     }
    //     return $loyalty_point;
    // }
    
    public static function count_loyalty_point_for_amount($id)
    {
        $order_details = OrderDetail::find($id);
        $loyalty_point_status = Helpers::get_business_settings('loyalty_point_status');
        $loyalty_point = 0;
        // if($loyalty_point_status == 1)
        // {
        //     $loyalty_point_item_purchase_point = Helpers::get_business_settings('loyalty_point_item_purchase_point');
        //     $subtotal = ($order_details->price * $order_details->qty) - $order_details->discount + $order_details->tax;
            
        //     $loyalty_point = (int)(Convert::default($subtotal) * $loyalty_point_item_purchase_point /100);
            
        //     return $loyalty_point;
        // }
        if ($loyalty_point_status == 1) {

            $loyalty_point_item_purchase_point =
                Helpers::get_business_settings('loyalty_point_item_purchase_point');
        
            // Original subtotal
            $subtotal = ($order_details->price * $order_details->qty)
                - $order_details->discount
                + $order_details->tax;
        
            // Per item value
            $perItemSubtotal = $subtotal / $order_details->qty;
        
            // Refund subtotal based on partial qty
            $refundSubtotal = $perItemSubtotal * $order_details->refund_qty;
        
            // Loyalty points to deduct for refunded items
            $loyalty_point = (int) (
                Convert::default($refundSubtotal)
                * $loyalty_point_item_purchase_point
                / 100
            );
        
            return $loyalty_point;
        }

        return $loyalty_point;
    }
    
    public static function sendCustomerNotification($title, $body)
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

        // 6️⃣ Build FCM topic message
        $topic = "customer_registration";

        $payload = [
            "message" => [
                "topic" => $topic,
                "notification" => [
                    "title" => $title,
                    "body" => $body,
                ],
                "data" => [
                    "type" => "customer_registration",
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
                        "link" => "/admin/customer/pending-approval"
                    ]
                ]
            ]
        ];

        // 7️⃣ Send FCM Request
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

        return [
            'topic' => $topic,
            'response' => json_decode($response, true),
            'error' => $error ?: null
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
    
    public static function sendOtpWhatsapp($mobileNo, $otp)
    {
        try {
    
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
                    'name'     => 'otp_temp',
                    'language' => 'en',
                    'components' => [
                        [
                            'type' => 'body',
                            'parameters' => [
                                [
                                    'type' => 'text',
                                    'text' => (string) $otp
                                ]
                            ]
                        ],
                        [
                            'type' => 'button',
                            'sub_type' => 'url',
                            'index' => '0',
                            'parameters' => [
                                [
                                    'type' => 'text',
                                    'text' => $otp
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
    
    public static function sendCustomerApproveWhatsapp($mobileNo)
    {
        try {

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
                    'name'      => 'customer_approve', // your new template name
                    'language'  => 'en',
                    'components' => []
                    // no components needed when there are no variables in header/body/buttons
                ],
            ];
    
            // Send WhatsApp message
            $response = Http::withHeaders([
                'QIKCHAT-API-KEY' => $config['authkey'],
                'Content-Type'   => 'application/json',
            ])->post($config['url'], $payload);
            error_log("[" . now() . "] customer-sendOrderStatusWhatsapp" .json_encode($response). PHP_EOL, 3, 'customerapproveLog.txt');
    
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
    
    public static function sendCustomerRejectWhatsapp($mobileNo, $reason)
    {
        try {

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
                    'name'     => 'customer_reject',
                    'language' => 'en',
                    'components' => [
                        [
                            'type'       => 'body',
                            'parameters' => [
                                [
                                    'type' => 'text',
                                    'text' => $reason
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
            error_log("[" . now() . "] customer-sendOrderStatusWhatsapp" .json_encode($response). PHP_EOL, 3, 'customerrejectLog.txt');
    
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
