<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\CPU\ImageManager;
use App\Http\Controllers\Controller;
use App\Model\Admin;
use App\Model\Brand;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Model\Translation;
use Rap2hpoutre\FastExcel\FastExcel;
use Illuminate\Support\Str;

class BrandController extends Controller
{
    public function add_new()
    {
        $br = Brand::latest()->paginate(Helpers::pagination_limit());
        $language=\App\Model\BusinessSetting::where('type','pnc_language')->first();
        $language = $language->value ?? null;
        $default_lang = 'en';

        return view('admin-views.brand.add-new', compact('br', 'language', 'default_lang'));
    }

    public function store(Request $request)
    {
        // Find english index safely
        $enIndex = array_search('en', $request->lang);
        if ($enIndex === false) {
            $enIndex = 0;
        }
    
        $request->validate([
            "name.$enIndex" => 'required|unique:brands,name',
            'image'         => 'required|image|mimes:jpg,jpeg,png,gif,bmp,tif,webp,avif,tiff|max:2048',
    
            // both-or-none validation
            'meta_title'       => 'nullable|string|max:60|required_with:meta_description',
            'meta_description' => 'nullable|string|max:350|required_with:meta_title',
        ], [
            "name.$enIndex.required" => 'Brand name is required!',
            "name.$enIndex.unique"   => 'The brand has already been taken.',
            'image.required'         => 'Please upload a Brand image.',
    
            'meta_title.required_with'       => 'Meta Title is required when Meta Description is provided.',
            'meta_description.required_with' => 'Meta Description is required when Meta Title is provided.',
            'meta_title.max'                 => 'Meta Title must not exceed 60 characters.',
            'meta_description.max'           => 'Meta Description must not exceed 350 characters.',
        ]);
    
        $brandName = $this->normalizeText($request->name[$enIndex] ?? '');
        $metaTitle = trim((string)$request->meta_title);
        $metaDesc  = trim((string)$request->meta_description);
    
        // ✅ Run meta validations ONLY if BOTH are provided
        $hasMeta = ($metaTitle !== '' && $metaDesc !== '');
        if ($hasMeta) {
            $metaTitleNorm = $this->normalizeText($metaTitle);
            $metaDescNorm  = $this->normalizeText($metaDesc);
    
            // Brand name must be included in both
            if (!str_contains($metaTitleNorm, $brandName)) {
                return back()->withErrors(['meta_title' => 'Meta Title must contain the brand name.'])->withInput();
            }
            if (!str_contains($metaDescNorm, $brandName)) {
                return back()->withErrors(['meta_description' => 'Meta Description must contain the brand name.'])->withInput();
            }
    
            // Special chars restriction + emoji blocked
            if ($this->hasDisallowedCharsOrEmojis($metaTitle)) {
                return back()->withErrors(['meta_title' => 'Meta Title contains invalid characters. Allowed: | , – . Emojis are not allowed.'])->withInput();
            }
            if ($this->hasDisallowedCharsOrEmojis($metaDesc)) {
                return back()->withErrors(['meta_description' => 'Meta Description contains invalid characters. Allowed: | , – . Emojis are not allowed.'])->withInput();
            }
    
            // Keyword stuffing
            if ($this->hasKeywordStuffing($metaTitleNorm)) {
                return back()->withErrors(['meta_title' => 'Keyword stuffing detected in Meta Title.'])->withInput();
            }
            if ($this->hasKeywordStuffing($metaDescNorm)) {
                return back()->withErrors(['meta_description' => 'Keyword stuffing detected in Meta Description.'])->withInput();
            }
    
            // Duplicate meta across brands (check only when both are present)
            $duplicate = Brand::whereRaw('LOWER(meta_title) = ?', [$metaTitleNorm])
                ->orWhereRaw('LOWER(meta_description) = ?', [$metaDescNorm])
                ->exists();
    
            if ($duplicate) {
                return back()->withErrors(['meta_title' => 'Duplicate meta content detected across brands.'])->withInput();
            }
        }
    
        $brand = new Brand();
        $brand->name = $request->name[$enIndex];
        $brand->image = ImageManager::upload('brand/', 'png', $request->file('image'));
        $brand->status = 1;
    
        // Save meta (either both or none due to validation)
        $brand->meta_title = $hasMeta ? $metaTitle : null;
        $brand->meta_description = $hasMeta ? $metaDesc : null;
    
        $brand->save();
    
        foreach ($request->lang as $index => $key) {
            if (!empty($request->name[$index]) && $key != 'en') {
                Translation::updateOrInsert(
                    [
                        'translationable_type' => 'App\Model\Brand',
                        'translationable_id'   => $brand->id,
                        'locale'               => $key,
                        'key'                  => 'name'
                    ],
                    [
                        'value' => $request->name[$index]
                    ]
                );
            }
        }
    
        Toastr::success('Brand added successfully!');
        return back();
    }



    /**
     * Brand list show, search
     * @param Request $request
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    function list(Request $request)
    {
        $remove_flag = Helpers::get_business_settings('remove_flag') ?? 0;
        $search      = $request['search'];
        $query_param = $search ? ['search' => $request['search']] : '';

        // $br = Brand::withCount('brandAllProducts')
        //     ->with(['brandAllProducts'=> function($query){
        //         $query->withCount('order_details');
        //     }])
        //     ->when($request['search'], function ($q) use($request){
        //         $key = explode(' ', $request['search']);
        //         foreach ($key as $value) {
        //             $q->Where('name', 'like', "%{$value}%")
        //               ->orWhere('id', $value);
        //         }
        //     })
        //     ->latest()->paginate(Helpers::pagination_limit())->appends($query_param);
        $br = Brand::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $terms = preg_split('/\s+/', trim($request->search));
                $q->where(function ($qq) use ($terms) {
                    foreach ($terms as $t) {
                        $qq->orWhere('name', 'like', "%{$t}%");
                        if (is_numeric($t)) {
                            $qq->orWhere('id', (int)$t);
                        }
                    }
                });
            })
            ->withCount('brandAllProducts')
            ->withCount('orderDetails')
            ->latest()
            ->paginate(Helpers::pagination_limit())
            ->appends($query_param);

        return view('admin-views.brand.list', compact('br','search','remove_flag'));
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
        $brands = Brand::withCount('brandAllProducts')
            ->with(['brandAllProducts'=> function($query){
                $query->withCount('order_details');
            }])->orderBy('id', 'DESC')->get();

        $data = array();
        foreach($brands as $brand){
            $data[] = array(
                'Brand Name'      => $brand->name,
                'Total Product'   => $brand->brand_all_products_count,
                'Total Order' => $brand->brandAllProducts->sum('order_details_count'),
            );
        }

        return (new FastExcel($data))->download('brand_list.xlsx');
    }

    public function edit($id)
    {
        $b = Brand::where(['id' => $id])->withoutGlobalScopes()->first();
        return view('admin-views.brand.edit', compact('b'));
    }

    public function update(Request $request, $id)
    {
        $brand = Brand::findOrFail($id);
    
        // Find english index safely
        $enIndex = array_search('en', $request->lang);
        if ($enIndex === false) {
            $enIndex = 0;
        }
    
        // Image rule: required only if existing missing
        $imageRule = empty($brand->image)
            ? 'required|image|mimes:jpg,jpeg,png,gif,bmp,tif,webp,avif,tiff|max:2048'
            : 'nullable|image|mimes:jpg,jpeg,png,gif,bmp,tif,webp,avif,tiff|max:2048';
    
        $request->validate([
            "name.$enIndex" => 'required|unique:brands,name,' . $id,
            'image'         => $imageRule,
    
            // both-or-none validation
            'meta_title'       => 'nullable|string|max:60|required_with:meta_description',
            'meta_description' => 'nullable|string|max:350|required_with:meta_title',
        ], [
            "name.$enIndex.required" => 'Brand name is required!',
            "name.$enIndex.unique"   => 'The brand has already been taken.',
            'image.required'         => 'Please upload a Brand image.',
    
            'meta_title.required_with'       => 'Meta Title is required when Meta Description is provided.',
            'meta_description.required_with' => 'Meta Description is required when Meta Title is provided.',
            'meta_title.max'                 => 'Meta Title must not exceed 60 characters.',
            'meta_description.max'           => 'Meta Description must not exceed 350 characters.',
        ]);
    
        $brandName = $this->normalizeText($request->name[$enIndex] ?? '');
        $metaTitle = trim((string)$request->meta_title);
        $metaDesc  = trim((string)$request->meta_description);
    
        // ✅ Run meta validations ONLY if BOTH are provided
        $hasMeta = ($metaTitle !== '' && $metaDesc !== '');
        if ($hasMeta) {
            $metaTitleNorm = $this->normalizeText($metaTitle);
            $metaDescNorm  = $this->normalizeText($metaDesc);
    
            // Brand name must be included
            if (!str_contains($metaTitleNorm, $brandName)) {
                return back()->withErrors(['meta_title' => 'Meta Title must contain the brand name.'])->withInput();
            }
            if (!str_contains($metaDescNorm, $brandName)) {
                return back()->withErrors(['meta_description' => 'Meta Description must contain the brand name.'])->withInput();
            }
    
            // Special chars restriction + emoji blocked
            if ($this->hasDisallowedCharsOrEmojis($metaTitle)) {
                return back()->withErrors(['meta_title' => 'Meta Title contains invalid characters. Allowed: | , – . Emojis are not allowed.'])->withInput();
            }
            if ($this->hasDisallowedCharsOrEmojis($metaDesc)) {
                return back()->withErrors(['meta_description' => 'Meta Description contains invalid characters. Allowed: | , – . Emojis are not allowed.'])->withInput();
            }
    
            // Keyword stuffing
            if ($this->hasKeywordStuffing($metaTitleNorm)) {
                return back()->withErrors(['meta_title' => 'Keyword stuffing detected in Meta Title.'])->withInput();
            }
            if ($this->hasKeywordStuffing($metaDescNorm)) {
                return back()->withErrors(['meta_description' => 'Keyword stuffing detected in Meta Description.'])->withInput();
            }
    
            // Duplicate meta across brands (exclude current brand)
            $duplicate = Brand::where('id', '!=', $id)
                ->where(function ($q) use ($metaTitleNorm, $metaDescNorm) {
                    $q->whereRaw('LOWER(meta_title) = ?', [$metaTitleNorm])
                      ->orWhereRaw('LOWER(meta_description) = ?', [$metaDescNorm]);
                })
                ->exists();
    
            if ($duplicate) {
                return back()->withErrors(['meta_title' => 'Duplicate meta content detected across brands.'])->withInput();
            }
        }
    
        // Save fields
        $brand->name = $request->name[$enIndex];
    
        // Save meta (either both or none due to validation)
        $brand->meta_title = $hasMeta ? $metaTitle : null;
        $brand->meta_description = $hasMeta ? $metaDesc : null;
    
        // Override image if new image selected
        if ($request->hasFile('image')) {
            $brand->image = ImageManager::update('brand/', $brand->image, 'png', $request->file('image'));
        }
    
        $brand->save();
    
        foreach ($request->lang as $index => $key) {
            if (!empty($request->name[$index]) && $key != 'en') {
                Translation::updateOrInsert(
                    [
                        'translationable_type' => 'App\Model\Brand',
                        'translationable_id'   => $brand->id,
                        'locale'               => $key,
                        'key'                  => 'name'
                    ],
                    [
                        'value' => $request->name[$index]
                    ]
                );
            }
        }
    
        Toastr::success('Brand updated successfully!');
        return back();
    }




    public function status_update(Request $request)
    {
        $brand = Brand::find($request['id']);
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
        $brand = Brand::find($request->id);
        ImageManager::delete('/brand/' . $brand['image']);
        $brand->delete();
        return response()->json();
    }
    
    private function normalizeText($text): string
    {
        return trim(mb_strtolower((string)$text, 'UTF-8'));
    }
    
    private function hasDisallowedCharsOrEmojis(string $text): bool
    {
        $allowedPattern = '/^[\p{L}\p{N}\s\|\,\–\.\:\;\-\(\)\'\"\?\!\/&]+$/u';
    
        if (!preg_match($allowedPattern, $text)) {
            return true;
        }
    
        $emojiPattern = '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}]/u';
        if (preg_match($emojiPattern, $text)) {
            return true;
        }
    
        return false;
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
