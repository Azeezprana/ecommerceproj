<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Rap2hpoutre\FastExcel\FastExcel;
use Brian2694\Toastr\Facades\Toastr;

class AdminCollectCashReportController extends Controller
{
    /**
     * -------------------------------------------------------------------------
     *  ADMIN CASH COLLECTION REPORT VIEW (WITH BRANCH FILTER)
     * -------------------------------------------------------------------------
     */
    public function index(Request $request)
    {
        try {
            $delivery_man_id = $request->input('delivery_man_id');
            $from            = $request->input('from');
            $to              = $request->input('to');
            $branch_id       = session()->get('admin_branch_id') ?? 'all';

            $query_param = ['start_date' => $from, 'end_date' => $to];

            // Base Query (branch filter included)
            $baseQuery = $this->buildBaseQuery($delivery_man_id, $from, $to, $branch_id);

            // Paginated report data
            $order_data = (clone $baseQuery)
                ->select(
                    'ot.order_id',
                    'u.f_name as customer_first_name',
                    'u.l_name as customer_last_name',
                    'u.phone as mobile',
                    'u.email',
                    'u.country_code',
                    DB::raw('(ot.order_amount + ot.tax) as order_amount'),
                    'dm.f_name as delivery_man_first_name',
                    'dm.l_name as delivery_man_last_name',
                    'o.payment_status',
                    'ot.payment_method',
                    'ot.received_by',
                    'ot.delivered_by',
                    'ot.delivery_charge',
                    'ot.created_at'
                )
                ->orderBy('ot.created_at', 'desc')
                ->paginate(Helpers::pagination_limit())
                ->appends($query_param);

            // Summary values
            $orderAmountSum = (clone $baseQuery)->sum(DB::raw('ot.order_amount + ot.tax'));
            $ordercount     = (clone $baseQuery)->count('ot.order_id');

            return view(
                'admin-views.report.admin-collect-cash-report',
                compact('delivery_man_id', 'from', 'to', 'order_data', 'orderAmountSum', 'ordercount')
            );

        } catch (\Exception $ex) {
            Toastr::warning('Something went wrong while fetching the report.');
            return back();
        }
    }



    /**
     * -------------------------------------------------------------------------
     * EXPORT (BRANCH FILTER INCLUDED)
     * -------------------------------------------------------------------------
     */
    public function export(Request $request)
    {
        try {
            $delivery_man_id = $request->input('delivery_man_id');
            $from            = $request->input('from');
            $to              = $request->input('to');
            $branch_id       = session()->get('admin_branch_id') ?? 'all';

            // Base query
            $baseQuery = $this->buildBaseQuery($delivery_man_id, $from, $to, $branch_id);

            // Fetch data
            $order_data = $baseQuery
                ->select(
                    'ot.order_id',
                    DB::raw('(ot.order_amount + ot.tax) as order_amount'),
                    'ot.delivery_charge',
                    'dm.f_name as delivery_man_first_name',
                    'dm.l_name as delivery_man_last_name',
                    'o.payment_status',
                    'ot.payment_method',
                    'ot.received_by',
                    'u.f_name as customer_first_name',
                    'u.l_name as customer_last_name',
                    'u.phone as mobile',
                    'ot.created_at'
                )
                ->orderBy('ot.created_at', 'desc')
                ->get();

            if ($order_data->isEmpty()) {
                Toastr::warning('No data available to export.');
                return back();
            }

            // Convert rows for Excel
            $storage = $order_data->map(function ($item) {
                return [
                    'Order ID'             => $item->order_id,
                    'Date'                 => date('d M Y H:i:s', strtotime($item->created_at)),
                    'Order Amount'         => Helpers::set_symbol($item->order_amount),
                    'Delivery Person Name' => trim($item->delivery_man_first_name . ' ' . $item->delivery_man_last_name),
                    'Payment Method'       => ucfirst($item->payment_method),
                    'Payment Status'       => ucfirst($item->payment_status),
                    'Customer Name'        => trim($item->customer_first_name . ' ' . $item->customer_last_name),
                    'Mobile Number'        => $item->mobile,
                    'Received By'          => strtoupper($item->received_by),
                    'Delivery Charge'      => Helpers::set_symbol($item->delivery_charge),
                ];
            });

            $filename = 'Admin_Collect_Cash_Report_' . date('Ymd_His') . '.xlsx';
            return (new FastExcel($storage))->download($filename);

        } catch (\Exception $ex) {
            Toastr::warning('Export failed. Please try again.');
            return back();
        }
    }



    /**
     * -------------------------------------------------------------------------
     * PRIVATE: Build Base Query (WITH BRANCH_ID FILTER)
     * -------------------------------------------------------------------------
     */
    private function buildBaseQuery($delivery_man_id, $from, $to, $branch_id)
    {
        return DB::table('orders as o')
            ->join('order_transactions as ot', 'o.id', '=', 'ot.order_id')
            ->join('users as u', 'u.id', '=', 'ot.customer_id')
            ->join('delivery_men as dm', 'dm.id', '=', 'o.delivery_man_id')
            ->where([
                ['ot.received_by', '=', 'admin'],
                ['ot.payment_method', '=', 'cash_on_delivery'],
                ['ot.status', '=', 'disburse'],
                ['o.payment_status', '=', 'paid'],
            ])

            // ⭐ Branch filter
            ->when($branch_id !== 'all', function ($q) use ($branch_id) {
                $q->where('o.branch_id', $branch_id);
            })

            // Date filter
            ->when($from && $to, function ($query) use ($from, $to) {
                $query->whereBetween(DB::raw('DATE(ot.created_at)'), [$from, $to]);
            })

            // Delivery man filter
            ->when($delivery_man_id && $delivery_man_id !== 'all', function ($query) use ($delivery_man_id) {
                $query->where('o.delivery_man_id', $delivery_man_id);
            });
    }
}
