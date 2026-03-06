<?php

namespace App\Http\Controllers\Branch;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\CancellationReason;
use App\Model\BusinessSetting;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use function App\CPU\translate;
use App\Model\Branch;
use App\Model\Admin;
use Illuminate\Validation\Rule;



class CancellationReasonsController extends Controller
{
    public function add_new()
    {
        $branchAdmin = auth('branch')->user();
    
        // Protect against unauthorized access
        if (!$branchAdmin) {
            abort(403, 'Unauthorized access');
        }
    
        // Get the current branch ID (assuming branch guard users represent branches)
        $branchId = $branchAdmin->id;
    
        // Fetch only the branch the admin belongs to
        $branches = Branch::where('id', $branchId)->get();
            
        $cancellations = CancellationReason::with('branch')->where('type','customer')
                        ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                            return $query->where('branch_id', $branch_id);
                        })->orderBy('created_at', 'asc')->paginate(Helpers::pagination_limit());
        $delivery_cancellations = CancellationReason::with('branch')->where('type','delivery')
                        ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                            return $query->where('branch_id', $branch_id);
                        })->orderBy('created_at', 'asc')->paginate(Helpers::pagination_limit());
                        
        $order_transfer_reasons = CancellationReason::with('branch')->where('type','order_transfer')
                        ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                            return $query->where('branch_id', $branch_id);
                        })->orderBy('created_at', 'asc')->paginate(Helpers::pagination_limit());
        $cancellation_reason_status = BusinessSetting::where('type', 'cancellation_reasons')->first('value');
        $remove_flag = Helpers::get_business_settings('remove_flag') ?? 0;
        return view('branch-views.business-settings.cancellation-reasons.cancellation-reason-index', compact('cancellations','cancellation_reason_status','delivery_cancellations', 'branches', 'remove_flag', 'order_transfer_reasons'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'branch_id' => 'required',
            'type'      => 'required',
    
            'reason' => [
                'required',
                'string',
                'max:255',
                Rule::unique('cancellation_reasons')
                    ->where(function ($q) use ($request) {
                        return $q
                            ->where('branch_id', $request->branch_id)
                            ->where('type', $request->type)
                            ->whereRaw('LOWER(reason) = ?', [strtolower($request->reason)]);
                    }),
            ],
    
        ], [
            'branch_id.required' => 'Branch is required.',
            'reason.required'    => 'Reason is required.',
            'reason.unique'      => 'This reason already exists for this branch & type.',
            'type.required'      => 'Reason type is required.',
        ]);
    
        // Save original reason text without modifying case
        DB::table('cancellation_reasons')->insert([
            'branch_id'  => $request->branch_id,
            'reason'     => trim($request->reason),
            'type'       => $request->type,
            'created_at' => now(),
            'updated_at' => now(),
            'status'     => 1,
        ]);
    
        Toastr::success(translate('Reason added successfully!'));
        return back();
    }

    public function edit($id)
    {
        // Get the authenticated branch admin
        $branchAdmin = auth('branch')->user();
    
        // Protect against unauthorized access
        if (!$branchAdmin) {
            abort(403, 'Unauthorized access');
        }
    
        // Get the current branch ID (assuming branch guard users represent branches)
        $branchId = $branchAdmin->id;
    
        // Fetch only the branch the admin belongs to
        $branches = Branch::where('id', $branchId)->get();
            
        $cancellations = CancellationReason::where(['id' => $id])->first();
        return view('branch-views.business-settings.cancellation-reasons.cancellation-reason-edit', compact('cancellations', 'branches'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'branch_id' => 'required',
            'type'      => 'required',
    
            'reason' => [
                'required',
                'string',
                'max:255',
    
                Rule::unique('cancellation_reasons')
                    ->ignore($id)
                    ->where(function ($q) use ($request) {
                        return $q->where('branch_id', $request->branch_id)
                                 ->where('type', $request->type)
                                 ->whereRaw('LOWER(reason) = ?', [strtolower($request->reason)]);
                    }),
            ],
        ], [
            'branch_id.required' => 'Branch is required.',
            'type.required'      => 'Type is required.',
            'reason.required'    => 'Reason is required.',
            'reason.unique'      => 'This reason already exists for this branch & type.',
        ]);
    
        // Update record (keep original case)
        DB::table('cancellation_reasons')
            ->where('id', $id)
            ->update([
                'branch_id' => $request->branch_id,
                'type'      => $request->type,
                'reason'    => trim($request->reason),   // save original case
                'status'    => 1,
                'updated_at'=> now(),
            ]);
    
        Toastr::success(translate('Cancellation reason updated successfully!'));
        return redirect()->route('branch.business-settings.delivery-cancellation-reasons.add-new');
    }

    // public function status(Request $request)
    // {
    //     $cancel_reason = CancellationReason::find($request->id);
    //     $cancel_reason->status = $request->status;
    //     $cancel_reason->save();
    //     Toastr::success(translate('reason status updated!'));
    //     return response()->json(['success'=>1]);
    // }

    // public function delete(Request $request)
    // {
    //     $cancel_reason = CancellationReason::find($request->id);
    //     $cancel_reason->delete();
    //     Toastr::success(translate('Cancellation reason removed!'));
    //     return back();
    // }
    
    public function status(Request $request)
    {
        $request->validate([
            'id'     => 'required|integer|exists:cancellation_reasons,id',
            'status' => 'required|boolean',
        ]);
    
        $cancel_reason = CancellationReason::findOrFail($request->id);
        $cancel_reason->status = $request->status;
        $cancel_reason->save();
    
        //Toastr::success(translate($cancel_reason->type . ' reason status updated!'));
    
        return response()->json(['status' => true ,'message' => translate($cancel_reason->type . ' reason status updated!')]);
    }
    
    public function delete(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:cancellation_reasons,id',
        ]);
    
        $cancel_reason = CancellationReason::findOrFail($request->id);
        $type = $cancel_reason->type;
    
        $cancel_reason->delete();
    
        Toastr::success(translate($type . ' reason removed!'));
    
        return redirect()->back();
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
