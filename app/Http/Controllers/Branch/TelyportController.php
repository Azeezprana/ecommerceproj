<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Model\Order;
use App\Model\OrderDetail;
use App\Model\BusinessSetting;
use App\Model\TelyportOrder;
use App\Model\DeliveryMan;
use App\Model\DeliverymanWallet;
use App\Model\DeliveryManTransaction;
use App\CPU\Helpers;
use App\CPU\BackEndHelper;
use App\CPU\TelyportService;
use App\CPU\OrderManager;
use App\CPU\CustomerManager;
use Ramsey\Uuid\Uuid;
use App\CPU\Convert;
use App\Traits\CommonTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Brian2694\Toastr\Facades\Toastr;
use function App\CPU\translate;
use Illuminate\Support\Facades\Log;
use App\Model\Branch;

class TelyportController extends Controller
{
    use CommonTrait;
    public function showForm()
    {
        $orders = Order::where('order_status', '!=', 'delivered')
            ->where(function ($q) {
                $q->whereNull('delivery_service_name')
                  ->orWhere('delivery_service_name', '');
            })
            ->get();
        return view('branch-views.telyport.create', compact('orders'));
    }
    
    public function create(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'package_size' => 'required',
            'urgency_level' => 'required',
            'direction' => 'required',
            'dimensions' => 'required|string',
            'no_of_items' => 'required|integer|min:1',
            'itemTypes' => 'required|array',
            'isFragile' => 'required|in:true,false',
            'isSecure' => 'required|in:true,false',
            'message' => 'nullable|string',
            'instructions' => 'nullable|string',
            'isReadyToShip' => 'required|in:true,false',
            'otp_disable_sender' => 'required|in:true,false',
            'otp_disable_receiver' => 'required|in:true,false',
            'ignore_receiver_check' => 'required|in:true,false',
            'ignore_sender_check' => 'required|in:true,false',
        ]);
        
        // Check if Telyport order already exists
        $existingTelyportOrder = TelyportOrder::where('nrtc_order_id', $request->order_id)->first();
        if ($existingTelyportOrder) {
            // You can return with a message or redirect
            return redirect()->back()->with('error', 'Telyport order already exists for this order.');
        }
        
        
        $order = Order::findOrFail($request->order_id);
        $address = json_decode($order->shipping_address_data, true);
        $branch = Branch::find($order->branch_id ?? 1);
        $payload = [
            // "dropAddress" => [
            //     "address"   => $address['address'] ?? '',
            //     "house_no"  => $address['falt_no'] ?? '',
            //     "landmark"  => $address['land_mark'] ?? '',
            //     "lat"       => (float) $address['latitude'],
            //     "lng"       => (float) $address['longitude'],
            //     "pincode"   => $address['zip'] ?? '',
            // ],
            "dropAddress" => [
                "address" => $address['address'] ?? '',
                "house_no" => $address['falt_no'] ?? '',
                "landmark" => $address['land_mark'] ?? '',
                "lat" => 12.9121,
                "lng" => 77.6139,
                "pincode" => $address['zip'] ?? ''
            ],
            "pickAddress" => [
                "address" => $branch->street_address.','.$branch->street_address_line_2.','.$branch->city.','.$branch->state,
                "house_no" => $branch->street_address,
                "landmark" => $branch->street_address_line_2,
                "lat" => 12.9121,
                "lng" => 77.6139,
                "pincode" => $branch->zip_code
            ],
            
            "orderType" => strtoupper($request->direction),
            "pack" => [
                "type" => strtolower($request->package_size),
                "dimensions" => $request->dimensions,
                "isFragile" => $request->isFragile === 'true',
                "isSecure" => $request->isSecure === 'true',
                "itemTypes" => $request->itemTypes,
                "message" => $request->message ?? '',
                "no_of_items" => (int)$request->no_of_items,
            ],
            "paymentMode" => "wallet",
            "walletType" => "business",
            "shipType" => strtoupper($request->urgency_level),
            "businessOrderID" => (string) $order->id,
            // "collectionsAmount" => (float) $order->order_amount,
            "collectionsAmount" => 0,
            "disableOTPVerification" => [
                "receiver" => $request->otp_disable_receiver === 'true',
                "sender" => $request->otp_disable_sender === 'true'
            ],
            "instructions" => $request->instructions ?? '',
            "isReadyToShip" => $request->isReadyToShip === 'true',
            "otps" => [
                "drop" => $order->verification_code,
                "pick" => $order->verification_code,
                "rto" => $order->verification_code
            ],
            "receiver" => [
                "mobileNumber" => $address['phone'] ?? '0000000000',
                "name" => $address['contact_person_name'] ?? 'Receiver',
                "ignorePhoneCheck" => $request->ignore_receiver_check === 'true'
            ],
            "sender" => [
                "mobileNumber" => BusinessSetting::where('type', 'company_phone')->value('value') ?? '9999999999',
                "name" => BusinessSetting::where('type', 'company_name')->value('value') ?? '',
                "ignorePhoneCheck" => $request->ignore_sender_check === 'true'
            ],
            "scheduledTimestamp" => 1755859654000,
            "userID" => "",
            "requestID" => "",
        ];
       
        try {
            $response = TelyportService::createOrder($payload);
            error_log("Telyport create order response: " . json_encode($response), 3, 'adcbPaymentLog.txt');
            if (isset($response['status']) && $response['status'] === 'success') {
                // Optionally save orderID/trackingID
                TelyportOrder::create([
                    'nrtc_order_id'     => $order->id,
                    'business_order_id'  => $payload['businessOrderID'] ?? null,
                    'telyport_order_id'  => $response['data']['orderID'] ?? null,
                    'telyport_status'    => $response['status'] ?? null,
                    'telyport_message'   => $response['message'] ?? null,
                    'telyport_request_time' => isset($response['requestTime']) ? \Carbon\Carbon::parse($response['requestTime']) : null,
                    'payload_json'       => json_encode($payload),
                    'response_json'      => json_encode($response),
                    'order_date'         => now(), // set as required
                    'delivery_date'      => isset($payload['scheduledTimestamp']) ? \Carbon\Carbon::createFromTimestampMs($payload['scheduledTimestamp']) : null,
                    'customer_name'      => $payload['receiver']['name'] ?? null,
                    'customer_phone'     => $payload['receiver']['mobileNumber'] ?? null,
                    'customer_address'   => $payload['dropAddress']['address'] ?? null,
                    'pickup_address'     => $payload['pickAddress']['address'] ?? null,
                    'pickup_lat'         => $payload['pickAddress']['lat'] ?? null,
                    'pickup_lng'         => $payload['pickAddress']['lng'] ?? null,
                    'delivery_lat'       => $payload['dropAddress']['lat'] ?? null,
                    'delivery_lng'       => $payload['dropAddress']['lng'] ?? null,
                    'order_type'         => $payload['orderType'] ?? null,
                    'package_size'       => $payload['pack']['type'] ?? null,
                    'urgency_level'      => $payload['shipType'] ?? null,
                    'is_fragile'         => $payload['pack']['isFragile'] ?? null,
                    'is_secure'          => $payload['pack']['isSecure'] ?? null,
                    'no_of_items'        => $payload['pack']['no_of_items'] ?? null,
                    'item_types'         => json_encode($payload['pack']['itemTypes'] ?? []),
                    'instructions'       => $payload['instructions'] ?? null,
                ]);
                $order->third_party_delivery_tracking_id = $response['data']['orderID'];
                $order->delivery_service_name = 'Telyport';
                $order->save();

                return redirect()->back()->with('success', 'Telyport order created successfully.');
            }

            return redirect()->back()->with('error', $response['message'] ?? 'API Error');
        } catch (\Exception $ex) {
            Log::error('Telyport error: ' . $ex->getMessage());
            error_log("Telyport error: " . $ex->getMessage(), 3, 'adcbPaymentLog.txt');
            return redirect()->back()->with('error', 'Exception: ' . $ex->getMessage());
        }
    }
    
    public function list(Request $request)
    {
        $query = TelyportOrder::query();
    
        // Search by order ID, customer name, phone, etc.
        if ($request->search) {
            $searchTerm = $request->search;
            $query->where('nrtc_order_id', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('business_order_id', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('telyport_order_id', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('customer_name', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('customer_phone', 'LIKE', "%{$searchTerm}%");
        }
    
        $order_list = $query->orderByDesc('id')->paginate(20);
        return view('branch-views.telyport.list', compact('order_list'))->with('search', $request->search ?? '');
    }
    
    public function webhook()
    {
        try {
            $json = file_get_contents('php://input');
            error_log("Telyport webhook request: " . $json, 3, 'adcbPaymentLog.txt');
    
            $payload = json_decode($json, true);
            if (!$payload || !isset($payload['data']['businessOrderID'], $payload['data']['status'])) {
                return response()->json(['message' => 'Invalid payload'], 400);
            }
    
            $telyportStatus = strtoupper($payload['data']['status']);
            $businessOrderID = $payload['data']['businessOrderID'];
    
            // Map Telyport statuses to internal statuses
            $statusMap = [
                'STARTED'         => 'picking',
                'PICKUPCOMPLETED' => 'pickingcompleted',
                'DROPCOMPLETED'   => 'delivered',
                'RETURNED'        => 'returned',
                'CANCELLED'       => 'canceled'
            ];
    
            if (!isset($statusMap[$telyportStatus])) {
                return response()->json(['message' => 'No mapping for this Telyport status'], 200);
            }
    
            $internalStatus = $statusMap[$telyportStatus];
    
            // Get order
            $order = Order::where('id', $businessOrderID)->first();
            if (!$order) {
                return response()->json(['message' => 'Order not found'], 404);
            }
    
            // Prevent status update if already final
            if (in_array($order->order_status, ['delivered', 'returned', 'failed', 'canceled'])) {
                return response()->json('This Order is already returned or delivered or failed or canceled');
            }
    
            // Inventory update for delivered / out_for_delivery
            // if (in_array($internalStatus, ['delivered', 'out_for_delivery'])) {
            //     $pranaTenantId = BusinessSetting::where(['type' => 'prana_tenantId'])->first()->value;
            //     if ($pranaTenantId) {
            //         $locName = Branch::where(['id' => $order->branch_id])->first()->loc_code;
            //         Helpers::Inventory_Update($pranaTenantId, $order->id, $locName);
            //     }
            // }
    
            // Inventory update for returned / canceled
            // if (in_array($internalStatus, ['returned', 'canceled'])) {
            //     $pranaTenantId = BusinessSetting::where(['type' => 'prana_tenantId'])->first()->value;
            //     if ($pranaTenantId) {
            //         $locCode = Branch::where(['id' => $order->branch_id])->first()->loc_code;
            //         Helpers::Inventory_Update_on_cancel_order($pranaTenantId, $order->id, $locCode);
            //     }
            // }
    
            // Picking checks
            // if (in_array($internalStatus, ['picking', 'hold', 'pickingcompleted']) && empty($order->picker_man_id)) {
            //     return response()->json('Please assign picker man first!');
            // }
    
            // if (!isset($order->customer)) {
            //     return response()->json(['customer_status' => 0], 200);
            // }
    
            $walletStatus = Helpers::get_business_settings('wallet_status');
            $loyaltyPointStatus = Helpers::get_business_settings('loyalty_point_status');
    
            // Payment check before marking as delivered
            if ($internalStatus == 'delivered' && $order->payment_status != 'paid') {
                return response()->json('Payment is not done!');
            }
    
            // Push notification to customer
            $fcmToken = $order->customer->cm_firebase_token ?? null;
            $value = Helpers::order_status_update_message($internalStatus);
    
            // Status-specific timestamps
            if ($internalStatus == 'picking') {
                $order->picking_date = now();
            }
            if ($internalStatus == 'pickingcompleted') {
                $order->picking_completed_date = now();
            }
            if ($internalStatus == 'out_for_delivery') {
                $order->out_for_delivery_date = now();
            }
            if ($internalStatus == 'delivered') {
                $order->delivery_completed_date = now();
            }
    
            if (!empty($fcmToken) && $value) {
                Helpers::send_push_notif_to_device($fcmToken, [
                    'title' => translate('Order'),
                    'description' => $value,
                    'order_id' => $order->id,
                    'image' => '',
                ]);
            }
    
            // Push notification to delivery man if canceled
            try {
                if ($internalStatus == 'canceled' && $value) {
                    $fcmTokenDeliveryMan = $order->delivery_man->fcm_token ?? null;
                    if ($order->delivery_man_id) {
                        CommonTrait::add_deliveryman_push_notification([
                            'title' => translate('Order'),
                            'description' => $value,
                            'order_id' => $order->id,
                            'image' => '',
                        ], $order->delivery_man_id);
                    }
                    if ($fcmTokenDeliveryMan) {
                        Helpers::send_push_notif_to_device($fcmTokenDeliveryMan, [
                            'title' => translate('Order'),
                            'description' => $value,
                            'order_id' => $order->id,
                            'image' => '',
                        ]);
                    }
                }
            } catch (\Exception $e) {}
    
            // Save status change
            $order->order_status = $internalStatus;
            $order->is_pause = 0;
            OrderManager::stock_update_on_order_status_change($order, $internalStatus);
            $order->save();
    
            // Loyalty points for delivered & paid
            if ($loyaltyPointStatus == 1 && $internalStatus == 'delivered' && $order->payment_status == 'paid') {
                CustomerManager::create_loyalty_point_transaction(
                    $order->customer_id,
                    $order->id,
                    Convert::default($order->order_amount - $order->shipping_cost),
                    'order_place'
                );
            }
    
            // Delivery man wallet update
            if ($order->delivery_man_id && $internalStatus == 'delivered') {
                $dmWallet = DeliverymanWallet::where('delivery_man_id', $order->delivery_man_id)->first();
                $cashInHand = $order->payment_method == 'cash_on_delivery' ? $order->order_amount : 0;
    
                if (!$dmWallet) {
                    DeliverymanWallet::create([
                        'delivery_man_id' => $order->delivery_man_id,
                        'current_balance' => BackEndHelper::currency_to_usd($order->deliveryman_charge) ?? 0,
                        'cash_in_hand' => BackEndHelper::currency_to_usd($cashInHand),
                        'pending_withdraw' => 0,
                        'total_withdraw' => 0,
                    ]);
                } else {
                    $dmWallet->current_balance += BackEndHelper::currency_to_usd($order->deliveryman_charge) ?? 0;
                    $dmWallet->cash_in_hand += BackEndHelper::currency_to_usd($cashInHand);
                    $dmWallet->save();
                }
    
                if ($order->deliveryman_charge) {
                    DeliveryManTransaction::create([
                        'delivery_man_id' => $order->delivery_man_id,
                        'user_id' => 0,
                        'user_type' => 'admin',
                        'credit' => BackEndHelper::currency_to_usd($order->deliveryman_charge) ?? 0,
                        'transaction_id' => Uuid::uuid4(),
                        'transaction_type' => 'deliveryman_charge'
                    ]);
                }
            }
    
            // Add to status history
            CommonTrait::add_order_status_history($order->id, 0, $internalStatus, 'telyport_webhook');
    
            // Seller wallet update if applicable
            if ($internalStatus == 'delivered' && $order->seller_id) {
                OrderManager::wallet_manage_on_order_status_change($order, 'admin');
                OrderDetail::where('order_id', $order->id)->update([
                    'delivery_status' => 'delivered',
                    'order_delivered_datetime' => now()
                ]);
            }
    
            return response()->json('Status updated successfully');
    
        } catch (\Exception $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage()
            ], 500);
        }
    }

    
    public function details($id)
    {
        try {
            // Find local order record
            $order = TelyportOrder::findOrFail($id);
            error_log("Telyport orders: " . $order, 3, 'adcbPaymentLog.txt');
    
            // Use the stored Telyport Order ID to fetch API data
            $response = TelyportService::getOrderData($order->telyport_order_id);
            error_log("Telyport Data: " . json_encode($response), 3, 'adcbPaymentLog.txt');
    
            // Return JSON so frontend JS can show in popup modal
            return response()->json($response);
    
        } catch (\Exception $ex) {
            \Log::error('Telyport details error: ' . $ex->getMessage());
            error_log("Telyport Error: " . $ex->getMessage(), 3, 'adcbPaymentLog.txt');
            return response()->json([
                'status' => 'error',
                'message' => 'Exception: ' . $ex->getMessage()
            ], 500);
        }
    }

    
    // public function getOrderData($orderID)
    // {
       
    //     try {
    //         $response = TelyportService::getOrderData($orderID);
    //         return $response;
    //         if (isset($response['status']) && $response['status'] === 'success') {
    //             // Optionally save orderID/trackingID
    //             $order->update([
    //                 'third_party_delivery_tracking_id' => $response['data']['orderID'],
    //                 'delivery_service_name' => 'Telyport',
    //             ]);

    //             return redirect()->back()->with('success', 'Telyport order created successfully.');
    //         }

    //         return redirect()->back()->with('error', $response['message'] ?? 'API Error');
    //     } catch (\Exception $ex) {
    //         Log::error('Telyport error: ' . $ex->getMessage());
    //         return redirect()->back()->with('error', 'Exception: ' . $ex->getMessage());
    //     }
    // }

}