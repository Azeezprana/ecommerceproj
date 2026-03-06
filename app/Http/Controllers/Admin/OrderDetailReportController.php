<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Rap2hpoutre\FastExcel\FastExcel;
use Brian2694\Toastr\Facades\Toastr;

class OrderDetailReportController extends Controller
{
    /**
     * MAIN REPORT VIEW
     */
    public function order_detail_report(Request $request)
    {
        $query_param = [];
        $delivery_man_id=$request['delivery_man__id'];
        $from = $request['from'];
        $to = $request['to'];
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $query_param = [ 'from' => $from,'to' => $to ];
        
        $order_data = DB::table('orders as o')
            ->join('branches as br', 'br.id', '=', 'o.branch_id')
            ->leftJoin('users as u', 'o.customer_id', '=', 'u.id')
            ->leftJoin('order_details as od', 'o.id', '=', 'od.order_id')
            ->leftJoin('products as pd', 'od.product_id', '=', 'pd.id')
            ->leftJoin('categories as cd', 'cd.id', '=', 'pd.category_id')
            ->select([
                'br.name as BranchName',
                'o.id as order_id',
                'o.wallet_amount_paid as wallet',
                'o.created_at as order_date',
                DB::raw("CONCAT(u.f_name, ' ', u.l_name) as customer_name"),
                'u.prompt_membership_id',
                'u.email',
                'u.phone',
                'pd.nrtc_skucode as product_code',
                'pd.name as product_name',
                'cd.name as category_id',
                'od.qty as qty',
                DB::raw("ROUND(od.price, 2) as sale_price"),
                DB::raw("ROUND(od.tax, 2) as tax"),
                DB::raw("ROUND(od.discount, 2) as discount"),
                
                DB::raw("ROUND(o.discount_amount, 2) as coupon_discount"),
                // DB::raw("ROUND(od.coupon_discount, 2) as coupon_discount"),
                
                
                'o.coupon_code',
                DB::raw("ROUND(od.qty * od.price - od.discount, 2) as item_value"),
                DB::raw("ROUND(o.order_amount, 2) as order_amount_calc"),
                // DB::raw("
                //     ROUND( (od.qty * od.price - od.discount) 
                //           - od.coupon_discount 
                //           + o.shipping_cost 
                //           + od.tax, 2
                //     ) as order_amount_calc

                // "),
                DB::raw("
                    CASE 
                        WHEN o.wallet_amount_paid > 0 
                        THEN (o.order_amount + o.platform_charges - o.wallet_amount_paid) 
                        ELSE 0 
                    END as partial_amount
                "),
                // 'o.order_amount-o.wallet_amount_paid as Partial_Amount', 
                'o.shipping_cost as shipping_cost',
                'o.order_amount as Order_Amount',
                'o.payment_method as Payment_Method',
                'o.order_status as Status',
                'o.cancelled_by as cancelledBy',
            ])
            ->whereNotNull('o.order_status')
            ->orderByDesc('o.id')
            ->when($from, function ($query) use ($from) {
                $query->whereDate('o.created_at', '>=', $from);
            })
            ->when($to, function ($query) use ($to) {
                $query->whereDate('o.created_at', '<=', $to);
            })
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('o.branch_id', $branch_id);
            })
            ->orderByDesc('o.id')
            ->paginate(Helpers::pagination_limit())->appends($query_param);
       

         return view('admin-views.report.order-detail-report',compact('from','to','order_data'));


    }
    
    
    public function order_detail_report_export(Request $request)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $delivery_man_id = $request['delivery_man__id'];
        $from = $request['from'];
        $to = $request['to'];
    
        $order_data = DB::table('orders as o')
            ->join('branches as br', 'br.id', '=', 'o.branch_id')
            ->leftJoin('users as u', 'o.customer_id', '=', 'u.id')
            ->leftJoin('order_details as od', 'o.id', '=', 'od.order_id')
            ->leftJoin('products as pd', 'od.product_id', '=', 'pd.id')
            ->leftJoin('categories as cd', 'cd.id', '=', 'pd.category_id')
            ->select([
                'br.name as BranchName',
                'o.id as order_id',
                'o.wallet_amount_paid as wallet',
                'o.created_at as order_date',
                DB::raw("CONCAT(u.f_name, ' ', u.l_name) as customer_name"),
                'u.prompt_membership_id',  // Fetch Membership ID
                'u.email',
                'u.phone',
                'pd.nrtc_skucode as product_code',
                'pd.name as product_name',
                'cd.name as category_id',
                'od.qty as qty',
                DB::raw("ROUND(od.price, 2) as sale_price"),
                DB::raw("ROUND(od.tax, 2) as tax"),
                DB::raw("ROUND(od.discount, 2) as discount"),
                DB::raw("ROUND(o.discount_amount, 2) as coupon_discount"),
                'o.coupon_code',
                DB::raw("ROUND(od.qty * od.price - od.discount, 2) as item_value"),
                DB::raw("ROUND(o.order_amount, 2) as order_amount_calc"),
                DB::raw("
                    CASE 
                        WHEN o.wallet_amount_paid > 0 
                        THEN (o.order_amount + o.platform_charges - o.wallet_amount_paid) 
                        ELSE 0 
                    END as partial_amount
                "),
                'o.shipping_cost as shipping_cost',
                'o.order_amount as Order_Amount',
                'o.payment_method as Payment_Method',
                'o.order_status as Status',
                'o.cancelled_by as cancelledBy',
            ])
            ->whereNotNull('o.order_status')
            ->orderByDesc('o.id')
            ->when($from, function ($query) use ($from) {
                $query->whereDate('o.created_at', '>=', $from);
            })
            ->when($to, function ($query) use ($to) {
                $query->whereDate('o.created_at', '<=', $to);
            })
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('o.branch_id', $branch_id);
            })
            ->orderByDesc('o.id')
            ->get();
    
        $storage = [];
        $serial = 1;
    
        // Determine if the prompt_membership_flag is enabled
        $prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0;
    
        // Loop through the orders and prepare data for export
        foreach ($order_data as $item) {
            $cancelledBy = $item->cancelledBy ? json_decode($item->cancelledBy, true) : null;
    
            // Add Membership ID column if flag is enabled
            $data = [
                'S.No'              => $serial++,
                'Branch Name'       => $item->BranchName,
                'Order ID'          => $item->order_id,
                'Order Date'        => date('d M Y H:i:s', strtotime($item->order_date)),
                'Customer Name'     => $item->customer_name,
                'Customer Email'    => $item->email,
                'Customer Phone'    => $item->phone,
                'Product Code'      => $item->product_code,
                'Product Name'      => $item->product_name,
                'Category Name'     => $item->category_id,
                'Qty'               => $item->qty,
                'Sale Price'        => $item->sale_price,
                'Product Discount'  => $item->discount,
                'Item Value'        => $item->item_value,
                'Coupon Code'       => $item->coupon_code,
                'Coupon Discount'   => $item->coupon_discount,
                'Delivery Charge'   => $item->shipping_cost,
                'Tax'               => $item->tax,
                'Order Amount'      => $item->order_amount_calc,
                'Wallet Payment Mode' => $item->wallet,
                'Partial Amount'    => $item->partial_amount,
                'Payment Method'    => strtoupper($item->Payment_Method),
                'Order Status'      => ucfirst($item->Status),
                'Cancelled By'      => $cancelledBy 
                    ? ($cancelledBy['role'] ?? '') . ' (' . ($cancelledBy['name'] ?? '') . ')' 
                        . (!empty($cancelledBy['email']) ? "\n" . $cancelledBy['email'] : '') 
                    : '-',
            ];
    
            // Add Membership ID column if flag is enabled
            if ($prompt_membership_flag == 1) {
                $data['Membership ID'] = $item->prompt_membership_id ?? 'N/A'; // Add Membership ID
            }
    
            $storage[] = $data;
        }
    
        // Create Excel file
        $headers = ['S.No', 'Branch Name', 'Order ID', 'Order Date', 'Customer Name', 'Customer Email', 'Customer Phone', 'Product Code', 'Product Name', 'Category Name', 'Qty', 'Sale Price', 'Product Discount', 'Item Value', 'Coupon Code', 'Coupon Discount', 'Delivery Charge', 'Tax', 'Order Amount', 'Wallet Payment Mode', 'Partial Amount', 'Payment Method', 'Order Status', 'Cancelled By'];
    
        // Add 'Membership ID' to the header if flag is enabled
        if ($prompt_membership_flag == 1) {
            array_splice($headers, 5, 0, 'Membership ID'); // Insert 'Membership ID' after 'Customer Name'
        }
    
        return (new FastExcel($storage))->download('Order_Detail_Report.xlsx');
    }

}
