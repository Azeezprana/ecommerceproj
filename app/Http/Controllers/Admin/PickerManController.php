<?php

namespace App\Http\Controllers\Admin;


use App\Http\Controllers\Controller;
use App\Model\DeliveryMan;
use App\CPU\ImageManager;
use App\CPU\Helpers;
use Illuminate\Support\Str;
use App\Model\PickerMan;
use App\Model\DMReview;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Rap2hpoutre\FastExcel\FastExcel;
use Illuminate\Support\Facades\DB;
use function App\CPU\translate;
use App\Model\Branch;
use App\Model\Admin;
use Session;

class PickerManController extends Controller
{
    
    
    public function index()
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $admin = Admin::find(auth('admin')->id());

        // Protect against unauthorized access
        if (!$admin) {
            abort(403, 'Unauthorized access');
        }

        // // Determine branch access
        // $branchAccess = $admin->branch_access ?? '';

        // // Fetch branches based on access level
        // $branches = ($branchAccess === 'all' || $admin->admin_role_id == 1)
        //     ? Branch::all()
        //     : Branch::whereIn('id', explode(',', $branchAccess))->get();
        
        $branchAccess = $branch_id == 'all' ? ($admin->branch_access ?? '') : $branch_id;

        // Fetch branches based on access level
        $branches = ($branchAccess === 'all')
            ? Branch::all()
            : Branch::whereIn('id', explode(',', $branchAccess))->get();
            
        $telephone_codes = TELEPHONE_CODES;
        
        return view('admin-views.picker-man.index', compact('telephone_codes', 'branches'));
    }
    
    
    public function list(Request $request)
    {
       
        try{
            $branch_id = Session::get('admin_branch_id') ?? 1;
            $query_param = [];
            $search = $request['search'];
            if($request->has('search'))
            {
                $key = explode(' ', $request['search']);
                $picker_men = PickerMan::with('branch')->where(function ($q) use ($key) {
                    foreach ($key as $value) {
                        $q->orWhere('f_name', 'like', "%{$value}%")
                            ->orWhere('l_name', 'like', "%{$value}%")
                            ->orWhere('phone', 'like', "%{$value}%")
                            ->orWhere('email', 'like', "%{$value}%");
                    }
                });
                $query_param = ['search' => $request['search']];
            }else{
                $picker_men = new PickerMan;
            }
            $picker_men = $picker_men
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->latest()->paginate()->appends($query_param);
        } catch(\Exception $ex){
            return $ex->getMessage();
        }
        
        $remove_flag = Helpers::get_business_settings('remove_flag') ?? 0;
        return view('admin-views.picker-man.list', compact('picker_men','search', 'remove_flag'));
    }
    
    
    public function search(Request $request)
    {
        $branch_id = Session::get('admin_branch_id') ?? 1;
        $key = explode(' ', $request['search']);
        $picker_men = PickerMan::with('branch')->where(function ($q) use ($key) {
            foreach ($key as $value) {
                $q->orWhere('f_name', 'like', "%{$value}%")
                    ->orWhere('l_name', 'like', "%{$value}%")
                    ->orWhere('email', 'like', "%{$value}%")
                    ->orWhere('phone', 'like', "%{$value}%")
                    ->orWhere('identity_number', 'like', "%{$value}%");
            }
        })->when($branch_id !== 'all', function ($query) use ($branch_id) {
            return $query->where('branch_id', $branch_id);
        })->get();
        return response()->json([
            'view' => view('admin-views.picker-man.partials._table', compact('picker_men'))->render()
        ]);
    }
    
    
    public function store(Request $request)
    {
        // $admin_count = DB::table('picker_men')->count();

        // // Allow only up to 4 admins, reject if already 4 or more
        // if ($admin_count >= 2) {
        //     Toastr::error('You cannot create more than 2 picker mans!');
        //     return redirect()->route('admin.picker-man.list');
        // }
        $request->validate([
            'branch_id' => 'required',
            'f_name' => 'required',
            'l_name' => 'required',
            'phone' => 'required',
            'email' => 'required|unique:picker_men,email',
            'country_code' => 'required',
            'password' => 'required|same:confirm_password|min:8'
        ], [
            'f_name.required' => 'First name is required!',
            'l_name.required' => 'Last name is required!'
        ]);

        $phone_combo_exists = PickerMan::where(['phone' => $request->phone, 'country_code' => $request->country_code])->exists();

        if ($phone_combo_exists) {
            Toastr::error('This Phone Number is already taken');
            return back();
        }

        $id_img_names = [];
        if (!empty($request->file('identity_image'))) {
            foreach ($request->identity_image as $img) {
                array_push($id_img_names, ImageManager::upload('delivery-man/', 'png', $img));
            }
            $identity_image = json_encode($id_img_names);
        } else {
            $identity_image = json_encode([]);
        }

        $pm = new PickerMan();
        $pm->seller_id = 0;
        $pm->f_name = $request->f_name;
        $pm->l_name = $request->l_name;
        $pm->address = $request->address;
        $pm->email = $request->email;
        $pm->country_code = $request->country_code;
        $pm->phone = $request->phone;
        $pm->identity_number = $request->identity_number;
        $pm->identity_type = $request->identity_type;
        $pm->identity_image = $identity_image;
        $pm->image = ImageManager::upload('delivery-man/', 'png', $request->file('image'));
        $pm->password = bcrypt($request->password);
        $pm->is_active = 1;
        $pm->auth_token=Str::random('50');
        $pm->branch_id = $request->branch_id ?? 1;
        $pm->save();

        Toastr::success('Picker-man added Successfully!');
        return redirect('admin/picker-man/list');
    }
    
    
    public function edit($id)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $admin = Admin::find(auth('admin')->id());

        // Protect against unauthorized access
        if (!$admin) {
            abort(403, 'Unauthorized access');
        }

        // // Determine branch access
        // $branchAccess = $admin->branch_access ?? '';

        // // Fetch branches based on access level
        // $branches = ($branchAccess === 'all' || $admin->admin_role_id == 1)
        //     ? Branch::all()
        //     : Branch::whereIn('id', explode(',', $branchAccess))->get();
        
        $branchAccess = $branch_id == 'all' ? ($admin->branch_access ?? '') : $branch_id;

        // Fetch branches based on access level
        $branches = ($branchAccess === 'all')
            ? Branch::all()
            : Branch::whereIn('id', explode(',', $branchAccess))->get();
            
        $picker_man = PickerMan::find($id);
        
        $telephone_codes = TELEPHONE_CODES;
        return view('admin-views.picker-man.edit', compact('picker_man','telephone_codes','branches'));
    }
    
    
    public function update(Request $request, $id)
    {
        $request->validate([
            'branch_id' => 'required',
            'f_name' => 'required',
            'l_name' => 'required',
            'email' => 'required|email|unique:picker_men,email,' . $id,
            'phone' => 'required',
            'country_code' => 'required',
        ], [
            'f_name.required' => 'First name is required!',
            'l_name.required' => 'Last name is required!'
        ]);

        if ($request->password) {
            $request->validate([
                'password' => 'required|min:6|same:confirm_password'
            ]);
        }

        $delivery_man = PickerMan::where(['id' => $id, 'seller_id' => 0])->first();

        $phone_combo_exists = PickerMan::where(['phone' => $request->phone, 'country_code' => $request->country_code])->first();

        if (isset($phone_combo_exists) && $phone_combo_exists->id != $delivery_man->id) {
            Toastr::error(translate('This_phone_number_is_already_taken'));
            return back();
        }

        // if (isset($delivery_man) && $request['email'] != $delivery_man['email']) {
        //     $request->validate([
        //         'email' => 'required|unique:delivery_men',
        //     ]);
        // }

        if (!empty($request->file('identity_image'))) {
            foreach (json_decode($delivery_man['identity_image'], true) as $img) {
                if (Storage::disk('public')->exists('delivery-man/' . $img)) {
                    Storage::disk('public')->delete('delivery-man/' . $img);
                }
            }
            $img_keeper = [];
            foreach ($request->identity_image as $img) {
                array_push($img_keeper, ImageManager::upload('delivery-man/', 'png', $img));
            }
            $identity_image = json_encode($img_keeper);
        } else {
            $identity_image = $delivery_man['identity_image'];
        }
        $delivery_man->seller_id = 0;
        $delivery_man->f_name = $request->f_name;
        $delivery_man->l_name = $request->l_name;
        $delivery_man->address = $request->address;
        $delivery_man->email = $request->email;
        $delivery_man->country_code = $request->country_code;
        $delivery_man->phone = $request->phone;
        $delivery_man->identity_number = $request->identity_number;
        $delivery_man->identity_type = $request->identity_type;
        $delivery_man->identity_image = $identity_image;
        $delivery_man->auth_token = Str::random('50');
        $delivery_man->branch_id = $request->branch_id ?? 1;
        $delivery_man->image = $request->has('image') ? ImageManager::update('delivery-man/', $delivery_man->image, 'png', $request->file('image')) : $delivery_man->image;
        $delivery_man->password = strlen($request->password) > 1 ? bcrypt($request->password) : $delivery_man['password'];
        $delivery_man->save();

        Toastr::success('picker-man updated successfully!');
        return redirect('admin/picker-man/list');
    }

    public function delete(Request $request)
    {
        $picker_man = PickerMan::find($request->id);
        if (Storage::disk('public')->exists('delivery-man/' . $picker_man['image'])) {
            Storage::disk('public')->delete('delivery-man/' . $picker_man['image']);
        }

        foreach (json_decode($picker_man['identity_image'], true) as $img) {
            if (Storage::disk('public')->exists('delivery-man/' . $img)) {
                Storage::disk('public')->delete('delivery-man/' . $img);
            }
        }

        $picker_man->delete();
        Toastr::success(translate('Picker-man removed!'));
        return back();
    }
    
    
    public function export()
    {
       
        $picker_man = PickerMan::get();
        //$delivery_man = $delivery_man->where(['is_picker'=>1]);
        $storage = [];

        foreach($picker_man as $pm){

           
            $storage[] = [
                'first_name' => $pm['f_name'],
                'last_name' => $pm['l_name'],
                'phone' => $pm['phone'],
                'email' => $pm['email'],
                'identity_type' => $pm['identity_type'],
                'identity_number' => $pm['identity_number']
            ];
        }
        return (new FastExcel($storage))->download('picker-man.xlsx');
    }
    
    
    public function status(Request $request)
    {
        
        $delivery_man = PickerMan::find($request->id);
        $delivery_man->is_active = $request->status;
        $delivery_man->save();
        
    }
}