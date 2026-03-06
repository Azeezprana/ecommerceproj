<?php

namespace App\Http\Controllers\Admin;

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
        return view('admin-views.category.view', compact('categories', 'search', 'remove_flag'));
    }

    public function store(Request $request)
    {
        // english index
        $enIndex = array_search('en', $request->lang);
        if ($enIndex === false) $enIndex = 0;
    
        $request->validate([
            "name.$enIndex" => 'required',
            'image'         => 'required|image|mimes:jpg,jpeg,png,gif,bmp,tif,webp,avif,tiff|max:2048',
            'priority'      => 'required',
    
            // both-or-none (and length rules)
            'meta_title'       => 'nullable|string|max:60|required_with:meta_description',
            'meta_description' => 'nullable|string|max:350|required_with:meta_title',
        ], [
            "name.$enIndex.required" => 'Category name is required!',
            'image.required'         => 'Please upload a Category image.',
            'priority.required'      => 'Category priority is required!',
    
            'meta_title.required_with'       => 'Meta Title is required when Meta Description is provided.',
            'meta_description.required_with' => 'Meta Description is required when Meta Title is provided.',
            'meta_title.max'                 => 'Meta Title must not exceed 60 characters.',
            'meta_description.max'           => 'Meta Description must not exceed 350 characters.',
        ]);
    
        $categoryName = $this->normalizeText($request->name[$enIndex] ?? '');
    
        $metaTitleRaw = trim((string)$request->meta_title);
        $metaDescRaw  = trim((string)$request->meta_description);
    
        // ✅ Run meta validations ONLY when BOTH are provided
        $hasMeta = ($metaTitleRaw !== '' && $metaDescRaw !== '');
        if ($hasMeta) {
            $metaTitle = $this->normalizeText($metaTitleRaw);
            $metaDesc  = $this->normalizeText($metaDescRaw);
    
            // name must be included
            if (!str_contains($metaTitle, $categoryName)) {
                return back()->withErrors(['meta_title' => 'Meta Title must contain the category name.'])->withInput();
            }
            if (!str_contains($metaDesc, $categoryName)) {
                return back()->withErrors(['meta_description' => 'Meta Description must contain the category name.'])->withInput();
            }
    
            // special chars + emoji blocked
            if ($this->hasDisallowedCharsOrEmojis($metaTitleRaw)) {
                return back()->withErrors(['meta_title' => 'Meta Title contains invalid characters. Allowed only: | , – . Emojis are not allowed.'])->withInput();
            }
            if ($this->hasDisallowedCharsOrEmojis($metaDescRaw)) {
                return back()->withErrors(['meta_description' => 'Meta Description contains invalid characters. Allowed only: | , – . Emojis are not allowed.'])->withInput();
            }
    
            // keyword stuffing
            if ($this->hasKeywordStuffing($metaTitle)) {
                return back()->withErrors(['meta_title' => 'Keyword stuffing detected in Meta Title.'])->withInput();
            }
            if ($this->hasKeywordStuffing($metaDesc)) {
                return back()->withErrors(['meta_description' => 'Keyword stuffing detected in Meta Description.'])->withInput();
            }
    
            // duplicate meta across categories
            $duplicate = Category::query()
                ->whereRaw('LOWER(meta_title) = ?', [$metaTitle])
                ->orWhereRaw('LOWER(meta_description) = ?', [$metaDesc])
                ->exists();
    
            if ($duplicate) {
                return back()->withErrors(['meta_title' => 'Duplicate meta content detected across categories.'])->withInput();
            }
        }
    
        $category = new Category;
        $category->name = $request->name[$enIndex];
        $category->slug = \Illuminate\Support\Str::slug($request->name[$enIndex]);
        $category->icon = ImageManager::upload('category/', 'png', $request->file('image'));
        $category->parent_id = 0;
        $category->position = 0;
        $category->priority = $request->priority;
        $category->start_time = $request->start_time ?? null;
        $category->end_time = $request->end_time ?? null;
    
        // save meta (both-or-none)
        $category->meta_title = $hasMeta ? $metaTitleRaw : null;
        $category->meta_description = $hasMeta ? $metaDescRaw : null;
    
        $category->save();
    
        $data = [];
        foreach ($request->lang as $index => $key) {
            if (!empty($request->name[$index]) && $key != 'en') {
                $data[] = [
                    'translationable_type' => 'App\Model\Category',
                    'translationable_id'   => $category->id,
                    'locale'               => $key,
                    'key'                  => 'name',
                    'value'                => $request->name[$index],
                ];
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
        return view('admin-views.category.category-edit', compact('category'));
    }

    public function update(Request $request)
    {
        $category = Category::findOrFail($request->id);
    
        $enIndex = array_search('en', $request->lang);
        if ($enIndex === false) $enIndex = 0;
    
        $request->validate([
            "name.$enIndex" => 'required',
            'priority'      => 'required',
    
            // image optional in update
            'image'         => 'nullable|image|mimes:jpg,jpeg,png,gif,bmp,tif,webp,avif,tiff|max:2048',
    
            // both-or-none
            'meta_title'       => 'nullable|string|max:60|required_with:meta_description',
            'meta_description' => 'nullable|string|max:350|required_with:meta_title',
        ], [
            "name.$enIndex.required" => 'Category name is required!',
            'priority.required'      => 'Category priority is required!',
    
            'meta_title.required_with'       => 'Meta Title is required when Meta Description is provided.',
            'meta_description.required_with' => 'Meta Description is required when Meta Title is provided.',
            'meta_title.max'                 => 'Meta Title must not exceed 60 characters.',
            'meta_description.max'           => 'Meta Description must not exceed 350 characters.',
        ]);
    
        $categoryName = $this->normalizeText($request->name[$enIndex] ?? '');
    
        $metaTitleRaw = trim((string)$request->meta_title);
        $metaDescRaw  = trim((string)$request->meta_description);
    
        $hasMeta = ($metaTitleRaw !== '' && $metaDescRaw !== '');
        if ($hasMeta) {
            $metaTitle = $this->normalizeText($metaTitleRaw);
            $metaDesc  = $this->normalizeText($metaDescRaw);
    
            if (!str_contains($metaTitle, $categoryName)) {
                return back()->withErrors(['meta_title' => 'Meta Title must contain the category name.'])->withInput();
            }
            if (!str_contains($metaDesc, $categoryName)) {
                return back()->withErrors(['meta_description' => 'Meta Description must contain the category name.'])->withInput();
            }
    
            if ($this->hasDisallowedCharsOrEmojis($metaTitleRaw)) {
                return back()->withErrors(['meta_title' => 'Meta Title contains invalid characters. Allowed only: | , – . Emojis are not allowed.'])->withInput();
            }
            if ($this->hasDisallowedCharsOrEmojis($metaDescRaw)) {
                return back()->withErrors(['meta_description' => 'Meta Description contains invalid characters. Allowed only: | , – . Emojis are not allowed.'])->withInput();
            }
    
            if ($this->hasKeywordStuffing($metaTitle)) {
                return back()->withErrors(['meta_title' => 'Keyword stuffing detected in Meta Title.'])->withInput();
            }
            if ($this->hasKeywordStuffing($metaDesc)) {
                return back()->withErrors(['meta_description' => 'Keyword stuffing detected in Meta Description.'])->withInput();
            }
    
            $duplicate = Category::where('id', '!=', $category->id)
                ->where(function ($q) use ($metaTitle, $metaDesc) {
                    $q->whereRaw('LOWER(meta_title) = ?', [$metaTitle])
                      ->orWhereRaw('LOWER(meta_description) = ?', [$metaDesc]);
                })
                ->exists();
    
            if ($duplicate) {
                return back()->withErrors(['meta_title' => 'Duplicate meta content detected across categories.'])->withInput();
            }
        }
    
        $category->name = $request->name[$enIndex];
        $category->slug = \Illuminate\Support\Str::slug($request->name[$enIndex]);
    
        if ($request->hasFile('image')) {
            $category->icon = ImageManager::update('category/', $category->icon, 'png', $request->file('image'));
        }
    
        $category->priority = $request->priority;
        $category->start_time = $request->start_time ?? null;
        $category->end_time = $request->end_time ?? null;
    
        // both-or-none
        $category->meta_title = $hasMeta ? $metaTitleRaw : null;
        $category->meta_description = $hasMeta ? $metaDescRaw : null;
    
        $category->save();
    
        foreach ($request->lang as $index => $key) {
            if (!empty($request->name[$index]) && $key != 'en') {
                Translation::updateOrInsert(
                    [
                        'translationable_type' => 'App\Model\Category',
                        'translationable_id'   => $category->id,
                        'locale'               => $key,
                        'key'                  => 'name'
                    ],
                    [
                        'value' => $request->name[$index]
                    ]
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
            //$branchId = Session::get('admin_branch_id') ?? 1; // Get the branch ID from the session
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
        return view('admin-views.category.category-import');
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
    
    
    private function normalizeText($text): string
    {
        return trim(mb_strtolower((string)$text, 'UTF-8'));
    }
    
    // Only letters/numbers/spaces and these 3 special characters: | , –
    // Emojis NOT allowed
    private function hasDisallowedCharsOrEmojis(string $text): bool
    {
        // STRICT: only letters, numbers, spaces, | , –
        $allowedPattern = '/^[\p{L}\p{N}\s\|\,\–]+$/u';
    
        if (!preg_match($allowedPattern, $text)) {
            return true;
        }
    
        // Block emojis/pictographs
        $emojiPattern = '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}]/u';
        return preg_match($emojiPattern, $text) === 1;
    }
    
    private function hasKeywordStuffing(string $text, int $maxRepeat = 3): bool
    {
        $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        if (!$words) return false;
    
        $counts = [];
        foreach ($words as $w) {
            $w = $this->normalizeText(preg_replace('/[^\p{L}\p{N}]+/u', '', $w));
            if ($w === '') continue;
            $counts[$w] = ($counts[$w] ?? 0) + 1;
            if ($counts[$w] > $maxRepeat) return true;
        }
        return false;
    }
    
    
    

}
