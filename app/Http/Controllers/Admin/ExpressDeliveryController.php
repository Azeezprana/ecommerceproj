<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use App\Model\ExpressDelivery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;



class ExpressDeliveryController extends Controller
{
    /**
     * Display express delivery settings per branch.
     */
    public function index()
    {
        $branch_id = Session::get('admin_branch_id') ?? 1;

        if($branch_id == 'all'){
            $branch_id = 1;
        }

        // If branch is "All" (0), you can decide to show global settings or per-branch
        $expressDelivery = ExpressDelivery::where('branch_id', $branch_id)->first();

        return view('admin-views.business-settings.express-delivery-info', compact('expressDelivery', 'branch_id'));
    }

    /**
     * Update or create express delivery settings per branch.
     */
    public function update(Request $request)
    {
        $request->validate([
            'express_delivery' => 'required|in:0,1',
        ]);

        // Only validate additional fields if express delivery is ON
        if ($request->express_delivery == 1) {
            $request->validate([
                'delivery_order_timeline_in_minutes' => 'required|integer|min:5',
                'express_delivery_amount' => 'required|numeric|min:0',
                'express_order_start_time' => 'required|date_format:H:i',
                'express_order_end_time' => 'required|date_format:H:i|after:express_order_start_time',
            ]);
        }

        $branch_id = Session::get('admin_branch_id') ?? 1;
        if($branch_id == 'all'){
            $branch_id = 1;
        }

        try {
            DB::beginTransaction();

            ExpressDelivery::updateOrCreate(
                ['branch_id' => $branch_id],
                [
                    'express_delivery' => $request->express_delivery,
                    'delivery_order_timeline_in_minutes' => $request->delivery_order_timeline_in_minutes,
                    'express_delivery_amount' => $request->express_delivery_amount,
                    'express_order_start_time' => $request->express_order_start_time,
                    'express_order_end_time' => $request->express_order_end_time,
                ]
            );

            DB::commit();
            Toastr::success('Express Delivery settings updated successfully for this branch.');
        } catch (\Exception $e) {
            DB::rollBack();
            Toastr::error('Failed to update settings: ' . $e->getMessage());
        }

        return redirect()->back();
    }
}
