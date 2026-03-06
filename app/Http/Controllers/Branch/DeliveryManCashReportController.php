<?php

namespace App\Http\Controllers\Branch;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Rap2hpoutre\FastExcel\FastExcel;
use Brian2694\Toastr\Facades\Toastr;

class DeliveryManCashReportController extends Controller
{
    /**
     * Show paginated view of delivery-man cash collection report
     *
     * Matches view variable names: delivery_man_id, from, to, order_data, orderAmountSum, ordercount
     */
    public function index(Request $request)
    {
        try {
            // Keep snake_case var names for compatibility with existing Blade
            $delivery_man_id = $request->input('delivery_man_id');
            $from = $request->input('from');
            $to = $request->input('to');

            $query_param = ['start_date' => $from, 'end_date' => $to];

            // Build base query
            $baseQuery = $this->buildBaseQuery($delivery_man_id, $from, $to);

            // Paginated dataset (same columns your view previously used)
            $order_data = (clone $baseQuery)
                ->select(
                    'ot.seller_id',
                    'ot.order_id',
                    'u.f_name as customer_first_name',
                    'u.l_name as customer_last_name',
                    'u.phone as mobile',
                    'u.email',
                    'u.country_code',
                    DB::raw('(ot.order_amount + ot.tax) as order_amount'),
                    'ot.seller_is',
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

            // Totals / Summaries used in your Blade
            $orderAmountSum = (clone $baseQuery)->sum(DB::raw('ot.order_amount + ot.tax'));
            $ordercount = (clone $baseQuery)->count('ot.order_id');

            return view('branch-views.report.delivery-man-collect-cash-report', compact(
                'delivery_man_id', 'from', 'to', 'order_data', 'orderAmountSum', 'ordercount'
            ));
        } catch (\Exception $ex) {
            Toastr::warning('Something went wrong while fetching data.');
            return back();
        }
    }

    /**
     * Export report to Excel (keeps API same)
     */
    public function export(Request $request)
    {
        try {
            $delivery_man_id = $request->input('delivery_man_id');
            $from = $request->input('from');
            $to = $request->input('to');

            $baseQuery = $this->buildBaseQuery($delivery_man_id, $from, $to);

            $order_data = $baseQuery->select(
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
                Toastr::warning('No data available for export.');
                return back();
            }

            $storage = $order_data->map(function ($item) {
                return [
                    'Order Id' => $item->order_id,
                    'Date' => date('d M Y H:i:s', strtotime($item->created_at)),
                    'Order Amount' => Helpers::set_symbol($item->order_amount),
                    'Delivery Person Name' => trim($item->delivery_man_first_name . ' ' . $item->delivery_man_last_name),
                    'Payment Method' => ucfirst($item->payment_method),
                    'Payment Status' => ucfirst($item->payment_status),
                    'Customer Name' => trim($item->customer_first_name . ' ' . $item->customer_last_name),
                    'Mobile Number' => $item->mobile,
                    'Order Received By' => strtoupper($item->received_by),
                    'Delivery Charge' => Helpers::set_symbol($item->delivery_charge),
                ];
            });

            $filename = 'DeliveryMan_Collect_Cash_Report_' . date('Ymd_His') . '.xlsx';
            return (new FastExcel($storage))->download($filename);

        } catch (\Exception $ex) {
            Toastr::warning('Export failed. Please try again.');
            return back();
        }
    }

    /**
     * Private: build base query used by view & export
     */
    private function buildBaseQuery($delivery_man_id, $from, $to)
    {
        return DB::table('orders as o')
            ->join('order_transactions as ot', 'o.id', '=', 'ot.order_id')
            ->join('users as u', 'u.id', '=', 'ot.customer_id')
            ->join('delivery_men as dm', 'dm.id', '=', 'o.delivery_man_id')
            ->where([
                ['ot.received_by', '=', 'delivery man'],
                ['ot.payment_method', '=', 'cash_on_delivery'],
                ['ot.status', '=', 'disburse'],
                ['o.payment_status', '=', 'paid']
            ])
            ->when($from && $to, function ($query) use ($from, $to) {
                $query->whereBetween(DB::raw('DATE(ot.created_at)'), [$from, $to]);
            })
            ->when($delivery_man_id && $delivery_man_id !== 'all', function ($query) use ($delivery_man_id) {
                $query->where('o.delivery_man_id', $delivery_man_id);
            });
    }
}
