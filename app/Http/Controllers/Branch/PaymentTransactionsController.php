<?php

namespace App\Http\Controllers\Branch;

use App\CPU\Helpers;
use App\CPU\ImageManager;
use App\Http\Controllers\Controller;
use App\Model\Banner;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Model\Branch;
use App\Model\AdcbPaymentTransactions;
use Illuminate\Support\Str;
use Session;
use Rap2hpoutre\FastExcel\FastExcel;
use App\Model\AdcbWalletPaymentTransactions;

class PaymentTransactionsController extends Controller
{
    private $base_url;
    private $app_key;
    private $app_secret;

    public function __construct()
    {
        $config=\App\CPU\Helpers::get_business_settings('adcb');
        // You can import it from your Database
        $hyperpay_app_key = $config['api_key']; // hyperpay Merchant API APP KEY
        $hyperpay_app_secret = $config['api_secret']; // hyperpay Merchant API APP SECRET
        $hyperpay_base_url = ($config['environment'] == 'live') ? 'https://prod.emea.api.fiservapps.com/exp/v1/checkouts' : 'https://prod.emea.api.fiservapps.com/sandbox/exp/v1/checkouts';
        $hyperpay_order_base_url = ($config['environment'] == 'live') ? 'https://prod.emea.api.fiservapps.com/ipp/payments-gateway/v2/orders/' : 'https://prod.emea.api.fiservapps.com/sandbox/ipp/payments-gateway/v2/orders/';

        $this->app_key = $hyperpay_app_key;
        $this->app_secret = $hyperpay_app_secret;
        $this->base_url = $hyperpay_base_url;
        $this->order_base_url = $hyperpay_order_base_url;
    }
    
    public function adcb_index(Request $request){
       
        $type = $request->get('type') ?? '';
        $from = $request->get('from') ?? '';
        $to = $request->get('to') ?? '';
        $search = $request->get('search') ?? '';
        $key = $request['search'] ? explode(' ', $request['search']) : '';
        
        try{
            
            $adcb_transactions = AdcbPaymentTransactions::leftJoin('orders', DB::raw("REPLACE(orders.transaction_ref, 'ADCB_', '')"), '=', 'adcb_payment_transactions.transaction_ref')
                                ->with('customer')
                                ->when($type != 'all' && !empty($type), function ($q) use ($type) {
                                    $q->where('adcb_payment_transactions.transaction_status', $type);
                                })
                                ->when(!empty($from) && !empty($to), function($dateQuery) use($from, $to) {
                                    $dateQuery->whereDate('adcb_payment_transactions.created_at', '>=', $from)
                                              ->whereDate('adcb_payment_transactions.created_at', '<=', $to);
                                })
                                ->when($request->has('search') && $search!=null,function ($q) use ($key) {
                                    $q->where(function($qq) use ($key){
                                        foreach ($key as $value) {
                                            $qq->where('adcb_payment_transactions.id', 'like', "%{$value}%")
                                                ->orWhere('adcb_payment_transactions.transaction_ref', 'like', "%{$value}%");
                                        }});
                                })
                                ->select('adcb_payment_transactions.*', 'orders.id as order_order_id',) // Select necessary fields
                                ->latest('adcb_payment_transactions.created_at')
                                ->paginate(Helpers::pagination_limit())
                                ->appends([
                                    'search' => $request['search'],
                                    'filter' => $request['filter'],
                                    'from' => $request['from'],
                                    'to' => $request['to'],
                                    'type' => $request['type']
                                ]);
            
            return view('branch-views.payment-transactions.adcb.adcb-list',compact('from','to','type','adcb_transactions','search'));
        } catch(\Exception $ex){
            return $ex->getMessage();
        }
        
    }
    
    
   public function adcb_transactions_export(Request $request)
{
    $type = $request->get('type') ?? '';
    $from = $request->get('from') ?? '';
    $to = $request->get('to') ?? '';
    $search = $request->get('search') ?? '';
    $key = $request['search'] ? explode(' ', $request['search']) : '';

    $adcb_transactions = AdcbPaymentTransactions::leftJoin('orders', DB::raw("REPLACE(orders.transaction_ref, 'ADCB_', '')"), '=', 'adcb_payment_transactions.transaction_ref')
        ->with('customer')
        ->when($type != 'all' && !empty($type), function ($q) use ($type) {
            $q->where('adcb_payment_transactions.transaction_status', $type);
        })
        ->when(!empty($from) && !empty($to), function ($dateQuery) use ($from, $to) {
            $dateQuery->whereDate('adcb_payment_transactions.created_at', '>=', $from)
                ->whereDate('adcb_payment_transactions.created_at', '<=', $to);
        })
        ->when(!empty($search), function ($q) use ($key) {
            $q->where(function ($qq) use ($key) {
                foreach ($key as $value) {
                    $qq->where('adcb_payment_transactions.id', 'like', "%{$value}%")
                        ->orWhere('adcb_payment_transactions.transaction_ref', 'like', "%{$value}%");
                }
            });
        })
        ->select(
            'adcb_payment_transactions.id',
            'adcb_payment_transactions.transaction_ref',
            'adcb_payment_transactions.order_id',
            DB::raw("COALESCE(orders.id, '') as order_order_id"),
            'adcb_payment_transactions.created_at',
            'adcb_payment_transactions.order_amount',
            'adcb_payment_transactions.transaction_status',
            'adcb_payment_transactions.apiTransactionId',
            'adcb_payment_transactions.approvalcode',
            'adcb_payment_transactions.CardNo',
            DB::raw("CONCAT(users.f_name, ' ', users.l_name) as customer_name"),
            'users.email',
            'users.phone'
        )
        ->leftJoin('users', 'adcb_payment_transactions.customer_id', '=', 'users.id')
        ->latest('adcb_payment_transactions.created_at')
        ->get();

    $storage = [];
    foreach ($adcb_transactions as $item) {
        $storage[] = [
            'Transaction ID' => $item->id,
            'Transaction Ref' => $item->transaction_ref,
            'Order ID' => $item->order_id,
            'Order Link' => $item->order_order_id ? route('branch.orders.details', ['id' => $item->order_order_id]) : '',
            'Transaction Date' => date('d M Y, h:i A', strtotime($item->created_at)),
            'Order Amount' => $item->order_amount,
            'Status' => $this->formatStatus($item->transaction_status),
            'Customer Name' => $item->customer_name,
            'Customer Email' => $item->email,
            'Customer Phone' => $item->phone,
            'API Transaction ID' => $item->apiTransactionId ?? '',
            'Approval Code' => $item->approvalcode ?? '',
            'Card No' => $item->CardNo ?? '',
        ];
    }
        return (new FastExcel($storage))->download('ADCB_transaction_excel.xlsx');
    }
    
    
    
    private function formatStatus($status)
    {
        return match ($status) {
            'Y' => 'Success',
            'N' => 'Failed',
            'RF' => 'Refund Failed',
            default => 'Refund',
        };
    }
    
    
    public function adcb_refund_callback(Request $request){
        try{
            
            $refund_amount = $request->refund_amount;
            $orderId = $request->order_id;
            $apiKey = $this->app_key;
            $secret = $this->app_secret;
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
              CURLOPT_URL => $this->order_base_url . $orderId,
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
                        
                    }else{
                        $errorMessage = $response['errorMessage'] ?? 'Transaction failed. Please try again.';
                        Toastr::error($errorMessage);
                        return back();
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
                   
                   
                    Toastr::success($response['transactionStatus']);
                    return back();
                    
                    return $response['approvalCode'] ?? 'No approval code available';
                } else {
                    $errorMessage = $response['errorMessage'] ?? 'Transaction failed. Please try again.';
                    Toastr::error($errorMessage);
                    return back();
                }
            }
            return response()->json(json_decode($response, true));
        } catch(\Exception $ex){
            error_log("[" . date('Y-m-d H:i:s') . "] ADCB Checkout error:  " . $ex->getMessage() . PHP_EOL, 3, 'adcbRefundPaymentLog.txt');
    
            return response()->json(['error' => 'Something went wrong', 'message' => $ex->getMessage()], 500);
        }
        
    }
    
      public function get_order_details_callback_wallet($orderId)
{
    
    try {
        $apiKey = $this->app_key;
        $secret = $this->app_secret;
        $clientRequestId = Str::uuid()->toString();
        $timestamp = round(microtime(true) * 1000);
        $rawSignature = $apiKey . $clientRequestId . $timestamp;
        $messageSignature = base64_encode(hash_hmac('sha256', $rawSignature, $secret, true));

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $this->order_base_url . $orderId,
            CURLOPT_RETURNTRANSFER => true,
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

        error_log("[" . date('Y-m-d H:i:s') . "] Hyperpay Checkout response:  " . json_encode($response) . PHP_EOL, 3, 'adcbOrderDetailsPaymentLog.txt');

        $data = json_decode($response, true);

        if ($httpCode !== 200 || !$data) {
            return response()->json(['error' => 'Failed to fetch order details', 'response' => $data], $httpCode);
        }

        // Extract safely
        $transaction = $data['transactions'][0] ?? null;
        $apiTransactionId = $transaction['ipgTransactionId'] ?? null;
        $approvalCode = $transaction['approvalCode'] ?? ($transaction['processor']['authorizationCode'] ?? null);
        $cardNo = null;

        if (isset($transaction['paymentMethodDetails']['paymentCard'])) {
            $bin = $transaction['paymentMethodDetails']['paymentCard']['bin'] ?? '';
            $last4 = $transaction['paymentMethodDetails']['paymentCard']['last4'] ?? '';
            $cardNo = $bin . '******' . $last4;
        }

        // Only update if we have valid transaction ID
        if ($apiTransactionId) {
            \DB::table('adcb_wallet_payment_transactions')
                ->where('transaction_ref', $orderId)
                ->update([
                    'apiTransactionId' => $apiTransactionId,
                    'approvalcode' => $approvalCode,
                    'CardNo' => $cardNo,
                ]);
        } else {
            error_log("[" . date('Y-m-d H:i:s') . "] Missing transaction data for orderId: $orderId" . PHP_EOL, 3, 'adcbOrderDetailsPaymentLog.txt');
        }

        return response()->json($data);
    } catch (\Exception $ex) {
        error_log("[" . date('Y-m-d H:i:s') . "] Hyperpay Checkout error:  " . $ex->getMessage() . PHP_EOL, 3, 'adcbOrderDetailsPaymentLog.txt');

        return response()->json(['error' => 'Something went wrong', 'message' => $ex->getMessage()], 500);
    }
}
    
  public function get_order_details_callback($orderId)
{
    try {
        $apiKey = $this->app_key;
        $secret = $this->app_secret;
        $clientRequestId = Str::uuid()->toString();
        $timestamp = round(microtime(true) * 1000);
        $rawSignature = $apiKey . $clientRequestId . $timestamp;
        $messageSignature = base64_encode(hash_hmac('sha256', $rawSignature, $secret, true));

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $this->order_base_url . $orderId,
            CURLOPT_RETURNTRANSFER => true,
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

        error_log("[" . date('Y-m-d H:i:s') . "] Hyperpay Checkout response:  " . json_encode($response) . PHP_EOL, 3, 'adcbOrderDetailsPaymentLog.txt');

        $data = json_decode($response, true);

        if ($httpCode !== 200 || !$data || !isset($data['transactions'])) {
            return response()->json(['error' => 'Failed to fetch order details', 'response' => $data], $httpCode);
        }

        $updated = false;

        foreach ($data['transactions'] as $transaction) {
            $responseCode = $transaction['processor']['responseCode'] ?? null;
            $transactionType = strtoupper($transaction['transactionType'] ?? '');

            if ($responseCode === '00' && $transactionType === 'SALE') {
                $apiTransactionId = $transaction['ipgTransactionId'] ?? null;
                $approvalCode = $transaction['approvalCode'] ?? ($transaction['processor']['authorizationCode'] ?? null);

                $cardNo = null;
                if (isset($transaction['paymentMethodDetails']['paymentCard'])) {
                    $bin = $transaction['paymentMethodDetails']['paymentCard']['bin'] ?? '';
                    $last4 = $transaction['paymentMethodDetails']['paymentCard']['last4'] ?? '';
                    $cardNo = $bin . '******' . $last4;
                }

                if ($apiTransactionId) {
                    \DB::table('adcb_payment_transactions')
                        ->where('transaction_ref', $orderId)
                        ->update([
                            'apiTransactionId' => $apiTransactionId,
                            'approvalcode' => $approvalCode,
                            'CardNo' => $cardNo,
                        ]);

                    $updated = true;
                    break;
                }
            }
        }

        if (!$updated) {
            error_log("[" . date('Y-m-d H:i:s') . "] No valid SALE transaction with responseCode '00' for orderId: $orderId" . PHP_EOL, 3, 'adcbOrderDetailsPaymentLog.txt');
        }

        return response()->json($data);
    } catch (\Exception $ex) {
        error_log("[" . date('Y-m-d H:i:s') . "] Hyperpay Checkout error:  " . $ex->getMessage() . PHP_EOL, 3, 'adcbOrderDetailsPaymentLog.txt');
        return response()->json(['error' => 'Something went wrong', 'message' => $ex->getMessage()], 500);
    }
}


      
      
    public function get_order_details_callback_old($orderId)
{
    
    try {
        $apiKey = $this->app_key;
        $secret = $this->app_secret;
        $clientRequestId = Str::uuid()->toString();
        $timestamp = round(microtime(true) * 1000);
        $rawSignature = $apiKey . $clientRequestId . $timestamp;
        $messageSignature = base64_encode(hash_hmac('sha256', $rawSignature, $secret, true));

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $this->order_base_url . $orderId,
            CURLOPT_RETURNTRANSFER => true,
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

        error_log("[" . date('Y-m-d H:i:s') . "] Hyperpay Checkout response:  " . json_encode($response) . PHP_EOL, 3, 'adcbOrderDetailsPaymentLog.txt');

        $data = json_decode($response, true);

        if ($httpCode !== 200 || !$data) {
            return response()->json(['error' => 'Failed to fetch order details', 'response' => $data], $httpCode);
        }

        // Extract safely
        $transaction = $data['transactions'][0] ?? null;
        $apiTransactionId = $transaction['ipgTransactionId'] ?? null;
        $approvalCode = $transaction['approvalCode'] ?? ($transaction['processor']['authorizationCode'] ?? null);
        $cardNo = null;

        if (isset($transaction['paymentMethodDetails']['paymentCard'])) {
            $bin = $transaction['paymentMethodDetails']['paymentCard']['bin'] ?? '';
            $last4 = $transaction['paymentMethodDetails']['paymentCard']['last4'] ?? '';
            $cardNo = $bin . '******' . $last4;
        }

        // Only update if we have valid transaction ID
        if ($apiTransactionId) {
            \DB::table('adcb_payment_transactions')
                ->where('transaction_ref', $orderId)
                ->update([
                    'apiTransactionId' => $apiTransactionId,
                    'approvalcode' => $approvalCode,
                    'CardNo' => $cardNo,
                ]);
        } else {
            error_log("[" . date('Y-m-d H:i:s') . "] Missing transaction data for orderId: $orderId" . PHP_EOL, 3, 'adcbOrderDetailsPaymentLog.txt');
        }

        return response()->json($data);
    } catch (\Exception $ex) {
        error_log("[" . date('Y-m-d H:i:s') . "] Hyperpay Checkout error:  " . $ex->getMessage() . PHP_EOL, 3, 'adcbOrderDetailsPaymentLog.txt');

        return response()->json(['error' => 'Something went wrong', 'message' => $ex->getMessage()], 500);
    }
}
    
    public function get_order_details_callbackOld($orderId)
    {
        
        try {
            $apiKey = $this->app_key;
            $secret = $this->app_secret;
            $clientRequestId = Str::uuid()->toString();
            $timestamp = round(microtime(true) * 1000);
            $rawSignature = $apiKey . $clientRequestId . $timestamp;
            $messageSignature = base64_encode(hash_hmac('sha256', $rawSignature, $secret, true));
            
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $this->order_base_url . $orderId,
                CURLOPT_RETURNTRANSFER => true,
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
            
            error_log("[" . date('Y-m-d H:i:s') . "] Hyperpay Checkout response:  " . json_encode($response) . PHP_EOL, 3, 'adcbOrderDetailsPaymentLog.txt');
    
            if ($httpCode !== 200) {
                return response()->json(['error' => 'Failed to fetch order details', 'response' => json_decode($response, true)], $httpCode);
            }
    
            return response()->json(json_decode($response, true));
    
        } catch (\Exception $ex) {
            error_log("[" . date('Y-m-d H:i:s') . "] Hyperpay Checkout error:  " . $ex->getMessage() . PHP_EOL, 3, 'adcbOrderDetailsPaymentLog.txt');
    
            return response()->json(['error' => 'Something went wrong', 'message' => $ex->getMessage()], 500);
        }
    }
    
    
    
    public function adcb_wallet_index(Request $request){
       
        $type = $request->get('type') ?? '';
        $from = $request->get('from') ?? '';
        $to = $request->get('to') ?? '';
        $search = $request->get('search') ?? '';
        $key = $request['search'] ? explode(' ', $request['search']) : '';
        
        try{
            $adcb_transactions = AdcbWalletPaymentTransactions::leftJoin('orders', DB::raw("REPLACE(orders.transaction_ref, 'ADCB_', '')"), '=', 'adcb_wallet_payment_transactions.transaction_ref')
                                ->with('customer')
                                ->when($type != 'all' && !empty($type), function ($q) use ($type) {
                                    $q->where('adcb_wallet_payment_transactions.transaction_status', $type);
                                })
                                ->when(!empty($from) && !empty($to), function($dateQuery) use($from, $to) {
                                    $dateQuery->whereDate('adcb_wallet_payment_transactions.created_at', '>=', $from)
                                              ->whereDate('adcb_wallet_payment_transactions.created_at', '<=', $to);
                                })
                                ->when($request->has('search') && $search!=null,function ($q) use ($key) {
                                    $q->where(function($qq) use ($key){
                                        foreach ($key as $value) {
                                            $qq->where('adcb_wallet_payment_transactions.id', 'like', "%{$value}%")
                                                ->orWhere('adcb_wallet_payment_transactions.transaction_ref', 'like', "%{$value}%");
                                        }});
                                })
                                ->select('adcb_wallet_payment_transactions.*', 'orders.id as order_order_id',) // Select necessary fields
                                ->latest('adcb_wallet_payment_transactions.created_at')
                                ->paginate(Helpers::pagination_limit())
                                ->appends([
                                    'search' => $request['search'],
                                    'filter' => $request['filter'],
                                    'from' => $request['from'],
                                    'to' => $request['to'],
                                    'type' => $request['type']
                                ]);
           
            return view('branch-views.payment-transactions.adcb.adcb-wallet-list',compact('from','to','type','adcb_transactions','search'));
        } catch(\Exception $ex){
            return $ex->getMessage();
        }
        
    }
    
    
    public function adcb_wallet_transactions_export(Request $request)
{
    $type = $request->get('type') ?? '';
    $from = $request->get('from') ?? '';
    $to = $request->get('to') ?? '';
    $search = $request->get('search') ?? '';
    $key = $request['search'] ? explode(' ', $request['search']) : '';

    $adcb_transactions = AdcbWalletPaymentTransactions::leftJoin('orders', DB::raw("REPLACE(orders.transaction_ref, 'ADCB_', '')"), '=', 'adcb_wallet_payment_transactions.transaction_ref')
        ->with('customer')
        ->when($type != 'all' && !empty($type), function ($q) use ($type) {
            $q->where('adcb_wallet_payment_transactions.transaction_status', $type);
        })
        ->when(!empty($from) && !empty($to), function ($dateQuery) use ($from, $to) {
            $dateQuery->whereDate('adcb_wallet_payment_transactions.created_at', '>=', $from)
                ->whereDate('adcb_wallet_payment_transactions.created_at', '<=', $to);
        })
        ->when(!empty($search), function ($q) use ($key) {
            $q->where(function ($qq) use ($key) {
                foreach ($key as $value) {
                    $qq->where('adcb_wallet_payment_transactions.id', 'like', "%{$value}%")
                        ->orWhere('adcb_wallet_payment_transactions.transaction_ref', 'like', "%{$value}%");
                }
            });
        })
        ->select(
            'adcb_wallet_payment_transactions.id',
            'adcb_wallet_payment_transactions.transaction_ref',
            'adcb_wallet_payment_transactions.order_id',
            DB::raw("COALESCE(orders.id, '') as order_order_id"),
            'adcb_wallet_payment_transactions.created_at',
            'adcb_wallet_payment_transactions.order_amount',
            'adcb_wallet_payment_transactions.transaction_status',
            'adcb_wallet_payment_transactions.apiTransactionId',
            'adcb_wallet_payment_transactions.approvalcode',
            'adcb_wallet_payment_transactions.CardNo',
            DB::raw("CONCAT(users.f_name, ' ', users.l_name) as customer_name"),
            'users.email',
            'users.phone'
        )
        ->leftJoin('users', 'adcb_wallet_payment_transactions.customer_id', '=', 'users.id')
        ->latest('adcb_wallet_payment_transactions.created_at')
        ->get();

    $storage = [];

    foreach ($adcb_transactions as $item) {
        $storage[] = [
            'Transaction ID' => $item->id,
            'Transaction Ref' => $item->transaction_ref,
            'Order ID' => $item->order_id,
            'Order Link' => $item->order_order_id ? route('branch.orders.details', ['id' => $item->order_order_id]) : '',
            'Transaction Date' => date('d M Y, h:i A', strtotime($item->created_at)),
            'Order Amount' => $item->order_amount,
            'Status' => $this->formatStatus($item->transaction_status),
            'Customer Name' => $item->customer_name ?? '',
            'Customer Email' => $item->email ?? '',
            'Customer Phone' => $item->phone ?? '',
            'API Transaction ID' => $item->apiTransactionId ?? '',
            'Approval Code' => $item->approvalcode ?? '',
            'Card No' => $item->CardNo ?? '',
        ];
    }

        return (new FastExcel($storage))->download('ADCB_wallet_transaction_excel.xlsx');
    }
  
}
