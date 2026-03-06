<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Rap2hpoutre\FastExcel\FastExcel;
use Exception;
use App\CPU\Helpers;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Collection;
use App\Exports\ProfitMarginExport;


class ProfitMarginReportController extends Controller
{

    // public function profit_margin_report(Request $request)
    // {
    //     try {
    //         $search = $request->input('search');
    //         $from = $request->input('from');
    //         $to = $request->input('to');
    //         $reportType = $request->input('report_type') ?? 'product'; // get the selected dropdown value

    //         // Fetch categories for both cases
    //         $categories = DB::table('categories')->pluck('name', 'id')->toArray();

    //         $query = DB::table('order_details as od')
    //             ->join('orders as o', 'od.order_id', '=', 'o.id')
    //             ->whereNotNull('od.product_details')
    //             ->where('od.refund_request','!=','4')
    //             ->whereNotIn('o.order_status', ['returned', 'canceled', 'failed']);
                

    //         // Conditional select based on report type
    //         if ($reportType === 'product') {
    //             $query->select([
    //             'o.id as order_id',
    //             DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.code')) as sku_code"),
    //             DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.name')) as product_name"),
    //             DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id')) as category_id"),
    //             'od.qty',
    //             // DB::raw("ROUND((od.price),2) as sale_price"),
    //             DB::raw("ROUND((JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.unit_price'))),2) as sale_price"),
    //             DB::raw("ROUND((od.discount),2) as discount"),
    //             // DB::raw("ROUND(od.coupon_discount,2) as coupon_discount"),
    //             DB::raw("ROUND(((od.price) * od.qty - od.discount),2) as net_price"),
    //             // DB::raw("ROUND(od.tax, 2) as tax_value"),
    //             DB::raw("ROUND((((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 ), 2) as tax_value"),
    //             // DB::raw("ROUND((((od.price) * od.qty) - od.discount - od.coupon_discount)+ od.tax, 2) as price_with_tax"),
    //             DB::raw("ROUND(((((od.price) * od.qty) - od.discount)+ (((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 )), 2) as price_with_tax"),
    //             DB::raw("(IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty) as total_cost"),
    //             DB::raw("ROUND((ROUND((((od.price) * od.qty) - od.discount),2)  - ROUND((IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty),2)), 2) AS gross_profit"),
    //             DB::raw("ROUND(( 
    //                 (
    //                     ROUND((ROUND(((od.price) * od.qty - od.discount),2)  - ROUND((IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty),2)), 2)
    //                     / 
    //                     ROUND(
    //                         ((od.price * od.qty) - od.discount), 2)
    //                 ) * 100), 2
    //             ) AS profit_margin")
    //         ]);
    //         } 
    //         elseif ($reportType === 'category') {
    //             $query->select([
    //                 DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id')) as category_id"),
    //                 DB::raw("SUM(od.qty) as total_qty"),
    //                 DB::raw("ROUND(SUM(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.unit_price')) * od.qty), 2) as gross_value"),
    //                 DB::raw("ROUND(SUM(od.discount), 2) as discount"),
    //                 // DB::raw("ROUND(SUM(od.coupon_discount), 2) as coupon_discount"),
    //                 DB::raw("ROUND(SUM((od.price * od.qty) - od.discount), 2) as net_price"),
    //                 // DB::raw("ROUND(SUM(od.tax), 2) as tax_value"),
    //                 DB::raw("ROUND(SUM((((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 )), 2) as tax_value"),
    //                 // DB::raw("ROUND(SUM(((od.price * od.qty) - od.discount - od.coupon_discount + od.tax)), 2) as price_with_tax"),
    //                 DB::raw("ROUND(SUM(((od.price * od.qty) - od.discount + (((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 ))), 2) as price_with_tax"),
    //                 DB::raw("ROUND(SUM(IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty), 2) as total_cost"),
    //                 DB::raw("
    //                     ROUND(SUM(
    //                         ((od.price * od.qty) 
    //                         - od.discount 
    //                         - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty))
    //                     ), 2) AS profit
    //                 "),
    //                  DB::raw("
    //                     ROUND(
    //                         ( SUM((od.price * od.qty) - od.discount - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty)) )
    //                         / NULLIF(SUM((od.price * od.qty) - od.discount), 0) * 100
    //                     , 2) AS gross_profit
    //                 "),

    //             ])
    //             ->groupBy(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id'))"));
    //         }

    //         // Apply filters
    //         if ($search) {
    //             $query->where(function ($q) use ($search) {
    //                 $q->where('o.id', 'like', "%$search%")
    //                     ->orWhere(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.name'))"), 'like', "%$search%")
    //                     ->orWhere(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.code'))"), 'like', "%$search%");
    //             });
    //         }

    //         if ($from) {
    //             $query->whereDate('o.created_at', '>=', $from);
    //         }

    //         if ($to) {
    //             $query->whereDate('o.created_at', '<=', $to);
    //         }

    //         // Get paginated result
    //         $results = $query->orderByDesc('o.id')
    //             ->paginate(15)
    //             ->appends(['search' => $search, 'from' => $from, 'to' => $to, 'report_type' => $reportType]);

    //         // Attach category name
    //         foreach ($results as $row) {
    //             $row->category_name = $categories[$row->category_id] ?? 'Unknown';
    //         }
            
            
    //         return view('admin-views.report.profit-margin-report', compact('results', 'search', 'from', 'to', 'reportType'));

    //     } catch (\Exception $ex) {
    //         Toastr::warning('Something went wrong while generating the report.');
    //         return back();

    //     }
    // }
    
    //danayya modified
    // public function profit_margin_report(Request $request)
    // {
    //     try {
    //         $branch_id = session()->get('admin_branch_id') ?? 1;
    //         $search = $request->input('search');
    //         $from = $request->input('from');
    //         $to = $request->input('to');
    //         $reportType = $request->input('report_type') ?? 'product';
    
    //         // Fetch categories
    //         $categories = DB::table('categories')->pluck('name', 'id')->toArray();
    
    //         // If no date range, return empty results immediately
    //         if (empty($from) || empty($to)) {
    //             $results = collect([]); // empty collection
    //             return view('admin-views.report.profit-margin-report', compact('results', 'search', 'from', 'to', 'reportType'));
    //         }
    
    //         $query = DB::table('order_details as od')
    //             ->join('orders as o', 'od.order_id', '=', 'o.id')
    //             ->join('branches as br', 'o.branch_id', '=', 'br.id')
    //             ->whereNotNull('od.product_details')
    //             ->where('od.refund_request', '!=', '4')
    //             ->whereNotIn('o.order_status', ['returned', 'canceled', 'failed']);
    
    //         // Conditional select
    //         if ($reportType === 'product') {
    //             $query->select([
    //                 'o.id as order_id',
    //                 'br.name as BranchName',
    //                 DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.code')) as sku_code"),
    //                 DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.name')) as product_name"),
    //                 DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id')) as category_id"),
    //                 'od.qty',
    //                 DB::raw("ROUND((JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.unit_price'))),2) as sale_price"),
    //                 DB::raw("ROUND((od.discount),2) as discount"),
    //                 DB::raw("ROUND(((od.price) * od.qty - od.discount),2) as net_price"),
    //                 DB::raw("ROUND((((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 ), 2) as tax_value"),
    //                 DB::raw("ROUND(((((od.price) * od.qty) - od.discount)+ (((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 )), 2) as price_with_tax"),
    //                 DB::raw("(IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty) as total_cost"),
    //                 DB::raw("ROUND((ROUND((((od.price) * od.qty) - od.discount),2)  - ROUND((IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty),2)), 2) AS gross_profit"),
    //                 DB::raw("ROUND(( 
    //                     (
    //                         ROUND((ROUND(((od.price) * od.qty - od.discount),2)  - ROUND((IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty),2)), 2)
    //                         / 
    //                         ROUND(((od.price * od.qty) - od.discount), 2)
    //                     ) * 100), 2
    //                 ) AS profit_margin")
    //             ]);
    //         } elseif ($reportType === 'category') {
    //             $query->select([
    //                 'br.name as BranchName',
    //                 DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id')) as category_id"),
    //                 DB::raw("SUM(od.qty) as total_qty"),
    //                 DB::raw("ROUND(SUM(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.unit_price')) * od.qty), 2) as gross_value"),
    //                 DB::raw("ROUND(SUM(od.discount), 2) as discount"),
    //                 DB::raw("ROUND(SUM((od.price * od.qty) - od.discount), 2) as net_price"),
    //                 DB::raw("ROUND(SUM((((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 )), 2) as tax_value"),
    //                 DB::raw("ROUND(SUM(((od.price * od.qty) - od.discount + (((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 ))), 2) as price_with_tax"),
    //                 DB::raw("ROUND(SUM(IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty), 2) as total_cost"),
    //                 DB::raw("
    //                     ROUND(SUM(
    //                         ((od.price * od.qty) 
    //                         - od.discount 
    //                         - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty))
    //                     ), 2) AS profit
    //                 "),
    //                 DB::raw("
    //                     ROUND(
    //                         ( SUM((od.price * od.qty) - od.discount - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty)) )
    //                         / NULLIF(SUM((od.price * od.qty) - od.discount), 0) * 100
    //                     , 2) AS gross_profit
    //                 "),
    //             ])
    //             ->groupBy(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id'))"));
    //         }
    
    //         // Apply filters
    //         if ($search) {
    //             $query->where(function ($q) use ($search) {
    //                 $q->where('o.id', 'like', "%$search%")
    //                     ->orWhere(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.name'))"), 'like', "%$search%")
    //                     ->orWhere(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.code'))"), 'like', "%$search%");
    //             });
    //         }
    
    //         if ($from) {
    //             $query->whereDate('o.created_at', '>=', $from);
    //         }
    
    //         if ($to) {
    //             $query->whereDate('o.created_at', '<=', $to);
    //         }
    
    //         // Get paginated result
    //         $results = $query->when($branch_id !== 'all', function ($query) use ($branch_id) {
    //                 return $query->where('o.branch_id', $branch_id);
    //             })->orderByDesc('o.id')
    //             ->paginate(Helpers::pagination_limit())
    //             ->appends(['search' => $search, 'from' => $from, 'to' => $to, 'report_type' => $reportType]);
    
    //         // Attach category name
    //         foreach ($results as $row) {
    //             $row->category_name = $categories[$row->category_id] ?? 'Unknown';
    //         }
    
    //         return view('admin-views.report.profit-margin-report', compact('results', 'search', 'from', 'to', 'reportType'));
    
    //     } catch (\Exception $ex) {
    //         Toastr::warning('Something went wrong while generating the report.');
    //         return back();
    //     }
    // }
    
    public function profit_margin_report(Request $request)
    {
        try {
            $branch_id = session()->get('admin_branch_id') ?? 1;
            $search = $request->input('search');
            $from = $request->input('from');
            $to = $request->input('to');
            $reportType = $request->input('report_type') ?? 'product';
            $promptMembership = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1;
    
            // Fetch categories
            $categories = DB::table('categories')->pluck('name', 'id')->toArray();
    
            // If no date range, return empty results immediately
            if (empty($from) || empty($to)) {
                $results = collect([]); // empty collection
                return view('admin-views.report.profit-margin-report', compact('results', 'search', 'from', 'to', 'reportType'));
            }
    
            $query = DB::table('order_details as od')
            ->join('orders as o', 'od.order_id', '=', 'o.id')
            ->leftJoin('users as u', 'o.customer_id', '=', 'u.id')  // ADD: Customer join
            ->leftJoin('branches as br', 'o.branch_id', '=', 'br.id')
            ->leftJoin('villages as v', 'u.village_id', '=', 'v.id')  // ADD: Village join
            ->leftJoin('admins as g', function($join) {  // ADD: Gramsaathi join
                $join->on('v.id', '=', 'g.village_id');  
            })
            ->whereNotNull('od.product_details')
            ->where('od.refund_request', '!=', '4')
            ->whereNotIn('o.order_status', ['returned', 'canceled', 'failed']);

            // Conditional select with NEW COLUMNS
            if ($reportType === 'product') {
                $query->select([
                    'o.id as order_id',
                    'br.name as BranchName',
                    DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.code')) as sku_code"),
                    DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.name')) as product_name"),
                    DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id')) as category_id"),
                    'od.qty',
                    DB::raw("ROUND((JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.unit_price'))),2) as sale_price"),
                    DB::raw("ROUND((od.discount),2) as discount"),
                    DB::raw("ROUND(((od.price) * od.qty - od.discount),2) as net_price"),
                    DB::raw("ROUND((((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 ), 2) as tax_value"),
                    DB::raw("ROUND(((((od.price) * od.qty) - od.discount)+ (((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 )), 2) as price_with_tax"),
                    DB::raw("(IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty) as total_cost"),
                    DB::raw("ROUND((ROUND((((od.price) * od.qty) - od.discount),2)  - ROUND((IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty),2)), 2) AS gross_profit"),
                    DB::raw("ROUND(( 
                        (
                            ROUND((ROUND(((od.price) * od.qty - od.discount),2)  - ROUND((IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty),2)), 2)
                            / 
                            ROUND(((od.price * od.qty) - od.discount), 2)
                        ) * 100), 2
                    ) AS profit_margin"),
                    
                    // NEW COLUMNS - Match your blade exactly
                    DB::raw("COALESCE(v.name, '-') as village_name"),      // Village
                    DB::raw("COALESCE(g.name, '-') as gramsaathi_name"),  // Gramsaathi
                    DB::raw("CONCAT(COALESCE(u.f_name, ''), ' ', COALESCE(u.l_name, '')) as customer_name"),  // Customer Info
                    'u.phone as customer_phone'                            // Customer phone
                ]);
            }
            elseif ($reportType === 'category') {
                $query->select([
                    'br.name as BranchName',
                    DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id')) as category_id"),
                    DB::raw("SUM(od.qty) as total_qty"),
                    DB::raw("ROUND(SUM(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.unit_price')) * od.qty), 2) as gross_value"),
                    DB::raw("ROUND(SUM(od.discount), 2) as discount"),
                    DB::raw("ROUND(SUM((od.price * od.qty) - od.discount), 2) as net_price"),
                    DB::raw("ROUND(SUM((((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 )), 2) as tax_value"),
                    DB::raw("ROUND(SUM(((od.price * od.qty) - od.discount + (((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 ))), 2) as price_with_tax"),
                    DB::raw("ROUND(SUM(IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty), 2) as total_cost"),
                    DB::raw("
                        ROUND(SUM(
                            ((od.price * od.qty) 
                            - od.discount 
                            - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty))
                        ), 2) AS profit
                    "),
                    DB::raw("
                        ROUND(
                            ( SUM((od.price * od.qty) - od.discount - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty)) )
                            / NULLIF(SUM((od.price * od.qty) - od.discount), 0) * 100
                        , 2) AS gross_profit
                    "),
                    // NEW COLUMNS - Match your blade exactly
                    DB::raw("COALESCE(v.name, '-') as village_name"),      // Village
                    DB::raw("COALESCE(g.name, '-') as gramsaathi_name"),  // Gramsaathi
                    DB::raw("CONCAT(COALESCE(u.f_name, ''), ' ', COALESCE(u.l_name, '')) as customer_name"),  // Customer Info
                    'u.phone as customer_phone'                            // Customer phone
                ])
                ->groupBy(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id'))"));
            }
    
            // Apply filters
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('o.id', 'like', "%$search%")
                        ->orWhere(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.name'))"), 'like', "%$search%")
                        ->orWhere(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.code'))"), 'like', "%$search%");
                });
            }
    
            if ($from) {
                $query->whereDate('o.created_at', '>=', $from);
            }
    
            if ($to) {
                $query->whereDate('o.created_at', '<=', $to);
            }
    
            // Get paginated result
            $results = $query->when($branch_id !== 'all', function ($query) use ($branch_id) {
                    return $query->where('o.branch_id', $branch_id);
                })->orderByDesc('o.id')
                ->paginate(Helpers::pagination_limit())
                ->appends(['search' => $search, 'from' => $from, 'to' => $to, 'report_type' => $reportType]);
    
            // Attach category name
            foreach ($results as $row) {
                $row->category_name = $categories[$row->category_id] ?? 'Unknown';
            }
    
            return view('admin-views.report.profit-margin-report', compact('results', 'search', 'from', 'to', 'reportType'));
    
        } catch (\Exception $ex) {
                // dd($ex->getMessage(), $ex->getFile(), $ex->getLine());
            Toastr::warning('Something went wrong while generating the report.');
            return back();
        }
    }


    // public function profit_margin_report_export(Request $request)
    // {
    //     $search = $request->input('search');
    //     $from = $request->input('from') ?? date('Y-m-01');
    //     $to = $request->input('to') ?? date('Y-m-d');
    //     $reportType = $request->input('report_type') ?? 'product';

    //     // Fetch categories
    //     $categories = DB::table('categories')->pluck('name', 'id')->toArray();

    //     $query = DB::table('order_details as od')
    //         ->join('orders as o', 'od.order_id', '=', 'o.id')
    //         ->whereNotNull('od.product_details')
    //         ->where('od.refund_request','!=','4')
    //         ->whereNotIn('o.order_status', ['returned', 'canceled', 'failed']);
            

    //     if ($reportType === 'product') {
    //         $query->select([
    //             'o.id as order_id',
    //             DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.code')) as sku_code"),
    //             DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.name')) as product_name"),
    //             DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id')) as category_id"),
    //             'od.qty',
    //             // DB::raw("ROUND((od.price),2) as sale_price"),
    //             DB::raw("ROUND((JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.unit_price'))),2) as sale_price"),
    //             DB::raw("ROUND((od.discount),2) as discount"),
    //             // DB::raw("ROUND(od.coupon_discount,2) as coupon_discount"),
    //             DB::raw("ROUND(((od.price) * od.qty - od.discount),2) as net_price"),
                
    //             // DB::raw("ROUND(od.tax, 2) as tax_value"),
    //             DB::raw("ROUND((((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 ), 2) as tax_value"),
    //             // DB::raw("ROUND((((od.price) * od.qty) - od.discount - od.coupon_discount)+ od.tax, 2) as price_with_tax"),
    //             DB::raw("ROUND(((((od.price) * od.qty) - od.discount)+ (((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 )), 2) as price_with_tax"),
    //             DB::raw("(IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty) as total_cost"),
    //             DB::raw("ROUND((ROUND((((od.price) * od.qty) - od.discount),2)  - ROUND((IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty),2)), 2) AS gross_profit"),
    //             DB::raw("ROUND(( 
    //                 (
    //                     ROUND((ROUND(((od.price) * od.qty - od.discount),2)  - ROUND((IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty),2)), 2)
    //                     / 
    //                     ROUND(
    //                         ((od.price * od.qty) - od.discount), 2)
    //                 ) * 100), 2
    //             ) AS profit_margin")
    //         ]);
            
    //     } elseif ($reportType === 'category') {
    //           $query->select([
    //                 DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id')) as category_id"),
    //                 DB::raw("SUM(od.qty) as total_qty"),
    //                 DB::raw("ROUND(SUM(od.price * od.qty), 2) as gross_value"),
    //                 DB::raw("ROUND(SUM(od.discount), 2) as discount"),
    //                 // DB::raw("ROUND(SUM(od.coupon_discount), 2) as coupon_discount"),
    //                 DB::raw("ROUND(SUM((od.price * od.qty) - od.discount), 2) as net_price"),
    //                 // DB::raw("ROUND(SUM(od.tax), 2) as tax_value"),
    //                 DB::raw("ROUND(SUM((((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 )), 2) as tax_value"),
    //                 // DB::raw("ROUND(SUM(((od.price * od.qty) - od.discount - od.coupon_discount + od.tax)), 2) as price_with_tax"),
    //                 DB::raw("ROUND(SUM(((od.price * od.qty) - od.discount + (((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 ))), 2) as price_with_tax"),
    //                 DB::raw("ROUND(SUM(IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty), 2) as total_cost"),
    //                 DB::raw("
    //                     ROUND(SUM(
    //                         ((od.price * od.qty) 
    //                         - od.discount 
    //                         - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty))
    //                     ), 2) AS profit
    //                 "),
    //                 DB::raw("
    //                     ROUND(
    //                         ( SUM((od.price * od.qty) - od.discount - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty)) )
    //                         / NULLIF(SUM((od.price * od.qty) - od.discount), 0) * 100
    //                     , 2) AS gross_profit
    //                 "),
    //             ])
    //             ->groupBy(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id'))"));
    //     }

    //     if ($search) {
    //         $query->where(function ($q) use ($search) {
    //             $q->where('o.id', 'like', "%$search%")
    //                 ->orWhere(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.name'))"), 'like', "%$search%")
    //                 ->orWhere(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.code'))"), 'like', "%$search%");
    //         });
    //     }

    //     if ($from) {
    //         $query->whereDate('o.created_at', '>=', $from);
    //     }

    //     if ($to) {
    //         $query->whereDate('o.created_at', '<=', $to);
    //     }

    //     $results = $query->orderByDesc('o.id')->get();

    //     foreach ($results as $row) {
    //         $row->category_name = $categories[$row->category_id] ?? 'Unknown';
    //     }

    //     // Transform data
    //     $data = [];
    //     if ($reportType === 'product') {
    //     foreach ($results as $item) {
    //         $data[] = [
    //             'Order ID' => $item->order_id,
    //             'SKU Code' => $item->sku_code,
    //             'Product Name' => $item->product_name,
    //             'Category' => $item->category_name,
    //             'Qty' => $item->qty ?? 0,
    //             'Sale Price' => $item->sale_price ?? 0,
    //             'Product Discount' => $item->discount ?? 0,
    //             // 'Coupon Discount' => $item->coupon_discount ?? 0,
    //             'Net Sale Price' => $item->net_price ?? 0,
    //             'Tax Value' => $item->tax_value ?? 0,
    //             'Price With Tax' => $item->price_with_tax ?? 0,
    //             'Net Cost' => $item->total_cost ?? 0,
    //             'Gross Profit' => number_format($item->gross_profit ?? 0, 2),
    //             'Profit Margin %' => number_format($item->profit_margin ?? 0, 2),
    //         ];
    //     }
    // } else {
    //     foreach ($results as $item) {
    //         $data[] = [
    //             'Category' => $item->category_name,
    //             'Qty' => $item->total_qty ?? 0,
    //             'Gross Sales' => $item->gross_value ?? 0,
    //             'Product Discount' => $item->discount ?? 0,
    //             // 'Coupon Discount' => $item->coupon_discount ?? 0,
    //             'Net Sales' => $item->net_price ?? 0,
    //             'Tax Value' => $item->tax_value ?? 0,
    //             'Sales With Tax' => $item->price_with_tax ?? 0,
    //             'Cost Value' => $item->total_cost ?? 0,
    //             'Profit' => number_format($item->profit ?? 0, 2),
    //             'Profit Margin %' => number_format($item->gross_profit ?? 0, 2),
    //         ];
    //     }
    // }


    //     $headers = [];
    //     if ($reportType === 'product') {
    //         $headers = ['Order ID', 'SKU Code', 'Product Name', 'Category', 'Qty', 'Sale Price', 'Product Discount', 'Net Sale Price', 'Tax Value', 'Price With Tax', 'Net Cost', 'Gross Profit', 'Profit Margin %'];
    //     } else {
    //         $headers = [
    //             'Category',
    //             'Qty',
    //             'Gross Sales',
    //             'Product Discount',
    //             'Net Sales',
    //             'Tax Value',
    //             'Sales With Tax',
    //             'Cost Value',
    //             'Profit',
    //             'Profit Margin %'
    //         ];
    //     }

    //     return Excel::download(new ProfitMarginExport($data, $headers, ucfirst($reportType) . ' Report'), 'profit_margin_report.xlsx');


    // }
    
    public function profit_margin_report_export(Request $request)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $search = $request->input('search');
        $from = $request->input('from');
        $to = $request->input('to');
        $reportType = $request->input('report_type') ?? 'product';
    
        if (!$from || !$to) {
            Toastr::warning('Please select both From and To dates to export the report.');
            return back();
        }
    
        $categories = DB::table('categories')->pluck('name', 'id')->toArray();
    
        $query = DB::table('order_details as od')
            ->join('orders as o', 'od.order_id', '=', 'o.id')
            ->join('branches as br', 'o.branch_id', '=', 'br.id')
            ->whereNotNull('od.product_details')
            ->where('od.refund_request', '!=', '4')
            ->whereNotIn('o.order_status', ['returned', 'canceled', 'failed']);
    
        $promptMembership = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1;
    
        if ($promptMembership) {
            $query->leftJoin('users as u', 'o.customer_id', '=', 'u.id')
                  ->leftJoin('villages as v', 'u.village_id', '=', 'v.id')
                  ->leftJoin('admins as g', 'g.village_id', '=', 'v.id');
        }
    
        if ($reportType === 'product') {
            $query->select([
                'br.name as BranchName',
                'o.id as order_id',
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.code')) as sku_code"),
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.name')) as product_name"),
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id')) as category_id"),
                'od.qty',
                DB::raw("ROUND((JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.unit_price'))),2) as sale_price"),
                DB::raw("ROUND((od.discount),2) as discount"),
                DB::raw("ROUND(((od.price) * od.qty - od.discount),2) as net_price"),
                DB::raw("ROUND((((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 ), 2) as tax_value"),
                DB::raw("ROUND(((((od.price) * od.qty) - od.discount)+ (((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 )), 2) as price_with_tax"),
                DB::raw("(IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty) as total_cost"),
                DB::raw("ROUND((ROUND((((od.price) * od.qty) - od.discount),2) - ROUND((IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty),2)), 2) AS gross_profit"),
                DB::raw("ROUND(((ROUND((((od.price) * od.qty) - od.discount),2) - ROUND((IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty),2)) / NULLIF(ROUND(((od.price) * od.qty - od.discount),2),0)) * 100, 2) AS profit_margin"),
            ]);
    
            if ($promptMembership) {
                $query->addSelect([
                    DB::raw("COALESCE(v.name, '-') as village_name"),
                    DB::raw("COALESCE(g.name, '-') as gramsaathi_name"),
                    DB::raw("CONCAT(COALESCE(u.f_name, ''), ' ', COALESCE(u.l_name, '')) as customer_name"),
                    'u.phone as customer_phone'
                ]);
            }
    
        } else {
            $query->select([
                'br.name as BranchName',
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id')) as category_id"),
                DB::raw("SUM(od.qty) as total_qty"),
                DB::raw("ROUND(SUM(od.price * od.qty), 2) as gross_value"),
                DB::raw("ROUND(SUM(od.discount), 2) as discount"),
                DB::raw("ROUND(SUM((od.price * od.qty) - od.discount), 2) as net_price"),
                DB::raw("ROUND(SUM((((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 )), 2) as tax_value"),
                DB::raw("ROUND(SUM(((od.price * od.qty) - od.discount + (((od.price * od.qty) - od.discount) * JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100 ))), 2) as price_with_tax"),
                DB::raw("ROUND(SUM(IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty), 2) as total_cost"),
                DB::raw("ROUND(SUM((od.price * od.qty) - od.discount - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty)), 2) as profit"),
                DB::raw("ROUND((SUM((od.price * od.qty) - od.discount - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty)) / NULLIF(SUM((od.price * od.qty) - od.discount), 0)) * 100, 2) as gross_profit"),
            ])
            ->groupBy(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id'))"));
    
            if ($promptMembership) {
                $query->addSelect([
                    DB::raw("COALESCE(v.name, '-') as village_name"),
                    DB::raw("COALESCE(g.name, '-') as gramsaathi_name"),
                    DB::raw("CONCAT(COALESCE(u.f_name, ''), ' ', COALESCE(u.l_name, '')) as customer_name"),
                    'u.phone as customer_phone'
                ]);
            }
        }
    
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('o.id', 'like', "%$search%")
                  ->orWhere(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.name'))"), 'like', "%$search%")
                  ->orWhere(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.code'))"), 'like', "%$search%");
            });
        }
    
        $query->whereDate('o.created_at', '>=', $from)
              ->whereDate('o.created_at', '<=', $to);
    
        $results = $query->when($branch_id !== 'all', function ($q) use ($branch_id) {
            return $q->where('o.branch_id', $branch_id);
        })->orderByDesc('o.id')->get();
    
        foreach ($results as $row) {
            $row->category_name = $categories[$row->category_id] ?? 'Unknown';
        }
    
        $data = [];
    
        if ($reportType === 'product') {
            foreach ($results as $item) {
                $row = [
                    'Branch Name' => $item->BranchName,
                    'Order ID' => $item->order_id,
                    'SKU Code' => $item->sku_code,
                    'Product Name' => $item->product_name,
                    'Category' => $item->category_name,
                    'Qty' => $item->qty ?? 0,
                    'Sale Price' => $item->sale_price ?? 0,
                    'Product Discount' => $item->discount ?? 0,
                    'Net Sale Price' => $item->net_price ?? 0,
                    'Tax Value' => $item->tax_value ?? 0,
                    'Price With Tax' => $item->price_with_tax ?? 0,
                    'Net Cost' => $item->total_cost ?? 0,
                    'Gross Profit' => number_format($item->gross_profit ?? 0, 2),
                    'Profit Margin %' => number_format($item->profit_margin ?? 0, 2),
                ];
    
                if ($promptMembership) {
                    $row['Village'] = $item->village_name ?? '-';
                    $row['Gramsaathi'] = $item->gramsaathi_name ?? '-';
                    $row['Customer Name'] = $item->customer_name ?? '-';
                    $row['Customer Phone'] = $item->customer_phone ?? '-';
                }
    
                $data[] = $row;
            }
        } else {
            foreach ($results as $item) {
                $row = [
                    'Branch Name' => $item->BranchName,
                    'Category' => $item->category_name,
                    'Qty' => $item->total_qty ?? 0,
                    'Gross Sales' => $item->gross_value ?? 0,
                    'Product Discount' => $item->discount ?? 0,
                    'Net Sales' => $item->net_price ?? 0,
                    'Tax Value' => $item->tax_value ?? 0,
                    'Sales With Tax' => $item->price_with_tax ?? 0,
                    'Cost Value' => $item->total_cost ?? 0,
                    'Profit' => number_format($item->profit ?? 0, 2),
                    'Profit Margin %' => number_format($item->gross_profit ?? 0, 2),
                ];
    
                if ($promptMembership) {
                    $row['Village'] = $item->village_name ?? '-';
                    $row['Gramsaathi'] = $item->gramsaathi_name ?? '-';
                    $row['Customer Name'] = $item->customer_name ?? '-';
                    $row['Customer Phone'] = $item->customer_phone ?? '-';
                }
    
                $data[] = $row;
            }
        }
    
        $baseProductHeaders = ['Branch Name', 'Order ID', 'SKU Code', 'Product Name', 'Category', 'Qty', 'Sale Price', 'Product Discount', 'Net Sale Price', 'Tax Value', 'Price With Tax', 'Net Cost', 'Gross Profit', 'Profit Margin %'];
        $baseCategoryHeaders = ['Branch Name', 'Category', 'Qty', 'Gross Sales', 'Product Discount', 'Net Sales', 'Tax Value', 'Sales With Tax', 'Cost Value', 'Profit', 'Profit Margin %'];
        $promptHeaders = ['Village', 'Gramsaathi', 'Customer Name', 'Customer Phone'];
    
        if ($reportType === 'product') {
            $headers = $promptMembership ? array_merge($baseProductHeaders, $promptHeaders) : $baseProductHeaders;
        } else {
            $headers = $promptMembership ? array_merge($baseCategoryHeaders, $promptHeaders) : $baseCategoryHeaders;
        }
    
        return Excel::download(
            new ProfitMarginExport($data, $headers, ucfirst($reportType) . ' Report'),
            'profit_margin_report.xlsx'
        );
    }


}
