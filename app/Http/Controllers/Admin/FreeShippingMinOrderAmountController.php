<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use App\Model\FreeShippingMinOrderAmount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;



class FreeShippingMinOrderAmountController extends Controller
{
    public function index()
    {
        $branch_id = Session::get('admin_branch_id') ?? 1;
        if($branch_id == 'all'){
            $branch_id = 1;
        }

        $record = FreeShippingMinOrderAmount::where('branch_id', $branch_id)->first();

        $free_delivery_order_amount = $record ? $record->free_delivery_order_amount : 0;

        return view('admin-views.business-settings.free-shipping-min-order-amount', compact('free_delivery_order_amount'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'free_delivery_order_amount' => 'required|numeric|min:0',
        ]);

        $branch_id = Session::get('admin_branch_id') ?? 1;
        if($branch_id == 'all'){
            $branch_id = 1;
        }

        try {
            DB::beginTransaction();

            FreeShippingMinOrderAmount::updateOrCreate(
                ['branch_id' => $branch_id],
                [
                    'free_delivery_order_amount' => $request->free_delivery_order_amount,
                    'status' => 1,
                ]
            );

            DB::commit();
            Toastr::success('Free Shipping Minimum Order Amount updated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            Toastr::error('Update failed: ' . $e->getMessage());
        }

        return back();
    }
}
