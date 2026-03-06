<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use Brian2694\Toastr\Facades\Toastr;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Rap2hpoutre\FastExcel\FastExcel;

class OrderPerformanceReportController extends Controller
{
    /**
     * MAIN REPORT VIEW
     */
    public function order_performance_report(Request $request)
    {
        $from = $request->input('from');
        $to = $request->input('to');
        $order_data = null;
    
        if (
            ($request->isMethod('post') && $from && $to) ||
            ($request->isMethod('get') && $from && $to)
        )  {
            $request->validate([
                'from' => 'required|date',
                'to' => 'required|date',
            ]);
    
            $start = Carbon::parse($from);
            $end = Carbon::parse($to);
    
            if ($start->gt($end) || $end->gt(Carbon::now()) || $start->diffInMonths($end) > 3) {
                Toastr::error(translate('Invalid date range (past dates only, max 3 months).'));
                return back();
            }
    
            $branch_id = session()->get('admin_branch_id') ?? 1;
    
            $order_data = DB::table('orders as o')
                ->join('branches as br', 'br.id', '=', 'o.branch_id')
                ->leftJoin('users as u', 'o.customer_id', '=', 'u.id')
                ->leftJoin('order_details as od', 'o.id', '=', 'od.order_id')
                ->leftJoin('picker_men as p', 'o.picker_man_id', '=', 'p.id')
                ->leftJoin('delivery_men as d', 'o.delivery_man_id', '=', 'd.id')
                ->select([
                    'br.name as BranchName',
                    'o.id as order_id',
                    DB::raw("CONCAT(u.f_name, ' ', u.l_name) as customer_name"),
                    'u.phone as customer_phone',
                    'o.created_at as order_date',
                    'o.order_type as order_type',
                    'o.delivery_date as delivery_date',
                    // DB::raw("ROUND(od.price, 2) as sale_price"),
                    DB::raw("ROUND(SUM(od.discount), 2) as discount"),
                    // DB::raw("ROUND(od.coupon_discount, 2) as coupon"),
                    DB::raw("ROUND(o.discount_amount, 2) as coupon"),
                    DB::raw("ROUND(SUM(od.tax), 2) as tax"),
                    // DB::raw("ROUND(SUM((od.price * od.qty) - od.discount - od.coupon_discount + od.tax), 2) as total_amount"),
                    DB::raw("ROUND(o.order_amount, 2) as total_amount"),
                    'o.platform_charges',
                    'o.payment_method as payment_mode',
                    'o.payment_status as payment_status',
                    'o.order_status as order_status',
                    'o.shipping_delivery_type as shipping_delivery_type',
                    'o.self_or_others as self_or_others',
                    'o.time_slot_id as time_slot_id',
                    DB::raw("CONCAT(p.f_name, ' ', p.l_name) as picker_name"),
                    DB::raw("CONCAT(d.f_name, ' ', d.l_name) as delivery_man_name"),
                    'o.picking_date as picker_assigned_time',
                    'o.picking_completed_date as picking_completed_time',
                    'o.out_for_delivery_date as out_for_delivery_time',
                    DB::raw("COALESCE(o.delivery_started_date) as delivery_started_time"),
                    'o.delivery_completed_date as delivery_completed_time',
                    // DB::raw("TIMESTAMPDIFF(MINUTE, o.created_at, o.delivery_completed_date) as total_completion_time"),
                    // DB::raw("COALESCE(TIMESTAMPDIFF(MINUTE, COALESCE(o.delivery_started_date, o.out_for_delivery_date), o.delivery_completed_date), 0) as delay_minutes"),
                ])
                ->whereNotNull('o.order_status')
                ->when($from, function ($query) use ($from) {
                    $query->whereDate('o.created_at', '>=', $from);
                })
                ->when($to, function ($query) use ($to) {
                    $query->whereDate('o.created_at', '<=', $to);
                })
                ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                    $query->where('o.branch_id', $branch_id);
                })
                ->groupBy('o.id')
                ->orderByDesc('o.id')
                ->paginate(Helpers::pagination_limit());
    
            // Pass query parameters for pagination
            $order_data->appends(['from' => $from, 'to' => $to]);
        }
        $timeSlots = DB::table('time_slots')
            ->select('id', 'start_time', 'end_time')
            ->get()
            ->keyBy('id');

        return view('admin-views.report.order-performance-report', compact('from', 'to', 'order_data', 'timeSlots'));
    }
    
    
    public function order_performance_report_export(Request $request)
    {
        $from = $request->query('from');
        $to   = $request->query('to');
    
        if (!$from || !$to) {
            abort(400, 'Missing date parameters');
        }
    
        $start = Carbon::parse($from);
        $end   = Carbon::parse($to);
    
        if ($start->gt($end) || $end->gt(Carbon::now()) || $start->diffInMonths($end) > 3) {
            abort(400, 'Invalid date range. Range should be within 3 months.');
        }
    
        $branch_id = session()->get('admin_branch_id') ?? 1;
    
        $order_data = DB::table('orders as o')
            ->join('branches as br', 'br.id', '=', 'o.branch_id')
            ->leftJoin('users as u', 'o.customer_id', '=', 'u.id')
            ->leftJoin('order_details as od', 'o.id', '=', 'od.order_id')
            ->leftJoin('picker_men as p', 'o.picker_man_id', '=', 'p.id')
            ->leftJoin('delivery_men as d', 'o.delivery_man_id', '=', 'd.id')
            ->select([
                'br.name as BranchName',
                'o.id as order_id',
                DB::raw("CONCAT(u.f_name, ' ', u.l_name) as customer_name"),
                'u.phone as customer_phone',
                'o.created_at as order_date',
                'o.delivery_date as delivery_date',
                DB::raw("ROUND(SUM(od.discount), 2) as discount"),
                DB::raw("ROUND(o.discount_amount, 2) as coupon"),
                DB::raw("ROUND(SUM(od.tax), 2) as tax"),
                DB::raw("ROUND(o.order_amount, 2) as total_amount"),
                'o.platform_charges',
                'o.payment_method as payment_mode',
                'o.payment_status as payment_status',
                'o.order_status as order_status',
                'o.shipping_delivery_type as shipping_delivery_type',
                'o.self_or_others as self_or_others',
                'o.time_slot_id as time_slot_id',
                DB::raw("CONCAT(p.f_name, ' ', p.l_name) as picker_name"),
                DB::raw("CONCAT(d.f_name, ' ', d.l_name) as delivery_man_name"),
                'o.picking_date as picker_assigned_time',
                'o.picking_completed_date as picking_completed_time',
                'o.out_for_delivery_date as out_for_delivery_time',
                DB::raw("COALESCE(o.delivery_started_date) as delivery_started_time"),
                'o.delivery_completed_date as delivery_completed_time',
            ])
            ->whereNotNull('o.order_status')
            ->when($from, fn($q) => $q->whereDate('o.created_at', '>=', $from))
            ->when($to, fn($q) => $q->whereDate('o.created_at', '<=', $to))
            ->when($branch_id !== 'all', fn($q) => $q->where('o.branch_id', $branch_id))
            ->groupBy('o.id')
            ->orderByDesc('o.id')
            ->get();
    
        // Fetch all time slots
        $timeSlots = DB::table('time_slots')
            ->select('id', 'start_time', 'end_time')
            ->get()
            ->keyBy('id');
    
        $storage = [];
        $statusMap = [
            'pickingcompleted' => 'Picking Completed'
        ];
    
        foreach ($order_data as $detail) {
            $totalCompletion = '';
            $delayMinutes = '';
            $timeSlotText = '';
    
            try {
                // Get slot text
                if ($detail->time_slot_id && isset($timeSlots[$detail->time_slot_id])) {
                    $slot = $timeSlots[$detail->time_slot_id];
                    $timeSlotText = date('h:i A', strtotime($slot->start_time)) . ' - ' . date('h:i A', strtotime($slot->end_time));
                }
    
                if (!empty($detail->delivery_completed_time)) {
                    $endTime   = Carbon::parse($detail->delivery_completed_time);
                    $startTime = $detail->delivery_started_time ?? $detail->out_for_delivery_time;
    
                    if ($startTime) {
                        $startTime = Carbon::parse($startTime);
                        $totalCompletion = $startTime->diffInMinutes($endTime) . ' Min';
                    }
    
                    // Delay: use delivery_date + slot end
                    $timeSlot = $timeSlots[$detail->time_slot_id] ?? null;
                    if ($timeSlot && $detail->delivery_date) {
                        $slotEnd = Carbon::parse($detail->delivery_date . ' ' . $timeSlot->end_time);
                        $delayMinutes = $endTime->gt($slotEnd) ? $slotEnd->diffInMinutes($endTime) . ' Min' : 0;
                    }
                }
            } catch (\Exception $e) {
                $totalCompletion = '';
                $delayMinutes = '';
            }
    
            $storage[] = [
                'Branch Name'           => $detail->BranchName,
                'Order ID'              => $detail->order_id,
                'Customer Name'         => $detail->customer_name,
                'Customer Phone'        => $detail->customer_phone,
                'Order Date'            => $detail->order_date ? date('d M Y h:i A', strtotime($detail->order_date)) : '',
                'Order Type'            => $detail->shipping_delivery_type == 'self_pickup' 
                                            ? 'Self Pickup' 
                                            : ($detail->self_or_others == 'others' ? 'Pre Booking Order' : 'Delivery'),
                'Delivery Date'         => $detail->delivery_date ?? '',
                'Time Slot'             => $timeSlotText,
                'Product Discount'      => $detail->discount,
                'Coupon Discount'       => $detail->coupon,
                'Tax'                   => $detail->tax,
                'Order Amount'          => $detail->total_amount,
                'PLatform Charges'      => $detail->platform_charges,
                'Payment Mode'          => $detail->payment_mode,
                'Payment Status'        => ucfirst($detail->payment_status),
                'Order Status'          => $statusMap[$detail->order_status] ?? ucfirst($detail->order_status),
                'Picker Name'           => $detail->picker_name,
                'Delivery Man Name'     => $detail->delivery_man_name,
                'Picker Assigned Time'  => $detail->picker_assigned_time ? date('d M Y h:i A', strtotime($detail->picker_assigned_time)) : '',
                'Picking Completed Time'=> $detail->picking_completed_time ? date('d M Y h:i A', strtotime($detail->picking_completed_time)) : '',
                'Out for Delivery Time' => $detail->out_for_delivery_time ? date('d M Y h:i A', strtotime($detail->out_for_delivery_time)) : '',
                'Delivery Started Time' => $detail->delivery_started_time ? date('d M Y h:i A', strtotime($detail->delivery_started_time)) : '',
                'Delivery Completed Time'=> $detail->delivery_completed_time ? date('d M Y h:i A', strtotime($detail->delivery_completed_time)) : '',
                'Total Completion Time' => $totalCompletion,
                'Delay Minutes'         => $delayMinutes,
            ];
        }
    
        return (new FastExcel($storage))->download('OrderPerformanceReport_' . date('Ymd') . '.xlsx');
    }
}
