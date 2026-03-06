<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\BusinessSetting;
use App\Model\OrderDetail;
use App\Model\SearchFunction;
use App\Model\WithdrawRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\CPU\Helpers;
use function App\CPU\translate;
use Session;

class SystemController extends Controller
{
    public function search_function(Request $request)
    {
        $request->validate([
            'key' => 'required',
        ], [
            'key.required' => 'Product name is required!',
        ]);

        $key = explode(' ', $request->key);

        $items = SearchFunction::where(function ($q) use ($key) {
            foreach ($key as $value) {
                $q->orWhere('key', 'like', "%{$value}%");
            }
        })->get();

        return response()->json([
            'result' => view('admin-views.partials._search-result', compact('items'))->render(),
        ]);
    }

    //data import into search_function table
    public function importSearchFunctionData(){
        $jsonSidebarData = file_get_contents(storage_path('data/sidebar-search.json'));
        $datas = json_decode($jsonSidebarData, True);

        SearchFunction::truncate();
        foreach($datas as $data){
            SearchFunction::create($data);
        }

        dd('success');
    }

    public function maintenance_mode()
    {
        $maintenance_mode = BusinessSetting::where('type', 'maintenance_mode')->first();
        if (isset($maintenance_mode) == false) {
            DB::table('business_settings')->insert([
                'type' => 'maintenance_mode',
                'value' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            DB::table('business_settings')->where(['type' => 'maintenance_mode'])->update([
                'type' => 'maintenance_mode',
                'value' => $maintenance_mode->value == 1 ? 0 : 1,
                'updated_at' => now(),
            ]);
        }

        if (isset($maintenance_mode) && $maintenance_mode->value){
            return response()->json(['message'=>'Maintenance is off.']);
        }
        return response()->json(['message'=>'Maintenance is on.']);
    }
    // public function order_data()
    // {
    //     $new_order = DB::table('orders')->where(['checked' => 0])->count();
    //     return response()->json([
    //         'success' => 1,
    //         'data' => ['new_order' => $new_order]
    //     ]);
    // }
    
    public function order_data()
    {
        $query = DB::table('orders')
            ->where('orders.checked', 0);
    
        // Apply village filter ONLY if prompt_membership_flag = 1
        if (\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1) {
    
            $adminVillageId = auth('admin')->user()->village_id;
    
            $query->join('users', 'users.id', '=', 'orders.customer_id')
                  ->where('users.village_id', $adminVillageId);
        }
    
        $new_order = $query->count();
    
        return response()->json([
            'success' => 1,
            'data' => [
                'new_order' => $new_order
            ]
        ]);
    }

    
    public function get_support_tickets()
    {
        $support_tickets = DB::table('support_tickets')->where(['checked' => '0'])->count();
        return response()->json([
            'success' => 1,
            'data' => ['support_tickets' => $support_tickets]
        ]);
    }
    
    public function get_delay_orders(){
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $currentDate = now()->toDateString();
        $currentTime = now()->format('H:i:s');  
        $formatted_time = '00:45:00';
        $delay_orders_timeline_in_minutes = Helpers::get_business_settings('delay_order_notification');
        if ($delay_orders_timeline_in_minutes !== null && is_numeric($delay_orders_timeline_in_minutes)) {
            // Ensure the value is treated as a number representing minutes
            $hours = floor($delay_orders_timeline_in_minutes / 60); // Get the hour part
            $minutes = $delay_orders_timeline_in_minutes % 60; // Get the minute part
            
            // Format the time into 'H:i:s' (e.g., 00:30:00)
            $formatted_time = sprintf('%02d:%02d:00', $hours, $minutes);
    
        
           
        }
        $delay_order = DB::table('orders')
        ->join('time_slots', 'orders.time_slot_id', '=', 'time_slots.id')
        ->whereIn('orders.order_status', ['pending', 'confirmed', 'packaging', 'picking', 'hold', 'picking_completed'])
        ->whereNotNull('orders.time_slot_id')
        ->when($branch_id !== 'all', function ($query) use ($branch_id) {
            return $query->where('orders.branch_id', $branch_id);
        })
        ->where('orders.time_slot_id', '!=', 0)
        ->whereDate('orders.delivery_date', $currentDate)
        ->whereRaw("TIMEDIFF(time_slots.end_time, ?) <= ?", [$currentTime, $formatted_time])
        ->count();
        if($delay_order==0){
            $delay_order = DB::table('orders')
                    ->join('time_slots', 'orders.time_slot_id', '=', 'time_slots.id')
                    ->whereIn('orders.order_status', ['pending', 'confirmed', 'packaging', 'picking', 'hold', 'picking_completed'])
                    ->whereNotNull('orders.time_slot_id')
                    ->where('orders.time_slot_id', '!=', 0)
                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                        return $query->where('orders.branch_id', $branch_id);
                    })
                    ->where(function ($query) use ($currentDate, $currentTime, $formatted_time) {
                        $query->whereDate('orders.delivery_date', '<', $currentDate)
                              ->orWhere(function ($query) use ($currentDate, $currentTime, $formatted_time) {
                                  $query->whereDate('orders.delivery_date', $currentDate)
                                        ->whereRaw("TIMEDIFF(time_slots.end_time, ?) <= ?", [$currentTime, $formatted_time]);
                              });
                    })
                    ->count();
        }
        return response()->json([
            'success' => 1,
            'data' => ['dealy_order' => $delay_order]
        ]);
    }
}
