<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Exports\ProfitMarginExport;
use Maatwebsite\Excel\Facades\Excel;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use App\CPU\Helpers;
use Illuminate\Support\Facades\DB;
use Exception;


class NonCompletedOrdersReportController extends Controller
{

    public function non_completed_orders_report(Request $request)
    {
        try {
            $branch_id = session()->get('admin_branch_id') ?? 1;
            $search = $request->input('search');
            $from = $request->input('from');
            $to = $request->input('to');
            $reportId = $request->input('report_id');
    
            $query_param = [
                'from' => $from,
                'to' => $to,
                'report_id' => $reportId,
                'search' => $search
            ];
    
            $orders = DB::table('orders as o')
                ->leftjoin('users as u', 'u.id', '=', 'o.customer_id')
                ->join('branches as br', 'br.id', '=', 'o.branch_id');
    
            if ($reportId == 'unpaid') {
                $orders = $orders
                    ->select(
                        'o.id as OrderID',
                        'br.name as BranchName' ,
                        'u.f_name as CustomerName',
                        DB::raw("DATE_FORMAT(o.created_at, '%d-%b-%Y %h:%i%p') as OrderDate"),
                        'o.order_status as OrderStatus',
                        'o.payment_status as PaymentStatus',
                        'o.payment_method as paymentMode',
                        'o.order_amount as TotalAmt',
                        'o.wallet_amount_paid as AmtPaid',
                        DB::raw("(o.order_amount - o.wallet_amount_paid - o.loyalty_amount_paid) as DueAmt"),
                        DB::raw("JSON_UNQUOTE(JSON_EXTRACT(o.shipping_address_data, '$.address')) as DeliveryAddress"),
                        'u.phone as contactNo',
                        'u.email as emailId',
                        'o.order_note as remarks'
                    )
                    ->where('o.payment_status', 'unpaid')
                    ->when($from && $to, function ($query) use ($from, $to) {
                        return $query->whereBetween(DB::raw('DATE(o.created_at)'), [$from, $to]);
                    })
                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                        return $query->where('o.branch_id', $branch_id);
                    })
                    ->paginate(Helpers::pagination_limit())
                    ->appends($query_param);
    
                $orders->getCollection()->transform(function ($order) {
                    if ($order->AmtPaid > 0) {
                        $order->OrderStatus = 'Partially Paid';
                    }
                    unset($order->order_status);
                    return $order;
                });
    
            } elseif ($reportId === 'delivered') {
                $orders = $orders
                    ->select(
                        'o.id as OrderID',
                        'br.name as BranchName' ,
                        'u.f_name as CustomerName',
                        DB::raw("DATE_FORMAT(o.created_at, '%d-%b-%Y %h:%i%p') as OrderDate"),
                        DB::raw("DATE_FORMAT(o.delivery_date, '%d-%b-%Y %h:%i%p') as DeliDate"),
                        'o.order_status as DeliveryStatus',
                        'o.payment_method as paymentMode',
                        'o.order_amount as TotalAmt',
                        DB::raw("JSON_UNQUOTE(JSON_EXTRACT(o.shipping_address_data, '$.address')) as DeliveryAddress")
                    )
                    ->where('o.order_status', 'delivered')
                    ->when($from && $to, function ($query) use ($from, $to) {
                        return $query->whereBetween(DB::raw('DATE(o.created_at)'), [$from, $to]);
                    })
                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                        return $query->where('o.branch_id', $branch_id);
                    })
                    ->paginate(Helpers::pagination_limit())
                    ->appends($query_param);
    
            } elseif ($reportId === 'returned') {
                $orders = $orders
                    ->join('order_details as od', 'od.order_id', '=', 'o.id')
                    ->join('products as p', 'p.id', '=', 'od.product_id')
                    ->join('refund_requests as rr', 'rr.order_details_id', '=', 'od.id')
                    ->select(
                        'od.order_id as OrderID',
                        'br.name as BranchName' ,
                        'u.f_name as CustomerName',
                        DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.name')) as productName"),
                        DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.id')) as productSKU"),
                        'rr.refund_reason as refundReason',
                        DB::raw("DATE_FORMAT(rr.updated_at, '%d-%b-%Y %h:%i%p') as returnDate"),
                        DB::raw("DATE_FORMAT(od.created_at, '%d-%b-%Y %h:%i%p') as OrderDate"),
                        DB::raw("
                            CASE od.refund_request
                                WHEN 1 THEN 'Refund Initiated'
                                WHEN 2 THEN 'Refund Pending'
                                WHEN 3 THEN 'Refund Rejected'
                                WHEN 4 THEN 'Refunded'
                                ELSE 'Unknown'
                            END as RefundStatus
                        "),
                        'od.qty as QuantityReturned',
                        'o.payment_method as paymentMode',
                        'o.order_amount as OrderAmount',
                        'rr.amount as RefundAmount',
                        DB::raw("
                            CASE od.refund_request
                                WHEN 1 THEN 'Pending'
                                WHEN 2 THEN 'Processing'
                                WHEN 3 THEN 'Rejected'
                                WHEN 4 THEN 'Completed'
                                ELSE 'Unknown'
                            END as returnStatus
                        ")
                    )
                    ->where('o.order_status', 'delivered')
                    ->when($from && $to, function ($query) use ($from, $to) {
                        return $query->whereBetween(DB::raw('DATE(o.created_at)'), [$from, $to]);
                    })
                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                        return $query->where('o.branch_id', $branch_id);
                    })
                    ->paginate(Helpers::pagination_limit())
                    ->appends($query_param);
    
            } elseif ($reportId === 'refund') {
                $orders = $orders
                    ->join('order_details as od', 'od.order_id', '=', 'o.id')
                    ->join('products as p', 'p.id', '=', 'od.product_id')
                    ->join('refund_requests as rr', function ($join) {
                        $join->on('rr.order_id', '=', 'od.order_id')
                            ->whereColumn('rr.product_id', 'od.product_id')
                            ->whereColumn('rr.order_details_id', 'od.id');
                    })
                    ->select(
                        'o.id as OrderID',
                        'br.name as BranchName' ,
                        'u.f_name as CustomerName',
                        'p.name as productName',
                        'p.code as productID',
                        DB::raw("DATE_FORMAT(o.created_at, '%d-%b-%Y %h:%i%p') as orderDate"),
                        DB::raw("DATE_FORMAT(o.updated_at, '%d-%b-%Y %h:%i%p') as refundDate"),
                        'od.delivery_status as orderStatus',
                        'rr.status as refundStatus',
                        'o.payment_method as paymentMode',
                        DB::raw("((od.qty * od.price) - od.discount - od.coupon_discount + od.tax) as TotalAmt"),
                        'rr.amount as RefundAmt',
                        'rr.refund_reason as refundReason',
                        'u.phone as contactNo',
                        'u.email as emailId'
                    )
                    ->where('od.refund_request', '=', '4')
                    ->when($from && $to, function ($query) use ($from, $to) {
                        return $query->whereBetween(DB::raw('DATE(o.created_at)'), [$from, $to]);
                    })
                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                        return $query->where('o.branch_id', $branch_id);
                    })
                    ->orderBy('o.created_at', 'desc')
                    ->paginate(Helpers::pagination_limit())
                    ->appends($query_param);
    
            } elseif ($reportId === 'cancelled') {
                $orders = $orders
                    ->join('order_details as od', 'od.order_id', '=', 'o.id')
                    ->join('products as p', 'p.id', '=', 'od.product_id')
                    ->select(
                        'o.id as OrderID',
                        'br.name as BranchName' ,
                        'u.f_name as CustomerName',
                        DB::raw("DATE_FORMAT(o.created_at, '%d-%b-%Y %h:%i%p') as OrderDate"),
                        DB::raw("DATE_FORMAT(o.updated_at, '%d-%b-%Y %h:%i%p') as CancelDate"),
                        'p.name as productName',
                        'od.qty as Qty',
                        DB::raw("(o.order_amount + o.platform_charges) as OrderAmt"),
                        'o.payment_method as paymentMode',
                        'o.cancel_reason as cancelReason',
                        'o.cancelled_by as cancelledBy',
                        DB::raw("
                            CASE o.order_status
                                WHEN 'canceled' THEN 'Cancelled'
                                ELSE o.order_status
                            END as orderStatus
                        ")
                    )
                    ->whereIn('o.order_status', ['canceled', 'failed', 'returned'])
                    ->when($from && $to, function ($query) use ($from, $to) {
                        return $query->whereBetween(DB::raw('DATE(o.created_at)'), [$from, $to]);
                    })
                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                        return $query->where('o.branch_id', $branch_id);
                    })
                    ->orderBy('o.created_at', 'desc')
                    ->paginate(Helpers::pagination_limit())
                    ->appends($query_param);
    
            } else {
                $orders = [];
            }
            
            return view('admin-views.report.non-completed-orders-report', compact('reportId', 'from', 'to', 'orders'));
    
        } catch (\Exception $exception) {
            Toastr::error($exception->getMessage());
            return redirect()->back()->with('error', $exception->getMessage());
        }
    }

    public function non_completed_orders_report_export(Request $request)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $search = $request->input('search');
        $from = $request->input('from') ?? date('Y-m-01');
        $to = $request->input('to') ?? date('Y-m-d');
        $reportId = $request->input('report_id') ?? 'unpaid';
        $query_param = [ 'from' => $from,'to' => $to,'report_id'=>$reportId,'search' =>  $search];
        $orders = DB::table('orders as o')
            ->leftjoin('users as u', 'u.id', '=', 'o.customer_id')
            ->join('branches as br', 'br.id', '=', 'o.branch_id');

         if ($reportId == 'unpaid') {
                $orders = $orders
                    ->select(
                        'br.name as BranchName' ,
                        'o.id as OrderID',
                        'u.f_name as CustomerName',
                        DB::raw("DATE_FORMAT(o.created_at, '%d-%b-%Y %h:%i%p') as OrderDate"),
                        'o.order_status as OrderStatus',
                        'o.payment_status as PaymentStatus',
                        'o.payment_method as paymentMode',
                        'o.order_amount as TotalAmt',
                        'o.wallet_amount_paid as AmtPaid',
                        DB::raw("(o.order_amount - wallet_amount_paid) as DueAmt"),
                        DB::raw("JSON_UNQUOTE(JSON_EXTRACT(o.shipping_address_data, '$.address')) as DeliveryAddress"),
                        'u.phone as contactNo',
                        'u.email as emailId'
                        // 'o.order_note as remarks'
                    )
                    ->where('o.payment_status', 'unpaid')
                    ->when($from && $to, function ($query) use ($from, $to) {
                        return $query->whereBetween(DB::raw('DATE(o.created_at)'), [$from, $to]);
                    })
                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                        return $query->where('o.branch_id', $branch_id);
                    })
                    ->get();
    
                $orders = $orders->transform(function ($order) {
                if ($order->AmtPaid > 0) {
                    $order->OrderStatus = 'Partially Paid';
                }
                unset($order->order_status);
                return $order;
                });

    
            } elseif ($reportId === 'delivered') {
                $orders = $orders
                    ->select(
                        'br.name as BranchName' ,
                        'o.id as OrderID',
                        'u.f_name as CustomerName',
                        DB::raw("DATE_FORMAT(o.created_at, '%d-%b-%Y %h:%i%p') as OrderDate"),
                        DB::raw("DATE_FORMAT(o.delivery_date, '%d-%b-%Y %h:%i%p') as DeliDate"),
                        'o.order_status as DeliveryStatus',
                        'o.payment_method as paymentMode',
                        'o.order_amount as TotalAmt',
                        DB::raw("JSON_UNQUOTE(JSON_EXTRACT(o.shipping_address_data, '$.address')) as DeliveryAddress")
                    )
                    ->where('o.order_status', 'delivered')
                    ->when($from && $to, function ($query) use ($from, $to) {
                        return $query->whereBetween(DB::raw('DATE(o.created_at)'), [$from, $to]);
                    })
                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                        return $query->where('o.branch_id', $branch_id);
                    })
                    ->get();
    
            } elseif ($reportId === 'returned') {
                $orders = $orders
                    ->join('order_details as od', 'od.order_id', '=', 'o.id')
                    ->join('products as p', 'p.id', '=', 'od.product_id')
                    ->join('refund_requests as rr', 'rr.order_details_id', '=', 'od.id')
                    ->select(
                        'br.name as BranchName' ,
                        'od.order_id as OrderID',
                        'u.f_name as CustomerName',
                        DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.name')) as productName"),
                        DB::raw("JSON_UNQUOTE(JSON_EXTRACT(od.product_details, '$.id')) as productSKU"),
                        'rr.refund_reason as refundReason',
                        DB::raw("DATE_FORMAT(rr.updated_at, '%d-%b-%Y %h:%i%p') as returnDate"),
                        DB::raw("DATE_FORMAT(od.created_at, '%d-%b-%Y %h:%i%p') as OrderDate"),
                        DB::raw("
                            CASE od.refund_request
                                WHEN 1 THEN 'Refund Initiated'
                                WHEN 2 THEN 'Refund Pending'
                                WHEN 3 THEN 'Refund Rejected'
                                WHEN 4 THEN 'Refunded'
                                ELSE 'Unknown'
                            END as RefundStatus
                        "),
                        'od.qty as QuantityReturned',
                        'o.payment_method as paymentMode',
                        'o.order_amount as OrderAmount',
                        'rr.amount as RefundAmount',
                        DB::raw("
                            CASE od.refund_request
                                WHEN 1 THEN 'Pending'
                                WHEN 2 THEN 'Processing'
                                WHEN 3 THEN 'Rejected'
                                WHEN 4 THEN 'Completed'
                                ELSE 'Unknown'
                            END as returnStatus
                        ")
                    )
                    ->where('o.order_status', 'delivered')
                    ->when($from && $to, function ($query) use ($from, $to) {
                        return $query->whereBetween(DB::raw('DATE(o.created_at)'), [$from, $to]);
                    })
                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                        return $query->where('o.branch_id', $branch_id);
                    })
                    ->get();
    
            } elseif ($reportId === 'refund') {
                $orders = $orders
                    ->join('order_details as od', 'od.order_id', '=', 'o.id')
                    ->join('products as p', 'p.id', '=', 'od.product_id')
                    ->join('refund_requests as rr', function ($join) {
                        $join->on('rr.order_id', '=', 'od.order_id')
                            ->whereColumn('rr.product_id', 'od.product_id')
                            ->whereColumn('rr.order_details_id', 'od.id');
                    })
                    ->select(
                        'br.name as BranchName' ,
                        'o.id as OrderID',
                        'u.f_name as CustomerName',
                        'p.name as productName',
                        'p.code as productID',
                        DB::raw("DATE_FORMAT(o.created_at, '%d-%b-%Y %h:%i%p') as orderDate"),
                        DB::raw("DATE_FORMAT(o.updated_at, '%d-%b-%Y %h:%i%p') as refundDate"),
                        'od.delivery_status as orderStatus',
                        'rr.status as refundStatus',
                        'o.payment_method as paymentMode',
                        DB::raw("((od.qty * od.price) - od.discount - od.coupon_discount + od.tax) as TotalAmt"),
                        'rr.amount as RefundAmt',
                        'rr.refund_reason as refundReason',
                        'u.phone as contactNo',
                        'u.email as emailId'
                    )
                    ->where('od.refund_request', '=', '4')
                    ->when($from && $to, function ($query) use ($from, $to) {
                        return $query->whereBetween(DB::raw('DATE(o.created_at)'), [$from, $to]);
                    })
                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                        return $query->where('o.branch_id', $branch_id);
                    })
                    ->orderBy('o.created_at', 'desc')
                    ->get();
    
            } elseif ($reportId === 'cancelled') {
                $orders = $orders
                    ->join('order_details as od', 'od.order_id', '=', 'o.id')
                    ->join('products as p', 'p.id', '=', 'od.product_id')
                    ->select(
                        'br.name as BranchName' ,
                        'o.id as OrderID',
                        'u.f_name as CustomerName',
                        DB::raw("DATE_FORMAT(o.created_at, '%d-%b-%Y %h:%i%p') as OrderDate"),
                        DB::raw("DATE_FORMAT(o.updated_at, '%d-%b-%Y %h:%i%p') as CancelDate"),
                        'p.name as productName',
                        'od.qty as Qty',
                        DB::raw("(o.order_amount + o.platform_charges) as OrderAmt"),
                        'o.payment_method as paymentMode',
                        'o.cancel_reason as cancelReason',
                        'o.cancelled_by as cancelledBy',
                        DB::raw("
                            CASE o.order_status
                                WHEN 'canceled' THEN 'Cancelled'
                                ELSE o.order_status
                            END as orderStatus
                        ")
                    )
                    ->whereIn('o.order_status', ['canceled', 'failed', 'returned'])
                    ->when($from && $to, function ($query) use ($from, $to) {
                        return $query->whereBetween(DB::raw('DATE(o.created_at)'), [$from, $to]);
                    })
                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                        return $query->where('o.branch_id', $branch_id);
                    })
                    ->orderBy('o.created_at', 'desc')
                    ->get();
                    
    
            } else {
                $orders = [];
            }

        $data = [];
        $serial = 1;
        foreach ($orders as $item) {

            if ($reportId == 'unpaid') {
                $data[] = [
                    'S.No' => $serial++,
                    'Branch Name' => $item->BranchName,
                    'Order ID' => $item->OrderID,
                    'Customer Name' => $item->CustomerName,
                    'Order Date' => $item->OrderDate,
                    'Order Status' => $item->OrderStatus,
                    'Payment Status' => $item->PaymentStatus,
                    'Payment Mode' => $item->paymentMode,
                    'Total Amount' => round($item->TotalAmt, 2),
                    'Amount Paid' => $item->AmtPaid,
                    'Due Amount' => round($item->DueAmt,2),
                    'Delivery Address' => $item->DeliveryAddress,
                    'Contact Number' =>"'" . $item->contactNo,
                    'Email ID' => $item->emailId
                    // 'Remarks' => $item->remarks
                ];
            } elseif ($reportId == 'delivered') {
                $data[] = [
                    'S.No' => $serial++,
                    'Branch Name' => $item->BranchName,
                    'Order ID' => $item->OrderID,
                    'Customer Name' => $item->CustomerName,
                    'Order Date' => $item->OrderDate,
                    'Delivery Date' => $item->DeliDate,
                    'Delivery Status' => $item->DeliveryStatus,
                    'Payment Mode' => $item->paymentMode,
                    'Total Amount' => round($item->TotalAmt, 2),
                    'Delivery Address' => $item->DeliveryAddress
                ];
            } elseif ($reportId == 'returned') {
                $data[] = [
                    'S.No' => $serial++,
                    'Branch Name' => $item->BranchName,
                    'Order ID' => $item->OrderID,
                    'Customer Name' => $item->CustomerName,
                    'Product Name' => $item->productName,
                    'Product SKU' => $item->productSKU,
                    'Return Reason' => $item->refundReason,
                    'Return Date' => $item->returnDate,
                    'Order Date' => $item->OrderDate,
                    'Refund Status' => $item->RefundStatus,
                    'Quantity Returned' => $item->QuantityReturned,
                    'Payment Method' => $item->paymentMode,
                    'Order Amount' => $item->OrderAmount,
                    'Refund Amount' => $item->RefundAmount,
                    'Return Status' => $item->returnStatus
                ];
            } elseif ($reportId == 'refund') {
                $data[] = [
                    'S.No' => $serial++,
                    'Branch Name' => $item->BranchName,
                    'Order ID' => $item->OrderID,
                    'Customer Name' => $item->CustomerName,
                    'Product Name' => $item->productName,
                    'Product SKU' => $item->productID,
                    'Order Date' => $item->orderDate,
                    'Refund Date' => $item->refundDate,
                    'Order Status' => $item->orderStatus,
                    'Refund Status' => $item->refundStatus,
                    'Payment Mode' => $item->paymentMode,
                    'Total Amount' => round($item->TotalAmt, 2),
                    'Refund Amount' => $item->RefundAmt,
                    'Refund Reason' => $item->refundReason,
                    'Contact Number' =>"'" . $item->contactNo,
                    'Email ID' => $item->emailId
                ];
            } elseif ($reportId == 'cancelled') {
                $cancelledBy = $item->cancelledBy ? json_decode($item->cancelledBy, true) : null;
                $data[] = [
                    'S.No' => $serial++,
                    'Branch Name' => $item->BranchName,
                    'Order ID' => $item->OrderID,
                    'Customer Name' => $item->CustomerName,
                    'Order Date' => $item->OrderDate,
                    'Cancellation Date' => $item->CancelDate,
                    'Product Name' => $item->productName,
                    'Quantity' => $item->Qty,
                    'Order Amount' => $item->OrderAmt,
                    'Payment Method' => $item->paymentMode,
                    'Cancellation Reason' => $item->cancelReason,
                    'Order Status' => $item->orderStatus,
                    'Cancelled By' => $cancelledBy 
                        ? ($cancelledBy['role'] ?? '') . ' (' . ($cancelledBy['name'] ?? '') . ')' 
                            . (!empty($cancelledBy['email']) ? "\n" . $cancelledBy['email'] : '') 
                        : '-',
                ];
            } else {
                $data[] = [
                    'S.No' => $serial++,
                    'Branch Name' => $item->BranchName,
                    'Order ID' => $item->OrderID,
                    'Customer Name' => $item->CustomerName,
                    'Order Date' => $item->OrderDate,
                    'Order Status' => $item->OrderStatus,
                    'Payment Status' => $item->PaymentStatus,
                    'Payment Mode' => $item->paymentMode,
                    'Total Amount' => round($item->TotalAmt, 2),
                    'Amount Paid' => $item->AmtPaid,
                    'Due Amount' => $item->DueAmt,
                    'Delivery Address' => $item->DeliveryAddress,
                    'Contact Number' =>"'" . $item->contactNo,
                    'Email ID' => $item->emailId,
                    'Remarks' => $item->remarks
                ];
            }


        }

        $headers = [];

        if ($reportId == 'unpaid') {
            $headers = [
                'S.No',
                'Branch Name',
                'Order ID',
                'Customer Name',
                'Order Date',
                'Order Status',
                'Payment Status',
                'Payment Mode',
                'Total Amount',
                'Amount Paid',
                'Due Amount',
                'Delivery Address',
                'Contact Number',
                'Email ID',
                // 'Remarks'
            ];
        } elseif ($reportId == 'delivered') {
            $headers = [
                'S.No',
                'Branch Name',
                'Order ID',
                'Customer Name',
                'Order Date',
                'Delivery Date',
                'Delivery Status',
                'Payment Mode',
                'Total Amount',
                'Delivery Address'
            ];
        } elseif ($reportId == 'returned') {
            $headers = [
                'S.No',
                'Branch Name',
                'Order ID',
                'Customer Name',
                'Product Name',
                'Product SKU',
                'Return Reason',
                'Return Date',
                'Order Date',
                'Refund Status',
                'Quantity Returned',
                'Payment Method',
                'Order Amount',
                'Refund Amount',
                'Return Status'
            ];

        } elseif ($reportId == 'refund') {
            $headers = [
                'S.No',
                'Branch Name',
                'Order ID',
                'Customer Name',
                'Product Name',
                'Product SKU',
                'Order Date',
                'Refund Date',
                'Order Status',
                'Refund Status',
                'Payment Mode',
                'Total Amount',
                'Refund Amount',
                'Refund Reason',
                'Contact Number',
                'Email ID'
            ];
        } elseif ($reportId == 'cancelled') {
            $headers = [
                'S.No',
                'Branch Name',
                'Order ID',
                'Customer Name',
                'Order Date',
                'Cancellation Date',
                'Product Name',
                'Quantity',
                'Order Amount',
                'Payment Method',
                'Cancellation Reason',
                'Order Status',
                'Cancelled By'
            ];
        } else {
            $headers = [
                'S.No',
                'Branch Name',
                'Order ID',
                'Customer Name',
                'Order Date',
                'Order Status',
                'Payment Status',
                'Payment Mode',
                'Total Amount',
                'Amount Paid',
                'Due Amount',
                'Delivery Address',
                'Contact Number',
                'Email ID',
                'Remarks'
            ];
        }



        return Excel::download
        (
            new ProfitMarginExport(
                $data,
                $headers,
                ucfirst($reportId) . ' Report'
            ),
            $reportId . '_report.xlsx'
        );

    }
}