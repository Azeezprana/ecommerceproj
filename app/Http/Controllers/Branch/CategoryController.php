<?php

namespace App\Http\Controllers\Branch;

use App\CPU\Helpers;
use App\CPU\ImageManager;
use App\Http\Controllers\Controller;
use App\Model\Category;
use App\Model\Product;
use App\Model\Translation;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Brian2694\Toastr\Facades\Toastr;
use Rap2hpoutre\FastExcel\FastExcel;
use Illuminate\Support\Facades\DB;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $remove_flag = Helpers::get_business_settings('remove_flag') ?? 0;
        $query_param = [];
        $search = $request['search'];
        if($request->has('search'))
        {
            $key = explode(' ', $request['search']);
            $categories = Category::where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->orWhere('name', 'like', "%{$value}%");
                }
            });
            $query_param = ['search' => $request['search']];
        }else{
            $categories = Category::where(['position' => 0]);
        }

        $categories = $categories->latest()->paginate(Helpers::pagination_limit())->appends($query_param);
        return view('branch-views.category.view', compact('categories', 'search', 'remove_flag'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'image' => 'required',
            'priority'=>'required'
        ], [
            'name.required' => 'Category name is required!',
            'image.required' => 'Please upload a Category image.',
            'priority.required' => 'Category priority is required!',
        ]);
        
        //  if ($request->hasFile('image')) {
        //     $image = $request->file('image');
        //     [$width, $height] = getimagesize($image);
    
        //     if ($width !== $height) {
        //         return back()->withErrors(['image' => 'Only 1:1 ratio images are allowed.'])->withInput();
        //     }
        // }

        $category = new Category;
        $category->name = $request->name[array_search('en', $request->lang)];
        $category->slug = Str::slug($request->name[array_search('en', $request->lang)]);
        $category->icon = ImageManager::upload('category/', 'png', $request->file('image'));
        $category->parent_id = 0;
        $category->position = 0;
        $category->priority = $request->priority;
        $category->start_time = $request->start_time ?? NULL;
        $category->end_time = $request->end_time ?? NULL;
        $category->save();

        $data = [];
        foreach ($request->lang as $index => $key) {
            if ($request->name[$index] && $key != 'en') {
                array_push($data, array(
                    'translationable_type' => 'App\Model\Category',
                    'translationable_id' => $category->id,
                    'locale' => $key,
                    'key' => 'name',
                    'value' => $request->name[$index],
                ));
            }
        }
        if (count($data)) {
            Translation::insert($data);
        }

        Toastr::success('Category added successfully!');
        return back();
    }

    public function edit(Request $request, $id)
    {
        $category = Category::with('translations')->withoutGlobalScopes()->find($id);
        return view('branch-views.category.category-edit', compact('category'));
    }

    public function update(Request $request)
    {
        $category = Category::find($request->id);
        $category->name = $request->name[array_search('en', $request->lang)];
        $category->slug = Str::slug($request->name[array_search('en', $request->lang)]);
        if ($request->image) {
            $category->icon = ImageManager::update('category/', $category->icon, 'png', $request->file('image'));
        }
        $category->priority = $request->priority;
        $category->start_time = $request->start_time ?? NULL;
        $category->end_time = $request->end_time ?? NULL;
        $category->save();

        foreach ($request->lang as $index => $key) {
            if ($request->name[$index] && $key != 'en') {
                Translation::updateOrInsert(
                    ['translationable_type' => 'App\Model\Category',
                        'translationable_id' => $category->id,
                        'locale' => $key,
                        'key' => 'name'],
                    ['value' => $request->name[$index]]
                );
            }
        }

        Toastr::success('Category updated successfully!');
        return back();
    }

    public function delete(Request $request)
    {
        $categories = Category::where('parent_id', $request->id)->get();
        if (!empty($categories)) {
            foreach ($categories as $category) {
                $categories1 = Category::where('parent_id', $category->id)->get();
                if (!empty($categories1)) {
                    foreach ($categories1 as $category1) {
                        $translation = Translation::where('translationable_type','App\Model\Category')
                                    ->where('translationable_id',$category1->id);
                        $translation->delete();
                        Category::destroy($category1->id);

                    }
                }
                $translation = Translation::where('translationable_type','App\Model\Category')
                                    ->where('translationable_id',$category->id);
                $translation->delete();
                Category::destroy($category->id);

            }
        }
        $translation = Translation::where('translationable_type','App\Model\Category')
                                    ->where('translationable_id',$request->id);
        $translation->delete();
        Category::destroy($request->id);

        return response()->json();
    }

    public function fetch(Request $request)
    {
        if ($request->ajax()) {
            $data = Category::where('position', 0)->orderBy('id', 'desc')->get();
            return response()->json($data);
        }
    }

    public function status(Request $request)
    {
        $category = Category::find($request->id);
        $category->home_status = $request->home_status;
        $category->save();
        // Toastr::success('Service status updated!');
        // return back();
        return response()->json([
            'success' => 1,
        ], 200);
    }
    
    
    public function refund_status(Request $request)
    {
        try {
            $category = Category::findOrFail($request->id);
            $oldStatus = $category->refund_status;
    
            $category->update([
                'refund_status' => $request->home_status
            ]);
    
            Product::where('category_id', $category->id)
                ->update(['refundable' => $request->home_status]);
    
            admin_log(
                'REFUND_STATUS_UPDATE',
                "Category ID {$category->id} refund status changed from {$oldStatus} to {$request->home_status}",
                'category'
            );
    
            return response()->json(['success' => 1], 200);
    
        } catch (\Exception $e) {
            admin_log(
                'REFUND_STATUS_ERROR',
                $e->getMessage(),
                'category'
            );
    
            return response()->json(['success' => 0], 500);
        }
    }
    
    public function replacement_status(Request $request)
    {
        try {
            $category = Category::findOrFail($request->id);
            $oldStatus = $category->replacement_status;
    
            $category->update([
                'replacement_status' => $request->home_status
            ]);
    
            Product::where('category_id', $category->id)
                ->update(['replaceable_or_exchangeable' => $request->home_status]);
    
            admin_log(
                'REPLACEMENT_STATUS_UPDATE',
                "Category ID {$category->id} replacement status changed from {$oldStatus} to {$request->home_status}",
                'category'
            );
    
            return response()->json(['success' => 1], 200);
    
        } catch (\Exception $e) {
            admin_log(
                'REPLACEMENT_STATUS_ERROR',
                $e->getMessage(),
                'category'
            );
    
            return response()->json(['success' => 0], 500);
        }
    }
    
    
    
    public function category_export(){
        try{
            //$branchId = auth('branch')->id() ?? 1; // Get the branch ID from the session
            $categories = Category::where('position',0)
                // ->when($branchId !== 'all', function ($q) use ($branchId) {
                //     // Filter categories based on the branch ID if it's not 'all'
                //     $q->whereHas('branches', function ($query) use ($branchId) {
                //         $query->where('branch_id', $branchId);
                //     });
                // })
                ->get();
            $data = array();
            foreach ($categories as $category) {
                $status = $category->home_status === 1 ? 'Active' : 'Inactive';
                // if ($branchId !== 'all') {
                //     $categoryBranch = $category->branches()->where('branch_id', $branchId)->first();
                //     if ($categoryBranch) {
                //         $status = $categoryBranch->pivot->status === 1 ? 'Active' : 'Inactive'; // Assuming you have a 'status' in the pivot table for branches
                //     }
                // }
                $sub_category=Category::where('position',1)->where('parent_id',$category->id)->get();
                if($sub_category->count()>0){
                    foreach($sub_category as $sub_category){
                        $sub_sub_category=Category::where('position',2)->where('parent_id',$sub_category->id)->get();
                        if($sub_sub_category->count()>0){
                            foreach($sub_sub_category as $sub_sub_category){
                                $data[] = array(
                                    
                                    'Category ID'    => $category->id,
                                    //'Category Code'    => $category->code,
                                    'Category Name'  => $category->name,
                                    'Sort Order'     => $category->priority,
                                    'Status of Category' => $status,
                                    //'Refund Status' =>$category->refund_status=== 1 ? 'Active' : 'Inactive',
                                    //'Replacement Status' =>$category->replacement_status=== 1 ? 'Active' : 'Inactive',
                                    'Sub Category id' => isset($sub_category) ? $sub_category->id :'',
                                    //'Sub Category Code' => isset($sub_category) ? $sub_category->code : '',
                                    'Sub Category Name' => isset($sub_category) ? $sub_category->name : '',
                                    'Sub Sub Category id' => isset($sub_sub_category) ? $sub_sub_category->id : '',
                                    //'Sub Sub Category Code' => isset($sub_sub_category) ? $sub_sub_category->code : '',
                                    'Sub Sub Category Name' => isset($sub_sub_category) ? $sub_sub_category->name :'',
                                );
                            }
                        } else{
                            $data[] = array(
                                'Category ID'    => $category->id,
                                //'Category Code'    => $category->code,
                                'Category Name'  => $category->name,
                                'Sort Order'     => $category->priority,
                                'Status of Category' =>$status,
                                //'Refund Status' =>$category->refund_status=== 1 ? 'Active' : 'Inactive',
                                //'Replacement Status' =>$category->replacement_status=== 1 ? 'Active' : 'Inactive',
                                'Sub Category id' => isset($sub_category) ? $sub_category->id :'',
                                //'Sub Category Code' => isset($sub_category) ? $sub_category->code : '',
                                'Sub Category Name' => isset($sub_category) ? $sub_category->name : '',
                                'Sub Sub Category id' => '',
                                //'Sub Sub Category Code' => '',
                                'Sub Sub Category Name' => '',
                            );
                        }
                         
                    }
                }else{
                    
                    $data[] = array(
                                'Category ID'    => $category->id,
                                //'Category Code'    => $category->code,
                                'Category Name'  => $category->name,
                                'Sort Order'     => $category->priority,
                                'Status of Category' =>$status,
                                //'Refund Status' =>$category->refund_status=== 1 ? 'Active' : 'Inactive',
                                //'Replacement Status' =>$category->replacement_status=== 1 ? 'Active' : 'Inactive',
                                //'Sub Category id' => '',
                                'Sub Category Code' => '',
                                'Sub Category Name' => '',
                                'Sub Sub Category id' => '',
                                //'Sub Sub Category Code' => '',
                                'Sub Sub Category Name' => '',
                            );
                }
                
                
            }
            
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
    
            // Set the company name and generated date
            $companyName = Helpers::get_business_settings('company_name'); // Set your company name here
            $generatedDate = now()->toFormattedDateString(); // or use any format you like
    
            // Write company name and generated date
            $sheet->setCellValue('A1', 'Company Name: ' . $companyName);
            $sheet->setCellValue('A2', 'Generated On: ' . $generatedDate);
            $sheet->mergeCells('A1:D1'); // Adjust the range as needed
            $sheet->mergeCells('A2:D2'); // Adjust the range as needed
    
            // Style the company name and generated date
            $sheet->getStyle('A1')->getFont()->setBold(true);
            $sheet->getStyle('A2')->getFont()->setBold(true);
            $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    
            // Prepare the headers
            $headers = ['Category ID', 'Category Name', 'Sort Order', 'Status of Category', 'Sub Category id', 'Sub Category Name', 'Sub Sub Category id', 'Sub Sub Category Name'];
    
            // Add headers to the sheet
            $column = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($column . '4', $header);
                $sheet->getStyle($column . '4')->getFont()->setBold(true); 
                $sheet->getStyle($column . '4')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                $sheet->getStyle($column . '4')->getFill()->getStartColor()->setARGB('ffea99'); // Set your desired color here
                $column++;
            }
    
            // Add data to the sheet
            $row = 5; // Start from row 5
            foreach ($data as $item) {
                $column = 'A';
                foreach ($item as $value) {
                    $sheet->setCellValue($column . $row, $value);
                    $column++;
                }
                $row++;
            }
    
            // Set header for download
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $fileName = 'category_list.xlsx';
    
            // Save to output buffer and return the file
            $response = new \Symfony\Component\HttpFoundation\StreamedResponse(function() use ($writer) {
                $writer->save('php://output');
            });
    
            $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $response->headers->set('Content-Disposition', 'attachment;filename="' . $fileName . '"');
            $response->headers->set('Cache-Control', 'max-age=0');
            return $response;
            
            return (new FastExcel($data))->download('category_list.xlsx');
        } catch(\Exception $ex){
            
        }
        

    }
    
    
    public function category_import_index()
    {
        return view('branch-views.category.category-import');
    }
    
    
    
    public function category_import(Request $request)
    {
        
        try {
            if (!$request->hasFile('categories_file')) {
                Toastr::error('Please upload a file.');
                return back();
            }
            
            $collections = (new FastExcel)->import($request->file('categories_file'));
            
        } catch (\Exception $exception) {
            Toastr::error('You have uploaded a wrong format file, please upload the right file.');
            return back();
        }
        
       try {
        $data = [];
        $catcount=0;
        $subcatcount=0;
        $subsubcount=0;
        $col_key = ['Code*', 'CategoryName*', 'CategoryImage*', 'SubCategoryCode', 'SubCategoryName', 'SubCategoryImage', 'SubSubCategoryCode', 'SubSubCategoryName', 'SubcategoryImage','ReplacementFlag*','RefundFlag*'];
        $skip = ['SubCategoryCode','SubCategoryName','SubSubCategoryCode', 'SubSubCategoryName', 'SubcategoryImage'];
        
        foreach ($collections as $collection) {
            
            foreach ($collection as $key => $value) {
                if (!in_array($key, $col_key)) {
                    Toastr::error('Please upload the correct format file.');
                    return back();
                }

                if ($value === "" && !in_array($key, $skip)) {
                    Toastr::error('Please fill ' . $key . ' fields');
                    return back();
                }
            }
            
            
            
            if (!in_array($collection['ReplacementFlag*'], [0, 1]) || !in_array($collection['RefundFlag*'], [0, 1])) {
                Toastr::error('Please fill the fields in correct format, the ReplacementFlag and RefundFlag should be 0 or 1');
                return back();
            }
             
            
            if(Category::where('name', $collection['CategoryName*'])->count()==0 || Category::where('code', $collection['Code*'])->count()==0){
                $data = [];
                array_push($data, [
                    'code' => $collection['Code*'],
                    'name' => $collection['CategoryName*'],
                    'slug' => Str::slug($collection['CategoryName*'], '-') . '-' . Str::random(6),
                    'icon' => $collection['CategoryImage*'],
                    'parent_id' => 0,
                    'position' => 0,
                    'priority' => 1,
                    'refund_status' => $collection['replacement_flag*']??0,
                    'replacement_status' => $collection['refund_flag*']??0
                ]);
                $catcount++;
                DB::table('categories')->insert($data);
            }
        }
        
        
     
        
         $dataa = [];
        foreach ($collections as $collection) { 
            if((Category::where('name', $collection['SubCategoryName'])->count()==0 || Category::where('code', $collection['SubCategoryCode'])->count()==0)&&($collection['SubCategoryName']!=null||$collection['SubCategoryName']!='')){
                $dataa = [];
                $category = Category::where('name', $collection['CategoryName*'])->first();
               
                array_push($dataa, [
                    'code' => $collection['SubCategoryCode'],
                    'name' => $collection['SubCategoryName'],
                    'slug' => Str::slug($collection['SubCategoryName'], '-') . '-' . Str::random(6),
                    'icon' => 'def.png',
                    'parent_id' => $category->id,
                    'position' => 1,
                    'priority' => 1,
                    'refund_status' => 0,
                    'replacement_status' => 0
                ]);
                $subcatcount++;
                 DB::table('categories')->insert($dataa);
            } 
        }
     
       
       
        
         $dataaa = [];
        foreach ($collections as $collection) { 
            
            if((Category::where('name', $collection['SubSubCategoryName'])->count()==0 || Category::where('code', $collection['SubSubCategoryCode'])->count()==0)&&($collection['SubSubCategoryName']!=null||$collection['SubSubCategoryName']!='')){
               
                $subcategory = Category::where('name', $collection['SubCategoryName'])->first();
                $dataaa = [];
                array_push($dataaa, [
                    'code' => $collection['SubSubCategoryCode'],
                    'name' => $collection['SubSubCategoryName'],
                    'slug' => Str::slug($collection['SubSubCategoryName'], '-') . '-' . Str::random(6),
                    'icon' => 'def.png',
                    'parent_id' => $subcategory->id,
                    'position' => 2,
                    'priority' => 1,
                    'refund_status' => 0,
                    'replacement_status' => 0
                ]);
                $subsubcount++;
                 DB::table('categories')->insert($dataaa);
            } 
        }
        
        
        
        Toastr::success($catcount . ' -  Categories imported successfully!');
        Toastr::success($subcatcount . ' - sub Categories imported successfully!');
        Toastr::success($subsubcount . ' - sub sub Categories imported successfully!');
        return back();
       }catch (\Exception $exception) {
            Toastr::error($exception);
            return back();
        }
    }
}
