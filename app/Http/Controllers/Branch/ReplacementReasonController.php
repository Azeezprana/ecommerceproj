<?php

namespace App\Http\Controllers\Branch;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\ReplacementReason;
use App\Model\BusinessSetting;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use function App\CPU\translate;
use Illuminate\Validation\Rule;

class ReplacementReasonController extends Controller
{
    // public function add_new()
    // {
    //     $cancellations = ReplacementReason::orderBy('created_at', 'asc')->get();
    //     $cancellation_reason_status = BusinessSetting::where('type', 'replacement_or_exchange_reasons')->first('value');

    //     return view('branch-views.business-settings.replacement-reasons.replacement-reasons-index', compact('cancellations','cancellation_reason_status'));
    // }
    
    public function add_new(Request $request)
    {
        // Replacement Reasons
        $replacementQuery = ReplacementReason::where('type', 'replacement')->orderBy('created_at', 'desc');
        if ($request->filled('search_replacement')) {
            $replacementQuery->where('reason', 'like', "%{$request->search_replacement}%");
        }
        $replacement_reasons = $replacementQuery->paginate(Helpers::pagination_limit());
    
        // Refund Reasons
        $refundQuery = ReplacementReason::where('type', 'refund')->orderBy('created_at', 'desc');
        if ($request->filled('search_refund')) {
            $refundQuery->where('reason', 'like', "%{$request->search_refund}%");
        }
        $refund_reasons = $refundQuery->paginate(Helpers::pagination_limit());
    
        $reason_status = BusinessSetting::where('type', 'replacement_or_exchange_reasons')->first('value');
    
        return view('branch-views.business-settings.replacement-reasons.replacement-reasons-index',
            compact('replacement_reasons', 'refund_reasons', 'reason_status'));
    }



    public function store(Request $request)
    {
        $request->validate([
            'type'   => 'required|in:refund,replacement',
            'reason' => [
                'required',
                'string',
                'max:50',
                Rule::unique('replacement_reasons')->where(function ($query) use ($request) {
                    return $query->where('type', $request->type);
                }),
            ],
        ]);
        
        DB::table('replacement_reasons')->insert([
            'type'       => $request->type,
            'reason'     => $request->reason,
            'status'     => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    
        Toastr::success(translate('reason_added_successfully!'));
        return back();
    }


    public function edit($id)
    {
        $cancellations = ReplacementReason::where(['id' => $id])->first();
        return view('branch-views.business-settings.replacement-reasons.replacement-reasons-edit', compact('cancellations'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'type' => 'required|in:refund,replacement',
            'reason' => [
                'required',
                Rule::unique('replacement_reasons')->where(function ($query) use ($request) {
                    return $query->where('type', $request->type);
                })->ignore($id),
            ],
        ]);
        
        DB::table('replacement_reasons')->where('id', $id)->update([
            'reason'     => $request->reason,
            'type'       => $request->type,   // ✅ update type as well
            'status'     => 1,                // keep as-is or make editable via $request->status
            'updated_at' => now(),
        ]);
    
        Toastr::success(translate('Reason updated successfully!'));
        return redirect()->route('branch.business-settings.replacement-reasons.add-new');
    }


    public function status(Request $request)
    {
        
        $reason = ReplacementReason::find($request->id);
        if ($reason) {
            $reason->status = $request->status;
            $reason->save();
    
            return response()->json([
                'status'  => true,
                'message' => translate('reason_status_updated!')
            ]);
        }
    
        return response()->json([
            'status'  => false,
            'message' => translate('reason_not_found')
        ], 404);
    }


    public function delete(Request $request)
    {
        $reason = ReplacementReason::find($request->id);
        $reason->delete();
        Toastr::success(translate('reason_removed_successfully!'));
        return back();
    }
    
    public function RelacementOrExchangeReasonsStatusChange(Request $request)
    {
        BusinessSetting::updateOrInsert(
            ['type' => 'replacement_or_exchange_reasons'], // condition
            [
                'value'      => $request->status,
                'updated_at' => now()
            ]
        );
    
        return [
            'message' => \App\CPU\translate('Refund/Replacement_Reason_status_updated'),
            'status'  => true,
        ];
    }

}
