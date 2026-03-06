<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\Order;
use App\Model\OrderDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PickerReportController extends Controller
{
    /**
     * New Picker Report (Main Controller Method)
     */
    public function new_picker_report(Request $request)
    {
        $picker_id = $request->input('picker_id');
        $from      = $request->input('from');
        $to        = $request->input('to');

        $branch_id = session()->get('admin_branch_id') ?? 1;

        // -------------------------
        // 1. FETCH ORDER LIST
        // -------------------------
        $order_data = $this->getOrders($picker_id, $from, $to, $branch_id);

        // -------------------------
        // 2. GET ORDER IDs FOR DETAILS
        // -------------------------
        $orders = $this->getOrderIds($picker_id, $from, $to, $branch_id);

        // -------------------------
        // 3. DETAILS TABLE
        // -------------------------
        $order_details = $this->getOrderDetails($orders, $request);

        // -------------------------
        // 4. CALCULATE TOTAL SOLD + QTY
        // -------------------------
        [$total_sold, $total_qty] = $this->calculateTotals($orders);

        return view('admin-views.report.new-picker-report', compact(
            'picker_id',
            'from',
            'to',
            'order_data',
            'orders',
            'order_details',
            'total_sold',
            'total_qty'
        ));
    }


    /**
     * ----------------------------------------------
     *  PRIVATE FUNCTIONS FOR CLEANER CONTROLLER
     * ----------------------------------------------
     */

    /**
     * Fetch orders matching picker/date filter
     */
    private function getOrders($picker_id, $from, $to, $branch_id)
    {
        $query = Order::select([
                'orders.*',
                DB::raw('TIMESTAMPDIFF(MINUTE, picking_date, picking_completed_date) AS completed_in'),
            ])
            ->whereNotNull('picker_man_id')
            ->whereNotNull('picking_completed_date')
            ->whereNotNull('picking_date')
            ->where('order_type', 'default_type')
            ->where('seller_is', 'admin');

        if ($picker_id && $picker_id !== 'all') {
            $query->where('picker_man_id', $picker_id);
        }

        if ($branch_id !== 'all') {
            $query->where('branch_id', $branch_id);
        }

        if ($from && $to) {
            $query->whereBetween(DB::raw('DATE(picking_completed_date)'), [$from, $to]);
        }

        return $query->latest()->paginate(Helpers::pagination_limit());
    }


    /**
     * Fetch array of Order IDs (used for details & totals)
     */
    private function getOrderIds($picker_id, $from, $to, $branch_id)
    {
        $query = Order::whereNotNull('picker_man_id')
            ->whereNotNull('picking_completed_date')
            ->whereNotNull('picking_date')
            ->where('order_type', 'default_type')
            ->where('seller_is', 'admin');

        if ($picker_id && $picker_id !== 'all') {
            $query->where('picker_man_id', $picker_id);
        }

        if ($branch_id !== 'all') {
            $query->where('branch_id', $branch_id);
        }

        if ($from && $to) {
            $query->whereBetween(DB::raw('DATE(picking_completed_date)'), [$from, $to]);
        }

        return $query->pluck('id')->toArray();
    }


    /**
     * Fetch paginated order details
     */
    private function getOrderDetails($orders, Request $request)
    {
        if (empty($orders)) {
            return collect([]);
        }

        $query_param = [
            'start_date' => $request->from,
            'end_date'   => $request->to
        ];

        return OrderDetail::withCount('order')
            ->whereIn('order_id', $orders)
            ->whereNull('parent_code')
            ->paginate(Helpers::pagination_limit())
            ->appends($query_param);
    }


    /**
     * Calculate TOTAL SOLD & TOTAL QTY
     */
    private function calculateTotals($orders)
    {
        $total_sold = 0;
        $total_qty  = 0;

        if (empty($orders)) {
            return [0, 0];
        }

        foreach (OrderDetail::whereIn('order_id', $orders)->get() as $detail) {

            $price = ($detail->price - $detail->discount + $detail->tax);
            $total_sold += ($price * $detail->qty);
            $total_qty  += $detail->qty;
        }

        return [$total_sold, $total_qty];
    }
}
