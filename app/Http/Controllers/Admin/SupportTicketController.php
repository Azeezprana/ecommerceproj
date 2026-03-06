<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\SupportTicket;
use App\Model\SupportReason;
use App\Model\BusinessSetting;
use App\Model\SupportTicketConv;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Brian2694\Toastr\Facades\Toastr;
use App\Exports\SupportReasonExport;
use Maatwebsite\Excel\Facades\Excel;
use App\CPU\sms_module;
use App\User;
use App\Model\Branch;
use App\Model\Admin;
use Illuminate\Validation\Rule;


class SupportTicketController extends Controller
{
    public function index(Request $request)
    {
        $query_param = [];
        $search = $request['search'];
        SupportTicket::where(['checked' => 0])->update(['checked' => 1]);
        if ($request->has('search')) {
            $key = explode(' ', $request['search']);
            $tickets = SupportTicket::orderBy('id', 'desc')->orderByRaw("CASE 
                WHEN status = 'pending' THEN 1 
                WHEN status = 'open' THEN 2 
                WHEN status = 'close' THEN 3 
                ELSE 4 END")
                ->where(function ($q) use ($key) {
                    foreach ($key as $value) {
                        $q->Where('subject', 'like', "%{$value}%")
                            ->orWhere('type', 'like', "%{$value}%")
                            ->orWhere('description', 'like', "%{$value}%")
                            ->orWhere('status', 'like', "%{$value}%");
                    }
                })
                ->when($request->has('priority') && $request['priority'] != 'all', function ($query) use ($request) {
                    $query->where('priority', $request['priority']);
                })
                ->when($request->has('status') && $request['status'] != 'all', function ($query) use ($request) {
                    $query->where('status', $request['status']);
                });
            $query_param = ['search' => $request['search']];
        } else {
            $tickets = SupportTicket::orderBy('id', 'desc')->orderByRaw("CASE 
                WHEN status = 'pending' THEN 1 
                WHEN status = 'open' THEN 2 
                WHEN status = 'close' THEN 3 
                ELSE 4 END")
                ->when($request->has('priority') && $request['priority'] != 'all', function ($query) use ($request) {
                    $query->where('priority', $request['priority']);
                })
                ->when($request->has('status') && $request['status'] != 'all', function ($query) use ($request) {
                    $query->where('status', $request['status']);
                });
        }
        $tickets = $tickets->paginate(Helpers::pagination_limit())->appends($query_param);
        return view('admin-views.support-ticket.view', compact('tickets', 'search'));
    }

    public function status(Request $request)
    {
        // return response()->json($request->all());
        $currency = SupportTicket::find($request->id);
        $currency->status = $request->status;
        $currency->save();

        return response()->json([
            $currency
        ], 200);
    }
    
    public function ticket_priority(Request $request)
    {
        $supportTicket = SupportTicket::find($request->id);
    
        if ($supportTicket) {
            $supportTicket->priority = $request->value ?? 'low';
            $supportTicket->save();
    
            return response()->json([
                'success' => true,
                'message' => 'Priority updated successfully',
                'ticket'  => $supportTicket
            ], 200);
        }
    
        return response()->json([
            'success' => false,
            'message' => 'Ticket not found'
        ], 404);
    }


    public function single_ticket($id)
    {
        $supportTicket = SupportTicket::where('id', $id)->get();
        return view('admin-views.support-ticket.singleView', compact('supportTicket'));
    }

    public function replay_submit(Request $request)
    {
        
        $reply = [
            'admin_message' => $request->replay,
            'admin_id' => $request->adminId,
            'support_ticket_id' => $request->id,
            'created_at' => now(),
            'updated_at' => now()
        ];
        $supportTicket = SupportTicket::find($request->id);
        if ($supportTicket) {
            if($supportTicket->status == 'pending'){
                $supportTicket->status = 'open';
                $supportTicket->save();
            }
        }
        SupportTicketConv::insert($reply);
        
        return redirect()->back();
    }
    
    
    // public function sr_index(Request $request)
    // {
        
    //     $branch_id = session()->get('admin_branch_id') ?? 1;
    //     $admin = Admin::find(auth('admin')->id());

    //     // Protect against unauthorized access
    //     if (!$admin) {
    //         abort(403, 'Unauthorized access');
    //     }

    //     // Determine branch access
    //     $branchAccess = $admin->branch_access ?? '';

    //     // Fetch branches based on access level
    //     $branches = ($branchAccess === 'all' || $admin->admin_role_id == 1)
    //         ? Branch::all()
    //         : Branch::whereIn('id', explode(',', $branchAccess))->get();
            
    //     $support_reason_status = Helpers::get_business_settings('support_reasons_status') ?? 0;
    //     $query_param = [];
    //     $search = $request['search'];
    //     if ($request->has('search')) {
    //         $key = explode(' ', $request['search']);
    //         $support_reasons = SupportReason::orderBy('id', 'desc')
    //             ->where(function ($q) use ($key) {
    //                 foreach ($key as $value) {
    //                     $q->Where('reason_title', 'like', "%{$value}%")
    //                         ->orWhere('status', 'like', "%{$value}%");
    //                 }
    //             });
    //         $query_param = ['search' => $request['search']];
    //     } else {
    //         $support_reasons = SupportReason::orderBy('id', 'desc');
    //     }
       
    //     $support_reasons = $support_reasons
    //                 ->when($branch_id !== 'all', function ($query) use ($branch_id) {
    //                     return $query->where('branch_id', $branch_id);
    //                 })->paginate(Helpers::pagination_limit())->appends($query_param);
    //     $remove_flag = Helpers::get_business_settings('remove_flag') ?? 0;
    //     return view('admin-views.support-reasons.index', compact('support_reasons', 'search','support_reason_status', 'branches','remove_flag'));
    // }
    
    public function sr_index(Request $request)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $admin = Admin::find(auth('admin')->id());
        if (!$admin) { abort(403, 'Unauthorized access'); }
    
        $branchAccess = $admin->branch_access ?? '';
        $branches = ($branchAccess === 'all' || $admin->admin_role_id == 1)
            ? Branch::all()
            : Branch::whereIn('id', explode(',', $branchAccess))->get();
    
        $support_reason_status = Helpers::get_business_settings('support_reasons_status') ?? 0;
    
        $query_param = [];
        $search      = $request->get('search');
        $reasonType  = $request->get('reason_type'); // SUPPORT / ORDER / null
    
        $support_reasons = SupportReason::orderBy('id', 'desc');
    
        if ($search) {
            $key = explode(' ', $search);
            $support_reasons->where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->where('reason_title', 'like', "%{$value}%")
                      ->orWhere('status', 'like', "%{$value}%");
                }
            });
            $query_param['search'] = $search;
        }
    
        if ($reasonType) {
            $support_reasons->where('reason_type', $reasonType);
            $query_param['reason_type'] = $reasonType;
        }
    
        $support_reasons = $support_reasons
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
            ->paginate(Helpers::pagination_limit())
            ->appends($query_param);
    
        $remove_flag = Helpers::get_business_settings('remove_flag') ?? 0;
    
        return view('admin-views.support-reasons.index', compact(
            'support_reasons',
            'search',
            'support_reason_status',
            'branches',
            'remove_flag',
            'reasonType'
        ));
    }

    
    // public function sr_store(Request $request)
    // {
        
    
    //     $request->validate([
    //         'branch_id' => 'required',
    //         'reason_title' => [
    //             'required',
    //             'string',
    //             'max:50',
    //             'regex:/^[A-Za-z0-9 ]+$/',
    
    //             // CASE-INSENSITIVE UNIQUE CHECK
    //             Rule::unique('support_reasons')->where(function ($query) use ($request) {
    //                 return $query
    //                     ->where('branch_id', $request->branch_id)
    //                     ->whereRaw('LOWER(reason_title) = ?', [strtolower($request->reason_title)]);
    //             }),
    //         ],
    //     ], [
    //         'branch_id.required'       => 'Branch is required.',
    //         'reason_title.required'    => 'Reason title is required.',
    //         'reason_title.max'         => 'Reason title must not exceed 50 characters.',
    //         'reason_title.regex'       => 'Reason title may only contain letters, numbers, and spaces.',
    //         'reason_title.unique'      => 'This reason already exists for this branch.',
    //     ]);
    
    //     // Save reason
    //     $support_reason = new SupportReason();
    //     $support_reason->reason_type  = 'OTHER';
    //     $support_reason->reason_title = trim($request->reason_title);
    //     $support_reason->status       = 1;
    //     $support_reason->branch_id    = $request->branch_id;
    //     $support_reason->save();
    //     $prompt_membership_flag = (\App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0) == 1;
    //     Toastr::success(
    //             $prompt_membership_flag
    //                 ? 'Order reason added successfully.'
    //                 : 'Support reason added successfully.'
    //         );
    //     return back();
    // }
    public function sr_store(Request $request)
    {
        $request->validate([
            'branch_id'    => 'required',
            'reason_title' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9 ]+$/',
                Rule::unique('support_reasons')->where(function ($query) use ($request) {
                    return $query
                        ->where('branch_id', $request->branch_id)
                        ->whereRaw('LOWER(reason_title) = ?', [strtolower($request->reason_title)]);
                }),
            ],
        ], [
            'branch_id.required'      => 'Branch is required.',
            'reason_title.required'   => 'Reason title is required.',
            'reason_title.max'        => 'Reason title must not exceed 50 characters.',
            'reason_title.regex'      => 'Reason title may only contain letters, numbers, and spaces.',
            'reason_title.unique'     => 'This reason already exists for this branch and type.',
        ]);
        $support_reason = new SupportReason();
        $support_reason->reason_type  = $request->reason_type ?? 'OTHER';
        $support_reason->reason_title = trim($request->reason_title);
        $support_reason->status       = 1;
        $support_reason->branch_id    = $request->branch_id;
        $support_reason->save();
    

        Toastr::success(
            $request->reason_type == 'ORDER'
                ? 'Order reason added successfully.'
                : 'Support reason added successfully.'
        );
    
        return back();
    }

    
    // public function sr_update(Request $request, $id)
    // {
        
    
        // $request->validate([
        //     'branch_id' => 'required',
        //     'reason_title' => [
        //         'required',
        //         'string',
        //         'max:50',
        //         'regex:/^[A-Za-z0-9 ]+$/',
    
        //         // Case-insensitive + branch-wise unique except current ID
        //         Rule::unique('support_reasons')->where(function ($query) use ($request, $id) {
        //             return $query
        //                 ->where('branch_id', $request->branch_id)
        //                 ->whereRaw('LOWER(reason_title) = ?', [strtolower($request->reason_title)])
        //                 ->where('id', '!=', $id); // exclude current row
        //         }),
        //     ],
        // ], [
        //     'branch_id.required' => 'Branch is required.',
        //     'reason_title.required' => 'Reason title is required.',
        //     'reason_title.max' => 'Reason title must not exceed 50 characters.',
        //     'reason_title.regex' => 'Reason title may only contain letters, numbers and spaces.',
        //     'reason_title.unique' => 'This reason title already exists for this branch.',
        // ]);
    
    //     // Update data
    //     $support_reason = SupportReason::findOrFail($id);
    //     $support_reason->reason_title = trim($request->reason_title);
    //     $support_reason->branch_id = $request->branch_id;
    //     $support_reason->save();
    
    //     $prompt_membership_flag = (\App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0) == 1;
    //     Toastr::success(
    //             $prompt_membership_flag
    //                 ? 'Order reason updated successfully.'
    //                 : 'Support reason updated successfully.'
    //         );
    
    //     return redirect()
    //         ->route('admin.business-settings.support-reason.add-new')
    //         ->with('success', 'Support reason updated successfully.');
    // }
    public function sr_update(Request $request, $id)
    {
        $request->validate([
            'branch_id' => 'required',
            'reason_title' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9 ]+$/',
    
                // Case-insensitive + branch-wise unique except current ID
                Rule::unique('support_reasons')->where(function ($query) use ($request, $id) {
                    return $query
                        ->where('branch_id', $request->branch_id)
                        ->whereRaw('LOWER(reason_title) = ?', [strtolower($request->reason_title)])
                        ->where('id', '!=', $id); // exclude current row
                }),
            ],
        ], [
            'branch_id.required' => 'Branch is required.',
            'reason_title.required' => 'Reason title is required.',
            'reason_title.max' => 'Reason title must not exceed 50 characters.',
            'reason_title.regex' => 'Reason title may only contain letters, numbers and spaces.',
            'reason_title.unique' => 'This reason title already exists for this branch.',
        ]);
    
        $support_reason = SupportReason::findOrFail($id);
        $support_reason->reason_title = trim($request->reason_title);
        $support_reason->branch_id    = $request->branch_id;
        $support_reason->reason_type  = $request->reason_type ?? 'OTHER';
        $support_reason->save();
    
        $flag = (\App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0) == 1;
    
        Toastr::success(
            $request->reason_type == 'ORDER'
                ? 'Order reason updated successfully.'
                : 'Support reason updated successfully.'
        );
    
        return redirect()
            ->route('admin.business-settings.support-reason.add-new');
    }


    
    public function sr_delete(Request $request)
    {
        try {
            $support_reason = SupportReason::find($request->id);
    
            if (!$support_reason) {
                return response()->json([
                    'status' => false,
                    'message' => 'Support reason not found.'
                ], 404);
            }
    
            $support_reason->delete();
    
            return response()->json([
                'status' => true,
                'message' => 'Reason deleted successfully.'
            ]);
    
        } catch (\Exception $ex) {
            return response()->json([
                'status' => false,
                'message' => $ex->getMessage()
            ], 500);
        }
    }
    
    public function sr_status(Request $request)
    {
        try {
            $support_reason = SupportReason::find($request->id);
    
            if (!$support_reason) {
                return response()->json([
                    'success' => false,
                    'message' => 'Support reason not found.'
                ], 404);
            }
    
            $support_reason->status = $request->status;
            $support_reason->save();
    
            return response()->json([
                'success' => true,
                'message' => 'Status updated successfully.'
            ]);
    
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'message' => $ex->getMessage()
            ], 500);
        }
    }
    
    public function sr_edit($id)
    {
        $admin = Admin::find(auth('admin')->id());

        // Protect against unauthorized access
        if (!$admin) {
            abort(403, 'Unauthorized access');
        }

        // Determine branch access
        $branchAccess = $admin->branch_access ?? '';

        // Fetch branches based on access level
        $branches = ($branchAccess === 'all' || $admin->admin_role_id == 1)
            ? Branch::all()
            : Branch::whereIn('id', explode(',', $branchAccess))->get();
            
        $support_reason_status = Helpers::get_business_settings('support_reasons_status') ?? 0;
        $support_reason = SupportReason::findOrFail($id);
        
        return view('admin-views.support-reasons.edit', compact('support_reason','support_reason_status', 'branches'));
    }



    
    
    public function sr_support_reason_status(Request $request)
    {
        try {
            if ($request->status === null) {
                $request->status = BusinessSetting::where('type', 'support_reasons_status')->value('value');
            }
    
            DB::table('business_settings')->updateOrInsert(
                ['type' => 'support_reasons_status'],
                ['value' => $request->status]
            );
    
            return response()->json([
                'status' => true,
                'message' => 'Support Reason Updated Successfully',
            ]);
    
        } catch (\Exception $ex) {
            return response()->json([
                'status' => false,
                'message' => $ex->getMessage(),
            ], 500);
        }
    }
    
    public function sr_export_excel(Request $request)
    {
        return Excel::download(new SupportReasonExport($request), 'support_order_reasons.xlsx');
    }
    
    public function support_ticket_close($id)
    {
        $support = SupportTicket::find($id);
        DB::table('support_tickets')->where(['id' => $id])->update([
            'status' => 'close',
            'updated_at' => now(),
        ]);
        
        $user = User::find($support->customer_id);
        
        sms_module::send_support_ticket(
            $user->phone,
            null, // OTP is not needed for support ticket
            'Support_ticket_close_by_admin',
            $id,
            $support->customer_id
        );
       
        Toastr::success('Ticket closed!');
        return back();
    }
    
    


}
