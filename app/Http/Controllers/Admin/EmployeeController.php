<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\CPU\ImageManager;
use App\Http\Controllers\Controller;
use App\Model\Admin;
use App\Model\AdminRole;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Model\Branch;
use App\Model\Village;

class EmployeeController extends Controller
{

    public function add_new()
    {
        $branches = Branch::get();
        $rls = AdminRole::whereNotIn('id', [1])->get();
        return view('admin-views.employee.add-new', compact('rls','branches'));
    }

    public function store(Request $request)
    {
        $prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0;
        $request->validate([
            'name' => 'required',
            'role_id' => 'required',
            'image' => 'required',
            'email' => 'required|email|unique:admins',
            'password'=>'required',
            'phone'=>'required',
            'village_id' => $prompt_membership_flag == 1 ? 'required' : 'nullable',
            'address'    => $prompt_membership_flag == 1 ? 'required' : 'nullable',

        ], [
            'name.required' => 'Role name is required!',
            'role_name.required' => 'Role id is Required',
            'email.required' => 'Email id is Required',
            'image.required' => 'Image is Required',
            'village_id.required' => 'Village is required.',
            'address.required' => 'Address is required.'
        ]);

        if ($request->role_id == 1) {
            Toastr::warning('Access Denied!');
            return back();
        }
        $branchIds = $request->branch_ids ?? "all";
        $data='all';
        if (in_array('all', $branchIds)) {
            $data = "all"; // Retrieve all records
        } else {
            // Filter based on the provided branch IDs
            $data = Branch::whereIn('id', $branchIds)->get()->pluck('id')->implode(',');
        }
        $employee_id = DB::table('admins')->insert([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'admin_role_id' => $request->role_id,
            'password' => bcrypt($request->password),
            'decrypt_password' => $request->password,
            'status'=>1,
            'image' => ImageManager::upload('admin/', 'png', $request->file('image')),
            'created_at' => now(),
            'updated_at' => now(),
            'branch_access' => $data ?? "all",
            'village_id' => $prompt_membership_flag == 1 ? $request->village_id : null,
        ]);
        
        // If flag on, create gramsathi address with employee_id = admin_id
        if ($prompt_membership_flag == 1) {
            DB::table('gramsathi_addresses')->insert([
                'employee_id' => $employee_id,
                'contact_person_name' => $request->name,
                'address_type' => $request->address_type ?? 'home',
                'address' => $request->address,
                'city' => $request->city,
                'area' => $request->area,
                'flat_no' => $request->flat_no,
                'landmark' => $request->landmark,
                'phone' => $request->phone,
                'email' => $request->email,
                'zip' => $request->zip,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'is_default' => 1,
                'village_id' => $prompt_membership_flag == 1 ? $request->village_id : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if ($prompt_membership_flag == 1) {
            Toastr::success('Gramasathi added successfully!');
        } else {
            Toastr::success('Employee added successfully!');
        }
        return redirect()->route('admin.employee.list');
    }

    function list(Request $request)
    {
        $search = $request['search'];
        $key = explode(' ', $request['search']);
        $em = Admin::with(['role'])->whereNotIn('id', [1])
                    ->when($search!=null, function($query) use($key){
                        foreach ($key as $value) {
                            $query->where('name', 'like', "%{$value}%")
                                ->orWhere('phone', 'like', "%{$value}%")
                                ->orWhere('email', 'like', "%{$value}%");
                        }
                    })
                    ->paginate(Helpers::pagination_limit());
        return view('admin-views.employee.list', compact('em','search'));
    }

    public function edit($id)
    {
        $branches = Branch::get();
        $e = Admin::where(['id' => $id])->first();
        $rls = AdminRole::whereNotIn('id', [1])->get();
        $prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0;
        $address = null;
        
        if ($prompt_membership_flag == 1) {
            $address = DB::table('gramsathi_addresses')
                ->where('employee_id', $id)
                ->where('is_default', 1)
                ->first() ?? DB::table('gramsathi_addresses')
                    ->where('employee_id', $id)
                    ->orderBy('created_at', 'desc')
                    ->first();
        }
        return view('admin-views.employee.edit', compact('rls', 'e','branches', 'address'));
    }

    public function update(Request $request, $id)
    {
        $prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0;
        $request->validate([
            'name' => 'required',
            'role_id' => 'required',
            'email' => 'required|email|unique:admins,email,'.$id,
            'village_id' => $prompt_membership_flag == 1 ? 'required' : 'nullable',
            'address'    => $prompt_membership_flag == 1 ? 'required' : 'nullable',
        ], [
            'name.required' => 'Role name is required!',
            'village_id.required' => 'Village is required.',
            'address.required' => 'Address is required.'
        ]);

        if ($request->role_id == 1) {
            Toastr::warning('Access Denied!');
            return back();
        }

        $e = Admin::find($id);
        if ($request['password'] == null) {
            $pass = $e['password'];
            $dec_pass = $e['decrypt_password'];
        } else {
            if (strlen($request['password']) < 7) {
                Toastr::warning('Password length must be 8 character.');
                return back();
            }
            $pass = bcrypt($request['password']);
            $dec_pass = $request['password'];
        }

        if ($request->has('image')) {
            $e['image'] = ImageManager::update('admin/', $e['image'], 'png', $request->file('image'));
        }
        
        $branchIds = $request->branch_ids ?? "all";
        $data='all';
        if (in_array('all', $branchIds)) {
            $data = "all"; // Retrieve all records
        } else {
            // Filter based on the provided branch IDs
            $data = Branch::whereIn('id', $branchIds)->get()->pluck('id')->implode(',');
        }

        DB::table('admins')->where(['id' => $id])->update([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'admin_role_id' => $request->role_id,
            'password' => $pass,
            'decrypt_password' => $dec_pass,
            'image' => $e['image'],
            'updated_at' => now(),
            'branch_access' => $data ?? "all",
            'village_id' => $prompt_membership_flag == 1 ? $request->village_id : null,
        ]);
        
        // Update or create gramsathi address
        if ($prompt_membership_flag == 1) {
            $address_data = [
                'employee_id' => $id,
                'contact_person_name' => $request->name,
                'address_type' => $request->address_type ?? 'home',
                'address' => $request->address,
                'city' => $request->city,
                'area' => $request->area,
                'flat_no' => $request->flat_no,
                'landmark' => $request->landmark,
                'phone' => $request->phone,
                'email' => $request->email,
                'zip' => $request->zip,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'is_default' => 1,
                'village_id' => $prompt_membership_flag == 1 ? $request->village_id : null,
                'updated_at' => now(),
            ];
        
            $existing_address = DB::table('gramsathi_addresses')
                ->where('employee_id', $id)
                ->where('is_default', 1)
                ->first();
        
            if ($existing_address) {
                DB::table('gramsathi_addresses')
                    ->where('id', $existing_address->id)
                    ->update($address_data);
            } else {
                $address_data['created_at'] = now();
                DB::table('gramsathi_addresses')->insert($address_data);
            }
        }

        if ($prompt_membership_flag == 1) {
            Toastr::success('Gramasathi updated successfully!');
        } else {
            Toastr::success('Employee updated successfully!');
        }
        return back();
    }
    public function status(Request $request)
    {
        $employee = Admin::find($request->id);
        $employee->status = $request->status;
        $employee->save();
    
        Toastr::success('Employee status updated!');
        return back();
    }
    
    // public function village_index(Request $request)
    // {
    //     $q = $request->get('q');
    //     $villages = Village::when($q, function ($qB) use ($q) {
    //             $qB->where('name', 'like', "%{$q}%");
    //         })
    //         ->orderBy('id', 'DESC')
    //         ->get();  

    //     return response()->json(['status'=>true,'message'=>"Villages fetched successfully", 'data'=>$villages], 201);
    // }
    public function village_index(Request $request)
    {
        $search = $request->q ?? '';
    
        $villages = Village::when($search, function($q) use ($search) {
                            $q->where('name', 'like', "%{$search}%");
                        })
                        ->orderBy('name')
                        ->paginate(Helpers::pagination_limit());   // 👈 pagination added
    
        return response()->json($villages);
    }


    public function village_store(Request $request)
    {
        $request->validate([
            'name' => [
                'required',
                'regex:/^[A-Za-z\s]+$/',    // alphabets + spaces only
                'max:50',
                'unique:villages,name'
            ],
        ], [
            'name.required' => 'Village name is required.',
            'name.regex'    => 'Village name must contain only letters.',
            'name.max'      => 'Village name cannot exceed 50 characters.',
            'name.unique'   => 'This village already exists.',
        ]);
    
        $village = Village::create([
            'name' => $request->name,
            'status' => 1
        ]);
    
        return response()->json([
            'status'  => true,
            'message' => 'Village created successfully',
            'data'    => $village,
        ], 201); 
    }

    public function village_update(Request $request, Village $village)
    {
        $request->validate([
            'name' => [
                'required',
                'regex:/^[A-Za-z\s]+$/',
                'max:50',
                'unique:villages,name,' . $village->id
            ],
        ], [
            'name.required' => 'Village name is required.',
            'name.regex'    => 'Village name must contain only letters.',
            'name.max'      => 'Village name cannot exceed 50 characters.',
            'name.unique'   => 'This village already exists.',
        ]);
    
        $village->update([
            'name' => $request->name,
            'status' => 1
        ]);
    
        return response()->json([
            'status'  => true,
            'message' => 'Village updated successfully',
            'data'    => $village->fresh(),
        ], 200);
    }
}
