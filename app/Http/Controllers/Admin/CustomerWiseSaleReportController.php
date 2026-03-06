<?php

namespace App\Http\Controllers\Admin;

use App\CPU\BackEndHelper;
use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\Order;
use App\Model\Seller;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Rap2hpoutre\FastExcel\FastExcel;
use App\User;

class CustomerWiseSaleReportController extends Controller
{
    public function order_list(Request $request)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $seller_id = $request->seller_id ?? 'all';
        $customer_id = $request->customer_id ?? 'all';
        $date_type = $request->date_type ?? 'custom_date';
        $from = $request['from']??date('Y-m-d');
        $to = $request['to']??date('Y-m-d');
        $search = $request->search;
        $query_param = ['seller_id'=>$seller_id,'customer_id'=>$customer_id, 'search' => $request->search, 'date_type' => $date_type, 'from' => $from, 'to' => $to];
        $sellers = Seller::where(['status'=>'approved'])->get();
        $users = User::all();

        $chart_data = self::order_report_chart_filter($request);

        $orders = self::all_order_table_data_filter($request);
        $orders = $orders->latest('created_at')->paginate(Helpers::pagination_limit())->appends($query_param);

        $ongoing_order_query = Order::when($customer_id!='all', function ($q) use($customer_id){
                                $q->where(['customer_id'=> $customer_id]);
                        })->whereIn('order_status',['out_for_delivery','processing','picking','hold','partially_picked','pickingcompleted','confirmed', 'pending']);
        $ongoing_order = self::order_count($request, $ongoing_order_query);

        $cancel_order_query = Order::when($customer_id!='all', function ($q) use($customer_id){
                                $q->where(['customer_id'=> $customer_id]);
                        })->whereIn('order_status',['canceled','failed','returned']);
        $canceled_order = self::order_count($request, $cancel_order_query);

        $delivered_order_query = Order::when($customer_id!='all', function ($q) use($customer_id){
                                $q->where(['customer_id'=> $customer_id]);
                        })->where('order_status','delivered');
        $delivered_order = self::order_count($request, $delivered_order_query);

        $order_count = array(
            'ongoing_order'=>$ongoing_order,
            'canceled_order'=>$canceled_order,
            'delivered_order'=>$delivered_order,
            'total_order'=>$canceled_order+$ongoing_order+$delivered_order,
        );

        $due_amount_order_query = Order::whereNotIn('order_status', ['canceled', 'returned', 'failed'])->where(['payment_status' => 'unpaid'])
            ->when($customer_id!='all', function ($q) use($customer_id){
                                $q->where(['customer_id'=> $customer_id]);
            })
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                 $query->where('branch_id', $branch_id);
            })
            ->when($seller_id != 'all', function ($query) use ($seller_id) {
                $query->when($seller_id == 'inhouse', function ($q) {
                    $q->where(['seller_id' => 1, 'seller_is' => 'admin']);
                })->when($seller_id != 'inhouse', function ($q) use ($seller_id) {
                    $q->where(['seller_id' => $seller_id, 'seller_is' => 'seller']);
                });
            });
        $due_amount = self::date_wise_common_filter($due_amount_order_query, $date_type, $from, $to)->sum('order_amount');

        $settled_amount_query = Order::whereNotIn('order_status', ['canceled', 'returned', 'failed'])->where(['payment_status' => 'paid'])
            ->when($customer_id!='all', function ($q) use($customer_id){
                        $q->where(['customer_id'=> $customer_id]);
            })
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                 $query->where('branch_id', $branch_id);
            })
            ->when($seller_id != 'all', function ($query) use ($seller_id) {
                $query->when($seller_id == 'inhouse', function ($q) {
                    $q->where(['seller_id' => 1, 'seller_is' => 'admin']);
                })->when($seller_id != 'inhouse', function ($q) use ($seller_id) {
                    $q->where(['seller_id' => $seller_id, 'seller_is' => 'seller']);
                });
            });
        $settled_amount = self::date_wise_common_filter($settled_amount_query, $date_type, $from, $to)->sum('order_amount');

        $digital_payment_query = Order::when($customer_id!='all', function ($q) use($customer_id){
                        $q->where(['customer_id'=> $customer_id]);
            })->whereNotIn('order_status', ['canceled', 'returned', 'failed'])->where(['payment_status' => 'paid'])
              ->whereNotIn('payment_method', ['cash', 'cash_on_delivery', 'pay_by_wallet', 'offline_payment']);
        $digital_payment = self::pie_chart_common_query($request, $digital_payment_query)->sum('order_amount');

        $cash_payment_query = Order::when($customer_id!='all', function ($q) use($customer_id){
                        $q->where(['customer_id'=> $customer_id]);
            })->whereNotIn('order_status', ['canceled', 'returned', 'failed'])->where(['payment_status' => 'paid'])->whereIn('payment_method', ['cash', 'cash_on_delivery']);
        $cash_payment = self::pie_chart_common_query($request, $cash_payment_query)->sum('order_amount');

        $wallet_payment_query = Order::when($customer_id!='all', function ($q) use($customer_id){
                        $q->where(['customer_id'=> $customer_id]);
            })->whereNotIn('order_status', ['canceled', 'returned', 'failed'])->where(['payment_status' => 'paid'])->where(['payment_method' => 'pay_by_wallet']);
        $wallet_payment = self::pie_chart_common_query($request, $wallet_payment_query)->sum('order_amount');

        $offline_payment_query = Order::when($customer_id!='all', function ($q) use($customer_id){
                        $q->where(['customer_id'=> $customer_id]);
            })->where(['payment_method' => 'offline_payment']);
        $offline_payment = self::pie_chart_common_query($request, $offline_payment_query)->sum('order_amount');

        $total_payment = $cash_payment + $wallet_payment + $digital_payment + $offline_payment;
        
        $payment_data = [
            'total_payment' => $total_payment,
            'cash_payment' => $cash_payment,
            'wallet_payment' => $wallet_payment,
            'offline_payment' => $offline_payment,
            'digital_payment' => $digital_payment,
        ];

        return view('admin-views.report.customer-wise-sale-index', compact('orders', 'order_count', 'payment_data', 'chart_data', 'due_amount', 'settled_amount', 'sellers', 'seller_id', 'search', 'date_type', 'from', 'to', 'users','customer_id'));
    }

    public function order_report_chart_filter($request)
    {
        $from = $request['from']??date('Y-m-d');
        $to = $request['to']??date('Y-m-d');
        $date_type = $request['date_type'] ?? 'custom_date';
        $branch_id = session()->get('admin_branch_id') ?? 1;
        Order::where('checked', 0)
        ->when($branch_id !== 'all', function ($query) use ($branch_id) {
            return $query->where('branch_id', $branch_id);
        })
        ->update(['checked' => 1]);
        

        if ($date_type == 'this_year') { //this year table
            $number = 12;
            $default_inc = 1;
            $current_start_year = date('Y-01-01');
            $current_end_year = date('Y-12-31');
            $from_year = Carbon::parse($from)->format('Y');

            $this_year = self::order_report_same_year($request, $current_start_year, $current_end_year, $from_year, $number, $default_inc);
            return $this_year;

        } elseif ($date_type == 'this_month') { //this month table
            $current_month_start = date('Y-m-01');
            $current_month_end = date('Y-m-t');
            $inc = 1;
            $month = date('m');
            $number = date('d', strtotime($current_month_end));

            $this_month = self::order_report_same_month($request, $current_month_start, $current_month_end, $month, $number, $inc);
            return $this_month;

        } elseif ($date_type == 'this_week') {
            $this_week = self::order_report_this_week($request);
            return $this_week;

        } elseif ($date_type == 'custom_date' && !empty($from) && !empty($to)) {
            $start_date = Carbon::parse($from)->format('Y-m-d 00:00:00');
            $end_date = Carbon::parse($to)->format('Y-m-d 23:59:59');
            $from_year = Carbon::parse($from)->format('Y');
            $from_month = Carbon::parse($from)->format('m');
            $from_day = Carbon::parse($from)->format('d');
            $to_year = Carbon::parse($to)->format('Y');
            $to_month = Carbon::parse($to)->format('m');
            $to_day = Carbon::parse($to)->format('d');

            if ($from_year != $to_year) {
                $different_year = self::order_report_different_year($request, $start_date, $end_date, $from_year, $to_year);
                return $different_year;

            } elseif ($from_month != $to_month) {
                $same_year = self::order_report_same_year($request, $start_date, $end_date, $from_year, $to_month, $from_month);
                return $same_year;

            } elseif ($from_month == $to_month) {
                $same_month = self::order_report_same_month($request, $start_date, $end_date, $from_month, $to_day, $from_day);
                return $same_month;
            }

        }
    }

    public function order_report_same_year($request, $start_date, $end_date, $from_year, $number, $default_inc)
    {
        $orders = self::order_report_chart_common_query($request, $start_date, $end_date)
            ->selectRaw('sum(order_amount) as order_amount, YEAR(created_at) year, MONTH(created_at) month')
            ->groupBy(DB::raw("DATE_FORMAT(created_at, '%M')"))
            ->latest('created_at')->get();

        for ($inc = $default_inc; $inc <= $number; $inc++) {
            $month = date("F", strtotime("2023-$inc-01"));
            $order_amount[$month . '-' . $from_year] = 0;
            foreach ($orders as $match) {
                if ($match['month'] == $inc) {
                    $order_amount[$month . '-' . $from_year] = $match['order_amount'];
                }
            }
        }

        return array(
            'order_amount' => $order_amount,
        );
    }

    public function order_report_same_month($request, $start_date, $end_date, $month_date, $number, $default_inc)
    {
        $year_month = date('Y-m', strtotime($start_date));
        $month = date("F", strtotime("$year_month"));

        $orders = self::order_report_chart_common_query($request, $start_date, $end_date)
            ->selectRaw('sum(order_amount) as order_amount, YEAR(created_at) year, MONTH(created_at) month, DAY(created_at) day')
            ->groupBy(DB::raw("DATE_FORMAT(created_at, '%D')"))
            ->latest('created_at')->get();

        for ($inc = $default_inc; $inc <= $number; $inc++) {
            $day = date('jS', strtotime("$year_month-$inc"));
            $order_amount[$day . '-' . $month] = 0;
            foreach ($orders as $match) {
                if ($match['day'] == $inc) {
                    $order_amount[$day . '-' . $month] = $match['order_amount'];
                }
            }
        }

        return array(
            'order_amount' => $order_amount,
        );
    }

    public function order_report_this_week($request)
    {
        $start_date = Carbon::now()->startOfWeek();
        $end_date = Carbon::now()->endOfWeek();

        $number = 6;
        $period = CarbonPeriod::create(Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek());
        $day_name = array();
        foreach ($period as $date) {
            array_push($day_name, $date->format('l'));
        }

        $orders = self::order_report_chart_common_query($request, $start_date, $end_date)
            ->select(
                DB::raw('sum(order_amount) as order_amount'),
                DB::raw("(DATE_FORMAT(created_at, '%W')) as day")
            )
            ->groupBy(DB::raw("DATE_FORMAT(created_at, '%D')"))
            ->latest('created_at')->get();

        for ($inc = 0; $inc <= $number; $inc++) {
            $order_amount[$day_name[$inc]] = 0;
            foreach ($orders as $match) {
                if ($match['day'] == $day_name[$inc]) {
                    $order_amount[$day_name[$inc]] = $match['order_amount'];
                }
            }
        }

        return array(
            'order_amount' => $order_amount,
        );
    }

    public function order_report_different_year($request, $start_date, $end_date, $from_year, $to_year)
    {
        $orders = self::order_report_chart_common_query($request, $start_date, $end_date)
            ->selectRaw('sum(order_amount) as order_amount, YEAR(created_at) year')
            ->groupBy(DB::raw("DATE_FORMAT(created_at, '%Y')"))
            ->latest('created_at')->get();

        for ($inc = $from_year; $inc <= $to_year; $inc++) {
            $order_amount[$inc] = 0;
            foreach ($orders as $match) {
                if ($match['year'] == $inc) {
                    $order_amount[$inc] = $match['order_amount'];
                }
            }
        }

        return array(
            'order_amount' => $order_amount,
        );
    }

    public function order_report_chart_common_query($request, $start_date, $end_date)
    {
        
        $seller_id = $request['seller_id'] ?? 'all';
        $customer_id = $request->customer_id ?? 'all';

        $query = Order::whereNotIn('order_status', ['canceled', 'returned', 'failed'])->where(['payment_status' => 'paid'])
            ->when($customer_id!='all', function ($q) use($customer_id){
                        $q->where(['customer_id'=> $customer_id]);
            })
            ->when($seller_id != 'all', function ($query) use ($seller_id) {
                $query->when($seller_id == 'inhouse', function ($q) {
                    $q->where(['seller_id' => 1, 'seller_is' => 'admin']);
                })->when($seller_id != 'inhouse', function ($q) use ($seller_id) {
                    $q->where(['seller_id' => $seller_id, 'seller_is' => 'seller']);
                });
            })
            ->whereDate('created_at', '>=', $start_date)
            ->whereDate('created_at', '<=', $end_date);

        return $query;
    }

    public function pie_chart_common_query($request, $query)
    {
        $from = $request['from']??date('Y-m-d');
        $to = $request['to']??date('Y-m-d');
        $seller_id = $request['seller_id'] ?? 'all';
        $customer_id = $request->customer_id ?? 'all';
        $date_type = $request['date_type'] ?? 'custom_date';
        $branch_id = session()->get('admin_branch_id') ?? 1;

        $query_f = $query->when($customer_id!='all', function ($q) use($customer_id){
                        $q->where(['customer_id'=> $customer_id]);
                })->when($branch_id !== 'all', function ($query) use ($branch_id) {
                     $query->where('branch_id', $branch_id);
                })
                ->when($seller_id != 'all', function ($query) use ($seller_id) {
                $query->when($seller_id == 'inhouse', function ($q) {
                    $q->where(['seller_id' => 1, 'seller_is' => 'admin']);
                })->when($seller_id != 'inhouse', function ($q) use ($seller_id) {
                    $q->where(['seller_id' => $seller_id, 'seller_is' => 'seller']);
                });
            });

        return self::date_wise_common_filter($query_f, $date_type, $from, $to);;
    }

    public function order_report_export_excel(Request $request)
    {
        $orders = self::all_order_table_data_filter($request)->latest('created_at')->get();
        $data = array();
    
        // Fetch the prompt_membership_flag
        $prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag');
    
        try {
            foreach ($orders as $order) {
                $billingAddress = $order->billing_address_data ? json_decode($order->billing_address_data, true) : null;
                $shippingAddress = $order->shipping_address_data ? json_decode($order->shipping_address_data, true) : null;
                $user = User::where('id', $order->customer_id)->first();
                
                // Initialize order data array
                $orderData = array(
                    'Order ID' => $order->id,
                    'Order Date' => date('d M Y h:i A', strtotime($order->created_at)),
                    'Customer Name' => $user ? $user->f_name ?? '' . ' ' . $user->l_name ?? '' : "",
                    'Customer Email' => $user ? $user->email : '',
                    'Customer Mobile Number' => $user ? $user->phone ?? '' : '',
                    'Total Amount' => BackEndHelper::set_symbol(BackEndHelper::usd_to_currency($order->order_amount)),
                    'Product Discount' => BackEndHelper::set_symbol(BackEndHelper::usd_to_currency($order->details_sum_discount)),
                    'Coupon Discount' => BackEndHelper::set_symbol(BackEndHelper::usd_to_currency($order->discount_amount)),
                    'Shipping Charge' => BackEndHelper::set_symbol(BackEndHelper::usd_to_currency($order->shipping_cost)),
                    'GST/VAT' => BackEndHelper::set_symbol(BackEndHelper::usd_to_currency($order->details_sum_tax)),
                    'Commission' => BackEndHelper::set_symbol(BackEndHelper::usd_to_currency($order->admin_commission)),
                    'Payment By' => $order->payment_method,
                    'Order Status' => BackEndHelper::order_status($order->order_status),
                    'Billing Address' => $billingAddress ?
                        trim("{$billingAddress['address']}, " .
                            (!empty($billingAddress['city']) ? "{$billingAddress['city']}, " : '') .
                            (!empty($billingAddress['area']) ? "{$billingAddress['area']}, " : '') .
                            "{$billingAddress['zip']}, {$billingAddress['country']}, Phone: {$billingAddress['phone']}")
                        : '',
                    'Shipping Address' => $shippingAddress ?
                        trim("{$shippingAddress['address']}, " .
                            (!empty($shippingAddress['city']) ? "{$shippingAddress['city']}, " : '') .
                            (!empty($shippingAddress['area']) ? "{$shippingAddress['area']}, " : '') .
                            "{$shippingAddress['zip']}, {$shippingAddress['country']}, Phone: {$shippingAddress['phone']}")
                        : '',
                );
    
                // Add 'ID' field only if the prompt_membership_flag is enabled
                if ($prompt_membership_flag == 1) {
                    $orderData['Membership ID'] = $user->prompt_membership_id ?? '';
                }
    
                // Add the order data to the main data array
                $data[] = $orderData;
            }
        } catch (\Exception $ex) {
            return $ex->getMessage();
        }
    
        // Export the data to Excel using FastExcel
        return (new FastExcel($data))->download('customer_wise_sale_report_list.xlsx');
    }


    public function all_order_table_data_filter($request)
    {
        $search = $request['search'];
        $from = $request['from']??date('Y-m-d');
        $to = $request['to']??date('Y-m-d');
        $seller_id = $request['seller_id'] ?? 'all';
        $customer_id = $request->customer_id ?? 'all';
        $date_type = $request['date_type'] ?? 'custom_date';
        $branch_id = session()->get('admin_branch_id') ?? 1;

        $orders_query = Order::withSum('details', 'tax')
            ->withSum('details', 'discount')
            ->when($search, function ($q) use ($search) {
                $q->orWhere('id', 'like', "%{$search}%");
            })
            ->when($customer_id!='all', function ($q) use($customer_id){
                        $q->where(['customer_id'=> $customer_id]);
            })
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                 $query->where('branch_id', $branch_id);
            })
            ->when($seller_id != 'all', function ($query) use ($seller_id) {
                $query->when($seller_id == 'inhouse', function ($q) {
                    $q->where(['seller_id' => 1, 'seller_is' => 'admin']);
                })->when($seller_id != 'inhouse', function ($q) use ($seller_id) {
                    $q->where(['seller_id' => $seller_id, 'seller_is' => 'seller']);
                });
            });
        $orders = self::date_wise_common_filter($orders_query, $date_type, $from, $to);

        return $orders;
    }

    public function order_count($request, $query){
        $from = $request['from']??date('Y-m-d');
        $to = $request['to']??date('Y-m-d');
        $seller_id = $request['seller_id'] ?? 'all';
        $customer_id = $request->customer_id ?? 'all';
        $date_type = $request['date_type'] ?? 'custom_date';
        $branch_id = session()->get('admin_branch_id') ?? 1;

        $query_f = $query->when($customer_id!='all', function ($q) use($customer_id){
                        $q->where(['customer_id'=> $customer_id]);
            })
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                 $query->where('branch_id', $branch_id);
            })
            ->when($seller_id != 'all', function ($query) use ($seller_id) {
            $query->when($seller_id == 'inhouse', function ($q) {
                $q->where(['seller_id' => 1, 'seller_is' => 'admin']);
            })->when($seller_id != 'inhouse', function ($q) use ($seller_id) {
                $q->where(['seller_id' => $seller_id, 'seller_is' => 'seller']);
            });
        });

        $count = self::date_wise_common_filter($query_f, $date_type, $from, $to)->count();
        return $count;
    }

    public function date_wise_common_filter($query, $date_type, $from, $to)
    {
        return $query->when(($date_type == 'this_year'), function ($query) {
            return $query->whereYear('created_at', date('Y'));
        })
            ->when(($date_type == 'this_month'), function ($query) {
                return $query->whereMonth('created_at', date('m'))
                    ->whereYear('created_at', date('Y'));
            })
            ->when(($date_type == 'this_week'), function ($query) {
                return $query->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
            })
            ->when(($date_type == 'custom_date' && !is_null($from) && !is_null($to)), function ($query) use ($from, $to) {
                return $query->whereDate('created_at', '>=', $from)
                    ->whereDate('created_at', '<=', $to);
            });
    }
}