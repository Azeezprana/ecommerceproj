<?php

namespace App\Http\Controllers\Branch;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\BranchWiseRole;
use App\Model\BusinessSetting;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use function App\CPU\translate;
use App\Model\Branch;



class BranchWiseRoleSetupController extends Controller
{
    public function add_new()
    {
        $cancellations = BranchWiseRole::orderBy('created_at', 'asc')->paginate(Helpers::pagination_limit());
       
        $branches = Branch::get();
        return view('branch-views.business-settings.branchwise-role-setup.index', compact('cancellations', 'branches'));
    }

    public function store(Request $request)
    {
       
        $request->validate([
            'branch_id' => 'required|unique:branch_wise_roles',

        ],[
            'branch_id.required'=>'Branch Selection Required'
            ]);
        DB::table('branch_wise_roles')->insert([
            'branch_id' => $request['branch_id'],
            'module_permission' => json_encode($request['modules']),
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ]);
        Toastr::success(translate('Branch Role added successfully!'));
        return back();
    }

    public function edit($id)
    {
        $role = BranchWiseRole::with('branch')->where(['id' => $id])->first();
        $branches = Branch::get();
        // return response()->json(['massage'=>$role]);
        return view('branch-views.business-settings.branchwise-role-setup.edit', compact('role','branches'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'branch_id' => 'required',

        ],[
            'branch_id.required'=>'Branch Selection Required'
            ]);
        DB::table('branch_wise_roles')->where(['id' => $id])->update([
            'branch_id' => $request->branch_id,
            'module_permission' => json_encode($request['modules']),
            'status' => 1,
            'updated_at' => now()
        ]);

        Toastr::success(translate('Branch Role updated successfully!'));
        return redirect()->route('branch.business-settings.branch-wise-role-setup.add-new');
    }

    public function status(Request $request)
    {
        $cancel_reason = BranchWiseRole::find($request->id);
        $cancel_reason->status = $request->status;
        $cancel_reason->save();
        Toastr::success(translate('Branch wise  role status updated!'));
        return response()->json(['success'=>1,'message'=>'Branch wise  role status updated!']);
    }

    public function delete(Request $request)
    {
        
        $cancel_reason = BranchWiseRole::find($request->id);
        $cancel_reason->delete();
        Toastr::success(translate('Role was removed!'));
        return back();
    }
}
