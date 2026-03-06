<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Brian2694\Toastr\Facades\Toastr;

class OffersAndDealsReportController extends Controller
{
    public function offers_and_deals_report(Request $request)
    {
        try {
            $from = $request->input('from');
            $to = $request->input('to');
            $reportType = $request->input('report_type');
            $reportSelection = $request->input('report_selection');
            $branch_id = session()->get('admin_branch_id') ?? 1;

            // Centralized date range
            $dateRange = [
                'from' => $from,
                'to'   => $to,
            ];

            // CENTRAL DISPATCHER
            $data = match ($reportType) {
                'happy_hours_deal'  => $this->happyHours($reportSelection, $branch_id, $dateRange),
                'order_value_promo' => $this->orderValuePromo($reportSelection, $branch_id, $dateRange),
                'coupons'           => $this->coupons($reportSelection, $branch_id, $dateRange),
                'flash_deals'       => $this->flashDeals($reportSelection, $branch_id, $dateRange),
                'featured_deal'     => $this->featuredDeals($reportSelection, $branch_id, $dateRange),
                default             => collect([]),
            };

            return view('admin-views.report.offers-and-deals-report', compact(
                'from', 'to', 'data', 'reportType', 'reportSelection'
            ));

        } catch (\Exception $ex) {
            Toastr::warning('Something went wrong while generating the report.');
            return back();
        }
    }

    // ============================================================
    // HELPER: Apply date + branch filter to any query
    // ============================================================
    private function applyFilters($query, $branch_id, $dateRange, $dateField = null)
    {
        if ($branch_id !== 'all') {
            $query->where('od.branch_id', $branch_id);
        }

        if (!empty($dateRange['from']) && !empty($dateRange['to']) && $dateField) {
            $query->whereDate($dateField, '>=', $dateRange['from'])
                  ->whereDate($dateField, '<=', $dateRange['to']);
        }

        return $query;
    }


    // ===================================================================
    // 1. HAPPY HOURS
    // ===================================================================
    private function happyHours($selection, $branch_id, $date)
    {
        $from = $date['from'] . ' 00:00:00';
        $to   = $date['to']   . ' 23:59:59';
        if ($selection === 'summary') {

            return DB::table('happy_hours as hh')
                ->join('happy_hours_products as hhp', 'hhp.happy_hour_id', '=', 'hh.id')
                ->join('products as pr', 'pr.id', '=', 'hhp.product_id')
                ->join('order_details as od', 'od.product_id', '=', 'pr.id')
                ->join('branches as br', 'br.id', '=', 'od.branch_id')
                ->where('od.delivery_status', '!=', 'canceled')

                // Match orders within the HH window
                // ->whereColumn('od.created_at', '>=', 'hh.start_time')
                // ->whereColumn('od.created_at', '<=', 'hh.end_time')
                ->whereBetween('od.created_at', [$from, $to])

                ->when($branch_id !== 'all', fn($q) => $q->where('od.branch_id', $branch_id))

                // ->whereDate('hh.start_time', '>=', $date['from'])
                // ->whereDate('hh.start_time', '<=', $date['to'])
                ->whereBetween('hh.start_time', [$from, $to])

                ->select(
                    'hh.id', 'hh.title', 'hh.start_time', 'hh.end_time',
                    'br.name as BranchName',
                    DB::raw('COUNT(DISTINCT od.order_id) as unique_orders_count'),
                    DB::raw('SUM((od.price + od.tax - od.discount) * od.qty) as sales_amount'),
                    DB::raw('ROUND(SUM((od.price + od.tax - od.discount) * od.qty) / NULLIF(COUNT(DISTINCT od.order_id),0), 2) as avg_order_value'),
                    DB::raw('GROUP_CONCAT(DISTINCT pr.name SEPARATOR ", ") as all_products'),
                    DB::raw('SUM(CASE WHEN od.max_order_status = 1 THEN od.qty ELSE 0 END) as regular_qty'),
                    DB::raw('SUM(CASE WHEN od.max_order_status = 0 THEN od.qty ELSE 0 END) as offer_qty')
                )
                ->groupBy('hh.id', 'hh.title', 'hh.start_time', 'hh.end_time', 'BranchName')
                ->orderBy('hh.start_time', 'asc')
                ->get();
        }

        // DETAIL
        return DB::table('order_details as od')
            ->join('products as pr', 'pr.id', '=', 'od.product_id')
            ->join('happy_hours_products as hhp', 'hhp.product_id', '=', 'pr.id')
            ->join('happy_hours as hh', 'hh.id', '=', 'hhp.happy_hour_id')
            ->join('branches as br', 'br.id', '=', 'od.branch_id')
            ->where('od.delivery_status', '!=', 'canceled')

            // ->whereColumn('od.created_at', '>=', 'hh.start_time')
            // ->whereColumn('od.created_at', '<=', 'hh.end_time')
            ->whereBetween('od.created_at', [$from, $to])

            ->when($branch_id !== 'all', fn($q) => $q->where('od.branch_id', $branch_id))

            // ->whereDate('hh.start_time', '>=', $date['from'])
            // ->whereDate('hh.start_time', '<=', $date['to'])
            ->whereBetween('hh.start_time', [$from, $to])

            ->select(
                'br.name as BranchName', 'hh.title', 'od.order_id',
                'hh.start_time', 'hh.end_time',
                'pr.name',
                'pr.unit_price', 'pr.tax',
                'hhp.discount_type', 'hhp.discount',
                DB::raw('
                    ROUND(
                        CASE 
                            WHEN hhp.discount_type = "percent" THEN ((pr.unit_price + pr.tax) * (1 - (hhp.discount / 100)))
                            ELSE ((pr.unit_price + pr.tax) - hhp.discount)
                        END, 2
                    ) AS after_discount_price
                '),
                DB::raw('SUM(CASE WHEN od.max_order_status = 1 THEN od.qty ELSE 0 END) as regular_qty'),
                DB::raw('SUM(CASE WHEN od.max_order_status = 0 THEN od.qty ELSE 0 END) as offer_qty')
            )
            ->groupBy(
                'hh.id', 'od.order_id', 'pr.id', 'hhp.id',
                'BranchName', 'hh.title', 'hh.start_time', 'hh.end_time'
            )
            ->orderBy('hh.start_time', 'asc')
            ->get();
    }


    // ===================================================================
    // 2. ORDER VALUE PROMO
    // ===================================================================
    private function orderValuePromo($selection, $branch_id, $date)
    {
        $from = $date['from'] . ' 00:00:00';
        $to   = $date['to']   . ' 23:59:59';
        if ($selection === 'summary') {
            return DB::table('orders as ord')
                ->join('order_details as od', 'od.order_id', '=', 'ord.id')
                ->join('products as pr', 'pr.id', '=', 'od.product_id')
                ->join('users as us', 'us.id', '=', 'ord.customer_id')
                ->join('order_value_promos as ovp', 'ovp.id', '=', 'ord.order_value_promo_id')
                ->join('branches as br', 'br.id', '=', 'od.branch_id')
                ->leftJoin('deleted_free_products as dfp', 'dfp.order_id', '=', 'od.order_id')

                ->when($branch_id !== 'all', fn($q) => $q->where('od.branch_id', $branch_id))

                // ->whereDate('ord.created_at', '>=', $date['from'])
                // ->whereDate('ord.created_at', '<=', $date['to'])
                ->whereBetween('ord.created_at', [$from, $to])

                ->selectRaw('
                    br.name as BranchName,
                    ord.id as order_id,
                    us.f_name, us.l_name,
                    us.prompt_membership_id,
                    ovp.start_time, ovp.end_time,
                    ord.order_amount,
                    ord.payment_method,
                    ord.order_status,
                    GROUP_CONCAT(DISTINCT pr.name SEPARATOR ", ") as product_names,
                    GROUP_CONCAT(
                        DISTINCT JSON_UNQUOTE(JSON_EXTRACT(dfp.product_details, "$.name"))
                        SEPARATOR ", "
                    ) as deleted_product_names,
                    GROUP_CONCAT(DISTINCT ovp.quantity SEPARATOR ", ") as promo_quantities
                ')
                ->groupBy(
                    'ord.id', 'us.f_name', 'us.l_name',
                    'us.prompt_membership_id',
                    'ovp.start_time', 'ovp.end_time',
                    'ord.order_amount', 'ord.payment_method', 'ord.order_status',
                    'BranchName'
                )
                ->paginate(Helpers::pagination_limit());
        }

        // DETAIL
        $data = DB::table('order_details as od')
            ->join('orders as ord', 'ord.id', '=', 'od.order_id')
            ->join('products as pr', 'pr.id', '=', 'od.product_id')
            ->join('users as us', 'us.id', '=', 'ord.customer_id')
            ->join('order_value_promos as ovp', 'ovp.id', '=', 'ord.order_value_promo_id')
            ->join('branches as br', 'br.id', '=', 'od.branch_id')

            ->when($branch_id !== 'all', fn($q) => $q->where('od.branch_id', $branch_id))

            // ->whereDate('ord.created_at', '>=', $date['from'])
            // ->whereDate('ord.created_at', '<=', $date['to'])
            ->whereBetween('ord.created_at', [$from, $to])

            ->select(
                'br.name as BranchName',
                'ord.id as order_id',
                'us.f_name', 'us.l_name',
                'us.prompt_membership_id',
                'ovp.start_time', 'ovp.end_time',
                'ord.order_amount',
                'ord.payment_method',
                'ord.order_status',
                'pr.name as product_name',
                'pr.unit_price', 'pr.tax', 'pr.discount',
                'ovp.*'
            )
            ->paginate(Helpers::pagination_limit());

        // Post processing
        $data->getCollection()->transform(function ($item) {
            $item->promo_product_names = DB::table('products')
                ->whereIn('id', json_decode($item->product_id ?? '[]'))
                ->pluck('name')
                ->toArray();

            $item->deleted_product_names = [];

            if (!empty($item->deleted_product_details)) {
                $details = json_decode($item->deleted_product_details, true);
                foreach ((array) $details as $d) {
                    if (!empty($d['name'])) {
                        $item->deleted_product_names[] = $d['name'];
                    }
                }
            }
            return $item;
        });

        return $data;
    }


    // ===================================================================
    // 3. COUPONS
    // ===================================================================
    private function coupons($selection, $branch_id, $date)
    {
        $from = $date['from'] . ' 00:00:00';
        $to   = $date['to']   . ' 23:59:59';

        if ($selection === 'summary') {
            return DB::table('coupons as cp')
                ->join('orders as od', 'od.coupon_code', '=', 'cp.code')
                ->join('branches as br', 'br.id', '=', 'od.branch_id')

                ->when($branch_id !== 'all', fn($q) => $q->where('od.branch_id', $branch_id))

                // ->whereDate('od.created_at', '>=', $date['from'])
                // ->whereDate('od.created_at', '<=', $date['to'])
                ->whereBetween('od.created_at', [$from, $to])

                ->select(
                    'br.name as BranchName',
                    'cp.code',
                    DB::raw('MAX(cp.id) as id'),
                    DB::raw('MAX(cp.title) as title'),
                    DB::raw('MAX(cp.coupon_type) as coupon_type'),
                    DB::raw('MAX(cp.discount) as discount'),
                    DB::raw('MAX(cp.discount_type) as discount_type'),
                    DB::raw('MAX(cp.min_purchase) as min_purchase'),
                    DB::raw('MAX(cp.start_date) as start_date'),
                    DB::raw('MAX(cp.expire_date) as expire_date'),
                    DB::raw('SUM(od.order_amount) as order_amount'),
                    DB::raw('COUNT(od.id) as order_count')
                )
                ->groupBy('cp.code', 'BranchName')
                ->get();
        }

        // DETAIL
        return DB::table('coupons as cp')
            ->join('orders as od', 'od.coupon_code', '=', 'cp.code')
            ->join('branches as br', 'br.id', '=', 'od.branch_id')
            ->join('users as ur', 'ur.id', '=', 'od.customer_id')

            ->when($branch_id !== 'all', fn($q) => $q->where('od.branch_id', $branch_id))

            // ->whereDate('od.created_at', '>=', $date['from'])
            // ->whereDate('od.created_at', '<=', $date['to'])
            ->whereBetween('od.created_at', [$from, $to])

            ->select(
                'br.name as BranchName',
                'cp.*',
                'od.id as order_id',
                'ur.f_name', 'ur.l_name',
                'ur.prompt_membership_id',
                'od.order_amount',
                'od.coupon_code'
            )
            ->get();
    }


    // ===================================================================
    // 4. FLASH DEALS
    // ===================================================================
    // private function flashDeals($selection, $branch_id, $date)
    // {
    //     if ($selection === 'summary') {
    //         return DB::table('flash_deals as fd')
    //             ->join('flash_deal_products as fdp', 'fdp.flash_deal_id', '=', 'fd.id')
    //             ->join('products as pd', 'pd.id', '=', 'fdp.product_id')
    //             ->join('order_details as od', 'od.product_id', '=', 'pd.id')
    //             ->join('orders as ods', 'ods.id', '=', 'od.order_id')
    //             ->join('branches as br', 'br.id', '=', 'od.branch_id')

    //             ->where('fd.deal_type', 'flash_deal')
    //             ->where('od.delivery_status', '!=', 'canceled')

    //             // ->whereColumn('ods.created_at', '>=', 'fd.start_date')
    //             // ->whereColumn('ods.created_at', '<=', 'fd.end_date')

    //             ->when($branch_id !== 'all', fn($q) => $q->where('od.branch_id', $branch_id))

    //             ->whereDate('fd.start_date', '>=', $date['from'])
    //             ->whereDate('fd.start_date', '<=', $date['to'])

    //             ->select(
    //                 'br.name as BranchName',
    //                 'fd.title as deal_name',
    //                 'pd.name as product_name',
    //                 'fd.start_date', 'fd.end_date',
    //                 DB::raw('COUNT(DISTINCT ods.id) as total_orders'),
    //                 DB::raw('SUM(CASE WHEN od.max_order_status = 1 THEN od.qty ELSE 0 END) as regular_qty'),
    //                 DB::raw('SUM(CASE WHEN od.max_order_status = 0 THEN od.qty ELSE 0 END) as offer_qty'),
    //                 DB::raw('SUM((od.price + od.tax) * od.qty) as total_sales'),
    //                 DB::raw('SUM(od.discount) as total_discount'),
    //                 DB::raw('SUM((od.price + od.tax - od.discount) * od.qty) as net_sales')
    //             )
    //             ->groupBy('fd.id', 'deal_name', 'product_name', 'fd.start_date', 'fd.end_date', 'BranchName')
    //             ->orderBy('fd.start_date', 'asc')
    //             ->get();
    //     }

    //     // DETAIL
    //     return DB::table('flash_deals as fd')
    //         ->join('flash_deal_products as fdp', 'fdp.flash_deal_id', '=', 'fd.id')
    //         ->join('products as pd', 'pd.id', '=', 'fdp.product_id')
    //         ->join('order_details as od', 'od.product_id', '=', 'pd.id')
    //         ->join('orders as ods', 'ods.id', '=', 'od.order_id')
    //         ->join('branches as br', 'br.id', '=', 'od.branch_id')

    //         ->where('fd.deal_type', 'flash_deal')
    //         ->where('od.delivery_status', '!=', 'canceled')

    //         // ->whereColumn('od.created_at', '>=', 'fd.start_date')
    //         // ->whereColumn('od.created_at', '<=', 'fd.end_date')

    //         ->when($branch_id !== 'all', fn($q) => $q->where('od.branch_id', $branch_id))

    //         ->whereDate('fd.start_date', '>=', $date['from'])
    //         ->whereDate('fd.start_date', '<=', $date['to'])

    //         ->select(
    //             'br.name as BranchName',
    //             'fd.title as deal_name',
    //             'pd.name as product_name',
    //             'fd.start_date', 'fd.end_date',
    //             'fdp.discount_type', 'fdp.discount',
    //             DB::raw('COUNT(DISTINCT od.order_id) as total_orders'),
    //             DB::raw('COUNT(DISTINCT ods.customer_id) as total_customers'),
    //             DB::raw('SUM((od.price + od.tax) * od.qty) as total_before_discount'),
    //             DB::raw('SUM(od.discount) as total_discount'),
    //             DB::raw('SUM((od.price + od.tax - od.discount) * od.qty) as total_after_discount'),
    //             DB::raw('SUM(CASE WHEN od.max_order_status = 1 THEN od.qty ELSE 0 END) as regular_qty'),
    //             DB::raw('SUM(CASE WHEN od.max_order_status = 0 THEN od.qty ELSE 0 END) as offer_qty')
    //         )
    //         ->groupBy(
    //             'fd.id', 'deal_name', 'product_name', 'fd.start_date', 'fd.end_date',
    //             'fdp.discount_type', 'fdp.discount', 'BranchName'
    //         )
    //         ->orderBy('fd.start_date', 'asc')
    //         ->get();
    // }
    private function flashDeals($selection, $branch_id, $date)
    {
        // Build common base query
        $baseQuery = DB::table('flash_deals as fd')
            ->join('flash_deal_products as fdp', 'fdp.flash_deal_id', '=', 'fd.id')
            ->join('products as pd', 'pd.id', '=', 'fdp.product_id')
            ->join('order_details as od', 'od.product_id', '=', 'pd.id')
            ->join('orders as ods', 'ods.id', '=', 'od.order_id')
            ->join('branches as br', 'br.id', '=', 'od.branch_id')
    
            ->where('fd.deal_type', 'flash_deal')
            ->where('od.delivery_status', '!=', 'canceled')
    
            ->whereBetween('ods.created_at', [
                $date['from'] . ' 00:00:00',
                $date['to'] . ' 23:59:59'
            ])
    
            ->whereRaw('ods.created_at BETWEEN fd.start_date AND fd.end_date')
    
            ->when($branch_id !== 'all', fn($q) => $q->where('od.branch_id', $branch_id))
    
            // Optional: keep your deal list filter by deal start date (ok)
            ->whereDate('fd.start_date', '>=', $date['from'])
            ->whereDate('fd.start_date', '<=', $date['to']);
    
        if ($selection === 'summary') {
            return (clone $baseQuery)
                ->select(
                    'br.name as BranchName',
                    'fd.title as deal_name',
                    'pd.name as product_name',
                    'fd.start_date', 'fd.end_date',
                    DB::raw('COUNT(DISTINCT ods.id) as total_orders'),
                    DB::raw('SUM(CASE WHEN od.max_order_status = 1 THEN od.qty ELSE 0 END) as regular_qty'),
                    DB::raw('SUM(CASE WHEN od.max_order_status = 0 THEN od.qty ELSE 0 END) as offer_qty'),
                    DB::raw('SUM((od.price + od.tax) * od.qty) as total_sales'),
                    DB::raw('SUM(od.discount) as total_discount'),
                    DB::raw('SUM((od.price + od.tax - od.discount) * od.qty) as net_sales')
                )
                ->groupBy('fd.id', 'deal_name', 'product_name', 'fd.start_date', 'fd.end_date', 'BranchName')
                ->orderBy('fd.start_date', 'asc')
                ->get();
        }
    
        // DETAIL
        return (clone $baseQuery)
            ->select(
                'br.name as BranchName',
                'fd.title as deal_name',
                'pd.name as product_name',
                'fd.start_date', 'fd.end_date',
                'fdp.discount_type', 'fdp.discount',
                DB::raw('COUNT(DISTINCT od.order_id) as total_orders'),
                DB::raw('COUNT(DISTINCT ods.customer_id) as total_customers'),
                DB::raw('SUM((od.price + od.tax) * od.qty) as total_before_discount'),
                DB::raw('SUM(od.discount) as total_discount'),
                DB::raw('SUM((od.price + od.tax - od.discount) * od.qty) as total_after_discount'),
                DB::raw('SUM(CASE WHEN od.max_order_status = 1 THEN od.qty ELSE 0 END) as regular_qty'),
                DB::raw('SUM(CASE WHEN od.max_order_status = 0 THEN od.qty ELSE 0 END) as offer_qty')
            )
            ->groupBy(
                'fd.id', 'deal_name', 'product_name', 'fd.start_date', 'fd.end_date',
                'fdp.discount_type', 'fdp.discount', 'BranchName'
            )
            ->orderBy('fd.start_date', 'asc')
            ->get();
    }




    // ===================================================================
    // 5. FEATURED DEAL
    // ===================================================================
    private function featuredDeals($selection, $branch_id, $date)
    {
        $from = $date['from'] . ' 00:00:00';
        $to   = $date['to']   . ' 23:59:59';
        if ($selection === 'summary') {
            return DB::table('flash_deals as fd')
                ->join('flash_deal_products as fdp', 'fdp.flash_deal_id', '=', 'fd.id')
                ->join('products as pd', 'pd.id', '=', 'fdp.product_id')
                ->join('order_details as od', 'od.product_id', '=', 'fdp.product_id')
                ->join('branches as br', 'br.id', '=', 'od.branch_id')

                ->where('fd.deal_type', 'feature_deal')

                ->when($branch_id !== 'all', fn($q) => $q->where('od.branch_id', $branch_id))

                // ->whereDate('fd.start_date', '>=', $date['from'])
                // ->whereDate('fd.start_date', '<=', $date['to'])
                ->whereBetween('fd.start_date', [$from, $to])

                ->select(
                    'br.name as BranchName',
                    'fd.title as deal_name',
                    'fd.start_date', 'fd.end_date',
                    'pd.name as product_name',
                    'fdp.discount', 'fdp.discount_type',
                    DB::raw('SUM(od.price + od.tax) as sales_amount'),
                    DB::raw('SUM((od.price + od.tax) - od.discount) as total_amount'),
                    DB::raw('SUM(od.discount) as total_discount'),
                    DB::raw('COUNT(DISTINCT od.order_id) as unique_orders_count'),
                    DB::raw('SUM(CASE WHEN od.max_order_status = 1 THEN od.qty ELSE 0 END) as regular_qty'),
                    DB::raw('SUM(CASE WHEN od.max_order_status = 0 THEN od.qty ELSE 0 END) as offer_qty')
                )
                ->groupBy(
                    'fd.id', 'deal_name', 'fd.start_date', 'fd.end_date',
                    'product_name', 'fdp.discount', 'fdp.discount_type', 'BranchName'
                )
                ->orderBy('fd.start_date')
                ->get();
        }

        // DETAIL
        return DB::table('flash_deals as fd')
            ->join('flash_deal_products as fdp', 'fdp.flash_deal_id', '=', 'fd.id')
            ->join('products as pd', 'pd.id', '=', 'fdp.product_id')
            ->join('order_details as od', 'od.product_id', '=', 'fdp.product_id')
            ->join('orders as ods', 'ods.id', '=', 'od.order_id')
            ->join('branches as br', 'br.id', '=', 'od.branch_id')
            ->join('users as ur', 'ur.id', '=', 'od.customer_id')

            ->where('fd.deal_type', 'feature_deal')

            ->when($branch_id !== 'all', fn($q) => $q->where('od.branch_id', $branch_id))

            // ->whereDate('fd.start_date', '>=', $date['from'])
            // ->whereDate('fd.start_date', '<=', $date['to'])
            ->whereBetween('fd.start_date', [$from, $to])

            ->select(
                'br.name as BranchName',
                'fd.title as deal_name',
                'ur.f_name', 'ur.l_name',
                'ur.prompt_membership_id',
                'fd.start_date', 'fd.end_date',
                'pd.name as product_name',
                'od.qty',
                DB::raw('SUM(od.price + od.tax) as sales_amount'),
                DB::raw('SUM(od.discount) as discount'),
                DB::raw('SUM((od.price*od.qty) + od.tax) as total_amount'),
                DB::raw('SUM(od.discount) as total_discount'),
                DB::raw('SUM(((od.price*od.qty) + od.tax) - od.discount) as net_amount'),
                DB::raw('SUM(CASE WHEN od.max_order_status = 1 THEN od.qty ELSE 0 END) as regular_qty'),
                DB::raw('SUM(CASE WHEN od.max_order_status = 0 THEN od.qty ELSE 0 END) as offer_qty'),
                'ods.payment_method'
            )
            ->groupBy(
                'fd.id', 'deal_name', 'fd.start_date', 'fd.end_date',
                'product_name', 'ur.f_name', 'ur.l_name','ur.prompt_membership_id', 'od.qty',
                'ods.payment_method', 'BranchName'
            )
            ->orderBy('fd.start_date')
            ->get();
    }
}
