<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\DeliveryMan;
use App\Model\DeliveryManTransaction;
use App\Model\DeliverymanWallet;
use App\Traits\CommonTrait;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use function App\CPU\translate;
use App\CPU\BackEndHelper;
use Illuminate\Support\Facades\DB;
use Session;
use App\User;
use Rap2hpoutre\FastExcel\FastExcel;
use App\Model\Product;
use Illuminate\Support\Facades\Storage;
use \Carbon\Carbon;

class KPIReportController extends Controller
{
    public function kpi_index(Request $request)
    {
        try{
            $branch_id = session()->get('admin_branch_id') ?? 1;
            $status = $request->status ?? 0;
            $date_type = $request->date_type ?? 'custom_date';
            $from = $request['from'] ?? date('Y-01-01');
            $to = $request['to'] ?? date('Y-m-d');
            $type = $request['type'] ?? 'yearly_statistics';
            
            
            //yearly sales
            $current_start_year = date('Y-01-01');
            $current_end_year = date('Y-12-31');
            $yearly_sales = DB::table('orders')->whereNotIn('order_status', ['canceled', 'failed', 'returned'])
                            ->selectRaw('sum(order_amount) as order_amount')
                            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                return $query->where('branch_id', $branch_id);
                            })
                            ->whereBetween(DB::raw('DATE(created_at)'), [$current_start_year, $current_end_year])
                            ->latest('created_at')->get();
            
            $yearly_sales = $yearly_sales->sum('order_amount');
            
            //month sales
            $current_month_start = date('Y-m-01');
            $current_month_end = date('Y-m-t');
            $mothly_sales = DB::table('orders')->whereNotIn('order_status', ['canceled', 'failed', 'returned'])
                            ->selectRaw('sum(order_amount) as order_amount')
                            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                return $query->where('branch_id', $branch_id);
                            })
                            ->whereBetween(DB::raw('DATE(created_at)'), [$current_month_start, $current_month_end])
                            ->latest('created_at')->get();
            
            $mothly_sales = $mothly_sales->sum('order_amount');
            
            if($date_type == 'this_year'){
                $from =  date('Y-01-01');
                $to   = date('Y-12-31');
            }else if($date_type == 'this_month'){
                $from =  date('Y-m-01');
                $to   = date('Y-m-t');
            }else if($date_type == 'this_week'){
                $from = date('Y-m-d', strtotime('monday this week'));
                $to = date('Y-m-d', strtotime('sunday this week'));
            }else if($date_type == 'today'){
                $from =  date('Y-m-d');
                $to = date('Y-m-d');
            }else{
                $from = date('Y-m-d',strtotime($from));
                $to = date('Y-m-d',strtotime($to));
            }
            
            $totalDays = Carbon::parse($from)->diffInDays($to) + 1;
            // Get total sales (sum of order_amount)
            $totalSales = DB::table('orders')
                ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                    return $query->where('branch_id', $branch_id);
                })
                ->whereNotIn('order_status', ['canceled', 'failed', 'returned'])
                ->whereBetween(DB::raw('DATE(created_at)'), [$from, $to])
                ->sum('order_amount');
            
            // Get total orders (count)
            $totalOrders = DB::table('orders')
                ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                    return $query->where('branch_id', $branch_id);
                })
                ->whereNotIn('order_status', ['canceled', 'failed', 'returned'])
                ->whereBetween(DB::raw('DATE(created_at)'), [$from, $to])
                ->count();
            
            // Calculate average order value safely (avoid division by zero)
            $averageOrderValue = $totalOrders > 0 ? round($totalSales / $totalOrders, 2) : 0;
            
            $averageOrderCountPerDay = $totalDays > 0 ? round($totalOrders / $totalDays, 2) : 0;
            
            
            
           
            
            // 1. Average Daily Orders by Emirate
            $avg_daily_orderes_by_emirate = DB::table('orders')
                ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                    return $query->where('branch_id', $branch_id);
                })
                ->selectRaw("
                    IFNULL(JSON_UNQUOTE(JSON_EXTRACT(shipping_address_data, '$.area')), 'Unknown') as Emirates,
                    COUNT(*) as Orders,
                    ? as Days,
                    ROUND(COUNT(*) / ?, 3) as Value
                ", [$totalDays, $totalDays])
                ->whereBetween(DB::raw('DATE(created_at)'), [$from, $to])
                ->whereNotIn('order_status', ['canceled', 'failed', 'returned'])
                ->groupBy('Emirates')
                ->orderByDesc('Orders')
                ->get();
                
                
            $avg_daily_orderes_by_emirate_area_analytics = DB::table('orders')
                ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                    return $query->where('branch_id', $branch_id);
                })
                ->selectRaw("
                    IFNULL(JSON_UNQUOTE(JSON_EXTRACT(shipping_address_data, '$.city')), 'Unknown') AS Emirates,
                    COUNT(*) AS Orders,
                    SUM(order_amount) AS Sales,
                    ROUND(SUM(order_amount) / COUNT(*), 2) AS AvgBillValue,
                    ? AS Days,
                    ROUND(COUNT(*) / ?, 2) AS AvgOrdersPerDay
                ", [$totalDays, $totalDays])
                ->whereBetween(DB::raw('DATE(created_at)'), [$from, $to])
                ->whereNotIn('order_status', ['canceled', 'failed', 'returned'])
                ->groupBy('Emirates')
                ->orderByDesc('Orders')
                ->get();
                
            $areachartData = $avg_daily_orderes_by_emirate_area_analytics->map(function ($row) {
                return [$row->Emirates, round((float) $row->Sales, 2)];
            });
            
                
            
            // 2. Average Order Value Total & Emirates wise
            $average_order_value_total_and_emirate_wise = DB::table('orders')
                ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                    return $query->where('branch_id', $branch_id);
                })
                ->selectRaw("
                    IFNULL(JSON_UNQUOTE(JSON_EXTRACT(shipping_address_data, '$.city')), 'Unknown') as Emirates,
                    SUM(order_amount) as OrderValue,
                    COUNT(*) as NoOfOrders,
                    ROUND(SUM(order_amount) / COUNT(*), 2) as AverageOrderValuePerOrder
                ")
                ->whereBetween(DB::raw('DATE(created_at)'), [$from, $to])
                ->whereNotIn('order_status', ['canceled', 'failed', 'returned'])
                ->groupBy('Emirates')
                ->orderByDesc('OrderValue')
                ->get();
            $orders_per_order_chart = collect($average_order_value_total_and_emirate_wise);
                
            $avg_order_branches = $orders_per_order_chart->pluck('Emirates');   
            
            $orderValueData = $orders_per_order_chart->pluck('AverageOrderValuePerOrder')->map(fn($val) => (float) $val);
            
            // $averageOrderValue = $average_order_value_total_and_emirate_wise
            //     ->avg(function ($item) {
            //         return (float) $item->AverageOrderValuePerOrder;
            //     });
            
                
            // 3. Average Products Per Order Total & Emirates wise
            $average_products_per_order_total_and_emirate_wise = DB::table('order_details as od')
                ->join('orders as o', 'o.id', '=', 'od.order_id')
                ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                    return $query->where('o.branch_id', $branch_id); // specify table alias
                })
                ->selectRaw("
                    IFNULL(JSON_UNQUOTE(JSON_EXTRACT(o.shipping_address_data, '$.city')), 'Unknown') as Emirates,
                    COUNT(DISTINCT o.id) as total_orders,
                    SUM(od.qty) as total_quantity,
                    ROUND(SUM(od.qty) / COUNT(DISTINCT o.id), 2) as avg_products_per_order
                ")
                ->whereBetween(DB::raw('DATE(o.created_at)'), [$from, $to])
                ->whereNotIn('o.order_status', ['canceled', 'failed', 'returned'])
                ->groupBy('Emirates')
                ->orderByDesc('total_orders')
                ->get();
                
            $products_per_order_chart = collect($average_products_per_order_total_and_emirate_wise);

            $branches = $products_per_order_chart->pluck('Emirates');
            $productsPerOrderData = $products_per_order_chart->pluck('avg_products_per_order')->map(fn($val) => (float) $val);
            
            $averageProductsPerOrder = $average_products_per_order_total_and_emirate_wise
            ->avg(function ($item) {
                return (float) $item->avg_products_per_order;
            });
        
            
           
            $branches_unique = $products_per_order_chart->pluck('Emirates')->unique()->values()->toArray();
            
            $locations = array_unique(array_merge(['All Locations'], $branches_unique));
            $selectedLocation = $request->input('location', 'All Locations');
            $timeFrame = $request->input('time_frame', 'year');
            
            $today = now()->format('Y-m-d');
            switch ($timeFrame) {
                case 'month':
                    $from_Date = now()->startOfMonth()->format('Y-m-d');
                    break;
                case 'week':
                    $from_Date = now()->startOfWeek()->format('Y-m-d');
                    break;
                default:
                    $from_Date = now()->startOfYear()->format('Y-m-d');
            }
            $to_date = $today;
        
            
            $customers_info = DB::table('orders as o')
                ->join('users as c', 'c.id', '=', 'o.customer_id')
                ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                    return $query->where('o.branch_id', $branch_id); // specify table alias
                })
                ->selectRaw("
                   CONCAT(c.f_name, ' ', c.l_name) as name,
                    IFNULL(JSON_UNQUOTE(JSON_EXTRACT(o.shipping_address_data, '$.city')), 'Unknown') as location,
                    SUM(o.order_amount) as amount,
                    COUNT(o.id) as orders,
                    ROUND(SUM(o.order_amount) / COUNT(o.id), 2) as aov
                ")
                ->when($selectedLocation !== 'All Locations', function ($query) use ($selectedLocation) {
                    $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(o.shipping_address_data, '$.city')) = ?", [$selectedLocation]);
                })
                ->whereNotIn('o.order_status', ['canceled', 'failed', 'returned'])
                ->when($from && $to, function ($query) use ($from_Date, $to_date) {
                    $query->whereBetween(DB::raw('DATE(o.created_at)'), [$from_Date, $to_date]);
                })
                ->groupBy('c.id', 'name', 'location')
                ->orderByDesc('amount') // or 'orders' if sorting by order count
                ->limit(10)
                ->get();
       
            $customers = $customers_info->map(function ($row) {
                return (array) $row;   // or $row->toArray() if it’s an Eloquent model
            });
            // Filter by location
            if ($selectedLocation !== 'All Locations') {
                $customers = $customers->where('location', $selectedLocation);
            }
          
            
            return view('admin-views.report.kpi-report-dashboard',compact(
        'averageOrderValue',
        'averageProductsPerOrder',
        'branches',
        'orderValueData',
        'productsPerOrderData','customers', 'locations', 'selectedLocation', 'timeFrame','yearly_sales','mothly_sales', 'totalSales', 'totalOrders', 'averageOrderValue','averageOrderCountPerDay','avg_daily_orderes_by_emirate_area_analytics', 'areachartData', 'avg_order_branches','type','status','from','to'
    ));
            
        }catch(\Exception $ex){
            Toastr::warning('');
            return back();
        }
        

    }
    
    
    public function order_report_chart_filter($request)
    {
        
        $from = $request['from']??date('Y-m-d');
        $to = $request['to']??date('Y-m-d');
        $date_type = $request['date_type'] ?? 'custom_date';
        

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
    
    
    public function order_report_chart_common_query($request, $start_date, $end_date)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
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
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
            ->whereDate('created_at', '>=', $start_date)
            ->whereDate('created_at', '<=', $end_date);
            
        return $query;
    }
    
    
}
