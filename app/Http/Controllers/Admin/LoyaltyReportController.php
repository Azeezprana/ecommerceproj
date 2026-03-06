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
use Illuminate\Support\Facades\Log;
use App\Exports\LoyaltyPointsExport;
use Maatwebsite\Excel\Facades\Excel;


class LoyaltyReportController extends Controller
{
    /**
     * -----------------------------------------------------------------------------
     *  VIEW: LOYALTY POINTS REPORT
     * -----------------------------------------------------------------------------
     */
    
    public function index(Request $request)
    {
        try {
            $from      = $request->from ?? null;
            $to        = $request->to  ?? null;
            $branch_id = session()->get('admin_branch_id') ?? 'all';
    
            $order_data = collect(); // default empty
    
            if ($from && $to) {
    
                // Validate date range (max 3 months)
                $start = Carbon::parse($from);
                $end   = Carbon::parse($to);
    
                if ($start->diffInMonths($end) > 3) {
                    Toastr::warning('Date range cannot exceed 3 months');
                    return back()->withInput();
                }
    
                $order_data = DB::table('orders as o')
                    ->join('users as u', 'u.id', '=', 'o.customer_id')
                    // Loyalty points REDEEMED (used in order)
                    ->Join('loyalty_point_transactions as lp_redeem', function ($join) {
                        $join->on('lp_redeem.reference', '=', 'o.id')
                             ->where('lp_redeem.transaction_type', '=', 'point_to_order');
                    })
                    // Loyalty points EARNED (order placed)
                    ->leftJoin('loyalty_point_transactions as lp_earn', function ($join) {
                        $join->on('lp_earn.reference', '=', 'o.id')
                             ->where('lp_earn.transaction_type', '=', 'order_place');
                    })
                
                    
                
                    ->select([
                        'o.id as order_id',
                        'o.customer_id',
                        DB::raw("CONCAT(u.f_name,' ',u.l_name) as customer_name"),
                        'u.email',
                        DB::raw("CONCAT(u.phone) as mobile"),
                        'o.order_platform as order_from',
                        'o.created_at as order_date',
                        'o.order_amount',
                
                        // ✅ Loyalty fields (CORRECT)
                        DB::raw('IFNULL(lp_earn.credit,0) as loyalty_points_earned'),
                        DB::raw('IFNULL(lp_redeem.debit,0) as loyalty_points_redeemed'),
                        DB::raw('IF(lp_redeem.debit > 0, 1, 0) as reward_applied'),
                        'o.loyalty_amount_paid as reward_amount',
                        DB::raw('(IFNULL(lp_redeem.debit,0) + IFNULL(lp_redeem.balance,0)) as loyalty_points_before'),
                        DB::raw('IFNULL(lp_redeem.balance,0) as loyalty_points_after'),
                    ])
                
                    ->when($branch_id !== 'all', function ($q) use ($branch_id) {
                        $q->where('o.branch_id', $branch_id);
                    })
                
                    ->whereBetween(DB::raw('DATE(o.created_at)'), [$from, $to])
                    ->orderBy('o.created_at', 'desc')
                    ->paginate(\App\CPU\Helpers::pagination_limit())
                    ->appends(compact('from', 'to'));

            }
    
            return view(
                'admin-views.report.loyalty-points-report',
                compact('from', 'to', 'order_data')
            );
    
        } catch (\Throwable $e) {
    
            Log::error('Loyalty report index failed', [
                'error' => $e->getMessage()
            ]);
    
            Toastr::error($e->getMessage());
            return back();
        }
    }




    
    /**
     * -------------------------------------------------------------------------
     *  EXPORT: LOYALTY POINTS REPORT
     * -------------------------------------------------------------------------
     */
    public function export(Request $request)
    {
        $from      = $request->from;
        $to        = $request->to;
        $branch_id = session()->get('admin_branch_id') ?? 'all';
    
        if (!$from || !$to) {
            Toastr::warning('Please select date range');
            return back();
        }
    
        return Excel::download(
            new LoyaltyPointsExport($from, $to, $branch_id),
            'loyalty_points_report.xlsx'
        );
    }


}

