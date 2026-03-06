<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\AdminWallet;
use App\Model\Brand;
use App\Model\Order;
use App\Model\OrderDetail;
use App\Model\OrderTransaction;
use App\Model\Product;
use App\Model\SellerWallet;
use App\Model\SellerWalletHistory;
use App\Model\Shop;
use App\Model\WithdrawRequest;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Session;
use \App\Model\RefundRequest;
use App\Model\SupportTicket;
use App\Model\SupportTicketConv;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\RegistrationToken;

class DashboardController extends Controller
{
    public function dashboard()
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $top_sell = OrderDetail::with(['product'])
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
            ->select('product_id', DB::raw('SUM(qty) as count'))
            ->where('delivery_status', 'delivered')
            ->groupBy('product_id')
            ->orderBy("count", 'desc')
            ->take(20)
            ->get();
        
        $low_sell = OrderDetail::with(['product'])
            ->select('product_id', DB::raw('SUM(qty) as count'))
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
            ->where('delivery_status', 'delivered')
            ->groupBy('product_id')
            ->orderBy("count", 'asc')
            ->take(20)
            ->get();

        $most_rated_products = Product::rightJoin('reviews', 'reviews.product_id', '=', 'products.id')
            ->groupBy('product_id')
            ->select(['product_id',
                DB::raw('AVG(reviews.rating) as ratings_average'),
                DB::raw('count(*) as total')
            ])
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
            ->orderBy('total', 'desc')
            ->take(6)
            ->get();
            
        $totalTickets = SupportTicket::count();
        // $pendintTickets = SupportTicket::whereIn('status', ['pending', 'closed'])->count();
        $pendintTickets = SupportTicket::where('status', 'pending')->count();
        
        $totalBalance = User::sum('wallet_balance');
        $activeProducts = Product::where('status', '1')
                            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                return $query->where('branch_id', $branch_id);
                            })
                            ->count();
        $inactiveproducts =  Product::where('status', '0')
                                ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                    return $query->where('branch_id', $branch_id);
                                })
                                ->count();

        $top_store_by_earning = SellerWallet::select('seller_id', DB::raw('SUM(total_earning) as count'))
            ->whereHas('seller', function ($query){
                return $query;
            })
            ->groupBy('seller_id')
            ->orderBy("count", 'desc')
            ->take(6)
            ->get();

        $top_customer = Order::with(['customer'])->where('order_status','delivered')
            ->select('customer_id', DB::raw('COUNT(customer_id) as count'))
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
            ->whereHas('customer',function ($q){
                $q->where('id','!=',0);
            })
            ->groupBy('customer_id')
            ->orderBy("count", 'desc')
            ->take(6)
            ->get();

        $top_store_by_order_received = Order::where('order_status','delivered')->whereHas('seller', function ($query){
                return $query;
            })
            ->where('seller_is', 'seller')
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
            ->select('seller_id', DB::raw('COUNT(id) as count'))
            ->groupBy('seller_id')
            ->orderBy("count", 'desc')
            ->take(6)
            ->get();

        $top_deliveryman = Order::with(['delivery_man'])
            ->select('delivery_man_id', DB::raw('COUNT(delivery_man_id) as count'))
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
            ->where(['seller_is'=> 'admin','order_status'=>'delivered'])
            ->whereNotNull('delivery_man_id')
            ->groupBy('delivery_man_id')
            ->orderBy("count", 'desc')
            ->take(6)
            ->get();

        $from = Carbon::now()->startOfYear()->format('Y-m-d');
        $to = Carbon::now()->endOfYear()->format('Y-m-d');

        $inhouse_data = [];
        $inhouse_earning = Order::whereNotIn('order_status', ['canceled', 'returned', 'failed'])->where([
            'seller_is' => 'admin',
            //'payment_status' => 'paid'
        ])
        ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
        })->select(
            DB::raw('IFNULL(sum(order_amount),0) as sums'),
            DB::raw('YEAR(created_at) year, MONTH(created_at) month')
        )->whereBetween('created_at', [$from, $to])->groupby('year', 'month')->get()->toArray();
        for ($inc = 1; $inc <= 12; $inc++) {
            $inhouse_data[$inc] = 0;
            foreach ($inhouse_earning as $match) {
                if ($match['month'] == $inc) {
                    $inhouse_data[$inc] = $match['sums'];
                }
            }
        }

        $seller_data = [];
        $seller_earnings = OrderTransaction::where([
            'seller_is' => 'seller',
            'status' => 'disburse'
        ])->select(
            DB::raw('IFNULL(sum(seller_amount),0) as sums'),
            DB::raw('YEAR(created_at) year, MONTH(created_at) month')
        )->whereBetween('created_at', [$from, $to])->groupby('year', 'month')->get()->toArray();
        for ($inc = 1; $inc <= 12; $inc++) {
            $seller_data[$inc] = 0;
            foreach ($seller_earnings as $match) {
                if ($match['month'] == $inc) {
                    $seller_data[$inc] = $match['sums'];
                }
            }
        }

        $commission_data = [];
        $commission_earnings = OrderTransaction::where([
            'status' => 'disburse'
        ])->select(
            DB::raw('IFNULL(sum(admin_commission),0) as sums'),
            DB::raw('YEAR(created_at) year, MONTH(created_at) month')
        )->whereBetween('created_at', [$from, $to])->groupby('year', 'month')->get()->toArray();
        for ($inc = 1; $inc <= 12; $inc++) {
            $commission_data[$inc] = 0;
            foreach ($commission_earnings as $match) {
                if ($match['month'] == $inc) {
                    $commission_data[$inc] = $match['sums'];
                }
            }
        }

        $data = self::order_stats_data();
        $data['order'] = Order::when($branch_id !== 'all', function ($query) use ($branch_id) {
                                    return $query->where('branch_id', $branch_id);
                                })->count();
        $data['brand'] = Brand::count();

        $data['top_sell'] = $top_sell;
        $data['low_sell'] = $low_sell;
        $data['most_rated_products'] = $most_rated_products;
        $data['top_store_by_earning'] = $top_store_by_earning;
        $data['top_customer'] = $top_customer;
        $data['top_store_by_order_received'] = $top_store_by_order_received;
        $data['top_deliveryman'] = $top_deliveryman;

        $admin_wallet = AdminWallet::where('admin_id', 1)->first();
        $data['inhouse_earning'] = $admin_wallet !== null
                                    ? Order::whereNotIn('order_status', ['canceled', 'returned', 'failed'])
                                        //->where('payment_status', 'paid')
                                        ->where('seller_is', 'admin')
                                        ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                            return $query->where('branch_id', $branch_id);
                                        })
                                        ->sum('order_amount')
                                    : 0;
        $data['commission_earned'] = $admin_wallet!=null?$admin_wallet->commission_earned:0;
        $data['delivery_charge_earned'] = $admin_wallet!=null?Order::whereNotIn('order_status', ['canceled', 'returned', 'failed'])
                                        //->where('payment_status', 'paid')
                                        ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                            return $query->where('branch_id', $branch_id);
                                        })
                                        ->where('seller_is', 'admin')
                                        ->sum('shipping_cost'):0;
        $data['pending_amount'] = $admin_wallet!=null? Order::whereNotIn('order_status', ['canceled', 'returned', 'failed'])
                                        ->where(['payment_status' => 'unpaid'])->where('seller_is', 'admin')
                                        ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                            return $query->where('branch_id', $branch_id);
                                        })
                                        ->sum('order_amount'):0;
        // $data['total_tax_collected'] = $admin_wallet!=null?$admin_wallet->total_tax_collected:0;
        $data['total_tax_collected'] =
                DB::table('order_details as od')
                    ->join('orders as o', 'o.id', '=', 'od.order_id')
                    ->whereNotIn('o.order_status', ['canceled', 'returned', 'failed'])
                    //->where('o.payment_status', 'paid') // uncomment if needed
                    ->where('o.seller_is', 'admin')
                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                        return $query->where('od.branch_id', $branch_id);
                    })
                    ->sum('od.tax') ?? 0;
        $data['total_tickets'] = $totalTickets!=null?$totalTickets:0;
        $data['pendint_Tickets'] = $pendintTickets!=null?$pendintTickets:0;
        $data['total-wallet'] = $totalBalance!=null?$totalBalance:0;
        $data['active-products'] = $activeProducts!=null?$activeProducts:0;
        $data['inactive-products'] = $inactiveproducts!=null?$inactiveproducts:0;
 
        return view('admin-views.system.dashboard', compact('data', 'inhouse_data', 'seller_data', 'commission_data'));
    }

    public function order_stats(Request $request)
    {
        session()->put('statistics_type', $request['statistics_type']);
        $data = self::order_stats_data();

        return response()->json([
            'view' => view('admin-views.partials._dashboard-order-stats', compact('data'))->render()
        ], 200);
    }

    public function order_stats_data()
    {
        
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $pending_query = Order::where(['order_status' => 'pending']);
        $pending = self::common_query_order_stats($pending_query);

        $confirmed_query = Order::where(['order_status' => 'confirmed']);
        $confirmed = self::common_query_order_stats($confirmed_query);

        $processing_query = Order::where(['order_status' => 'processing']);
        $processing = self::common_query_order_stats($processing_query);
        
        $picking_query = Order::where(['order_status' => 'picking']);
        $picking = self::common_query_order_stats($picking_query);
            
        $hold_query = Order::where(['order_status' => 'hold']);
        $hold = self::common_query_order_stats($hold_query);
        
        $pickingcompleted_query = Order::where(['order_status' => 'pickingcompleted']);
        $pickingcompleted = self::common_query_order_stats($pickingcompleted_query);

        $out_for_delivery_query = Order::where(['order_status' => 'out_for_delivery']);
        $out_for_delivery = self::common_query_order_stats($out_for_delivery_query);

        $delivered_query = Order::where(['order_status' => 'delivered']);
        $delivered = self::common_query_order_stats($delivered_query);

        $canceled_query = Order::where(['order_status' => 'canceled']);
        $canceled = self::common_query_order_stats($canceled_query);

        $returned_query = Order::where(['order_status' => 'returned']);
        $returned = self::common_query_order_stats($returned_query);

        $failed_query = Order::where(['order_status' => 'failed']);
        $failed = self::common_query_order_stats($failed_query);

        $total_sale_query = OrderDetail::where(['delivery_status' => 'delivered']);
        $total_sale = self::common_query_order_stats($total_sale_query);
        
        $express_order_query = Order::where(['express_order' => 1]);
        $express_order = self::common_query_order_stats($express_order_query);
        
        $self_pickup_order_query = Order::where(['shipping_delivery_type' => 'self_pickup']);
        $self_pickup = self::common_query_order_stats($self_pickup_order_query);

        $product_query = new Product();
        $product = self::common_query_order_stats($product_query);

        $order_query = new Order();
        $order = self::common_query_order_stats($order_query);

        $customer_query = new User();
        $customer = self::common_query_order_stats($customer_query, 'users');

        $store_query = Shop::when($branch_id !== 'all', function ($query) use ($branch_id) {
                                    return $query->where('branch_id', $branch_id);
                                })->whereHas('seller', function($query){
                                    return $query;
                                });
        $store = self::common_query_order_stats($store_query);
        
        $refund_pending_query = RefundRequest::where('status', 'pending');

        $refund_pending = self::common_query_order_stats($refund_pending_query);

        $refund_approved_query = RefundRequest::where('status', 'approved');

        $refund_approved = self::common_query_order_stats($refund_approved_query);

        $refund_refunded_query = RefundRequest::where('status', 'refunded');

        $refund_refunded = self::common_query_order_stats($refund_refunded_query);

        $refund_rejected_query = RefundRequest::where('status', 'rejected');

        $refund_rejected = self::common_query_order_stats($refund_rejected_query);

        $refund_pick_up_query = RefundRequest::where('status', 'pick_up');

        $refund_pick_up = self::common_query_order_stats($refund_pick_up_query);
        
        // Total tickets
        $totalTicketsQuery = SupportTicket::query();
        $totalTickets = self::common_query_order_stats($totalTicketsQuery, 'users');
        
        // Pending tickets
        $pendingTicketsQuery = SupportTicket::where('status', 'open');
        $pendingTickets = self::common_query_order_stats($pendingTicketsQuery,  'users');
        
        $totalBalance = User::sum('wallet_balance');
        $activeProducts = Product::where('status', '1')
                            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                    return $query->where('branch_id', $branch_id);
                                })
                            ->count();
        $inactiveproducts =  Product::where('status', '0')
                                ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                    return $query->where('branch_id', $branch_id);
                                })
                                ->count();

        $data = [
            'total_sale' => $total_sale,
            'product' => $product,
            'order' => $order,
            'customer' => $customer,
            'store' => $store,
            'pending' => $pending,
            'confirmed' => $confirmed,
            'processing' => $processing,
            'picking' =>$picking,
            'hold' => $hold,
            'pickingcompleted' => $pickingcompleted,
            'out_for_delivery' => $out_for_delivery,
            'delivered' => $delivered,
            'canceled' => $canceled,
            'returned' => $returned,
            'failed' => $failed,
            'refund_pending' => $refund_pending,
            'refund_approved' => $refund_approved,
            'refund_refunded' => $refund_refunded,
            'refund_rejected' => $refund_rejected,
            'refund_picup' => $refund_pick_up,
            'total_tickets'=>$totalTickets!=null?$totalTickets:0,
            'inactive-products'=>$inactiveproducts!=null?$inactiveproducts:0,
            'active-products'=> $activeProducts!=null?$activeProducts:0,
            'pendint_Tickets'=>$pendingTickets!=null?$pendingTickets:0,
            'total-wallet'=>$totalBalance!=null?$totalBalance:0,
            'express_order'  => $express_order,
            'self_shipping_type_order'  => $self_pickup
            
            
        ];

        return $data;
    }

    public function common_query_order_stats($query, $type=null){
        
        $branch_id = session()->get('admin_branch_id') ?? 1;
        
        $today = session()->has('statistics_type') && session('statistics_type') == 'today' ? 1 : 0;
        $this_month = session()->has('statistics_type') && session('statistics_type') == 'this_month' ? 1 : 0;

        return $query->when($today, function ($query) {
            return $query->whereDate('created_at', Carbon::today());
        })
            ->when($this_month, function ($query) {
                return $query->whereMonth('created_at', Carbon::now());
            })->when($type !='users' && $branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
            ->count();
    }

    /**
     * get earning statistics by ajax
     */
    public function get_earning_statitics(Request $request){
        $branch_id = session()->get('admin_branch_id') ?? 1;
        
        $dateType = $request->type;

        $inhouse_data = array();
        if($dateType == 'yearEarn') {
            $number = 12;
            $from = Carbon::now()->startOfYear()->format('Y-m-d');
            $to = Carbon::now()->endOfYear()->format('Y-m-d');

            $inhouse_earnings = Order::whereNotIn('order_status', ['canceled', 'returned', 'failed'])->where([
                'seller_is'=>'admin',
                //'payment_status' => 'paid'
            ])
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->select(
                DB::raw('IFNULL(sum(order_amount),0) as sums'),
                DB::raw('YEAR(created_at) year, MONTH(created_at) month')
            )->whereBetween('created_at', [$from, $to])->groupby('year', 'month')->get()->toArray();

            for ($inc = 1; $inc <= $number; $inc++) {
                $inhouse_data[$inc] = 0;
                foreach ($inhouse_earnings as $match) {
                    if ($match['month'] == $inc) {
                        $inhouse_data[$inc] = $match['sums'];
                    }
                }
            }
            $key_range = array("Jan","Feb","Mar","April","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec");

        }elseif($dateType == 'MonthEarn') {
            $from = date('Y-m-01');
            $to = date('Y-m-t');
            $number = date('d',strtotime($to));
            $key_range = range(1, $number);

            $inhouse_earnings = Order::whereNotIn('order_status', ['canceled', 'returned', 'failed'])->where([
                'seller_is'=>'admin',
                //'payment_status' => 'paid'
            ])
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->select(
                DB::raw('IFNULL(sum(order_amount),0) as sums'),
                DB::raw('YEAR(created_at) year, MONTH(created_at) month, DAY(created_at) day')
            )->whereBetween('created_at', [$from, $to])->groupby('day')->get()->toArray();

            for ($inc = 1; $inc <= $number; $inc++) {
                $inhouse_data[$inc] = 0;
                foreach ($inhouse_earnings as $match) {
                    if ($match['day'] == $inc) {
                        $inhouse_data[$inc] = $match['sums'];
                    }
                }
            }

        }elseif($dateType == 'WeekEarn') {

            $from = Carbon::now()->startOfWeek()->format('Y-m-d');
            $to = Carbon::now()->endOfWeek()->format('Y-m-d');

            $number_start =date('d',strtotime($from));
            $number_end =date('d',strtotime($to));

            $inhouse_earnings = Order::whereNotIn('order_status', ['canceled', 'returned', 'failed'])->where([
                'seller_is'=>'admin',
                //'payment_status' => 'paid'
            ])
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->select(
                DB::raw('IFNULL(sum(order_amount),0) as sums'),
                DB::raw('YEAR(created_at) year, MONTH(created_at) month, DAY(created_at) day')
            )->whereBetween('created_at', [$from, $to])->get()->toArray();

            for ($inc = $number_start; $inc <= $number_end; $inc++) {
                $inhouse_data[$inc] = 0;
                foreach ($inhouse_earnings as $match) {
                    if ($match['day'] == $inc) {
                        $inhouse_data[$inc] = $match['sums'];
                    }
                }
            }

            $key_range = array('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday');
        }

        $inhouse_label = $key_range;

        $inhouse_data_final = $inhouse_data;

        $seller_data = array();
        if($dateType == 'yearEarn') {
            $number = 12;
            $from = Carbon::now()->startOfYear()->format('Y-m-d');
            $to = Carbon::now()->endOfYear()->format('Y-m-d');

            $seller_earnings = Order::whereNotIn('order_status', ['canceled', 'returned', 'failed'])->where([
                'seller_is'=>'seller',
                //'payment_status' => 'paid'
            ])
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->select(
                DB::raw('IFNULL(sum(order_amount),0) as sums'),
                DB::raw('YEAR(created_at) year, MONTH(created_at) month')
            )->whereBetween('created_at', [$from, $to])->groupby('year', 'month')->get()->toArray();

            for ($inc = 1; $inc <= $number; $inc++) {
                $seller_data[$inc] = 0;
                foreach ($seller_earnings as $match) {
                    if ($match['month'] == $inc) {
                        $seller_data[$inc] = $match['sums'];
                    }
                }
            }
            $key_range = array("Jan","Feb","Mar","April","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec");

        }elseif($dateType == 'MonthEarn') {
            $from = date('Y-m-01');
            $to = date('Y-m-t');
            $number = date('d',strtotime($to));
            $key_range = range(1, $number);

            $seller_earnings = Order::whereNotIn('order_status', ['canceled', 'returned', 'failed'])->where([
                'seller_is'=>'seller',
                //'payment_status' => 'paid'
            ])
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->select(
                DB::raw('IFNULL(sum(order_amount),0) as sums'),
                DB::raw('YEAR(created_at) year, MONTH(created_at) month, DAY(created_at) day')
            )->whereBetween('created_at', [$from, $to])->groupby('day')->get()->toArray();

            for ($inc = 1; $inc <= $number; $inc++) {
                $seller_data[$inc] = 0;
                foreach ($seller_earnings as $match) {
                    if ($match['day'] == $inc) {
                        $seller_data[$inc] = $match['sums'];
                    }
                }
            }

        }elseif($dateType == 'WeekEarn') {

            $from = Carbon::now()->startOfWeek()->format('Y-m-d');
            $to = Carbon::now()->endOfWeek()->format('Y-m-d');

            $number_start =date('d',strtotime($from));
            $number_end =date('d',strtotime($to));

            $seller_earnings = Order::whereNotIn('order_status', ['canceled', 'returned', 'failed'])->where([
                'seller_is'=>'seller',
                //'payment_status' => 'paid'
            ])
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->select(
                DB::raw('IFNULL(sum(order_amount),0) as sums'),
                DB::raw('YEAR(created_at) year, MONTH(created_at) month, DAY(created_at) day')
            )->whereBetween('created_at', [$from, $to])->get()->toArray();

            for ($inc = $number_start; $inc <= $number_end; $inc++) {
                $seller_data[$inc] = 0;
                foreach ($seller_earnings as $match) {
                    if ($match['day'] == $inc) {
                        $seller_data[$inc] = $match['sums'];
                    }
                }
            }

            $key_range = array('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday');
        }

        $seller_label = $key_range;

        $seller_data_final = $seller_data;

        $commission_data = array();
        if($dateType == 'yearEarn') {
            $number = 12;
            $from = Carbon::now()->startOfYear()->format('Y-m-d');
            $to = Carbon::now()->endOfYear()->format('Y-m-d');

            $commission_earnings = OrderTransaction::where([
                'status'=>'disburse'
            ])
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->select(
                DB::raw('IFNULL(sum(admin_commission),0) as sums'),
                DB::raw('YEAR(created_at) year, MONTH(created_at) month')
            )->whereBetween('created_at', [$from, $to])->groupby('year', 'month')->get()->toArray();

            for ($inc = 1; $inc <= $number; $inc++) {
                $commission_data[$inc] = 0;
                foreach ($commission_earnings as $match) {
                    if ($match['month'] == $inc) {
                        $commission_data[$inc] = $match['sums'];
                    }
                }
            }

            $key_range = array("Jan","Feb","Mar","April","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec");

        }elseif($dateType == 'MonthEarn') {
            $from = date('Y-m-01');
            $to = date('Y-m-t');
            $number = date('d',strtotime($to));
            $key_range = range(1, $number);

            $commission_earnings = OrderTransaction::where([
                'seller_is' => 'seller',
                'status' => 'disburse'
            ])
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->select(
                DB::raw('admin_commission'),
                DB::raw('YEAR(created_at) year, MONTH(created_at) month, DAY(created_at) day')
            )->whereBetween('created_at', [$from, $to])->groupby('day')->get()->toArray();

            for ($inc = 1; $inc <= $number; $inc++) {
                $commission_data[$inc] = 0;
                foreach ($commission_earnings as $match) {
                    if ($match['day'] == $inc) {
                        $commission_data[$inc] = $match['admin_commission'];
                    }
                }
            }

        }elseif($dateType == 'WeekEarn') {

            $from = Carbon::now()->startOfWeek()->format('Y-m-d');
            $to = Carbon::now()->endOfWeek()->format('Y-m-d');

            $number_start =date('d',strtotime($from));
            $number_end =date('d',strtotime($to));

            $commission_earnings = OrderTransaction::where([
                'status' => 'disburse'
            ])
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->select(
                DB::raw('admin_commission'),
                DB::raw('YEAR(created_at) year, MONTH(created_at) month, DAY(created_at) day')
            )->whereBetween('created_at', [$from, $to])->get()->toArray();

            for ($inc = $number_start; $inc <= $number_end; $inc++) {
                $commission_data[$inc] = 0;
                foreach ($commission_earnings as $match) {
                    if ($match['day'] == $inc) {
                        $commission_data[$inc] = $match['admin_commission'];
                    }
                }
            }
            $key_range = array('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday');
        }

        $commission_label = $key_range;

        $commission_data_final = $commission_data;

        $data = array(
            'inhouse_label' => $inhouse_label,
            'inhouse_earn' => array_values($inhouse_data_final),
            'seller_label' => $seller_label,
            'seller_earn' => array_values($seller_data_final),
            'commission_label' => $commission_label,
            'commission_earn' => array_values($commission_data_final)
        );

        return response()->json($data);
    }
    
    public function checkNotificationAccess()
    {
        $admin = auth('admin')->user();
        if (!$admin) {
            return response()->json(['status' => 'unauthorized'], 401);
        }

        $role = DB::table('admin_roles')->where('id', $admin->admin_role_id)->first();

        $access = [
            'order_management' => false,
            'support_ticket' => false,
            'customer_registration' => false,
        ];

        if ($role) {
            if (is_null($role->module_access)) {
                // Full access
                $access = [
                    'order_management' => true,
                    'support_ticket' => true,
                    'customer_registration' => true,
                ];
            } else {
                $accessModules = json_decode($role->module_access, true);
                if (is_array($accessModules)) {
                    $access['order_management'] = in_array('order_management', $accessModules);
                    $access['support_ticket'] = in_array('support_ticket', $accessModules);
                    $access['customer_registration'] = in_array('customer_registration', $accessModules);
                }
            }
        }

        return response()->json([
            'status' => 'allowed',
            'access' => $access
        ]);
    }




    private function getFirebaseMessaging()
    {
        $serviceAccountPath = storage_path('app/public/json/nature-milk_firebase.json');

        $factory = (new Factory)
            ->withServiceAccount($serviceAccountPath)
            ->withDisabledAutoDiscovery(); // optional

        return $factory->createMessaging();
    }


    public function subscribeTokenToTopic(Request $request)
    {
        $token = $request->input('web_firebase_token');
        $topic = $request->input('topic');

        if (!$token || !$topic) {
            return response()->json(['error' => 'Missing token or topic'], 400);
        }

        try {
            $messaging = $this->getFirebaseMessaging();

            // Subscribe token to topic
            $result = $messaging->subscribeToTopic($topic, [$token]);

            return response()->json([
                'topic' => $topic,
                'result' => $result,
                'message' => '✅ Subscribed to topic successfully',
            ]);

        } catch (\Kreait\Firebase\Exception\MessagingException $e) {
            return response()->json([
                'error' => 'Client error while subscribing to topic',
                'details' => $e->getMessage()
            ], 500);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Server error while subscribing to topic',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    public function unsubscribeTokenFromAllTopics(Request $request)
    {
        $token = $request->input('web_firebase_token');

        if (!$token) {
            return response()->json(['error' => 'Missing token'], 400);
        }

        try {
            $messaging = $this->getFirebaseMessaging();

            // Add all topics you want to unsubscribe from
            $topics = [
                'admin_support_tickets',
                'admin_orders',
                'customer_registration'
            ];

            foreach ($topics as $topic) {
                $messaging->unsubscribeFromTopic($topic, [$token]);
            }

            return response()->json([
                'message' => '✅ Unsubscribed from all topics successfully',
                'topics' => $topics
            ]);

        } catch (\Kreait\Firebase\Exception\MessagingException $e) {
            return response()->json([
                'error' => 'Client error while unsubscribing',
                'details' => $e->getMessage()
            ], 500);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Server error while unsubscribing',
                'details' => $e->getMessage()
            ], 500);
        }
    }
}
