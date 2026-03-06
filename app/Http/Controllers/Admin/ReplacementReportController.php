<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\Branch;
use Brian2694\Toastr\Facades\Toastr;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Rap2hpoutre\FastExcel\FastExcel;

class ReplacementReportController extends Controller
{
    /**
     * -----------------------------------------------------------------------------
     *  VIEW: REPLACEMENT / REFUND REPORT
     * -----------------------------------------------------------------------------
     */
    public function index(Request $request)
    {
        try {
            $delivery_man_id = $request->delivery_man_id;
            $report_type     = $request->report_type;
            $from            = $request->from;
            $to              = $request->to;
            $branch_id       = session()->get('admin_branch_id') ?? 1;

            $order_data = collect(); // default empty

            // Run only when both dates selected
            if ($from && $to) {

                // Validate max 3 months
                $start = Carbon::parse($from);
                $end   = Carbon::parse($to);

                if ($start->diffInMonths($end) > 3) {
                    Toastr::warning('Date range cannot exceed 3 months');
                    return back()->withInput();
                }

                $query = DB::table('orders as o')
                    ->join('order_details as od', 'o.id', '=', 'od.order_id')
                    ->join('users as u', 'u.id', '=', 'o.customer_id')
                    ->leftJoin('delivery_men as dm', 'dm.id', '=', 'od.delivery_man_id')
                    ->select(
                        'od.seller_id',
                        'od.order_id',
                        'o.branch_id',
                        'u.f_name as customer_first_name',
                        'u.l_name as customer_last_name',
                        'u.phone as mobile',
                        'u.email',
                        'u.country_code',
                        'od.qty',
                        'od.refund_qty',
                        'od.price',
                        'od.tax_model',
                        'od.tax',
                        'od.discount',
                        'od.product_details',
                        'dm.f_name as delivery_man_first_name',
                        'dm.l_name as delivery_man_last_name',
                        'od.updated_at'
                    )
                    ->when($branch_id != 'all', fn($q) => $q->where('o.branch_id', $branch_id))
                    ->whereBetween(DB::raw('DATE(od.updated_at)'), [$from, $to]);

                // Report Type filters
                if ($report_type === 'all') {
                    $query->where(function ($q) {
                        $q->where('od.replaceable_or_exchangeable_status', 4)
                          ->orWhere('od.refund_request', 4);
                    });
                } elseif ($report_type === 'replacement') {
                    $query->where('od.replaceable_or_exchangeable_status', 4);
                } elseif ($report_type === 'refund') {
                    $query->where('od.refund_request', 4);
                }

                $order_data = $query
                    ->paginate(Helpers::pagination_limit())
                    ->appends([
                        'from' => $from,
                        'to' => $to,
                        'report_type' => $report_type
                    ]);
            }

            return view(
                'admin-views.report.replacement-report',
                compact('delivery_man_id', 'from', 'to', 'order_data', 'report_type')
            );

        } catch (\Exception $ex) {
            Toastr::warning('Something went wrong');
            return back();
        }
    }



    /**
     * -----------------------------------------------------------------------------
     *  EXPORT: REPLACEMENT / REFUND REPORT
     * -----------------------------------------------------------------------------
     */
    public function export(Request $request)
    {
        try {

            $delivery_man_id = $request->delivery_man_id;
            $report_type     = $request->report_type;
            $from            = $request->from;
            $to              = $request->to;
            $branch_id       = session()->get('admin_branch_id') ?? 1;

            $query = DB::table('orders as o')
                ->join('order_details as od', 'o.id', '=', 'od.order_id')
                ->join('users as u', 'u.id', '=', 'o.customer_id')
                ->leftJoin('delivery_men as dm', 'dm.id', '=', 'od.delivery_man_id')
                ->select(
                    'od.seller_id',
                    'od.order_id',
                    'o.branch_id',
                    'u.f_name as customer_first_name',
                    'u.l_name as customer_last_name',
                    'u.phone as mobile',
                    'u.email',
                    'u.country_code',
                    'od.qty',
                    'od.refund_qty',
                    'od.price',
                    'od.tax_model',
                    'od.tax',
                    'od.discount',
                    'od.product_details',
                    'dm.f_name as delivery_man_first_name',
                    'dm.l_name as delivery_man_last_name',
                    'od.updated_at'
                )
                ->when($branch_id != 'all', fn($q) => $q->where('o.branch_id', $branch_id))
                ->when($from && $to, fn($q) => $q->whereBetween(DB::raw('DATE(od.updated_at)'), [$from, $to]));

            // Report Type filter
            if ($report_type === 'all') {
                $query->where(function ($q) {
                    $q->where('od.replaceable_or_exchangeable_status', 4)
                      ->orWhere('od.refund_request', 4);
                });
            } elseif ($report_type === 'replacement') {
                $query->where('od.replaceable_or_exchangeable_status', 4);
            } elseif ($report_type === 'refund') {
                $query->where('od.refund_request', 4);
            }

            $order_data = $query->get();

            if ($order_data->isEmpty()) {
                Toastr::warning('No data found to export');
                return back();
            }

            $storage = [];

            foreach ($order_data as $item) {
                $product = json_decode($item->product_details, true);
                $tax_division = round($item->tax / $item->qty, 2);

                $storage[] = [
                    'Location'       => Branch::where('id', $item->branch_id)->value('name'),
                    'Date'           => date('d M Y H:i:s', strtotime($item->updated_at)),
                    'Order Id'       => $item->order_id,
                    'Product Code'   => $product['code'] ?? '',
                    'Product Desc'   => $product['name'] ?? '',
                    'Product Price'  => round($item->price + $tax_division - ($item->discount / $item->qty), 2),
                    'Quantity'       => $item->qty,
                    'Refund Qty'     => $item->refund_qty,
                    'CGST'           => $tax_division / 2,
                    'SGST'           => $tax_division / 2,
                    'Tax Value'      => $tax_division,
                    'Total Amount'   => round(($item->price * $item->qty) + $item->tax - $item->discount, 2),
                ];
            }

            // File name
            $filename =
                $report_type === 'refund'
                    ? 'refund_report.xlsx'
                    : ($report_type === 'replacement'
                        ? 'replacement_report.xlsx'
                        : 'refund_and_replacement_report.xlsx');

            return (new FastExcel($storage))->download($filename);

        } catch (\Exception $ex) {
            Toastr::warning('Export failed');
            return back();
        }
    }
}

