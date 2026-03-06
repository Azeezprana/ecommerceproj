<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Brian2694\Toastr\Facades\Toastr;
use function App\CPU\translate;
use App\CPU\Helpers;
use App\Model\Admin;
use App\Model\Branch;
use App\Model\Area;

class AreaCreationController extends Controller
{
    public function index()
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $admin = Admin::find(auth('admin')->id());

        // Protect against unauthorized access
        if (!$admin) {
            abort(403, 'Unauthorized access');
        }
        
        $branchAccess = $branch_id == 'all' ? ($admin->branch_access ?? '') : $branch_id;

        // Fetch branches based on access level
        $branches = ($branchAccess === 'all')
            ? Branch::all()
            : Branch::whereIn('id', explode(',', $branchAccess))->get();
        
        return view('admin-views.area-creation.index', compact('branches'));
    }
    
    
    public function list(Request $request)
    {
        try {
            $branch_id = session()->get('admin_branch_id') ?? 1;
            $search = $request->input('search');
            $query_param = [];
    
            $areas = Area::with('branch');
    
            // 🔍 Search
            if ($search) {
                $key = explode(' ', $search);
    
                $areas->where(function ($q) use ($key) {
                    foreach ($key as $value) {
                        $q->orWhere('area_name', 'like', "%{$value}%");
                    }
                });
    
                $query_param['search'] = $search;
            }
    
            // 🏢 Branch filter
            if ($branch_id !== 'all') {
                $areas->where('branch_id', $branch_id);
            }
    
            // 📄 Pagination
            $areas = $areas
                ->latest()
                ->paginate(15)
                ->appends($query_param);
    
            return view('admin-views.area-creation.list', compact('areas', 'search'));
    
        } catch (\Exception $ex) {
            abort(500, $ex->getMessage());
        }
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|exists:branches,id',
            'area_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('areas')
                    ->where(fn ($q) => $q->where('branch_id', $request->branch_id))
            ],
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'coverage'  => 'required|numeric|min:0.1',
        ]);
    
        if ($validator->fails()) {
            Toastr::error(translate('Area name already exists for this branch'));
            return back()->withErrors($validator)->withInput();
        }
    
        Area::create($request->only([
            'branch_id','area_name','latitude','longitude','coverage'
        ]));
    
        Toastr::success(translate('Area created successfully'));
        return redirect()->route('admin.area-creation.list');
    }

    /**
     * Update Area
     */
    public function update(Request $request, $id)
    {
        $area = Area::findOrFail($id);
    
        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|exists:branches,id',
            'area_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('areas')
                    ->where(fn ($q) => $q->where('branch_id', $request->branch_id))
                    ->ignore($area->id)
            ],
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'coverage'  => 'required|numeric|min:0.1',
        ]);
       
        if ($validator->fails()) {
            Toastr::error(translate('Area name already exists for this branch'));
            return back()->withErrors($validator)->withInput();
        }
    
        $area->update($request->only([
            'branch_id','area_name','latitude','longitude','coverage'
        ]));
    
        Toastr::success(translate('Area updated successfully'));
        return redirect()->route('admin.area-creation.list');
    }

    public function edit($id)
    {
        $area = Area::findOrFail($id);
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $admin = Admin::find(auth('admin')->id());

        // Protect against unauthorized access
        if (!$admin) {
            abort(403, 'Unauthorized access');
        }

        
        
        $branchAccess = $branch_id == 'all' ? ($admin->branch_access ?? '') : $branch_id;

        // Fetch branches based on access level
        $branches = ($branchAccess === 'all')
            ? Branch::all()
            : Branch::whereIn('id', explode(',', $branchAccess))->get();

        return view('admin-views.area-creation.edit', compact('area','branches'));
    }

    

    public function delete($id)
    {
        Area::findOrFail($id)->delete();

        Toastr::success(translate('Area deleted successfully'));
        return back();
    }

    public function status(Request $request)
    {
        try{
            $area = Area::findOrFail($request->id);
    
            $area->status = $request->status; // ✅ set exact status
            $area->save();
        
            return response()->json([
                'success' => true,
                'message' => translate('Status updated successfully')
            ]);
        } catch(\Exception $ex){
            return response()->json([
                'success' => true,
                'message' => $ex->getMessage()
            ]);
        }
        
    }
}
