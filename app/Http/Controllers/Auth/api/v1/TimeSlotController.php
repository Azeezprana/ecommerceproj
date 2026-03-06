<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use App\Model\DeliveryCharge;
use App\Model\TimeSlot; 
use Carbon\Carbon;
use function App\CPU\translate;

class TimeSlotController extends Controller
{
    public function getTime_slot()
    {
         try {
            return response()->json(TimeSlot::active()->orderBy('start_time', 'asc')->get(), 200);
        } catch (\Exception $e) {
            return response()->json([], 200);
        }
    } 
    
    public function getDelivery_charges()
    {
        
         try {
             
             $deliverycharge=DeliveryCharge::active()->get();  
              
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
}
