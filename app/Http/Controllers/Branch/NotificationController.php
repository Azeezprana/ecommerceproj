<?php

namespace App\Http\Controllers\Branch;

use App\CPU\Helpers;
use App\CPU\ImageManager;
use App\Http\Controllers\Controller;
use App\Model\Notification;
use App\User;
use Brian2694\Toastr\Facades\Toastr;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $query_param = [];
        $search = $request['search'];
        if ($request->has('search'))
        {
            $key = explode(' ', $request['search']);
            $notifications = Notification::where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->Where('title', 'like', "%{$value}%");
                }
            });
            $query_param = ['search' => $request['search']];
        }else{
            $notifications = new Notification();
        }
        $notifications = $notifications->latest()->paginate(Helpers::pagination_limit())->appends($query_param);
        return view('branch-views.notification.index', compact('notifications','search'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required',
            'description' => 'required',
            'customer_type' => 'required|in:all,selected',
            'schedule_type' => 'required|in:now,schedule',
            'customer_ids' => 'required_if:customer_type,selected',
            'start_time'    => 'required_if:schedule_type,schedule',
            'end_time'      => 'required_if:schedule_type,schedule',
            'time_duration' => 'nullable|required_if:schedule_type,schedule|numeric',
        ], [
            'title.required' => 'title is required!',
        ]);

        $notification = new Notification;
        $notification->title = $request->title;
        $notification->description = $request->description;
        $notification->customer_type = $request->customer_type;

        if ($request->has('image')) {
            $notification->image = ImageManager::upload('notification/', 'png', $request->file('image'));
        } else {
            $notification->image = 'null';
        }
        
        if ($request->customer_type === 'all') {
            $notification->customer_id = 'all';
        } else {
            $notification->customer_id = $request->customer_ids;
        }
        if ($request->filled('resource_type')) {
            $notification->resource_type = $request->resource_type;
            $notification->resource_id   = $request[$request->resource_type . '_id'] ?? null;
        } else {
            // Default behavior
            $notification->resource_type = 'text';
            $notification->resource_id   = null;
        }
        $notification->schedule_type = $request->schedule_type;

        if ($request->schedule_type === 'schedule') {
            $notification->start_time    = $request->start_time;
            $notification->end_time      = $request->end_time;
            $notification->time_duration = $request->time_duration;
        } else {
            $notification->start_time    = null;
            $notification->end_time      = null;
            $notification->time_duration = null;
        }

        $notification->status             = 1;
        $notification->notification_count = 1;
        $notification->save();

        try {
            // Helpers::send_push_notif_to_topic($notification);
            if ($request->schedule_type === 'now') {
                if ($request->customer_type === 'all') {
                    Helpers::send_push_notif_to_topic($notification);
                }
                else {
                    $customerIds = $request->customer_ids;
                    $tokens = User::whereIn('id', $customerIds)
                        ->whereNotNull('cm_firebase_token')
                        ->pluck('cm_firebase_token');
                    foreach ($tokens as $token) {
                        Helpers::send_push_notif_to_device($token, $notification);
                    }
                }
            }
        } catch (\Exception $e) {
            Toastr::warning('Push notification failed!');
        }

        Toastr::success('Notification sent successfully!');
        return back();
    }

    public function edit($id)
    {
        $notification = Notification::find($id);
        return view('branch-views.notification.edit', compact('notification'));
    }

    // public function update(Request $request, $id)
    // {
    //     $request->validate([
    //         'title' => 'required',
    //         'description' => 'required',
    //     ], [
    //         'title.required' => 'title is required!',
    //     ]);

    //     $notification = Notification::find($id);
    //     $notification->title = $request->title;
    //     $notification->description = $request->description;
    //     $notification->image = $request->has('image')? ImageManager::update('notification/', $notification->image, 'png', $request->file('image')):$notification->image;
    //     $notification->save();

    //     Toastr::success('Notification updated successfully!');
    //     return redirect('/branch/notification/add-new');
    // }
    
    public function update(Request $request, $id)
    {
        $request->validate([
            'title'         => 'required',
            'description'   => 'required',
            'customer_type' => 'required|in:all,selected',
            'schedule_type' => 'required|in:now,schedule',
            'customer_ids'  => 'required_if:customer_type,selected',
            'start_time'    => 'required_if:schedule_type,schedule',
            'end_time'      => 'required_if:schedule_type,schedule',
            'time_duration' => 'nullable|required_if:schedule_type,schedule|numeric',
        ], [
            'title.required' => 'title is required!',
        ]);
    
        $notification = Notification::findOrFail($id);
    
        // BASIC FIELDS
        $notification->title       = $request->title;
        $notification->description = $request->description;
        $notification->customer_type = $request->customer_type;
    
        // IMAGE
        if ($request->has('image')) {
            $notification->image = ImageManager::update(
                'notification/',
                $notification->image,
                'png',
                $request->file('image')
            );
        }
    
        // CUSTOMER LOGIC
        if ($request->customer_type === 'all') {
            $notification->customer_id = 'all';
        } else {
            // already coming as [5,6] string
            $notification->customer_id = $request->customer_ids;
        }
    
        // RESOURCE LOGIC (OPTIONAL)
        if ($request->filled('resource_type')) {
            $notification->resource_type = $request->resource_type;
            $notification->resource_id   = $request[$request->resource_type . '_id'] ?? null;
        } else {
            $notification->resource_type = 'text';
            $notification->resource_id   = null;
        }
    
        // SCHEDULE LOGIC
        $notification->schedule_type = $request->schedule_type;
    
        if ($request->schedule_type === 'schedule') {
            $notification->start_time    = $request->start_time;
            $notification->end_time      = $request->end_time;
            $notification->time_duration = $request->time_duration;
        } else {
            $notification->start_time    = null;
            $notification->end_time      = null;
            $notification->time_duration = null;
        }
    
        $notification->save();
    
        Toastr::success('Notification updated successfully!');
        return redirect()->route('/branch/notification/add-new');
    }

    public function status(Request $request)
    {
        if ($request->ajax()) {
            $notification = Notification::find($request->id);
            $notification->status = $request->status;
            $notification->save();
            $data = $request->status;
            return response()->json($data);
        }
    }

    public function resendNotification(Request $request){
        $notification = Notification::find($request->id);

        $data = array();
        try {
            Helpers::send_push_notif_to_topic($notification);
            $notification->notification_count += 1;
            $notification->save();

            $data['success'] = true;
            $data['message'] = \App\CPU\translate("Push notification successfully!");
        } catch (\Exception $e) {
            $data['success'] = false;
            $data['message'] = \App\CPU\translate("Push notification failed!");
        }

        return $data;
    }

    public function delete(Request $request)
    {
        $notification = Notification::find($request->id);
        ImageManager::delete('/notification/' . $notification['image']);
        $notification->delete();
        return response()->json();
    }
    
    public function customer_list(Request $request)
    {
        if ($request->has('ids') && is_array($request->ids)) {
    
            $customers = User::where('is_active', 1)
                ->whereIn('id', $request->ids)
                ->get(['id', 'f_name', 'l_name', 'phone']);
    
            return response()->json([
                'data' => $customers
            ]);
        }
    
        $query = User::where('is_active', 1);
    
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('f_name', 'like', "%{$request->search}%")
                  ->orWhere('l_name', 'like', "%{$request->search}%")
                  ->orWhere('phone', 'like', "%{$request->search}%");
            });
        }
    
        $customers = $query->paginate(Helpers::pagination_limit());
    
        return response()->json($customers);
    }
}
