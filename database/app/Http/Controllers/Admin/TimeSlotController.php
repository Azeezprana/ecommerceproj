<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\TimeSlot;
use App\Model\Branch;
use App\Model\BusinessSetting;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use function App\CPU\translate;
use Session;




class TimeSlotController extends Controller
{
    // public function add_new()
    // {
        
    //     $timeSlots = TimeSlot::where('time_slot_type','customer')->orderBy('start_time', 'asc')->paginate(10);
    //     $deliverytimeSlots = TimeSlot::where('time_slot_type','delivery')->orderBy('start_time', 'asc')->paginate(10);
    //     $time_slot_restriction_status = BusinessSetting::where('type', 'delivery_time_slot_restriction')->first('value');

    //     return view('admin-views.business-settings.timeSlot.time-slot-index', compact('timeSlots','time_slot_restriction_status','deliverytimeSlots'));
    // }
    
    public function add_new()
    {
        
        $timeSlots = TimeSlot::whereNull('area')->where('time_slot_type','customer')->orderBy('start_time', 'asc')->paginate(10);
        $deliverytimeSlots = TimeSlot::whereNull('area')->where('time_slot_type','self_pickup')->orderBy('start_time', 'asc')->paginate(10);
        $areatimeSlots = TimeSlot::whereNotNull('area')->where('time_slot_type','customer')->orderBy('start_time', 'asc')->paginate(10);
        $self_pickup_time_slots = TimeSlot::whereNull('area')->where('time_slot_type','self_pickup')->orderBy('start_time', 'asc')->paginate(10);
        $self_pickup_area_wise_slots = TimeSlot::whereNotNull('area')->where('time_slot_type','self_pickup')->orderBy('start_time', 'asc')->paginate(10);
        $time_slot_restriction_status = BusinessSetting::where('type', 'delivery_time_slot_restriction')->first('value');
        $areas = UAE_AREA_CODES;
        return view('admin-views.business-settings.timeSlot.time-slot-index', compact('timeSlots','time_slot_restriction_status','deliverytimeSlots','areatimeSlots','areas', 'self_pickup_time_slots', 'self_pickup_area_wise_slots'));
    }
    
    public function store(Request $request)
    {
        if ($request->area_wise == "Area Wise") {
            $request->validate([
                'type' => 'required',
                'area' => 'required',
                'days' => 'required|array',
                'start_time' => 'required',
                'end_time'   => 'required|after:start_time',
                'minimum_order_qty' => 'required',
            ]);
        } else {
            $request->validate([
                'type' => 'required',
                'start_time' => 'required',
                'end_time'   => 'required|after:start_time',
                'minimum_order_qty' => 'required',
            ]);
        }
        
        try {
            $start_time = $request->start_time;
            $end_time = $request->end_time;
            $cut_off_time = $request->cut_off_time;
            $minimum_order_qty = $request->minimum_order_qty;
            $type = $request->type;
            $area = $request->area ?? NULL;
            $days = $request->days ? json_encode($request->days) : null; // Fix here
    
            // Time overlap check
            // $existingSlots = TimeSlot::whereNull('area')->where([
            //     'time_slot_type' => $type
            // ]);
    
            // // If it's area-wise slots, add area check to the overlap validation
            // if ($area) {
            //     $existingSlots->where('area', $area);
            // }
    
            // $existingSlots = $existingSlots->get();
            
            $query = TimeSlot::where('time_slot_type', $type);
            if ($area !== null) {
                $query->where('area', $area);
            } else {
                $query->whereNull('area');
            }
            
            $existingSlots = $query->get();
    
            foreach ($existingSlots as $slot) {
                $exist_start = date('H:i', strtotime($slot->start_time));
                $exist_end = date('H:i', strtotime($slot->end_time));
    
                // Check if the new time slot overlaps with existing ones
                if (
                    ($start_time >= $exist_start && $start_time < $exist_end) || 
                    ($end_time > $exist_start && $end_time <= $exist_end) || 
                    ($start_time < $exist_start && $end_time > $exist_end)
                ) {
                    Toastr::error(translate('Time slot overlaps with existing timeslot...'));
                    return back();
                }
            }
    
            DB::table('time_slots')->insert([
                'start_time' => $start_time,
                'end_time'   => $end_time,
                'cut_off_time'   => $cut_off_time,
                'date'       => date('Y-m-d'),
                'status'     => 1,
                'created_at' => now(),
                'updated_at' => now(),
                'min_order_qty' => $minimum_order_qty,
                'time_slot_type' => $type,
                'area'      => $area,
                'days'     => $days  // Now storing as JSON
            ]);
    
            Toastr::success(translate('Time Slot added successfully!'));
            return back();
        } catch (\Exception $ex) {
            return $ex->getMessage();
        }
    }
    
    // public function store(Request $request)
    // {
    //     $request->validate([
    //         // 'branch_id' => 'required',
    //         'type' => 'required',
    //         'start_time' => 'required',
    //         'end_time'   => 'required|after:start_time',
    //         'minimum_order_qty' => 'required',
            
    //     ]);

    //     $start_time = $request->start_time;
    //     $end_time = $request->end_time;
    //     $minimum_order_qty = $request->minimum_order_qty;
    //     //$branch_id = $request->branch_id;
    //     $type = $request->type;
    //     //time overlap check
    //     $slots = TimeSlot::latest()->get(['start_time', 'end_time','min_order_qty','branch_id','time_slot_type']);

    //     foreach ($slots as $slot) {
    //         $exist_start = date('H:i', strtotime($slot->start_time));
    //         $exist_end = date('H:i', strtotime($slot->end_time));

    //         if(($start_time >= $exist_start && $start_time <= $exist_end) || ($end_time >= $exist_start && $end_time <= $exist_end)) {
    //             Toastr::error(translate('Time slot overlaps with existing timeslot...'));
    //             return back();
    //         }
    //         if(($exist_start >= $start_time && $exist_start <= $end_time) || ($exist_end >= $start_time && $exist_end <= $end_time)) {
    //             Toastr::error(translate('Time slot overlaps with existing timeslot!!!'));
    //             return back();
    //         }
    //     }

    //     DB::table('time_slots')->insert([
    //         'start_time' => $start_time,
    //         'end_time'   => $end_time,
    //         'date'       => date('Y-m-d'),
    //         'status'     => 1,
    //         'created_at' => now(),
    //         'updated_at' => now(),
    //         'min_order_qty' => $minimum_order_qty,
    //         // 'branch_id'  => $branch_id,
    //         'time_slot_type' => $type,
    //     ]);

    //     Toastr::success(translate('Time Slot added successfully!'));
    //     return back();
    // }

    public function edit($id)
    {
        $timeSlots = TimeSlot::where(['id' => $id])->first();
        $areas = UAE_AREA_CODES;
        return view('admin-views.business-settings.timeSlot.time-slot-edit', compact('timeSlots', 'areas'));
    }

    // public function update(Request $request, $id)
    // {
    //     $request->validate([

    //         'start_time' => 'required',
    //         'end_time'   => 'required|after:start_time',
    //         'minimum_order_qty' => 'required',
    //         // 'branch_id' => 'required',

    //     ]);

    //     $start_time = $request->start_time;
    //     $end_time = $request->end_time;
    //     $minimum_order_qty = $request->minimum_order_qty??1;
    //     // $branch_id = $request->branch_id;
    //     $type = $request->type;
    //     $slots = TimeSlot::where('id', '!=', $id)->where(['time_slot_type'=>$type])->latest()
    //     ->get(['start_time', 'end_time','min_order_qty','branch_id','time_slot_type']);
    //     //$slots = TimeSlot::where('id', '!=', $id)->get(['start_time', 'end_time']);

    //     foreach ($slots as $slot) {
    //         $exist_start = date('H:i', strtotime($slot->start_time));
    //         $exist_end = date('H:i', strtotime($slot->end_time));
    //         if(($start_time >= $exist_start && $start_time <= $exist_end) || ($end_time >= $exist_start && $end_time <= $exist_end)) {
    //             Toastr::error(translate('Time slot overlaps with existing timeslot...'));
    //             return back();
    //         }
    //         if(($exist_start >= $start_time && $exist_start <= $end_time) || ($exist_end >= $start_time && $exist_end <= $end_time)) {
    //             Toastr::error(translate('Time slot overlaps with existing timeslot!!!'));
    //             return back();
    //         }
    //     }

    //     DB::table('time_slots')->where(['id' => $id])->update([
    //         'start_time' => $request->start_time,
    //         'end_time'   => $request->end_time,
    //         'date'       => date('Y-m-d'),
    //         'status'     => 1,
    //         'updated_at' => now(),
    //         'min_order_qty' => $minimum_order_qty,
    //         // 'branch_id'  => $branch_id,
    //         'time_slot_type' => $type,
    //     ]);

    //     Toastr::success(translate('Time Slot updated successfully!'));
    //     return redirect()->route('admin.business-settings.timeSlot.add-new');
    // }
    
    
    public function update(Request $request, $id)
    {
        if ($request->area_wise == "Area Wise") {
            $request->validate([
                'type' => 'required',
                'area' => 'required',
                'days' => 'required|array',
                'start_time' => 'required',
                'end_time'   => 'required|after:start_time',
                'minimum_order_qty' => 'required',
            ]);
        } else {
            $request->validate([
                'type' => 'required',
                'start_time' => 'required',
                'end_time'   => 'required|after:start_time',
                'minimum_order_qty' => 'required',
            ]);
        }
    
        try {
            
            $start_time = $request->start_time;
            $end_time = $request->end_time;
            $cut_off_time = $request->cut_off_time;
            $minimum_order_qty = $request->minimum_order_qty;
            $type = $request->type;
            $area = $request->area ?? NULL;
            $days = $request->days ? json_encode($request->days) : null; // Fix here
    
            // Get the current time slot being updated
            $currentSlot = TimeSlot::find($id);
    
            // If no slot found with the given ID, return an error
            if (!$currentSlot) {
                Toastr::error(translate('Time slot not found.'));
                return back();
            }
    
            // Time overlap check, excluding the current slot being updated
            $query = TimeSlot::where('time_slot_type', $type);
            if ($area !== null) {
                $query->where('area', $area);
            } else {
                $query->whereNull('area');
            }
            
            
    
            $existingSlots = $query->where('id', '!=', $id)->get();
    
            foreach ($existingSlots as $slot) {
                $exist_start = date('H:i', strtotime($slot->start_time));
                $exist_end = date('H:i', strtotime($slot->end_time));
    
                // Check if the new time slot overlaps with existing ones
                if (
                    ($start_time >= $exist_start && $start_time < $exist_end) || 
                    ($end_time > $exist_start && $end_time <= $exist_end) || 
                    ($start_time < $exist_start && $end_time > $exist_end)
                ) {
                    Toastr::error(translate('Time slot overlaps with existing timeslot...'));
                    return back();
                }
            }
    
            // Update the time slot
            DB::table('time_slots')->where(['id' => $id])->update([
                'start_time'     => $request->start_time,
                'end_time'       => $request->end_time,
                'cut_off_time'   => $cut_off_time,
                'date'           => date('Y-m-d'),
                'status'         => 1,
                'updated_at'     => now(),
                'min_order_qty'  => $minimum_order_qty,
                'time_slot_type' => $type,
                'area'           => $area,
                'days'           => $days  // Now storing as JSON
            ]);
            
    
            Toastr::success(translate('Time Slot updated successfully!'));
            return back();
        } catch (\Exception $ex) {
            return $ex->getMessage();
        }
    }

    public function status(Request $request)
    {
        $timeSlot = TimeSlot::find($request->id);
        $timeSlot->status = $request->status;
        $timeSlot->save();
        Toastr::success(translate('TimeSlot status updated!'));
        return response()->json(['status'=>1,'message'=>'TimeSlot status changed!']);
    }

    public function delete(Request $request)
    {
        $timeSlot = TimeSlot::find($request->id);
        $timeSlot->delete();
        Toastr::success(translate('Time Slot removed!'));
        return back();
    }
    
    
    public function timeSlotRestrictionStatusChange(Request $request){

        $time_slot_restriction_status = BusinessSetting::where('type','delivery_time_slot_restriction')->first();

        if (isset($time_slot_restriction_status)) {
            BusinessSetting::where(['type' => 'delivery_time_slot_restriction'])->update(['value' => $request->status]);
        } else {
            BusinessSetting::insert([
                'type' => 'delivery_time_slot_restriction',
                'value' => $request->status,
                'updated_at' => now()
            ]);
        }
        return [
            'message' => \App\CPU\translate('time_slot_status_changed_successfully'),
            'status' => true,
        ];
    }
}
