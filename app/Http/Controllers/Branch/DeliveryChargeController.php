<?php

namespace App\Http\Controllers\Branch;

use App\CPU\Helpers;
use App\CPU\BackEndHelper;
use App\Http\Controllers\Controller;
use App\Model\DeliveryCharge;
use App\Model\Branch;
use App\Model\BusinessSetting;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use function App\CPU\translate;
use Session;




class DeliveryChargeController extends Controller
{
    

    public function store(Request $request)
    {
        $request->validate([
            'from_kms' => 'required',
            'to_kms' => 'required',
            'kms_delivery_charge' => 'required',
        ],
        [
            'from_kms.required' => \App\CPU\translate('From KMS Field is required while shipping method is active'),
            'to_kms.required' => \App\CPU\translate('End KMS Field is required while shipping method is active'),
            'kms_delivery_charge.required' => \App\CPU\translate('Delivery Charge Is Required...!'),
        ]);
        
        try{
            $start_time=$request->from_kms;
            $end_time=$request->to_kms;
            $d_charge = $request->kms_delivery_charge??1;
            
            $slots = DeliveryCharge::latest()->get(['from_kms', 'to_kms','delivery_charge','branch_id']);
            foreach ($slots as $slot) {
                $exist_start = $slot->from_kms;
                $exist_end = $slot->to_kms;
    
                if(($start_time >= $exist_start && $start_time <= $exist_end) || ($end_time >= $exist_start && $end_time <= $exist_end)) {
                    Toastr::error(translate('Delivery KMS overlaps with existing Delivery Charge...'));
                    return back();
                }
                if(($exist_start >= $start_time && $exist_start <= $end_time) || ($exist_end >= $start_time && $exist_end <= $end_time)) {
                    Toastr::error(translate('Delivery KMS overlaps with existing Delivery Charge!!!'));
                    return back();
                }
            }
            
            DB::table('delivery_charges')->insert([
                'from_kms' => $start_time,
                'to_kms'   => $end_time,
                'delivery_charge' => BackEndHelper::currency_to_usd($d_charge),
                'status'     => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    
            Toastr::success(translate('Delivery Charge added successfully!'));
            return back();
        } catch(\Exception $ex){
            return $ex->getMessage();
        }
            
            
    }
    
    public function delete(Request $request)
    {
        $deliveryCharge = DeliveryCharge::find($request->id);
        $deliveryCharge->delete();
        Toastr::success(translate('Delivery Charge removed!'));
        return back();
    }

    public function edit($id)
    {
        $deliveryCharges = DeliveryCharge::where(['id' => $id])->first();
        return view('branch-views.business-settings.timeSlot.time-slot-edit', compact('deliveryCharges'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'edit_from_kms' => 'required',
            'edit_to_kms' => 'required',
            'edit_delivery_charge' => 'required',
            // 'edit_branch_id' => 'required',
        ],
        [
            'edit_from_kms.required' => \App\CPU\translate('From KMS Field is required while shipping method is active'),
            'edit_to_kms.required' => \App\CPU\translate('End KMS Field is required while shipping method is active'),
            'edit_delivery_charge.required' => \App\CPU\translate('Delivery Charge Is Required...!'),
            // 'edit_branch_id.required' => \App\CPU\translate('Branch Id Is Required..!'),
        ]);
        
        

        $from_kms=$request->edit_from_kms;
        $to_kms=$request->edit_to_kms;
        // $branch_id = $request->edit_branch_id??1;
        $d_charge = $request->edit_delivery_charge??1;
        $slots = DeliveryCharge::where('id', '!=', $request->edit_id)->latest()
        ->get(['from_kms', 'to_kms','delivery_charge','branch_id']);
        //$slots = DeliveryCharge::where('id', '!=', $id)->get(['from_kms', 'to_kms']);
        
        foreach ($slots as $slot) {
            $exist_start = $slot->from_kms;
            $exist_end = $slot->to_kms;
            if(($from_kms >= $exist_start && $from_kms <= $exist_end) || ($to_kms >= $exist_start && $to_kms <= $exist_end)) {
                Toastr::error(translate('Delivery Charge overlaps with existing timeslot...'));
                return back();
            }
            if(($exist_start >= $from_kms && $exist_start <= $to_kms) || ($exist_end >= $from_kms && $exist_end <= $to_kms)) {
                Toastr::error(translate('Delivery Charge overlaps with existing timeslot!!!'));
                return back();
            }
        }
        
        DB::table('delivery_charges')->where(['id' => $request->edit_id])->update([
            'from_kms' => $from_kms,
            'to_kms'   => $to_kms,
            'delivery_charge'  => BackEndHelper::currency_to_usd($d_charge),
            'status'     => 1,
            'updated_at' => now(),
            // 'branch_id'  => $branch_id,
        ]);

        Toastr::success(translate('Delivery Charge updated successfully!'));
        return back();
        
    }

    public function status(Request $request)
    {
        $deliveryCharge = DeliveryCharge::find($request->id);
        $deliveryCharge->status = $request->status;
        $deliveryCharge->save();
        Toastr::success(translate('Delivery Charge status updated!'));
        return response()->json(['status'=>1,'message'=>'Delivery Charge status updated!']);
    }

    
}
