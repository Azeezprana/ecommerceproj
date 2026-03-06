<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\CancellationReason;
use App\Model\BusinessSetting;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use function App\CPU\translate;




class CancellationReasonsController extends Controller
{
    public function add_new()
    {
        $cancellations = CancellationReason::where('type','customer')->orderBy('created_at', 'asc')->paginate(10);
        $delivery_cancellations = CancellationReason::where('type','delivery')->orderBy('created_at', 'asc')->paginate(10);
        $cancellation_reason_status = BusinessSetting::where('type', 'cancellation_reasons')->first('value');

        return view('admin-views.business-settings.cancellation-reasons.cancellation-reason-index', compact('cancellations','cancellation_reason_status','delivery_cancellations'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'reason' => 'required',
            'type'   => 'required'
        ]);

        $reason = $request->reason;
        

        DB::table('cancellation_reasons')->insert([
            'reason' => $reason,
            'type'   => $request->type,
            'created_at' => now(),
            'updated_at' => now(),
            'status' => 1,
        ]);

        Toastr::success(translate('Reason added successfully!'));
        return back();
    }

    public function edit($id)
    {
        $cancellations = CancellationReason::where(['id' => $id])->first();
        return view('admin-views.business-settings.cancellation-reasons.cancellation-reason-edit', compact('cancellations'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required',
            'type'   => 'required'
        ]);
        $reason = $request->reason;
        

        DB::table('cancellation_reasons')->where(['id' => $id])->update([
            'type'   => $request->type,
            'reason' => $request->reason,
            'status'     => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Toastr::success(translate('Cancellation reason updated successfully!'));
        return redirect()->route('admin.business-settings.delivery-cancellation-reasons.add-new');
    }

    public function status(Request $request)
    {
        $cancel_reason = CancellationReason::find($request->id);
        $cancel_reason->status = $request->status;
        $cancel_reason->save();
        Toastr::success(translate('Cancellation reason status updated!'));
        return response()->json(['success'=>1]);
    }

    public function delete(Request $request)
    {
        $cancel_reason = CancellationReason::find($request->id);
        $cancel_reason->delete();
        Toastr::success(translate('Cancellation reason removed!'));
        return back();
    }
    
    public function cacellationReasonsStatusChange(Request $request){
        $cancellation_reasons = BusinessSetting::where('type','cancellation_reasons')->first();
        if (isset($cancellation_reasons)) {
            BusinessSetting::where(['type' => 'cancellation_reasons'])->update(['value' => $request->status]);
        } else {
            BusinessSetting::insert([
                'type' => 'cancellation_reasons',
                'value' => $request->status,
                'updated_at' => now()
            ]);
        }
        return [
            'message' => \App\CPU\translate('cancellation_reasons_status_changed_successfully'),
            'status' => true,
        ];
    }
}
