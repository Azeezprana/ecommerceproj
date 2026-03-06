<?php

namespace App\Http\Controllers\Branch;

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
use App\Model\Admin;




class TimeSlotController extends Controller
{
   
    public function add_new()
    {
        $branchAdmin = Branch::find(auth('branch')->id());

        // Protect against unauthorized access
        if (!$branchAdmin) {
            abort(403, 'Unauthorized access');
        }

        // Get the current branch ID (assuming branch guard users represent branches)
        $branch_id = $branchAdmin->id;
    
        // Fetch only the branch the admin belongs to
        $branches = Branch::where('id', $branch_id)->get();
        
        /**
         * -------------------------------------------------------
         * Common TimeSlot Query Builder
         * -------------------------------------------------------
         */
        $baseTimeSlotQuery = function ($type, $areaCondition) use ($branchId) {
            return TimeSlot::with('branch')
                ->where('time_slot_type', $type)
                ->where($areaCondition)
                ->when($branchId !== 'all', function ($query) use ($branchId) {
                    $query->where('branch_id', $branchId);
                })
                ->orderBy('start_time', 'asc');
        };
    
        /**
         * -------------------------------------------------------
         * Time Slot Collections
         * -------------------------------------------------------
         */
        $timeSlots = $baseTimeSlotQuery('customer', fn ($q) => $q->whereNull('area'))
            ->paginate(Helpers::pagination_limit());
    
        $deliverytimeSlots = $baseTimeSlotQuery('self_pickup', fn ($q) => $q->whereNull('area'))
            ->paginate(Helpers::pagination_limit());
    
        $areatimeSlots = $baseTimeSlotQuery('customer', fn ($q) => $q->whereNotNull('area'))
            ->paginate(Helpers::pagination_limit());
    
        $self_pickup_time_slots = $baseTimeSlotQuery('self_pickup', fn ($q) => $q->whereNull('area'))
            ->paginate(Helpers::pagination_limit());
    
        $self_pickup_area_wise_slots = $baseTimeSlotQuery('self_pickup', fn ($q) => $q->whereNotNull('area'))
            ->paginate(Helpers::pagination_limit());
    
        /**
         * -------------------------------------------------------
         * All Slots (for frontend duplicate check)
         * -------------------------------------------------------
         */
        $allTimeSLots = TimeSlot::select(
            'start_time',
            'end_time',
            'branch_id',
            'time_slot_type',
            'area'
        )->get();
    
        /**
         * -------------------------------------------------------
         * Business Settings & Static Data
         * -------------------------------------------------------
         */
        $time_slot_restriction_status = BusinessSetting::where(
            'type',
            'delivery_time_slot_restriction'
        )->first();
    
        $areas = UAE_AREA_CODES;
    
        /**
         * -------------------------------------------------------
         * View
         * -------------------------------------------------------
         */
        return view(
            'branch-views.business-settings.timeSlot.time-slot-index',
            compact(
                'timeSlots',
                'deliverytimeSlots',
                'areatimeSlots',
                'self_pickup_time_slots',
                'self_pickup_area_wise_slots',
                'time_slot_restriction_status',
                'branches',
                'areas',
                'allTimeSLots'
            )
        );
    }
    
   
    
    public function store(Request $request)
    {
        if ($request->area_wise == "Area Wise") {
            $request->validate([
                'branch_id' => 'required',
                'type' => 'required',
                'area' => 'required',
                'days' => 'required|array',
                'start_time' => 'required',
                'end_time'   => 'required|after:start_time',
                'minimum_order_qty' => 'required',
            ]);
        } else {
            $request->validate([
                'branch_id' => 'required',
                'type' => 'required',
                'start_time' => 'required',
                'end_time'   => 'required|after:start_time',
                'minimum_order_qty' => 'required',
            ]);
        }
    
        try {
    
            // ⏱ Normalize times
            $start_time = date('H:i', strtotime($request->start_time));
            $end_time   = date('H:i', strtotime($request->end_time));
    
            $cut_off_time = $request->cut_off_time;
            $minimum_order_qty = $request->minimum_order_qty;
            $type = $request->type;
            $area = $request->area ?? null;
            $days = $request->days ? json_encode($request->days) : null;
            $branch_id = $request->branch_id ?? 1;
    
            // 🔎 DUPLICATE CHECK (creation)
            $duplicateExists = TimeSlot::where('time_slot_type', $type)
                ->where('branch_id', $branch_id)
                ->when($area !== null, function ($q) use ($area) {
                    $q->where('area', $area);
                }, function ($q) {
                    $q->whereNull('area');
                })
                ->where('start_time', $start_time)
                ->where('end_time', $end_time)
                ->exists();
    
            if ($duplicateExists) {
                Toastr::error(translate('This time slot already exists.'));
                return back();
            }
    
            // ✅ INSERT
            DB::table('time_slots')->insert([
                'start_time'     => $start_time,
                'end_time'       => $end_time,
                'cut_off_time'   => $cut_off_time,
                'date'           => date('Y-m-d'),
                'status'         => 1,
                'created_at'     => now(),
                'updated_at'     => now(),
                'min_order_qty'  => $minimum_order_qty,
                'time_slot_type' => $type,
                'area'           => $area,
                'days'           => $days,
                'branch_id'      => $branch_id
            ]);
    
            Toastr::success(translate('Time Slot added successfully!'));
            return back();
    
        } catch (\Exception $ex) {
            return $ex->getMessage();
        }
    }
    
    
    
    public function edit($id)
    {
        $branchAdmin = Branch::find(auth('branch')->id());

        // Protect against unauthorized access
        if (!$branchAdmin) {
            abort(403, 'Unauthorized access');
        }

        // Get the current branch ID (assuming branch guard users represent branches)
        $branch_id = $branchAdmin->id;
    
        // Fetch only the branch the admin belongs to
        $branches = Branch::where('id', $branch_id)->get();
            
        /**
         * -------------------------------------------------------
         * Current Time Slot
         * -------------------------------------------------------
         */
        $timeSlot = TimeSlot::find($id);
        if (!$timeSlot) {
            abort(404, 'Time slot not found');
        }
    
        /**
         * -------------------------------------------------------
         * All Slots (for frontend duplicate validation)
         * IMPORTANT: include `id`
         * -------------------------------------------------------
         */
        $allTimeSlots = TimeSlot::select(
            'id',
            'start_time',
            'end_time',
            'branch_id',
            'time_slot_type',
            'area'
        )->get();
    
        /**
         * -------------------------------------------------------
         * Static Data
         * -------------------------------------------------------
         */
        $areas = UAE_AREA_CODES;
    
        /**
         * -------------------------------------------------------
         * View
         * -------------------------------------------------------
         */
        return view(
            'branch-views.business-settings.timeSlot.time-slot-edit',
            compact('timeSlot', 'areas', 'branches', 'allTimeSlots')
        );
    }

   
    
    public function update(Request $request, $id)
    {
        if ($request->area_wise == "Area Wise") {
            $request->validate([
                'branch_id' => 'required',
                'type' => 'required',
                'area' => 'required',
                'days' => 'required|array',
                'start_time' => 'required',
                'end_time'   => 'required|after:start_time',
                'minimum_order_qty' => 'required',
            ]);
        } else {
            $request->validate([
                'branch_id' => 'required',
                'type' => 'required',
                'start_time' => 'required',
                'end_time'   => 'required|after:start_time',
                'minimum_order_qty' => 'required',
            ]);
        }
    
        try {
    
            $start_time = date('H:i', strtotime($request->start_time));
            $end_time   = date('H:i', strtotime($request->end_time));
            $cut_off_time = $request->cut_off_time;
            $minimum_order_qty = $request->minimum_order_qty;
            $type = $request->type;
            $area = $request->area ?? null;
            $days = $request->days ? json_encode($request->days) : null;
            $branch_id = $request->branch_id ?? 1;
    
            // 🔍 Current slot
            $currentSlot = TimeSlot::find($id);
            if (!$currentSlot) {
                Toastr::error(translate('Time slot not found.'));
                return back();
            }
    
            // 🔎 DUPLICATE CHECK (exclude current ID)
            $duplicateExists = TimeSlot::where('time_slot_type', $type)
                ->where('branch_id', $branch_id)
                ->when($area !== null, function ($q) use ($area) {
                    $q->where('area', $area);
                }, function ($q) {
                    $q->whereNull('area');
                })
                ->where('start_time', $start_time)
                ->where('end_time', $end_time)
                ->where('id', '!=', $id)
                ->exists();
    
            if ($duplicateExists) {
                Toastr::error(translate('This time slot already exists.'));
                return back();
            }
    
            // ✅ UPDATE SLOT
            DB::table('time_slots')->where('id', $id)->update([
                'start_time'     => $start_time,
                'end_time'       => $end_time,
                'cut_off_time'   => $cut_off_time,
                'date'           => date('Y-m-d'),
                'status'         => 1,
                'updated_at'     => now(),
                'min_order_qty'  => $minimum_order_qty,
                'time_slot_type' => $type,
                'area'           => $area,
                'days'           => $days,
                'branch_id'      => $branch_id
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
