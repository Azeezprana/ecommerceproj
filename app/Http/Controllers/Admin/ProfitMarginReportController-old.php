<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Rap2hpoutre\FastExcel\FastExcel;
use Exception;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Collection;
use App\Exports\ProfitMarginExport;


class ProfitMarginReportController extends Controller
{

    public function profit_margin_report(Request $request)
    {
        try {
            $search = $request->input('search');
            $from = $request->input('from');
            $to = $request->input('to');
            $reportType = $request->input('report_type') ?? 'product'; // get the selected dropdown value

            // Fetch categories for both cases
            $categories = DB::table('categories')->pluck('name', 'id')->toArray();

            $query = DB::table('order_details as od')
                ->join('orders as o', 'od.order_id', '=', 'o.id')
                ->whereNotNull('od.product_details')
                ->where('od.refund_request','!=','4')
                ->whereNotIn('o.order_status', ['returned', 'canceled', 'failed']);
                

            // Conditional select based on report type
            if ($reportType === 'product') {
                $query->select([
                'o.id as order_id',
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.code')) as sku_code"),
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.name')) as product_name"),
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id')) as category_id"),
                'od.qty',
                // DB::raw("(od.price + (od.tax / od.qty)) as sale_price"),
                DB::raw("(od.price) as sale_price"),
                DB::raw("(od.discount + od.coupon_discount) as discount"),
                // DB::raw("((od.price + (od.tax / od.qty)) * od.qty - od.discount) as net_price"),
                DB::raw("ROUND(((od.price) * od.qty - od.discount - od.coupon_discount),2) as net_price"),
                
                // DB::raw("ROUND(((od.price + (od.tax / od.qty)) * od.qty - od.discount - od.coupon_discount) 
                // * (JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100), 2) as tax_value"),
                
                DB::raw("ROUND(od.tax, 2) as tax_value"),
                
                // DB::raw("ROUND((((od.price) * od.qty) - od.discount - od.coupon_discount) +
                //                      ((((od.price + (od.tax / od.qty)) * od.qty) - od.discount - od.coupon_discount) * 
                //                      (JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100)), 2) as price_with_tax"),
                
                DB::raw("ROUND((((od.price) * od.qty) - od.discount - od.coupon_discount)+od.tax, 2) as price_with_tax"),
                                     
                DB::raw("(IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty) as total_cost"),
                
                DB::raw("ROUND((((od.price * od.qty) - od.discount - od.coupon_discount + od.tax) - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty)), 2) AS gross_profit"),
                
                DB::raw("ROUND( 
                    (
                        ROUND(
                            ((od.price * od.qty) - od.discount - od.coupon_discount + od.tax) 
                            - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty), 
                        2)
                        / 
                        ROUND(
                            ((od.price * od.qty) - od.discount - od.coupon_discount), 
                        2)
                    ) * 100, 2
                ) AS profit_margin")


                // DB::raw("ROUND((
                //                         (
                //                             (
                //                                 (
                //                                     ((od.price + (od.tax / od.qty)) * od.qty) 
                //                                     - od.discount - od.coupon_discount
                //                                 ) + 
                //                                 (
                //                                     ((od.price + (od.tax / od.qty)) * od.qty - od.discount - od.coupon_discount) 
                //                                     * (JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100)
                //                                 )
                //                             ) - 
                //                             (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty)
                //                         )
                //                         /
                //                         (
                //                             ((od.price + (od.tax / od.qty)) * od.qty - od.discount- od.coupon_discount)
                //                         ) * 100 ), 2
                //                     ) as profit_margin"),

            ]);
            } 
            elseif ($reportType === 'category') {
               $query->select([
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id')) as category_id"),
                
                DB::raw("SUM(od.qty) as total_qty"),
                
                DB::raw("ROUND(SUM(od.price * od.qty),2) as gross_value"),
                
                DB::raw("ROUND(SUM(od.discount + od.coupon_discount),2) as discount"),
                
                DB::raw("ROUND(SUM(od.price * od.qty) - od.discount - od.coupon_discount),2) as net_price"),
                
                // DB::raw("ROUND(SUM(((od.price * od.qty) - od.discount - od.coupon_discount) *
                //               (JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100)),2) as tax_value"),
                
                DB::raw("ROUND(SUM(od.tax), 2) as tax_value"),

                // DB::raw("ROUND(SUM((((od.price + (od.tax / od.qty)) * od.qty) - od.discount - od.coupon_discount) +
                //                 ((((od.price + (od.tax / od.qty)) * od.qty) - od.discount - od.coupon_discount) *
                //                 (JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100))),2) as price_with_tax"),
                
                DB::raw("ROUND(SUM((((od.price) * od.qty) - od.discount - od.coupon_discount) + od.tax), 2) as price_with_tax"),
                                
                DB::raw("ROUND(SUM(IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty),2) as total_cost"),

                // DB::raw("ROUND(SUM(((((od.price + (od.tax / od.qty)) * od.qty) - od.discount - od.coupon_discount) +
                //                      ((((od.price + (od.tax / od.qty)) * od.qty) - od.discount - od.coupon_discount) *
                //                      (JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100))) -
                //                      (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty)),2) as profit"),

                DB::raw("ROUND(SUM((((od.price * od.qty) - od.discount - od.coupon_discount + od.tax) - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty))), 2) AS profit"),                                     


                 DB::raw("ROUND(SUM( 
                    (
                        ROUND(
                            ((od.price * od.qty) - od.discount - od.coupon_discount + od.tax) 
                            - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty), 
                        2)
                        / 
                        ROUND(
                            ((od.price * od.qty) - od.discount - od.coupon_discount), 
                        2)
                    ) * 100), 2
                ) AS gross_profit")

                // DB::raw("ROUND((SUM((
                //                             (
                //                                 (
                //                                     ((od.price + (od.tax / od.qty)) * od.qty) 
                //                                     - od.discount - od.coupon_discount
                //                                 ) + 
                //                                 (
                //                                     ((od.price + (od.tax / od.qty)) * od.qty - od.discount - od.coupon_discount) 
                //                                     * (JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100)
                //                                 )
                //                             ) - 
                //                             (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty)
                //                         )
                //                         /
                //                         (
                //                             ((od.price + (od.tax / od.qty)) * od.qty - od.discount- od.coupon_discount)
                //                         )) * 100 ),2) as gross_profit")
                                        
                                        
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
            $results = $query->orderByDesc('o.id')
                ->paginate(15)
                ->appends(['search' => $search, 'from' => $from, 'to' => $to, 'report_type' => $reportType]);

            // Attach category name
            foreach ($results as $row) {
                $row->category_name = $categories[$row->category_id] ?? 'Unknown';
            }

            return view('admin-views.report.profit-margin-report', compact('results', 'search', 'from', 'to', 'reportType'));

        } catch (\Exception $ex) {
            Toastr::warning('Something went wrong while generating the report.');
            return back();
        }
    }

    public function profit_margin_report_export(Request $request)
    {
        $search = $request->input('search');
        $from = $request->input('from') ?? date('Y-m-01');
        $to = $request->input('to') ?? date('Y-m-d');
        $reportType = $request->input('report_type') ?? 'product';

        // Fetch categories
        $categories = DB::table('categories')->pluck('name', 'id')->toArray();

        $query = DB::table('order_details as od')
            ->join('orders as o', 'od.order_id', '=', 'o.id')
            ->whereNotNull('od.product_details')
            ->where('od.refund_request','!=','4')
            ->whereNotIn('o.order_status', ['returned', 'canceled', 'failed']);
            

        if ($reportType === 'product') {
            $query->select([
                'o.id as order_id',
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.code')) as sku_code"),
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.name')) as product_name"),
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id')) as category_id"),
                'od.qty',
                // DB::raw("(od.price + (od.tax / od.qty)) as sale_price"),
                DB::raw("(od.price) as sale_price"),
                DB::raw("(od.discount + od.coupon_discount) as discount"),
                // DB::raw("((od.price + (od.tax / od.qty)) * od.qty - od.discount) as net_price"),
                DB::raw("ROUND(((od.price) * od.qty - od.discount - od.coupon_discount),2) as net_price"),
                
                // DB::raw("ROUND(((od.price + (od.tax / od.qty)) * od.qty - od.discount - od.coupon_discount) 
                // * (JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100), 2) as tax_value"),
                
                DB::raw("ROUND(od.tax, 2) as tax_value"),
                
                // DB::raw("ROUND((((od.price) * od.qty) - od.discount - od.coupon_discount) +
                //                      ((((od.price + (od.tax / od.qty)) * od.qty) - od.discount - od.coupon_discount) * 
                //                      (JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100)), 2) as price_with_tax"),
                
                DB::raw("ROUND((((od.price) * od.qty) - od.discount - od.coupon_discount)+od.tax, 2) as price_with_tax"),
                                     
                DB::raw("(IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty) as total_cost"),
                
                DB::raw("ROUND((((od.price * od.qty) - od.discount - od.coupon_discount + od.tax) - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty)), 2) AS gross_profit"),
                
                DB::raw("ROUND( 
                    (
                        ROUND(
                            ((od.price * od.qty) - od.discount - od.coupon_discount + od.tax) 
                            - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty), 
                        2)
                        / 
                        ROUND(
                            ((od.price * od.qty) - od.discount - od.coupon_discount), 
                        2)
                    ) * 100, 2
                ) AS profit_margin")


                // DB::raw("ROUND((
                //                         (
                //                             (
                //                                 (
                //                                     ((od.price + (od.tax / od.qty)) * od.qty) 
                //                                     - od.discount - od.coupon_discount
                //                                 ) + 
                //                                 (
                //                                     ((od.price + (od.tax / od.qty)) * od.qty - od.discount - od.coupon_discount) 
                //                                     * (JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100)
                //                                 )
                //                             ) - 
                //                             (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty)
                //                         )
                //                         /
                //                         (
                //                             ((od.price + (od.tax / od.qty)) * od.qty - od.discount- od.coupon_discount)
                //                         ) * 100 ), 2
                //                     ) as profit_margin"),

            ]);
        } elseif ($reportType === 'category') {
               $query->select([
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id')) as category_id"),
                
                DB::raw("SUM(od.qty) as total_qty"),
                
                DB::raw("ROUND(SUM(od.price * od.qty),2) as gross_value"),
                
                DB::raw("ROUND(SUM(od.discount + od.coupon_discount),2) as discount"),
                
                DB::raw("ROUND(SUM(od.price * od.qty) - od.discount - od.coupon_discount),2) as net_price"),
                
                // DB::raw("ROUND(SUM(((od.price * od.qty) - od.discount - od.coupon_discount) *
                //               (JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100)),2) as tax_value"),
                
                DB::raw("ROUND(SUM(od.tax), 2) as tax_value"),

                // DB::raw("ROUND(SUM((((od.price + (od.tax / od.qty)) * od.qty) - od.discount - od.coupon_discount) +
                //                 ((((od.price + (od.tax / od.qty)) * od.qty) - od.discount - od.coupon_discount) *
                //                 (JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100))),2) as price_with_tax"),
                
                DB::raw("ROUND(SUM((((od.price) * od.qty) - od.discount - od.coupon_discount) + od.tax), 2) as price_with_tax"),
                                
                DB::raw("ROUND(SUM(IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty),2) as total_cost"),

                // DB::raw("ROUND(SUM(((((od.price + (od.tax / od.qty)) * od.qty) - od.discount - od.coupon_discount) +
                //                      ((((od.price + (od.tax / od.qty)) * od.qty) - od.discount - od.coupon_discount) *
                //                      (JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100))) -
                //                      (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty)),2) as profit"),

                DB::raw("ROUND(SUM((((od.price * od.qty) - od.discount - od.coupon_discount + od.tax) - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty))), 2) AS profit"),                                     


                 DB::raw("ROUND(SUM( 
                    (
                        ROUND(
                            ((od.price * od.qty) - od.discount - od.coupon_discount + od.tax) 
                            - (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty), 
                        2)
                        / 
                        ROUND(
                            ((od.price * od.qty) - od.discount - od.coupon_discount), 
                        2)
                    ) * 100), 2
                ) AS gross_profit")

                // DB::raw("ROUND((SUM((
                //                             (
                //                                 (
                //                                     ((od.price + (od.tax / od.qty)) * od.qty) 
                //                                     - od.discount - od.coupon_discount
                //                                 ) + 
                //                                 (
                //                                     ((od.price + (od.tax / od.qty)) * od.qty - od.discount - od.coupon_discount) 
                //                                     * (JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.tax')) / 100)
                //                                 )
                //                             ) - 
                //                             (IFNULL(JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.purchase_price')), 0) * od.qty)
                //                         )
                //                         /
                //                         (
                //                             ((od.price + (od.tax / od.qty)) * od.qty - od.discount- od.coupon_discount)
                //                         )) * 100 ),2) as gross_profit")
            ])
                ->groupBy(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.category_id'))"));
        }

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

        $results = $query->orderByDesc('o.id')->get();

        foreach ($results as $row) {
            $row->category_name = $categories[$row->category_id] ?? 'Unknown';
        }

        // Transform data
        $data = [];
        if ($reportType === 'product') {
            foreach ($results as $item) {
                $data[] = [
                    'Order ID' => $item->order_id,
                    'SKU Code' => $item->sku_code,
                    'Product Name' => $item->product_name,
                    'Category' => $item->category_name,
                    'Qty' => $item->qty,
                    'Sale Price' => $item->sale_price,
                    'Discount' => $item->discount,
                    'Net Price' => $item->net_price,
                    'Tax Value' => $item->tax_value,
                    'Price With Tax' => $item->price_with_tax,
                    'Total Cost' => $item->total_cost,
                    'Gross Profit' => $item->gross_profit,
                    'Profit Margin %' => $item->profit_margin,
                ];
            }
        } else {
            foreach ($results as $item) {
                $data[] = [
                    'Category' => $item->category_name,
                    'Qty' => $item->total_qty,
                    'Gross Sales' => $item->gross_value,
                    'Discount' => $item->discount,
                    'Net Sales' => $item->net_price,
                    'Tax Value' => $item->tax_value,
                    'Sales With Tax' => $item->price_with_tax,
                    'Cost Value' => $item->total_cost,
                    'Profit' => $item->profit,
                    'Profit Margin %' => $item->gross_profit,
                ];
            }
        }

        $headers = [];
        if ($reportType === 'product') {
            $headers = ['Order ID', 'SKU Code', 'Product Name', 'Category', 'Qty', 'Sale Price', 'Discount', 'Net Price', 'Tax Value', 'Price With Tax', 'Total Cost', 'Gross Profit', 'Profit Margin %'];
        } else {
            $headers = [
                'Category',
                'Qty',
                'Gross Sales',
                'Discount',
                'Net Sales',
                'Tax Value',
                'Sales With Tax',
                'Cost Value',
                'Profit',
                'Profit Margin %'
            ];
        }

        return Excel::download(new ProfitMarginExport($data, $headers, ucfirst($reportType) . ' Report'), 'profit_margin_report.xlsx');


    }
}
