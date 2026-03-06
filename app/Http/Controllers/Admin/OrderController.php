<?php

namespace App\Http\Controllers\Admin;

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
use App\Model\Product;
use Session;
use App\CPU\SMS_module;
use App\Model\AdminRole;
use App\Model\Branch;
use App\Exports\OrdersExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Model\TimeSlot;
use App\Model\DairyRoute;
use App\Model\SupportReason;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use App\CPU\WMSIntegration;
use App\Model\LoyaltyPointTransaction;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    use CommonTrait;
    public function list(Request $request, $status)
    {
        $admin = auth('admin')->user();
        $adminVillageId = $admin->village_id ?? null;
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $search = $request['search'];
        $city = $request['city'] ?? '';
        $filter = $request['filter'];
        $from = $request['from'];
        $to = $request['to'];
        $key = $request['search'] ? explode(' ', $request['search']) : '';
        $delivery_man_id = $request['delivery_man_id'];
        $delivery_date = $request['delivery_date'];
        $express_order = $request['express_order'];
        $self_shipping_type_order = $request['self_shipping_type'];
        $currentDate = now()->toDateString();
        $route_id = $request['route_type'];
        $prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0;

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
            })->when(empty($delivery_date) && !empty($from) && !empty($to), function($dateQuery) use($from, $to) {
                $dateQuery->whereDate('created_at', '>=',$from)
                    ->whereDate('created_at', '<=',$to);
            })->when($delivery_man_id, function ($q) use($delivery_man_id){
                $q->where(['delivery_man_id'=> $delivery_man_id]);
            })->when($delivery_date, function ($q) use($delivery_date){
                $q->where(['delivery_date'=> $delivery_date]);
            })->when($express_order==1, function ($q) use($express_order){
                $q->where(['express_order'=> $express_order]);
            })->when($self_shipping_type_order, function ($q) use($self_shipping_type_order){
                $q->where(['shipping_delivery_type'=> 'self_pickup']);
            })->when($route_id, function ($q) use($route_id){
                $q->where(['dairy_route_id'=> $route_id]);
            })
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
        ->get();
        
        $orders = Order::with(['customer', 'seller.shop','delivery_man','picker_man', 'walletTransaction', 'route', 'latestTransfer.reason', 'latestTransfer.fromBranch', 'latestTransfer.toBranch',])
            ->when($status != 'all' && $status != 'delay_orders', function ($q) use($status){
                $q->where(function ($query) use ($status) {
                    $query->orWhere('order_status', $status);
                });
            })
            ->when($status == 'delay_orders', function ($q) {
                $q->whereIn('order_status', ['pending', 'confirmed', 'packaging', 'picking', 'hold', 'picking_completed'])
                  ->whereNotNull('time_slot_id')->where('time_slot_id', '!=', 0);
            })
            ->when($status == 'delay_orders', function ($q) use ($currentDate) {
                $q->whereDate('delivery_date', '<=', $currentDate)  // Correct usage of whereDate
                  ->whereNotNull('delivery_date');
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
            })->when(empty($delivery_date) && !empty($from) && !empty($to), function($dateQuery) use($from, $to) {
                $dateQuery->whereDate('created_at', '>=',$from)
                    ->whereDate('created_at', '<=',$to);
            })->when($delivery_date, function ($q) use($delivery_date){
                $q->where(['delivery_date'=> $delivery_date]);
            })->when($express_order==1, function ($q) use($express_order){
                $q->where(['express_order'=> $express_order]);
            })->when($self_shipping_type_order, function ($q) use($self_shipping_type_order){
                $q->where(['shipping_delivery_type'=> 'self_pickup']);
            })->when($route_id, function ($q) use($route_id){
                $q->where(['dairy_route_id'=> $route_id]);
            })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                $q->whereHas('customer', function ($q) use ($adminVillageId) {
                    $q->where('village_id', $adminVillageId);
                });
            })->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
            ->latest('id')
            ->paginate(Helpers::pagination_limit())
            ->appends(['search'=>$request['search'],'filter'=>$request['filter'],'from'=>$request['from'],'to'=>$request['to'],'delivery_man_id'=>$request['delivery_man_id'], 'delivery_date' => $request['delivery_date'],'city'=>$request['city']]);
            $customerIds = $orders->pluck('customer_id')->unique()->filter();

            $walletTotals = DB::table('wallet_transactions')
                ->whereIn('user_id', $customerIds)
                ->select(
                    'user_id',
                    DB::raw('SUM(credit) as total_credit'),
                    DB::raw('SUM(debit) as total_debit')
                )
                ->groupBy('user_id')
                ->get()
                ->keyBy('user_id');
            
            // Attach values to each order
            foreach ($orders as $order) {
                $wallet = $walletTotals->get($order->customer_id);
            
                $order->credit_limit = $wallet->total_credit ?? 0;
                $order->credit_used  = $wallet->total_debit ?? 0;
                $order->available_credit = max(
                    0,
                    ($order->credit_limit ?? 0) - ($order->credit_used ?? 0)
                );
            }
            $pending_query = Order::where(['order_status' => 'pending']);
            $pending_count = $this->common_query_status_count($pending_query, $status, $request);

            $confirmed_query = Order::where(['order_status' => 'confirmed']);
            $confirmed_count = $this->common_query_status_count($confirmed_query, $status, $request);

            $processing_query = Order::where(['order_status' => 'processing']);
            $processing_count = $this->common_query_status_count($processing_query, $status, $request);
            
            $picking_query = Order::where(['order_status' => 'picking']);
            $picking_count = $this->common_query_status_count($picking_query, $status, $request);
    
            $hold_query = Order::where(['order_status' => 'hold']);
            $hold_count = $this->common_query_status_count($hold_query, $status, $request);
            
            $partially_picked_query = Order::where(['order_status' => 'partially_picked']);
            $partially_picked_count = $this->common_query_status_count($partially_picked_query, $status, $request);
            
            $pickingcompleted_query = Order::where(['order_status' => 'pickingcompleted']);
            $pickingcompleted_count = $this->common_query_status_count($pickingcompleted_query, $status, $request);


            $out_for_delivery_query = Order::where(['order_status' => 'out_for_delivery']);
            $out_for_delivery_count = $this->common_query_status_count($out_for_delivery_query, $status, $request);

            $delivered_query = Order::where(['order_status' => 'delivered']);
            $delivered_count = $this->common_query_status_count($delivered_query, $status, $request);

            $canceled_query = Order::where(['order_status' => 'canceled']);
            $canceled_count = $this->common_query_status_count($canceled_query, $status, $request);

            $returned_query = Order::where(['order_status' => 'returned']);
            $returned_count = $this->common_query_status_count($returned_query, $status, $request);

            $failed_query = Order::where(['order_status' => 'failed']);
            $failed_count = $this->common_query_status_count($failed_query, $status, $request);
            
            $delivery_started_query = Order::where(['order_status' => 'delivery_started']);
            $delivery_started_count = $this->common_query_status_count($delivery_started_query, $status, $request);
            
            $express_order_query = Order::where(['express_order' => 1]);
            $express_order_count = $this->common_query_status_count($express_order_query, 'all', $request);
        
            $shipping_delivery_type_query = Order::where(['shipping_delivery_type' => 'self_pickup']);
            $shipping_delivery_type_query_count = $this->common_query_status_count($shipping_delivery_type_query, 'all', $request);
            
            $dairy_routes = DairyRoute::get();
            
            $deliver_men = DeliveryMan::active()->when($branch_id !== 'all', function ($query) use ($branch_id) {
                              return $query->where('branch_id', $branch_id);
                          })->get();
                           
            $picker_men = PickerMan::active()->when($branch_id !== 'all', function ($query) use ($branch_id) {
                              return $query->where('branch_id', $branch_id);
                          })->get();
            
            $country_code = Helpers::get_business_settings('country_code') ?? 'IN';


        return view(
                'admin-views.order.list',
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
                    'city',
                    'shipping_delivery_type_query_count',
                    'express_order_count',
                    'delivery_started_count',
                    'route_id',
                    'dairy_routes',
                    'deliver_men',
                    'picker_men',
                    'country_code'
                )
            );
    }

    public function common_query_status_count($query, $status, $request){
        $admin = auth('admin')->user();
        $adminVillageId = $admin->village_id ?? null;
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $search = $request['search'];
        $filter = $request['filter'];
        $from = $request['from'];
        $to = $request['to'];
        $delivery_man_id = $request['delivery_man_id'];
        $delivery_date = $request['delivery_date'];
        $currentDate = now()->toDateString();
        $express_order = $request['express_order'];
        $self_shipping_type_order = $request['self_shipping_type'];
        $route_id = $request['route_type'];
        $key = $request['search'] ? explode(' ', $request['search']) : '';
        $prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag');

            return $query->when($status != 'all' && $status != 'delay_orders', function ($q) use($status){
                $q->where(function ($query) use ($status) {
                    $query->orWhere('order_status', $status);
                });
            })->when($status == 'delay_orders', function ($q) {
                $q->whereIn('order_status', ['pending', 'confirmed', 'packaging', 'picking', 'hold', 'picking_completed'])
                  ->whereNotNull('time_slot_id')->where('time_slot_id', '!=', 0);
            })
            ->when($status == 'delay_orders', function ($q) use ($currentDate) {
                $q->whereDate('delivery_date', '<=', $currentDate)  // Correct usage of whereDate
                  ->whereNotNull('delivery_date');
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
            })->when(empty($delivery_date) && !empty($from) && !empty($to), function($dateQuery) use($from, $to) {
                $dateQuery->whereDate('created_at', '>=',$from)
                    ->whereDate('created_at', '<=',$to);
            })->when(!empty($delivery_date), function($deliverydateQuery) use($delivery_date) {
                $deliverydateQuery->whereDate('delivery_date', '=',$delivery_date);
            })->when($express_order==1, function ($q) use($express_order){
                $q->where(['express_order'=> $express_order]);
            })->when($self_shipping_type_order, function ($q) use($self_shipping_type_order){
                $q->where(['shipping_delivery_type'=> 'self_pickup']);
            })->when($route_id, function ($q) use($route_id){
                $q->where(['dairy_route_id'=> $route_id]);
            })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                $q->whereHas('customer', function ($q) use ($adminVillageId) {
                    $q->where('village_id', $adminVillageId);
                });
            })->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->count();
    }

    public function details($id)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $company_name =BusinessSetting::where('type', 'company_name')->first()->value;
        $company_web_logo =BusinessSetting::where('type', 'company_web_logo')->first()->value;

        $order = Order::with('details.product_all_status', 'shipping', 'seller.shop')
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->where(['id' => $id])->first();
        
        if (!$order) {
            Toastr::error('Order not found or access denied.');
            return redirect()->route('admin.orders.list', ['status' => 'all']);
        }
        $customerId = $order->customer_id;
        $totalCredit = DB::table('wallet_transactions')
            ->where('user_id', $customerId)
            ->sum('credit');
        
        $totalDebit = DB::table('wallet_transactions')
            ->where('user_id', $customerId)
            ->sum('debit');
        
        $availableCredit = max(0, $totalCredit - $totalDebit);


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
        })->when($branch_id !== 'all', function ($query) use ($branch_id) {
            return $query->where('branch_id', $branch_id);
        })->get();
        
        $picker_men = PickerMan::where('is_active', 1)->when($order->seller_is == 'admin', function ($query) {
            $query->where(['seller_id' => 0]);
        })->when($order->seller_is == 'seller' && $shipping_method == 'sellerwise_shipping', function ($query) use ($order) {
            $query->where(['seller_id' => $order['seller_id']]);
        })->when($order->seller_is == 'seller' && $shipping_method == 'inhouse_shipping', function ($query) use ($order) {
            $query->where(['seller_id' => 0]);
        })->when($branch_id !== 'all', function ($query) use ($branch_id) {
            return $query->where('branch_id', $branch_id);
        })->get();

        $shipping_address = ShippingAddress::find($order->shipping_address);
        
        $cancellation_reasons = CancellationReason::active()->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                  return $query->where('branch_id', $branch_id);
                              })->where(['type'=>'customer'])->get();
                              
        $country_code = Helpers::get_business_settings('country_code') ?? 'IN';
        $wallet_balance = $order->customer->wallet_balance ?? 0;
        $reject_reason = $order->support_reasons->reason_title ?? '';
        
        $branches = Branch::active()->get();
        
        $order_transfer_reasons = Helpers::get_business_settings('cancellation_reasons') == 1 ? CancellationReason::active()->with('branch')->where('type','order_transfer')
                        ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                            return $query->where('branch_id', $branch_id);
                        })->orderBy('created_at', 'desc')->get() : [];
        if($order->order_type == 'default_type')
        {
            return view('admin-views.order.order-details', compact('shipping_address','order', 'linked_orders', 'delivery_men', 'total_delivered', 'company_name', 'company_web_logo', 'physical_product','picker_men','cancellation_reasons','country_code', 'wallet_balance', 'reject_reason','totalCredit', 'totalDebit', 'availableCredit','branches', 'order_transfer_reasons'));
        }else{
            return view('admin-views.pos.order.order-details', compact('order', 'company_name', 'company_web_logo'));
        }

    }

    // public function add_delivery_man($order_id, $delivery_man_id)
    // {
    //     if ($delivery_man_id == 0) {
    //         return response()->json([], 401);
    //     }
    //     $order = Order::find($order_id);
    //     $order->delivery_man_id = $delivery_man_id;
    //     $order->delivery_type = 'self_delivery';
    //     $order->order_status = 'out_for_delivery';
    //     $order->is_pause =0;
    //     $order->cause =NULL;
    //     $order->out_for_delivery_date = date('Y-m-d H:i:s',strtotime(now()));
    //     $order->delivery_service_name = null;
    //     $order->third_party_delivery_tracking_id = null;
    //     $order->save();

    //     $fcm_token = isset($order->delivery_man) ? $order->delivery_man->fcm_token : null;
    //     $value = Helpers::order_status_update_message('del_assign') . " ID: " . $order['id'];
    //     Helpers::brand_master_order_status_messages($order_id, $order->customer_id, 'out_for_delivery');
    //     if(!empty($fcm_token)) {
    //         try {
    //             if ($value != null) {
    //                 $data = [
    //                     'title' => translate('order'),
    //                     'description' => $value,
    //                     'order_id' => $order['id'],
    //                     'image' => '',
    //                 ];

    //                 if ($order->delivery_man_id) {
    //                     self::add_deliveryman_push_notification($data, $order->delivery_man_id);
    //                 }
    //                 Helpers::send_push_notif_to_device($fcm_token, $data);
    //             }
    //         } catch (\Exception $e) {
    //             Toastr::warning(\App\CPU\translate('Push notification failed for DeliveryMan!'));
    //         }
    //     }

    //     return response()->json(['status' => true], 200);
    // }
    
    public function add_delivery_man(Request $request, $order_id, $delivery_man_id)
    {
        // ❌ Invalid delivery man
        if ((int)$delivery_man_id === 0) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid delivery man'
            ], 422);
        }
    
        $order = Order::find($order_id);
    
        // ❌ Order not found
        if (!$order) {
            return response()->json([
                'status' => false,
                'message' => 'Order not found'
            ], 404);
        }
    
        // ❌ Blocked order states
        if (in_array($order->order_status, ['delivered', 'failed', 'returned', 'canceled'])) {
            return response()->json([
                'status' => false,
                'message' => 'Delivery man cannot be assigned in this order status'
            ], 403);
        }
    
        // ✅ Assign delivery man
        $order->delivery_man_id = $delivery_man_id;
        $order->delivery_type = 'self_delivery';
        $order->order_status = 'out_for_delivery';
        $order->is_pause = 0;
        $order->cause = null;
        $order->out_for_delivery_date = now();
        $order->delivery_service_name = null;
        $order->third_party_delivery_tracking_id = null;
        $order->save();
    
        // 🔔 Push notification
        $fcm_token = optional($order->delivery_man)->fcm_token;
        $message = Helpers::order_status_update_message('del_assign') . ' ID: ' . $order->id;
    
        Helpers::brand_master_order_status_messages(
            $order->id,
            $order->customer_id,
            'out_for_delivery'
        );
    
        if ($fcm_token) {
            try {
                $data = [
                    'title' => translate('order'),
                    'description' => $message,
                    'order_id' => $order->id,
                    'image' => '',
                ];
    
                self::add_deliveryman_push_notification($data, $delivery_man_id);
                Helpers::send_push_notif_to_device($fcm_token, $data);
            } catch (\Exception $e) {
                Toastr::warning(translate('Push notification failed for DeliveryMan!'));
            }
        }
    
        return response()->json([
            'status' => true,
            'message' => 'Delivery man assigned successfully'
        ], 200);
    }
    
    
    // public function add_picker_man($order_id, $picker_man_id)
    // {
    //     if ($picker_man_id == 0) {
    //         return response()->json([], 401);
    //     }
    //     $order = Order::find($order_id);
    //     $order->picker_man_id = $picker_man_id;
    //     $order->is_pause =0;
    //     $order->cause =NULL;
    //     $order->picking_date = date('Y-m-d H:i:s',strtotime(now()));
    //     $order->order_status = 'picking';
    //     $order->save();

    //     $fcm_token = isset($order->picker_man) ? $order->picker_man->fcm_token : null;
    //     $value = Helpers::order_status_update_message('pic_assign') . " ID: " . $order['id'];
    //     Helpers::brand_master_order_status_messages($order_id, $order->customer_id, 'picking');
    //     if(!empty($fcm_token)) {
    //         try {
    //             if ($value != null) {
    //                 $data = [
    //                     'title' => translate('order'),
    //                     'description' => $value,
    //                     'order_id' => $order['id'],
    //                     'image' => '',
    //                 ];

    //                 if ($order->picker_man_id) {
    //                     self::add_deliveryman_push_notification($data, $order->picker_man_id);
    //                 }
    //                 Helpers::send_push_notif_to_device($fcm_token, $data);
    //             }
    //         } catch (\Exception $e) {
    //             Toastr::warning(\App\CPU\translate('Push notification failed for PickerMan!'));
    //         }
    //     }

    //     return response()->json(['status' => true], 200);
    // }
    
    public function add_picker_man(Request $request, $order_id, $picker_man_id)
    {
        // ❌ Invalid picker man
        if ((int)$picker_man_id === 0) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid picker man'
            ], 422);
        }
    
        $order = Order::find($order_id);
    
        // ❌ Order not found
        if (!$order) {
            return response()->json([
                'status' => false,
                'message' => 'Order not found'
            ], 404);
        }
    
        // ❌ Blocked order states
        if (in_array($order->order_status, ['delivered', 'failed', 'returned', 'canceled'])) {
            return response()->json([
                'status' => false,
                'message' => 'Picker man cannot be assigned in this order status'
            ], 403);
        }
    
        // ✅ Assign picker man
        $order->picker_man_id = $picker_man_id;
        $order->is_pause = 0;
        $order->cause = null;
        $order->picking_date = now();
        $order->order_status = 'picking';
        $order->save();
    
        // 🔔 Push notification
        $fcm_token = optional($order->picker_man)->fcm_token;
        $message = Helpers::order_status_update_message('pic_assign') . ' ID: ' . $order->id;
    
        Helpers::brand_master_order_status_messages(
            $order->id,
            $order->customer_id,
            'picking'
        );
    
        if ($fcm_token) {
            try {
                $data = [
                    'title' => translate('order'),
                    'description' => $message,
                    'order_id' => $order->id,
                    'image' => '',
                ];
    
                self::add_deliveryman_push_notification($data, $picker_man_id);
                Helpers::send_push_notif_to_device($fcm_token, $data);
    
            } catch (\Exception $e) {
                Toastr::warning(translate('Push notification failed for PickerMan!'));
            }
        }
    
        return response()->json([
            'status' => true,
            'message' => 'Picker man assigned successfully'
        ], 200);
    }

    public function status(Request $request)
    {
        $user_id = auth('admin')->id();

        $order = Order::find($request->id);
        $branch_id = $order->branch_id ?? 1;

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
        
        $promptFlag = Helpers::get_business_settings('prompt_membership_flag') ?? 0;
    
        if (in_array($request->order_status, ['approved', 'partially_approved']) && $promptFlag == 1) {
            $customer    = $order->customer;
            $creditLimit = $customer->wallet_balance ?? 0; 
            $orderAmount = $order->order_amount ?? 0;
        
            if ($creditLimit < $orderAmount) {
                return response()->json([
                    'success'       => 0,
                    'credit_status' => 0,
                    'message'       => translate('Insufficient credit limit')
                ], 200);
            }
            
            $prana_tenant_id = Helpers::get_business_settings('prana_tenantId') ?? '';
            $branch = Branch::where('id', $branch_id)->first();
            $loc_code = $branch->loc_code ?? '';
    
            $txnResult = CustomerManager::create_wallet_transaction(
                $order->customer_id,
                $orderAmount,
                'order_place',
                'order_approved',
                $order->id
            );

            // If transaction creation failed, abort with error
            if ($txnResult === false) {
                return response()->json([
                    'success' => 0,
                    'credit_status' => 0,
                    'message' => translate('Failed to create wallet transaction')
                ], 200);
            }
            $transactionId = $request->transaction_id;   // from AJAX
            $transactionImages = []; 
            if ($request->hasFile('transaction_images')) {
                foreach ($request->file('transaction_images') as $file) {
                    if ($file->isValid()) {
                        $extension = $file->getClientOriginalExtension();
                        $transactionImages[] = ImageManager::upload('transactions/', $extension, $file);
                    }
                }
            }

            $order->transaction_ref = $transactionId ?? null;
            $order->transaction_images = !empty($transactionImages) 
                ? json_encode($transactionImages) 
                : null;
            $order->payment_status = 'paid';
            $order->save();
            // Update inventory
            WMSIntegration::Inventory_Update($prana_tenant_id, $order->id, $loc_code);
            // Correct function call (removed trailing comma)
            WMSIntegration::bb_inventory_update($order->id, $loc_code);
            if(isset($order->customer->phone)){
                $msgsent = OrderManager::sendOrderStatusWhatsapp($order->customer->phone, $request->order_status);   
                error_log("[" . now() . "] sendOrderStatusWhatsapp" .json_encode($msgsent). PHP_EOL, 3, 'orderPlaceLog.txt');
            }
        }
        
        $fcm_token = isset($order->customer) ? $order->customer->cm_firebase_token : null;
        $value = Helpers::order_status_update_message($request->order_status);
        
        if($order->shipping_delivery_type == 'self_pickup' && $request->order_status == 'confirmed'){
            Helpers::brand_master_order_status_messages($request->id, $order->customer_id, 'self_pick_up_confirmed');
        }else if($order->shipping_delivery_type == 'self_pickup' && $request->order_status == 'ready_for_pickup'){
            Helpers::brand_master_order_status_messages($request->id, $order->customer_id, 'self_pick_up_ready');
        }else{
            Helpers::brand_master_order_status_messages($request->id, $order->customer_id, $request->order_status);
        }
        
        if($request->order_status == 'confirmed' || $request->order_status == 'processing' || $request->order_status == 'out_for_delivery' || $request->order_status == 'delivered'){
            try {
                $prana_tenant_id = Helpers::get_business_settings('prana_tenantId') ?? '';
                
                // Fetch branch safely
                $branch = Branch::where('id', $order->branch_id)->first();
                $loc_code = $branch->loc_code ?? '';
            
                // Update inventory
                WMSIntegration::Inventory_Update($prana_tenant_id, $order->id, $loc_code);
            
                // Correct function call (removed trailing comma)
                WMSIntegration::bb_inventory_update($order->id, $loc_code);
            } catch (\Exception $ex) {
            
                // Always log errors instead of silently ignoring
                error_log(
                    "[" . date('Y-m-d H:i:s') . "] inventory_update_error: " . $ex->getMessage() . PHP_EOL,
                    3,
                    storage_path("logs/inventory_update.log")
                );
            }
        }
        
        if($request->order_status == 'canceled' || $request->order_status == 'returned' || $request->order_status == 'failed'){
            try {

                $prana_tenant_id = Helpers::get_business_settings('prana_tenantId') ?? '';
            
                // Fetch branch safely
                $branch = Branch::where('id', $order->branch_id)->first();
                $loc_code = $branch->loc_code ?? '';
            
                // Update inventory
                WMSIntegration::Inventory_Update_on_cancel_order($prana_tenant_id, $order->id, $loc_code);
            
                // Correct function call (removed trailing comma)
                WMSIntegration::bb_inventory_update($order->id, $loc_code);
            
            } catch (\Exception $ex) {
            
                // Always log errors instead of silently ignoring
                error_log(
                    "[" . date('Y-m-d H:i:s') . "] inventory_update_error: " . $ex->getMessage() . PHP_EOL,
                    3,
                    storage_path("logs/inventory_update.log")
                );
            }
            if($order['payment_method'] == 'adcb' && !in_array($order['order_status'], ['canceled', 'failed', 'returned'])){
                // Refund only the ADCB-paid portion
                $online_amount = $order['order_amount'] - $order['wallet_amount_paid'] - $order['loyalty_amount_paid'];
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
                            'cancelled_by_admin',
                            $request->id
                        );
            
                        Toastr::success(translate('partial_amount_refuned_to_your_wallet_successfully'));
                    }
                    
                    if ($order['loyalty_amount_paid'] > 0) {
                        CustomerManager::create_loyalty_point_transaction(
                            $order->customer_id,
                            $order->id,
                            $order['loyalty_points'],
                            'point_refund_' . $request->order_status
                        );
            
                        Toastr::success(translate('loyalty_points_refuneded_successfully'));
                    }
                    
                }else{
                    
                   Toastr::error(translate($refund_status)); 
                }
            }
            // Cash on Delivery logic
            if (($order['payment_method'] == 'cash_on_delivery' || $order['payment_method'] == 'razor_pay' || $order['payment_method'] == 'phone_pe') && !in_array($order['order_status'], ['canceled', 'failed', 'returned'])) {
                $online_amount = $order['order_amount'] - $order['wallet_amount_paid'] - $order['loyalty_amount_paid'];
                // Also refund wallet amount if applicable
                if ($order['wallet_amount_paid'] > 0) {
                    CustomerManager::create_wallet_transaction(
                        $order->customer_id,
                        $order->wallet_amount_paid,
                        'add_fund_by_admin',
                        'cancelled_by_admin',
                        $request->id
                    );
        
                    Toastr::success(translate('partial_amount_refuned_to_your_wallet_successfully'));
                }
                
                if ($order['loyalty_amount_paid'] > 0) {
                    CustomerManager::create_loyalty_point_transaction(
                        $order->customer_id,
                        $order->id,
                        $order['loyalty_points'],
                        'point_refund_' . $request->order_status
                    );
        
                    Toastr::success(translate('loyalty_points_refuneded_successfully'));
                }
            
                if ($order['payment_status'] == 'paid') {
                    CustomerManager::create_wallet_transaction(
                        $order->customer_id,
                        $online_amount,
                        'add_fund_by_admin',
                        'cancelled_by_admin',
                        $request->id
                    );
            
                    Toastr::success(translate('amount_refuned_to_your_wallet_successfully'));
                }
            }
            
            if($order['payment_method'] == 'pay_by_wallet' && !in_array($order['order_status'], ['canceled', 'failed', 'returned'])){
                $online_amount = $order['order_amount'] - $order['loyalty_amount_paid'];
                
                
                if ($order['loyalty_amount_paid'] > 0) {
                    CustomerManager::create_loyalty_point_transaction(
                        $order->customer_id,
                        $order->id,
                        $order['loyalty_points'],
                        'point_refund_' . $request->order_status
                    );
        
                    Toastr::success(translate('loyalty_points_refuneded_successfully'));
                }
            
                if ($order['payment_status'] == 'paid') {
                    CustomerManager::create_wallet_transaction(
                        $order->customer_id,
                        $online_amount,
                        'add_fund_by_admin',
                        'cancelled_by_admin',
                        $request->id
                    );
            
                    Toastr::success(translate('amount_refuned_to_your_wallet_successfully'));
                }
            }
            
            if($order['payment_method'] == 'loyalty' && !in_array($order['order_status'], ['canceled', 'failed', 'returned'])){
                
                
                
                if ($order['loyalty_amount_paid'] > 0) {
                    CustomerManager::create_loyalty_point_transaction(
                        $order->customer_id,
                        $order->id,
                        $order['loyalty_points'],
                        'point_refund_' . $request->order_status
                    );
        
                    Toastr::success(translate('loyalty_points_refuneded_successfully'));
                }
            
                
            }
            
            $loyaltyPointsData = LoyaltyPointTransaction::where([
                'reference' => $order->id,
                'transaction_type' => 'order_place',
            ])->first();
            
            if ($loyaltyPointsData && !in_array($order['order_status'], ['canceled', 'failed', 'returned'])) {
                CustomerManager::create_loyalty_point_transaction(
                    $order->customer_id,
                    $order->id,
                    $loyaltyPointsData->credit,
                    'refund_order'
                );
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
        if($request->order_status == 'delivery_started'){
            Order::where(['id' => $request['id']])->update([
                'delivery_started_date'=>date('Y-m-d H:i:s',strtotime(now())),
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
        
        try {
            $fcm_token_picker_man = $order->picker_man->fcm_token;
            // if ($request->order_status == 'canceled' && $value != null) {
                $data = [
                    'title' => translate('order'),
                    'description' => $value,
                    'order_id' => $order['id'],
                    'image' => '',
                ];
                if($order->picker_man_id) {
                    self::add_pickerman_push_notification($data, $order->picker_man_id);
                }
                Helpers::send_push_notif_to_device($fcm_token_picker_man, $data);
            // }
        } catch (\Exception $e) {
        }

        $order->order_status = $request->order_status;
        OrderManager::stock_update_on_order_status_change($order, $request->order_status);
        $order->save();

        if($loyalty_point_status == 1)
        {
            if($request->order_status == 'delivered' && $order->payment_status =='paid'){
                CustomerManager::create_loyalty_point_transaction($order->customer_id, $order->id, Convert::default($order->order_amount-$order->shipping_cost-$order->platform_charges), 'order_place');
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
        $mpdf_view = View::make('admin-views.order.nrtc-invoice',
            compact('order', 'seller', 'company_phone', 'company_name', 'company_email', 'company_web_logo', 'company_address', 'company_state', 'company_city', 'company_gst', 'company_fssai', 'country_code')
        );
        // $mpdf_view = View::make('admin-views.order.invoice',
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

    // public function bulk_export_data(Request $request, $status)
    // {
        
        
    //     $search = $request['search'];
    //     $filter = $request['filter'];
    //     $from = $request['from'];
    //     $to = $request['to'];
    //     $delivery_man_id = $request['delivery_man_id'];
    //     $city = $request['city'] ?? '';
    //     $delivery_date = $request['delivery_date'];

    //     if ($status != 'all') {
    //         $orders = Order::when($filter,function($q) use($filter){
    //             $q->when($filter == 'all', function($q){
    //                 return $q;
    //             })
    //                 ->when($filter == 'POS', function ($q){
    //                     $q->whereHas('details', function ($q){
    //                         $q->where('order_type', 'POS');
    //                     });
    //                 })
    //                 ->when($filter == 'admin' || $filter == 'seller', function($q) use($filter){
    //                     $q->whereHas('details', function ($query) use ($filter){
    //                         $query->whereHas('product', function ($query) use ($filter){
    //                             $query->where('added_by', $filter);
    //                         });
    //                     });
    //                 });
    //         })
    //             ->with(['customer'])->where(function($query) use ($status){
    //                 $query->orWhere('order_status',$status)
    //                     ->orWhere('payment_status',$status);
    //             });
    //     } else {
    //         $orders = Order::with(['customer'])
    //             ->when($filter,function($q) use($filter){
    //                 $q->when($filter == 'all', function($q){
    //                     return $q;
    //                 })
    //                     ->when($filter == 'POS', function ($q){
    //                         $q->whereHas('details', function ($q){
    //                             $q->where('order_type', 'POS');
    //                         });
    //                     })
    //                     ->when(($filter == 'admin' || $filter == 'seller'), function($q) use($filter){
    //                         $q->whereHas('details', function ($query) use ($filter){
    //                             $query->whereHas('product', function ($query) use ($filter){
    //                                 $query->where('added_by', $filter);
    //                             });
    //                         });
    //                     });
    //             });
    //     }

    //     $key = $request['search'] ? explode(' ', $request['search']) : '';
    //     $orders = $orders->when($request->has('search') && $search!=null,function ($q) use ($key) {
    //             $q->where(function($qq) use ($key){
    //                 foreach ($key as $value) {
    //                     $qq->where('id', 'like', "%{$value}%")
    //                         ->orWhere('order_status', 'like', "%{$value}%")
    //                         ->orWhere('transaction_ref', 'like', "%{$value}%");
    //                 }});
    //         })
    //         ->when($request->has('delivery_man_id') && $delivery_man_id, function($query) use($delivery_man_id){
    //             $query->where('delivery_man_id', $delivery_man_id);
    //         })
    //         ->when(!empty(trim($city)), function ($q) use ($city) {
    //             $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(shipping_address_data, '$.city')) = ?", [$city]);
    //         })->when(empty($delivery_date) && !empty($from) && !empty($to), function($dateQuery) use($from, $to) {
    //             $dateQuery->whereDate('created_at', '>=',$from)
    //                 ->whereDate('created_at', '<=',$to);
    //         })->when($delivery_date, function ($q) use($delivery_date){
    //             $q->where(['delivery_date'=> $delivery_date]);
    //         })
    //         ->orderBy('id', 'DESC')->get();

    //     if ($orders->count()==0) {
    //         Toastr::warning(\App\CPU\translate('Data is Not available!!!'));
    //         return back();
    //     }

    //     $storage = array();

    //     foreach ($orders as $item) {

    //         $order_amount = $item->order_amount + $item->platform_charges;
    //         $discount_amount = $item->discount_amount;
    //         $shipping_cost = $item->shipping_cost;
    //         $extra_discount = $item->extra_discount;
    //         $cancelledBy = $item->cancelled_by ? json_decode($item->cancelled_by, true) : null;
            
    //         $storage[] = [
    //             'order_id'=>$item->id,
    //             'Customer Id' => $item->customer_id,
    //             'Customer Name'=> isset($item->customer) ? $item->customer->f_name. ' '.$item->customer->l_name:'not found',
    //             // 'Order Group Id' => $item->order_group_id,
    //             // 'Order Date' => $item->created_at,
    //             'Delivery Date' => $item->delivery_date,
    //             'Order Status' => $item->order_status,
    //             'Cancelled By' => $cancelledBy 
    //                 ? ($cancelledBy['role'] ?? '') . ' (' . ($cancelledBy['name'] ?? '') . ')' 
    //                     . (!empty($cancelledBy['email']) ? "\n" . $cancelledBy['email'] : '') 
    //                 : '-',
    //             'Order Amount' => Helpers::currency_converter($order_amount),
    //             // 'Order Type' => $item->order_type,
    //             'Coupon Code' => $item->coupon_code,
    //             'Discount Amount' => Helpers::currency_converter($discount_amount),
    //             'Discount Type' => $item->discount_type,
    //             // 'Extra Discount' => Helpers::currency_converter($extra_discount),
    //             // 'Extra Discount Type' => $item->extra_discount_type,
    //             'Payment Status' => $item->payment_status,
    //             'Payment Method' => $item->payment_method,
    //             'Transaction_ref' => $item->transaction_ref,
    //             'Verification Code' => $item->verification_code,
    //             'Billing Address' => isset($item->billingAddress)? $item->billingAddress->address:'not found',
    //             // 'Billing Address Data' => $item->billing_address_data,
    //             // 'Shipping Type' => $item->shipping_type,
    //             'Shipping Address' => isset($item->shippingAddress)? $item->shippingAddress->address:'not found',
    //             // 'Shipping Method Id' => $item->shipping_method_id,
    //             'Shipping Method Name' => isset($item->shipping)? $item->shipping->title:'not found',
    //             'Shipping Cost' => Helpers::currency_converter($shipping_cost),
    //             // 'Seller Id' => $item->seller_id,
    //             // 'Seller Name' => isset($item->seller)? $item->seller->f_name. ' '.$item->seller->l_name:'not found',
    //             // 'Seller Email'  => isset($item->seller)? $item->seller->email:'not found',
    //             // 'Seller Phone'  => isset($item->seller)? $item->seller->phone:'not found',
    //             // 'Seller Is' => $item->seller_is,
    //             // 'Shipping Address Data' => $item->shipping_address_data,
    //             'Delivery Type' => $item->delivery_type,
              
    //             'Delivery Man Id' => $item->delivery_man_id,
    //             // 'Delivery Service Name' => $item->delivery_service_name,
    //             // 'Third Party Delivery Tracking Id' => $item->third_party_delivery_tracking_id,
    //             // 'Checked' => $item->checked,

    //         ];
    //     }

    //     return (new FastExcel($storage))->download('Order_All_details.xlsx');
    // }
    
    public function bulk_export_data(Request $request, $status)
    {
        $admin = auth('admin')->user();
        $adminVillageId = $admin->village_id ?? null;
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $search = $request['search'];
        $filter = $request['filter'];
        $from = $request['from'];
        $to = $request['to'];
        $delivery_man_id = $request['delivery_man_id'];
        $city = $request['city'] ?? '';
        $delivery_date = $request['delivery_date'];
        $prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0;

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
                ->with(['customer', 'dairyRoute', 'walletTransaction', 'latestTransfer.reason', 'latestTransfer.fromBranch', 'latestTransfer.toBranch',])->where(function($query) use ($status){
                    $query->orWhere('order_status',$status)
                        ->orWhere('payment_status',$status);
                });
        } else {
            $orders = Order::with(['customer', 'dairyRoute', 'walletTransaction', 'latestTransfer.reason', 'latestTransfer.fromBranch', 'latestTransfer.toBranch',])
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
            })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                $q->whereHas('customer', function ($q) use ($adminVillageId) {
                    $q->where('village_id', $adminVillageId);
                });
            })->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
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
            $time_slot_dataa = isset($item->time_slot_id) ? $item->time_slot_id : NULL;
            $time_slot_data = $time_slot_dataa ? TimeSlot::find($time_slot_dataa) : NULL;
            $cancelledBy = $item->cancelled_by ? json_decode($item->cancelled_by, true) : null;
            $routeName = '-';
            $creditLimit = '-';
            $paymentMethod = $item->payment_method;
            
            if ($prompt_membership_flag == 1) {
                $routeName = $item->dairyRoute->route_name ?? '-';
                $creditLimit = $item->customer->wallet_balance ?? '-';
                $villageName = $item->customer->village->name ?? '-';
                $paymentMethod = 'Credit';
                    $creditLimit = 25000;
                
                    // Latest wallet transaction balance
                    $creditBalance = optional($item->walletTransaction)->balance ?? 0;
            }
            
            $orderType = $item->express_order == 1
                ? 'Express Delivery'
                : (
                    $prompt_membership_flag == 1 
                    && $item->shipping_delivery_type == 'delivery'
                        ? 'Home Delivery'
                        : ucfirst($item->shipping_delivery_type)
                );
                
            $latestTransfer = $item->latestTransfer;

            $fromBranchName = $latestTransfer->fromBranch->name ?? '-';
            $toBranchName   = $latestTransfer->toBranch->name ?? '-';
            
            $transferReason = $latestTransfer
                ? ($latestTransfer->reason_value
                    ?? optional($latestTransfer->reason)->reason
                    ?? '-')
                : '-';
            
            $transferDate = $latestTransfer
                ? $latestTransfer->created_at->format('d M Y h:i A')
                : '-';

            
            $storage[] = [
                'Order ID'=>$item->id,
                'Order Date' => date('d M Y', strtotime($item->created_at)),
                'Order Time' => date('h:i A', strtotime($item->created_at)),
                'Delivery Date' => isset($item->delivery_date) ? date('d M Y', strtotime($item->delivery_date)) : '',
                'Time Slot' => isset($time_slot_data) ? date('h:i A', strtotime($time_slot_data->start_time)). ' - ' .date('h:i A', strtotime($time_slot_data->end_time)) : '',
                'Customer Id' => $item->customer_id,
                'Customer Name'=> isset($item->customer) ? $item->customer->f_name. ' '.$item->customer->l_name:'not found',
                'Order Group Id' => $item->order_group_id,
                'Order Status' => $item->order_status,
                'Cancelled By' => $cancelledBy 
                    ? ($cancelledBy['role'] ?? '') . ' (' . ($cancelledBy['name'] ?? '') . ')' 
                        . (!empty($cancelledBy['email']) ? "\n" . $cancelledBy['email'] : '') 
                    : '-',
                'Order Amount' => $order_amount,
                // 'Order Type' => $item->order_type,
                'Order Type' => ucfirst($item->express_order == 1 ? 'express delivery' : $item->shipping_delivery_type),
                'Coupon Code' => $item->coupon_code,
                'Discount Amount' => $discount_amount,
                'Discount Type' => $item->discount_type,
                'Extra Discount' => $extra_discount,
                'Extra Discount Type' => $item->extra_discount_type,
                'Payment Status' => $item->payment_status,
                'Payment Method' => $paymentMethod,
                'Transaction_ref' => $item->transaction_ref,
                'Verification Code' => $item->verification_code,
                'Billing Address' => isset($item->billingAddress)? $item->billingAddress->address:'not found',
                'Billing Address Data' => $item->billing_address_data,
                'Shipping Type' => $item->shipping_type,
                'Shipping Address' => isset($item->shippingAddress)? $item->shippingAddress->address:'not found',
                'Shipping Method Id' => $item->shipping_method_id,
                'Shipping Method Name' => isset($item->shipping)? $item->shipping->title:'not found',
                'Shipping Cost' => $shipping_cost,
                'Seller Id' => $item->seller_id,
                'Seller Name' => isset($item->seller)? $item->seller->f_name. ' '.$item->seller->l_name:'not found',
                'Seller Email'  => isset($item->seller)? $item->seller->email:'not found',
                'Seller Phone'  => isset($item->seller)? $item->seller->phone:'not found',
                'Seller Is' => $item->seller_is,
                'Shipping Address Data' => $item->shipping_address_data,
                'Delivery Type' => $item->delivery_type,
                'Delivery Man Id' => $item->delivery_man_id,
                'Delivery Service Name' => $item->delivery_service_name,
                'Third Party Delivery Tracking Id' => $item->third_party_delivery_tracking_id,
                'Checked' => $item->checked,
                'Transferred From Branch' => $fromBranchName,
                'Transferred To Branch'   => $toBranchName,
                'Transfer Reason'         => $transferReason,
                'Transfer Date & Time'    => $transferDate,

            ];
            
            if ($prompt_membership_flag == 1) {
                $storage[count($storage) - 1]['Route Name']
                    = $item->dairyRoute->route_name ?? '-';
            
                $storage[count($storage) - 1]['Village']
                    = $item->customer->village->name ?? '-';
            
                $storage[count($storage) - 1]['Credit Limit']
                    = $creditLimit;
            
                $storage[count($storage) - 1]['Credit Balance']
                    = $creditBalance;
                    
                $storage[count($storage) - 1]['Prompt Membership ID'] = $item->customer->prompt_membership_id ?? '-';
            }
        }
        return Excel::download(new OrdersExport($storage), 'Order_All_Details.xlsx');
        // return (new FastExcel($storage))->download('Order_All_details.xlsx');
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
            $mpdf_view = View::make('admin-views.order.pick-list-invoice', compact('order', 'seller', 'company_phone', 'company_name', 'company_email', 'company_web_logo', 'order_info'));
    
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
            try {

                $prana_tenant_id = Helpers::get_business_settings('prana_tenantId') ?? '';
            
                // Fetch branch safely
                $branch = Branch::where('id', $order->branch_id)->first();
                $loc_code = $branch->loc_code ?? '';
            
                // Update inventory
                WMSIntegration::Inventory_Update_on_cancel_order($prana_tenant_id, $order->id, $loc_code);
            
                // Correct function call (removed trailing comma)
                WMSIntegration::bb_inventory_update($order->id, $loc_code);
            
            } catch (\Exception $ex) {
            
                // Always log errors instead of silently ignoring
                error_log(
                    "[" . date('Y-m-d H:i:s') . "] inventory_update_error: " . $ex->getMessage() . PHP_EOL,
                    3,
                    storage_path("logs/inventory_update.log")
                );
            }
            $admin = auth('admin')->user();

            if ($admin) {
                $roleName = AdminRole::where('id', $admin->admin_role_id)->value('name');

                $cancelledBy = [
                    'id'   => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'role' => $roleName,
                ];
                $order->cancelled_by = json_encode($cancelledBy);
                $order->save();
                OrderManager::addCancelledHistory($order->id, json_encode($cancelledBy));
            }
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
            if($order['payment_method'] == 'adcb' && !in_array($order['order_status'], ['canceled', 'failed', 'returned'])){
                // Refund only the ADCB-paid portion
                $online_amount = $order['order_amount'] - $order['wallet_amount_paid'] - $order['loyalty_amount_paid'];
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
                            'cancelled_by_admin',
                            $request->id
                        );
            
                        Toastr::success(translate('partial_amount_refuned_to_your_wallet_successfully'));
                    }
                    
                    if ($order['loyalty_amount_paid'] > 0) {
                        CustomerManager::create_loyalty_point_transaction(
                            $order->customer_id,
                            $order->id,
                            $order['loyalty_points'],
                            'point_refund_' . $request->order_status
                        );
            
                        Toastr::success(translate('loyalty_points_refuneded_successfully'));
                    }
                    
                }else{
                    
                   Toastr::error(translate($refund_status)); 
                }
            }
            // Cash on Delivery logic
            if (($order['payment_method'] == 'cash_on_delivery' || $order['payment_method'] == 'razor_pay' || $order['payment_method'] == 'phone_pe') && !in_array($order['order_status'], ['canceled', 'failed', 'returned'])) {
                $online_amount = $order['order_amount'] - $order['wallet_amount_paid'] - $order['loyalty_amount_paid'];
                // Also refund wallet amount if applicable
                if ($order['wallet_amount_paid'] > 0) {
                    CustomerManager::create_wallet_transaction(
                        $order->customer_id,
                        $order->wallet_amount_paid,
                        'add_fund_by_admin',
                        'cancelled_by_admin',
                        $request->id
                    );
        
                    Toastr::success(translate('partial_amount_refuned_to_your_wallet_successfully'));
                }
                
                if ($order['loyalty_amount_paid'] > 0) {
                    CustomerManager::create_loyalty_point_transaction(
                        $order->customer_id,
                        $order->id,
                        $order['loyalty_points'],
                        'point_refund_' . $request->order_status
                    );
        
                    Toastr::success(translate('loyalty_points_refuneded_successfully'));
                }
            
                if ($order['payment_status'] == 'paid') {
                    CustomerManager::create_wallet_transaction(
                        $order->customer_id,
                        $online_amount,
                        'add_fund_by_admin',
                        'cancelled_by_admin',
                        $request->id
                    );
            
                    Toastr::success(translate('amount_refuned_to_your_wallet_successfully'));
                }
            }
            
            if($order['payment_method'] == 'pay_by_wallet' && !in_array($order['order_status'], ['canceled', 'failed', 'returned'])){
                $online_amount = $order['order_amount'] - $order['loyalty_amount_paid'];
                
                
                if ($order['loyalty_amount_paid'] > 0) {
                    CustomerManager::create_loyalty_point_transaction(
                        $order->customer_id,
                        $order->id,
                        $order['loyalty_points'],
                        'point_refund_' . $request->order_status
                    );
        
                    Toastr::success(translate('loyalty_points_refuneded_successfully'));
                }
            
                if ($order['payment_status'] == 'paid') {
                    CustomerManager::create_wallet_transaction(
                        $order->customer_id,
                        $online_amount,
                        'add_fund_by_admin',
                        'cancelled_by_admin',
                        $request->id
                    );
            
                    Toastr::success(translate('amount_refuned_to_your_wallet_successfully'));
                }
            }
            
            if($order['payment_method'] == 'loyalty' && !in_array($order['order_status'], ['canceled', 'failed', 'returned'])){
                
                
                
                if ($order['loyalty_amount_paid'] > 0) {
                    CustomerManager::create_loyalty_point_transaction(
                        $order->customer_id,
                        $order->id,
                        $order['loyalty_points'],
                        'point_refund_' . $request->order_status
                    );
        
                    Toastr::success(translate('loyalty_points_refuneded_successfully'));
                }
            
                
            }
            
            $loyaltyPointsData = LoyaltyPointTransaction::where([
                'reference' => $order->id,
                'transaction_type' => 'order_place',
            ])->first();
            
            if ($loyaltyPointsData && !in_array($order['order_status'], ['canceled', 'failed', 'returned'])) {
                CustomerManager::create_loyalty_point_transaction(
                    $order->customer_id,
                    $order->id,
                    $loyaltyPointsData->credit,
                    'refund_order'
                );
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
    
    public function order_rejection_reason(Request $request)
    {
        $order = Order::find($request->id);
    
        if (!$order) {
            Toastr::error('Order not found');
            return back();
        }
    
        // Block delivered
        if ($order->order_status == 'delivered') {
            Toastr::error('Delivered order cannot be rejected');
            return back();
        }
    
        // Block approved
        if ($order->order_status == 'approved') {
            Toastr::error('Approved order cannot be rejected');
            return back();
        }
    
        // Process reason
        if ($request->reason == 0) {
            if (!$request->enter_reason) {
                Toastr::error('Please enter reason!');
                return back();
            }
            $reason_id = 0;
            $reason_text = $request->enter_reason;
        } else {
            $reason = SupportReason::find($request->reason);
            if (!$reason) {
                Toastr::error('Invalid reason provided');
                return back();
            }
            $reason_id = $reason->id;
            $reason_text = $reason->reason_title;
        }
    
        // Update order
        $order->order_status = 'rejected';
        $order->rejection_reason_id = $reason_id;
        $order->rejection_reason = $reason_text;
        $order->save();
        if(isset($order->customer->phone)){
            $msgsent = OrderManager::sendOrderStatusWhatsapp($order->customer->phone, 'rejected');   
            error_log("[" . now() . "] sendOrderStatusWhatsapp" .json_encode($msgsent). PHP_EOL, 3, 'orderPlaceLog.txt');
        }
        OrderManager::stock_update_on_order_status_change($order, $request->order_status);
        Helpers::brand_master_order_status_messages($order->id, $order->customer_id, 'rejected');
        Toastr::success('Order rejected successfully');
        return back();
    }
    
    
    // public function verifyOtp(Request $request)

    // {
    //     $order = Order::find($request->order_id);
    //     if (!$order) {
    //         error_log("[" . now() . "] OTP Verification FAILED - Order Not Found (Order ID: {$request->order_id})" . PHP_EOL, 3, storage_path('logs/otpVerificationLog.txt'));
    //         return response()->json(['success' => false, 'message' => 'Order not found']);
    //     }
    //     if ($order->verification_code == $request->otp) {
    //         $order->order_status = 'delivered';
    //         $order->save();
    //         error_log("[" . now() . "] OTP Verified SUCCESSFULLY for Order ID: {$order->id}, OTP: {$request->otp}" . PHP_EOL, 3, storage_path('logs/otpVerificationLog.txt'));
    //         return response()->json(['success' => true]);
    //     } else {
    //         error_log("[" . now() . "] OTP Verification FAILED for Order ID: {$order->id}, Entered OTP: {$request->otp}, Expected OTP: {$order->verification_code}" . PHP_EOL, 3, storage_path('logs/otpVerificationLog.txt'));
    //         return response()->json(['success' => false, 'message' => 'Incorrect OTP']);
    //     }
    // }
    
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'order_id' => 'required|integer',
            'otp' => 'required'
        ]);
    
        $order = Order::find($request->order_id);
    
        if (!$order) {
            error_log("[" . now() . "] OTP Verification FAILED - Order Not Found (Order ID: {$request->order_id})" . PHP_EOL, 3, storage_path('logs/otpVerificationLog.txt'));
            return response()->json(['success' => false, 'message' => 'Order not found'], 404);
        }
    
        // Use strict comparison and trim OTP
        if ((string) $order->verification_code !== trim((string) $request->otp)) {
            error_log("[" . now() . "] OTP Verification FAILED for Order ID: {$order->id}, Entered OTP: {$request->otp}, Expected OTP: {$order->verification_code}" . PHP_EOL, 3, storage_path('logs/otpVerificationLog.txt'));
            return response()->json(['success' => false, 'message' => 'Incorrect OTP'], 422);
        }
    
        // Update order status
        OrderManager::stock_update_on_order_status_change($order, 'delivered');
        $order->order_status = 'delivered';
        $order->save();
    
        /* ---------------- Push Notification ---------------- */
        $fcm_token = optional($order->customer)->cm_firebase_token;
        $message = Helpers::order_status_update_message('delivered');
    
        if ($fcm_token && $message) {
            try {
                Helpers::send_push_notif_to_device($fcm_token, [
                    'title' => translate('Order'),
                    'description' => $message,
                    'order_id' => $order->id,
                    'image' => '',
                ]);
            } catch (\Exception $e) {
                // Log silently
            }
        }
    
        /* ---------------- Loyalty Points ---------------- */
        $loyalty_point_status = BusinessSetting::where('type', 'loyalty_point_status')->value('value');
    
        if ($loyalty_point_status == 1 && $order->payment_status === 'paid') {
            CustomerManager::create_loyalty_point_transaction(
                $order->customer_id,
                $order->id,
                Convert::default(
                    $order->order_amount - $order->shipping_cost - $order->platform_charges
                ),
                'order_place'
            );
        }
    
        /* ---------------- Delivery Man Wallet ---------------- */
        if ($order->delivery_man_id) {
            $dm_wallet = DeliverymanWallet::firstOrCreate(
                ['delivery_man_id' => $order->delivery_man_id],
                [
                    'current_balance' => 0,
                    'cash_in_hand' => 0,
                    'pending_withdraw' => 0,
                    'total_withdraw' => 0,
                ]
            );
    
            $cash_in_hand = $order->payment_method === 'cash_on_delivery'
                ? BackEndHelper::currency_to_usd($order->order_amount)
                : 0;
    
            $dm_wallet->current_balance += BackEndHelper::currency_to_usd($order->deliveryman_charge ?? 0);
            $dm_wallet->cash_in_hand += $cash_in_hand;
            $dm_wallet->save();
    
            if (!empty($order->deliveryman_charge)) {
                DeliveryManTransaction::create([
                    'delivery_man_id' => $order->delivery_man_id,
                    'user_id' => 0,
                    'user_type' => 'admin',
                    'credit' => BackEndHelper::currency_to_usd($order->deliveryman_charge),
                    'transaction_id' => (string) \Illuminate\Support\Str::uuid(),
                    'transaction_type' => 'deliveryman_charge',
                ]);
            }
        }
    
        /* ---------------- Order History ---------------- */
        self::add_order_status_history($order->id, 0, 'delivered', 'admin');
    
        /* ---------------- Seller Wallet & Order Details ---------------- */
        if (!is_null($order->seller_id)) {
            OrderManager::wallet_manage_on_order_status_change($order, 'admin');
            OrderDetail::where('order_id', $order->id)
                ->update(['delivery_status' => 'delivered']);
        }
    
        error_log("[" . now() . "] OTP Verified SUCCESSFULLY for Order ID: {$order->id}" . PHP_EOL, 3, storage_path('logs/otpVerificationLog.txt'));
    
        return response()->json(['success' => true, 'message' => 'Order delivered successfully']);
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
    
    public function refund_generate_invoice($id)
    {
        try{
        $company_phone =BusinessSetting::where('type', 'company_phone')->first()->value;
        $company_email =BusinessSetting::where('type', 'company_email')->first()->value;
        $company_name =BusinessSetting::where('type', 'company_name')->first()->value;
        $company_web_logo =BusinessSetting::where('type', 'company_web_logo')->first()->value;
      
        $order = Order::with('seller')->with('shipping')->with('refund_details')->where('id', $id)->first();
        $seller = Seller::find($order->details->first()->seller_id);
        $data["email"] = $order->customer !=null?$order->customer["email"]:\App\CPU\translate('email_not_found');
        $data["client_name"] = $order->customer !=null? $order->customer["f_name"] . ' ' . $order->customer["l_name"]:\App\CPU\translate('customer_not_found');
        $data["order"] = $order;
        
        $mpdf_view = View::make('admin-views.order.refund-invoice',
            compact('order', 'seller', 'company_phone', 'company_name', 'company_email', 'company_web_logo')
        );
        Helpers::gen_mpdf($mpdf_view, 'refund_invoice_', $order->id);
        }catch (\Exception $exception) {
            Toastr::error($exception->getMessage());
            return back();
        }
    }
    
    // public function change_dashboard(Request $request)
    // {
    //     try {
    //         $branchId = $request->input('id');
    
    //         // Always update session branch_id
    //         session()->put('admin_branch_id', $branchId);
    
    //         // Handle "all" branches
    //         if ($branchId === 'all') {
    //             Toastr::success('Switched to all branches!');
    //             return response()->json([
    //                 'status' => 1,
    //                 'message' => 'Branch is switched to All Branches!',
    //                 'title' => 'All Locations'
    //             ]);
    //         }
    
    //         // Retrieve branch if not "all"
    //         $branch = Branch::active()->find((int) $branchId);
    
    //         if ($branch) {
    //             Toastr::success('Branch changed!');
    //             return response()->json([
    //                 'status' => 1,
    //                 'message' => 'Branch is switched to ' . $branch->name . '!',
    //                 'title' => $branch->name
    //             ]);
    //         }
    
    //         // Fallback if branch not found
    //         Toastr::warning('Branch not found or inactive.');
    //         return response()->json([
    //             'status' => 0,
    //             'message' => 'Selected branch not found or inactive.',
    //             'title' => 'Invalid Branch'
    //         ]);
    
    //     } catch (\Exception $e) {
    //         Toastr::error('An unexpected error occurred.');
    //         return response()->json([
    //             'status' => 0,
    //             'message' => 'An error occurred while switching branches.',
    //             'title' => 'Error'
    //         ]);
    //     }
    // }
    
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
    
    
    public function selected_orders_delivery(Request $request)
    {
        try {
            $var_data = [];
            $data = $request['key'];
            $delivery_man_id = $request['delivery_man_id'];

    

            if (!empty($delivery_man_id) && $delivery_man_id !== "null") {
                $request->validate([
                    'delivery_man_id' => 'required',
                ], [
                    'delivery_man_id.required' => 'Delivery Man is required',
                ]);

    

                foreach ($data as $d) {
                    $var_data[] = $d['value'];
                }

                Order::whereNotIn('order_status', ['delivered', 'returned', 'failed', 'canceled'])
                    ->whereIn('id', $var_data)
                    ->update([
                        'delivery_man_id' => $delivery_man_id,
                        'delivery_type' => 'self_delivery',
                        'shipping_delivery_type' => 'delivery',
                        'order_status' => 'out_for_delivery',
                        'delivery_service_name' => null,
                        'third_party_delivery_tracking_id' => null,
                        'is_pause' => 0,
                        'cause' => null,
                        'out_for_delivery_date' => now(),
                    ]);
                Toastr::success('Delivery Man', 'Assigned Successfully!');
            }
            return response()->json(['status' => 1]);
        } catch (\Exception $exception) {
            Toastr::error('Something went wrong');
            return response()->json(['status' => 0]);
        }

    }

    

    

    public function selected_orders(Request $request)
    {
        try {
            $var_data = [];
            $data = $request['key'];
            $picker_man_id = $request['picker_man_id'];
    
            if (!empty($picker_man_id) && $picker_man_id !== "null") {
                $request->validate([
                    'picker_man_id' => 'required',
                ], [
                    'picker_man_id.required' => 'Picker Man is required',
                ]);

    

                foreach ($data as $d) {
                    $var_data[] = $d['value'];
                }

    

                Order::whereNotIn('order_status', ['delivered', 'returned', 'failed', 'canceled'])
                    ->whereIn('id', $var_data)
                    ->update([
                        'picker_man_id' => $picker_man_id,
                        'picking_date' => now(),
                        'order_status' => 'picking',
                    ]);

                $orders = Order::whereIn('id', $var_data)->get();
                foreach ($orders as $order) {
                    $fcm_token = optional($order->picker_man)->fcm_token;
                    $value = Helpers::order_status_update_message('picking');
                    Helpers::brand_master_order_status_messages($order->id, $order->customer_id, 'picking');
                    if (!empty($fcm_token) && $value) {
                        $data = [
                            'title' => translate('Order'),
                            'description' => $value,
                            'order_id' => $order->id,
                            'image' => '',
                        ];
                        Helpers::send_push_notif_to_device($fcm_token, $data);
                    }
                }
                Toastr::success('Picker Man', 'Assigned Successfully!');
            }
            return response()->json(['status' => 1]);
        } catch (\Exception $exception) {
            Toastr::error('Something went wrong');
            return response()->json(['status' => 0]);
        }
    }
    
    
    // public function generate_kot_print($id)
    // {
    //     try{
    //     DB::table('orders')->update(['kot_status' => 1]);
    //     $order = Order::find($id);
    //     $order->kot_status = 0;
    //     $order->save();
    //     Toastr::success(\App\CPU\translate('kot_printed_successfully!'));
    //     return back();
    //     }catch (\Exception $exception) {
    //         Toastr::error('');
    //         return back();
    //     }
    // }
    
    
    public function edit(Request $request)
    {
        try{
        $edit_order_details = OrderDetail::where('id',$request['id'])->first();
        return response()->json($edit_order_details);
        }catch (\Exception $exception) {
            Toastr::error('');
            return back();
        }
    }

    
    
    public function update(Request $request)
    {
     try{
           $order_details = OrderDetail::where(['id' => $request['od_id']])->first();
           $old_qty = (int) $order_details->qty;
           $new_qty = (int) $request->edit_product_qty;
           $order=Order::where(['id' => $request['id']])->first();
           if($order->partially_picked_status==1){
             if($order_details->partially_picked_qty>$request->edit_product_qty){
                 Toastr::warning('Quantity should not be more than picked quantity !');
                 return redirect('admin/orders/details/'.$request['id'])->with('flash_message', 'Quantity should not be more than picked quantity !');
             }
             
             if($order_details->partially_picked_qty==0){
                 Toastr::warning('Quantity Should Not be editable !');
                 return redirect('admin/orders/details/'.$request['id'])->with('flash_message', 'Quantity Should Not be editable !');
             }
           }
           $final_qty=$order_details->qty-$request->edit_product_qty;
           $tax=($order_details->tax/$order_details->qty)*$request->edit_product_qty;
           $discount=($order_details->discount/$order_details->qty)*$request->edit_product_qty;
           $order_details_save = OrderDetail::where(['id' => $request['od_id']])->first();
           $order_details_save->qty = $request->edit_product_qty;
           $order_details_save->tax = $tax;
           $order_details_save->discount = $discount;
           $order_details_save->save();
    
           $order_id=$request['id'];
    
           $order = Order::where(['id' => $request['id']])->first();
           $amount=($order_details->price*$request->edit_product_qty);
           
               if($order->order_amount>$amount){
                  $order_save = Order::where(['id' => $request['id']])->first();
                  $order_d = OrderDetail::where(['id' => $request['od_id']])->first();
                  $tax_o=($order_d->tax/$order_d->qty)*$final_qty;
                  $discount_o=($order_d->discount/$order_d->qty)*$final_qty;
                  $cal_amo=($order_d->price*$final_qty)+$tax_o-$discount_o;
                  $order_save->order_amount=$order->order_amount-$cal_amo;
                  if ($new_qty < $old_qty) {
                    $order_save->is_modified = 1;
                  }
                  $order_save->save();
               }
           
           
    
    
    
           Toastr::success('Details updated successfully!');
           return redirect('admin/orders/details/'.$order_id)->with('flash_message', 'Details updated successfully!');
        }catch (\Exception $exception) {
            Toastr::error('');
            return back();
        }
    }


    
    
    // public function delete(Request $request)
    // {
    //     try{
           
    //     $delete_reason=$request->enter_reason_for_delete;
    //     $order_details = OrderDetail::where(['id' => $request['order_detail_id']])->first();
    //     $order = Order::where(['id' => $order_details->order_id])->first();
    //     if($order->partially_delivered_status==1){
    //      if($order_details->partially_delivered_qty!=0||$order_details->partially_delivered_qty!=null){
    //          Toastr::warning('Item should not be delete !');
    //          return redirect('admin/orders/details/'.$order_details->order_id)->with('flash_message', 'Item should not be delete !');
    //         }
    //     }
        
    //     $order_details_count = OrderDetail::where(['order_id' => $order_details->order_id])->get();
    //     $product=json_decode($order_details->product_details,true);
    //     if($order_details_count->count()>1){
            
    //         $amount= ($order_details->price*$order_details->qty)+$order_details->tax-$order_details->discount;
    //         $order=Order::where('id',$order_details->order_id)->first();
    //         if(!isset($order->customer))
    //         {
    //             return response()->json(['customer_status'=>0],200);
    //         }
            
    //         $fcm_token = isset($order->customer) ? $order->customer->cm_firebase_token : null;
    //         $value = $delete_reason.' Item Of The Product '.$product['name'];
    //         if(!empty($fcm_token)) {
    //             try {
    //                 if ($value) {
    //                     $data = [
    //                         'title' => translate('Order'),
    //                         'description' => $value,
    //                         'order_id' => $order['id'],
    //                         'image' => '',
    //                     ];
    //                     Helpers::send_push_notif_to_device($fcm_token, $data);
    //                 }
    //             } catch (\Exception $e) {
    //             }
    //         }
             
    //         if ($order_details['is_stock_decreased'] == 1) {
               
    //             $product = Product::find($order_details['product_id']);
                 
    //             $type = $order_details['variant'];
    //             $var_store = [];
                
    //             foreach (json_decode($product['variation'], true) as $var) {
    //                 if ($type == $var['type']) {
    //                     $var['qty'] += $order_details['qty'];
    //                 }
    //                 array_push($var_store, $var);
    //             }
    //             Product::where(['id' => $product['id']])->update([
    //                 'variation' => json_encode($var_store),
    //                 'current_stock' => $product['current_stock'] + $order_details['qty'],
    //             ]);
    //             OrderDetail::where(['id' => $order_details['id']])->update([
    //                 'is_stock_decreased' => 0,
    //             ]);
    //         }
            
    //         $final_amount=$order->order_amount-$amount;
    //         $order->order_amount=$final_amount;
    //         $order->save();
    //         if($order->order_status=='paid'){
    //             $total_wallet_balance = auth('customer')->user()->wallet_balance;
    //             $balance=$total_wallet_balance+$amount;
    //             User::where(['id'=>auth('customer')->id()])->update(['wallet_balance'=>$balance]);
    //             $dataa='refund_of'.$order->id;
    //             $ref_type='add_wallet';
    //             $data=[];
    //             array_push($data,[
    //             'user_id' => auth('customer')->id(),
    //             'transaction_id' => Uuid::uuid4(),
    //             'credit' => $amount,
    //             'debit' => 0.00,
    //             'admin_bonus' => 0.00,
    //             'balance' => $balance,
    //             'transaction_type' => $ref_type,
    //             'reference' => $dataa,
    //             'created_at' => now(),
    //             'updated_at' => now()
    //             ]);
    //             $user_wallet = WalletTransaction::insert($data);
    //             if(!empty($fcm_token)) {
    //                 try {
    //                     if ($value) {
    //                         $data = [
    //                             'title' => translate('Order'),
    //                             'description' => 'Item amount has been credited into your wallet'.$product->name,
    //                             'order_id' => $order['id'],
    //                             'image' => '',
    //                         ];
    //                         Helpers::send_push_notif_to_device($fcm_token, $data);
    //                     }
    //                 } catch (\Exception $e) {
    //                 }
    //             }
    //         }
    //         OrderDetail::where('id',$request['order_detail_id'])->delete();
            
    //         Toastr::success('Details deleted successfully!');
    //         return back();
            
    //     }else{
            
    //         Toastr::error('Product Should Be Atleast One!');
    //         return back();
            
    //     }
    //     }catch (\Exception $exception) {
    //             Toastr::error('');
    //             return back();
    //         }
        
    // }
    public function delete(Request $request)
    {
        try{
                   // DELETE REASON (same pattern as order rejection)
            if ($request->reason == 0) {
                if (!$request->enter_reason) {
                    Toastr::error('Please enter reason!');
                    return back();
                }
                $reason_id = 0;
                $reason_text = $request->enter_reason;
            } else {
                $reason = SupportReason::find($request->reason);
                if (!$reason) {
                    Toastr::error('Invalid reason provided');
                    return back();
                }
                $reason_id = $reason->id;
                $reason_text = $reason->reason_title;
            }

        // $delete_reason=$request->enter_reason_for_delete;
         $delete_reason = $reason_text;
        $order_details = OrderDetail::where(['id' => $request['order_detail_id']])->first();
        $order = Order::where(['id' => $order_details->order_id])->first();
        if($order->partially_delivered_status==1){
         if($order_details->partially_delivered_qty!=0||$order_details->partially_delivered_qty!=null){
             Toastr::warning('Item should not be delete !');
             return redirect('admin/orders/details/'.$order_details->order_id)->with('flash_message', 'Item should not be delete !');
            }
        }
        
        $order_details_count = OrderDetail::where(['order_id' => $order_details->order_id])->get();
        $product=json_decode($order_details->product_details,true);
        if($order_details_count->count()>1){
            
            $amount= ($order_details->price*$order_details->qty)+$order_details->tax-$order_details->discount;
            $order=Order::where('id',$order_details->order_id)->first();
            if(!isset($order->customer))
            {
                return response()->json(['customer_status'=>0],200);
            }
            
            $fcm_token = isset($order->customer) ? $order->customer->cm_firebase_token : null;
            $value = $delete_reason.' Item Of The Product '.$product['name'];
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
             
            if ($order_details['is_stock_decreased'] == 1) {
               
                $product = Product::find($order_details['product_id']);
                 
                $type = $order_details['variant'];
                $var_store = [];
                
                foreach (json_decode($product['variation'], true) as $var) {
                    if ($type == $var['type']) {
                        $var['qty'] += $order_details['qty'];
                    }
                    array_push($var_store, $var);
                }
                Product::where(['id' => $product['id']])->update([
                    'variation' => json_encode($var_store),
                    'current_stock' => $product['current_stock'] + $order_details['qty'],
                ]);
                OrderDetail::where(['id' => $order_details['id']])->update([
                    'is_stock_decreased' => 0,
                ]);
            }
            
            $final_amount=$order->order_amount-$amount;
            $order->order_amount=$final_amount;
            $order->is_modified = 1;
            $order->save();
            if($order->order_status=='paid'){
                $total_wallet_balance = auth('customer')->user()->wallet_balance;
                $balance=$total_wallet_balance+$amount;
                User::where(['id'=>auth('customer')->id()])->update(['wallet_balance'=>$balance]);
                $dataa='refund_of'.$order->id;
                $ref_type='add_wallet';
                $data=[];
                array_push($data,[
                'user_id' => auth('customer')->id(),
                'transaction_id' => Uuid::uuid4(),
                'credit' => $amount,
                'debit' => 0.00,
                'admin_bonus' => 0.00,
                'balance' => $balance,
                'transaction_type' => $ref_type,
                'reference' => $dataa,
                'created_at' => now(),
                'updated_at' => now()
                ]);
                $user_wallet = WalletTransaction::insert($data);
                if(!empty($fcm_token)) {
                    try {
                        if ($value) {
                            $data = [
                                'title' => translate('Order'),
                                'description' => 'Item amount has been credited into your wallet'.$product->name,
                                'order_id' => $order['id'],
                                'image' => '',
                            ];
                            Helpers::send_push_notif_to_device($fcm_token, $data);
                        }
                    } catch (\Exception $e) {
                    }
                }
            }
            OrderDetail::where('id',$request['order_detail_id'])->delete();
            
            Toastr::success('Details deleted successfully!');
            return back();
            
        }else{
            
            Toastr::error('Product Should Be Atleast One!');
            return back();
            
        }
        }catch (\Exception $exception) {
                Toastr::error('');
                return back();
            }
        
    }
    
    
    public function kot_print_details(Request $request)
    {
        try {
            $branch = DB::table('orders as o')
                ->join('branches as b', 'o.branch_id', '=', 'b.id')
                ->where('o.branch_id', $request->branch_id)
                ->where('o.kot_status', 0)
                ->select('o.*', 'b.*', 'o.id as orderId')
                ->first();
    
            if (!$branch) {
                return response()->json(["errors" => 'Branch Not Found'], 404);
            }
    
            $orders = DB::table('orders')
                ->join('order_details', 'orders.id', '=', 'order_details.order_id')
                ->join('products', 'order_details.product_id', '=', 'products.id')
                ->join('users', 'orders.customer_id', '=', 'users.id')
                ->leftJoin('shipping_addresses as sa', 'sa.id', '=', 'orders.shipping_address')
                ->leftJoin('time_slots', 'orders.time_slot_id', '=', 'time_slots.id')
                ->where('orders.id', $branch->orderId)
                ->where('orders.kot_status', 0)
                ->select(
                    'order_details.order_id',
                    'orders.order_amount',
                    'orders.discount_amount as coupon_discount_amount',
                    'order_details.discount',
                    'order_details.variant as variant_value',
                    'order_details.order_note as item_wise_note',
                    'order_details.tax',
                    'orders.shipping_cost',
                    'orders.payment_method',
                    'products.id',
                    'products.code as product_code',
                    'products.name',
                    'order_details.qty as quantity',
                    'order_details.price',
                    'order_details.parent_code',
                    'orders.customer_id as user_id',
                    'users.f_name',
                    'users.l_name',
                    'users.phone',
                    'users.email',
                    'orders.deliveryman_charge as delivery_charge',
                    'sa.contact_person_name as person_name',
                    'sa.address_type',
                    'sa.address',
                    'sa.city',
                    'sa.zip',
                    'sa.phone',
                    'sa.state',
                    'sa.country',
                    'sa.latitude',
                    'sa.longitude',
                    'orders.created_at',
                    'orders.order_note',
                    'orders.express_order',
                    'orders.shipping_delivery_type',
                    'orders.delivery_date',
                    DB::raw("CONCAT(time_slots.start_time, ' - ', time_slots.end_time) AS time_slot")
                )
                ->get();
    
            if ($orders->isEmpty()) {
                return response()->json(["errors" => 'No pending KOT for this branch'], 404);
            }
    
            $company_info = [
                'CompanyName'   => optional(DB::table('business_settings')->where('type', 'company_name')->first())->value ?? '',
                'CompanyEmail'  => optional(DB::table('business_settings')->where('type', 'company_email')->first())->value ?? '',
                'CompanyPhone'  => optional(DB::table('business_settings')->where('type', 'company_phone')->first())->value ?? '',
                'CompanyAddress'=> optional(DB::table('business_settings')->where('type', 'shop_address')->first())->value ?? '',
            ];
    
            $kotData = $orders->map(function ($order) use ($company_info, $branch) {
                return [
                    'BillNo'          => $order->order_id,
                    'OrderId'         => $order->order_id,
                    'SkuCode'         => $order->product_code ?? '',
                    'Variant'         => $order->variant_value ?? '',
                    'SkuLongName'     => $order->name ?? '',
                    'Qty'             => $order->quantity ?? 0,
                    'KOTNO'           => $order->order_id,
                    'CompanyName'     => $company_info['CompanyName'],
                    'LocName'         => $branch->name,
                    'ParentCode'      => $order->parent_code ?? '',
                    'OrderInstruction'=> $order->order_note ?? '',
                    'Note'            => $order->item_wise_note ?? '',
                    'ShippingType'    => $order->express_order == 1 ? 'Express Order' : ($order->shipping_delivery_type ?? ''),
                    'ExpressOrder'    => $order->express_order ?? 0,
                    'DeliveryDate'    => $order->delivery_date
                        ? date('d M Y', strtotime($order->delivery_date))
                        : '',
                    'TimeSlot'        => $order->time_slot ?? '',
                ];
            });
    
            $first = $orders[0];
    
            return response()->json([
                'KOTData'      => $kotData,
                'Billno'       => (string)$first->order_id,
                'OrderId'      => (string)$first->order_id,
                'Note'         => (string)($first->order_note ?? ''),
                'ShippingType' => $first->express_order == 1 ? 'Express Order' : ($first->shipping_delivery_type ?? ''),
                'ExpressOrder' => $first->express_order ?? 0,
                'DeliveryDate' => $first->delivery_date
                    ? date('d M Y', strtotime($first->delivery_date))
                    : '',
                'TimeSlot'     => $first->time_slot ?? '',
            ], 200);
        } catch (\Exception $ex) {
            return response()->json(["errors" => $ex->getMessage()], 500);
        }
    }

    
    
    
    
    public function bill_invoice(Request $request)
    {
        try {
            // Fetch branch details and order information
            $branch = DB::table('orders as o')
                ->join('branches as b', 'o.branch_id', '=', 'b.id')
                ->where('o.branch_id', $request->branch_id)
                ->where('o.kot_status', 0)
                ->select('o.*', 'b.*', 'o.id as orderId')
                ->first();
    
            if (!$branch) {
                return response()->json(['error' => 'Branch not found'], 404);
            }
    
            $branchId = $branch->orderId;
    
            // Fetch order details
            $orderDetails = DB::table('orders')
                ->join('order_details', 'orders.id', '=', 'order_details.order_id')
                ->join('products', 'order_details.product_id', '=', 'products.id')
                ->join('users', 'orders.customer_id', '=', 'users.id')
                ->leftJoin('shipping_addresses as sa', 'orders.shipping_address', '=', 'sa.id')
                ->leftJoin('time_slots', 'orders.time_slot_id', '=', 'time_slots.id')
                ->where('orders.id', $branchId)
                ->select([
                    'order_details.order_id',
                    'order_details.order_note as item_wise_note',
                    'orders.order_amount',
                    'orders.payment_status',
                    'orders.discount_amount as coupon_discount_amount',
                    'order_details.discount',
                    'orders.delivery_date',
                    'orders.platform_charges',
                    'orders.wallet_amount_paid',
                    'orders.express_order',
                    'orders.shipping_delivery_type',
                    DB::raw("CONCAT(time_slots.start_time, ' - ', time_slots.end_time) AS time_slot"),
                    'order_details.tax',
                    'orders.shipping_cost',
                    'orders.payment_method',
                    'products.id as product_id',
                    'products.code as product_code',
                    'products.name',
                    'order_details.qty as quantity',
                    'order_details.price',
                    'order_details.variant',
                    'order_details.parent_code',
                    'orders.customer_id as user_id',
                    'users.f_name',
                    'users.l_name',
                    'users.phone',
                    'users.email',
                    'orders.deliveryman_charge as delivery_charge',
                    'sa.contact_person_name as person_name',
                    'sa.address_type',
                    'sa.address',
                    'sa.city',
                    'sa.zip',
                    'sa.phone as shipping_phone',
                    'sa.state',
                    'sa.country',
                    'sa.latitude',
                    'sa.longitude',
                    'sa.falt_no',
                    'sa.land_mark',
                    'orders.created_at'
                ])
                ->get();
    
            if ($orderDetails->isEmpty()) {
                return response()->json(['error' => 'Order not found'], 404);
            }
    
            $first = $orderDetails->first();
    
            // Company details
            $company = [
                'CompanyLogo'   => '',
                'CompanyName'   => optional(DB::table('business_settings')->where('type', 'company_name')->first())->value ?? '',
                'Address1'      => $branch->street_address ?? '',
                'Address2'      => $branch->street_address_line_2 ?? '',
                'Address3'      => $branch->city ?? '',
                'EmailId'       => optional(DB::table('business_settings')->where('type', 'company_email')->first())->value ?? '',
                'LandLineNo'    => optional(DB::table('business_settings')->where('type', 'company_phone')->first())->value ?? '',
                'Zip'           => $branch->zip_code ?? '',
                'StoreBrandName'=> $branch->name ?? '',
                'CityName'      => $branch->city ?? '',
                'MobileNo'      => $branch->phone ?? '',
                'BrandName'     => $branch->name ?? '',
                'DeliveryDate'  => $first->delivery_date
                    ? date('d M Y', strtotime($first->delivery_date))
                    : '',
                'TimeSlot'      => $first->time_slot ?? '',
                'ShippingType'  => $first->express_order == 1 ? 'Express Order' : ($first->shipping_delivery_type ?? ''),
                'ExpressOrder'  => $first->express_order ?? 0,
                'GST'           => '',
                'CINNo'         => '',
                'FLNo'          => '',
                'ChannelType'   => 'ONLINE ORDER'
            ];
    
            // Header
            $header = [
                'KotNo'        => $branchId ?? '',
                'BillHeader'   => '',
                'BillType'     => 'INVOICE',
                'Invoice'      => $branchId ?? '',
                'UserId'       => $first->person_name ?? '',
                'PosMachineNo' => $branch->id ?? '',
                'BillDate'     => $first->created_at ?? '',
                'BillDateTime' => $first->created_at ?? ''
            ];
    
            // Products
            $products = $orderDetails->map(function ($item) {
                $qty = max(1, (double) $item->quantity);
                $discount = (double) $item->discount;
                $tax      = (double) $item->tax;
                $price    = (double) $item->price;
    
                return [
                    'SkuCode'   => $item->product_code ?? '',
                    'SkuDesc'   => $item->name ?? '',
                    'Variant'   => $item->variant ?? '',
                    'ParentCode'=> $item->parent_code ?? '',
                    'TaxModel'  => $item->tax ?? '',
                    'Discount'  => $discount,
                    'Tax'       => $tax,
                    'ProductId' => $item->product_id ?? '',
                    'Qty'       => (double) $item->quantity ?? 0.00,
                    'Rate'      => $price + ($tax / $qty) - ($discount / $qty),
                    'Amount'    => $price * $qty + $tax - $discount,
                    'Note'      => $item->item_wise_note ?? ''
                ];
            });
    
            // Summary
            $shippingDetails = [
                'order_amount'   => $first->order_amount ?? 0.00,
                'payment_status' => $first->payment_status ?? '',
                'ShippingCost'   => $first->shipping_cost ?? 0.00,
                'PlatformCost'   => $first->platform_charges ?? 0.00,
                'WalletAmountPaid'=> $first->wallet_amount_paid ?? 0.00,
                'FirstName'      => $first->f_name ?? '',
                'Phone'          => $first->phone ?? '',
                'couponDiscount' => $first->coupon_discount_amount ?? 0.00,
            ];
    
            $ecomshippingAddress = [
                'contact_person_name' => $first->person_name ?? '',
                'address_type'        => $first->address_type ?? '',
                'address'             => $first->address ?? '',
                'city'                => $first->city ?? '',
                'zip'                 => $first->zip ?? '',
                'phone'               => $first->shipping_phone ?? '',
                'state'               => $first->state ?? '',
                'falt_no'             => $first->falt_no ?? '',
                'land_mark'           => $first->land_mark ?? '',
                'country'             => $first->country ?? '',
                'latitude'            => $first->latitude ?? '',
                'longitude'           => $first->longitude ?? '',
            ];
    
            return response()->json([
                'CompanyDetails'    => $company,
                'HeaderDetails'     => $header,
                'ProductDeatils'    => $products,
                'couponDiscount'    => $first->coupon_discount_amount ?? 0.00,
                'ECOMShippingAddress'=> $ecomshippingAddress,
                'FirstName'         => $first->f_name ?? '',
                'Phone'             => $first->phone ?? '',
                'order_amount'      => $first->order_amount ?? 0.00,
                'payment_status'    => $first->payment_status ?? '',
                'ShippingCost'      => $first->shipping_cost ?? 0.00,
                'PlatfromCost'      => $first->platform_charges ?? 0.00,
                'WalletAmountPaid'  => $first->wallet_amount_paid ?? 0.00,
                'OrderSummary'      => $shippingDetails
            ], 200);
    
        } catch (\Exception $ex) {
            return response()->json(['errors' => $ex->getMessage()], 500);
        }
    }

    
    
    
    public function generate_kot_print_data(Request $request, $id)
    {
        try {

            $order = Order::find($id);

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found',
                ], 404);
            }
            
            // Mark all orders of this branch as printed (1)
            DB::table('orders')
                ->where('branch_id', $order->branch_id)
                ->update(['kot_status' => 1]);

            // Mark current order as pending KOT (0)
            $order->kot_status = 0;
            $order->save();

            // Reuse your existing methods to build data
            $kotRequest  = new Request(['branch_id' => $order->branch_id]);
            $billRequest = new Request(['branch_id' => $order->branch_id]);

            $kotResponse  = $this->kot_print_details($kotRequest);
            $billResponse = $this->bill_invoice($billRequest);

            $kotData  = $kotResponse->getData(true);
            $billData = $billResponse->getData(true);

            $printType = $request->get('print_type', 'BOTH'); // BOTH / KOT / BILL
            $order = Order::find($id);
            $order->kot_status = 1;
            $order->save();
            return response()->json([
                'success'     => true,
                'kot'         => $kotData,
                'bill'        => $billData,
                'print_type'  => $printType,
                'branch_code' => $order->branch_id,
            ]);
        } catch (\Exception $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage() ?: 'Something went wrong',
            ], 500);
        }
    }
    
    

    public function generate_kot_print(Request $request, $id)
    {
        try {
            $order = Order::find($id);
    
            if (!$order) {
                return response()->json(['success' => false, 'message' => 'Order not found'], 404);
            }
    
            // Step 1: Update KOT status
            DB::table('orders')
                ->where('branch_id', $order->branch_id)
                ->update(['kot_status' => 1]);
    
            $order->kot_status = 0;
            $order->save();
    
            // Step 2: Fetch KOT & BILL data
            $kotResponse  = $this->kot_print_details(new Request(['branch_id' => $order->branch_id]));
            $billResponse = $this->bill_invoice(new Request(['branch_id' => $order->branch_id]));
    
            $kotData  = $kotResponse->getData(true);
            $billData = $billResponse->getData(true);
    
            // Step 3: Create folders if not exist
            $kotDir  = storage_path('app/public/kot');
            $billDir = storage_path('app/public/bill');
            if (!File::exists($kotDir)) File::makeDirectory($kotDir, 0755, true);
            if (!File::exists($billDir)) File::makeDirectory($billDir, 0755, true);
    
            // Step 4: Generate filenames
            $timestamp = now()->format('Ymd_His');
            $kotFileName  = "KOT_Print_{$order->id}_{$timestamp}.txt";
            $billFileName = "KOT_Print_{$order->id}_{$timestamp}.txt";
    
            $kotFilePath  = $kotDir . '/' . $kotFileName;
            $billFilePath = $billDir . '/' . $billFileName;
    
            // Step 5: Generate contents
            $kotContent  = $this->generateKotDesign($kotData);
            $billContent = $this->generateBillDesign($billData);
    
            // Step 6: Save files
            File::put($kotFilePath, $kotContent);
            File::put($billFilePath, $billContent);
    
            $order->kot_status = 1;
            $order->save();
    
            // Step 7: Build public URLs
            $kotUrl  = asset('storage/app/public/kot/' . $kotFileName);
            $billUrl = asset('storage/app/public/bill/' . $billFileName);
    
            return response()->json([
                'success' => true,
                'message' => 'KOT & BILL files generated successfully',
                'kot_url' => $kotUrl,
                'bill_url' => $billUrl
            ]);
    
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }


    
    private function generateKotDesign($kotData)
    {
        if (empty($kotData['KOTData'])) {
            return "No KOT Data Available";
        }
    
        $width = 40;
        $lines = [];
    
        $branch = $kotData['KOTData'][0]['LocName'] ?? '';
        $orderNo = $kotData['Billno'] ?? '';
    
        // ---------- HEADER ----------
        $lines[] = str_repeat('=', $width);
        $lines[] = str_pad('KITCHEN ORDER TICKET', $width, ' ', STR_PAD_BOTH);
        $lines[] = str_repeat('=', $width);
    
        $lines[] = 'Branch   : ' . substr($branch, 0, $width - 11);   // "Branch   : " = 11 chars
        $lines[] = 'Order No : ' . substr($orderNo, 0, $width - 11); // "Order No : " = 11 chars
        $lines[] = 'Date     : ' . now()->format('d-M-Y H:i');
        $lines[] = str_repeat('-', $width);
    
        // ITEM HEADER: [ItemName(30)] [Qty(10)]
        $itemNameWidth = 30;
        $qtyWidth = $width - $itemNameWidth; // 10
    
        $lines[] = str_pad('Item', $itemNameWidth) . str_pad('Qty', $qtyWidth, ' ', STR_PAD_LEFT);
        $lines[] = str_repeat('-', $width);
    
        // ---------- ITEMS ----------
        foreach ($kotData['KOTData'] as $item) {
            $name    = strtoupper($item['SkuLongName'] ?? '');
            $qty     = str_pad((string)($item['Qty'] ?? '0'), $qtyWidth, ' ', STR_PAD_LEFT);
            $variant = trim($item['Variant'] ?? '');
            $note    = trim($item['Note'] ?? '');
    
            // Main item line
            $shortName = substr($name, 0, $itemNameWidth);
            $lines[] = str_pad($shortName, $itemNameWidth) . $qty;
    
            // Wrap long name (beyond $itemNameWidth)
            if (strlen($name) > $itemNameWidth) {
                $extra = substr($name, $itemNameWidth);
                // 2 spaces indent, so wrap width = $width - 2
                $wrapped = wordwrap($extra, $width - 2, "\n  ", true);
                $lines[] = '  ' . $wrapped;
            }
    
            // Variant (if exists)
            if (!empty($variant)) {
                $lines[] = '  Variant: ' . substr($variant, 0, $width - 11); // "  Variant: " = 11 chars
            }
    
            // Note (if exists)
            if (!empty($note)) {
                $maxNoteFirst = $width - 8; // "  Note: " = 8 chars
                $lines[] = '  Note: ' . substr($note, 0, $maxNoteFirst);
    
                if (strlen($note) > $maxNoteFirst) {
                    $extraNote = substr($note, $maxNoteFirst);
                    $wrappedNote = wordwrap($extraNote, $width - 2, "\n  ", true);
                    $lines[] = '  ' . $wrappedNote;
                }
            }
    
            $lines[] = str_repeat('-', $width);
        }
    
        // ---------- FOOTER ----------
        $deliveryDate = $kotData['DeliveryDate'] ?? '';
        $timeSlot     = $kotData['TimeSlot'] ?? '';
    
        $lines[] = 'Delivery Date: ' . substr($deliveryDate, 0, $width - 15); // "Delivery Date: " = 15
        $lines[] = 'Time Slot    : ' . substr($timeSlot, 0, $width - 15);    // "Time Slot    : " = 15
        $lines[] = str_repeat('=', $width);
        $lines[] = str_pad('THANK YOU!', $width, ' ', STR_PAD_BOTH);
        $lines[] = str_repeat('=', $width);
    
        return implode("\n", $lines);
    }


    
    // Put this inside your class (same class where generateBillDesign lives)

    private function alignLeftRight($left, $right, $width = 40)
    {
        $left  = (string)$left;
        $right = (string)$right;
    
        // calculate spaces between left and right parts
        $space = $width - strlen($left) - strlen($right);
        if ($space < 1) {
            $space = 1; // at least one space
        }
    
        return $left . str_repeat(' ', $space) . $right;
    }
    
    private function generateBillDesign($billData)
    {
        if (empty($billData['ProductDeatils'])) {
            return "No Bill Data Available";
        }
    
        $width   = 40;
        $company = $billData['CompanyDetails'] ?? [];
        $header  = $billData['HeaderDetails'] ?? [];
        $address = $billData['ECOMShippingAddress'] ?? [];
        $summary = $billData['OrderSummary'] ?? [];
        $items   = $billData['ProductDeatils'] ?? [];
    
        $lines = [];
    
        // ---------- COMPANY HEADER ----------
        $lines[] = str_repeat('=', $width);
        $lines[] = str_pad(strtoupper($company['CompanyName'] ?? ''), $width, ' ', STR_PAD_BOTH);
    
        if (!empty($company['Address1'])) $lines[] = substr($company['Address1'], 0, $width);
        if (!empty($company['Address2'])) $lines[] = substr($company['Address2'], 0, $width);
        if (!empty($company['CityName'])) $lines[] = substr($company['CityName'], 0, $width);
        if (!empty($company['EmailId']))  $lines[] = 'Email: ' . substr($company['EmailId'], 0, $width - 7);
        if (!empty($company['MobileNo'])) $lines[] = 'Phone: ' . substr($company['MobileNo'], 0, $width - 7);
    
        $lines[] = str_repeat('-', $width);
    
        $channel = strtoupper($company['ChannelType'] ?? 'ONLINE ORDER');
        $lines[] = substr($channel, 0, $width);
        $lines[] = str_repeat('-', $width);
    
        // ---------- ORDER DETAILS ----------
        $lines[] = 'Order Type : ' . substr(($company['ShippingType'] ?? 'Delivery'), 0, $width - 13);
        $lines[] = 'Delivery Dt: ' . substr(($company['DeliveryDate'] ?? ''), 0, $width - 13);
        $lines[] = 'Time Slot  : ' . substr(($company['TimeSlot'] ?? ''), 0, $width - 13);
        $lines[] = str_repeat('-', $width);
    
        // ---------- CUSTOMER DETAILS ----------
        $lines[] = 'Customer:';
        $lines[] = 'Name  : ' . substr(($address['contact_person_name'] ?? ''), 0, $width - 8);
        $lines[] = 'Phone : ' . substr(($address['phone'] ?? ''), 0, $width - 8);
    
        $addrLine = trim(($address['falt_no'] ?? '') . ' ' . ($address['land_mark'] ?? ''));
        if (!empty($addrLine)) {
            $lines[] = 'Addr  : ' . substr($addrLine, 0, $width - 8);
        }
        if (!empty($address['address'])) $lines[] = substr($address['address'], 0, $width);
        if (!empty($address['city']))    $lines[] = substr($address['city'], 0, $width);
    
        if (!empty($address['country']) || !empty($address['zip'])) {
            $lines[] = substr(trim(($address['country'] ?? '') . ' ' . ($address['zip'] ?? '')), 0, $width);
        }
    
        $lines[] = str_repeat('-', $width);
    
        // ---------- ORDER META ----------
        $lines[] = 'Order ID : ' . substr(($header['Invoice'] ?? ''), 0, $width - 11);
        $lines[] = 'Order Dt : ' . substr(($header['BillDateTime'] ?? ''), 0, $width - 11);
        $lines[] = 'User     : ' . substr(($header['UserId'] ?? ''), 0, $width - 11);
        $lines[] = 'Payment  : ' . substr(($summary['payment_status'] ?? ''), 0, $width - 11);
        $lines[] = str_repeat('-', $width);
    
        // ---------- ITEMS ----------
        $nameWidth = 18;
        $qtyWidth  = 4;
        $rateWidth = 8;
        $amtWidth  = 10;
    
        $lines[] =
            str_pad('Item', $nameWidth) .
            str_pad('Qty',  $qtyWidth,  ' ', STR_PAD_LEFT) .
            str_pad('Rate', $rateWidth, ' ', STR_PAD_LEFT) .
            str_pad('Amt',  $amtWidth,  ' ', STR_PAD_LEFT);
    
        $lines[] = str_repeat('-', $width);
    
        $totalQty = 0;
        $subTotal = 0;
    
        foreach ($items as $item) {
            $fullName = strtoupper($item['SkuDesc'] ?? '');
            $name = substr($fullName, 0, $nameWidth);
    
            $qty  = str_pad((string)($item['Qty'] ?? '0'), $qtyWidth, ' ', STR_PAD_LEFT);
            $rateVal = (float)($item['Rate'] ?? 0);
            $amtVal  = isset($item['NetAmount'])
                ? (float)$item['NetAmount']
                : $rateVal * (float)($item['Qty'] ?? 1);
    
            $rate = number_format($rateVal, 2, '.', '');
            $amt  = number_format($amtVal,  2, '.', '');
    
            // Main line (fixed width = 40)
            $lines[] =
                str_pad($name, $nameWidth) .
                str_pad($qty,  $qtyWidth,  ' ', STR_PAD_LEFT) .
                str_pad($rate, $rateWidth, ' ', STR_PAD_LEFT) .
                str_pad($amt,  $amtWidth,  ' ', STR_PAD_LEFT);
    
            // Wrap long name beyond 18 chars
            if (strlen($fullName) > $nameWidth) {
                $extra = substr($fullName, $nameWidth);
                $wrapped = wordwrap($extra, $width - 2, "\n  ", true); // 2-space indent
                $lines[] = '  ' . $wrapped;
            }
    
            // Variant
            if (!empty($item['Variant'])) {
                $lines[] = '  Variant: ' . substr($item['Variant'], 0, $width - 11);
            }
    
            // Note
            if (!empty($item['Note'])) {
                $lines[] = '  Note: ' . substr($item['Note'], 0, $width - 8);
                if (strlen($item['Note']) > ($width - 8)) {
                    $extraNote   = substr($item['Note'], $width - 8);
                    $wrappedNote = wordwrap($extraNote, $width - 2, "\n  ", true);
                    $lines[]     = '  ' . $wrappedNote;
                }
            }
    
            $lines[] = str_repeat('-', $width);
            $totalQty += (int)($item['Qty'] ?? 0);
            $subTotal += (float)($amt ?? 0);
        }
    
        // ---------- TOTALS ----------
        $orderAmt       = (float)($subTotal     ?? 0);
        $couponDiscount = (float)($summary['couponDiscount']   ?? 0);
        $shippingCost   = (float)($summary['ShippingCost']     ?? 0);
        $platformCost   = (float)($summary['PlatformCost']     ?? 0);
        $walletAmount   = (float)($summary['WalletAmountPaid'] ?? 0);
    
        $lines[] = $this->alignLeftRight('Items Qty :',  $totalQty,                            $width);
        $lines[] = $this->alignLeftRight('Sub Total :',  number_format($orderAmt,       2, '.', ''), $width);
        $lines[] = $this->alignLeftRight('Discount(-):', number_format($couponDiscount, 2, '.', ''), $width);
        $lines[] = $this->alignLeftRight('Del. Fee(+):', number_format($shippingCost,   2, '.', ''), $width);
        $lines[] = $this->alignLeftRight('Plat. Fee(+):',number_format($platformCost,   2, '.', ''), $width);
        $lines[] = $this->alignLeftRight('Wallet(-)  :', number_format($walletAmount,   2, '.', ''), $width);
        $lines[] = str_repeat('-', $width);
    
        $grandTotal = $subTotal + $shippingCost + $platformCost - $couponDiscount - $walletAmount;
        $lines[] = $this->alignLeftRight('TOTAL (INR):', number_format($grandTotal, 2, '.', ''), $width);
        $lines[] = str_repeat('=', $width);
    
        // ---------- FOOTER ----------
        $lines[] = str_pad('THANK YOU!', $width, ' ', STR_PAD_BOTH);
        if (!empty($company['CompanyName'])) {
            $lines[] = str_pad($company['CompanyName'], $width, ' ', STR_PAD_BOTH);
        }
        $lines[] = str_pad('Please visit again!', $width, ' ', STR_PAD_BOTH);
        $lines[] = str_repeat('=', $width);
    
        return implode("\n", $lines);
    }
    
    
    public function update_status(Request $request)
    {
        try{
        
        
        $order=Order::whereIn('order_status', ['delivered', 'returned', 'failed','canceled'])->where('id',$request->id)->get();
        if($order->count()>0){
            return response()->json('This Order is already returned or delivered or failed or canceled');
        }
        $order = Order::find($request->id);
        
       
        
        if($request->order_status=='delivered')
        {
            try {
                $prana_tenant_id = Helpers::get_business_settings('prana_tenantId') ?? '';
                
                // Fetch branch safely
                $branch = Branch::where('id', $order->branch_id)->first();
                $loc_code = $branch->loc_code ?? '';
            
                // Update inventory
                WMSIntegration::Inventory_Update($prana_tenant_id, $order->id, $loc_code);
            
                // Correct function call (removed trailing comma)
                WMSIntegration::bb_inventory_update($order->id, $loc_code);
            } catch (\Exception $ex) {
            
                // Always log errors instead of silently ignoring
                error_log(
                    "[" . date('Y-m-d H:i:s') . "] inventory_update_error: " . $ex->getMessage() . PHP_EOL,
                    3,
                    storage_path("logs/inventory_update.log")
                );
            }
        }
        
        if($request->order_status=='returned'||$request->order_status=='canceled')
        {
            try {

                $prana_tenant_id = Helpers::get_business_settings('prana_tenantId') ?? '';
            
                // Fetch branch safely
                $branch = Branch::where('id', $order->branch_id)->first();
                $loc_code = $branch->loc_code ?? '';
            
                // Update inventory
                WMSIntegration::Inventory_Update_on_cancel_order($prana_tenant_id, $order->id, $loc_code);
            
                // Correct function call (removed trailing comma)
                WMSIntegration::bb_inventory_update($order->id, $loc_code);
            
            } catch (\Exception $ex) {
            
                // Always log errors instead of silently ignoring
                error_log(
                    "[" . date('Y-m-d H:i:s') . "] inventory_update_error: " . $ex->getMessage() . PHP_EOL,
                    3,
                    storage_path("logs/inventory_update.log")
                );
            }
        }
        // if($order->shipping_delivery_type!='self_pickup' || $order->delivery_type!='third_party_delivery'){
        //     if ($request->order_status == 'out_for_delivery' && ($order['delivery_man_id'] == null||$order['delivery_man_id'] == "")) {
        //         Toastr::warning('Please assign delivery man first!');
        //          return response()->json('Please assign delivery man first!');
        //     }
        // }
        
        // if (($request->order_status == 'picking'||$request->order_status=='hold'||$request->order_status=='pickingcompleted') && ($order['picker_man_id'] == null||$order['picker_man_id'] == "")) {
        //     Toastr::warning('Please assign picker man first!');
        //     return response()->json('Please assign picker man first!');  
        // }
        
        

        if(!isset($order->customer))
        {
            return response()->json(['customer_status'=>0],200);
        }

        $wallet_status = Helpers::get_business_settings('wallet_status');
        $loyalty_point_status = Helpers::get_business_settings('loyalty_point_status');

        if($request->order_status=='delivered' && $order->payment_status !='paid'){
            return response()->json('payment is not done!'); 
            
        }
        
        $fcm_token = isset($order->customer) ? $order->customer->cm_firebase_token : null;
        $value = Helpers::order_status_update_message($request->order_status);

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
        $value = Helpers::order_status_update_message($request->order_status);
        if($request->order_status == 'out_for_delivery'){
            Order::where(['id' => $request['id']])->update([
                'out_for_delivery_date'=>date('Y-m-d H:i:s',strtotime(now())),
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
        $order->is_pause =0;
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
            return response()->json('status updated successfully');
        }

        if ($request->order_status == 'delivered' && $order['seller_id'] != null) {
            OrderManager::wallet_manage_on_order_status_change($order, 'admin');
            OrderDetail::where('order_id', $order->id)->update(
                ['delivery_status'=>'delivered','order_delivered_datetime'=>now()]
            );
        }

        return response()->json('status updated successfully');
        }catch (\Exception $exception) {
            return response()->json(['status'=>$request->order_status,'message'=>$exception->getMessage()]);
            
        }
    }
    
    public function scanPage()
    {
        return view('admin-views.order.qrscan');
    }
    

    // public function updateBranchTransfer(Request $request)
    // {
    //     $request->validate([
    //         'order_id'  => 'required|exists:orders,id',
    //         'branch_id' => 'required|exists:branches,id',
    //     ]);
    
    //     DB::beginTransaction();
    
    //     try {
    //         $order = Order::findOrFail($request->order_id);
    
    //         $oldBranchId = $order->branch_id;
    //         $newBranchId = $request->branch_id;
    
    //         if ($oldBranchId == $newBranchId) {
    //             DB::rollBack();
    
    //             return response()->json([
    //                 'message' => 'Order already belongs to this branch'
    //             ], 422);
    //         }
    
    //         /* ===============================
    //           UPDATE ORDERS
    //         ================================ */
    //         $order->branch_id = $newBranchId;
    //         $order->checked   = 0;
    //         $order->save();
    
    //         /* ===============================
    //           UPDATE ORDER DETAILS
    //         ================================ */
    //         DB::table('order_details')
    //             ->where('order_id', $order->id)
    //             ->update(['branch_id' => $newBranchId]);
    
    //         /* ===============================
    //           UPDATE ORDER TRANSACTIONS
    //         ================================ */
    //         DB::table('order_transactions')
    //             ->where('order_id', $order->id)
    //             ->update(['branch_id' => $newBranchId]);
                
    //         OrderManager::sendOrderNotification(
    //                     "New Order Created",
    //                     "Order has been placed successfully and is waiting for admin confirmation.", $newBranchId
    //                 );
    
    //         DB::commit();
    
    //         /* ===============================
    //           LOG SUCCESS
    //         ================================ */
    //         Log::build([
    //             'driver' => 'single',
    //             'path'   => storage_path('logs/branchtransfer.log'),
    //         ])->info('Order branch transferred', [
    //             'order_id'    => $order->id,
    //             'from_branch' => $oldBranchId,
    //             'to_branch'   => $newBranchId,
    //             'changed_by'  => auth('admin')->id(),
    //             'changed_at'  => now()->toDateTimeString(),
    //         ]);
    
    //         return response()->json([
    //             'message' => 'Order transferred successfully'
    //         ]);
    
    //     } catch (\Exception $e) {
    
    //         DB::rollBack();
    
    //         /* ===============================
    //           LOG FAILURE
    //         ================================ */
    //         Log::build([
    //             'driver' => 'single',
    //             'path'   => storage_path('logs/branchtransfer.log'),
    //         ])->error('Order branch transfer failed', [
    //             'order_id' => $request->order_id ?? null,
    //             'error'    => $e->getMessage(),
    //         ]);
    
    //         return response()->json([
    //             'message' => 'Transfer failed',
    //             'error'   => $e->getMessage(), // optional (remove in production)
    //         ], 500);
    //     }
    // }
    
    // public function updateBranchTransfer(Request $request)
    // {
    //     /* ============================
    //       STEP 1: REQUEST VALIDATION
    //     ============================ */
    //     $request->validate(
    //         [
    //             'order_id'  => 'required|integer|exists:orders,id',
    //             'branch_id' => 'required|integer|exists:branches,id',
    //             'reason_id' => 'nullable|integer|exists:cancellation_reasons,id',
    //         ],
    //         [
    //             'order_id.required'  => 'Order ID is required',
    //             'order_id.exists'    => 'Order not found',
    //             'branch_id.required' => 'Please select a branch',
    //             'branch_id.exists'   => 'Selected branch is invalid',
    //             'reason_id.exists'   => 'Selected transfer reason is invalid',
    //         ]
    //     );
    
    //     /* ============================
    //       STEP 2: CONDITIONAL REASON VALIDATION
    //     ============================ */
    //     $hasReasons = CancellationReason::where('type', 'order_transfer')->exists();
    
    //     if ($hasReasons && empty($request->reason_id)) {
            
    //         return response()->json([
    //             'status'  => false,
    //             'message' => 'Please select a transfer reason',
    //         ], 500);
    //     }
    
    //     /* ============================
    //       STEP 3: CREATED BY INFO
    //     ============================ */
    //     if (auth('admin')->check()) {
    //         $createdById   = auth('admin')->id();
    //         $createdByType = 'admin';
    //     } else {
    //         $createdById   = null;
    //         $createdByType = 'branch';
    //     }
    
    //     DB::beginTransaction();
    
    //     try {
    //         /* ============================
    //           STEP 4: FETCH ORDER (LOCKED)
    //         ============================ */
    //         $order = Order::select('id', 'branch_id')
    //             ->lockForUpdate()
    //             ->findOrFail($request->order_id);
    
    //         /* ============================
    //           STEP 5: SAME BRANCH CHECK
    //         ============================ */
    //         if ((int) $order->branch_id === (int) $request->branch_id) {
    //             return response()->json([
    //                 'status'  => false,
    //                 'message' => 'Order is already assigned to this branch',
    //             ], 500);
    //         }
            
    //         /* ===============================
    //           STEP 6: PREVIOUS BRANCH BLOCK 🔥
    //         ================================ */
    //         $wasUsedBefore = DB::table('order_transfer_histories')
    //             ->where('order_id', $order->id)
    //             ->where('branch_id', $request->branch_id)
    //             ->exists();
    
    //         if ($wasUsedBefore) {
    //             return response()->json([
    //                 'status'  => false,
    //                 'message' => 'This order was already transferred to the selected branch earlier',
    //             ], 500);
                
    //         }
    
    //         $oldBranchId = $order->branch_id;
    //         $newBranchId = $request->branch_id;
    
    //         /* ============================
    //           UPDATE ORDER
    //         ============================ */
    //         $order->branch_id = $newBranchId;
    //         $order->checked   = 0;
    //         $order->save();
    
    //         DB::table('order_details')
    //             ->where('order_id', $order->id)
    //             ->update(['branch_id' => $newBranchId]);
    
    //         DB::table('order_transactions')
    //             ->where('order_id', $order->id)
    //             ->update(['branch_id' => $newBranchId]);
    
    //         /* ============================
    //           INSERT TRANSFER HISTORY
    //         ============================ */
    //         DB::table('order_transfer_histories')->insert([
    //             'order_id'        => $order->id,
    //             'branch_id'       => $newBranchId,
    //             'reason_id'       => $request->reason_id,
    //             'created_by_id'   => $createdById,
    //             'created_by_type' => $createdByType,
    //             'created_at'      => now(),
    //             'updated_at'      => now(),
    //         ]);
    
    //         DB::commit();
    
    //         Log::build([
    //             'driver' => 'single',
    //             'path'   => storage_path('logs/branchtransfer.log'),
    //         ])->info('Order branch transferred', [
    //             'order_id'    => $order->id,
    //             'from_branch' => $oldBranchId,
    //             'to_branch'   => $newBranchId,
    //             'by'          => $createdByType,
    //             'by_id'       => $createdById,
    //             'changed_at'  => now()->toDateTimeString(),
    //         ]);
    
    //         return response()->json([
    //             'status'  => true,
    //             'message' => 'Order transferred successfully',
    //         ]);
    
    //     } catch (\Throwable $e) {
    
    //         DB::rollBack();
            
    //         Log::build([
    //             'driver' => 'single',
    //             'path'   => storage_path('logs/branchtransfer.log'),
    //         ])->info('Order branch transferred', [
    //             'order_id' => $request->order_id,
    //             'error'    => $e->getMessage(),
    //             'changed_at'  => now()->toDateTimeString(),
    //         ]);
    
    //         return response()->json([
    //             'status'  => false,
    //             'message' => 'Order transfer failed. Please try again.',
    //         ], 500);
    //     }
    // }
    
    public function updateBranchTransfer(Request $request)
    {
        /* ============================
           STEP 1: REQUEST VALIDATION
        ============================ */
        $request->validate(
            [
                'order_id'      => 'required|integer|exists:orders,id',
                'branch_id'     => 'required|integer|exists:branches,id',
                'reason_id'     => 'nullable|integer|exists:cancellation_reasons,id',
                'reason_value'  => 'nullable|string|max:255', // ✅ ADDED
            ],
            [
                'order_id.required'  => 'Order ID is required',
                'order_id.exists'    => 'Order not found',
                'branch_id.required' => 'Please select a branch',
                'branch_id.exists'   => 'Selected branch is invalid',
                'reason_id.exists'   => 'Selected transfer reason is invalid',
                'reason_value.max'   => 'Reason must not exceed 255 characters',
            ]
        );
    
        /* ============================
           STEP 2: CONDITIONAL REASON VALIDATION
        ============================ */
        $hasReasons = CancellationReason::where('type', 'order_transfer')->exists();
    
        if ($hasReasons && empty($request->reason_id) && empty($request->reason_value)) {
            return response()->json([
                'status'  => false,
                'message' => 'Please select or enter a transfer reason',
            ], 422);
        }
    
        /* ============================
           STEP 3: CREATED BY INFO
        ============================ */
        $createdById   = auth('admin')->id();
        $createdByType = 'admin';
    
        DB::beginTransaction();
    
        try {
            /* ============================
               STEP 4: FETCH ORDER (LOCKED)
            ============================ */
            $order = Order::select('id', 'branch_id')
                ->lockForUpdate()
                ->findOrFail($request->order_id);
    
            $fromBranchId = (int) $order->branch_id;
            $toBranchId   = (int) $request->branch_id;
    
            /* ============================
               STEP 5: SAME BRANCH BLOCK
            ============================ */
            if ($fromBranchId === $toBranchId) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Order already belongs to this branch',
                ], 422);
            }
    
            /* ============================
               STEP 6: PREVIOUS BRANCH BLOCK (NO REVERT)
            ============================ */
            $wasUsedBefore = DB::table('order_transfer_histories')
                ->where('order_id', $order->id)
                ->where(function ($q) use ($toBranchId) {
                    $q->where('from_branch_id', $toBranchId)
                      ->orWhere('to_branch_id', $toBranchId);
                })
                ->exists();
    
            if ($wasUsedBefore) {
                return response()->json([
                    'status'  => false,
                    'message' => 'This order was already transferred to the selected branch earlier',
                ], 422);
            }
    
            /* ============================
               STEP 7: UPDATE ORDER
            ============================ */
            $order->branch_id = $toBranchId;
            $order->checked   = 0;
            $order->save();
    
            DB::table('order_details')
                ->where('order_id', $order->id)
                ->update(['branch_id' => $toBranchId]);
    
            DB::table('order_transactions')
                ->where('order_id', $order->id)
                ->update(['branch_id' => $toBranchId]);
    
            /* ============================
               STEP 8: INSERT TRANSFER HISTORY
               (REASON ID + VALUE STORED ✅)
            ============================ */
            DB::table('order_transfer_histories')->insert([
                'order_id'        => $order->id,
                'from_branch_id'  => $fromBranchId,
                'to_branch_id'    => $toBranchId,
                'reason_id'       => $request->reason_id,
                'reason_value'    => $request->reason_value, // ✅ ADDED
                'created_by_id'   => $createdById,
                'created_by_type' => $createdByType,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
    
            DB::commit();
    
            Log::build([
                'driver' => 'single',
                'path'   => storage_path('logs/branchtransfer.log'),
            ])->info('Order branch transferred', [
                'order_id'      => $order->id,
                'from_branch'   => $fromBranchId,
                'to_branch'     => $toBranchId,
                'reason_id'     => $request->reason_id,
                'reason_value'  => $request->reason_value,
                'by'            => $createdByType,
                'by_id'         => $createdById,
                'changed_at'    => now()->toDateTimeString(),
            ]);
    
            return response()->json([
                'status'  => true,
                'message' => 'Order transferred successfully',
            ]);
    
        } catch (\Throwable $e) {
    
            DB::rollBack();
    
            Log::build([
                'driver' => 'single',
                'path'   => storage_path('logs/branchtransfer.log'),
            ])->error('Order branch transfer failed', [
                'order_id'  => $request->order_id,
                'error'     => $e->getMessage(),
                'failed_at' => now()->toDateTimeString(),
            ]);
    
            return response()->json([
                'status'  => false,
                'message' => 'Order transfer failed. Please try again.',
            ], 500);
        }
    }




}
