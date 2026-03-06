<?php

namespace App\Http\Controllers\Branch;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\Branch;
use App\CPU\ImageManager;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    // public function index(Request $request)
    // {
    //     $query_param = [];
    //     $search = $request['search'] ?? null;

    //     if ($request->has('search')) {
    //         $key = explode(' ', $search);
    //         $branches = Branch::where(function ($q) use ($key) {
    //             foreach ($key as $value) {
    //                 $q->orWhere('name', 'like', "%{$value}%");
    //             }
    //         })->orderBy('id', 'desc');

    //         $query_param = ['search' => $search];
    //     } else {
    //         $branches = Branch::orderBy('id', 'desc');
    //     }
    //     $areas = UAE_AREA_CODES;
    //     $filteredAreas = collect($areas)->filter(function ($area) {
    //         return (!isset($area['status']) || $area['status'] == 1);
    //   })->values();
       
    //     $branches = $branches->paginate(Helpers::pagination_limit())->appends($query_param);
    //     return view('branch-views.branch.add-new', compact('branches', 'search','filteredAreas'));
    // }
    
    public function index(Request $request)
    {
        $query_param = [];
        $search = $request['search'] ?? null;
    
        if ($request->has('search')) {
            $key = explode(' ', $search);
            $branches = Branch::where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->orWhere('name', 'like', "%{$value}%");
                }
            })->orderBy('id', 'desc');
    
            $query_param = ['search' => $search];
        } else {
            $branches = Branch::orderBy('id', 'desc');
        }
    
        // Get all areas from config
        $areas = UAE_CITIES;
    
        // Get all areas column values
        $areaData = Branch::pluck('areas')->toArray(); // e.g., ["[\"Al Dafrah\"]", null, "[\"Abu Dhabi Mall\"]"]
    
        // Extract assigned area names from JSON strings
        $assignedAreas = collect($areaData)
            ->filter() // removes null
            ->flatMap(function ($item) {
                $decoded = json_decode($item, true);
                return is_array($decoded) ? $decoded : [];
            })
            ->unique()
            ->toArray();
    
        // Filter only active and unassigned areas
        $filteredAreas = collect($areas)->filter(function ($area) use ($assignedAreas) {
            return (
                (!isset($area['status']) || $area['status'] == 1) &&
                !in_array($area['name'], $assignedAreas)
            );
        })->values();
    
        $branches = $branches->paginate(Helpers::pagination_limit())->appends($query_param);
        $non_indian_flag = Helpers::get_business_settings('non_indian_flag') ?? 0;
        return view('branch-views.branch.add-new', compact('branches', 'search', 'filteredAreas','non_indian_flag'));
    }



    public function list(Request $request)
    {
        
        $query_param = [];
        $search = $request['search'] ?? null;

        if ($request->has('search')) {
            $key = explode(' ', $search);
            $branches = Branch::where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->orWhere('name', 'like', "%{$value}%")
                      ->orWhere('id', 'like', "%{$value}%");
                }
            })->orderBy('id', 'desc');

            $query_param = ['search' => $search];
        } else {
            $branches = Branch::orderBy('id', 'desc');
        }
        
        $branches = $branches->paginate(Helpers::pagination_limit())->appends($query_param);
        $non_indian_flag = Helpers::get_business_settings('non_indian_flag') ?? 0;
        return view('branch-views.branch.list', compact('branches', 'search','non_indian_flag'));
    }

    public function store(Request $request)
    {
        // return $request;
        $request->validate([
            'name' => 'required|max:255|unique:branches',
            'email' => 'required|max:255|unique:branches',
            'password' => 'required|min:8|max:255',
            'image' => 'required|max:2048'
        ], [
            'name.required' => \App\CPU\translate('Name is required!'),
            'name.unique' => \App\CPU\translate('Name must be unique'),
            'email.required' => \App\CPU\translate('Email is required!'),
            'email.unique' => \App\CPU\translate('Email must be unique'),
            'password.required' => \App\CPU\translate('Password is required!'),
            'image.required' => \App\CPU\translate('Image is required!')
        ]);

        $image_name = $request->file('image') 
            ? ImageManager::upload('branch/', 'png', $request->file('image'))
            : 'def.png';

        $branch = new Branch();
        $branch->name = trim(strtoupper($request->name));
        $branch->f_name = $request->first_name;
        $branch->l_name = $request->last_name;
        $branch->email = $request->email;
        $branch->phone = $request->phone;
        $branch->password = bcrypt($request->password);
        $branch->decrypt_password = $request->password;
        $branch->latitude = $request->latitude;
        $branch->longitude = $request->longitude;
        $branch->street_address = $request->street_address;
        $branch->street_address_line_2 = $request->street_address_line_2;
        $branch->city = $request->city;
        $branch->state = $request->state;
        $branch->zip_code = $request->zip_code;
        $branch->country = $request->country;
        $branch->coverage = $request->coverage ?? 0;
        // $branch->areas = $request->areas ?? 0;
        $branch->areas = json_encode($request->areas ?? []);
        $branch->image = $image_name;
        $branch->currency_symbol = $request->currency_symbol;
        $branch->save();

        Toastr::success(\App\CPU\translate('Branch added successfully!'));
        return redirect('branch/branch/list');
    }

    // public function edit($id)
    // {
    //     $branch = Branch::find($id);
    //     $areas = UAE_AREA_CODES;
    //     $filteredAreas = collect($areas)->filter(function ($area) {
    //         return (!isset($area['status']) || $area['status'] == 1);
    //   })->values();
    //     return view('branch-views.branch.edit', compact('branch','filteredAreas'));
    // }
    
    public function edit($id)
    {
        $branch = Branch::find($id);
        $areas = UAE_CITIES;
    
        // Get all other branches' areas (excluding current branch)
        $otherBranchesAreaData = Branch::where('id', '!=', $id)->pluck('areas')->toArray();
    
        // Extract assigned area names from other branches
        $assignedAreas = collect($otherBranchesAreaData)
            ->filter() // removes null
            ->flatMap(function ($item) {
                $decoded = json_decode($item, true);
                return is_array($decoded) ? $decoded : [];
            })
            ->unique()
            ->toArray();
    
        // Decode current branch areas (so we can allow them even if assigned)
        $currentBranchAreas = is_array($branch->areas)
            ? $branch->areas
            : (json_decode($branch->areas, true) ?? []);
    
        // Filter areas: active AND not assigned elsewhere OR it's assigned to this branch
        $filteredAreas = collect($areas)->filter(function ($area) use ($assignedAreas, $currentBranchAreas) {
            return (!isset($area['status']) || $area['status'] == 1) &&
                   (!in_array($area['name'], $assignedAreas) || in_array($area['name'], $currentBranchAreas));
        })->values();
        $non_indian_flag = Helpers::get_business_settings('non_indian_flag') ?? 0;
        return view('branch-views.branch.edit', compact('branch', 'filteredAreas','non_indian_flag'));
    }


    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|max:255|unique:branches,name,' . $id,
            'email' => 'required|max:255|unique:branches,email,' . $id
        ], [
            'name.required' => \App\CPU\translate('Name is required!'),
            'email.required' => \App\CPU\translate('Email is required!'),
            'email.unique' => \App\CPU\translate('Email must be unique!'),
        ]);

        $branch = Branch::find($id);
        $branch->name = trim(strtoupper($request->name));
        $branch->f_name = $request->first_name;
        $branch->l_name = $request->last_name;
        $branch->email = $request->email;
        $branch->phone = $request->phone;

        if ($request->filled('password')) {
            $branch->password = bcrypt($request->password);
            $branch->decrypt_password = $request->password;
        }

        $branch->latitude = $request->latitude;
        $branch->longitude = $request->longitude;
        $branch->street_address = $request->street_address;
        $branch->street_address_line_2 = $request->street_address_line_2;
        $branch->city = $request->city;
        $branch->state = $request->state;
        $branch->zip_code = $request->zip_code;
        $branch->country = $request->country;
        $branch->coverage = $request->coverage ?? 0;
        // $branch->areas = $request->areas ?? 0;
        $branch->areas = json_encode($request->areas ?? []);

        if ($request->hasFile('image')) {
            $branch->image = ImageManager::update('branch/', $branch->image, 'png', $request->file('image'));
        }

        $branch->save();
        Toastr::success(\App\CPU\translate('Branch updated successfully!'));
        return redirect('branch/branch/list');
        // return back();
    }

    public function delete(Request $request)
    {
        $branch = Branch::where('id', $request->id)
                        ->whereNotIn('id', [1])
                        ->first();

        if ($branch) {
            $branch->delete();
            Toastr::success(\App\CPU\translate('Branch removed!'));
        } else {
            Toastr::warning(\App\CPU\translate('Access denied!'));
        }

        return back();
    }
    
    public function status($id, $status)
    {
        try {
            $branch = Branch::findOrFail($id);
            $branch->status = $status;
            $branch->save();
    
            return response()->json([
                'success' => true,
                'message' => $status == 1 
                    ? \App\CPU\translate('Branch activated successfully!') 
                    : \App\CPU\translate('Branch disabled successfully!')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to update branch status.'
            ], 500);
        }
    }

    // public function status(Request $request)
    // {
    //     $branch = Branch::find($request->id);
    //     $branch->status = $request->status;
    //     $branch->save();

    //     Toastr::success(\App\CPU\translate('Branch status updated!'));
    //     return back();
    // }
}
