<?php

namespace App\Http\Controllers\Branch;

use App\CPU\BackEndHelper;
use App\CPU\Helpers;
use App\CPU\ImageManager;
use App\CPU\OrderManager;
use App\Http\Controllers\Controller;
use App\Model\BusinessSetting;
use App\Model\DeliveryMan;
use App\Model\DeliveryManTransaction;
use App\Model\DeliverymanWallet;
use App\Model\Order;
use App\Model\OrderDetail;
use App\Model\OrderTransaction;
use App\Model\Seller;
use App\Traits\CommonTrait;
use App\Model\ShippingAddress;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Ramsey\Uuid\Uuid;
use function App\CPU\translate;
use App\CPU\CustomerManager;
use App\CPU\Convert;
use Rap2hpoutre\FastExcel\FastExcel;
use App\Model\PickerMan;
use App\User;
use App\Model\CancellationReason;
use App\Model\Branch;
use Session;
use App\CPU\SMS_module;

class OrderController extends Controller
{
    use CommonTrait;
    public function list(Request $request, $status)
    {
        $branch_id = auth('branch')->id() ?? 1;
        $search = $request['search'];
        $city = $request['city'] ?? '';
        $filter = $request['filter'];
        $from = $request['from'];
        $to = $request['to'];
        $key = $request['search'] ? explode(' ', $request['search']) : '';
        $delivery_man_id = $request['delivery_man_id'];
        $delivery_date = $request['delivery_date'];

        Order::where(['checked' => 0])->update(['checked' => 1]);
        $cityOrders = Order::selectRaw("
            JSON_UNQUOTE(JSON_EXTRACT(shipping_address_data, '$.city')) as city,
            COUNT(*) as total_orders,
            SUM(CASE WHEN order_status = 'delivered' THEN 1 ELSE 0 END) as delivered_count,
            SUM(CASE WHEN order_status = 'pending' THEN 1 ELSE 0 END) as pending_count
        ")
        ->groupBy('city')
        ->orderBy('total_orders', 'DESC') // Optional: Order by total orders
        // ->when(!empty(trim($city)), function ($q) use ($city) {
        //         $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(shipping_address_data, '$.city')) = ?", [$city]);
        //     })
            ->when($filter,function($q) use($filter){
                $q->when($filter == 'all', function($q){
                    return $q;
                })
                    ->when($filter == 'POS', function ($q){
                        $q->whereHas('details', function ($q){
                            $q->where('order_type', 'POS');
                        });
                    })
                    ->when($filter == 'admin' || $filter == 'seller', function($q) use($filter){
                        $q->whereHas('details', function ($query) use ($filter){
                            $query->whereHas('product', function ($query) use ($filter){
                                $query->where('added_by', $filter);
                            });
                        });
                    });
            })
            ->when($request->has('search') && $search!=null,function ($q) use ($key) {
                $q->where(function($qq) use ($key){
                    foreach ($key as $value) {
                        $qq->where('id', 'like', "%{$value}%")
                            ->orWhere('order_status', 'like', "%{$value}%")
                            ->orWhere('transaction_ref', 'like', "%{$value}%");
                    }});
            })->when((empty($delivery_date) || $delivery_date==null) && !empty($from) && $from !== 'null' && !empty($to) && $to !== 'null', function($dateQuery) use($from, $to) {
                $dateQuery->whereDate('created_at', '>=',$from)
                    ->whereDate('created_at', '<=',$to);
            })->when(!empty($delivery_date) && $delivery_date !== 'null', function ($q) use($delivery_date){
                $q->where(['delivery_date'=> $delivery_date]);
            })->when($delivery_man_id, function ($q) use($delivery_man_id){
                $q->where(['delivery_man_id'=> $delivery_man_id]);
            })->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
        ->get();
        
        $orders = Order::with(['customer', 'seller.shop'])
            ->when($status != 'all', function ($q) use($status){
                $q->where(function ($query) use ($status) {
                    $query->orWhere('order_status', $status);
                });
            })
            
            ->when($filter,function($q) use($filter){
                $q->when($filter == 'all', function($q){
                    return $q;
                })
                    ->when($filter == 'POS', function ($q){
                        $q->whereHas('details', function ($q){
                            $q->where('order_type', 'POS');
                        });
                    })
                    ->when($filter == 'admin' || $filter == 'seller', function($q) use($filter){
                        $q->whereHas('details', function ($query) use ($filter){
                            $query->whereHas('product', function ($query) use ($filter){
                                $query->where('added_by', $filter);
                            });
                        });
                    });
            })
            ->when($request->has('search') && $search!=null,function ($q) use ($key) {
                $q->where(function($qq) use ($key){
                    foreach ($key as $value) {
                        $qq->where('id', 'like', "%{$value}%")
                            ->orWhere('order_status', 'like', "%{$value}%")
                            ->orWhere('transaction_ref', 'like', "%{$value}%");
                    }});
            })->when(!empty(trim($city)), function ($q) use ($city) {
                $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(shipping_address_data, '$.city')) = ?", [$city]);
            })->when((empty($delivery_date) || $delivery_date==null) && !empty($from) && $from !== 'null' && !empty($to) && $to !== 'null', function($dateQuery) use($from, $to) {
                $dateQuery->whereDate('created_at', '>=',$from)
                    ->whereDate('created_at', '<=',$to);
            })->when(!empty($delivery_date) && $delivery_date !== 'null', function ($q) use($delivery_date){
                $q->where(['delivery_date'=> $delivery_date]);
            })->when($delivery_man_id, function ($q) use($delivery_man_id){
                $q->where(['delivery_man_id'=> $delivery_man_id]);
            })->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
            ->latest('id')
            ->paginate(Helpers::pagination_limit())
            ->appends(['search'=>$request['search'],'filter'=>$request['filter'],'from'=>$request['from'],'to'=>$request['to'],'delivery_man_id'=>$request['delivery_man_id'], 'delivery_date' => $request['delivery_date'],'city'=>$request['city']]);

            $pending_query = Order::where(['order_status' => 'pending'])->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            });
            $pending_count = $this->common_query_status_count($pending_query, $status, $request);

            $confirmed_query = Order::where(['order_status' => 'confirmed'])->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            });
            $confirmed_count = $this->common_query_status_count($confirmed_query, $status, $request);

            $processing_query = Order::where(['order_status' => 'processing'])->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            });
            $processing_count = $this->common_query_status_count($processing_query, $status, $request);
            
            $picking_query = Order::where(['order_status' => 'picking'])->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            });
            $picking_count = $this->common_query_status_count($picking_query, $status, $request);
    
            $hold_query = Order::where(['order_status' => 'hold'])->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            });
            $hold_count = $this->common_query_status_count($hold_query, $status, $request);
            
            $partially_picked_query = Order::where(['order_status' => 'partially_picked'])->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            });
            $partially_picked_count = $this->common_query_status_count($partially_picked_query, $status, $request);
            
            $pickingcompleted_query = Order::where(['order_status' => 'pickingcompleted'])->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            });
            $pickingcompleted_count = $this->common_query_status_count($pickingcompleted_query, $status, $request);


            $out_for_delivery_query = Order::where(['order_status' => 'out_for_delivery'])->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            });
            $out_for_delivery_count = $this->common_query_status_count($out_for_delivery_query, $status, $request);

            $delivered_query = Order::where(['order_status' => 'delivered'])->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            });
            $delivered_count = $this->common_query_status_count($delivered_query, $status, $request);

            $canceled_query = Order::where(['order_status' => 'canceled'])->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            });
            $canceled_count = $this->common_query_status_count($canceled_query, $status, $request);

            $returned_query = Order::where(['order_status' => 'returned'])->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            });
            $returned_count = $this->common_query_status_count($returned_query, $status, $request);

            $failed_query = Order::where(['order_status' => 'failed'])->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            });
            $failed_count = $this->common_query_status_count($failed_query, $status, $request);

        return view(
                'branch-views.order.list',
                compact(
                    'orders',
                    'search',
                    'from', 'to', 'status',
                    'filter',
                    'pending_count',
                    'confirmed_count',
                    'processing_count',
                    'picking_count',
                    'hold_count',
                    'pickingcompleted_count',
                    'out_for_delivery_count',
                    'delivered_count',
                    'returned_count',
                    'failed_count',
                    'canceled_count',
                    'partially_picked_count',
                    'cityOrders',
                    'delivery_date',
                    'delivery_man_id',
                    'city'
                )
            );
    }

    public function common_query_status_count($query, $status, $request){
        
        $branch_id = auth('branch')->id() ?? 1;
        $city = $request['city'] ?? '';
        $search = $request['search'];
        $filter = $request['filter'];
        $from = $request['from'];
        $to = $request['to'];
        $delivery_date = $request['delivery_date'];
        $delivery_man_id = $request['delivery_man_id'];
        $key = $request['search'] ? explode(' ', $request['search']) : '';

            return $query->when($status != 'all', function ($q) use($status){
                $q->where(function ($query) use ($status) {
                    $query->orWhere('order_status', $status);
                });
            })
            ->when($filter,function($q) use($filter) {
                $q->when($filter == 'all', function ($q) {
                    return $q;
                })
                ->when($filter == 'POS', function ($q){
                    $q->whereHas('details', function ($q){
                        $q->where('order_type', 'POS');
                    });
                })
                ->when($filter == 'admin' || $filter == 'seller', function($q) use($filter){
                    $q->whereHas('details', function ($query) use ($filter){
                        $query->whereHas('product', function ($query) use ($filter){
                            $query->where('added_by', $filter);
                        });
                    });
                });
            })
            ->when($request->has('search') && $search!=null,function ($q) use ($key) {
                $q->where(function($qq) use ($key){
                    foreach ($key as $value) {
                        $qq->where('id', 'like', "%{$value}%")
                            ->orWhere('order_status', 'like', "%{$value}%")
                            ->orWhere('transaction_ref', 'like', "%{$value}%");
                    }});
            })->when((empty($delivery_date) || $delivery_date==null) && !empty($from) && $from !== 'null' && !empty($to) && $to !== 'null', function($dateQuery) use($from, $to) {
                $dateQuery->whereDate('created_at', '>=',$from)
                    ->whereDate('created_at', '<=',$to);
            })->when(!empty($delivery_date) && $delivery_date !== 'null', function ($q) use($delivery_date){
                $q->where(['delivery_date'=> $delivery_date]);
            })->when(!empty(trim($city)), function ($q) use ($city) {
                $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(shipping_address_data, '$.city')) = ?", [$city]);
            })->when(!empty($delivery_date) && $delivery_date !== 'null', function ($q) use($delivery_date){
                $q->where(['delivery_date'=> $delivery_date]);
            })->count();
    }

    public function details($id)
    {
        $company_name =BusinessSetting::where('type', 'company_name')->first()->value;
        $company_web_logo =BusinessSetting::where('type', 'company_web_logo')->first()->value;

        $order = Order::with('details.product_all_status', 'shipping', 'seller.shop')->where(['id' => $id])->first();

        $physical_product = false;
        foreach($order->details as $product){
            if(isset($product->product) && $product->product->product_type == 'physical'){
                $physical_product = true;
            }
        }

        $linked_orders = Order::where(['order_group_id' => $order['order_group_id']])
            ->whereNotIn('order_group_id', ['def-order-group'])
            ->whereNotIn('id', [$order['id']])
            ->get();

        $total_delivered = Order::where(['seller_id' => $order->seller_id, 'order_status' => 'delivered', 'order_type' => 'default_type'])->count();

        $shipping_method = Helpers::get_business_settings('shipping_method');
        $delivery_men = DeliveryMan::where('is_active', 1)->when($order->seller_is == 'admin', function ($query) {
            $query->where(['seller_id' => 0]);
        })->when($order->seller_is == 'seller' && $shipping_method == 'sellerwise_shipping', function ($query) use ($order) {
            $query->where(['seller_id' => $order['seller_id']]);
        })->when($order->seller_is == 'seller' && $shipping_method == 'inhouse_shipping', function ($query) use ($order) {
            $query->where(['seller_id' => 0]);
        })->get();
        
        $picker_men = PickerMan::where('is_active', 1)->when($order->seller_is == 'admin', function ($query) {
            $query->where(['seller_id' => 0]);
        })->when($order->seller_is == 'seller' && $shipping_method == 'sellerwise_shipping', function ($query) use ($order) {
            $query->where(['seller_id' => $order['seller_id']]);
        })->when($order->seller_is == 'seller' && $shipping_method == 'inhouse_shipping', function ($query) use ($order) {
            $query->where(['seller_id' => 0]);
        })->get();

        $shipping_address = ShippingAddress::find($order->shipping_address);
        
        $cancellation_reasons = CancellationReason::active()->get();
        if($order->order_type == 'default_type')
        {
            return view('branch-views.order.order-details', compact('shipping_address','order', 'linked_orders', 'delivery_men', 'total_delivered', 'company_name', 'company_web_logo', 'physical_product','picker_men','cancellation_reasons'));
        }else{
            return view('branch-views.pos.order.order-details', compact('order', 'company_name', 'company_web_logo'));
        }

    }

    public function add_delivery_man($order_id, $delivery_man_id)
    {
        if ($delivery_man_id == 0) {
            return response()->json([], 401);
        }
        $order = Order::find($order_id);
        $order->delivery_man_id = $delivery_man_id;
        $order->delivery_type = 'self_delivery';
        $order->order_status = 'out_for_delivery';
        $order->is_pause =0;
        $order->cause =NULL;
        $order->out_for_delivery_date = date('Y-m-d H:i:s',strtotime(now()));
        $order->delivery_service_name = null;
        $order->third_party_delivery_tracking_id = null;
        $order->save();

        $fcm_token = isset($order->delivery_man) ? $order->delivery_man->fcm_token : null;
        $value = Helpers::order_status_update_message('del_assign') . " ID: " . $order['id'];
        Helpers::brand_master_order_status_messages($order_id, $order->customer_id, 'out_for_delivery');
        if(!empty($fcm_token)) {
            try {
                if ($value != null) {
                    $data = [
                        'title' => translate('order'),
                        'description' => $value,
                        'order_id' => $order['id'],
                        'image' => '',
                    ];

                    if ($order->delivery_man_id) {
                        self::add_deliveryman_push_notification($data, $order->delivery_man_id);
                    }
                    Helpers::send_push_notif_to_device($fcm_token, $data);
                }
            } catch (\Exception $e) {
                Toastr::warning(\App\CPU\translate('Push notification failed for DeliveryMan!'));
            }
        }

        return response()->json(['status' => true], 200);
    }
    
    
    public function add_picker_man($order_id, $picker_man_id)
    {
        if ($picker_man_id == 0) {
            return response()->json([], 401);
        }
        $order = Order::find($order_id);
        $order->picker_man_id = $picker_man_id;
        $order->is_pause =0;
        $order->cause =NULL;
        $order->picking_date = date('Y-m-d H:i:s',strtotime(now()));
        $order->order_status = 'picking';
        $order->save();

        $fcm_token = isset($order->picker_man) ? $order->picker_man->fcm_token : null;
        $value = Helpers::order_status_update_message('pic_assign') . " ID: " . $order['id'];
        Helpers::brand_master_order_status_messages($order_id, $order->customer_id, 'picking');
        if(!empty($fcm_token)) {
            try {
                if ($value != null) {
                    $data = [
                        'title' => translate('order'),
                        'description' => $value,
                        'order_id' => $order['id'],
                        'image' => '',
                    ];

                    if ($order->picker_man_id) {
                        self::add_deliveryman_push_notification($data, $order->picker_man_id);
                    }
                    Helpers::send_push_notif_to_device($fcm_token, $data);
                }
            } catch (\Exception $e) {
                Toastr::warning(\App\CPU\translate('Push notification failed for PickerMan!'));
            }
        }

        return response()->json(['status' => true], 200);
    }

    public function status(Request $request)
    {
       
        $user_id = 1;

        $order = Order::find($request->id);

        if(!isset($order->customer))
        {
            return response()->json(['customer_status'=>0],200);
        }
        
        if(in_array($order['order_status'], ['canceled', 'failed', 'returned'])){
            Toastr::error(translate('Status not changeable now'));
            return back();
        }
        
        $wallet_status = Helpers::get_business_settings('wallet_status');
        $loyalty_point_status = Helpers::get_business_settings('loyalty_point_status');
        
        if($request->order_status=='delivered' && $order->payment_status !='paid'){

            return response()->json(['payment_status'=>0],200);
        }
        $fcm_token = isset($order->customer) ? $order->customer->cm_firebase_token : null;
        $value = Helpers::order_status_update_message($request->order_status);
        Helpers::brand_master_order_status_messages($request->id, $order->customer_id, $request->order_status);
        
         if($order->shipping_delivery_type == 'self_pickup' && $request->order_status == 'confirmed'){

            Helpers::brand_master_order_status_messages($request->id, $order->customer_id, 'self_pick_up_confirmed');

        }else if($order->shipping_delivery_type == 'self_pickup' && $request->order_status == 'ready_for_pickup'){

            Helpers::brand_master_order_status_messages($request->id, $order->customer_id, 'self_pick_up_ready');

        }else{

            Helpers::brand_master_order_status_messages($request->id, $order->customer_id, $request->order_status);

        }
        
        if($request->order_status == 'canceled' || $request->order_status == 'returned' || $request->order_status == 'failed'){
            // if($order['payment_method'] == 'adcb'){
                    
            //     $transaction_ref = str_replace("ADCB_", "", $order['transaction_ref']);
                
            //     $refund_status=Helpers::adcb_refund_callback(BackEndHelper::usd_to_currency($order['order_amount']),$transaction_ref);
                
            //     if($refund_status == "APPROVED"){
            //         $user = User::find($order->customer_id);
            //         $fcm_token = $user->cm_firebase_token;
            //         $value = Helpers::order_status_update_message('refund_to_digital');
            //         Helpers::brand_master_order_status_messages($order->id, $order->customer_id, 'refund_to_digital');
            //         if($fcm_token && $value){
            //             $data = [
            //                 'title' => translate('order'),
            //                 'description' => translate('Refund amount : ' . BackEndHelper::usd_to_currency($order->order_amount) . ' '.$value),
            //                 'order_id' => $request->id,
            //                 'image' => '',
            //             ];
            //             Helpers::send_push_notif_to_device($fcm_token, $data);
            //         }
            //         Toastr::success(translate('amount_refuned_successfully'));
                    
            //     }else{
                    
            //       Toastr::error(translate($refund_status)); 
            //     }
            // }
            if($order['payment_method'] == 'adcb'){
                // Refund only the ADCB-paid portion
                $online_amount = $order['order_amount'] - $order['wallet_amount_paid'];
                $transaction_ref = str_replace("ADCB_", "", $order['transaction_ref']);
                
                $refund_status=Helpers::adcb_refund_callback(BackEndHelper::usd_to_currency($online_amount),$transaction_ref);
                
                if($refund_status == "APPROVED"){
                    Helpers::brand_master_order_status_messages($order->id, $order->customer_id, 'refund_to_digital');
                    Toastr::success(translate('amount_refuned_successfully'));
                    
                    // Also refund wallet amount if applicable
                    if ($order['wallet_amount_paid'] > 0) {
                        CustomerManager::create_wallet_transaction(
                            $order->customer_id,
                            $order->wallet_amount_paid,
                            'add_fund_by_admin',
                            'cancelled_by_branch',
                            $request->id
                        );
            
                        Toastr::success(translate('partial_amount_refuned_to_your_wallet_successfully'));
                    }
                    
                }else{
                    
                   Toastr::error(translate($refund_status)); 
                }
            }
            // Cash on Delivery logic
            if ($order['payment_method'] == 'cash_on_delivery' && !in_array($order['order_status'], ['canceled', 'failed', 'returned'])) {
                if ($order['wallet_amount_paid'] > 0 && $order['payment_status'] == 'unpaid') {
                    CustomerManager::create_wallet_transaction(
                        $order->customer_id,
                        $order->wallet_amount_paid,
                        'add_fund_by_admin',
                        'cancelled_by_branch',
                        $request->id
                    );
            
                    Toastr::success(translate('partial_amount_refuned_to_your_wallet_successfully'));
                }
            
                if ($order['payment_status'] == 'paid') {
                    CustomerManager::create_wallet_transaction(
                        $order->customer_id,
                        $order->order_amount,
                        'add_fund_by_admin',
                        'cancelled_by_branch',
                        $request->id
                    );
            
                    Toastr::success(translate('amount_refuned_to_your_wallet_successfully'));
                }
            }
        }
        
        if($request->order_status == 'picking'){
            Order::where(['id' => $request['id']])->update([
                'picking_date'=>date('Y-m-d H:i:s',strtotime(now())),
            ]);
        }
        if($request->order_status == 'pickingcompleted'){
            Order::where(['id' => $request['id']])->update([
                'picking_completed_date'=>date('Y-m-d H:i:s',strtotime(now())),
            ]);
        }
        
        if($request->order_status == 'out_for_delivery'){
            Order::where(['id' => $request['id']])->update([
                'out_for_delivery_date'=>date('Y-m-d H:i:s',strtotime(now())),'is_pause'=>0,'cause'=>NULL
            ]);
        }
        if($request->order_status == 'delivered'){
            Order::where(['id' => $request['id']])->update([
                'delivery_completed_date'=>date('Y-m-d H:i:s',strtotime(now())),
            ]);
        }
        if(!empty($fcm_token)) {
            try {
                if ($value) {
                    $data = [
                        'title' => translate('Order'),
                        'description' => $value,
                        'order_id' => $order['id'],
                        'image' => '',
                    ];
                    Helpers::send_push_notif_to_device($fcm_token, $data);
                }
            } catch (\Exception $e) {
            }
        }

        try {
            $fcm_token_delivery_man = $order->delivery_man->fcm_token;
            if ($request->order_status == 'canceled' && $value != null) {
                $data = [
                    'title' => translate('order'),
                    'description' => $value,
                    'order_id' => $order['id'],
                    'image' => '',
                ];
                if($order->delivery_man_id) {
                    self::add_deliveryman_push_notification($data, $order->delivery_man_id);
                }
                Helpers::send_push_notif_to_device($fcm_token_delivery_man, $data);
            }
        } catch (\Exception $e) {
        }

        $order->order_status = $request->order_status;
        OrderManager::stock_update_on_order_status_change($order, $request->order_status);
        $order->save();

        if($loyalty_point_status == 1)
        {
            if($request->order_status == 'delivered' && $order->payment_status =='paid'){
                CustomerManager::create_loyalty_point_transaction($order->customer_id, $order->id, Convert::default($order->order_amount-$order->shipping_cost), 'order_place');
            }
        }

        if ($order->delivery_man_id && $request->order_status == 'delivered') {
            $dm_wallet = DeliverymanWallet::where('delivery_man_id', $order->delivery_man_id)->first();
            $cash_in_hand = $order->payment_method == 'cash_on_delivery' ? $order->order_amount : 0;

            if (empty($dm_wallet)) {
                DeliverymanWallet::create([
                    'delivery_man_id' => $order->delivery_man_id,
                    'current_balance' => BackEndHelper::currency_to_usd($order->deliveryman_charge) ?? 0,
                    'cash_in_hand' => BackEndHelper::currency_to_usd($cash_in_hand),
                    'pending_withdraw' => 0,
                    'total_withdraw' => 0,
                ]);
            } else {
                $dm_wallet->current_balance += BackEndHelper::currency_to_usd($order->deliveryman_charge) ?? 0;
                $dm_wallet->cash_in_hand += BackEndHelper::currency_to_usd($cash_in_hand);
                $dm_wallet->save();
            }

            if($order->deliveryman_charge && $request->order_status == 'delivered'){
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

        self::add_order_status_history($request->id, 0, $request->order_status, 'admin');

        $transaction = OrderTransaction::where(['order_id' => $order['id']])->first();
        if (isset($transaction) && $transaction['status'] == 'disburse') {
            return response()->json($request->order_status);
        }

        if ($request->order_status == 'delivered' && $order['seller_id'] != null) {
            OrderManager::wallet_manage_on_order_status_change($order, 'admin');
            OrderDetail::where('order_id', $order->id)->update(
                ['delivery_status'=>'delivered']
            );
        }

        return response()->json($request->order_status);
    }

    public function amount_date_update(Request $request){
        $field_name = $request->field_name;
        $field_val = $request->field_val;
        $user_id = 0;

        $order = Order::find($request->order_id);
        $order->$field_name = $field_val;

        try {
            DB::beginTransaction();

            if($field_name == 'expected_delivery_date'){
                self::add_expected_delivery_date_history($request->order_id, $user_id, $field_val, 'admin');
            }
            $order->save();

            DB::commit();
        }catch(\Exception $ex){
            DB::rollback();
            return response()->json(['status' => false], 403);
        }

        if($field_name == 'expected_delivery_date') {
            $fcm_token = isset($order->delivery_man) ? $order->delivery_man->fcm_token:null;
            $value = Helpers::order_status_update_message($field_name) . " ID: " . $order['id'];
            Helpers::brand_master_order_status_messages($order->id, $order->customer_id, 'amount_date_update');
            if(!empty($fcm_token)) {
                try {
                    if ($value != null) {
                        $data = [
                            'title' => translate('order'),
                            'description' => $value,
                            'order_id' => $order['id'],
                            'image' => '',
                        ];

                        if ($order->delivery_man_id) {
                            self::add_deliveryman_push_notification($data, $order->delivery_man_id);
                        }
                        Helpers::send_push_notif_to_device($fcm_token, $data);
                    }
                } catch (\Exception $e) {
                    Toastr::warning(\App\CPU\translate('Push notification failed for DeliveryMan!'));
                }
            }
        }

        return response()->json(['status' => true], 200);
    }

    public function payment_status(Request $request)
    {
        if ($request->ajax()) {
            $order = Order::find($request->id);

            if(!isset($order->customer))
            {
                return response()->json(['customer_status'=>0],200);
            }

            $order = Order::find($request->id);
            $order->payment_status = $request->payment_status;
            $order->save();
            $data = $request->payment_status;
            return response()->json($data);
        }
    }

    public function generate_invoice($id)
    {
        $company_phone =BusinessSetting::where('type', 'company_phone')->first()->value;
        $company_email =BusinessSetting::where('type', 'company_email')->first()->value;
        $company_name =BusinessSetting::where('type', 'company_name')->first()->value;
        $company_web_logo =BusinessSetting::where('type', 'company_web_logo')->first()->value;
        $company_address =BusinessSetting::where('type', 'shop_address')->first()->value;
        $company_state =BusinessSetting::where('type', 'company_state')->first()->value;
        $company_city =BusinessSetting::where('type', 'company_city')->first()->value;
        $company_gst =BusinessSetting::where('type', 'company_gst_number')->first()->value;
        $company_fssai =BusinessSetting::where('type', 'company_fssai_number')->first()->value;
        $country_code =BusinessSetting::where('type', 'country_code')->first()->value;
        
       

        $order = Order::with('seller')->with('shipping')->with('details')->where('id', $id)->first();
        $seller = Seller::find($order->details->first()->seller_id);
        $data["email"] = $order->customer !=null?$order->customer["email"]:\App\CPU\translate('email_not_found');
        $data["client_name"] = $order->customer !=null? $order->customer["f_name"] . ' ' . $order->customer["l_name"]:\App\CPU\translate('customer_not_found');
        $data["order"] = $order;
        $mpdf_view = View::make('branch-views.order.nrtc-invoice',
            compact('order', 'seller', 'company_phone', 'company_name', 'company_email', 'company_web_logo', 'company_address', 'company_state', 'company_city', 'company_gst', 'company_fssai', 'country_code')
        );
        // $mpdf_view = View::make('branch-views.order.invoice',
        //     compact('order', 'seller', 'company_phone', 'company_name', 'company_email', 'company_web_logo')
        // );
        Helpers::gen_mpdf($mpdf_view, 'order_invoice_', $order->id);
    }

    /*
     *  Digital file upload after sell
     */
    public function digital_file_upload_after_sell(Request $request)
    {
        $request->validate([
            'digital_file_after_sell'    => 'required|mimes:jpg,jpeg,png,gif,zip,pdf'
        ], [
            'digital_file_after_sell.required' => 'Digital file upload after sell is required',
            'digital_file_after_sell.mimes' => 'Digital file upload after sell upload must be a file of type: pdf, zip, jpg, jpeg, png, gif.',
        ]);

        $order_details = OrderDetail::find($request->order_id);
        $order_details->digital_file_after_sell = ImageManager::update('product/digital-product/', $order_details->digital_file_after_sell, $request->digital_file_after_sell->getClientOriginalExtension(), $request->file('digital_file_after_sell'));

        if($order_details->save()){
            Toastr::success('Digital file upload successfully!');
        }else{
            Toastr::error('Digital file upload failed!');
        }
        return back();
    }

    public function inhouse_order_filter()
    {
        if (session()->has('show_inhouse_orders') && session('show_inhouse_orders') == 1) {
            session()->put('show_inhouse_orders', 0);
        } else {
            session()->put('show_inhouse_orders', 1);
        }
        return back();
    }
    public function update_deliver_info(Request $request)
    {
        $order = Order::find($request->order_id);
        $order->delivery_type = 'third_party_delivery';
        $order->delivery_service_name = $request->delivery_service_name;
        $order->third_party_delivery_tracking_id = $request->third_party_delivery_tracking_id;
        $order->delivery_man_id = null;
        $order->deliveryman_charge = 0;
        $order->expected_delivery_date = null;
        $order->save();

        Toastr::success(\App\CPU\translate('updated_successfully!'));
        return back();
    }

    public function bulk_export_data(Request $request, $status)
    {
        
        $branch_id = auth('branch')->id() ?? 1;
        $search = $request['search'];
        $filter = $request['filter'];
        $from = $request['from'];
        $to = $request['to'];
        $delivery_man_id = $request['delivery_man_id'];
        $city = $request['city'] ?? '';
        $delivery_date = $request['delivery_date'];

        if ($status != 'all') {
            $orders = Order::when($filter,function($q) use($filter){
                $q->when($filter == 'all', function($q){
                    return $q;
                })
                    ->when($filter == 'POS', function ($q){
                        $q->whereHas('details', function ($q){
                            $q->where('order_type', 'POS');
                        });
                    })
                    ->when($filter == 'admin' || $filter == 'seller', function($q) use($filter){
                        $q->whereHas('details', function ($query) use ($filter){
                            $query->whereHas('product', function ($query) use ($filter){
                                $query->where('added_by', $filter);
                            });
                        });
                    });
            })
                ->with(['customer'])->where(function($query) use ($status){
                    $query->orWhere('order_status',$status)
                        ->orWhere('payment_status',$status);
                });
        } else {
            $orders = Order::with(['customer'])
                ->when($filter,function($q) use($filter){
                    $q->when($filter == 'all', function($q){
                        return $q;
                    })
                        ->when($filter == 'POS', function ($q){
                            $q->whereHas('details', function ($q){
                                $q->where('order_type', 'POS');
                            });
                        })
                        ->when(($filter == 'admin' || $filter == 'seller'), function($q) use($filter){
                            $q->whereHas('details', function ($query) use ($filter){
                                $query->whereHas('product', function ($query) use ($filter){
                                    $query->where('added_by', $filter);
                                });
                            });
                        });
                });
        }

        $key = $request['search'] ? explode(' ', $request['search']) : '';
        $orders = $orders->when($request->has('search') && $search!=null,function ($q) use ($key) {
                $q->where(function($qq) use ($key){
                    foreach ($key as $value) {
                        $qq->where('id', 'like', "%{$value}%")
                            ->orWhere('order_status', 'like', "%{$value}%")
                            ->orWhere('transaction_ref', 'like', "%{$value}%");
                    }});
            })
            ->when($branch_id!='all', function ($q) use($branch_id){
                    $q->where(['branch_id'=> $branch_id]);
            })
            ->when($request->has('delivery_man_id') && $delivery_man_id, function($query) use($delivery_man_id){
                $query->where('delivery_man_id', $delivery_man_id);
            })
            ->when(!empty(trim($city)), function ($q) use ($city) {
                $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(shipping_address_data, '$.city')) = ?", [$city]);
            })->when(empty($delivery_date) && !empty($from) && !empty($to), function($dateQuery) use($from, $to) {
                $dateQuery->whereDate('created_at', '>=',$from)
                    ->whereDate('created_at', '<=',$to);
            })->when($delivery_date, function ($q) use($delivery_date){
                $q->where(['delivery_date'=> $delivery_date]);
            })
            ->orderBy('id', 'DESC')->get();

        if ($orders->count()==0) {
            Toastr::warning(\App\CPU\translate('Data is Not available!!!'));
            return back();
        }

        $storage = array();

        foreach ($orders as $item) {

            $order_amount = $item->order_amount;
            $discount_amount = $item->discount_amount;
            $shipping_cost = $item->shipping_cost;
            $extra_discount = $item->extra_discount;

            $storage[] = [
                'order_id'=>$item->id,
                'Customer Id' => $item->customer_id,
                'Customer Name'=> isset($item->customer) ? $item->customer->f_name. ' '.$item->customer->l_name:'not found',
                // 'Order Group Id' => $item->order_group_id,
                // 'Order Date' => $item->created_at,
                'Delivery Date' => $item->delivery_date,
                'Order Status' => $item->order_status,
                'Order Amount' => Helpers::currency_converter($order_amount),
                // 'Order Type' => $item->order_type,
                'Coupon Code' => $item->coupon_code,
                'Discount Amount' => Helpers::currency_converter($discount_amount),
                'Discount Type' => $item->discount_type,
                // 'Extra Discount' => Helpers::currency_converter($extra_discount),
                // 'Extra Discount Type' => $item->extra_discount_type,
                'Payment Status' => $item->payment_status,
                'Payment Method' => $item->payment_method,
                'Transaction_ref' => $item->transaction_ref,
                'Verification Code' => $item->verification_code,
                'Billing Address' => isset($item->billingAddress)? $item->billingAddress->address:'not found',
                // 'Billing Address Data' => $item->billing_address_data,
                // 'Shipping Type' => $item->shipping_type,
                'Shipping Address' => isset($item->shippingAddress)? $item->shippingAddress->address:'not found',
                // 'Shipping Method Id' => $item->shipping_method_id,
                'Shipping Method Name' => isset($item->shipping)? $item->shipping->title:'not found',
                'Shipping Cost' => Helpers::currency_converter($shipping_cost),
                // 'Seller Id' => $item->seller_id,
                // 'Seller Name' => isset($item->seller)? $item->seller->f_name. ' '.$item->seller->l_name:'not found',
                // 'Seller Email'  => isset($item->seller)? $item->seller->email:'not found',
                // 'Seller Phone'  => isset($item->seller)? $item->seller->phone:'not found',
                // 'Seller Is' => $item->seller_is,
                // 'Shipping Address Data' => $item->shipping_address_data,
                'Delivery Type' => $item->delivery_type,
              
                'Delivery Man Id' => $item->delivery_man_id,
                // 'Delivery Service Name' => $item->delivery_service_name,
                // 'Third Party Delivery Tracking Id' => $item->third_party_delivery_tracking_id,
                // 'Checked' => $item->checked,

            ];
        }

        return (new FastExcel($storage))->download('Order_All_details.xlsx');
    }
    
    
    public function generate_pick_list_invoice(Request $request)
    {
        
        try {
            $var_data = [];
    
            // Convert request data into an array (explode string into an array)
            if ($request->has('order_ids')) {
                $var_data = explode(',', $request->order_ids);
            }
    
            if (empty($var_data)) {
                Toastr::error('No orders selected.');
                return back();
            }
    
            // Fetch business settings
            $company_phone = BusinessSetting::where('type', 'company_phone')->value('value');
            $company_email = BusinessSetting::where('type', 'company_email')->value('value');
            $company_name = BusinessSetting::where('type', 'company_name')->value('value');
            $company_web_logo = BusinessSetting::where('type', 'company_web_logo')->value('value');
    
            // Fetch orders based on IDs
            $order_info = Order::with(['seller', 'shipping', 'details'])->whereIn('id', $var_data)->get();
    
            if ($order_info->isEmpty()) {
                Toastr::error('No orders found.');
                return back();
            }
    
            // Use the first order from the list
            $order = $order_info->first();
    
            // Ensure order details exist before accessing seller_id
            $seller = null;
            if ($order->details->isNotEmpty()) {
                $seller = Seller::find($order->details->first()->seller_id);
            }
    
            // Prepare data for the invoice
            $data["email"] = $order->customer ? $order->customer["email"] : \App\CPU\translate('email_not_found');
            $data["client_name"] = $order->customer ? $order->customer["f_name"] . ' ' . $order->customer["l_name"] : \App\CPU\translate('customer_not_found');
            $data["order"] = $order_info;
    
            // Generate PDF
            $mpdf_view = View::make('branch-views.order.pick-list-invoice', compact('order', 'seller', 'company_phone', 'company_name', 'company_email', 'company_web_logo', 'order_info'));
    
            Helpers::gen_mpdf($mpdf_view, 'order_invoice_', $order->id);
    
        } catch (\Exception $exception) {
            Toastr::error('An error occurred while generating the invoice.');
            return back();
        }
    }
    
    
    public function order_cancel_reason(Request $request){
        $order = Order::find($request->id);

        if(!isset($order->customer))
        {
            Toastr::error(translate('customer_data_found'));
            return back();
            return response()->json(['customer_status'=>0],200);
        }
        if(in_array($order['order_status'], ['canceled', 'failed', 'returned'])){
            Toastr::error(translate('Status not changeable now'));
            return back();
        }
        if($request->order_status == 'canceled' || $request->order_status == 'returned' || $request->order_status == 'failed'){
            // if($order['payment_method'] == 'adcb'){
            //     $transaction_ref = str_replace("ADCB_", "", $order['transaction_ref']);
                
            //     $refund_status=Helpers::adcb_refund_callback(BackEndHelper::usd_to_currency($order['order_amount']),$transaction_ref);
                
            //     if($refund_status == "APPROVED"){
            //         $user = User::find($order->customer_id);
            //         $fcm_token = $user->cm_firebase_token;
            //         $value = Helpers::order_status_update_message('refund_to_digital');
            //         Helpers::brand_master_order_status_messages($order->id, $order->customer_id, 'refund_to_digital');
            //         if($fcm_token && $value){
            //             $data = [
            //                 'title' => translate('order'),
            //                 'description' => translate('Refund amount : ' . BackEndHelper::usd_to_currency($order->order_amount) . ' '.$value),
            //                 'order_id' => $request->id,
            //                 'image' => '',
            //             ];
            //             Helpers::send_push_notif_to_device($fcm_token, $data);
            //         }
            //         Toastr::success(translate('amount_refuned_successfully'));
                    
            //     }else{
                    
            //       Toastr::error(translate($refund_status)); 
            //     }
            // }
            if($order['payment_method'] == 'adcb'){
                // Refund only the ADCB-paid portion
                $online_amount = $order['order_amount'] - $order['wallet_amount_paid'];
                $transaction_ref = str_replace("ADCB_", "", $order['transaction_ref']);
                
                $refund_status=Helpers::adcb_refund_callback(BackEndHelper::usd_to_currency($online_amount),$transaction_ref);
                
                if($refund_status == "APPROVED"){
                    Helpers::brand_master_order_status_messages($order->id, $order->customer_id, 'refund_to_digital');
                    Toastr::success(translate('amount_refuned_successfully'));
                    
                    // Also refund wallet amount if applicable
                    if ($order['wallet_amount_paid'] > 0) {
                        CustomerManager::create_wallet_transaction(
                            $order->customer_id,
                            $order->wallet_amount_paid,
                            'add_fund_by_admin',
                            'cancelled_by_branch',
                            $request->id
                        );
            
                        Toastr::success(translate('partial_amount_refuned_to_your_wallet_successfully'));
                    }
                    
                }else{
                    
                   Toastr::error(translate($refund_status)); 
                }
            }
            // Cash on Delivery logic
            if ($order['payment_method'] == 'cash_on_delivery' && !in_array($order['order_status'], ['canceled', 'failed', 'returned'])) {
                if ($order['wallet_amount_paid'] > 0 && $order['payment_status'] == 'unpaid') {
                    CustomerManager::create_wallet_transaction(
                        $order->customer_id,
                        $order->wallet_amount_paid,
                        'add_fund_by_admin',
                        'cancelled_by_branch',
                        $request->id
                    );
            
                    Toastr::success(translate('partial_amount_refuned_to_your_wallet_successfully'));
                }
            
                if ($order['payment_status'] == 'paid') {
                    CustomerManager::create_wallet_transaction(
                        $order->customer_id,
                        $order->order_amount,
                        'add_fund_by_admin',
                        'cancelled_by_branch',
                        $request->id
                    );
            
                    Toastr::success(translate('amount_refuned_to_your_wallet_successfully'));
                }
            }
            
            $cancel_reason_id =0;
            $cancel_reason=NULL;
            // Process cancellation reason
            if ($request->reason == 0) {
                if (empty($request->enter_reason)) {
                    Toastr::error(translate('Please enter a reason for cancellation!'));
                    return back();
                }

                $cancel_reason_id = 0;
                $cancel_reason = $request->enter_reason;
            } else {
                $reason = CancellationReason::find($request->reason);
                if (!$reason) {
                    Toastr::error(translate('Invalid cancellation reason!'));
                    return back();
                }

                $cancel_reason_id = $reason->id;
                $cancel_reason = $reason->reason;
            }
            $order->order_status = $request->order_status;
            $order->cancel_reason_id = $cancel_reason_id;
            $order->cancel_reason = $cancel_reason;
            $order->order_status = $request->order_status;
            OrderManager::stock_update_on_order_status_change($order, $request->order_status);
            $order->save();
            // Notify the customer
            Helpers::brand_master_order_status_messages($order->id, $order->customer_id, 'canceled');
            
            Toastr::success(translate('Successfully canceled'));
            return back();
        }
        Toastr::error(translate('Status not changeable now'));
        return back();
    }
    
    public function change_dashboard(Request $request)
    {
        try {
            $branchId = $request->input('id');
    
            // Always update session branch_id
            session()->put('admin_branch_id', $branchId);
    
            // Handle "all" branches
            if ($branchId === 'all') {
                Toastr::success('Switched to all branches!');
                return response()->json([
                    'status' => 1,
                    'message' => 'Branch is switched to All Branches!',
                    'title' => 'All Locations'
                ]);
            }
    
            // Retrieve branch if not "all"
            $branch = Branch::active()->find((int) $branchId);
    
            if ($branch) {
                Toastr::success('Branch changed!');
                return response()->json([
                    'status' => 1,
                    'message' => 'Branch is switched to ' . $branch->name . '!',
                    'title' => $branch->name
                ]);
            }
    
            // Fallback if branch not found
            Toastr::warning('Branch not found or inactive.');
            return response()->json([
                'status' => 0,
                'message' => 'Selected branch not found or inactive.',
                'title' => 'Invalid Branch'
            ]);
    
        } catch (\Exception $e) {
            Toastr::error('An unexpected error occurred.');
            return response()->json([
                'status' => 0,
                'message' => 'An error occurred while switching branches.',
                'title' => 'Error'
            ]);
        }
    }
    
    
    public function verifyOtp(Request $request)

    {
        $order = Order::find($request->order_id);
        if (!$order) {
            error_log("[" . now() . "] OTP Verification FAILED - Order Not Found (Order ID: {$request->order_id})" . PHP_EOL, 3, storage_path('logs/otpVerificationLog.txt'));
            return response()->json(['success' => false, 'message' => 'Order not found']);
        }
        if ($order->verification_code == $request->otp) {
            $order->order_status = 'delivered';
            $order->save();
            error_log("[" . now() . "] OTP Verified SUCCESSFULLY for Order ID: {$order->id}, OTP: {$request->otp}" . PHP_EOL, 3, storage_path('logs/otpVerificationLog.txt'));
            return response()->json(['success' => true]);
        } else {
            error_log("[" . now() . "] OTP Verification FAILED for Order ID: {$order->id}, Entered OTP: {$request->otp}, Expected OTP: {$order->verification_code}" . PHP_EOL, 3, storage_path('logs/otpVerificationLog.txt'));
            return response()->json(['success' => false, 'message' => 'Incorrect OTP']);
        }
    }



    

    public function resendOtp(Request $request)
    {
        $order = Order::find($request->order_id);
        if ($order) {
            $otp = rand(100000, 999999);
            $order->verification_code = $otp;
            $order->save();
            $user = User::find($order->customer_id);
            SMS_module::send($user->phone, $otp);
            Helpers::brand_master_order_status_messages($order->id, $order->customer_id, 'self_pick_up_otp_resend');
            error_log("[" . now() . "] OTP Resent for Order ID: {$order->id}, New OTP: $otp, Phone: {$user->phone}" . PHP_EOL, 3, storage_path('logs/otpResendLog.txt'));
            return response()->json(['success' => true]);
        }
        error_log("[" . now() . "] OTP Resend FAILED - Order Not Found (Order ID: {$request->order_id})" . PHP_EOL, 3, storage_path('logs/otpResendLog.txt'));
        return response()->json(['success' => false]);
    }


}
