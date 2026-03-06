<?php

namespace App\Http\Controllers;

use App\CPU\CartManager;
use App\CPU\Helpers;
use App\CPU\OrderManager;
use App\Model\Order;
use App\Model\Product;
use App\Model\OrderTransaction;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Razorpay\Api\Api;
use Redirect;
use Session;
use App\Model\Cart;
use App\Model\CartShipping;

class RazorPayController extends Controller
{
    public function payWithRazorpay()
    {
        return view('razor-pay');
    }

    public function payment(Request $request)
    {
        // Log incoming request
        error_log(
            "[" . date('Y-m-d H:i:s') . "] Razorpay Payment Request: " . 
            json_encode($request->all(), JSON_PRETTY_PRINT) . PHP_EOL,
            3,
            storage_path('logs/razorpay_payment_log.txt')
        );
    
        try {
            $api = new Api(config('razor.razor_key'), config('razor.razor_secret'));
    
            // Log fetch attempt
            error_log(
                "[" . date('Y-m-d H:i:s') . "] Fetching Payment ID: " . $request['razorpay_payment_id'] . PHP_EOL,
                3,
                storage_path('logs/razorpay_payment_log.txt')
            );
    
            $payment = $api->payment->fetch($request['razorpay_payment_id']);
    
            if (!empty($request['razorpay_payment_id'])) {
    
                // Log capture attempt
                error_log(
                    "[" . date('Y-m-d H:i:s') . "] Capturing Payment: " . json_encode($payment, true) . PHP_EOL,
                    3,
                    storage_path('logs/razorpay_payment_log.txt')
                );
    
                $response = $payment->capture(['amount' => $payment['amount']]);
    
                // Log successful capture
                error_log(
                    "[" . date('Y-m-d H:i:s') . "] Payment Captured: " . json_encode($response, true) . PHP_EOL,
                    3,
                    storage_path('logs/razorpay_payment_log.txt')
                );
    
                $unique_id = OrderManager::gen_unique_id();
                $order_ids = [];
    
                foreach (CartManager::get_cart_group_ids() as $group_id) {
                    $cart = Cart::where('cart_group_id', $group_id)->first();
                    session()->put('self_shipping_type', isset($cart->self_shipping_type) ? $cart->self_shipping_type : 'delivery');
                    $CartShipping = CartShipping::where('cart_group_id', $group_id)->first();
                    $data = [
                        'payment_method' => 'razor_pay',
                        'order_status' => 'confirmed',
                        'payment_status' => 'paid',
                        'transaction_ref' => $response['id'],
                        'order_group_id' => $unique_id,
                        'cart_group_id' => $group_id,
                        'order_from' => 'WEB',
                        'delivery_date' => $CartShipping['delivery_date']??null,
                        'time_slot_id' => $CartShipping['time_slot_id']??null,
                        'express_order'=>$CartShipping['express_delivery']??null,
                    ];
    
                    // Log each order creation
                    error_log(
                        "[" . date('Y-m-d H:i:s') . "] Creating Order for Group {$group_id}: " . 
                        json_encode($data, true) . PHP_EOL,
                        3,
                        storage_path('logs/razorpay_payment_log.txt')
                    );
    
                    $order_id = OrderManager::generate_order($data);
                    $order_ids[] = $order_id;
                }
            }
    
            CartManager::cart_clean();
    
        } catch (\Exception $exception) {
    
            // Log the full exception
            error_log(
                "[" . date('Y-m-d H:i:s') . "] Razorpay Payment ERROR: " . 
                $exception->getMessage() . 
                " | File: " . $exception->getFile() .
                " | Line: " . $exception->getLine() .
                " | Request: " . json_encode($request->all(), true) .
                PHP_EOL,
                3,
                storage_path('logs/razorpay_payment_log.txt')
            );
    
            Toastr::error('Payment process failed');
            return back();
        }
    
        // Log success
        error_log(
            "[" . date('Y-m-d H:i:s') . "] Payment Process Completed Successfully." . PHP_EOL,
            3,
            storage_path('logs/razorpay_payment_log.txt')
        );
    
        if (session()->has('payment_mode') && session('payment_mode') == 'app') {
            return redirect()->route('payment-success');
        }
    
        return view(VIEW_FILE_NAMES['order_complete']);
    }


    public function success()
    {
        if (auth('customer')->check()) {
            Toastr::success('Payment success.');
            return redirect('/account-oder');
        }
        return response()->json(['message' => 'Payment succeeded'], 200);
    }

    public function fail()
    {
        if (auth('customer')->check()) {
            Toastr::error('Payment failed.');
            return redirect('/account-oder');
        }
        return response()->json(['message' => 'Payment failed'], 403);
    }
}
