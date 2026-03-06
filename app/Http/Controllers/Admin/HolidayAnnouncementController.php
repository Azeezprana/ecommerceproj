<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\TimeSlot;
use App\Model\HolidayAnnouncement;
use App\Model\Branch;
use App\Model\BusinessSetting;
use App\Model\HolidayReason;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use function App\CPU\translate;
use Session;
use Carbon\Carbon;




class HolidayAnnouncementController extends Controller
{
    public function __construct(
        private HolidayAnnouncement $holdayAnnounceMent,
        private BusinessSetting $businessSettings,
        private Branch $branch,
        private Helpers $helpers,
        private HolidayReason $holidayReason
    ){}
    
    public function get_index()
    {
        if (Session()->has('admin_branch_id')) {
            $branch_id = Session::get('admin_branch_id');
        } else {
            $branch_id = Branch::active()->first()->id;
            Session()->put('admin_branch_id', $branch_id);
            $branch_id = Session::get('admin_branch_id');
        }
        $holiday_announcements = $this->holdayAnnounceMent->where('branch_id',$branch_id)->orderBy('created_at', 'desc')->get();
        $branches = $this->branch->active()->get();
        $holidayReason = $this->holidayReason->get();
        $holiday_announcement_status =  $this->businessSettings->where('type', 'holiday_announcement_flag')->first('value');

        return view('admin-views.business-settings.holiday-announcement.holiday-announcement-index', compact('holiday_announcements','holiday_announcement_status','branches','holidayReason'));
    }
    
    public function reason_list(Request $request){
        $holidayReason = $this->holidayReason->get();
        return response()->json($holidayReason);
    }
    
    public function reason_store(Request $request){
        $request->validate([
            'reason' => 'required',
            // 'branch_id'=> 'required'
        ]);
        
        // $exists = \App\Model\HolidayReason::where('branch_id', $request->branch_id)
        //         ->where('reason', $request->reason)
        //         ->exists();
        
        $exists = \App\Model\HolidayReason::where('reason', $request->reason)
                ->exists();

        if ($exists) {
            return response()->json([
                'status' => 0,
                'message' => translate('This reason already exists for the selected branch!')
            ]);
        }
        
        $holiday_reason=$this->holidayReason;
        $holiday_reason->reason= $request->reason;
        $holiday_reason->status= 0;
        $holiday_reason->created_at= now();
        $holiday_reason->updated_at= now(); 
        $holiday_reason->branch_id= 1;
        $holiday_reason->save();
        return response()->json(['status'=>1,'message'=>translate('Reason created successfully!')]);
    }
    
    public function reason_status_update(Request $request){
        $request->validate([
            'id' => 'required',
            'status' => 'required'
        ]);
        $holiday_reason=$this->holidayReason->find($request->id);
        $holiday_reason->status= $request->status;
        $holiday_reason->updated_at= now(); 
        $holiday_reason->save();
        return response()->json(['status'=>1,'message'=>translate('Reason Staus Updated successfully!')]);
    }
    
    public function reason_delete(Request $request){
        $request->validate([
            'id' => 'required',
            
        ]);
        $holiday_reason=$this->holidayReason->find($request->id);
        $holiday_reason->delete();
        return response()->json(['status'=>1,'message'=>translate('Reason deleted successfully!')]);
    }
    
    public function reason_edit(Request $request){
        $request->validate([
            'id' => 'required',
        ]);
        $holiday_reason=$this->holidayReason->find($request->id);
        
        return response()->json($holiday_reason);
    }
    
    public function reason_update(Request $request){
        $request->validate([
            'id' => 'required',
            'reason' => 'required',
            //'branch_id'=> 'required'
        ]);
        
        $exists = \App\Model\HolidayReason::where('reason', $request->reason)
            //->where('branch_id', $request->branch_id)
            ->where('id', '!=', $request->id)
            ->exists();
    
        if ($exists) {
            return response()->json([
                'status' => 0,
                'message' => translate('This reason already exists for the selected branch!')
            ]);
        }
        
        $holiday_reason=$this->holidayReason->find($request->id);
        $holiday_reason->reason= $request->reason;
        $holiday_reason->status= $holiday_reason->status;
        $holiday_reason->updated_at= now(); 
        $holiday_reason->branch_id= 1;
        $holiday_reason->save();
        return response()->json(['status'=>1,'message'=>translate('Reason Updated successfully!')]);
    }
    
    public function vacation_data(Request $request){
        $vacation = $this->holdayAnnounceMent->with('branch')->where('type','vacation')->get();
        return response()->json($vacation);
    }
    
    public function vacation_store(Request $request){
        $request->validate([
            'branch_id' => 'required',
            'reason' => 'required',
            'start_date' => 'required',
            'end_date'=> 'required'
        ]);
        $vacation = $this->holdayAnnounceMent->where(['start_date'=>date('Y-m-d',strtotime($request->start_date)),'branch_id'=>$request->branch_id])->get();
        if($vacation->count()>0){
            return response()->json(['status'=>0,'message'=>translate('vacation already exist with this date!')]);
        }
        $holiday_reason=$this->holidayReason->find($request->reason);
        $vacation = $this->holdayAnnounceMent;
        $vacation->type = 'vacation';
        $vacation->start_date = date('Y-m-d',strtotime($request->start_date));
        $vacation->end_date = date('Y-m-d',strtotime($request->end_date));
        $vacation->status = 1;
        $vacation->created_at = now();
        $vacation->updated_at = now();
        $vacation->branch_id = $request->branch_id;
        $vacation->reason_id = $request->reason;
        $vacation->reason_name = $holiday_reason->reason;
        $vacation->save();
        return response()->json(['status'=>1,'message'=>translate('Vacation added successfully!')]);
    }
    
    public function vacation_delete(Request $request){
        $request->validate([
            'id' => 'required',
        ]);
        $vacation=$this->holdayAnnounceMent->find($request->id);
        $vacation->delete();
        return response()->json(['status'=>1,'message'=>translate('Vacation deleted successfully!')]);
    }
    
    public function working_hours_data(Request $request){
        $working_hours = $this->holdayAnnounceMent->with('branch')->where('type','working_hours')->get();
        return response()->json($working_hours);
    }
    
    public function working_hours_store(Request $request){
        $request->validate([
            'branch_id' => 'required',
            'start_time' => 'required',
            'end_time'=> 'required'
        ]);
        $vacation = $this->holdayAnnounceMent->where(['branch_id'=>$request->branch_id,'type'=>'working_hours'])->get();
        if(!empty($vacation)){
            return response()->json(['status'=>0,'message'=>translate('working already exist with this branch!')]);
        }
        $vacation = $this->holdayAnnounceMent;
        $vacation->type = 'working_hours';
        $vacation->start_time = $request->start_time;
        $vacation->end_time = $request->end_time;
        $vacation->status = 1;
        $vacation->created_at = now();
        $vacation->updated_at = now();
        $vacation->branch_id = $request->branch_id;
        $vacation->save();
        return response()->json(['status'=>1,'message'=>translate('working hours added successfully!')]);
    }
    
    public function working_hours_update(Request $request){
        $request->validate([
            'id' => 'required',
            'branch_id' => 'required',
            'start_time' => 'required',
            'end_time'=> 'required'
        ]);
        $vacation = $this->holdayAnnounceMent->where(['branch_id'=>$request->branch_id,'type'=>'working_hours'])->get();
        if(empty($vacation)){
            return response()->json(['status'=>0,'message'=>translate('working hours not exist with this branch!')]);
        }
        $vacation = $this->holdayAnnounceMent->find($request->id);
        $vacation->type = 'working_hours';
        $vacation->start_time = $request->start_time;
        $vacation->end_time = $request->end_time;
        $vacation->status = 1;
        $vacation->updated_at = now();
        $vacation->branch_id = $request->branch_id;
        $vacation->save();
        return response()->json(['status'=>1,'message'=>translate('working hours updated successfully!')]);
    }
    
    public function week_offs_data(Request $request){
        $week_offs = $this->holdayAnnounceMent->with('branch')->where('type','week_offs')->get();
        return response()->json($week_offs);
    }
    
    public function post_week_offs(Request $request){
        $request->validate([
            'branch_id' => 'required',
            'week_offs' => 'required',
            
        ]);
         
        $week_off = $this->holdayAnnounceMent->where(['branch_id'=>$request->branch_id,'type'=>'week_offs'])->first();
        if(!empty($week_off) && isset($week_off)){
            $week_off = $this->holdayAnnounceMent->find($week_off->id);
            $week_off->week_offs = json_encode($request['week_offs']);
            $week_off->updated_at = now();
            $week_off->save();
            return response()->json(['status'=>1,'message'=>translate('week_offs_hours_updated_successfully!')]);
        }
        $week_off = $this->holdayAnnounceMent;
        $week_off->type = 'week_offs';
        $week_off->week_offs = json_encode($request['week_offs']);
        $week_off->status = 1;
        $week_off->created_at = now();
        $week_off->updated_at = now();
        $week_off->branch_id = $request->branch_id;
        $week_off->save();
        return response()->json(['status'=>1,'message'=>translate('week_offs_hours_added_successfully!')]);
    }
    
    public function week_off_delete(Request $request){
        $request->validate([
            'id' => 'required',
        ]);
        $week_off=$this->holdayAnnounceMent->find($request->id);
        $week_off->delete();
        return response()->json(['status'=>1,'message'=>translate('week_off_deleted_successfully!')]);
    }
    
    public function get_holidays(){
        $holidays=$this->holdayAnnounceMent->active()->get();
        $days=[];
        foreach($holidays as $holiday){
            if($holiday->type=="vacation"){
                $start_date = Carbon::parse($holiday->start_date);
                $end_date = Carbon::parse($holiday->end_date);
                for ($date = $start_date; $date->lte($end_date); $date->addDay()) {
                   
                    $days[]=[
                        'date'=>$date->toDateString(), 'message'=>translate($holiday->reason_name)
                        ];
                }
                
                
            }else if($holiday->type=="week_offs"){
                $data=json_decode($holiday->week_offs,true);
                foreach($data as $day){
                    $dayName = $day;
                    $currentDate = Carbon::now();
                    $nextDay = $currentDate->next($dayName);
                    $nextDay = $nextDay->toDateString();
                    $days[]=[
                        'date'=>$nextDay, 'message'=>translate('week_off')
                        ];
                }
                
                
            } 
        }
        return response()->json($days);
    }
}
