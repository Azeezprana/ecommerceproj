<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Models\DeliveryMan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Rap2hpoutre\FastExcel\FastExcel;
use Brian2694\Toastr\Facades\Toastr;

class CashInHandReportController extends Controller
{
    /**
     * -----------------------------------------------------------------------------
     *  VIEW: CASH IN HAND REPORT
     * -----------------------------------------------------------------------------
     */
    public function index(Request $request)
    {
        try {
            $branch_id        = session()->get('admin_branch_id') ?? 1;
            $delivery_man_id  = $request->input('delivery_man_id');
            $from             = $request->input('from');
            $to               = $request->input('to');

            $query_param = ['start_date' => $from, 'end_date' => $to];

            // Build base query
            $baseQuery = $this->buildBaseQuery($delivery_man_id, $from, $to, $branch_id);

            $data = (clone $baseQuery)
                ->select('dmt.*')
                ->orderBy('dmt.created_at', 'desc')
                ->paginate(Helpers::pagination_limit())
                ->appends($query_param);

            return view(
                'admin-views.report.cash-in-hand-report',
                compact('delivery_man_id', 'from', 'to', 'data')
            );

        } catch (\Exception $ex) {
            Toastr::warning('Something went wrong.');
            return back();
        }
    }



    /**
     * -----------------------------------------------------------------------------
     *  EXPORT: CASH IN HAND REPORT
     * -----------------------------------------------------------------------------
     */
    public function export(Request $request)
    {
        try {
            $branch_id        = session()->get('admin_branch_id') ?? 1;
            $delivery_man_id  = $request->input('delivery_man_id');
            $from             = $request->input('from');
            $to               = $request->input('to');

            // Build base query
            $baseQuery = $this->buildBaseQuery($delivery_man_id, $from, $to, $branch_id);

            $data = (clone $baseQuery)
                ->select('dmt.*')
                ->orderBy('dmt.created_at', 'desc')
                ->get();

            if ($data->isEmpty()) {
                Toastr::warning('No data available to export.');
                return back();
            }

            $storage = [];
            foreach ($data as $item) {
                $dm = DeliveryMan::find($item->delivery_man_id);

                $storage[] = [
                    'Delivery Man Info' => $dm ? ($dm->f_name . ' ' . $dm->l_name) : '-',
                    'User Type'         => $item->user_type,
                    'Transaction ID'    => $item->transaction_id ?? '',
                    'Debit'             => Helpers::set_symbol($item->debit),
                    'Credit'            => Helpers::set_symbol($item->credit),
                    'Transaction Type'  => $item->transaction_type,
                    'Date'              => date('d M Y H:i:s', strtotime($item->created_at)),
                ];
            }

            return (new FastExcel($storage))->download('Cash_In_Hand_Report_' . date('Ymd_His') . '.xlsx');

        } catch (\Exception $ex) {
            Toastr::warning('Export failed.');
            return back();
        }
    }



    /**
     * -----------------------------------------------------------------------------
     *  PRIVATE: Build Base Query for View & Export
     * -----------------------------------------------------------------------------
     */
    private function buildBaseQuery($delivery_man_id, $from, $to, $branch_id)
    {
        return DB::table('delivery_men as dm')
            ->join('delivery_man_transactions as dmt', 'dm.id', '=', 'dmt.delivery_man_id')

            // Date filter
            ->when($from && $to, function ($q) use ($from, $to) {
                $q->whereDate('dmt.created_at', '>=', $from)
                    ->whereDate('dmt.created_at', '<=', $to);
            })

            // Delivery man filter
            ->when($delivery_man_id && $delivery_man_id !== 'all', function ($q) use ($delivery_man_id) {
                $q->where('dmt.delivery_man_id', $delivery_man_id);
            })

            // Branch filter
            ->when($branch_id !== 'all', function ($q) use ($branch_id) {
                $q->where('dm.branch_id', $branch_id);
            });
    }
}
