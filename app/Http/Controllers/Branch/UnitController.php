<?php

namespace App\Http\Controllers\Branch;

use App\CPU\Helpers;
use App\CPU\ImageManager;
use App\Http\Controllers\Controller;
use App\Model\Admin;
use App\Model\Unit;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Model\Translation;
use Rap2hpoutre\FastExcel\FastExcel;
use Illuminate\Validation\Rule;

class UnitController extends Controller
{
    public function add_new()
    {
        try{
             $br = Unit::latest()->paginate(Helpers::pagination_limit());
        
            $language=\App\Model\BusinessSetting::where('type','pnc_language')->first();
            $language = $language->value ?? null;
            $default_lang = 'en';
          
            return view('branch-views.unit.add-new', compact('br', 'language', 'default_lang'));
        }
        catch(\Exception $ex){
            return $ex->getMessage();
        }
       
    }

    public function store(Request $request)
    {
        
        // Convert all unit names to lowercase
        $request->merge([
            'units' => array_map('strtolower', $request->units ?? [])
        ]);
        
        // Validate input (ensure unit names are unique)
        $request->validate([
            'units.0' => 'required|unique:units,units',
        ], [
            'units.0.required'   => 'Unit name is required!',
            'units.0.unique'     => 'The unit name has already been taken.',
        ]);
        
        // Find the index for 'en' language
        $unitIndex = array_search('en', $request->lang, true);
        if ($unitIndex === false || !isset($request->units[$unitIndex])) {
            return response()->json(['error' => 'English unit name is missing!'], 422);
        }
        
        // Store unit in lowercase
        $unit = new Unit;
        $unit->units = strtolower($request->units[$unitIndex]);
        $unit->status = 1;
        $unit->save();
        
        try {
            foreach ($request->lang as $index => $key) {
                if (!empty($request->units[$index]) && $key !== 'en') {
                    Translation::updateOrInsert(
                        [
                            'translationable_type' => 'App\Model\Unit',
                            'translationable_id'   => $unit->id,
                            'locale'               => $key,
                            'key'                  => 'units'
                        ],
                        [
                            'value' => strtolower($request->units[$index]) // Store translations in lowercase
                        ]
                    );
                }
            }
        } catch (\Exception $ex) {
            return response()->json(['error' => $ex->getMessage()], 500);
        }
        
        //return response()->json(['success' => 'Unit added successfully!']);

        
        Toastr::success('Unit added successfully!');
        return back();
    }

    /**
     * Brand list show, search
     * @param Request $request
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    function list(Request $request)
    {
        $search      = $request['search'];
        $query_param = $search ? ['search' => $request['search']] : '';
        
        $br = Unit::when($request['search'], function ($q) use($request){
                $key = explode(' ', $request['search']);
                foreach ($key as $value) {
                    $q->Where('units', 'like', "%{$value}%")
                      ->orWhere('id', $value);
                }
            })
            ->latest()->paginate(Helpers::pagination_limit())->appends($query_param);
        
        return view('branch-views.unit.list', compact('br','search'));
    }

    /**
     * Export brand list by excel
     * @return string|\Symfony\Component\HttpFoundation\StreamedResponse
     * @throws \Box\Spout\Common\Exception\IOException
     * @throws \Box\Spout\Common\Exception\InvalidArgumentException
     * @throws \Box\Spout\Common\Exception\UnsupportedTypeException
     * @throws \Box\Spout\Writer\Exception\WriterNotOpenedException
     */
    public function export(){
        $brands = Unit::orderBy('id', 'DESC')->get();

        $data = array();
        foreach($brands as $brand){
            $data[] = array(
                'UNIT Name'      => $brand->units,
               
            );
        }

        return (new FastExcel($data))->download('brand_list.xlsx');
    }

    public function edit($id)
    {
        $b = Unit::where(['id' => $id])->withoutGlobalScopes()->first();
       
        return view('branch-views.unit.edit', compact('b'));
    }

    public function update(Request $request, $id)
    {
      
        // Convert all unit names to lowercase
        $request->merge([
            'units' => array_map('strtolower', $request->units ?? [])
        ]);
        
        // Validate input (ensure unit name is unique excluding the current ID)
        $request->validate([
            'units.0' => 'required|unique:units,units,' . $id,
        ], [
            'units.0.required'   => 'Unit name is required!',
            'units.0.unique'     => 'The unit has already been taken.',
        ]);
        
        // Find the unit by ID
        $brand = Unit::findOrFail($id); // Use findOrFail to throw an error if ID is not found
        
        // Find the index for 'en' language
        $unitIndex = array_search('en', $request->lang, true);
        if ($unitIndex === false || !isset($request->units[$unitIndex])) {
            return back()->withErrors(['units.0' => 'English unit name is required!']);
        }
        
        // Update unit in lowercase
        $brand->units = strtolower($request->units[$unitIndex]);
        $brand->save();
        
        foreach ($request->lang as $index => $key) {
            if (!empty($request->units[$index]) && $key !== 'en') {
                Translation::updateOrInsert(
                    [
                        'translationable_type' => 'App\Model\Unit',
                        'translationable_id'   => $brand->id,
                        'locale'               => $key,
                        'key'                  => 'units'
                    ],
                    [
                        'value' => strtolower($request->units[$index]) // Store translations in lowercase
                    ]
                );
            }
        }
        
        // Show success message
        Toastr::success('Unit updated successfully!');
        return back();
    }

    public function status_update(Request $request)
    {
        $brand = Unit::find($request['id']);
        $brand->status = $request['status'];

        if($brand->save()){
            $success = 1;
        }else{
            $success = 0;
        }
        return response()->json([
            'success' => $success,
        ], 200);
    }

    public function delete(Request $request)
    {
        $translation = Translation::where('translationable_type','App\Model\Brand')
                                    ->where('translationable_id',$request->id);
        $translation->delete();
        $brand = Unit::find($request->id);
        ImageManager::delete('/brand/' . $brand['image']);
        $brand->delete();
        return response()->json();
    }
}
