<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\Order;
use App\Model\OrderDetail;
use App\User;
use App\Model\DeliveryMan;
use App\Model\Branch;
use App\Model\TimeSlot;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Rap2hpoutre\FastExcel\FastExcel;

class DeliveryManagerReportController extends Controller
{
    /**
     * --------------------------------------------------------------------------------
     *  MAIN REPORT VIEW
     * --------------------------------------------------------------------------------
     */
   
    public function new_delivery_manager_report(Request $request)
    {
        $branch_id       = session()->get('admin_branch_id') ?? 1;
        $delivery_man_id = $request->input('delivery_man_id', 'all');
        $from            = $request->input('from', date('Y-m-01'));
        $to              = $request->input('to', date('Y-m-d'));
    
        $query_param = compact('delivery_man_id', 'from', 'to');
    
        // Orders
        $order_data = Order::with('branch')
            ->when($delivery_man_id !== 'all', fn ($q) =>
                $q->where('delivery_man_id', $delivery_man_id)
            )
            ->when($branch_id !== 'all', fn ($q) =>
                $q->where('branch_id', $branch_id)
            )
            ->where('order_status', 'delivered')
            ->whereNotNull('out_for_delivery_date')
            ->whereNotNull('delivery_completed_date')
            ->whereBetween(\DB::raw('DATE(created_at)'), [$from, $to])
            ->latest()
            ->paginate(Helpers::pagination_limit())
            ->appends($query_param);
    
        $order_ids = $order_data->pluck('id');
        
        // ✅ TOTAL ITEM QTY
        $total_qty = OrderDetail::whereIn('order_id', $order_ids)->sum('qty');
        
        // ✅ TOTAL SOLD AMOUNT
        $total_sold = OrderDetail::whereIn('order_id', $order_ids)->get()->sum(function ($od) {
            return ($od->price * $od->qty) + ($od->tax ?? 0) - ($od->discount ?? 0);
        });
    
        // Order details
        $order_details_grouped = OrderDetail::whereIn('order_id', $order_ids)
            ->get()
            ->groupBy('order_id');
    
        // TRANSFORM DATA (FOR TABLE)
        $transformed_orders = $order_data->map(function ($order) use ($order_details_grouped) {
    
            $details     = $order_details_grouped[$order->id] ?? collect();
            $user        = User::find($order->customer_id);
            $deliveryMan = DeliveryMan::find($order->delivery_man_id);
            $slot        = TimeSlot::find($order->time_slot_id);
    
            $createdAt  = Carbon::parse($order->created_at);
            $outFor     = Carbon::parse($order->out_for_delivery_date);
            $completed  = Carbon::parse($order->delivery_completed_date);
    
            // Slot
            $slotDisplay = $slot
                ? Carbon::parse($slot->start_time)->format('h:i A') . ' - ' .
                  Carbon::parse($slot->end_time)->format('h:i A')
                : '';
    
            // Product data
            $codes = $details->map(fn ($d) =>
                json_decode($d->product_details, true)['code'] ?? ''
            )->filter()->implode(', ');
    
            $skuNames = $details->map(function ($d) {
                $p = json_decode($d->product_details, true);
                return ($p['name'] ?? '') . ($d->variant ? ' ('.$d->variant.')' : '');
            })->filter()->implode(', ');
    
            $quantities = $details->pluck('qty')->implode(', ');
    
            $salePrices = $details->map(fn ($d) =>
                Helpers::set_symbol(($d->price * $d->qty) + $d->tax - $d->discount)
            )->implode(', ');
    
            $totalPrice = $details->sum(fn ($d) =>
                ($d->price * $d->qty) + $d->tax - $d->discount
            );
    
            // Delay
            $delayMessage = 'The delivery was on time.';
            if ($completed->greaterThan($outFor)) {
                $delayMessage = 'Late by '.$outFor->diffInMinutes($completed).' min';
            }
    
            return [
                'order'                 => $order,
                'branch_name'           => optional($order->branch)->name ?? '',
                'createdAt'             => $createdAt,
                'orderType'             => ucfirst($order->shipping_delivery_type),
                'deliveryCompletedDate' => $completed,
                'outForDeliveryDate'    => $outFor,
                'slotDisplay'           => $slotDisplay,
                'codes'                 => $codes,
                'skuNames'              => $skuNames,
                'quantities'            => $quantities,
                'salePrices'            => $salePrices,
                'formattedTotalPrice'   => Helpers::set_symbol($totalPrice),
                'customerName'          => $user ? strtoupper($user->f_name.' '.$user->l_name) : '',
                'mobileNumber'          => $user->phone ?? '',
                'riderName'             => $deliveryMan
                                            ? strtoupper($deliveryMan->f_name.' '.$deliveryMan->l_name)
                                            : '3PL',
                'diffInMinutes'         => $outFor->diffInMinutes($completed),
                'delayMessage'          => $delayMessage,
            ];
        });
    
        return view(
            'admin-views.report.new-delivery-manager-report',
            compact('order_data', 'transformed_orders', 'delivery_man_id', 'from', 'to', 'total_qty', 'total_sold')
        );
    }



    /**
     * --------------------------------------------------------------------------------
     *  EXPORT TO EXCEL
     * --------------------------------------------------------------------------------
     */
    // public function export_new_delivery_manager_report(Request $request)
    // {
    //     $delivery_man_id = $request->input('delivery_man__id');
    //     $from            = $request->input('from');
    //     $to              = $request->input('to');

    //     $branch_id = session()->get('admin_branch_id') ?? 1;

    //     // Fetch ALL rows (not paginated)
    //     $order_data = $this->getOrders($delivery_man_id, $from, $to, $branch_id, export: true);

    //     $storage = [];

    //     foreach ($order_data as $item) {

    //         // $product_info = "";
    //         // foreach (OrderDetail::where('order_id', $item->id)->get() as $detail) {
    //         //     $product = json_decode($detail->product_details, true);
    //         //     $price = $detail->price - $detail->discount + $detail->tax;
    //         //     $total = $price * $detail->qty;

    //         //     $product_info .= "[ SkuCode: {$product['code']}, Name: {$product['name']}, Qty: {$detail->qty}, Price: {$detail->price}, Discount: {$detail->discount}, Tax: {$detail->tax}, Total: {$total} ], ";
    //         // }
            
    //         $product_info = "";

    //         foreach (OrderDetail::where('order_id', $item->id)->get() as $detail) {
            
    //             $product = json_decode($detail->product_details, true);
            
    //             if (!is_array($product)) {
    //                 continue; // or handle error/log
    //             }
            
    //             $price = $detail->price - $detail->discount + $detail->tax;
    //             $total = $price * $detail->qty;
            
    //             $product_info .= "[ 
    //                 SkuCode: {$product['code']}, 
    //                 Name: {$product['name']}, 
    //                 Qty: {$detail->qty}, 
    //                 Price: {$detail->price}, 
    //                 Discount: {$detail->discount}, 
    //                 Tax: {$detail->tax}, 
    //                 Total: {$total} 
    //             ], ";
    //         }

    //         $diff_in_minutes = Carbon::parse($item->out_for_delivery_date)
    //             ->diffInMinutes(Carbon::parse($item->delivery_completed_date));

    //         $customer = User::find($item->customer_id);
    //         $rider    = DeliveryMan::find($item->delivery_man_id);

    //         $storage[] = [
    //             'Bill Date'              => date('d M Y H:i:s', strtotime($item->created_at)),
    //             'Bill Type'              => 'ONLINE',
    //             'Bill No'                => $item->id,
    //             'Product Info'           => $product_info,
    //             'Delivery Charges'       => Helpers::set_symbol($item->shipping_cost),
    //             'Net Sales'              => Helpers::set_symbol($item->order_amount),
    //             'Platform Charges'       => Helpers::set_symbol($item->platform_charges),
    //             'Customer Name'          => $customer?->f_name . ' ' . $customer?->l_name,
    //             'Mobile Number'          => $customer?->phone,
    //             'Customer Type'          => 'APP',
    //             'Payment Mode'           => strtoupper($item->payment_method),
    //             'Amount Received'        => Helpers::set_symbol($item->order_amount),
    //             'Rider Name'             => $rider?->f_name . ' ' . $rider?->l_name,
    //             'Delivery Start Date'    => date('d M Y H:i:s', strtotime($item->out_for_delivery_date)),
    //             'Delivery Completed Date'=> date('d M Y H:i:s', strtotime($item->delivery_completed_date)),
    //             'Completed In'           => $diff_in_minutes . ' min',
    //         ];
    //     }

    //     return (new FastExcel($storage))->download('Delivery_Manager_Report.xlsx');
    // }
    
    public function export_new_delivery_manager_report(Request $request)
    {
        $branch_id       = session()->get('admin_branch_id') ?? 1;
        $delivery_man_id = $request->delivery_man_id ?? 'all';
        $from            = $request->from ?? date('Y-m-01');
        $to              = $request->to ?? date('Y-m-d');
    
        $orders = Order::with('branch')
            ->where('order_status', 'delivered')
            ->whereNotNull('delivery_completed_date')
            ->whereNotNull('out_for_delivery_date')
            ->where('order_type', 'default_type')
            ->where('seller_is', 'admin')
            ->when($delivery_man_id !== 'all', fn ($q) =>
                $q->where('delivery_man_id', $delivery_man_id)
            )
            ->when($branch_id !== 'all', fn ($q) =>
                $q->where('branch_id', $branch_id)
            )
            ->when($from && $to, fn ($q) =>
                $q->whereBetween(DB::raw('DATE(created_at)'), [$from, $to])
            )
            ->latest()
            ->get();
    
        $orderDetailsGrouped = OrderDetail::whereIn('order_id', $orders->pluck('id'))
            ->get()
            ->groupBy('order_id');
    
        $exportData = [];
    
        foreach ($orders as $order) {
            $exportData[] = $this->transformDeliveryOrder(
                $order,
                $orderDetailsGrouped[$order->id] ?? collect()
            );
        }
    
        return (new FastExcel($exportData))
            ->download('Delivery_Manager_Report.xlsx');
    }


    /**
     * --------------------------------------------------------------------------------
     * PRIVATE: Fetch Orders (Paginated or Export Full)
     * --------------------------------------------------------------------------------
     */
    private function getOrders($delivery_man_id, $from, $to, $branch_id, $export = false)
    {
        $query = Order::select([
                'orders.*',
                DB::raw('TIMESTAMPDIFF(MINUTE, out_for_delivery_date, delivery_completed_date) as completed_in')
            ])
            ->whereNotNull('delivery_man_id')
            ->where('order_status', 'delivered')
            ->whereNotNull('delivery_completed_date')
            ->whereNotNull('out_for_delivery_date')
            ->where('order_type', 'default_type')
            ->where('seller_is', 'admin');

        if ($delivery_man_id && $delivery_man_id !== 'all') {
            $query->where('delivery_man_id', $delivery_man_id);
        }

        if ($branch_id !== 'all') {
            $query->where('branch_id', $branch_id);
        }

        if ($from && $to) {
            $query->whereBetween(DB::raw('DATE(delivery_completed_date)'), [$from, $to]);
        }

        return $export
            ? $query->latest()->get()
            : $query->latest()->paginate(Helpers::pagination_limit());
    }


    /**
     * --------------------------------------------------------------------------------
     * PRIVATE: Get Order IDs
     * --------------------------------------------------------------------------------
     */
    private function getOrderIds($delivery_man_id, $from, $to, $branch_id)
    {
        $query = Order::whereNotNull('delivery_man_id')
            ->whereNotNull('delivery_completed_date')
            ->whereNotNull('out_for_delivery_date')
            ->where('order_type', 'default_type')
            ->where('order_status', 'delivered')
            ->where('seller_is', 'admin');

        if ($delivery_man_id && $delivery_man_id !== 'all') {
            $query->where('delivery_man_id', $delivery_man_id);
        }

        if ($branch_id !== 'all') {
            $query->where('branch_id', $branch_id);
        }

        if ($from && $to) {
            $query->whereBetween(DB::raw('DATE(delivery_completed_date)'), [$from, $to]);
        }

        return $query->pluck('id')->toArray();
    }


    /**
     * --------------------------------------------------------------------------------
     * PRIVATE: Order Details Table
     * --------------------------------------------------------------------------------
     */
    private function getOrderDetails($orders, Request $request)
    {
        if (empty($orders)) {
            return collect([]);
        }

        return OrderDetail::withCount('order')
            ->whereIn('order_id', $orders)
            ->whereNull('parent_code')
            ->paginate(Helpers::pagination_limit())
            ->appends([
                'start_date' => $request->from,
                'end_date'   => $request->to
            ]);
    }


    /**
     * --------------------------------------------------------------------------------
     * PRIVATE: Calculate Totals (Sold & Qty)
     * --------------------------------------------------------------------------------
     */
    private function calculateTotals($orders)
    {
        $total_sold = 0;
        $total_qty = 0;

        if (empty($orders)) return [0, 0];

        foreach (OrderDetail::whereIn('order_id', $orders)->get() as $detail) {
            $price = $detail->price - $detail->discount + $detail->tax;
            $total_sold += ($price * $detail->qty);
            $total_qty += $detail->qty;
        }

        return [$total_sold, $total_qty];
    }
    
    
    
    public function delivery_manager_report_v1(Request $request)
    {
        $query_param = [];
        $delivery_man_id = $request['delivery_man_id'];
        $from = $request['from'];
        $to = $request['to'];
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $query_param = ['from' => $from, 'to' => $to];
    
        $order_data_query = Order::select([
            'orders.*',
            \DB::raw('TIMESTAMPDIFF(MINUTE, out_for_delivery_date, delivery_completed_date) as completed_in')
        ])
            ->where('order_status', 'delivered')
            ->whereNotNull('delivery_completed_date') // keep this
            // ->whereNotNull('out_for_delivery_date') // removed this condition
            ->where('order_type', 'default_type')
            ->where('seller_is', 'admin');
    
        if ($branch_id !== 'all') {
            $order_data_query->where('branch_id', $branch_id);
        }
    
        if (!empty($delivery_man_id) && $delivery_man_id !== 'all') {
            $order_data_query->where('delivery_man_id', $delivery_man_id);
        }
    
        if (!is_null($from) && !is_null($to)) {
            $order_data_query->whereBetween(\DB::raw('DATE(delivery_completed_date)'), [$from, $to]);
        }
    
        $order_data = $order_data_query->latest()
            ->paginate(Helpers::pagination_limit())
            ->appends($query_param);
    
        // For order details
        $orders_query = clone $order_data_query;
        $orders = $orders_query->pluck('id')->toArray();
    
        $order_details_collection = collect();
        $order_id_chunks = array_chunk($orders, 1000);
    
        foreach ($order_id_chunks as $chunk) {
            $details = OrderDetail::withCount(['order'])
                ->whereNull('parent_code')
                ->whereIn('order_id', $chunk)
                ->get();
            $order_details_collection = $order_details_collection->merge($details);
        }
    
        // Manual pagination for details
        $page = request()->input('page', 1);
        $perPage = Helpers::pagination_limit();
        $paginated_order_details = new \Illuminate\Pagination\LengthAwarePaginator(
            $order_details_collection->forPage($page, $perPage),
            $order_details_collection->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    
        $order_details = $paginated_order_details;
    
        return view('admin-views.report.delivery-manager-report-v1', compact(
            'delivery_man_id',
            'from',
            'to',
            'order_data',
            'order_details'
        ));
    }

    
    public function export_delivery_manager_report_v1(Request $request)
    {
        try {
            ini_set('memory_limit', '1G');
            set_time_limit(600);
    
            $delivery_man_id = $request['delivery_man_id'] ?? 'all';
            $from = $request['from'];
            $to = $request['to'];
            $branch_id = session()->get('admin_branch_id') ?? 1;
    
            // ✅ Fetch orders (removed whereNotNull('out_for_delivery_date') to include all)
            $orders = Order::select([
                    'orders.*',
                    \DB::raw('TIMESTAMPDIFF(MINUTE, out_for_delivery_date, delivery_completed_date) as completed_in')
                ])
                ->where('order_status', 'delivered')
                ->whereNotNull('delivery_completed_date')
                ->where('order_type', 'default_type')
                ->where('seller_is', 'admin')
                ->when($branch_id !== 'all', fn($q) => $q->where('branch_id', $branch_id))
                ->when($delivery_man_id !== 'all', fn($q) => $q->where('delivery_man_id', $delivery_man_id))
                ->when(!empty($from) && !empty($to), fn($query) => $query->whereBetween(\DB::raw('DATE(delivery_completed_date)'), [$from, $to]))
                ->orderByDesc('delivery_completed_date')
                ->get();
    
            if ($orders->isEmpty()) {
                return response()->json(['error' => 'No data found for export.'], 404);
            }
    
            $order_ids = $orders->pluck('id')->toArray();
    
            // ✅ Load related data safely
            $order_details = collect();
            foreach (array_chunk($order_ids, 1000) as $chunk) {
                $details = OrderDetail::with('order')->whereIn('order_id', $chunk)->get();
                $order_details = $order_details->merge($details);
            }
            $order_details = $order_details->groupBy('order_id');
    
            $branch_ids = $orders->pluck('branch_id')->filter()->unique()->toArray();
            $time_slot_ids = $orders->pluck('time_slot_id')->filter()->unique()->toArray();
            $user_ids = $orders->pluck('customer_id')->filter()->unique()->toArray();
            $delivery_man_ids = $orders->pluck('delivery_man_id')->filter()->unique()->toArray();
    
            $branches = Branch::whereIn('id', $branch_ids)->get()->keyBy('id');
            $timeSlots = TimeSlot::whereIn('id', $time_slot_ids)->get()->keyBy('id');
            $users = User::whereIn('id', $user_ids)->get()->keyBy('id');
            $deliveryMans = DeliveryMan::whereIn('id', $delivery_man_ids)->get()->keyBy('id');
    
            $storage = [];
    
            foreach ($orders as $item) {
                $details = $order_details[$item->id] ?? collect();
    
                $filtered = $details->filter(fn($od) => empty($od->parent_code));
                $addons = $details->filter(fn($od) => !empty($od->parent_code));
    
                $codes = $filtered->pluck('product_details')->map(fn($d) => json_decode($d, true)['code'] ?? '')->implode(', ');
                $sku_name = $filtered->pluck('product_details')->map(fn($d) => json_decode($d, true)['name'] ?? '')->implode(', ');
                $quantities = $filtered->pluck('qty')->implode(', ');
                $salePrices = $filtered->map(fn($od) => ($od->price * $od->qty) + $od->tax - $od->discount)->implode(', ');
                $add_ons = $addons->pluck('product_details')->map(fn($d) => json_decode($d, true)['name'] ?? '')->implode(', ');
    
                $formattedTotalPrice = $addons->sum(fn($od) => ($od->price * $od->qty) + $od->tax - $od->discount);
    
                // ✅ Handle null dates safely
                $to_time = $item->out_for_delivery_date ? Carbon::parse($item->out_for_delivery_date) : null;
                $from_time = $item->delivery_completed_date ? Carbon::parse($item->delivery_completed_date) : null;
                $diff_in_minutes = ($to_time && $from_time) ? $to_time->diffInMinutes($from_time) : 0;
    
                $branch = $branches[$item->branch_id] ?? null;
                $timeSlot = $timeSlots[$item->time_slot_id] ?? null;
                $user = $users[$item->customer_id] ?? null;
                $deliveryMan = $deliveryMans[$item->delivery_man_id] ?? null;
    
                $slotTimings = $timeSlot
                    ? date('h:i A', strtotime($timeSlot->start_time)) . ' - ' . date('h:i A', strtotime($timeSlot->end_time))
                    : 'N/A';
    
                $slotStart = ($timeSlot && $from_time)
                    ? Carbon::parse($from_time->format('Y-m-d') . ' ' . $timeSlot->start_time)
                    : null;
                $slotEnd = ($timeSlot && $from_time)
                    ? Carbon::parse($from_time->format('Y-m-d') . ' ' . $timeSlot->end_time)
                    : null;
    
                $delayMessage = 'N/A';
                $delayMinutes = 0;
    
                // ✅ Delay logic only when both timestamps exist
                if ($slotStart && $slotEnd && $from_time) {
                    if ($from_time->gt($slotEnd)) {
                        $delayMinutes = $from_time->diffInMinutes($slotEnd);
                        $delayMessage = "Late by " . gmdate("H:i", $delayMinutes * 60);
                    } elseif ($from_time->lt($slotStart)) {
                        $delayMinutes = $slotStart->diffInMinutes($from_time);
                        $delayMessage = "Early by " . gmdate("H:i", $delayMinutes * 60);
                    } else {
                        $delayMessage = "On time";
                    }
                }
    
                $storage[] = [
                    'Order Date' => $item->created_at ? $item->created_at->format('d M Y H:i:s') : '-',
                    'Location' => $branch->name ?? 'N/A',
                    'Order Type' => 'ONLINE',
                    'Delivery Mode' => $item->shipping_delivery_type == 'self_pickup' ? 'Self Pickup' : 'Delivery',
                    'Delivery Date' => $from_time ? $from_time->format('d M Y H:i:s') : '-',
                    'Slot Timings' => $slotTimings,
                    'Order Id' => $item->id,
                    'Order Status' => $item->order_status ?? '-',
                    'Payment Status' => $item->payment_status ?? '-',
                    'Sku Code' => $codes ?: '-',
                    'Sku Long Name' => $sku_name ?: '-',
                    'Sold Qty' => $quantities ?: '-',
                    'Sale Prices' => $salePrices ?: '-',
                    'Smoked & Turmeric' => $formattedTotalPrice ?: 0,
                    'Add-Ons' => $add_ons ?: '-',
                    'Delivery Charges' => $item->shipping_cost ?? 0,
                    'Discount Amount' => $item->discount_amount ?? 0,
                    'Net Sales' => $item->order_amount ?? 0,
                    'Customer Name' => trim(($user->f_name ?? '') . ' ' . ($user->l_name ?? '')),
                    'Mobile Number' => $user->phone ?? '-',
                    'Customer Type' => $item->order_generation_on ?? 'App',
                    'Payment Mode' => strtoupper($item->payment_method ?? '-'),
                    'Amount Received' => $item->order_amount ?? 0,
                    'Rider Name' => trim(($deliveryMan->f_name ?? '') . ' ' . ($deliveryMan->l_name ?? '')),
                    'Out For Delivery Time' => $to_time ? $to_time->format('d M Y H:i:s') : '-',
                    'Delivery Completed Date' => $from_time ? $from_time->format('d M Y H:i:s') : '-',
                    'Completed In' => $diff_in_minutes ? $diff_in_minutes . ' Min' : '-',
                    'Delay Minutes' => $delayMinutes ? $delayMinutes . ' Min' : '-',
                    'Delivery On Time Or Delay' => $delayMessage
                ];
            }
    
            return response()->streamDownload(function () use ($storage) {
                (new \Rap2hpoutre\FastExcel\FastExcel(collect($storage)))->export('php://output');
            }, 'Delivery_Manager_Report_v1' . now()->format('Y_m_d_H_i_s') . '.xlsx'); 
    
        } catch (\Exception $ex) {
            return response()->json(['error' => $ex->getMessage()], 500);
        }
    }
    
    
    private function transformDeliveryOrder($order, $orderDetails)
    {
        $timeSlot    = TimeSlot::find($order->time_slot_id);
        $user        = User::find($order->customer_id);
        $deliveryMan = DeliveryMan::find($order->delivery_man_id);
    
        $createdAt              = Carbon::parse($order->created_at);
        $deliveryDate           = Carbon::parse($order->delivery_date);
        $deliveryCompletedDate  = Carbon::parse($order->delivery_completed_date);
        $outForDeliveryDate     = Carbon::parse($order->out_for_delivery_date);
    
        // Slot
        $slotStart = optional($timeSlot)->start_time;
        $slotEnd   = optional($timeSlot)->end_time;
    
        $slotDisplay = ($slotStart && $slotEnd)
            ? Carbon::parse($slotStart)->format('h:i A').' - '.Carbon::parse($slotEnd)->format('h:i A')
            : '';
    
        // Products
        $codes = $orderDetails->map(fn ($od) =>
            json_decode($od->product_details, true)['code'] ?? ''
        )->filter()->implode(', ');
    
        $skuNames = $orderDetails->map(function ($od) {
            $product = json_decode($od->product_details, true);
            return ($product['name'] ?? '').(!empty($od->variant) ? ' ('.$od->variant.')' : '');
        })->filter()->implode(', ');
    
        $quantities = $orderDetails->pluck('qty')->implode(', ');
    
        $salePrices = $orderDetails->map(function ($od) {
            return ($od->price * $od->qty) + $od->tax - $od->discount;
        })->implode(', ');
    
        // Delay logic
        $delayMessage = 'Delivery time or slot timing is missing.';
        if ($slotStart && $slotEnd) {
            $slotStartDT = Carbon::parse($deliveryCompletedDate->format('Y-m-d').' '.$slotStart);
            $slotEndDT   = Carbon::parse($deliveryCompletedDate->format('Y-m-d').' '.$slotEnd);
    
            if ($deliveryCompletedDate->gt($slotEndDT)) {
                $delayMessage = 'Late by '.gmdate('H:i', $deliveryCompletedDate->diffInMinutes($slotEndDT) * 60);
            } elseif ($deliveryCompletedDate->lt($slotStartDT)) {
                $delayMessage = 'Early by '.gmdate('H:i', $deliveryCompletedDate->diffInMinutes($slotStartDT) * 60);
            } else {
                $delayMessage = 'On time';
            }
        }
    
        return [
            'Branch Name'          => str_replace('_', ' ', $order->branch?->name ?? ''),
            'Order ID'             => $order->id,
            'Order Date'           => $createdAt->format('d M Y H:i A'),
            'Delivery Date'        => $deliveryDate->format('d M Y'),
            'Delivery Completed'   => $deliveryCompletedDate->format('d M Y H:i A'),
            'Out For Delivery'     => $outForDeliveryDate->format('d M Y H:i A'),
            'Branch ID'            => $order->branch_id,
            'Customer Name'        => $user ? strtoupper($user->f_name.' '.$user->l_name) : '',
            'Mobile'               => $user->phone ?? '',
            'Delivery Man'         => $deliveryMan
                                        ? strtoupper($deliveryMan->f_name.' '.$deliveryMan->l_name)
                                        : '3PL',
            'Payment Method'       => $order->payment_method,
            'Payment Status'       => $order->payment_status,
            'Order Amount'         => $order->order_amount,
            'Platform Charges'     => $order->platform_charges ?? 0,
            'Shipping Cost'        => $order->shipping_cost,
            'Product Codes'        => $codes,
            'Product Names'        => $skuNames,
            'Quantities'           => $quantities,
            'Prices'               => $salePrices,
            'Slot Time'            => $slotDisplay,
            'Delivered In (mins)'  => $outForDeliveryDate->diffInMinutes($deliveryCompletedDate),
            'Delivery Status'      => $delayMessage,
        ];
    }

}
