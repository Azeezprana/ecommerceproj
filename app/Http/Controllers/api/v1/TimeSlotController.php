<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use App\Model\DeliveryCharge;
use App\Model\TimeSlot; 
use Carbon\Carbon;
use function App\CPU\translate;
use Illuminate\Http\Request;
use App\CPU\Helpers;


class TimeSlotController extends Controller
{
    public function getTime_slot($branch_id)
    {
         try {
            return response()->json(TimeSlot::active()->where(['branch_id'=>$branch_id])->orderBy('start_time', 'asc')->get(), 200);
        } catch (\Exception $e) {
            return response()->json([], 200);
        }
    } 
    
    public function getDelivery_charges()
    {
        // return 123;
        try {
            $deliverycharge = DeliveryCharge::active()->get();
            return response()->json($deliverycharge);
    
        } catch (\Exception $e) {
            return response()->json([], 200);
        }
    }

    public function getTime_slot_index()
    {
        try {
            $data=[];
            $current_date=now()->format('Y-m-d');
            $tomorrow_date=date('Y-m-d', strtotime('+1 days'));
            $day_after_tomo_date=date('Y-m-d', strtotime('+2 days'));
            foreach(TimeSlot::active()->orderBy('start_time', 'asc')->get() as $timeSlots){
                $date_count = \App\Model\Order::where(['delivery_date' => $current_date, 'time_slot_id' => $timeSlots->id])->count();
                $tom_date_count = \App\Model\Order::where(['delivery_date' => $tomorrow_date, 'time_slot_id' => $timeSlots->id])->count();
                $day_aft_tom_date_count = \App\Model\Order::where(['delivery_date' => $day_after_tomo_date, 'time_slot_id' => $timeSlots->id])->count();
                if($timeSlots->min_order_qty > $date_count){


                    array_push($data,[
                        'id'=>TimeSlot::active()->where(['id'=>$timeSlots['id']])->orderBy('start_time', 'asc')->get(),
                        'date'=>now()->format('Y-m-d')
                    ]);

                }
                if($timeSlots->min_order_qty > $tom_date_count){


                    array_push($data,[
                        'id'=>TimeSlot::active()->where(['id'=>$timeSlots['id']])->orderBy('start_time', 'asc')->get(),
                        'date'=>date('Y-m-d', strtotime('+1 days'))
                    ]);

                }
                if($timeSlots->min_order_qty > $day_aft_tom_date_count){

                    array_push($data,[
                        'id'=>TimeSlot::active()->where(['id'=>$timeSlots['id']])->orderBy('start_time', 'asc')->get(),
                        'date'=>date('Y-m-d', strtotime('+2 days'))
                    ]);

                }
            }


            return response()->json($data, 200);
        } catch (\Exception $e) {
            return response()->json([], 200);
        }
    }
    
    public function get_type_based_time_slots(Request $request)
    {
        $type = $request->type == 'delivery' ? 'customer' : 'self_pickup';
        
        if ($request->has('area')) {
            $timeSlots = TimeSlot::active()
                ->where('time_slot_type', $type)
                ->whereNotNull('area')
                ->where('area', $request->area)
                ->orderBy('start_time', 'asc')
                ->get();
        } else {
            $timeSlots = TimeSlot::active()
                ->where('time_slot_type', $type)
                ->whereNull('area')
                ->orderBy('start_time', 'asc')
                ->get();
        }

        return response()->json($timeSlots, 200);
    }
    
    
    // public function get_slots_by_configuration(Request $request)
    // {
    //     $delivery_type = $request->delivery_type ?? 'customer';
    //     $express_order = $request->express_order ?? 0;
    //     $branch_id = $request->branch_id ?? 1;
    //     $selectedDate = $request->selected_date;
    //     $area = $request->area;
        
        
    //     $area_wise_time_slots = Helpers::get_business_settings('area_wise_time_slots') ?? 0;
    //     $time_slot_enable = Helpers::get_business_settings('delivery_time_slot_restriction') ?? 0;
    
    //     // Base query
    //     $timeSlotsQuery = TimeSlot::where('status', 1)
    //         ->where('branch_id', $branch_id)
    //         ->where('time_slot_type', $delivery_type);
    
    //     // Area wise / Non area wise slots
    //     if ($area_wise_time_slots == 1) {
    //         $timeSlotsQuery->whereNotNull('area');
    //     } else {
    //         $timeSlotsQuery->whereNull('area');
    //     }
    
    //     $timeSlots = $timeSlotsQuery->get();
    
    //     // If self-pickup or customer, we validate date
    //     if ($time_slot_enable == 1 && ($express_order == 0 || $express_order == null)) {
    
    //         if (empty($selectedDate)) {
    //             return response()->json(['message' => 'Select Delivery Date'], 403);
    //         }
    
    //         $selected_date = Carbon::parse($selectedDate)->format('Y-m-d');
    //         $current_date = Carbon::now()->format('Y-m-d');
    //         $current_time = Carbon::now();
    
    //         // Past date → everything closed
    //         if ($selected_date < $current_date) {
    //             foreach ($timeSlots as $slot) {
    //                 $slot->slot_status = "closed";
    //             }
    
    //             return response()->json([
    //                 "date" => $selected_date,
    //                 "delivery_type" => $delivery_type,
    //                 "time_slots" => $timeSlots
    //             ]);
    //         }
    
    //         // If same day → calculate active / disabled based on cutoff
    //         if ($selected_date == $current_date) {
    
    //             foreach ($timeSlots as $slot) {
    
    //                 $slot_start = Carbon::createFromFormat('H:i:s', $slot->start_time);
    
    //                 $cutoff_string = trim($slot->cut_off_time ?? '00:00:00');
    //                 [$h, $m, $s] = explode(':', $cutoff_string);
    
    //                 // Cutoff = start_time - cut_off_time
    //                 $cutoff_time = $slot_start->copy()
    //                     ->subHours((int)$h)
    //                     ->subMinutes((int)$m)
    //                     ->subSeconds((int)$s);
    
    //                 // Compare with current time
    //                 if ($current_time->gt($cutoff_time)) {
    //                     $slot->slot_status = "disabled";   // cutoff passed
    //                 } else {
    //                     $slot->slot_status = "active";     // available
    //                 }
    //             }
    
    //         } else {
    
    //             // Future date → all slots active
    //             foreach ($timeSlots as $slot) {
    //                 $slot->slot_status = "active";
    //             }
    //         }
    
    //         return response()->json([
    //             "date" => $selected_date,
    //             "delivery_type" => $delivery_type,
    //             "time_slots" => $timeSlots
    //         ]);
    //     }
    
    //     // If no time restrictions
    //     foreach ($timeSlots as $slot) {
    //         $slot->slot_status = "active";
    //     }
    
    //     return response()->json([
           
    //         "date" => $selectedDate,
    //         "delivery_type" => $delivery_type,
    //         "time_slots" => $timeSlots
    //     ]);
    // }
    
    // public function get_slots_by_configuration(Request $request)
    // {
    //     $delivery_type = $request->delivery_type ?? 'customer';
    //     $express_order = $request->express_order ?? 0;
    //     $branch_id     = $request->branch_id ?? 1;
    //     $selectedDate  = $request->selected_date;
    //     $area          = $request->area;
    
    //     $area_wise_time_slots = Helpers::get_business_settings('area_wise_time_slots') ?? 0;
    //     $time_slot_enable     = Helpers::get_business_settings('delivery_time_slot_restriction') ?? 0;
    
    //     // Base query
    //     $timeSlotsQuery = TimeSlot::where('status', 1)
    //         ->where('branch_id', $branch_id)
    //         ->where('time_slot_type', $delivery_type);
    
    //     // Area based slot handling
    //     if ($area_wise_time_slots == 1) {
    //         $timeSlotsQuery->whereNotNull('area');
    
    //         if ($area) {
    //             $timeSlotsQuery->where('area', $area);
    //         }
    //     } else {
    //         $timeSlotsQuery->whereNull('area');
    //     }
    
    //     $timeSlots = $timeSlotsQuery->get();
    
    //     /*
    //     |--------------------------------------------------------------------------
    //     | Generate Available Days List
    //     |--------------------------------------------------------------------------
    //     */
    
    //     // If area wise → generate one-month weekday-based days
    //     if ($area_wise_time_slots == 1 && $area) {
    
    //         $days = [];
    //         $today = Carbon::today();
    
    //         // Collect all weekdays from slots
    //         $allowedWeekdays = [];
    
    //         foreach ($timeSlots as $slot) {
    //             if (!empty($slot->weekdays)) {
    //                 $parts = explode(',', strtolower($slot->weekdays));
    //                 $allowedWeekdays = array_merge($allowedWeekdays, $parts);
    //             }
    //         }
    
    //         $allowedWeekdays = array_unique($allowedWeekdays);
    
    //         // Generate next 30 days
    //         for ($i = 0; $i < 30; $i++) {
    //             $date = $today->copy()->addDays($i);
    //             $weekday = strtolower($date->format('D')); // mon, tue, wed...
    
    //             $days[] = [
    //                 "date"     => $date->format('Y-m-d'),
    //                 "weekday"  => $weekday,
    //                 "available"=> in_array($weekday, $allowedWeekdays)
    //             ];
    //         }
    
    //     } else {
    //         /*
    //         |--------------------------------------------------------------------------
    //         | If NOT area-wise → only today + tomorrow
    //         |--------------------------------------------------------------------------
    //         */
    
    //         $today = Carbon::today();
    //         $days = [
    //             [
    //                 "date"     => $today->format('Y-m-d'),
    //                 "weekday"  => strtolower($today->format('D')),
    //                 "available"=> true
    //             ],
    //             [
    //                 "date"     => $today->copy()->addDay(1)->format('Y-m-d'),
    //                 "weekday"  => strtolower($today->copy()->addDay()->format('D')),
    //                 "available"=> true
    //             ]
    //         ];
    //     }
    
    //     /*
    //     |--------------------------------------------------------------------------
    //     | If user selected a date → run existing slot cutoff logic
    //     |--------------------------------------------------------------------------
    //     */
    
    //     if ($time_slot_enable == 1 && ($express_order == 0 || $express_order == null)) {
    
    //         if (empty($selectedDate)) {
    //             return response()->json(['message' => 'Select Delivery Date'], 403);
    //         }
    
    //         $selected_date = Carbon::parse($selectedDate)->format('Y-m-d');
    //         $current_date  = Carbon::now()->format('Y-m-d');
    //         $current_time  = Carbon::now();
    
    //         if ($selected_date < $current_date) {
    //             foreach ($timeSlots as $slot) {
    //                 $slot->slot_status = "closed";
    //             }
    
    //             return response()->json([
    //                 "days"          => $days,
    //                 "date"          => $selected_date,
    //                 "delivery_type" => $delivery_type,
    //                 "time_slots"    => $timeSlots
    //             ]);
    //         }
    
    //         if ($selected_date == $current_date) {
    
    //             foreach ($timeSlots as $slot) {
    
    //                 $slot_start = Carbon::createFromFormat('H:i:s', $slot->start_time);
    
    //                 $cutoff_string = trim($slot->cut_off_time ?? '00:00:00');
    //                 [$h, $m, $s] = explode(':', $cutoff_string);
    
    //                 $cutoff_time = $slot_start->copy()
    //                     ->subHours((int)$h)
    //                     ->subMinutes((int)$m)
    //                     ->subSeconds((int)$s);
    
    //                 $slot->slot_status =
    //                     $current_time->gt($cutoff_time) ? "disabled" : "active";
    //             }
    
    //         } else {
    //             foreach ($timeSlots as $slot) {
    //                 $slot->slot_status = "active";
    //             }
    //         }
    
    //         return response()->json([
    //             "days"          => $days,
    //             "date"          => $selected_date,
    //             "delivery_type" => $delivery_type,
    //             "time_slots"    => $timeSlots
    //         ]);
    //     }
    
    //     // No restriction
    //     foreach ($timeSlots as $slot) {
    //         $slot->slot_status = "active";
    //     }
    
    //     return response()->json([
    //         "days"          => $days,
    //         "date"          => $selectedDate,
    //         "delivery_type" => $delivery_type,
    //         "time_slots"    => $timeSlots
    //     ]);
    // }
    
    // public function get_slots_by_configuration(Request $request)
    // {
    //     $delivery_type = $request->delivery_type ?? 'customer';
    //     $express_order = $request->express_order ?? 0;
    //     $branch_id     = $request->branch_id ?? 1;
    //     $selectedDate  = $request->selected_date;
    //     $area          = $request->area;
    
    //     $area_wise_time_slots = Helpers::get_business_settings('area_wise_time_slots') ?? 0;
    //     $time_slot_enable     = Helpers::get_business_settings('delivery_time_slot_restriction') ?? 0;
    
    //     /*
    //     |--------------------------------------------------------------------------
    //     | Load TimeSlots
    //     |--------------------------------------------------------------------------
    //     */
    //     $timeSlotsQuery = TimeSlot::where('status', 1)
    //         ->where('branch_id', $branch_id)
    //         ->where('time_slot_type', $delivery_type);
    
    //     if ($area_wise_time_slots == 1) {
    //         $timeSlotsQuery->whereNotNull('area');
    //         if ($area) {
    //             $timeSlotsQuery->where('area', $area);
    //         }
    //     } else {
    //         $timeSlotsQuery->whereNull('area');
    //     }
    
    //     $timeSlots = $timeSlotsQuery->get();
    
    //     /*
    //     |--------------------------------------------------------------------------
    //     | Generate Days List (Area Wise = 30 Days, Others = Today + Tomorrow)
    //     |--------------------------------------------------------------------------
    //     */
    //     if ($area_wise_time_slots == 1 && $area) {
    
    //         // Weekday map
    //         $weekdayMap = [
    //             "monday"    => "mon",
    //             "tuesday"   => "tue",
    //             "wednesday" => "wed",
    //             "thursday"  => "thu",
    //             "friday"    => "fri",
    //             "saturday"  => "sat",
    //             "sunday"    => "sun",
    //         ];
    
    //         // Collect allowed weekdays from timeslots
    //         $allowedWeekdays = [];
    //         foreach ($timeSlots as $slot) {
    //             if (!empty($slot->days)) {
    //                 $days = array_map('strtolower', json_decode($slot->days, true));
    //                 foreach ($days as $d) {
    //                     if (isset($weekdayMap[$d])) {
    //                         $allowedWeekdays[] = $weekdayMap[$d];
    //                     }
    //                 }
    //             }
    //         }
    //         $allowedWeekdays = array_unique($allowedWeekdays);
    
    //         // Generate next 30 days
    //         $today = Carbon::today();
    //         $days = [];
    //         for ($i = 0; $i < 30; $i++) {
    //             $date = $today->copy()->addDays($i);
    
    //             $weekdayShort = strtolower($date->format('D')); // mon, tue, wed...
    //             $days[] = [
    //                 "date"     => $date->format('Y-m-d'),
    //                 "weekday"  => $weekdayShort,
    //                 "available"=> in_array($weekdayShort, $allowedWeekdays)
    //             ];
    //         }
    
    //     } else {
    
    //         // Only today + tomorrow
    //         $today = Carbon::today();
    //         $days = [
    //             [
    //                 "date"     => $today->format('Y-m-d'),
    //                 "weekday"  => strtolower($today->format('D')),
    //                 "available"=> true
    //             ],
    //             [
    //                 "date"     => $today->copy()->addDay()->format('Y-m-d'),
    //                 "weekday"  => strtolower($today->copy()->addDay()->format('D')),
    //                 "available"=> true
    //             ],
    //         ];
    //     }
    
    //     /*
    //     |--------------------------------------------------------------------------
    //     | If no time restriction → return directly
    //     |--------------------------------------------------------------------------
    //     */
    //     if ($time_slot_enable == 0 || ($express_order != 0 && $express_order != null)) {
    
    //         foreach ($timeSlots as $slot) {
    //             $slot->slot_status = "active";
    //         }
    
    //         return response()->json([
    //             "days"          => $days,
    //             "date"          => $selectedDate,
    //             "delivery_type" => $delivery_type,
    //             "time_slots"    => $timeSlots
    //         ]);
    //     }
    
    //     /*
    //     |--------------------------------------------------------------------------
    //     | Date validation
    //     |--------------------------------------------------------------------------
    //     */
    //     if (empty($selectedDate)) {
    //         return response()->json(['message' => 'Select Delivery Date'], 403);
    //     }
    
    //     $selected_date = Carbon::parse($selectedDate)->format('Y-m-d');
    //     $current_date  = Carbon::now()->format('Y-m-d');
    //     $current_time  = Carbon::now();
    
    //     // Past date → all closed
    //     if ($selected_date < $current_date) {
    //         foreach ($timeSlots as $slot) {
    //             $slot->slot_status = "closed";
    //         }
    
    //         return response()->json([
    //             "days"          => $days,
    //             "date"          => $selected_date,
    //             "delivery_type" => $delivery_type,
    //             "time_slots"    => $timeSlots
    //         ]);
    //     }
    
    //     /*
    //     |--------------------------------------------------------------------------
    //     | Determine selected weekday
    //     |--------------------------------------------------------------------------
    //     */
    //     if($area_wise_time_slots == 1 && !$area is not null){
    //         $selectedWeekdayShort = strtolower(Carbon::parse($selected_date)->format('D'));
    
    //         $weekdayMapReverse = [
    //             "mon" => "monday",
    //             "tue" => "tuesday",
    //             "wed" => "wednesday",
    //             "thu" => "thursday",
    //             "fri" => "friday",
    //             "sat" => "saturday",
    //             "sun" => "sunday",
    //         ];
        
    //         $selectedWeekdayFull = $weekdayMapReverse[$selectedWeekdayShort];
        
    //         /*
    //         |--------------------------------------------------------------------------
    //         | Calculate active/disabled for ALL slots (do NOT remove any)
    //         |--------------------------------------------------------------------------
    //         */
    //         foreach ($timeSlots as $slot) {
        
    //             $slotDays = json_decode($slot->days, true);
    //             $slotDaysLower = array_map('strtolower', $slotDays);
        
    //             // Default disabled
    //             $slot->slot_status = "disabled";
        
    //             // If weekday mismatch → keep disabled
    //             if (!in_array($selectedWeekdayFull, $slotDaysLower)) {
    //                 continue;
    //             }
        
    //             // Now weekday matches → apply cutoff logic
    //             $slot_start = Carbon::createFromFormat('H:i:s', $slot->start_time);
        
    //             [$h, $m, $s] = explode(':', trim($slot->cut_off_time ?? '00:00:00'));
        
    //             $cutoff_time = $slot_start->copy()
    //                 ->subHours((int)$h)
    //                 ->subMinutes((int)$m)
    //                 ->subSeconds((int)$s);
        
    //             if ($selected_date == $current_date) {
        
    //                 // Today → cutoff matters
    //                 if ($current_time->gt($cutoff_time)) {
    //                     $slot->slot_status = "disabled";
    //                 } else {
    //                     $slot->slot_status = "active";
    //                 }
        
    //             } else {
    //                 // Future date → always active
    //                 $slot->slot_status = "active";
    //             }
    //         }
        
    //         /*
    //         |--------------------------------------------------------------------------
    //         | Final response
    //         |--------------------------------------------------------------------------
    //         */
    //         return response()->json([
    //             "days"          => $days,
    //             "date"          => $selected_date,
    //             "delivery_type" => $delivery_type,
    //             "time_slots"    => $timeSlots
    //         ]);
    //     }else if($area_wise_time_slots == 0){
    //         if ($time_slot_enable == 1 && ($express_order == 0 || $express_order == null)) {
    
    //             if (empty($selectedDate)) {
    //                 return response()->json(['message' => 'Select Delivery Date'], 403);
    //             }
        
    //             $selected_date = Carbon::parse($selectedDate)->format('Y-m-d');
    //             $current_date  = Carbon::now()->format('Y-m-d');
    //             $current_time  = Carbon::now();
        
    //             if ($selected_date < $current_date) {
    //                 foreach ($timeSlots as $slot) {
    //                     $slot->slot_status = "closed";
    //                 }
        
    //                 return response()->json([
    //                     "days"          => $days,
    //                     "date"          => $selected_date,
    //                     "delivery_type" => $delivery_type,
    //                     "time_slots"    => $timeSlots
    //                 ]);
    //             }
        
    //             if ($selected_date == $current_date) {
        
    //                 foreach ($timeSlots as $slot) {
        
    //                     $slot_start = Carbon::createFromFormat('H:i:s', $slot->start_time);
        
    //                     $cutoff_string = trim($slot->cut_off_time ?? '00:00:00');
    //                     [$h, $m, $s] = explode(':', $cutoff_string);
        
    //                     $cutoff_time = $slot_start->copy()
    //                         ->subHours((int)$h)
    //                         ->subMinutes((int)$m)
    //                         ->subSeconds((int)$s);
        
    //                     $slot->slot_status =
    //                         $current_time->gt($cutoff_time) ? "disabled" : "active";
    //                 }
        
    //             } else {
    //                 foreach ($timeSlots as $slot) {
    //                     $slot->slot_status = "active";
    //                 }
    //             }
        
    //             return response()->json([
    //                 "days"          => $days,
    //                 "date"          => $selected_date,
    //                 "delivery_type" => $delivery_type,
    //                 "time_slots"    => $timeSlots
    //             ]);
    //         }
        
    //         // No restriction
    //         foreach ($timeSlots as $slot) {
    //             $slot->slot_status = "active";
    //         }
        
    //         return response()->json([
    //             "days"          => $days,
    //             "date"          => $selectedDate,
    //             "delivery_type" => $delivery_type,
    //             "time_slots"    => $timeSlots
    //         ]);
    //     }
    //     return response()->json([
    //             "days"          => $days,
    //             "date"          => $selected_date,
    //             "delivery_type" => $delivery_type,
    //             "time_slots"    => $timeSlots
    //         ]);
        
    // }
    
    // public function get_slots_by_configuration(Request $request)
    // {
    //     $delivery_type = $request->delivery_type ?? 'customer';
    //     $express_order = (int) ($request->express_order ?? 0);
    //     $branch_id     = (int) ($request->branch_id ?? 1);
    //     $selectedDate  = $request->selected_date; // string|nullable (Y-m-d or parseable)
    //     $area          = $request->area;          // string|nullable
    
    //     $area_wise_time_slots = (int) (Helpers::get_business_settings('area_wise_time_slots') ?? 0);
    //     $time_slot_enable     = (int) (Helpers::get_business_settings('delivery_time_slot_restriction') ?? 0);
    
    //     // Single time anchors (avoid duplicate Carbon::now/today calls)
    //     $now         = Carbon::now();
    //     $today       = $now->copy()->startOfDay();
    //     $currentDate = $today->format('Y-m-d');
    
    //     // ---- Helpers ------------------------------------------------------------
    
    //     $weekdayMapFullToShort = [
    //         'monday'    => 'mon', 'tuesday'  => 'tue', 'wednesday' => 'wed',
    //         'thursday'  => 'thu', 'friday'   => 'fri', 'saturday'  => 'sat', 'sunday' => 'sun',
    //     ];
    //     $weekdayMapShortToFull = array_flip($weekdayMapFullToShort); // mon->monday, etc.
    
    //     $normalizeSlotDays = static function ($daysJson) {
    //         // Returns array of lowercase full day names (e.g., ['monday','tuesday'])
    //         if (empty($daysJson)) return [];
    //         $arr = is_array($daysJson) ? $daysJson : json_decode($daysJson, true);
    //         if (!is_array($arr)) return [];
    //         return array_map(fn($d) => strtolower($d), $arr);
    //     };
    
    //     $cutoffForSlot = static function (TimeSlot $slot) {
    //         // Cutoff = start_time - cut_off_time (HH:MM:SS)
    //         $start = Carbon::createFromFormat('H:i:s', $slot->start_time);
    //         $cut   = trim($slot->cut_off_time ?? '00:00:00');
    //         [$h, $m, $s] = array_pad(explode(':', $cut), 3, '0');
    //         return $start->copy()
    //             ->subHours((int)$h)
    //             ->subMinutes((int)$m)
    //             ->subSeconds((int)$s);
    //     };
    
    //     // ---- Load TimeSlots -----------------------------------------------------
    
    //     $timeSlotsQuery = TimeSlot::where('status', 1)
    //         ->where('branch_id', $branch_id)
    //         ->where('time_slot_type', $delivery_type);
    
    //     if ($area_wise_time_slots === 1) {
    //         $timeSlotsQuery->whereNotNull('area');
    //         if (!empty($area)) {
    //             $timeSlotsQuery->where('area', $area);
    //         }
    //     } else {
    //         $timeSlotsQuery->whereNull('area');
    //     }
    
    //     $timeSlots = $timeSlotsQuery->get();
    
    //     // ---- Build Days List ----------------------------------------------------
    
    //     if ($area_wise_time_slots === 1 && !empty($area)) {
    //         // Collect allowed weekdays from the area's slots (as 3-letter short)
    //         $allowedShort = [];
    //         foreach ($timeSlots as $slot) {
    //             foreach ($normalizeSlotDays($slot->days) as $full) {
    //                 if (isset($weekdayMapFullToShort[$full])) {
    //                     $allowedShort[] = $weekdayMapFullToShort[$full];
    //                 }
    //             }
    //         }
    //         $allowedShort = array_values(array_unique($allowedShort));
    
    //         // Next 30 days, mark available if weekday present in any slot
    //         $days = [];
    //         for ($i = 0; $i < 30; $i++) {
    //             $d = $today->copy()->addDays($i);
    //             $short = strtolower($d->format('D')); // mon..sun
    //             $days[] = [
    //                 'date'      => $d->format('Y-m-d'),
    //                 'weekday'   => $short,
    //                 'available' => in_array($short, $allowedShort, true),
    //             ];
    //         }
    //     } else {
    //         // Non area-wise (or area missing): only today + tomorrow
    //         $tomorrow = $today->copy()->addDay();
    //         $days = [
    //             [
    //                 'date'      => $today->format('Y-m-d'),
    //                 'weekday'   => strtolower($today->format('D')),
    //                 'available' => true,
    //             ],
    //             [
    //                 'date'      => $tomorrow->format('Y-m-d'),
    //                 'weekday'   => strtolower($tomorrow->format('D')),
    //                 'available' => true,
    //             ],
    //         ];
    //     }
    
    //     // ---- If time restriction OFF or express ON -> all active ----------------
    
    //     if ($time_slot_enable === 0 || $express_order !== 0) {
    //         foreach ($timeSlots as $slot) {
    //             $slot->slot_status = 'active';
    //         }
    //         return response()->json([
    //             'days'          => $days,
    //             'date'          => $selectedDate,
    //             'delivery_type' => $delivery_type,
    //             'time_slots'    => $timeSlots,
    //         ]);
    //     }
    
    //     // ---- Date required when restriction ON and express OFF ------------------
    
    //     if (empty($selectedDate)) {
    //         return response()->json(['message' => 'Select Delivery Date'], 403);
    //     }
    
    //     // Parse/validate selected date
    //     try {
    //         $selected = Carbon::parse($selectedDate)->startOfDay();
    //     } catch (\Throwable $e) {
    //         return response()->json(['message' => 'Invalid date format'], 422);
    //     }
    //     $selected_date = $selected->format('Y-m-d');
    
    //     // Past date -> all closed
    //     if ($selected->lt($today)) {
    //         foreach ($timeSlots as $slot) {
    //             $slot->slot_status = 'closed';
    //         }
    //         return response()->json([
    //             'days'          => $days,
    //             'date'          => $selected_date,
    //             'delivery_type' => $delivery_type,
    //             'time_slots'    => $timeSlots,
    //         ]);
    //     }
    
    //     // ---- Compute slot_status for ALL slots (never remove) -------------------
    
    //     $selectedShort = strtolower($selected->format('D'));            // mon..sun
    //     $selectedFull  = $weekdayMapShortToFull[$selectedShort] ?? null; // monday..sunday
    
    //     foreach ($timeSlots as $slot) {
    //         // Default
    //         $slot->slot_status = 'disabled';
    
    //         // Area-wise mode: respect slot->days matching; non-area-wise: ignore days constraint
    //         $isWeekdayAllowed = true;
    //         if ($area_wise_time_slots === 1) {
    //             $slotDaysLower = $normalizeSlotDays($slot->days);
    //             $isWeekdayAllowed = $selectedFull ? in_array($selectedFull, $slotDaysLower, true) : false;
    //         }
    
    //         if (!$isWeekdayAllowed) {
    //             // Keep disabled if weekday is not permitted for the slot
    //             continue;
    //         }
    
    //         // Future date -> active (weekday matched in area-wise mode)
    //         if ($selected->gt($today)) {
    //             $slot->slot_status = 'active';
    //             continue;
    //         }
    
    //         // Today -> cutoff matters
    //         $cutoff = $cutoffForSlot($slot);
    //         // Compare using today's date/time context
    //         $cutoffToday = $today->copy()->setTimeFromTimeString($cutoff->format('H:i:s'));
    
    //         $slot->slot_status = ($now->gt($cutoffToday)) ? 'disabled' : 'active';
    //     }
    
    //     // ---- Response -----------------------------------------------------------
    
    //     return response()->json([
    //         'days'          => $days,
    //         'date'          => $selected_date,
    //         'delivery_type' => $delivery_type,
    //         'time_slots'    => $timeSlots,
    //     ]);
    // }
    
    // public function get_slots_by_configuration(Request $request)
    // {
    //     $delivery_type = $request->delivery_type == 'self_pickup' ? 'self_pickup' : 'customer';
    //     $express_order = (int) ($request->express_order ?? 0);
    //     $branch_id     = (int) ($request->branch_id ?? 1);
    //     $selectedDate  = $request->selected_date;
    //     $area          = $request->area;
    
    //     $area_wise_time_slots = (int) (Helpers::get_business_settings('area_wise_time_slots') ?? 0);
    //     $time_slot_enable     = (int) (Helpers::get_business_settings('delivery_time_slot_restriction') ?? 0);
    
    //     // Anchors
    //     $now         = Carbon::now();
    //     $today       = $now->copy()->startOfDay();
    //     $currentDate = $today->format('Y-m-d');
    
    //     // ---------------------------------------------------------
    //     // Helper maps & functions
    //     // ---------------------------------------------------------
    //     $weekdayFullToShort = [
    //         'monday' => 'mon', 'tuesday' => 'tue', 'wednesday' => 'wed',
    //         'thursday' => 'thu', 'friday' => 'fri', 'saturday' => 'sat', 'sunday' => 'sun',
    //     ];
    //     $weekdayShortToFull = array_flip($weekdayFullToShort);
    
    //     $normalizeSlotDays = static function ($json) {
    //         if (empty($json)) return [];
    //         $arr = json_decode($json, true);
    //         return array_map('strtolower', (array) $arr);
    //     };
    
    //     $computeCutoff = static function ($slot) {
    //         $start = Carbon::createFromFormat('H:i:s', $slot->start_time);
    //         $cut   = trim($slot->cut_off_time ?? '00:00:00');
    //         [$h, $m, $s] = array_pad(explode(':', $cut), 3, 0);
    //         return $start->copy()->subHours($h)->subMinutes($m)->subSeconds($s);
    //     };
    
    //     // ---------------------------------------------------------
    //     // Load timeslots
    //     // ---------------------------------------------------------
    //     $query = TimeSlot::where('status', 1)
    //         ->where('branch_id', $branch_id)
    //         ->where('time_slot_type', $delivery_type);
    
    //     if ($area_wise_time_slots === 1) {
    //         $query->whereNotNull('area');
    //         if (!empty($area)) {
    //             $query->where('area', $area);
    //         }
    //     } else {
    //         $query->whereNull('area');
    //     }
    
    //     $timeSlots = $query->orderBy('start_time')->get();
    
    //     // ---------------------------------------------------------
    //     // Build days list
    //     // ---------------------------------------------------------
    
    //     if ($area_wise_time_slots === 1 && !empty($area)) {
    
    //         // Collect allowed weekdays
    //         $allowedShort = [];
    //         foreach ($timeSlots as $slot) {
    //             foreach ($normalizeSlotDays($slot->days) as $full) {
    //                 if (isset($weekdayFullToShort[$full])) {
    //                     $allowedShort[] = $weekdayFullToShort[$full];
    //                 }
    //             }
    //         }
    //         $allowedShort = array_unique($allowedShort);
    
    //         // next 30 days
    //         $days = [];
    //         for ($i = 0; $i < 30; $i++) {
    //             $d = $today->copy()->addDays($i);
    //             $wk = strtolower($d->format('D'));
    //             $days[] = [
    //                 'date'      => $d->format('Y-m-d'),
    //                 'weekday'   => $wk,
    //                 'available' => in_array($wk, $allowedShort, true)
    //             ];
    //         }
    
    //     } else {
    //         // only today + tomorrow
    //         $tomorrow = $today->copy()->addDay();
    //         $days = [
    //             [
    //                 'date'      => $today->format('Y-m-d'),
    //                 'weekday'   => strtolower($today->format('D')),
    //                 'available' => true
    //             ],
    //             [
    //                 'date'      => $tomorrow->format('Y-m-d'),
    //                 'weekday'   => strtolower($tomorrow->format('D')),
    //                 'available' => true
    //             ]
    //         ];
    //     }
    
    //     // ---------------------------------------------------------
    //     // Time restriction OFF or express ON → everything active
    //     // ---------------------------------------------------------
    //     if ($time_slot_enable === 0 || $express_order !== 0) {
    //         foreach ($timeSlots as $slot) {
    //             $slot->slot_status = "active";
    //         }
    //         return response()->json([
    //             'days'          => $days,
    //             'date'          => $selectedDate,
    //             'delivery_type' => $delivery_type,
    //             'time_slots'    => $timeSlots
    //         ]);
    //     }
    
    //     // ---------------------------------------------------------
    //     // Must choose a date if restriction enabled
    //     // ---------------------------------------------------------
    //     if (empty($selectedDate)) {
    //         return response()->json(['message' => 'Select Delivery Date'], 403);
    //     }
    
    //     try {
    //         $selected = Carbon::parse($selectedDate)->startOfDay();
    //     } catch (\Throwable $e) {
    //         return response()->json(['message' => 'Invalid date format'], 422);
    //     }
    
    //     $selected_date = $selected->format('Y-m-d');
    
    //     // Past date → all closed
    //     if ($selected->lt($today)) {
    //         foreach ($timeSlots as $slot) {
    //             $slot->slot_status = "closed";
    //         }
    //         return response()->json([
    //             'days'          => $days,
    //             'date'          => $selected_date,
    //             'delivery_type' => $delivery_type,
    //             'time_slots'    => $timeSlots
    //         ]);
    //     }
    
    //     // ---------------------------------------------------------
    //     // Selected weekday
    //     // ---------------------------------------------------------
    //     $wkShort = strtolower($selected->format('D'));
    //     $wkFull  = $weekdayShortToFull[$wkShort];
    
    //     // ---------------------------------------------------------
    //     // FINAL: Evaluate ALL timeslots
    //     // ---------------------------------------------------------
    //     foreach ($timeSlots as $slot) {
    
    //         // Default
    //         $slot->slot_status = "disabled";
    
    //         // AREA-WISE: weekday must match slot->days
    //         if ($area_wise_time_slots === 1) {
    //             $slotDays = $normalizeSlotDays($slot->days);
    //             if (!in_array($wkFull, $slotDays, true)) {
    //                 continue; // stay disabled
    //             }
    //         }
    
    //         // -----------------------------------------------------
    //         // MIN ORDER QTY check
    //         // -----------------------------------------------------
    //         $orderCount = \App\Model\Order::where('delivery_date', $selected_date)
    //             ->where('time_slot_id', $slot->id)
    //             ->where('branch_id', $branch_id)
    //             ->whereNotIn('order_status', ['canceled', 'failed', 'returnned'])
    //             ->count();
    
    //         if ($orderCount >= $slot->min_order_qty) {
    //             $slot->slot_status = "disabled";
    //             continue;
    //         }
    
    //         // -----------------------------------------------------
    //         // Future date → ACTIVE directly
    //         // -----------------------------------------------------
    //         if ($selected->gt($today)) {
    //             $slot->slot_status = "active";
    //             continue;
    //         }
    
    //         // -----------------------------------------------------
    //         // TODAY → cutoff logic applies
    //         // -----------------------------------------------------
    //         $cutoff = $computeCutoff($slot);
    //         $cutoffToday = $today->copy()->setTimeFromTimeString($cutoff->format('H:i:s'));
    
    //         if ($now->gt($cutoffToday)) {
    //             $slot->slot_status = "disabled";
    //         } else {
    //             $slot->slot_status = "active";
    //         }
    //     }
    
    //     // ---------------------------------------------------------
    //     // Final Response
    //     // ---------------------------------------------------------
    //     return response()->json([
    //         'days'          => $days,
    //         'date'          => $selected_date,
    //         'delivery_type' => $delivery_type,
    //         'time_slots'    => $timeSlots
    //     ]);
    // }
    
    public function get_slots_by_configuration(Request $request)
    {
        $delivery_type = $request->delivery_type == 'self_pickup' ? 'self_pickup' : 'customer';
        $express_order = (int) ($request->express_order ?? 0);
        $branch_id     = (int) ($request->branch_id ?? 1);
        $selectedDate  = $request->selected_date;
        $area          = $request->area;
    
        $area_wise_time_slots = (int) (Helpers::get_business_settings('area_wise_time_slots') ?? 0);
        $time_slot_enable     = (int) (Helpers::get_business_settings('delivery_time_slot_restriction') ?? 0);
    
        // Anchors
        $now   = Carbon::now();
        $today = Carbon::today();
    
        //--------------------------------------------------------
        // Helpers
        //--------------------------------------------------------
        $weekdayFullToShort = [
            'monday' => 'mon', 'tuesday' => 'tue', 'wednesday' => 'wed',
            'thursday' => 'thu', 'friday' => 'fri', 'saturday' => 'sat', 'sunday' => 'sun',
        ];
        $weekdayShortToFull = array_flip($weekdayFullToShort);
    
        $normalizeSlotDays = static function ($json) {
            if (empty($json)) return [];
            $arr = json_decode($json, true);
            return array_map('strtolower', (array) $arr);
        };
    
        /**
         * Proper cutoff calculation (today / future date safe)
         */
        $computeCutoff = static function ($slot, Carbon $selectedDate) {
            $start = Carbon::createFromFormat('H:i:s', $slot->start_time);
    
            $cut = $slot->cut_off_time ?? '00:00:00';
            [$h, $m, $s] = array_pad(explode(':', $cut), 3, 0);
    
            // Cutoff = start_time - cutoff parts (but bound to selectedDate)
            return $selectedDate->copy()
                ->setTime($start->hour, $start->minute, $start->second)
                ->subHours((int)$h)
                ->subMinutes((int)$m)
                ->subSeconds((int)$s);
        };
    
        //--------------------------------------------------------
        // Load Time Slots
        //--------------------------------------------------------
        $query = TimeSlot::where('status', 1)
            ->where('branch_id', $branch_id)
            ->where('time_slot_type', $delivery_type);
    
        if ($area_wise_time_slots === 1) {
            $query->whereNotNull('area');
            if ($area) {
                $query->where('area', $area);
            }
        } else {
            $query->whereNull('area');
        }
    
        $timeSlots = $query->orderBy('start_time')->get();
    
        //--------------------------------------------------------
        // Build Days List
        //--------------------------------------------------------
        if ($area_wise_time_slots === 1 && $area) {
    
            // Allowed weekdays
            $allowedShort = [];
            foreach ($timeSlots as $slot) {
                foreach ($normalizeSlotDays($slot->days) as $full) {
                    if (isset($weekdayFullToShort[$full])) {
                        $allowedShort[] = $weekdayFullToShort[$full];
                    }
                }
            }
            $allowedShort = array_unique($allowedShort);
            
            // Next 30 days
            $days = [];
            // Only today + tomorrow
            $tomorrow = $today->copy()->addDay();
            if($delivery_type == 'self_pickup'){
                $days[] = [
                    'date'      => $today->format('Y-m-d'),
                    'weekday'   => strtolower($today->format('D')),
                    'available' => true,
                ];
            
                $days[] = [
                    'date'      => $tomorrow->format('Y-m-d'),
                    'weekday'   => strtolower($tomorrow->format('D')),
                    'available' => true,
                ];
            }else{
                // for ($i = 0; $i < 30; $i++) {
                //     $d  = $today->copy()->addDays($i);
                //     $wk = strtolower($d->format('D'));
        
                //     $days[] = [
                //         'date'      => $d->format('Y-m-d'),
                //         'weekday'   => $wk,
                //         'available' => in_array($wk, $allowedShort, true),
                //     ];
                // }
                
                for ($i = 0; $i < 30; $i++) {
                    $d  = $today->copy()->addDays($i);
                    $wk = strtolower($d->format('D'));
                
                    // only include allowed weekdays
                    if (in_array($wk, $allowedShort, true)) {
                        $days[] = [
                            'date'      => $d->format('Y-m-d'),
                            'weekday'   => $wk,
                            'available' => true
                        ];
                    }
                }
            }
            
            
    
        } else {
    
            // Only today + tomorrow
            $tomorrow = $today->copy()->addDay();
    
            $days = [
                [
                    'date'      => $today->format('Y-m-d'),
                    'weekday'   => strtolower($today->format('D')),
                    'available' => true
                ],
                [
                    'date'      => $tomorrow->format('Y-m-d'),
                    'weekday'   => strtolower($tomorrow->format('D')),
                    'available' => true
                ],
            ];
        }
    
        //--------------------------------------------------------
        // express → bypass logic
        //--------------------------------------------------------
        if ($time_slot_enable === 0 || $express_order !== 0) {
            foreach ($timeSlots as $slot) {
                $slot->slot_status = "active";
            }
    
            return response()->json([
                'days'          => $days,
                'date'          => $selectedDate,
                'delivery_type' => $delivery_type,
                'time_slots'    => $timeSlots
            ]);
        }
    
        //--------------------------------------------------------
        // Validate selected date
        //--------------------------------------------------------
        if (empty($selectedDate)) {
            return response()->json(['message' => 'Select Delivery Date'], 403);
        }
    
        try {
            $selected = Carbon::parse($selectedDate)->startOfDay();
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Invalid date format'], 422);
        }
    
        $selected_date = $selected->format('Y-m-d');
    
        //--------------------------------------------------------
        // Past date → close all slots
        //--------------------------------------------------------
        if ($selected->lt($today)) {
            foreach ($timeSlots as $slot) {
                $slot->slot_status = "closed";
            }
    
            return response()->json([
                'days'          => $days,
                'date'          => $selected_date,
                'delivery_type' => $delivery_type,
                'time_slots'    => $timeSlots
            ]);
        }
    
        //--------------------------------------------------------
        // Determine selected weekday
        //--------------------------------------------------------
        $wkShort = strtolower($selected->format('D'));
        $wkFull  = $weekdayShortToFull[$wkShort];
    
        //--------------------------------------------------------
        // FINAL SLOT STATUS LOGIC
        //--------------------------------------------------------
        foreach ($timeSlots as $slot) {
    
            $slot->slot_status = "disabled"; // default
    
            //------------------------------------------------------
            // AREA-WISE WEEKDAY CHECK
            //------------------------------------------------------
            if ($area_wise_time_slots === 1) {
                $slotDays = $normalizeSlotDays($slot->days);
                if (!in_array($wkFull, $slotDays, true)) {
                    continue;
                }
            }
    
            //------------------------------------------------------
            // CAPACITY CHECK (min_order_qty)
            //------------------------------------------------------
            $orderCount = \App\Model\Order::where('delivery_date', $selected_date)
                ->where('time_slot_id', $slot->id)
                ->where('branch_id', $branch_id)
                ->whereNotIn('order_status', ['canceled', 'failed', 'returnned'])
                ->count();
    
            if ($orderCount >= $slot->min_order_qty) {
                $slot->slot_status = "disabled";
                continue;
            }
    
            //------------------------------------------------------
            // CUTOFF TIME (works for any cutoff hour, including 23h)
            //------------------------------------------------------
            $cutoffDateTime = $computeCutoff($slot, $selected); // safe for today/future
    
            if ($now->gt($cutoffDateTime)) {
                $slot->slot_status = "disabled";
            } else {
                $slot->slot_status = "active";
            }
        }
        
        $timeSlots = $timeSlots->filter(function ($slot) {
            return $slot->slot_status === 'active';
        })->values();

    
        //--------------------------------------------------------
        // Final Response
        //--------------------------------------------------------
        return response()->json([
            'days'          => $days,
            'date'          => $selected_date,
            'delivery_type' => $delivery_type,
            'time_slots'    => $timeSlots
        ]);
    }







}
