<?php

namespace App\Http\Controllers\Admin;

use App\CPU\BackEndHelper;
use App\CPU\Helpers;
use App\CPU\ImageManager;
use App\Http\Controllers\BaseController;
use App\Model\Brand;
use App\Model\BusinessSetting;
use App\Model\Category;
use App\Model\Color;
use App\Model\DealOfTheDay;
use App\Model\FlashDealProduct;
use App\Model\Product;
use App\Model\Review;
use App\Model\Translation;
use App\Model\Wishlist;
use App\Model\Tag;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Rap2hpoutre\FastExcel\FastExcel;
use function App\CPU\translate;
use App\Model\Cart;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use App\Model\Attribute;
use App\Model\Unit;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Illuminate\Validation\Rule;
use App\Model\Branch;
use App\Model\Admin;
use App\Jobs\DistributeProductToBranchesJob;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;



class ProductController extends BaseController
{
    public function add_new()
    {
        $country_code = Helpers::get_business_settings('country_code');
        $is_mrp_strike = Helpers::get_business_settings('save_discount_show_on_strike_mrp');
        $cat = Category::where(['parent_id' => 0])->get();
        $br = Brand::orderBY('name', 'ASC')->get();
        $brand_setting = BusinessSetting::where('type', 'product_brand')->first()->value;
        $digital_product_setting = BusinessSetting::where('type', 'digital_product')->first()->value;
        return view('admin-views.product.add-new', compact('cat', 'br', 'brand_setting', 'digital_product_setting', 'country_code','is_mrp_strike'));
    }

    public function featured_status(Request $request)
    {
        $product = Product::find($request->id);
        $product->featured = ($product['featured'] == 0 || $product['featured'] == null) ? 1 : 0;
        $product->save();
        $data = $request->status;
        return response()->json($data);
    }

    public function approve_status(Request $request)
    {
        $product = Product::find($request->id);
        $product->request_status = ($product['request_status'] == 0) ? 1 : 0;
        $product->save();

        return redirect()->route('admin.product.list', ['seller', 'status' => $product['request_status']]);
    }

    public function deny(Request $request)
    {
        $product = Product::find($request->id);
        $product->request_status = 2;
        $product->denied_note = $request->denied_note;
        $product->save();

        return redirect()->route('admin.product.list', ['seller', 'status' => 2]);
    }

    public function view($id)
    {
        $product = Product::with(['reviews'])->where(['id' => $id])->first();
        $reviews = Review::where(['product_id' => $id])->whereNull('delivery_man_id')->paginate(Helpers::pagination_limit());
        return view('admin-views.product.view', compact('product', 'reviews'));
    }

    public function store(Request $request)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $country_code = Helpers::get_business_settings('country_code');
        $is_mrp_strike = Helpers::get_business_settings('save_discount_show_on_strike_mrp');
        // $validator = Validator::make($request->all(), [
        //     'name'                 => 'required',
        //     'category_id'          => 'required',
        //     'product_type'         => 'required',
        //     'digital_product_type' => 'required_if:product_type,==,digital',
        //     'digital_file_ready'   => 'required_if:digital_product_type,==,ready_product|mimes:jpg,jpeg,png,gif,zip,pdf',
        //     'unit'                 => 'required_if:product_type,==,physical',
        //     'image'                => 'required',
        //     'tax'                  => 'required|min:0',
        //     'tax_model'            => 'required',
        //     'unit_price'           => 'required|numeric|gt:0',
        //     'purchase_price'       => 'required|numeric|gt:0',
        //     'discount'             => 'required|gt:-1',
        //     'shipping_cost'        => 'required_if:product_type,==,physical|gt:-1',
        //     'code'                 => 'required|string|regex:/^[a-zA-Z0-9]+$/|min:1|max:20|unique:products',
        //     'minimum_order_qty'    => 'required|numeric|min:1',
        // ], [
        //     'image.required'                   => 'Please upload a thumbnail image.',
        //     'category_id.required'             => 'Category is required!',
        //     'unit.required_if'                 => 'Unit is required!',
        //     'code.min'                         => 'Code must be positive!',
        //     'code.digits_between'              => 'Code must be minimum 6 digits!',
        //     'minimum_order_qty.required'       => 'Minimum order quantity is required!',
        //     'minimum_order_qty.min'            => 'Minimum order quantity must be positive!',
        //     'digital_file_ready.required_if'   => 'Ready product upload is required!',
        //     'digital_file_ready.mimes'         => 'Ready product upload must be a file of type: pdf, zip, jpg, jpeg, png, gif.',
        //     'digital_product_type.required_if' => 'Digital product type is required!',
        //     'shipping_cost.required_if'        => 'Shipping Cost is required!',
        // ]);
        
        $rules = [
            'name'                 => 'required',
            'category_id'          => 'required',
            'product_type'         => 'required',
            'digital_product_type' => 'required_if:product_type,==,digital',
            'digital_file_ready'   => 'required_if:digital_product_type,==,ready_product|mimes:jpg,jpeg,png,gif,zip,pdf',
            'unit'                 => 'required_if:product_type,==,physical',
            'image'                => 'required',
            'tax'                  => 'required|min:0',
            'tax_model'            => 'required',
            'unit_price'           => 'required|numeric|gt:0',
            'purchase_price'       => 'required|numeric|gt:0',
            'discount'             => 'required|gt:-1',
            'shipping_cost'        => 'required_if:product_type,==,physical|gt:-1',
            // 'code'                 => 'required|string|regex:/^[a-zA-Z0-9]+$/|min:1|max:20|unique:products',
            'minimum_order_qty'    => 'required|numeric|min:1',
            ];
            
        if ($branch_id === 'all') {
            $rules['code'] = 'required|string|regex:/^[a-zA-Z0-9]+$/|min:1|max:20|unique:products,code';
        } else {
            $rules['code'] = [
                'required',
                'string',
                'regex:/^[a-zA-Z0-9]+$/',
                'min:1',
                'max:20',
                Rule::unique('products', 'code')->where(function ($query) use ($branch_id) {
                    return $query->where('branch_id', $branch_id);
                }),
            ];
        }
        
        $messages = [
            'image.required'                   => 'Please upload a thumbnail image.',
            'category_id.required'             => 'Category is required!',
            'unit.required_if'                 => 'Unit is required!',
            // 'code.min'                         => 'Code must be positive!',
            // 'code.digits_between'              => 'Code must be minimum 6 digits!',
            'minimum_order_qty.required'       => 'Minimum order quantity is required!',
            'minimum_order_qty.min'            => 'Minimum order quantity must be positive!',
            'digital_file_ready.required_if'   => 'Ready product upload is required!',
            'digital_file_ready.mimes'         => 'Ready product upload must be a file of type: pdf, zip, jpg, jpeg, png, gif.',
            'digital_product_type.required_if' => 'Digital product type is required!',
            'shipping_cost.required_if'        => 'Shipping Cost is required!',
        ];
        
        // ✅ Conditional rule for MRP (only for India & when strike is enabled)
        if ($country_code === "IN") {
            $rules['mrp_price'] = 'required|numeric|gt:0';
        }
        
        $validator = Validator::make($request->all(), $rules, $messages);

        $validator->after(function ($validator) use ($request, $country_code, $is_mrp_strike) {
            $costPrice = $request->purchase_price;
            $salePrice = $request->unit_price;
            $mrpPrice  = $request->mrp_price;
        
            // Only check these if all are present
            if ($country_code === "IN" ) {
        
                // 1️⃣ Cost price should not exceed sale or MRP
                if ($costPrice > $salePrice) {
                    $validator->errors()->add('purchase_price', 'Cost price should not be greater than Sale price.');
                }
                if ($costPrice > $mrpPrice) {
                    $validator->errors()->add('purchase_price', 'Cost price should not be greater than MRP price.');
                }
        
                // 2️⃣ Sale price should not exceed MRP
                if ($salePrice > $mrpPrice) {
                    $validator->errors()->add('unit_price', 'Sale price should not be greater than MRP price.');
                }
        
                // 3️⃣ Sale price should be greater than cost price
                if ($salePrice <= $costPrice) {
                    $validator->errors()->add('unit_price', 'Sale price must be greater than Cost price.');
                }
        
                // 4️⃣ MRP should be greater than both
                if ($mrpPrice < $salePrice || $mrpPrice <= $costPrice) {
                    $validator->errors()->add('mrp_price', 'MRP price must be greater than both Sale and Cost prices.');
                }
            }else{
                // 1️⃣ Cost price should not exceed sale or MRP
                if ($costPrice > $salePrice) {
                    $validator->errors()->add('purchase_price', 'Cost price should not be greater than Sale price.');
                }
        
                // 3️⃣ Sale price should be greater than cost price
                if ($salePrice <= $costPrice) {
                    $validator->errors()->add('unit_price', 'Sale price must be greater than Cost price.');
                }
            }
        });

        if(!$request->has('colors_active') && !$request->file('images')) {
            $validator->after(function ($validator) {
                $validator->errors()->add(
                    'images', 'Please upload a product image.'
                );
            });
        }

        $brand_setting = BusinessSetting::where('type', 'product_brand')->first()->value;
        if ($brand_setting && empty($request->brand_id)) {
            $validator->after(function ($validator) {
                $validator->errors()->add(
                    'brand_id', 'Brand is required!'
                );
            });
        }

        if ($request['discount_type'] == 'percent') {
            $dis = ($request['unit_price'] / 100) * $request['discount'];
        } else {
            $dis = $request['discount'];
        }

        if ($request['product_type']=='physical' && $request['unit_price'] <= $dis) {
            $validator->after(function ($validator) {
                $validator->errors()->add(
                    'unit_price', 'Discount can not be more or equal to the price!'
                );
            });
        }

        if (is_null($request->name[array_search('en', $request->lang)])) {
            $validator->after(function ($validator) {
                $validator->errors()->add(
                    'name', 'Name field is required!'
                );
            });
        }
        
        $branches = ($branch_id == 'all')
        ? Branch::pluck('id')->toArray()
        : [$branch_id];
        
        foreach ($branches as $branch) {
            $p = new Product();
            $p->user_id  = auth('admin')->id();
            $p->added_by = "admin";
            $p->branch_id = $branch;
            $p->name     = $request->name[array_search('en', $request->lang)];
            $p->code     = $request->code;
            $p->origin     = $request->origin ?? NULL;
            $p->ean_code     = $request->ean_code ?? NULL;
            if($request->filled('slug')){
                // Clean server-side before saving
                $cleanSlug = preg_replace('/[^A-Za-z0-9\-]/', '', $request->slug); // keep only alphanumeric + hyphen
                $cleanSlug = preg_replace('/-+/', '-', $cleanSlug); // remove multiple hyphens
                $cleanSlug = trim($cleanSlug, '-'); // trim hyphens from ends
                
                $p->slug = $cleanSlug . '-' . Str::upper(Str::random(6));
            }else{
                $p->slug     = Str::slug($request->name[array_search('en', $request->lang)], '-') . '-' . Str::random(6);
            }
            
            
            $product_images = [];
            $color_image_serial = [];
            if ($request->has('colors_active') && $request->has('colors') && count($request->colors) > 0) {
                foreach ($request->colors as $color) {
                    $color_ = str_replace('#','',$color);
                    $img = 'color_image_'.$color_;
                    if($request->file($img)){
                        $image_name = ImageManager::upload('product/', 'png', $request->file($img));
                        $product_images[] = $image_name;
                        $color_image_serial[] = [
                            'color'=>$color_,
                            'image_name'=>$image_name,
                        ];
                    }
                }
                if(count($product_images) != count($request->colors)) {
                    $validator->after(function ($validator) {
                        $validator->errors()->add(
                            'images', 'Color images is required!'
                        );
                    });
                }
            }
    
            $category = [];
    
            if ($request->category_id != null) {
                array_push($category, [
                    'id' => $request->category_id,
                    'position' => 1,
                ]);
            }
            if ($request->sub_category_id != null) {
                array_push($category, [
                    'id' => $request->sub_category_id,
                    'position' => 2,
                ]);
            }
            if ($request->sub_sub_category_id != null) {
                array_push($category, [
                    'id' => $request->sub_sub_category_id,
                    'position' => 3,
                ]);
            }
    
            $p->category_ids         = json_encode($category);
            $p->category_id          = $request->category_id;
            $p->sub_category_id      = $request->sub_category_id;
            $p->sub_sub_category_id  = $request->sub_sub_category_id;
            $p->brand_id             = $request->brand_id;
            $p->unit                 = $request->product_type == 'physical' ? $request->unit : null;
            $p->digital_product_type = $request->product_type == 'digital' ? $request->digital_product_type : null;
            $p->product_type         = $request->product_type;
            $p->details              = $request->description[array_search('en', $request->lang)];
    
            if ($request->has('colors_active') && $request->has('colors') && count($request->colors) > 0) {
                $p->colors = $request->product_type == 'physical' ? json_encode($request->colors) : json_encode([]);
            } else {
                $colors = [];
                $p->colors = $request->product_type == 'physical' ? json_encode($colors) : json_encode([]);
            }
            $choice_options = [];
            if ($request->has('choice')) {
                foreach ($request->choice_no as $key => $no) {
                    $str = 'choice_options_' . $no;
                    $item['name'] = 'choice_' . $no;
                    $item['title'] = $request->choice[$key];
                    $item['options'] = explode(',', implode('|', $request[$str]));
                    array_push($choice_options, $item);
                }
            }
            $p->choice_options = $request->product_type == 'physical' ? json_encode($choice_options) : json_encode([]);
            //combinations start
            $options = [];
            if ($request->has('colors_active') && $request->has('colors') && count($request->colors) > 0) {
                $colors_active = 1;
                array_push($options, $request->colors);
            }
            if ($request->has('choice_no')) {
                foreach ($request->choice_no as $key => $no) {
                    $name = 'choice_options_' . $no;
                    $my_str = implode('|', $request[$name]);
                    array_push($options, explode(',', $my_str));
                }
            }
            //Generates the combinations of customer choice options
            
            
            $costPrice = (float) $request->purchase_price;
            $mrpPrice  = $country_code == "IN"
                ? (float) $request->mrp_price
                : (float) $request->unit_price;
    
    
            $combinations = Helpers::combinations($options);
    
            $variations = [];
            $stock_count = 0;
            if (count($combinations[0]) > 0) {
                foreach ($combinations as $key => $combination) {
                    $str = '';
                    foreach ($combination as $k => $item) {
                        if ($k > 0) {
                            $str .= '-' . str_replace(' ', '', $item);
                        } else {
                            if ($request->has('colors_active') && $request->has('colors') && count($request->colors) > 0) {
                                $color_name = Color::where('code', $item)->first()->name;
                                $str .= $color_name;
                            } else {
                                $str .= str_replace(' ', '', $item);
                            }
                        }
                    }
                    
                    
                    $fieldKey      = 'price_' . str_replace('.', '_', $str);
                    $rawVariantPrice = (float) $request[$fieldKey];
            
                    if ($country_code === "IN") {
                        // ✅ Variant price vs Cost Price / MRP validation
                        // 1) Variant price should NOT be less than CP
                        if ($rawVariantPrice < $costPrice) {
                            $validator->after(function ($validator) use ($fieldKey, $str) {
                                $validator->errors()->add(
                                    $fieldKey,
                                    "Variant price ({$str}) should not be less than Cost price."
                                );
                            });
                        }
                
                        // 2) Variant price should NOT be greater than MRP (only when MRP is used)
                        if (!is_null($mrpPrice) && $rawVariantPrice > $mrpPrice) {
                            $validator->after(function ($validator) use ($fieldKey, $str) {
                                $validator->errors()->add(
                                    $fieldKey,
                                    "Variant price ({$str}) should not be greater than MRP price."
                                );
                            });
                        }
                        
                    }
                    
                    $item = [];
                    $item['type'] = $str;
                    $item['price'] = BackEndHelper::currency_to_usd(abs($request['price_' . str_replace('.', '_', $str)]));
                    $item['sku'] = $request['sku_' . str_replace('.', '_', $str)];
                    $item['qty'] = abs($request['qty_' . str_replace('.', '_', $str)]);
                    array_push($variations, $item);
                    $stock_count += $item['qty'];
                }
            } else {
                $stock_count = (integer)$request['current_stock'];
            }
    
            if ($validator->errors()->count() > 0) {
                return response()->json(['errors' => Helpers::error_processor($validator)]);
            }
    
            //combinations end
            $p->variation         = $request->product_type == 'physical' ? json_encode($variations) : json_encode([]);
            $p->unit_price        = BackEndHelper::currency_to_usd($request->unit_price);
            $p->purchase_price    = BackEndHelper::currency_to_usd($request->purchase_price);
            $p->mrp_price        = $mrpPrice;
            $p->tax               = $request->tax_type == 'flat' ? BackEndHelper::currency_to_usd($request->tax) : $request->tax;
            $p->tax_type          = $request->tax_type;
            $p->tax_model          = $request->tax_model;
            $p->discount          = $request->discount_type == 'flat' ? BackEndHelper::currency_to_usd($request->discount) : $request->discount;
            $p->discount_type     = $request->discount_type;
            $p->attributes        = $request->product_type == 'physical' ? json_encode($request->choice_attributes) : json_encode([]);
            $p->current_stock     = $request->product_type == 'physical' ? abs($stock_count) : 0;
            $p->minimum_order_qty = $request->minimum_order_qty;
            $p->max_order_qty     = 0;
            $p->video_provider    = 'youtube';
            $p->video_url         = $request->video_link;
            $p->request_status    = 1;
            $p->shipping_cost     = $request->product_type == 'physical' ? BackEndHelper::currency_to_usd($request->shipping_cost): 0;
            $p->multiply_qty      = ($request->product_type == 'physical') ? ($request->multiplyQTY=='on'?1:0) : 0;
            $p->free_product_status = ($request->product_type == 'physical') ? ($request->freeProduct=='on'?1:0) : 0;
            $p->refundable          = ($request->product_type == 'physical') ? ($request->refundable_status=='on'?1:0) : 0;
            $p->replaceable_or_exchangeable = ($request->product_type == 'physical') ? ($request->replaceable_or_exchangeable=='on'?1:0) : 0;
            if ($request->ajax()) {
                return response()->json([], 200);
            } else {
                if ($request->file('images')) {
                    foreach ($request->file('images') as $img) {
                        $image_name = ImageManager::upload('product/', 'png', $img);
                        $product_images[] = $image_name;
                        if($request->has('colors_active')){
                            $color_image_serial[] = [
                                'color'=>null,
                                'image_name'=>$image_name,
                            ];
                        }else{
                            $color_image_serial = [];
                        }
                    }
                }
                $p->color_image = json_encode($color_image_serial);
                $p->images = json_encode($product_images);
                $p->thumbnail = ImageManager::upload('product/thumbnail/', 'png', $request->image);
    
                if($request->product_type == 'digital' && $request->digital_product_type == 'ready_product') {
                    $p->digital_file_ready = ImageManager::upload('product/digital-product/', $request->digital_file_ready->getClientOriginalExtension(), $request->digital_file_ready);
                }
    
                $p->meta_title       = $request->meta_title;
                $p->meta_description = $request->meta_description;
                $p->meta_image       = ImageManager::upload('product/meta/', 'png', $request->meta_image);
                $p->resolved_discount_json = json_encode([
                    'discount' => $request->discount_type == 'flat' ? BackEndHelper::currency_to_usd($request->discount) : $request->discount,
                    'discount_type' => strtolower($request->discount_type) === 'flat' ? 'flat' : 'percent',
                    'max_order_qty' => $p->max_order_qty,
                    'start_date' => null,
                    'end_date' => null,
                ]);
                $p->save();
                
                // ✅ Get system/network IP of the admin who performed the action
                $ipAddress = request()->ip();
                
                // ---- LOG ENTIRE PRODUCT DATA IN JSON ----
                $logData = [
                    'timestamp'    => Carbon::now()->toDateTimeString(),
                    'action'       => 'Product Created',
                    'admin_id'     => auth('admin')->id(),
                    'branch_id'    => $branch,
                    'ip_address'   => $ipAddress, // ✅ Added IP address here
                    'product_data' => $p->toArray(), // full product model as array
                ];
                
                // Encode to pretty JSON for readability
                $jsonLog = json_encode($logData, JSON_PRETTY_PRINT);
                
                // Append to a daily log file
                $logFile = 'logs/product_creation_' . Carbon::now()->format('Y_m_d') . '.log';
                Storage::append($logFile, $jsonLog . "\n\n");
    
                $tag_ids = [];
                if ($request->tags != null) {
                    $tags = explode(",", $request->tags);
                }
                if(isset($tags)){
                    foreach ($tags as $key => $value) {
                        $tag = Tag::firstOrNew(
                            ['tag' => trim($value)]
                        );
                        $tag->save();
                        $tag_ids[] = $tag->id;
                    }
                }
                $p->tags()->sync($tag_ids);
    
                $data = [];
                foreach ($request->lang as $index => $key) {
                    if ($request->name[$index] && $key != 'en') {
                        array_push($data, array(
                            'translationable_type' => 'App\Model\Product',
                            'translationable_id' => $p->id,
                            'locale' => $key,
                            'key' => 'name',
                            'value' => $request->name[$index],
                        ));
                    }
                    if ($request->description[$index] && $key != 'en') {
                        array_push($data, array(
                            'translationable_type' => 'App\Model\Product',
                            'translationable_id' => $p->id,
                            'locale' => $key,
                            'key' => 'description',
                            'value' => $request->description[$index],
                        ));
                    }
                }
                Translation::insert($data);
    
                
            }
        }

        Toastr::success(translate('Product added successfully!'));
        return redirect()->route('admin.product.list', ['in_house']);
    }





    function list(Request $request, $type)
    {
        
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $remove_flag = Helpers::get_business_settings('remove_flag') ?? 0;
        $query_param = [];
        $search = $request['search'];
        if ($type == 'in_house') {
            $pro = Product::with('branch')->where(['added_by' => 'admin']);
        } else {
            $pro = Product::with('branch')->where(['added_by' => 'seller'])->where('request_status', $request->status);
        }
        

        if ($request->has('search')) {
            $key = explode(' ', $request['search']);
            $pro = $pro->where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->Where('name', 'like', "%{$value}%")
                    ->orWhere('code', 'like', "%{$value}%");
                }
            });
            $query_param = ['search' => $request['search']];
        }

        $request_status = $request['status'];
        $pro = $pro->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->orderByRaw('(current_stock > 0) DESC')->orderBy('id', 'DESC')->paginate(Helpers::pagination_limit())->appends(['status' => $request['status']])->appends($query_param);
        return view('admin-views.product.list', compact('pro', 'search', 'request_status', 'type', 'remove_flag'));
    }

    /**
     * Export product list by excel
     * @param Request $request
     * @param $type
     */
    // public function export_excel(Request $request, $type){
    //     try{
            
    //         $products = Product::when($type == 'in_house', function ($q){
    //             $q->where(['added_by' => 'admin']);
    //         })->when($type != 'in_house',function ($q) use($request){
    //             $q->where(['added_by' => 'seller'])->where('request_status', $request->status);
    //         })->latest()->get();
    //         //export from product
    //         $data = [];
    //         foreach ($products as $item) {
    //             $category_id = 0;
    //             $sub_category_id = 0;
    //             $sub_sub_category_id = 0;
    //             foreach (json_decode($item->category_ids, true) as $category) {
    //                 if ($category['position'] == 1) {
    //                     $category_id = $category['id'];
    //                 } else if ($category['position'] == 2) {
    //                     $sub_category_id = $category['id'];
    //                 } else if ($category['position'] == 3) {
    //                     $sub_sub_category_id = $category['id'];
    //                 }
    //             }
    //             $category_name = $category_id ? Category::find($category_id)?->name : null;
    //             $sub_category_name = $sub_category_id ? Category::find($sub_category_id)?->name : null;
    //             $sub_sub_category_name = $sub_sub_category_id ? Category::find($sub_sub_category_id)?->name : null;
    //             $data[] = [
    //                 'code' => $item->code,
    //                 'name' => $item->name,
    //                 'Product Type'          => $item->product_type,
    //                 'category_id'           => $category_id,
    //                 'category_name'           => $category_name,
    //                 'sub_category_id'       => $sub_category_id,
    //                 'sub_sub_category_id'   => $sub_sub_category_id,
    //                 'brand_id'              => $item->brand_id,
    //                 'unit'                  => $item->unit,
    //                 'min_qty'               => $item->min_qty,
    //                 'refundable'            => $item->refundable,
    //                 'youtube_video_url'     => $item->video_url,
    //                 'unit_price'            => $item->unit_price,
    //                 'purchase_price'        => $item->purchase_price,
    //                 'tax_model'             => $item->tax_model,
    //                 'tax'                   => $item->tax,
    //                 'discount'              => $item->discount,
    //                 'discount_type'         => $item->discount_type,
    //                 'current_stock'         => $item->product_type == 'physical' ? $item->current_stock : null,
    //                 'details'               => $item->details,
    //                 'thumbnail'             => 'thumbnail/' . $item->thumbnail,
    //                 'Status'                => $item->status==1 ? 'Active':'Inactive',
    //             ];
    //         }
    
    //         return (new FastExcel($data))->download('product_list.xlsx');
    //     } catch(\Exception $ex){
    //         return response()->json($ex->getMessage());
    //     }
        
    // }
    
    
    
    public function export_excel(Request $request, $type)
    {
        try {
            $branch_id = session()->get('admin_branch_id') ?? 1;
            $products = Product::when($type == 'in_house', function ($q) {
                    $q->where(['added_by' => 'admin']);
                })
                ->when($type != 'in_house', function ($q) use ($request) {
                    $q->where(['added_by' => 'seller'])
                      ->where('request_status', $request->status);
                })->when($branch_id !== 'all', function ($query) use ($branch_id) {
                    return $query->where('branch_id', $branch_id);
                })->latest()
                ->get();
    
            $country_code = Helpers::get_business_settings('country_code') ?? 'IN';
            $is_mrp_strike = Helpers::get_business_settings('save_discount_show_on_strike_mrp') ?? 0;
    
            // Create new spreadsheet
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Product List');
    
            // Header Row
            $headers = [
                'A1' => 'Code',
                'B1' => 'Product Name',
                'C1' => 'Product Type',
                'D1' => 'Category',
                'E1' => 'Sub Category',
                'F1' => 'Brand ID',
                'G1' => 'Unit',
                'H1' => 'Min Qty',
                'I1' => 'Unit Price',
                'J1' => 'Purchase Price',
                'K1' => 'MRP Price',
                'L1' => 'Discount',
                'M1' => 'Tax',
                'N1' => 'Stock',
                'O1' => 'Status',
                'P1' => 'Country Code'
            ];
    
            foreach ($headers as $cell => $text) {
                $sheet->setCellValue($cell, $text);
            }
    
            // Style header
            $sheet->getStyle('A1:P1')->applyFromArray([
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '4472C4']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
    
            // Set column widths
            foreach (range('A', 'P') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
    
            // Data Rows
            $row = 2;
            foreach ($products as $item) {
                $category_id = $sub_category_id = 0;
                $decoded = json_decode($item->category_ids, true);
    
                if (is_array($decoded)) {
                    foreach ($decoded as $category) {
                        if ($category['position'] == 1) $category_id = $category['id'];
                        elseif ($category['position'] == 2) $sub_category_id = $category['id'];
                    }
                }
    
                $category_name = $category_id ? Category::find($category_id)?->name : '';
                $sub_category_name = $sub_category_id ? Category::find($sub_category_id)?->name : '';
    
                $sheet->setCellValue('A' . $row, $item->code);
                $sheet->setCellValue('B' . $row, $item->name);
                $sheet->setCellValue('C' . $row, $item->product_type);
                $sheet->setCellValue('D' . $row, $category_name);
                $sheet->setCellValue('E' . $row, $sub_category_name);
                $sheet->setCellValue('F' . $row, $item->brand_id);
                $sheet->setCellValue('G' . $row, $item->unit);
                $sheet->setCellValue('H' . $row, $item->min_qty);
                $sheet->setCellValue('I' . $row, $item->unit_price);
                $sheet->setCellValue('J' . $row, $item->purchase_price);
    
                // Only show MRP if enabled
                $sheet->setCellValue('K' . $row, ($country_code == 'IN' ) ? ($item->mrp_price ?? 0) : ($item->unit_price ?? 0) );
    
                $sheet->setCellValue('L' . $row, $item->discount);
                $sheet->setCellValue('M' . $row, $item->tax);
                $sheet->setCellValue('N' . $row, $item->current_stock);
                $sheet->setCellValue('O' . $row, $item->status == 1 ? 'Active' : 'Inactive');
                $sheet->setCellValue('P' . $row, $country_code);
    
                $row++;
            }
    
            // Add borders to data area
            $sheet->getStyle('A1:P' . ($row - 1))->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'AAAAAA'],
                    ],
                ],
            ]);
    
            // Center align headers and numeric columns
            $sheet->getStyle('A1:P' . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    
            // Save file
            $fileName = 'product_list_' . date('Ymd_His') . '.xlsx';
            $writer = new Xlsx($spreadsheet);
            $filePath = storage_path('app/public/' . $fileName);
            $writer->save($filePath);
    
            return response()->download($filePath)->deleteFileAfterSend(true);
    
        } catch (\Exception $ex) {
            return response()->json(['error' => $ex->getMessage()]);
        }
    }



    public function updated_product_list(Request $request)
    {
        $query_param = [];
        $search = $request['search'];
        if ($request->has('search')) {
            $key = explode(' ', $request['search']);
            $pro = Product::where(['added_by' => 'seller'])
                ->where('is_shipping_cost_updated',0)
                ->where(function ($q) use ($key) {
                    foreach ($key as $value) {
                        $q->Where('name', 'like', "%{$value}%");
                    }
                });
            $query_param = ['search' => $request['search']];
        } else {
            $pro = Product::where(['added_by' => 'seller'])->where('is_shipping_cost_updated',0);
        }
        $pro = $pro->orderBy('id', 'DESC')->paginate(Helpers::pagination_limit())->appends($query_param);

        return view('admin-views.product.updated-product-list', compact('pro', 'search'));
    }

    public function stock_limit_list(Request $request, $type)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $remove_flag = Helpers::get_business_settings('remove_flag') ?? 0;
        $stock_limit = Helpers::get_business_settings('stock_limit');
        $sort_oqrderQty = $request['sort_oqrderQty'];
        $query_param = $request->all();
        $search = $request['search'];
        if ($type == 'in_house') {
            $pro = Product::where(['added_by' => 'admin', 'product_type'=>'physical']);
        } else {
            $pro = Product::where(['added_by' => 'seller', 'product_type'=>'physical'])->where('request_status', $request->status);
        }

        if ($request->has('search')) {
            $key = explode(' ', $request['search']);
            $pro = $pro->where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->Where('name', 'like', "%{$value}%");
                }
            });
            $query_param = ['search' => $request['search']];
        }

        $request_status = $request['status'];

        $pro = $pro->withCount('order_details')->when($request->sort_oqrderQty == 'quantity_asc', function ($q) use ($request) {
            return $q->orderBy('current_stock', 'asc');
        })
            ->when($request->sort_oqrderQty == 'quantity_desc', function ($q) use ($request) {
                return $q->orderBy('current_stock', 'desc');
            })
            ->when($request->sort_oqrderQty == 'order_asc', function ($q) use ($request) {
                return $q->orderBy('order_details_count', 'asc');
            })
            ->when($request->sort_oqrderQty == 'order_desc', function ($q) use ($request) {
                return $q->orderBy('order_details_count', 'desc');
            })
            ->when($request->sort_oqrderQty == 'default', function ($q) use ($request) {
                return $q->orderBy('id');
            })->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->where('current_stock', '<', $stock_limit);

        $pro = $pro->orderBy('id', 'DESC')->paginate(Helpers::pagination_limit())->appends(['status' => $request['status']])->appends($query_param);
        return view('admin-views.product.stock-limit-list', compact('pro', 'search', 'request_status', 'sort_oqrderQty', 'stock_limit', 'remove_flag'));
    }

    public function update_quantity(Request $request)
    {
        $variations = [];
        $stock_count = $request['current_stock'];
        if ($request->has('type')) {
            foreach ($request['type'] as $key => $str) {
                $item = [];
                $item['type'] = $str;
                $item['price'] = BackEndHelper::currency_to_usd(abs($request['price_' . str_replace('.', '_', $str)]));
                $item['sku'] = $request['sku_' . str_replace('.', '_', $str)];
                $item['qty'] = abs($request['qty_' . str_replace('.', '_', $str)]);
                array_push($variations, $item);
            }
        }

        $product = Product::find($request['product_id']);
        if ($stock_count >= 0) {
            $product->current_stock = $stock_count;
            $product->variation = json_encode($variations);
            $product->save();
            Helpers::notify_me_notification($product);
            Toastr::success(\App\CPU\translate('product_quantity_updated_successfully!'));
            return back();
        } else {
            Toastr::warning(\App\CPU\translate('product_quantity_can_not_be_less_than_0_!'));
            return back();
        }
    }

    public function status_update(Request $request)
    {

        $product = Product::where(['id' => $request['id']])->first();
        $success = 1;

        if ($request['status'] == 1) {
            if ($product->added_by == 'seller' && ($product->request_status == 0 || $product->request_status == 2)) {
                $success = 0;
            } else {
                $product->status = $request['status'];
            }
        } else {
            $product->status = $request['status'];
        }
        $product->save();
        return response()->json([
            'success' => $success,
        ], 200);
    }

    public function updated_shipping(Request $request)
    {

        $product = Product::where(['id' => $request['product_id']])->first();
        if($request->status == 1)
        {
            $product->shipping_cost = $product->temp_shipping_cost;
            $product->is_shipping_cost_updated = $request->status;
        }else{
            $product->is_shipping_cost_updated = $request->status;
        }

        $product->save();
        return response()->json([

        ], 200);
    }

    public function get_categories(Request $request)
    {
        $cat = Category::where(['parent_id' => $request->parent_id])->get();
        $res = '<option value="' . 0 . '" disabled selected>---'.translate("Select").'---</option>';
        foreach ($cat as $row) {
            if ($row->id == $request->sub_category) {
                $res .= '<option value="' . $row->id . '" selected >' . $row->name . '</option>';
            } else {
                $res .= '<option value="' . $row->id . '">' . $row->name . '</option>';
            }
        }
        return response()->json([
            'select_tag' => $res,
        ]);
    }

    public function sku_combination(Request $request)
    {
        $options = [];
        if ($request->has('colors_active') && $request->has('colors') && count($request->colors) > 0) {
            $colors_active = 1;
            array_push($options, $request->colors);
        } else {
            $colors_active = 0;
        }

        $unit_price = $request->unit_price;
        $product_name = $request->name[array_search('en', $request->lang)];

        if ($request->has('choice_no')) {
            foreach ($request->choice_no as $key => $no) {
                $name = 'choice_options_' . $no;
                $my_str = implode('', $request[$name]);
                array_push($options, explode(',', $my_str));
            }
        }

        $combinations = Helpers::combinations($options);
        return response()->json([
            'view' => view('admin-views.product.partials._sku_combinations', compact('combinations', 'unit_price', 'colors_active', 'product_name'))->render(),
        ]);
    }

    public function get_variations(Request $request)
    {
        $product = Product::find($request['id']);
        return response()->json([
            'view' => view('admin-views.product.partials._update_stock', compact('product'))->render()
        ]);
    }

    public function edit($id)
    {
        $country_code = Helpers::get_business_settings('country_code');
        $is_mrp_strike = Helpers::get_business_settings('save_discount_show_on_strike_mrp');
        $product = Product::withoutGlobalScopes()->with('translations')->find($id);
        $product_category = json_decode($product->category_ids);
        $product->colors = json_decode($product->colors);
        $categories = Category::where(['parent_id' => 0])->get();
        $br = Brand::orderBY('name', 'ASC')->get();
        $brand_setting = BusinessSetting::where('type', 'product_brand')->first()->value;
        $digital_product_setting = BusinessSetting::where('type', 'digital_product')->first()->value;

        $unit = DB::table('units')->where('units', $product->unit)->first();
        $isPranaUnit = ($unit && ($unit->is_prana ?? 0) == 1);
        $unit_data = \App\Model\Unit::all();

        return view('admin-views.product.edit', compact('categories', 'br', 'product', 'product_category', 'brand_setting', 'digital_product_setting', 'country_code', 'is_mrp_strike','isPranaUnit','unit_data'));
    }

    public function update(Request $request, $id)
    {
        
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $country_code = Helpers::get_business_settings('country_code') ?? 'IN';
        $is_mrp_strike = Helpers::get_business_settings('save_discount_show_on_strike_mrp') ?? 0;
        
        $product = Product::find($id);
        
        $ipAddress = request()->ip();
        
        $logFile = 'logs/product_update_' . Carbon::now()->format('Y_m_d') . '.log';
            
          
        $beforeUpdateLog = [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'action' => 'Before Update',
            'admin_id' => auth('admin')->id(),
            'product_id' => $product->id,
            'ip_address' => $ipAddress, // ✅ Added IP
            'email'      => optional(Admin::find(auth('admin')->id()))->email ?? 'guest',
            'product_data' => $product->toArray(),
        ];
        
        Storage::append($logFile, json_encode($beforeUpdateLog, JSON_PRETTY_PRINT) . "\n\n");
        
        // $validator = Validator::make($request->all(), [
        //     'name'                  => 'required',
        //     'category_id'           => 'required',
        //     'product_type'          => 'required',
        //     'digital_product_type'  => 'required_if:product_type,==,digital',
        //     'digital_file_ready'    => 'mimes:jpg,jpeg,png,gif,zip,pdf',
        //     'unit'                  => 'required_if:product_type,==,physical',
        //     'tax'                   => 'required|min:0',
        //     'tax_model'             => 'required',
        //     'unit_price'            => 'required|numeric|gt:0',
        //     'purchase_price'        => 'required|numeric|gt:0',
        //     'discount'              => 'required|gt:-1',
        //     'shipping_cost'         => 'required_if:product_type,==,physical|gt:-1',
        //     'code'                  => 'required|string|regex:/^[a-zA-Z0-9]+$/|min:1|max:20|unique:products,code,'.$product->id,
        //     'minimum_order_qty'     => 'required|numeric|min:1',
        // ], [
        //     'name.required'                     => 'Product name is required!',
        //     'category_id.required'              => 'category  is required!',
        //     'unit.required_if'                  => 'Unit  is required!',
        //     'code.min'                          => 'Code must be positive!',
        //     'code.digits_between'               => 'Code must be minimum 6 digits!',
        //     'minimum_order_qty.required'        => 'Minimum order quantity is required!',
        //     'minimum_order_qty.min'             => 'Minimum order quantity must be positive!',
        //     'digital_file_ready.mimes'          => 'Ready product upload must be a file of type: pdf, zip, jpg, jpeg, png, gif.',
        //     'digital_product_type.required_if'  => 'Digital product type is required!',
        //     'shipping_cost.required_if'         => 'Shipping Cost is required!',
        // ]);
        
        // if ($country_code == "IN" ) {
        //     $rules['mrp_price'] = 'required|numeric|gt:0';
        //     $validator->after(function ($validator) {
        //         $validator->errors()->add('digital_file_ready', 'Ready product upload is required!');
        //     });
        // }
        
        $rules = [
            'name'                  => 'required',
            'category_id'           => 'required',
            'product_type'          => 'required',
            'digital_product_type'  => 'required_if:product_type,digital',
            'digital_file_ready'    => 'mimes:jpg,jpeg,png,gif,zip,pdf',
            'unit'                  => 'required_if:product_type,physical',
            'tax'                   => 'required|min:0',
            'tax_model'             => 'required',
            'unit_price'            => 'required|numeric|gt:0',
            'purchase_price'        => 'required|numeric|gt:0',
            'discount'              => 'required|gt:-1',
            'shipping_cost'         => 'required_if:product_type,physical|gt:-1',
            //'code'                  => 'required|string|regex:/^[a-zA-Z0-9]+$/|min:1|max:20|unique:products,code,'.$product->id,
            'minimum_order_qty'     => 'required|numeric|min:1',
        ];
        
        $messages = [
            'name.required'                     => 'Product name is required!',
            'category_id.required'              => 'Category is required!',
            'unit.required_if'                  => 'Unit is required!',
            // 'code.min'                          => 'Code must be positive!',
            // 'code.digits_between'               => 'Code must be minimum 6 digits!',
            'minimum_order_qty.required'        => 'Minimum order quantity is required!',
            'minimum_order_qty.min'             => 'Minimum order quantity must be positive!',
            'digital_file_ready.mimes'          => 'Ready product upload must be a file of type: pdf, zip, jpg, jpeg, png, gif.',
            'digital_product_type.required_if'  => 'Digital product type is required!',
            'shipping_cost.required_if'         => 'Shipping cost is required!',
        ];
        
        // ✅ Conditional rule for MRP (only for India & when strike is enabled)
        if ($country_code === "IN" ) {
            $rules['mrp_price'] = 'required|numeric|gt:0';
        }
        
        $validator = Validator::make($request->all(), $rules, $messages);
        
        $validator->after(function ($validator) use ($request, $country_code, $is_mrp_strike) {
            $costPrice = $request->purchase_price;
            $salePrice = $request->unit_price;
            $mrpPrice  = $request->mrp_price;
        
            // Only check these if all are present
            if ($country_code === "IN" ) {
        
                // 1️⃣ Cost price should not exceed sale or MRP
                if ($costPrice > $salePrice) {
                    $validator->errors()->add('purchase_price', 'Cost price should not be greater than Sale price.');
                }
                if ($costPrice > $mrpPrice) {
                    $validator->errors()->add('purchase_price', 'Cost price should not be greater than MRP price.');
                }
        
                // 2️⃣ Sale price should not exceed MRP
                if ($salePrice > $mrpPrice) {
                    $validator->errors()->add('unit_price', 'Sale price should not be greater than MRP price.');
                }
        
                // 3️⃣ Sale price should be greater than cost price
                if ($salePrice < $costPrice) {
                    $validator->errors()->add('unit_price', 'Sale price must be greater than Cost price.');
                }
        
                // 4️⃣ MRP should be greater than both
                if ($mrpPrice < $salePrice || $mrpPrice < $costPrice) {
                    $validator->errors()->add('mrp_price', 'MRP price must be greater than both Sale and Cost prices.');
                }
            }else{
                // 1️⃣ Cost price should not exceed sale or MRP
                if ($costPrice > $salePrice) {
                    $validator->errors()->add('purchase_price', 'Cost price should not be greater than Sale price.');
                }
        
                // 3️⃣ Sale price should be greater than cost price
                if ($salePrice < $costPrice) {
                    $validator->errors()->add('unit_price', 'Sale price must be greater than Cost price.');
                }
            }
        });
        
        $brand_setting = BusinessSetting::where('type', 'product_brand')->first()->value;
        if ($brand_setting && empty($request->brand_id)) {
            $validator->after(function ($validator) {
                $validator->errors()->add(
                    'brand_id', 'Brand is required!'
                );
            });
        }

        if(
            ($request->product_type == 'digital') &&
            ($request->digital_product_type == 'ready_product') &&
            empty($product->digital_file_ready) &&
            !$request->file('digital_file_ready')
        ) {
            $validator->after(function ($validator) {
                $validator->errors()->add('digital_file_ready', 'Ready product upload is required!');
            });
        }

        if ($request['discount_type'] == 'percent') {
            $dis = ($request['unit_price'] / 100) * $request['discount'];
        } else {
            $dis = $request['discount'];
        }

        if ($request['product_type']=='physical' && $request['unit_price'] <= $dis) {
            $validator->after(function ($validator) {
                $validator->errors()->add('unit_price', 'Discount can not be more or equal to the price!');
            });
        }

        if (is_null($request->name[array_search('en', $request->lang)])) {
            $validator->after(function ($validator) {
                $validator->errors()->add(
                    'name', 'Name field is required!'
                );
            });
        }

        $product_images = json_decode($product->images);
        $color_image_array = [];
        if ($request->has('colors_active') && $request->has('colors') && count($request->colors) > 0) {
            $db_color_image = $product->color_image ? json_decode($product->color_image, true) : [];
            if(!$db_color_image){
               foreach($product_images as $image){
                   $db_color_image[] = [
                       'color'=>null,
                       'image_name'=>$image,
                   ];
               }
            }

            $db_color_image_final = [];
            if($db_color_image){
                foreach ($db_color_image as $color_img){
                    if($color_img['color']) {
                        $db_color_image_final[] = $color_img['color'];
                    }
                }
            }

            $input_colors = [];
            foreach ($request->colors as $color) {
                $input_colors[] = str_replace('#','',$color);
            }
            $diff_color = array_diff($db_color_image_final, $input_colors);

            $color_image_required = [];
            if($db_color_image){
                foreach ($db_color_image as $color_img){
                    if($color_img['color'] !=null && !in_array($color_img['color'], $diff_color)){
                        $color_image_required[] = [
                            'color'=>$color_img['color'],
                            'image_name'=>$color_img['image_name'],
                        ];
                    }
                }
            }
            $color_image_array = $db_color_image;

            foreach ($input_colors as $color) {
                if(!in_array($color, $db_color_image_final)){
                    $img = 'color_image_'.$color;
                    if($request->file($img)){
                        $image_name = ImageManager::upload('product/', 'png', $request->file($img));
                        $product_images[] = $image_name;
                        $col_img_arr = [
                            'color'=>$color,
                            'image_name'=>$image_name,
                        ];
                        $color_image_required[] = $col_img_arr;
                        $color_image_array[] = $col_img_arr;
                    }
                }
            }

            if(count($color_image_required) != count($request->colors)) {
                $validator->after(function ($validator) {
                    $validator->errors()->add(
                        'images', 'Color images is required!'
                    );
                });
            }
        }

        $product->name = $request->name[array_search('en', $request->lang)];

        $category = [];
        if ($request->category_id != null) {
            array_push($category, [
                'id' => $request->category_id,
                'position' => 1,
            ]);
        }
        if ($request->sub_category_id != null) {
            array_push($category, [
                'id' => $request->sub_category_id,
                'position' => 2,
            ]);
        }
        if ($request->sub_sub_category_id != null) {
            array_push($category, [
                'id' => $request->sub_sub_category_id,
                'position' => 3,
            ]);
        }
        
        if ($request->filled('slug')) {
            // Clean provided slug (keep user case)
            $cleanSlug = preg_replace('/[^A-Za-z0-9\-]/', '', $request->slug); // keep alphanumeric + hyphen
            $cleanSlug = preg_replace('/-+/', '-', $cleanSlug); // no double hyphens
            $cleanSlug = trim($cleanSlug, '-'); // trim hyphens
        
            // Keep user slug exactly, append random 6 chars
            //$product->slug = $cleanSlug . '-' . Str::upper(Str::random(6));
            $product->slug = $cleanSlug;
        }
        
        $product->branch_id            = $product->branch_id ?? NULL;
        $product->origin                = $request->origin ?? NULL;
        
        if ($request->filled('ean_number')) {
            $product->ean_code = DB::table('ean_products')
                ->where('id', $request->ean_number)
                ->value('ean_number');
        } elseif ($request->filled('ean_code')) {
            $product->ean_code = $request->ean_code;
        } else {
            $product->ean_code = null;
        }
        $product->product_type          = $request->product_type;
        $product->category_ids          = json_encode($category);
        $product->category_id           = $request->category_id;
        $product->sub_category_id       = $request->sub_category_id;
        $product->sub_sub_category_id   = $request->sub_sub_category_id;
        $product->brand_id              = isset($request->brand_id) ? $request->brand_id : null;
        $product->unit                  = $request->product_type == 'physical' ? $request->unit : null;
        $product->digital_product_type  = $request->product_type == 'digital' ? $request->digital_product_type : null;
        $product->code                  = $request->code;
        $product->max_order_qty         = 0;
        $product->minimum_order_qty     = $request->minimum_order_qty;
        $product->details               = $request->description[array_search('en', $request->lang)];

        if ($request->has('colors_active') && $request->has('colors') && count($request->colors) > 0) {
            $product->colors = $request->product_type == 'physical' ? json_encode($request->colors) : json_encode([]);
        } else {
            $colors = [];
            $product->colors = json_encode($colors);
        }
        $choice_options = [];
        if ($request->has('choice')) {
            foreach ($request->choice_no as $key => $no) {
                $str = 'choice_options_' . $no;
                $item['name'] = 'choice_' . $no;
                $item['title'] = $request->choice[$key];
                $item['options'] = explode(',', implode('|', $request[$str]));
                array_push($choice_options, $item);
            }
        }
        $product->choice_options = $request->product_type == 'physical' ? json_encode($choice_options) : json_encode([]);
        $variations = [];
        //combinations start
        $options = [];
        if ($request->has('colors_active') && $request->has('colors') && count($request->colors) > 0) {
            $colors_active = 1;
            array_push($options, $request->colors);
        }
        if ($request->has('choice_no')) {
            foreach ($request->choice_no as $key => $no) {
                $name = 'choice_options_' . $no;
                $my_str = implode('|', $request[$name]);
                array_push($options, explode(',', $my_str));
            }
        }
        //Generates the combinations of customer choice options
        
        $costPrice = (float) $request->purchase_price;
        $mrpPrice  = $country_code == "IN"
            ? (float) $request->mrp_price
            : (float) $request->purchase_price;
            
        $combinations = Helpers::combinations($options);
        $variations = [];
        $stock_count = 0;
        if (count($combinations[0]) > 0) {
            foreach ($combinations as $key => $combination) {
                $str = '';
                foreach ($combination as $k => $item) {
                    if ($k > 0) {
                        $str .= '-' . str_replace(' ', '', $item);
                    } else {
                        if ($request->has('colors_active') && $request->has('colors') && count($request->colors) > 0) {
                            $color_name = Color::where('code', $item)->first()->name;
                            $str .= $color_name;
                        } else {
                            $str .= str_replace(' ', '', $item);
                        }
                    }
                }
                
                $fieldKey      = 'price_' . str_replace('.', '_', $str);
                $rawVariantPrice = (float) $request[$fieldKey];
        
                if ($country_code === "IN") {
                    // ✅ Variant price vs Cost Price / MRP validation
                    // 1) Variant price should NOT be less than CP
                    if ($rawVariantPrice < $costPrice) {
                        $validator->after(function ($validator) use ($fieldKey, $str) {
                            $validator->errors()->add(
                                $fieldKey,
                                "Variant price ({$str}) should not be less than Cost price."
                            );
                        });
                    }
            
                    // 2) Variant price should NOT be greater than MRP (only when MRP is used)
                    if (!is_null($mrpPrice) && $rawVariantPrice > $mrpPrice) {
                        $validator->after(function ($validator) use ($fieldKey, $str) {
                            $validator->errors()->add(
                                $fieldKey,
                                "Variant price ({$str}) should not be greater than MRP price."
                            );
                        });
                    }
                    
                }
                
                $item = [];
                $item['type'] = $str;
                $item['price'] = BackEndHelper::currency_to_usd(abs($request['price_' . str_replace('.', '_', $str)]));
                $item['sku'] = $request['sku_' . str_replace('.', '_', $str)];
                $item['qty'] = abs($request['qty_' . str_replace('.', '_', $str)]);
                array_push($variations, $item);
                $stock_count += $item['qty'];
            }
        } else {
            $stock_count = (integer)$request['current_stock'];
        }

        if ($validator->errors()->count() > 0) {
            return response()->json(['errors' => Helpers::error_processor($validator)]);
        }
        
        //combinations end
        $product->variation      = $request->product_type == 'physical' ? json_encode($variations) : json_encode([]);
        $product->unit_price     = BackEndHelper::currency_to_usd($request->unit_price);
        $product->purchase_price = BackEndHelper::currency_to_usd($request->purchase_price);
        $product->mrp_price        = BackEndHelper::currency_to_usd($is_mrp_strike ==1 ? $request->mrp_price : $request->unit_price) ?? 0;
        $product->tax            = $request->tax == 'flat' ? BackEndHelper::currency_to_usd($request->tax) : $request->tax;
        $product->tax_type       = $request->tax_type;
        $product->tax_model          = $request->tax_model;
        $product->discount       = $request->discount_type == 'flat' ? BackEndHelper::currency_to_usd($request->discount) : $request->discount;
        $product->attributes     = $request->product_type == 'physical' ? json_encode($request->choice_attributes) : json_encode([]);
        $product->discount_type  = $request->discount_type;
        $product->current_stock  = $request->product_type == 'physical' ? abs($stock_count) : 0;

        $product->video_provider = 'youtube';
        $product->video_url = $request->video_link;
        if ($product->added_by == 'seller' && $product->request_status == 2) {
            $product->request_status = 1;
        }

        $product->shipping_cost = $request->product_type == 'physical' ? BackEndHelper::currency_to_usd($request->shipping_cost): 0;
        $product->multiply_qty = ($request->product_type == 'physical') ? ($request->multiplyQTY=='on'?1:0) : 0;
        $product->free_product_status = ($request->product_type == 'physical') ? ($request->freeProduct=='on'?1:0) : 0;
        $product->refundable          = ($request->product_type == 'physical') ? ($request->refundable_status=='on'?1:0) : 0;
        $product->replaceable_or_exchangeable = ($request->product_type == 'physical') ? ($request->replaceable_or_exchangeable=='on'?1:0) : 0;
        
        $product->resolved_discount_json = json_encode([
                'discount' => $request->discount_type == 'flat' ? BackEndHelper::currency_to_usd($request->discount) : $request->discount,
                'discount_type' => strtolower($request->discount_type) === 'flat' ? 'flat' : 'percent',
                'max_order_qty' => $product->max_order_qty,
                'start_date' => null,
                'end_date' => null,
            ]);
            
        if ($request->ajax()) {
            return response()->json([], 200);
        } else {
            if ($request->file('images')) {
                foreach ($request->file('images') as $img) {
                    $image_name = ImageManager::upload('product/', 'png', $img);
                    $product_images[] = $image_name;
                    if($request->has('colors_active')){
                        $color_image_array[] = [
                            'color'=>null,
                            'image_name'=>$image_name,
                        ];
                    }
                }
            }
            $product->images = json_encode($product_images);
            $product->color_image = json_encode($color_image_array);

            if ($request->file('image')) {
                $product->thumbnail = ImageManager::update('product/thumbnail/', $product->thumbnail, 'png', $request->file('image'));
            }

            if($request->product_type == 'digital') {
                if($request->digital_product_type == 'ready_product' && $request->hasFile('digital_file_ready')){
                    $product->digital_file_ready = ImageManager::update('product/digital-product/', $product->digital_file_ready, $request->digital_file_ready->getClientOriginalExtension(), $request->file('digital_file_ready'));
                }elseif(($request->digital_product_type == 'ready_after_sell') && $product->digital_file_ready){
                    ImageManager::delete('product/digital-product/'.$product->digital_file_ready);
                    $product->digital_file_ready = null;
                }
            }elseif($request->product_type == 'physical' && $product->digital_file_ready){
                ImageManager::delete('product/digital-product/'.$product->digital_file_ready);
                $product->digital_file_ready = null;
            }

            $product->meta_title = $request->meta_title;
            $product->meta_description = $request->meta_description;
            if ($request->file('meta_image')) {
                $product->meta_image = ImageManager::update('product/meta/', $product->meta_image, 'png', $request->file('meta_image'));
            }
            $product->save();
            
            // Log after update
            $afterUpdateLog = [
                'timestamp' => Carbon::now()->toDateTimeString(),
                'action' => 'After Update',
                'admin_id' => auth('admin')->id(),
                'product_id' => $product->id,
                'ip_address' => $ipAddress, // ✅ Added IP
                'email'      => optional(Admin::find(auth('admin')->id()))->email ?? 'guest',
                'product_data' => $product->toArray(),
            ];
            
            Storage::append($logFile, json_encode($afterUpdateLog, JSON_PRETTY_PRINT) . "\n\n");

            $tag_ids = [];
            if ($request->tags != null) {
                $tags = explode(",", $request->tags);
            }
            if(isset($tags)){
                foreach ($tags as $key => $value) {
                    $tag = Tag::firstOrNew(
                        ['tag' => trim($value)]
                    );
                    $tag->save();
                    $tag_ids[] = $tag->id;
                }
            }
            $product->tags()->sync($tag_ids);

            foreach ($request->lang as $index => $key) {
                if ($request->name[$index] && $key != 'en') {
                    Translation::updateOrInsert(
                        ['translationable_type' => 'App\Model\Product',
                            'translationable_id' => $product->id,
                            'locale' => $key,
                            'key' => 'name'],
                        ['value' => $request->name[$index]]
                    );
                }
                if ($request->description[$index] && $key != 'en') {
                    Translation::updateOrInsert(
                        ['translationable_type' => 'App\Model\Product',
                            'translationable_id' => $product->id,
                            'locale' => $key,
                            'key' => 'description'],
                        ['value' => $request->description[$index]]
                    );
                }
            }
            Helpers::notify_me_notification($product);
            Toastr::success('Product updated successfully.');
            return back();
        }
    }

    public function remove_image(Request $request)
    {
        ImageManager::delete('/product/' . $request['image']);
        $product = Product::find($request['id']);
        $array = [];
        if (count(json_decode($product['images'])) < 2) {
            Toastr::warning('You cannot delete all images!');
            return back();
        }
        $colors = json_decode($product['colors']);
        $color_image = json_decode($product['color_image']);
        $color_image_arr = [];
        if($colors && $color_image){
            foreach($color_image as $img){
                if($img->color != $request->color && $img->image_name != $request->name){
                    $color_image_arr[] = [
                        'color' =>$img->color!=null ? $img->color:null,
                        'image_name' =>$img->image_name,
                    ];
                }
            }
        }

        foreach (json_decode($product['images']) as $image) {
            if ($image != $request['name']) {
                array_push($array, $image);
            }
        }
        Product::where('id', $request['id'])->update([
            'images' => json_encode($array),
            'color_image' => json_encode($color_image_arr),
        ]);
        Toastr::success('Product image removed successfully!');
        return back();
    }

    public function delete($id)
    {
        $product = Product::find($id);

        $translation = Translation::where('translationable_type', 'App\Model\Product')
            ->where('translationable_id', $id);
        $translation->delete();

        Cart::where('product_id', $product->id)->delete();
        Wishlist::where('product_id', $product->id)->delete();

        foreach (json_decode($product['images'], true) as $image) {
            ImageManager::delete('/product/' . $image);
        }
        ImageManager::delete('/product/thumbnail/' . $product['thumbnail']);
        $product->delete();

        FlashDealProduct::where(['product_id' => $id])->delete();
        DealOfTheDay::where(['product_id' => $id])->delete();

        Toastr::success('Product removed successfully!');
        return back();
    }

    public function bulk_import_index()
    {
        $country_code = Helpers::get_business_settings('country_code');
        $is_mrp_strike = Helpers::get_business_settings('save_discount_show_on_strike_mrp');
        return view('admin-views.product.bulk-import',compact('country_code', 'is_mrp_strike'));
    }

    
    
    
    // public function bulk_import_data(Request $request)
    // {
    //     try {
    //         $collections = (new FastExcel)->import($request->file('products_file'));
    //     } catch (\Exception $exception) {
    //         Toastr::error('Invalid file format. Please upload a valid Excel file.');
    //         return back();
    //     }
    
    //     // === MAX ROW CHECK ===
    //     $max_excel_import_rows = Helpers::get_business_settings('max_excel_import_rows') ?? 1000;
    //     if (count($collections) === 0) {
    //         Toastr::error('Excel file is empty.');
    //         return back();
    //     }
    //     if (count($collections) > $max_excel_import_rows) {
    //         Toastr::error("Max {$max_excel_import_rows} rows allowed. Your file has " . count($collections) . " rows.");
    //         return back();
    //     }
    
    //     // === BASIC DATA ===
    //     $branch_id = session()->get('admin_branch_id') && session()->get('admin_branch_id') !== 'all'
    //         ? session()->get('admin_branch_id')
    //         : 1;
    
    //     $country_code   = Helpers::get_business_settings('country_code');
    //     $is_mrp_strike  = Helpers::get_business_settings('save_discount_show_on_strike_mrp');
    
    //     $expected_columns = [
    //         'Product_Code','Product_Name','Category_Code','Sub_Category_Code','Sub_Sub_Category_Code',
    //         'Brand_Code','Unit','Min_Qty','Refundable','Purchase_Price','Selling_Price',
    //         'Tax_Percentage','Discount','Discount_Type','Orgin','Current_Stock',
    //         'Product_Description','youtube_video_url','Thumbnail'
    //     ];
    
    //     if ($country_code === "IN" ) {
    //         $expected_columns[] = 'MRP_Price';
    //     }
    
    //     $optional_fields = [
    //         'youtube_video_url','Product_Description','Thumbnail','Sub_Category_Code','Sub_Sub_Category_Code'
    //     ];
    
    //     // === LOAD REFERENCE TABLES ===
    //     $unitsList = Unit::pluck('units')->toArray();
    //     $categories = Category::all()->keyBy('id');
    
    //     $existingProducts = Product::select('name','code')
    //         ->where('branch_id',$branch_id)
    //         ->get();
    
    //     $existingNames = $existingProducts->pluck('name')->map(fn($v) => strtolower(trim($v)))->toArray();
    //     $existingCodes = $existingProducts->pluck('code')->map(fn($v) => strtolower(trim($v)))->toArray();
    
    //     $validData   = [];
    //     $invalidData = [];
    //     $logErrors   = [];
    
    //     $seenCodes = [];
    //     $seenNames = [];
    
    //     // ==========================
    //     //       PROCESS ROWS
    //     // ==========================
    //     foreach ($collections as $index => $collection) {
    
    //         $rowErrors = [];
    //         $rowNumber = $index + 1;
    
    //         $productName = trim($collection['Product_Name'] ?? '');
    //         $productCode = trim($collection['Product_Code'] ?? '');
    
    //         // === CHECK REQUIRED COLUMNS ===
    //         foreach ($expected_columns as $col) {
    //             if (!array_key_exists($col, $collection)) {
    //                 $rowErrors[] = "Missing column '$col'";
    //             } elseif ($collection[$col] === "" && !in_array($col, $optional_fields)) {
    //                 $rowErrors[] = "$col cannot be empty";
    //             }
    //         }
    
    //         // === DUPLICATE IN EXCEL ===
    //         if (in_array(strtolower($productCode), $seenCodes)) {
    //             $rowErrors[] = "Duplicate Product Code '{$productCode}' inside Excel.";
    //         }
    //         if (in_array(strtolower($productName), $seenNames)) {
    //             $rowErrors[] = "Duplicate Product Name '{$productName}' inside Excel.";
    //         }
    
    //         $seenCodes[] = strtolower($productCode);
    //         $seenNames[] = strtolower($productName);
    
    //         // === DUPLICATE IN DATABASE ===
    //         if (in_array(strtolower($productCode), $existingCodes)) {
    //             $rowErrors[] = "Product Code '{$productCode}' already exists in database.";
    //         }
    //         if (in_array(strtolower($productName), $existingNames)) {
    //             $rowErrors[] = "Product Name '{$productName}' already exists in database.";
    //         }
    
    //         // === UNIT VALIDATION ===
    //         if (!in_array($collection['Unit'], $unitsList)) {
    //             $rowErrors[] = "Invalid Unit '{$collection['Unit']}'";
    //         }
    
    //         // === CATEGORY HIERARCHY CHECK ===
    //         $catId     = (int)($collection['Category_Code'] ?? 0);
    //         $subCatId  = (int)($collection['Sub_Category_Code'] ?? 0);
    //         $subSubId  = (int)($collection['Sub_Sub_Category_Code'] ?? 0);
    
    //         if (!$catId || !isset($categories[$catId])) {
    //             $rowErrors[] = "Category '{$catId}' does not exist.";
    //         }
    
    //         if ($subCatId && (!isset($categories[$subCatId]) ||
    //             $categories[$subCatId]->parent_id != $catId)) {
    //             $rowErrors[] = "Subcategory '{$subCatId}' does not belong to {$catId}.";
    //         }
    
    //         if ($subSubId && (!isset($categories[$subSubId]) ||
    //             $categories[$subSubId]->parent_id != $subCatId)) {
    //             $rowErrors[] = "Sub-Subcategory '{$subSubId}' does not belong to {$subCatId}.";
    //         }
    
    //         // === DISCOUNT TYPE VALIDATION ===
    //         $discount_type_raw = strtolower(trim($collection['Discount_Type'] ?? ''));
    //         $allowed_types = ['flat','percent'];
    
    //         if ($discount_type_raw === '' || !in_array($discount_type_raw, $allowed_types)) {
    //             $rowErrors[] = "Invalid Discount_Type: '{$discount_type_raw}' (allowed: flat, percent)";
    //         }
    
    //         // === PRICE VALIDATION ===
    //         $purchase = (float)$collection['Purchase_Price'];
    //         $sale     = (float)$collection['Selling_Price'];
    //         $mrp      = isset($collection['MRP_Price']) ? (float)$collection['MRP_Price'] : $sale;
    
    //         if ($purchase > $sale) {
    //             $rowErrors[] = "Purchase Price > Selling Price";
    //         }
    
    //         if ($country_code === "IN"  && $sale > $mrp) {
    //             $rowErrors[] = "Selling Price > MRP";
    //         }
    
    //         // === ADD INVALID ROW ===
    //         if (!empty($rowErrors)) {
    
    //             $errorRow = [
    //                 'Row'          => $rowNumber,
    //                 'Product_Code' => $productCode,
    //                 'Product_Name' => $productName,
    //                 'Errors'       => implode("; ", $rowErrors),
    //             ];
    
    //             $invalidData[] = $errorRow;
    //             $logErrors[]   = $errorRow;
    //             continue;
    //         }
    
    //         // === BUILD VALID DATA ===
    //         $category_data = [];
    //         if ($catId) $category_data[] = ['id' => $catId, 'position' => 1];
    //         if ($subCatId) $category_data[] = ['id' => $subCatId, 'position' => 2];
    //         if ($subSubId) $category_data[] = ['id' => $subSubId, 'position' => 3];
    
    //         $thumbnail = explode('/', $collection['Thumbnail'])[0] ?? 'def.png';
    
    //         $validData[] = [
    //             'name'        => $productName,
    //             'code'        => $productCode,
    //             'slug'        => Str::slug($productName) . '-' . Str::random(6),
    //             'category_ids'=> json_encode($category_data),
    //             'category_id' => $catId,
    //             'sub_category_id' => $subCatId ?: null,
    //             'sub_sub_category_id' => $subSubId ?: null,
    //             'brand_id'    => $collection['Brand_Code'],
    //             'unit'        => $collection['Unit'],
    //             'min_qty'     => $collection['Min_Qty'],
    //             'refundable'  => $collection['Refundable'],
    //             'purchase_price' => $purchase,
    //             'unit_price'  => $sale,
    //             'mrp_price'   => $mrp,
    //             'tax'         => $collection['Tax_Percentage'],
    //             'tax_type'    => 'percent',
    //             'discount'    => $collection['Discount'],
    //             'discount_type'=> $discount_type_raw,
    //             'origin'      => $collection['Orgin'],
    //             'current_stock'=> $collection['Current_Stock'],
    //             'thumbnail'   => $thumbnail,
    //             'images'      => json_encode(['def.png']),
    //             'added_by'    => 'admin',
    //             'user_id'     => auth('admin')->id(),
    //             'branch_id'   => $branch_id,
    //             'colors'      => '[]',
    //             'choice_options' => '[]',
    //             'variation'   => '[]',
    //             'meta_image'  => 'def.png',
    //             'request_status'=> 1,
    //             'multiply_qty'=> 0,
    //             'status'      => 1,
    //             'created_at'  => now(),
    //             'updated_at'  => now(),
    //             'video_provider' => 'youtube',
    //             'color_image' => '[]',
    //             'attributes' => 'null',
    //             'resolved_discount_json' => json_encode([
    //                 'discount' => $discount_type_raw == 'flat'
    //                     ? BackEndHelper::currency_to_usd($collection['Discount'])
    //                     : $collection['Discount'],
    //                 'max_order_qty' => 0,
    //                 'discount_type' => $discount_type_raw,
    //                 'start_date' => null,
    //                 'end_date' => null,
    //             ]),
    //         ];
    //     }
    
    //     // =====================================
    //     //            WRITE LOG FILE
    //     // =====================================
    //     if (!empty($logErrors)) {
    //         Storage::disk('local')->put(
    //             'import_logs/invalid_products_' . time() . '.json',
    //             json_encode($logErrors, JSON_PRETTY_PRINT)
    //         );
    //     }
    
    //     // =====================================
    //     //      IF INVALID → SHOW TABLE
    //     // =====================================
    //     if (!empty($invalidData)) {
    
    //         session([
    //             'invalid_products' => $invalidData,
    //             'valid_products'   => collect($validData)->map(function ($v, $i) {
    //                 return [
    //                     'Row'          => $i + 1,
    //                     'code'         => $v['code'],
    //                     'name'         => $v['name']
    //                 ];
    //             })->toArray()
    //         ]);
    
    //         Toastr::error(count($invalidData) . " invalid records found.");
    //         return redirect()->route('admin.product.bulk-import');
    //     }
    
    //     // CLEAR PREVIOUS SESSION
    //     session()->forget('invalid_products');
    //     session()->forget('valid_products');
    
    //     // SHOW VALID PRODUCTS
    //     session([
    //         'valid_products' => collect($validData)->map(function ($v, $i) {
    //             return [
    //                 'Row'  => $i + 1,
    //                 'code' => $v['code'],
    //                 'name' => $v['name']
    //             ];
    //         })->toArray()
    //     ]);
    
    //     // =====================================
    //     //             SAFE INSERT
    //     // =====================================
    //     foreach (array_chunk($validData, 500) as $batch) {
    //         DB::table('products')->insert($batch);
    //     }
    //     session()->forget('valid_products');
    //     Toastr::success(count($validData) . " products imported successfully!");
    //     return back();
    // }
    
    public function bulk_import_data(Request $request)
    {
        try {
            $collections = (new FastExcel)->import($request->file('products_file'));
        } catch (\Exception $exception) {
            Toastr::error('Invalid file format. Please upload a valid Excel file.');
            return back();
        }
    
        // === MAX ROW CHECK ===
        $max_excel_import_rows = Helpers::get_business_settings('max_excel_import_rows') ?? 1000;
        if (count($collections) === 0) {
            Toastr::error('Excel file is empty.');
            return back();
        }
        if (count($collections) > $max_excel_import_rows) {
            Toastr::error("Max {$max_excel_import_rows} rows allowed. Your file has " . count($collections) . " rows.");
            return back();
        }
    
        // === BASIC DATA ===
        $branch_id = session()->get('admin_branch_id') && session()->get('admin_branch_id') !== 'all'
            ? session()->get('admin_branch_id')
            : 1;
    
        $country_code   = Helpers::get_business_settings('country_code');
        $is_mrp_strike  = Helpers::get_business_settings('save_discount_show_on_strike_mrp');
    
        $expected_columns = [
            'Product_Code','Product_Name','Category_Code','Sub_Category_Code','Sub_Sub_Category_Code',
            'Brand_Code','Unit','Min_Qty','Refundable','Cost_Price','Selling_Price',
            'Tax_Percentage','Discount','Discount_Type','Orgin','Current_Stock',
            'Product_Description','youtube_video_url','Thumbnail'
        ];
    
        if ($country_code === "IN" ) {
            $expected_columns[] = 'MRP_Price';
        }
    
        $optional_fields = [
            'youtube_video_url','Product_Description','Thumbnail','Sub_Category_Code','Sub_Sub_Category_Code'
        ];
    
        // === LOAD REFERENCE TABLES ===
        $unitsList = Unit::pluck('units')->toArray();
        $categories = Category::all()->keyBy('id');
    
        $existingProducts = Product::select('name','code')
            ->where('branch_id',$branch_id)
            ->get();
    
        $existingNames = $existingProducts->pluck('name')->map(fn($v) => strtolower(trim($v)))->toArray();
        $existingCodes = $existingProducts->pluck('code')->map(fn($v) => strtolower(trim($v)))->toArray();
    
        $validData   = [];
        $invalidData = [];
        $logErrors   = [];
    
        $seenCodes = [];
        $seenNames = [];
    
        // ==========================
        //       PROCESS ROWS
        // ==========================
        foreach ($collections as $index => $collection) {
    
            $rowErrors = [];
            $rowNumber = $index + 1;
    
            $productName = trim($collection['Product_Name'] ?? '');
            $productCode = trim($collection['Product_Code'] ?? '');
    
            // === CHECK REQUIRED COLUMNS ===
            foreach ($expected_columns as $col) {
                if (!array_key_exists($col, $collection)) {
                    $rowErrors[] = "Missing column '$col'";
                } elseif ($collection[$col] === "" && !in_array($col, $optional_fields)) {
                    $rowErrors[] = "$col cannot be empty";
                }
            }
    
            // === DUPLICATE IN EXCEL ===
            if (in_array(strtolower($productCode), $seenCodes)) {
                $rowErrors[] = "Duplicate Product Code '{$productCode}' inside Excel.";
            }
            if (in_array(strtolower($productName), $seenNames)) {
                $rowErrors[] = "Duplicate Product Name '{$productName}' inside Excel.";
            }
    
            $seenCodes[] = strtolower($productCode);
            $seenNames[] = strtolower($productName);
    
            // === DUPLICATE IN DATABASE ===
            if (in_array(strtolower($productCode), $existingCodes)) {
                $rowErrors[] = "Product Code '{$productCode}' already exists in database.";
            }
            if (in_array(strtolower($productName), $existingNames)) {
                $rowErrors[] = "Product Name '{$productName}' already exists in database.";
            }
    
            // === UNIT VALIDATION ===
            if (!in_array($collection['Unit'], $unitsList)) {
                $rowErrors[] = "Invalid Unit '{$collection['Unit']}'";
            }
    
            // === CATEGORY HIERARCHY CHECK ===
            $catId     = (int)($collection['Category_Code'] ?? 0);
            $subCatId  = (int)($collection['Sub_Category_Code'] ?? 0);
            $subSubId  = (int)($collection['Sub_Sub_Category_Code'] ?? 0);
    
            if (!$catId || !isset($categories[$catId])) {
                $rowErrors[] = "Category '{$catId}' does not exist.";
            }
    
            if ($subCatId && (!isset($categories[$subCatId]) ||
                $categories[$subCatId]->parent_id != $catId)) {
                $rowErrors[] = "Subcategory '{$subCatId}' does not belong to {$catId}.";
            }
    
            if ($subSubId && (!isset($categories[$subSubId]) ||
                $categories[$subSubId]->parent_id != $subCatId)) {
                $rowErrors[] = "Sub-Subcategory '{$subSubId}' does not belong to {$subCatId}.";
            }
    
            // === DISCOUNT TYPE VALIDATION ===
            $discount_type_raw = strtolower(trim($collection['Discount_Type'] ?? ''));
            $allowed_types = ['flat','percent'];
    
            if ($discount_type_raw === '' || !in_array($discount_type_raw, $allowed_types)) {
                $rowErrors[] = "Invalid Discount_Type: '{$discount_type_raw}' (allowed: flat, percent)";
            }
    
            // === PRICE VALIDATION ===
            $purchase = (float)$collection['Cost_Price'];
            $sale     = (float)$collection['Selling_Price'];
            $mrp      = isset($collection['MRP_Price']) ? (float)$collection['MRP_Price'] : $sale;
    
            if ($purchase > $sale) {
                $rowErrors[] = "Purchase Price > Selling Price";
            }
    
            if ($country_code === "IN"  && $sale > $mrp) {
                $rowErrors[] = "Selling Price > MRP";
            }
    
            // === ADD INVALID ROW ===
            if (!empty($rowErrors)) {
    
                $errorRow = [
                    'Row'          => $rowNumber,
                    'Product_Code' => $productCode,
                    'Product_Name' => $productName,
                    'Errors'       => implode("; ", $rowErrors),
                ];
    
                $invalidData[] = $errorRow;
                $logErrors[]   = $errorRow;
                continue;
            }
    
            // === BUILD VALID DATA ===
            $category_data = [];
            if ($catId) $category_data[] = ['id' => $catId, 'position' => 1];
            if ($subCatId) $category_data[] = ['id' => $subCatId, 'position' => 2];
            if ($subSubId) $category_data[] = ['id' => $subSubId, 'position' => 3];
    
            $thumbnail = explode('/', $collection['Thumbnail'])[0] ?? 'def.png';
    
            $validData[] = [
                'name'        => $productName,
                'code'        => $productCode,
                'slug'        => Str::slug($productName) . '-' . Str::random(6),
                'category_ids'=> json_encode($category_data),
                'category_id' => $catId,
                'sub_category_id' => $subCatId ?: null,
                'sub_sub_category_id' => $subSubId ?: null,
                'brand_id'    => $collection['Brand_Code'],
                'unit'        => $collection['Unit'],
                'min_qty'     => $collection['Min_Qty'],
                'refundable'  => $collection['Refundable'],
                'purchase_price' => $purchase,
                'unit_price'  => $sale,
                'mrp_price'   => $mrp,
                'tax'         => $collection['Tax_Percentage'],
                'tax_type'    => 'percent',
                'discount'    => $collection['Discount'],
                'discount_type'=> $discount_type_raw,
                'origin'      => $collection['Orgin'],
                'current_stock'=> $collection['Current_Stock'],
                'thumbnail'   => $thumbnail,
                'images'      => json_encode(['def.png']),
                'added_by'    => 'admin',
                'user_id'     => auth('admin')->id(),
                'branch_id'   => $branch_id,
                'colors'      => '[]',
                'choice_options' => '[]',
                'variation'   => '[]',
                'meta_image'  => 'def.png',
                'request_status'=> 1,
                'multiply_qty'=> 0,
                'status'      => 1,
                'created_at'  => now(),
                'updated_at'  => now(),
                'video_provider' => 'youtube',
                'color_image' => '[]',
                'attributes' => 'null',
                'resolved_discount_json' => json_encode([
                    'discount' => $discount_type_raw == 'flat'
                        ? BackEndHelper::currency_to_usd($collection['Discount'])
                        : $collection['Discount'],
                    'max_order_qty' => 0,
                    'discount_type' => $discount_type_raw,
                    'start_date' => null,
                    'end_date' => null,
                ]),
            ];
        }
    
        // =====================================
        //            WRITE LOG FILE
        // =====================================
        if (!empty($logErrors)) {
            Storage::disk('local')->put(
                'import_logs/invalid_products_' . time() . '.json',
                json_encode($logErrors, JSON_PRETTY_PRINT)
            );
        }
    
        // =====================================
        //      IF INVALID → SHOW TABLE
        // =====================================
        if (!empty($invalidData)) {
    
            session([
                'invalid_products' => $invalidData,
                'valid_products'   => collect($validData)->map(function ($v, $i) {
                    return [
                        'Row'          => $i + 1,
                        'code'         => $v['code'],
                        'name'         => $v['name']
                    ];
                })->toArray()
            ]);
    
            Toastr::error(count($invalidData) . " invalid records found.");
            return redirect()->route('admin.product.bulk-import');
        }
    
        // CLEAR PREVIOUS SESSION
        session()->forget('invalid_products');
        session()->forget('valid_products');
    
        // SHOW VALID PRODUCTS
        session([
            'valid_products' => collect($validData)->map(function ($v, $i) {
                return [
                    'Row'  => $i + 1,
                    'code' => $v['code'],
                    'name' => $v['name']
                ];
            })->toArray()
        ]);
    
        // =====================================
        //             SAFE INSERT
        // =====================================
        foreach (array_chunk($validData, 500) as $batch) {
            DB::table('products')->insert($batch);
        }
        session()->forget('valid_products');
        Toastr::success(count($validData) . " products imported successfully!");
        return back();
    }




    public function bulk_export_data()
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $country_code = Helpers::get_business_settings('country_code') ?? "IN";
        $is_mrp_strike = Helpers::get_business_settings('save_discount_show_on_strike_mrp') ?? 0;
        $products = Product::with('branch')->where(['added_by' => 'admin'])
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->get();
            
        //export from product
        $storage = [];
        foreach ($products as $item) {
            $category_id = 0;
            $sub_category_id = 0;
            $sub_sub_category_id = 0;
            foreach (json_decode($item->category_ids, true) as $category) {
                if ($category['position'] == 1) {
                    $category_id = $category['id'];
                } else if ($category['position'] == 2) {
                    $sub_category_id = $category['id'];
                } else if ($category['position'] == 3) {
                    $sub_sub_category_id = $category['id'];
                }
            }
            $row = [
                'branch_name' => $item['branch']->name,
                'name' => $item->name,
                'category_id' => $category_id,
                'sub_category_id' => $sub_category_id,
                'sub_sub_category_id' => $sub_sub_category_id,
                'brand_id' => $item->brand_id,
                'unit' => $item->unit,
                'min_qty' => $item->min_qty,
                'refundable' => $item->refundable,
                'youtube_video_url' => $item->video_url,
                'unit_price' => $item->unit_price,
                'purchase_price' => $item->purchase_price,
                'tax' => $item->tax,
                'discount' => $item->discount,
                'discount_type' => $item->discount_type,
                'current_stock' => $item->current_stock,
                'details' => $item->details,
                'thumbnail' => 'thumbnail/' . $item->thumbnail,
            ];
            
            if ($country_code == "IN" ) {
                $row['MRP_Price'] = $item->mrp_price;
            }
            
            $storage[] = $row;
        }
        return (new FastExcel($storage))->download('inhouse_products.xlsx');
    }

    public function barcode(Request $request, $id)
    {

        if ($request->limit > 270) {
            Toastr::warning(translate('You can not generate more than 270 barcode'));
            return back();
        }
        $product = Product::findOrFail($id);
        $limit =  $request->limit ?? 4;
        return view('admin-views.product.barcode', compact('product', 'limit'));
    }
    
    //sale Price change 
    public function sale_price_change_index()
    {
       
        try{
        return view('admin-views.product.sale-price-change-import');
        }catch (\Exception $exception) {
            Toastr::error($exception->getMessage());
            return back();
        }
    }
    
    
    
    // public function sale_price_change_export_excel(Request $request, $type)
    // {
    //     try {
    //         $spreadsheet = new Spreadsheet();
    //         $sheet = $spreadsheet->getActiveSheet();
    
    //         // Set the headers
    //         $headers = [
    //             'Id', 'Product_Code', 'Product_Name', 'Current_Cost', 'New_Cost',
    //             'Current_Sale_Price', 'New_Sale_Price',
    //             'Discount', 'Discount_Type', 'Current_Stock'
    //         ];
    //         $sheet->fromArray([$headers], null, 'A1');
    //         $boldStyleArray = [
    //             'font' => ['bold' => true]
    //         ];
    //         $sheet->getStyle('E1')->applyFromArray($boldStyleArray); // New_Cost (Column E)
    //         $sheet->getStyle('G1')->applyFromArray($boldStyleArray); // New_Sale_Price (Column G)

    //         $rowNumber = 2; // Start from row 2 for data
    
    //         // Query products in chunks
    //         Product::when($type == 'in_house', function ($q) {
    //                 $q->where(['added_by' => 'admin']);
    //             })
    //             ->when($type != 'in_house', function ($q) use ($request) {
    //                 $q->where(['added_by' => 'seller'])->where('request_status', $request->status);
    //             })
    //             ->where('variation', '[]')
    //             ->latest()
    //             ->chunk(500, function ($products) use ($sheet, &$rowNumber) {
    //                 // Get category & brand names in bulk
    //                 $categoryIds = $products->pluck('category_ids')->flatten()->unique()->toArray();
    //                 $brandIds = $products->pluck('brand_id')->unique()->toArray();
    
    //                 $categories = Category::whereIn('id', $categoryIds)->pluck('name', 'id');
    //                 $brands = Brand::whereIn('id', $brandIds)->pluck('name', 'id');
    
    //                 foreach ($products as $item) {
    //                     $category_id = 0;
    //                     $sub_category_id = 0;
    //                     $sub_sub_category_id = 0;
    
    //                     foreach (json_decode($item->category_ids, true) as $category) {
    //                         if ($category['position'] == 1) {
    //                             $category_id = $category['id'];
    //                         } elseif ($category['position'] == 2) {
    //                             $sub_category_id = $category['id'];
    //                         } elseif ($category['position'] == 3) {
    //                             $sub_sub_category_id = $category['id'];
    //                         }
    //                     }
    
    //                     // Add data to Excel sheet
    //                     $sheet->fromArray([
    //                         $item->id,
    //                         $item->code,
    //                         $item->name,
    //                         // $category_id,
    //                         // $categories[$category_id] ?? '',
    //                         // $sub_category_id,
    //                         // $categories[$sub_category_id] ?? '',
    //                         // $sub_sub_category_id,
    //                         // $categories[$sub_sub_category_id] ?? '',
    //                         // $item->brand_id,
    //                         // $brands[$item->brand_id] ?? '',
    //                         // $item->unit,
    //                         BackEndHelper::usd_to_currency($item->purchase_price),
    //                         BackEndHelper::usd_to_currency($item->purchase_price),
    //                         BackEndHelper::usd_to_currency($item->unit_price),
    //                         BackEndHelper::usd_to_currency($item->unit_price),
                            
    //                         // BackEndHelper::usd_to_currency($item->tax),
    //                         // $item->tax_model,
    //                         // $item->tax_type,
    //                         $item->discount,
    //                         $item->discount_type,
    //                         $item->product_type == 'physical' ? $item->current_stock : null,
    //                     ], null, "A$rowNumber");
    
    //                     $rowNumber++;
    //                 }
    //             });
    
    //         // Create and download the Excel file
    //         $writer = new Xlsx($spreadsheet);
    //         $fileName = 'sale_price_change.xlsx';
    //         header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    //         header("Content-Disposition: attachment; filename=\"$fileName\"");
    //         $writer->save("php://output");
    //         exit;
    //     } catch (\Exception $exception) {
    //         \Toastr::error($exception->getMessage());
    //         return back();
    //     }
    // }
    
    //Danayya 13112025
    // public function sale_price_change_export_excel(Request $request, $type)
    // {
    //     try {
            
    //         $branch_id = session()->get('admin_branch_id') ?? 1;
            
    //         $country_code = Helpers::get_business_settings('country_code') ?? "IN";
    //         $is_mrp_strike = Helpers::get_business_settings('save_discount_show_on_strike_mrp') ?? 0;
            
    //         $spreadsheet = new Spreadsheet();
    //         $sheet = $spreadsheet->getActiveSheet();
    
    //         // Set the headers
    //         $headers = [
    //             'Branch_Id', 'Branch_Name', 'Id', 'Product_Code', 'Product_Name', 'Current_Cost', 'New_Cost',
    //             'Current_Sale_Price', 'New_Sale_Price',
    //             'Discount', 'Discount_Type', 'Current_Stock'
    //         ];
    //         $sheet->fromArray([$headers], null, 'A1');
    //         $boldStyleArray = [
    //             'font' => ['bold' => true]
    //         ];
    //         $sheet->getStyle('E1')->applyFromArray($boldStyleArray); // New_Cost (Column E)
    //         $sheet->getStyle('G1')->applyFromArray($boldStyleArray); // New_Sale_Price (Column G)

    //         $rowNumber = 2; // Start from row 2 for data
    
    //         // Query products in chunks
    //         Product::with('branch')->when($type == 'in_house', function ($q) {
    //                 $q->where(['added_by' => 'admin']);
    //             })
    //             ->when($type != 'in_house', function ($q) use ($request) {
    //                 $q->where(['added_by' => 'seller'])->where('request_status', $request->status);
    //             })
    //             ->when($branch_id !== 'all', function ($query) use ($branch_id) {
    //                 return $query->where('branch_id', $branch_id);
    //             })
    //             ->where('variation', '[]')
    //             ->latest()
    //             ->chunk(500, function ($products) use ($sheet, &$rowNumber) {
    //                 // Get category & brand names in bulk
    //                 $categoryIds = $products->pluck('category_ids')->flatten()->unique()->toArray();
    //                 $brandIds = $products->pluck('brand_id')->unique()->toArray();
    
    //                 $categories = Category::whereIn('id', $categoryIds)->pluck('name', 'id');
    //                 $brands = Brand::whereIn('id', $brandIds)->pluck('name', 'id');
    
    //                 foreach ($products as $item) {
    //                     $category_id = 0;
    //                     $sub_category_id = 0;
    //                     $sub_sub_category_id = 0;
    
    //                     foreach (json_decode($item->category_ids, true) as $category) {
    //                         if ($category['position'] == 1) {
    //                             $category_id = $category['id'];
    //                         } elseif ($category['position'] == 2) {
    //                             $sub_category_id = $category['id'];
    //                         } elseif ($category['position'] == 3) {
    //                             $sub_sub_category_id = $category['id'];
    //                         }
    //                     }
    
    //                     // Add data to Excel sheet
    //                     $sheet->fromArray([
    //                         $item->branch?->id ?? '1',
    //                         $item->branch?->name ?? '1',
    //                         $item->id,
    //                         $item->code,
    //                         $item->name,
    //                         // $category_id,
    //                         // $categories[$category_id] ?? '',
    //                         // $sub_category_id,
    //                         // $categories[$sub_category_id] ?? '',
    //                         // $sub_sub_category_id,
    //                         // $categories[$sub_sub_category_id] ?? '',
    //                         // $item->brand_id,
    //                         // $brands[$item->brand_id] ?? '',
    //                         // $item->unit,
    //                         BackEndHelper::usd_to_currency($item->purchase_price),
    //                         BackEndHelper::usd_to_currency($item->purchase_price),
    //                         BackEndHelper::usd_to_currency($item->unit_price),
    //                         BackEndHelper::usd_to_currency($item->unit_price),
                            
    //                         // BackEndHelper::usd_to_currency($item->tax),
    //                         // $item->tax_model,
    //                         // $item->tax_type,
    //                         $item->discount,
    //                         $item->discount_type,
    //                         $item->product_type == 'physical' ? $item->current_stock : null,
    //                     ], null, "A$rowNumber");
    
    //                     $rowNumber++;
    //                 }
    //             });
    
    //         // Create and download the Excel file
    //         $writer = new Xlsx($spreadsheet);
    //         $fileName = 'sale_price_change.xlsx';
    //         header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    //         header("Content-Disposition: attachment; filename=\"$fileName\"");
    //         $writer->save("php://output");
    //         exit;
    //     } catch (\Exception $exception) {
    //         \Toastr::error($exception->getMessage());
    //         return back();
    //     }
    // }
    
    
    public function sale_price_change_export_excel(Request $request, $type)
    {
        try {
    
            $branch_id = session()->get('admin_branch_id') ?? 1;
            $country_code = Helpers::get_business_settings('country_code') ?? "IN";
            $is_mrp_strike = Helpers::get_business_settings('save_discount_show_on_strike_mrp') ?? 0;
    
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
    
            // =======================
            // HEADER ROW SETUP
            // =======================
            $headers = [
                'Branch_Id', 'Branch_Name', 'Id', 'Product_Code', 'Product_Name',
                'Current_Cost', 'New_Cost', 'Current_Sale_Price', 'New_Sale_Price'
            ];
    
            if ($is_mrp_strike == 1) {
                $headers[] = 'Current_MRP';
                $headers[] = 'New_MRP';
            }
    
            $headers[] = 'Discount';
            $headers[] = 'Discount_Type';
            $headers[] = 'Current_Stock';
    
            $sheet->fromArray([$headers], null, 'A1');
    
            // Style header
            $headerStyle = [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'color' => ['rgb' => '4A90E2']
                ]
            ];
            $sheet->getStyle('A1:' . $sheet->getHighestColumn() . '1')->applyFromArray($headerStyle);
    
            // Freeze header row
            $sheet->freezePane('A2');
    
            $rowNumber = 2;
    
            Product::with('branch')
                ->when($type == 'in_house', fn($q) => $q->where(['added_by' => 'admin']))
                ->when($type != 'in_house', fn($q) => $q->where(['added_by' => 'seller'])->where('request_status', $request->status))
                ->when($branch_id !== 'all', fn($q) => $q->where('branch_id', $branch_id))
                ->where('variation', '[]')
                ->orderBy('id', 'ASC')
                ->chunk(500, function ($products) use (&$sheet, &$rowNumber, $is_mrp_strike) {
    
                    foreach ($products as $item) {
    
                        // Prepare data row
                        $row = [
                            $item->branch?->id ?? 1,
                            $item->branch?->name ?? "",
                            $item->id,
                            $item->code,
                            $item->name,
                            BackEndHelper::usd_to_currency($item->purchase_price),   // Current Cost
                            BackEndHelper::usd_to_currency($item->purchase_price),   // New Cost (editable)
                            BackEndHelper::usd_to_currency($item->unit_price),       // Current Sale
                            BackEndHelper::usd_to_currency($item->unit_price)        // New Sale
                        ];
    
                        if ($is_mrp_strike == 1) {
                            $row[] = BackEndHelper::usd_to_currency($item->mrp_price); // Current MRP
                            $row[] = BackEndHelper::usd_to_currency($item->mrp_price); // New MRP (editable)
                        }
    
                        $row[] = $item->discount;
                        $row[] = $item->discount_type;
                        $row[] = $item->product_type == 'physical' ? $item->current_stock : null;
    
                        // Insert row
                        $sheet->fromArray([$row], null, "A{$rowNumber}");
    
                        // ================
                        // APPLY VALIDATIONS
                        // ================
    
                        $col = 1;
                        $BranchID      = $col++;
                        $BranchName    = $col++;
                        $ProductID     = $col++;
                        $ProductCode   = $col++;
                        $ProductName   = $col++;
                        $CurrentCost   = $col++;
                        $NewCost       = $col++;
                        $CurrentSale   = $col++;
                        $NewSale       = $col++;
    
                        $CurrentMRP = $NewMRP = null;
                        if ($is_mrp_strike == 1) {
                            $CurrentMRP = $col++;
                            $NewMRP    = $col++;
                        }
    
                        $Discount      = $col++;
                        $DiscountType  = $col++;
                        $Stock         = $col++;
    
                        // Price validation fields
                        $priceCols = [$NewCost, $NewSale];
                        if ($is_mrp_strike == 1) $priceCols[] = $NewMRP;
    
                        foreach ($priceCols as $colIndex) {
                            $letter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
    
                            $dv = $sheet->getCell("{$letter}{$rowNumber}")->getDataValidation();
                            $dv->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_DECIMAL);
                            $dv->setOperator(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::OPERATOR_GREATERTHANOREQUAL);
                            $dv->setFormula1("0");
                            $dv->setAllowBlank(true);
                            $dv->setShowErrorMessage(true);
                            $dv->setErrorTitle("Invalid Price");
                            $dv->setError("Enter a number ≥ 0");
                        }
    
                        // Discount validation (0–99.99)
                        $discountLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($Discount);
    
                        $dv2 = $sheet->getCell("{$discountLetter}{$rowNumber}")->getDataValidation();
                        $dv2->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_DECIMAL);
                        $dv2->setOperator(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::OPERATOR_BETWEEN);
                        $dv2->setFormula1("0");
                        $dv2->setFormula2("99.99");
                        $dv2->setAllowBlank(true);
                        $dv2->setShowErrorMessage(true);
                        $dv2->setErrorTitle("Invalid Discount");
                        $dv2->setError("Only 0–99.99 allowed.");
    
                        // Discount Type dropdown
                        $typeLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($DiscountType);
    
                        $dv3 = $sheet->getCell("{$typeLetter}{$rowNumber}")->getDataValidation();
                        $dv3->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
                        $dv3->setFormula1('"flat,percent"');
                        $dv3->setAllowBlank(false);
                        $dv3->setShowDropDown(true);
                        $dv3->setErrorTitle("Invalid Type");
                        $dv3->setError("Choose: flat or percent");
    
                        // Stock validation (whole number)
                        $stockLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($Stock);
    
                        $dv4 = $sheet->getCell("{$stockLetter}{$rowNumber}")->getDataValidation();
                        $dv4->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_WHOLE);
                        $dv4->setOperator(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::OPERATOR_GREATERTHANOREQUAL);
                        $dv4->setFormula1("0");
                        $dv4->setAllowBlank(true);
                        $dv4->setErrorTitle("Invalid Stock");
                        $dv4->setError("Stock must be a whole number ≥ 0");
    
                        $rowNumber++;
                    }
                });
    
            // Download file
            $writer = new Xlsx($spreadsheet);
            $fileName = 'sale_price_change.xlsx';
    
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header("Content-Disposition: attachment; filename=\"$fileName\"");
    
            $writer->save("php://output");
            exit;
    
        } catch (\Exception $exception) {
            Toastr::error($exception->getMessage());
            return back();
        }
    }

    // public function sale_price_change_upload(Request $request)
    // {
    //     try {
    //         // 1) Read file
    //         try {
    //             $collections = (new FastExcel)->import($request->file('products_file'));
    //         } catch (\Exception $e) {
    //             Toastr::error('You have uploaded an incorrect format file. Please upload the correct one.');
    //             return back();
    //         }
    
    //         // 2) Max rows check (business setting)
    //         $max_excel_import_rows = (int)(Helpers::get_business_settings('max_excel_import_rows') ?? 1000);
    //         $rowsCount = count($collections);
    //         if ($rowsCount === 0) {
    //             Toastr::error('Excel file is empty.');
    //             return back();
    //         }
    //         if ($rowsCount > $max_excel_import_rows) {
    //             Toastr::error("Max {$max_excel_import_rows} rows allowed. Your file has {$rowsCount} rows.");
    //             return back();
    //         }
    
    //         // 3) MRP flag
    //         $country_code  = Helpers::get_business_settings('country_code') ?? "IN";
    //         $is_mrp_strike = Helpers::get_business_settings('save_discount_show_on_strike_mrp') ?? 0;
    //         $mrpEnabled = ($country_code === 'IN' );
    
    //         // 4) Build list of valid products by code -> id for quick lookup
    //         $validProducts = Product::pluck('id', 'code')->toArray(); // [ 'CODE' => id, ... ]
    
    //         // 5) Required headers
    //         $requiredHeaders = [
    //             'Branch_Id','Branch_Name','Product_Code','Product_Name',
    //             'Current_Cost','New_Cost',
    //             'Current_Sale_Price','New_Sale_Price',
    //             'Discount','Discount_Type','Current_Stock'
    //         ];
    //         if ($mrpEnabled) {
    //             $requiredHeaders[] = 'Current_MRP';
    //             $requiredHeaders[] = 'New_MRP';
    //         }
    
    //         // 6) Check headers exist (based on first row keys)
    //         $firstRow = $collections->first();
    //         if ($firstRow) {
    //             $uploadedHeaders = array_map('trim', array_keys($firstRow));
    //             foreach ($requiredHeaders as $header) {
    //                 if (!in_array($header, $uploadedHeaders)) {
    //                     Toastr::error("Missing column: {$header}");
    //                     return back();
    //                 }
    //             }
    //         } else {
    //             Toastr::error('Unable to read the uploaded file.');
    //             return back();
    //         }
    
    //         // 7) iterate rows and validate
    //         $rowNum = 1;
    //         $invalidRows = [];
    //         $validRows = [];
    //         $dataToUpdate = [];
    
    //         foreach ($collections as $row) {
    //             $rowNum++;
    
    //             // Normalize keys and values (trim string values)
    //             $row = array_map(function($v){ return is_string($v) ? trim($v) : $v; }, $row);
    
    //             $productCode = (string)($row['Product_Code'] ?? '');
    //             $productName = (string)($row['Product_Name'] ?? '');
    
    //             // Parse numeric current values
    //             $currentCost = is_numeric($row['Current_Cost'] ?? null) ? floatval($row['Current_Cost']) : 0.0;
    //             $currentSale = is_numeric($row['Current_Sale_Price'] ?? null) ? floatval($row['Current_Sale_Price']) : 0.0;
    //             $currentMrp  = $mrpEnabled && is_numeric($row['Current_MRP'] ?? null) ? floatval($row['Current_MRP']) : 0.0;
    
    //             // Parse new values (may be empty)
    //             $newCostValRaw = $row['New_Cost'] ?? null;
    //             $newSaleValRaw = $row['New_Sale_Price'] ?? null;
    //             $newMrpValRaw  = $mrpEnabled ? ($row['New_MRP'] ?? null) : null;
    
    //             $hasNewCost = is_numeric($newCostValRaw) && floatval($newCostValRaw) > 0;
    //             $hasNewSale = is_numeric($newSaleValRaw) && floatval($newSaleValRaw) > 0;
    //             $hasNewMrp  = $mrpEnabled && is_numeric($newMrpValRaw) && floatval($newMrpValRaw) > 0;
    
    //             $newCost = $hasNewCost ? floatval($newCostValRaw) : null;
    //             $newSale = $hasNewSale ? floatval($newSaleValRaw) : null;
    //             $newMrp  = $hasNewMrp  ? floatval($newMrpValRaw)  : null;
    
    //             // If nothing to update (no new values) skip row
    //             if (!$hasNewCost && !$hasNewSale && !$hasNewMrp) {
    //                 // skip silently (not invalid)
    //                 continue;
    //             }
    
    //             // Validate product code
    //             if (!isset($validProducts[$productCode])) {
    //                 $invalidRows[] = [
    //                     'Row' => $rowNum,
    //                     'Product_Code' => $productCode,
    //                     'Product_Name' => $productName,
    //                     'Errors' => "Invalid Product_Code '{$productCode}'"
    //                 ];
    //                 continue;
    //             }
    //             $productId = $validProducts[$productCode];
    
    //             // Build validation errors per business rules described:
    //             // Rules summary (applied flexibly because Q1/Q2/Q3 are YES):
    //             //  - If New_Sale and New_Cost both present: New_Sale >= New_Cost
    //             //  - If New_Cost present: New_Cost <= Current_Sale (and <= New_Sale if New_Sale present)
    //             //  - If New_Sale present: New_Sale >= Current_Cost (and >= New_Cost if New_Cost present)
    //             //  - If MRP enabled:
    //             //      * If New_MRP and New_Sale present: New_MRP >= New_Sale
    //             //      * If New_Sale present and Current_MRP > 0: New_Sale <= Current_MRP (cannot exceed current MRP)
    //             //      * If New_MRP present: New_MRP >= Current_Sale
    //             $errors = [];
    
    //             // 1) New Sale vs New Cost
    //             if ($hasNewSale && $hasNewCost && $newSale < $newCost) {
    //                 $errors[] = "New_Sale_Price ({$newSale}) cannot be less than New_Cost ({$newCost}).";
    //             }
    
    //             // 2) New Cost not greater than Current Sale
    //             if ($hasNewCost && !$hasNewSale) {
    //                 if ($currentSale > 0 && $newCost > $currentSale) {
    //                     $errors[] = "New_Cost ({$newCost}) cannot be greater than Current_Sale_Price ({$currentSale}).";
    //                 }
    //                 if ($hasNewSale && $newCost > $newSale) {
    //                     $errors[] = "New_Cost ({$newCost}) cannot be greater than New_Sale_Price ({$newSale}).";
    //                 }
    //             }
    
    //             // 3) New Sale not less than Current Cost
    //             if ($hasNewSale && !$hasNewCost) {
    //                 if ($currentCost > 0 && $newSale < $currentCost) {
    //                     $errors[] = "New_Sale_Price ({$newSale}) cannot be less than Current_Cost ({$currentCost}).";
    //                 }
    //                 if ($hasNewCost && $newSale < $newCost) {
    //                     $errors[] = "New_Sale_Price ({$newSale}) cannot be less than New_Cost ({$newCost}).";
    //                 }
    //             }
    
    //             // 4) MRP rules (if enabled)
    //             if ($mrpEnabled) {
    //                 // If New_MRP and New_Sale present: New_MRP >= New_Sale
    //                 if ($hasNewMrp && $hasNewSale && $newMrp < $newSale) {
    //                     $errors[] = "New_MRP ({$newMrp}) must be >= New_Sale_Price ({$newSale}).";
    //                 }
    //                 // New Sale should not exceed current MRP (if current MRP present)
    //                 if ($hasNewSale && $currentMrp > 0 && $newSale > $currentMrp && !$hasNewMrp) {
    //                     $errors[] = "New_Sale_Price ({$newSale}) cannot be greater than Current_MRP ({$currentMrp}).";
    //                 }
    //                 // New MRP should not be less than current sale
    //                 if ($hasNewMrp && $currentSale > 0 && $newMrp < $currentSale && !$hasNewSale) {
    //                     $errors[] = "New_MRP ({$newMrp}) cannot be less than Current_Sale_Price ({$currentSale}).";
    //                 }
    //             }
    
    //             // If any errors, push invalid
    //             if (!empty($errors)) {
    //                 $invalidRows[] = [
    //                     'Row' => $rowNum,
    //                     'Product_Code' => $productCode,
    //                     'Product_Name' => $productName,
    //                     'Errors' => implode(' | ', $errors)
    //                 ];
    //                 continue;
    //             }
    
    //             // Passed validation -> prepare update row (convert to USD for DB)
    //             $updateRow = [
    //                 'id' => $productId,
    //                 'updated_at' => now()
    //             ];
    
    //             if ($hasNewSale) {
    //                 $updateRow['prev_unit_price'] = BackEndHelper::currency_to_usd($currentSale);
    //                 $updateRow['unit_price'] = BackEndHelper::currency_to_usd($newSale);
    //             }
    
    //             if ($hasNewCost) {
    //                 $updateRow['prev_purchase_price'] = BackEndHelper::currency_to_usd($currentCost);
    //                 $updateRow['purchase_price'] = BackEndHelper::currency_to_usd($newCost);
    //             }
    
    //             if ($mrpEnabled && $hasNewMrp) {
    //                 $updateRow['prev_mrp_price'] = BackEndHelper::currency_to_usd($currentMrp);
    //                 $updateRow['mrp_price'] = BackEndHelper::currency_to_usd($newMrp);
    //             }else if($hasNewSale && !$mrpEnabled){
    //                 $updateRow['prev_mrp_price'] = BackEndHelper::currency_to_usd($currentSale);
    //                 $updateRow['mrp_price'] = BackEndHelper::currency_to_usd($newSale);
    //             }
    
    //             $dataToUpdate[] = $updateRow;
    
    //             $validRows[] = [
    //                 'Row' => $rowNum,
    //                 'Product_Code' => $productCode,
    //                 'Product_Name' => $productName
    //             ];
    //         } // end foreach rows
    
    //         // 8) Save preview JSONs (use timestamp import id)
    //         $importId = (string) time() . '_' . Str::random(6);
    //         Storage::disk('local')->put("import_preview/{$importId}_valid.json", json_encode($validRows, JSON_PRETTY_PRINT));
    //         Storage::disk('local')->put("import_preview/{$importId}_invalid.json", json_encode($invalidRows, JSON_PRETTY_PRINT));
    
    //         // If there are invalid rows, show preview page (do not upsert)
    //         if (!empty($invalidRows)) {
    //             Toastr::error(count($invalidRows) . ' invalid records found. See preview.');
    //             return redirect()->route('admin.product.sale-price-change-upload', ['import_id' => $importId]);
    //         }
    
    //         // 9) Upsert valid records (if any)
    //         // 9) Upsert valid records (if any)
    //         if (!empty($dataToUpdate)) {
            
    //             // 1) Collect all columns used in update rows
    //             $allColumns = ['id', 'updated_at'];
    //             foreach ($dataToUpdate as $row) {
    //                 foreach ($row as $col => $value) {
    //                     if (!in_array($col, $allColumns)) {
    //                         $allColumns[] = $col;
    //                     }
    //                 }
    //             }
            
    //             // 2) Load existing product rows to fill missing fields
    //             $productIds = array_column($dataToUpdate, 'id');
    //             $existingProducts = Product::whereIn('id', $productIds)->get()->keyBy('id');
            
    //             // 3) Normalize every row to have all columns
    //             foreach ($dataToUpdate as &$row) {
    //                 $pid = $row['id'];
    //                 $existing = $existingProducts[$pid];
            
    //                 foreach ($allColumns as $col) {
    //                     if (!array_key_exists($col, $row)) {
    //                         // fill missing key with existing DB value
    //                         $row[$col] = $existing->$col ?? null;
    //                     }
    //                 }
    //             }
    //             unset($row);
            
    //             // 4) Remove "id" from update columns
    //             $updateColumns = array_diff($allColumns, ['id']);
            
    //             // 5) Upsert safely
    //             DB::table('products')->upsert(
    //                 $dataToUpdate,
    //                 ['id'],
    //                 $updateColumns
    //             );
    //         }
    
    //         Toastr::success(count($dataToUpdate) . ' product prices updated successfully.');
    //         // Redirect to preview (valid/invalid JSON available)
    //         return redirect()->route('admin.product.sale-price-change-upload', ['import_id' => $importId]);
    
    //     } catch (\Exception $ex) {
    //         Log::error('sale_price_change_upload error: ' . $ex->getMessage(), ['trace' => $ex->getTraceAsString()]);
    //         Toastr::error('Unexpected error: ' . $ex->getMessage());
    //         return back();
    //     }
    // }
    
    public function sale_price_change_upload(Request $request)
    {
        try {
    
            /* -------------------------
                1) Load Excel
            ------------------------- */
            try {
                $collections = (new FastExcel)->import($request->file('products_file'));
            } catch (\Exception $e) {
                Toastr::error('Invalid file format.');
                return back();
            }
    
            if ($collections->count() == 0) {
                Toastr::error('Excel is empty.');
                return back();
            }
    
            $maxRows = Helpers::get_business_settings('max_excel_import_rows') ?? 1000;
            if ($collections->count() > $maxRows) {
                Toastr::error("Maximum {$maxRows} rows allowed");
                return back();
            }
    
            /* -------------------------
                2) MRP Enabled?
            ------------------------- */
            $mrpEnabled = (Helpers::get_business_settings('country_code') ?? 'IN') === 'IN';
    
            /* -------------------------
                3) Required Columns
            ------------------------- */
            $required = [
                'Branch_Id','Id','Product_Code','Product_Name',
                'Current_Cost','New_Cost',
                'Current_Sale_Price','New_Sale_Price',
                'Discount','Discount_Type','Current_Stock'
            ];
    
            if ($mrpEnabled) {
                $required[] = 'Current_MRP';
                $required[] = 'New_MRP';
            }
    
            $uploaded = array_map('trim', array_keys($collections->first()));
            foreach ($required as $col) {
                if (!in_array($col, $uploaded)) {
                    Toastr::error("Missing column: $col");
                    return back();
                }
            }
    
            /* -------------------------
                4) Load products (one table)
            ------------------------- */
            $allProducts = Product::select(
                'id','code','branch_id',
                'purchase_price','unit_price','mrp_price',
                'prev_purchase_price','prev_unit_price','prev_mrp_price'
            )->get()->keyBy('id');
    
            /* -------------------------
                5) Iteration
            ------------------------- */
            $invalid = [];
            $valid = [];
            $updates = [];
            $rowNum = 1;
    
            foreach ($collections as $row) {
    
                $rowNum++;
                $row = array_map(fn($v)=>is_string($v)?trim($v):$v, $row);
    
                $excelBranch   = (int)$row['Branch_Id'];
                $excelId       = (int)$row['Id'];
                $excelCode     = (string)$row['Product_Code'];
                $excelName     = (string)$row['Product_Name'];
    
                /* --- A) Check Product ID --- */
                if (!isset($allProducts[$excelId])) {
                    $invalid[] = ["Row"=>$rowNum,"Product_Code" => $excelCode,"Product_Name" => $excelName, "Error"=>"Product ID not found"];
                    continue;
                }
    
                $product = $allProducts[$excelId];
    
                /* --- B) Check Product Code Match --- */
                if ($product->code !== $excelCode) {
                    $invalid[] = ["Row"=>$rowNum,"Product_Code" => $excelCode,"Product_Name" => $excelName, "Error"=>"Product Code mismatch"];
                    continue;
                }
    
                /* --- C) Check Branch Match --- */
                if ((int)$product->branch_id !== $excelBranch) {
                    $invalid[] = ["Row"=>$rowNum,"Product_Code" => $excelCode,"Product_Name" => $excelName,  "Error"=>"Branch_Id mismatch"];
                    continue;
                }
    
                /* --- D) Parse Current DB Prices --- */
                $currentCost = floatval($product->purchase_price);
                $currentSale = floatval($product->unit_price);
                $currentMrp  = floatval($product->mrp_price);
    
                /* --- E) Parse New Values --- */
                $newCost = is_numeric($row['New_Cost']) ? floatval($row['New_Cost']) : null;
                $newSale = is_numeric($row['New_Sale_Price']) ? floatval($row['New_Sale_Price']) : null;
                $newMrp  = ($mrpEnabled && is_numeric($row['New_MRP'])) ? floatval($row['New_MRP']) : null;
    
                $hasCost = $newCost && $newCost > 0;
                $hasSale = $newSale && $newSale > 0;
                $hasMrp  = $mrpEnabled && $newMrp && $newMrp > 0;
    
                if (!$hasCost && !$hasSale && !$hasMrp) {
                    continue;
                }
    
                /* --- F) Business Validation --- */
                $errors = [];
    
                if ($hasSale && $hasCost && $newSale < $newCost) {
                    $errors[] = "Sale < Cost";
                }
                if ($hasCost && $newCost > $currentSale) {
                    $errors[] = "Cost > Current Sale";
                }
                if ($hasSale && $newSale < $currentCost) {
                    $errors[] = "Sale < Current Cost";
                }
    
                if ($mrpEnabled) {
                    if ($hasMrp && $newMrp < $newSale) {
                        $errors[] = "MRP < Sale";
                    }
                    if ($hasSale && $newSale > $currentMrp && !$hasMrp) {
                        $errors[] = "Sale > Current MRP";
                    }
                }
    
                if ($errors) {
                    $invalid[] = [
                        "Row"=>$rowNum,
                        "Product_Code" => $excelCode,
                        "Product_Name" => $excelName,
                        "Error"=>implode(" | ",$errors)
                    ];
                    continue;
                }
    
                /* --- G) Build update row (Your table columns) --- */
                $update = [
                    'id' => $excelId,
                    'updated_at' => now(),
    
                    // Track previous prices
                    'prev_purchase_price' => $currentCost,
                    'prev_unit_price'     => $currentSale,
                    'prev_mrp_price'      => $currentMrp,
                ];
    
                if ($hasCost) $update['purchase_price'] = $newCost;
                if ($hasSale) $update['unit_price'] = $newSale;
    
                if ($mrpEnabled && $hasMrp) {
                    $update['mrp_price'] = $newMrp;
                } elseif ($hasSale && !$mrpEnabled) {
                    $update['mrp_price'] = $newSale;
                }
    
                $updates[] = $update;
    
                $valid[] = ["Row"=>$rowNum,"Id"=>$excelId,"Product_Code" => $excelCode,'Product_Name' => $excelName];
            }
    
            /* -------------------------
                6) Save JSON for Preview
            ------------------------- */
            $importId = time().'_'.Str::random(6);
            Storage::put("import_preview/{$importId}_valid.json", json_encode($valid, JSON_PRETTY_PRINT));
            Storage::put("import_preview/{$importId}_invalid.json", json_encode($invalid, JSON_PRETTY_PRINT));
    
            if (!empty($invalid)) {
                Toastr::error(count($invalid)." invalid rows.");
                return redirect()->route('admin.product.sale-price-change-upload',['import_id'=>$importId]);
            }
    
            /* -------------------------
                7) Update products table
            ------------------------- */
            if (!empty($updates)) {
                DB::table('products')->upsert(
                    $updates,
                    ['id'],
                    [
                        'purchase_price','unit_price','mrp_price',
                        'prev_purchase_price','prev_unit_price','prev_mrp_price',
                        'updated_at'
                    ]
                );
            }
    
            Toastr::success(count($updates)." products updated.");
            return redirect()->route('admin.product.sale-price-change-upload',['import_id'=>$importId]);
    
        } catch (\Exception $e) {
            Log::error($e);
            Toastr::error("Unexpected error.");
            return back();
        }
    }







        //name description change 
    public function name_description_change_index()
    {
       
        try{
        return view('admin-views.product.name-description-change-import');
        }catch (\Exception $exception) {
            Toastr::error($exception->getMessage());
            return back();
        }
    }
    
    
    public function name_description_change_export_excel(Request $request, $type)
    {
        try {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
    
            // ============================
            // 1. HEADER ROW
            // ============================
            $headers = ['Product Code*', 'Product Name*', 'New Product Name*', 'New Product Description'];
            $sheet->fromArray([$headers], null, 'A1');
    
            // ============================
            // 2. HEADER STYLE
            // ============================
            $headerStyle = [
                'font' => [
                    'bold' => true,
                    'color' => ['argb' => 'FFFFFFFF'], // white font
                    'size' => 12
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => [
                        'argb' => 'FF4A86E8'  // Blue color
                    ]
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['argb' => 'FF000000'],
                    ]
                ]
            ];
    
            // Apply style to A1:D1
            $sheet->getStyle('A1:D1')->applyFromArray($headerStyle);
    
            // ============================
            // 3. SPECIAL BOLD FOR NEW NAME + DESCRIPTION
            // ============================
            $sheet->getStyle('C1')->getFont()->setBold(true);
            $sheet->getStyle('D1')->getFont()->setBold(true);
    
            // ============================
            // 4. COLUMN WIDTH AUTO SIZE
            // ============================
            foreach (range('A', 'D') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
    
            // ============================
            // 5. DOWNLOAD EXCEL
            // ============================
            $writer = new Xlsx($spreadsheet);
            $fileName = 'Name_Description_Change.xlsx';
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header("Content-Disposition: attachment; filename=\"$fileName\"");
            $writer->save("php://output");
            exit;
    
        } catch (\Exception $exception) {
            \Toastr::error('Failed to generate Excel template: ' . $exception->getMessage());
            return back();
        }
    }

    
    public function name_description_change_upload(Request $request)
    {
        try {
            $collections = (new FastExcel)->import($request->file('products_file'));
        } catch (\Exception $exception) {
            Toastr::error('Please select the Excel file.');
            return back();
        }
        
        $branch_id = session()->get('admin_branch_id') ?? 1;
        
        // 2) Max rows check (business setting)
        $max_excel_import_rows = (int)(Helpers::get_business_settings('max_excel_import_rows') ?? 1000);
        $rowsCount = count($collections);
        if ($rowsCount === 0) {
            Toastr::error('Excel file is empty.');
            return back();
        }
        if ($rowsCount > $max_excel_import_rows) {
            Toastr::error("Max {$max_excel_import_rows} rows allowed. Your file has {$rowsCount} rows.");
            return back();
        }
    
        try {
            $validProducts = Product::when($branch_id !== 'all', function ($q) use ($branch_id) {
                    return $q->where('branch_id', $branch_id);
                })
                ->pluck('name', 'code')   // value = name, key = code
                ->toArray();
            $validRows = [];
            $invalidRows = [];
    
            $requiredHeaders = ['Product Code*', 'Product Name*', 'New Product Name*', 'New Product Description'];
            $firstRow = $collections->first();
    
            // Header validation
            if (!$firstRow) {
                Toastr::error('The uploaded file is empty or improperly formatted.');
                return back();
            }
            
            
    
            $uploadedHeaders = array_keys($firstRow);
            foreach ($requiredHeaders as $header) {
                if (!in_array($header, $uploadedHeaders)) {
                    Toastr::error("Missing column: $header");
                    return back();
                }
            }
    
            $rowNum = 1;
            foreach ($collections as $collection) {
                $rowNum++;
                $productCode = trim($collection['Product Code*'] ?? '');
                $productName = trim($collection['Product Name*'] ?? '');
                $newProductName = trim($collection['New Product Name*'] ?? '');
                $newProductDesc = trim($collection['New Product Description'] ?? '');
    
                // $errorMessage = null;
    
                // if ($productCode == '') {
                //     $errorMessage = "Please enter the Product Code.";
                // } elseif (!preg_match('/^[0-9]{1,15}$/', $productCode)) {
                //     $errorMessage = "Invalid Product Code format (must be up to 15 digits, no special chars).";
                // } elseif (!isset($validProducts[$productCode])) {
                //     $errorMessage = "Invalid Product Code. Please enter a valid Product Code from existing data.";
                // }
    
                // elseif ($productName == '') {
                //     $errorMessage = "Please enter the Product Name.";
                // } elseif (!preg_match('/^[A-Za-z0-9\s]{1,100}$/', $productName)) {
                //     $errorMessage = "Product Name must be alphanumeric and up to 100 characters.";
                // } elseif (strcasecmp($validProducts[$productCode], $productName) != 0) {
                //     $errorMessage = "Please enter the correct Product Name.";
                // }
    
                // elseif ($newProductName == '') {
                //     $errorMessage = "Please enter the new product name.";
                // } elseif (!preg_match('/^[A-Za-z0-9\s]{1,100}$/', $newProductName)) {
                //     $errorMessage = "New Product Name must be alphanumeric and up to 100 characters.";
                // }
    
                // elseif ($newProductDesc && strlen($newProductDesc) > 5000) {
                //     $errorMessage = "New Product Description cannot exceed 5000 characters.";
                // }
    
                // elseif (Product::where('name', $newProductName)
                //     ->where('code', '!=', $productCode)
                //     ->when($branch_id !== 'all', fn($q) => $q->where('branch_id', $branch_id))
                //     ->exists()) {
                //     $errorMessage = "New Product Name '$newProductName' already exists for another product.";
                // }
                
                $errors = [];

                // ---- Product Code checks ----
                if ($productCode === '') {
                    $errors[] = "Please enter the Product Code.";
                } else {
                    if (!preg_match('/^.{1,15}$/', $productCode)) {
                        $errors[] = "Invalid Product Code format (must be up to 15 digits).";
                    }
                    // check existence in validProducts
                    if (!isset($validProducts[$productCode])) {
                        $errors[] = "Invalid Product Code. Please enter a valid Product Code from existing data.";
                    }
                }
            
                // ---- Product Name checks ----
                if ($productName === '') {
                    $errors[] = "Please enter the Product Name.";
                } else {
                    if (!preg_match('/^[A-Za-z0-9\s]{1,100}$/', $productName)) {
                        $errors[] = "Product Name must be alphanumeric and up to 100 characters.";
                    }
            
                    // Only attempt to compare to existing product name if productCode is present and exists in validProducts
                    if ($productCode !== '' && isset($validProducts[$productCode])) {
                        if (strcasecmp($validProducts[$productCode], $productName) != 0) {
                            $errors[] = "Please enter the correct Product Name.";
                        }
                    } else {
                        // add hint if we couldn't verify because of product code problems
                        if ($productCode === '' || !isset($validProducts[$productCode])) {
                            $errors[] = "Cannot verify Product Name because Product Code is missing or invalid.";
                        }
                    }
                }
            
                // ---- New Product Name checks ----
                if ($newProductName === '') {
                    $errors[] = "Please enter the new product name.";
                } else {
                    if (!preg_match('/^[A-Za-z0-9\s]{1,100}$/', $newProductName)) {
                        $errors[] = "New Product Name must be alphanumeric and up to 100 characters.";
                    } else {
                        // Duplicate New Product Name check (only run if new name passes basic format)
                        $duplicateQuery = Product::where('name', $newProductName)
                            ->where('code', '!=', $productCode);
            
                        if ($branch_id !== 'all') {
                            $duplicateQuery->where('branch_id', $branch_id);
                        }
            
                        if ($duplicateQuery->exists()) {
                            $errors[] = "New Product Name '$newProductName' already exists for another product.";
                        }
                    }
                }
            
                // ---- New Product Description checks ----
                if ($newProductDesc && strlen($newProductDesc) > 5000) {
                    $errors[] = "New Product Description cannot exceed 5000 characters.";
                }
    
                if ($errors) {
                    $invalidRows[] = [
                        'error' => implode(' | ', $errors),
                        'code' => $productCode,
                        'product_name' => $productName,
                        'new_name' => $newProductName,
                        'new_desc' => $newProductDesc,
                    ];
                    continue;
                }
    
                $validRows[] = [
                    'code' => $productCode,
                    'product_name' => $productName,
                    'new_name' => $newProductName,
                    'new_desc' => $newProductDesc,
                ];
            }
    
            // Store valid rows in session for confirmation step
            session(['valid_name_desc_updates' => $validRows]);
    
            // Return to view with both tables
            return view('admin-views.product.name-description-change-import', [
                'validRows' => $validRows,
                'invalidRows' => $invalidRows,
                'showConfirmButton' => !empty($validRows)
            ]);
    
        } catch (\Exception $exception) {
            Toastr::error('An unexpected error occurred: ' . $exception->getMessage());
            return back();
        }
    }

    
    public function name_description_change_confirm_update()
    {
        $validRows = session('valid_name_desc_updates', []);
    
        if (empty($validRows)) {
            Toastr::warning('No valid data found to update.');
            return back();
        }
    
        try {
            foreach ($validRows as $item) {
                Product::where('code', $item['code'])->update([
                    'name' => $item['new_name'],
                    'details' => $item['new_desc'],
                    'updated_at' => now(),
                ]);
            }
    
            session()->forget('valid_name_desc_updates');
            
            $ipAddress = request()->ip();
            
            // Log after update
            $afterUpdateLog = [
                'timestamp' => Carbon::now()->toDateTimeString(),
                'action' => 'Excel Update',
                'admin_id' => auth('admin')->id(),
                'ip_address' => $ipAddress,
                'email'      => optional(Admin::find(auth('admin')->id()))->email ?? 'guest',
                'product_data' => $validRows->toArray(),
            ];
            
            Storage::append($logFile, json_encode($afterUpdateLog, JSON_PRETTY_PRINT) . "\n\n");
            
            Toastr::success(count($validRows) . ' product(s) updated successfully.');
            return redirect()->route('admin.product.name-description-change-upload');    
        } catch (\Exception $e) {
            Toastr::error('Error updating products: ' . $e->getMessage());
            return redirect()->route('admin.product.name-description-change-upload');   
        }
    }




    
    
    //attributes price change
    public function attributes_price_change_index()
    {
        try{
        //$branch_id=Session::get('admin_branch_id')??1;
        return view('admin-views.product.attributes-price-change-import');
        }catch (\Exception $exception) {
            Toastr::error('');
            return back();
        }
    }
    
    
    
    public function attributes_price_change_export_excel(Request $request, $type){
        try{
            $branch_id=session()->get('admin_branch_id')??1;
           try{
               $products = Product::with(['attributes'])->when($type == 'in_house', function ($q) {
                    $q->where('added_by', 'admin');
                })->when($type != 'in_house', function ($q) use ($request) {
                    $q->where('added_by', 'seller')
                      ->where('request_status', $request->status);
                })
                ->when($branch_id != 'all', function ($q) use ($branch_id) {
                    $q->where('branch_id', $branch_id);
                })
                ->whereNotNull('variation') // Check if variation is not null
                ->where('variation', '!=', '[]') // Check if variation is not an empty array
                ->whereNotNull('choice_options') // Check if choice_options is not null
                ->where('choice_options', '!=', '[]') // Check if choice_options is not an empty array
                ->whereNotNull('attributes') // Check if attributes is not null
                ->where('attributes', '!=', '[]') // Check if attributes is not an empty array
                ->latest()
                ->get();
                
              
            $output = [];
            
    
            foreach ($products as $product) {
                // Decode the JSON fields
                $variation = json_decode($product->variation, true);
                $attributes = json_decode($product->attributes, true); // Ensure attributes are decoded
        
                // Ensure that variation is an array
                if (is_array($variation)) {
                    // Prepare a list for the attribute names
                    $attributeNames = [];
        
                    // Retrieve attribute names based on the IDs in the attributes array
                    if (is_array($attributes)) {
                        foreach ($attributes as $attributeId) {
                            // Assuming you have an attribute model that can fetch by ID
                            $attribute = Attribute::find($attributeId); // Change this if your lookup is different
                            if ($attribute) {
                                $attributeNames[] = $attribute->name; // Collect attribute names
                            }
                        }
                    }
        
                    // Create a comma-separated string from the attribute names
                    $attributesString = implode(', ', $attributeNames);
        
                    // Iterate over each variation
                    foreach ($variation as $item) {
                        // Prepare the output for each variation line
                        $output[] = [
                            $product->branch->name??'',
                            $product->code,
                            $product->name,
                            $attributesString,  // Comma-separated attribute names
                            $item['type'],     
                            $item['sku'],   
                            $item['qty'],              // Quantity
                            BackEndHelper::usd_to_currency($item['price']),            // Price
                        ];
                    }
                }
            }
    
    
            // Create a new spreadsheet and set the company name and generated date
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
    
            // Set the company name and generated date
            $companyName = Helpers::get_business_settings('company_name');
            $generatedDate = now()->toFormattedDateString();
    
            // Write company name and generated date
            // $sheet->setCellValue('A1', 'Company Name: ' . $companyName);
            // $sheet->setCellValue('A2', 'Generated On: ' . $generatedDate);
    
            // // Merge and style the cells for company name and date
            // $sheet->mergeCells('A1:D1'); 
            // $sheet->mergeCells('A2:D2');
            // $sheet->getStyle('A1')->getFont()->setBold(true);
            // $sheet->getStyle('A2')->getFont()->setBold(true);
            // $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            // $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            
    
            // Prepare the headers
            $headers = [
                'Branch_Name*',
                'Product_Code*', 'Product_Name*','Attribute_Name*', 'Attribute_Value*', 'SKU*', 'Quantity*', 'Attribute_Price*'
            ];
    
            // Add headers to the sheet
            $column = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($column . '1', $header);
                $sheet->getStyle($column . '1')->getFont()->setBold(true);
                $sheet->getStyle($column . '1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                $sheet->getStyle($column . '1')->getFill()->getStartColor()->setARGB('ffea99'); 
                $column++;
            }
    
            // Add data to the sheet
            $row = 2; // Start from row 5
            foreach ($output as $item) {
                $column = 'A';
                foreach ($item as $value) {
                    $sheet->setCellValue($column . $row, $value);
                    $column++;
                }
                $row++;
            }
            
            
            for ($i = 2; $i < $row; $i++) {
                // Quantity validation (only numbers up to 13 digits)
                $this->applyValidation($sheet, 'G' . $i);
                // Price validation (only numbers up to 13 digits)
                $this->applyValidation($sheet, 'H' . $i);
            }
            
            
    
            // Set the header for the download
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $fileName = 'attributes_price_change_excel.xlsx';
    
            // Return the file as a download response
            $response = new \Symfony\Component\HttpFoundation\StreamedResponse(function() use ($writer) {
                $writer->save('php://output');
            });
    
            $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $response->headers->set('Content-Disposition', 'attachment;filename="' . $fileName . '"');
            $response->headers->set('Cache-Control', 'max-age=0');
    
            return $response;
           } catch(\Exception $ex){
               return $ex->getMessage();
           }

        return (new FastExcel($data))->download('sale_price_change_catelogue.xlsx');
        }catch (\Exception $exception) {
            Toastr::error('Something Went Wrong...');
            return back();
        }
    }
    
    
    public function applyValidation($sheet, $cellCoordinate) {
        // // Create a new validation rule
        // $validation = $sheet->getCell($cellCoordinate)->getDataValidation();
        // $validation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_WHOLE);
        // $validation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_STOP);
        // $validation->setAllowBlank(false);
        // $validation->setShowInputMessage(true);
        // $validation->setShowErrorMessage(true);
        // $validation->setErrorTitle('Invalid input');
        // $validation->setError('Only positive numbers up to 13 digits are allowed.');
        // $validation->setFormula1(0); // Minimum value (no negative values allowed)
        // $validation->setFormula2(9999999999999); // Maximum value (13 digits)
        
        // Create a new validation rule
        $validation = $sheet->getCell($cellCoordinate)->getDataValidation();
        $validation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_DECIMAL); // Allow decimal numbers
        $validation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_STOP); // Stop on invalid input
        $validation->setAllowBlank(false); // Do not allow blank values
        $validation->setShowInputMessage(true);
        $validation->setShowErrorMessage(true);
        $validation->setErrorTitle('Invalid input');
        $validation->setError('Only positive decimal numbers up to 6 digits are allowed.');
        $validation->setPromptTitle('Number Input');
        $validation->setPrompt('Please enter a positive decimal number up to 6 digits.');
    
        // Minimum and maximum formulas for validation
        // $validation->setFormula1(0.00000000001); 
        // $validation->setFormula2(9999999999999); 
        $validation->setFormula1(0.0000001); // greater than 0
        $validation->setFormula2(999999);
    }
    
    
    
    // public function attributes_price_change_upload(Request $request)
    // {
    //     try {
    //         // Importing data from the uploaded file
    //         $collections = (new FastExcel)->import($request->file('attributes_price_change'));
    //     } catch (\Exception $exception) {
    //         Toastr::error('You have uploaded a wrong format file, please upload the right file.');
    //         return back();
    //     }
        
    //     try {
    //         $col_key = [//'Branch_Name*', 
    //         'Product_Code*', 'Product_Name*', 'Attribute_Name*', 'Attribute_Value*', 'SKU*', 'Quantity*', 'Attribute_Price*'];
    //         $skip = ['Branch_Name*'];
    //         $product_data = [];  // To store modified product data
    
    //         // Grouping collections by Product_Code and Branch_Name
    //         $grouped_data = collect($collections)->groupBy(function ($item) {
    //             return $item['Product_Code*'] . '-' . $item['Branch_Name*'];
    //              //return $item['Product_Code*']; //. '-' . $item['Branch_Name*'];
    //         });
    //         $update_count = 0;
    //         foreach ($grouped_data as $group_key => $items) {
    //             $first_item = $items->first();
    
    //             // Check if the branch exists
    //             if (Branch::where('name', $first_item['Branch_Name*'])->count() == 0) {
    //                 Toastr::error('Please upload the correct Branch Name.');
    //                 return back();
    //             }
    
    //             // Check if the product exists for the branch
    //             $product = Product::where('added_by', 'admin')->where('code', $first_item['Product_Code*'])
    //                 ->whereHas('branch', function ($query) use ($first_item) {
    //                     $query->where('name', $first_item['Branch_Name*']);
    //                 })
    //                 ->first();
    
    //             if (!$product) {
    //                 Toastr::error('Please upload the correct Product Code.');
    //                 return back();
    //             }
    
    //             // Process each SKU for the product
    //             $variations = json_decode($product->variation, true);
    //             $updated_variations = [];
    
    //             $temp_variations = [];

    //             // Populate the temporary array with existing variations
    //             foreach ($variations as $item) {
    //                 $temp_variations[$item['sku']] = $item; // Use SKU as the key for quick access
    //             }
                
    //             // Step 2: Update existing SKUs and collect updated variations
    //             foreach ($items as $key => $collection) {
    //                 if(isset($collection['Attribute_Price*']) && !empty($collection['Attribute_Price*']) && $collection['Attribute_Price*']!=0){
    //                     if (!is_numeric($collection['Attribute_Price*']) || $collection['Attribute_Price*'] < 0 || strlen((string)(int)$collection['Attribute_Price*']) > 13) {
    //                         Toastr::error(translate('Invalid Attribute Price at Row ' . ($key + 1) . ' for Product Code ' . $product->code . ' of ' . $collection['Attribute_Value*'] . '. Price should be a positive number with a maximum of 13 digits.'));
    //                         return back();
    //                     }
                        
    //                     if (!is_numeric($collection['Quantity*']) || $collection['Quantity*'] < 0 || strlen((string)(int)$collection['Quantity*']) > 13) {
    //                         Toastr::error(translate('Invalid Quantity at Row ' . ($key + 1) . ' for Product Code ' . $product->code . ' of ' . $collection['Attribute_Value*'] . '. Quantity should be a positive number with a maximum of 13 digits.'));
    //                         return back();
    //                     }
    //                     if (isset($temp_variations[$collection['SKU*']]) && 
    //                         $temp_variations[$collection['SKU*']]['type'] == $collection['Attribute_Value*']) {
                            
    //                         // Update the price and quantity for the matching SKU and type
    //                         $temp_variations[$collection['SKU*']]['price'] = BackEndHelper::currency_to_usd($collection['Attribute_Price*']);
    //                         $temp_variations[$collection['SKU*']]['qty'] = $collection['Quantity*'];
    //                         $update_count++;
    //                     } 
    //                 }else{
    //                      Toastr::error(translate('Attribute Price Required or should not be zero value at Row ' . ($key + 1) . ' for Product Code ' . $product->code . ' of ' . $collection['Attribute_Value*'] . '...!'));
    //                     return back();
    //                 }
                    
    //             }
                
    //             // Step 3: Convert the associative array back to a regular indexed array
    //             $updated_variations = array_values($temp_variations);
    //             $overall_quantity = array_sum(array_column($temp_variations, 'qty'));
    //             $product->current_stock = $overall_quantity;
    //             // Step 4: Save the updated variations back to the product
    //             $product->variation = json_encode($updated_variations);
    //             $product->save();
    //         }
    
    //         Toastr::success($update_count.' Prices updated successfully!');
    //         return back();
    //     } catch (\Exception $exception) {
    //         Toastr::error($exception->getMessage());
    //         return back();
    //     }
    // }
    
    public function attributes_price_change_upload(Request $request)
    {
        try {
            try {
                $collections = (new FastExcel)->import($request->file('attributes_price_change'));
            } catch (\Exception $exception) {
                Toastr::error('You have uploaded a wrong format file, please upload the right file.');
                return back();
            }
    
            // -------------------------------
            // VALID + INVALID DATA STORAGE
            // -------------------------------
            $invalidRows = [];
            $validRows = [];
    
            // Required Excel columns
            $requiredHeaders = [
                'Product_Code*', 'Product_Name*', 'Branch_Name*',
                'Attribute_Name*', 'Attribute_Value*', 'SKU*',
                'Quantity*', 'Attribute_Price*'
            ];
    
            // Validate file headers
            $firstRow = $collections->first();
            if ($firstRow) {
                $uploadedHeaders = array_keys($firstRow);
                foreach ($requiredHeaders as $header) {
                    if (!in_array($header, $uploadedHeaders)) {
                        Toastr::error("Missing column: $header");
                        return back();
                    }
                }
            }
    
            // Group by Product + Branch
            $grouped = collect($collections)->groupBy(function ($item) {
                return $item['Product_Code*'] . '-' . $item['Branch_Name*'];
            });
    
            $updateCount = 0;
            $rowNum = 1;
    
            foreach ($grouped as $groupKey => $items) {
    
                $first = $items->first();
                $productCode = $first['Product_Code*'];
                $branchName  = $first['Branch_Name*'];
    
                // Validate branch
                $branch = Branch::where('name', $branchName)->first();
                if (!$branch) {
                    // $invalidRows[] = [
                    //     'Row' => $rowNum,
                    //     'Product_Code' => $productCode,
                    //     'Product_Name' => $first['Product_Name*'],
                    //     'Errors' => "Invalid Branch Name '$branchName'"
                    // ];
                    $invalidRows[] = [
                        'Row'           => $rowNum,
                        'Product_Code'  => $productCode,
                        'Product_Name'  => $first['Product_Name*'],
                        'Branch_Name'   => $branchName,
                        'Attribute_Name'=> $first['Attribute_Name*'] ?? null,
                        'Attribute_Value'=> $first['Attribute_Value*'] ?? null,
                        'SKU'           => $first['SKU*'] ?? null,
                        'Price' => $first['Attribute_Price*'] ?? null,
                        'Qty' => $first['Quantity*'] ?? null,
                        'Errors'        => "Invalid Branch Name '$branchName'",
                    ];
                    continue;
                }
    
                // Validate product
                $product = Product::where('added_by', 'admin')
                    ->where('code', $productCode)
                    ->where('branch_id', $branch->id)
                    ->first();
    
                if (!$product) {
                    // $invalidRows[] = [
                    //     'Row' => $rowNum,
                    //     'Product_Code' => $productCode,
                    //     'Product_Name' => $first['Product_Name*'],
                    //     'Errors' => "Product not found for branch '$branchName'"
                    // ];
                    $invalidRows[] = [
                        'Row'           => $rowNum,
                        'Product_Code'  => $productCode,
                        'Product_Name'  => $first['Product_Name*'],
                        'Branch_Name'   => $branchName,
                        'Attribute_Name'=> $first['Attribute_Name*'] ?? null,
                        'Attribute_Value'=> $first['Attribute_Value*'] ?? null,
                        'SKU'           => $first['SKU*'] ?? null,
                        'Price' => $first['Attribute_Price*'] ?? null,
                        'Qty' => $first['Quantity*'] ?? null,
                        'Errors'        => "Product not found for branch '$branchName'",
                    ];
                    continue;
                }
    
                // Collect existing variations
                $variations = json_decode($product->variation, true);
                if (!is_array($variations)) $variations = [];
    
                // Index variations by SKU
                $temp = [];
                foreach ($variations as $v) {
                    $temp[$v['sku']] = $v;
                }
    
                // Process each row inside same product group
                foreach ($items as $index => $row) {
    
                    $rowNumber = $rowNum + $index;
    
                    $sku   = trim($row['SKU*']);
                    $name = trim($row['Attribute_Value*']);
                    $value = trim($row['Attribute_Value*']);
                    $price = $row['Attribute_Price*'];
                    $qty   = $row['Quantity*'];
    
                    $errorList = [];
    
                    // Validate price
                    if (!is_numeric($price) || $price <= 0) {
                        $errorList[] = "Invalid Attribute Price";
                    }
                    
                    // 6-digit price validation
                    if ($price > 999999) {
                        $errorList[] = "Attribute Price cannot exceed 6 digits (max 999999)";
                    }
                    
                    // EXTRA VALIDATION: Attribute Price must not exceed Sale Price or MRP
                    $productMRP        = $product->mrp_price ?? 0;        // Actual MRP
                    $productSalePrice  = $product->unit_price ?? 0;       // Selling Price
                    $productCostPrice  = $product->purchase_price ?? 0;       // Cost Price


                    
                    // if ($price > $productSalePrice) {
                    //     $errorList[] = "Attribute Price cannot be greater than Sale Price";
                    // }
                    $country_code = Helpers::get_business_settings('country_code');
                    if($country_code == 'IN'){
                        if ($price > $productMRP) {
                            $errorList[] = "Attribute Price cannot be greater than MRP";
                        }                        
                    }
                    
                    $mrpHasDecimal = (floor($productMRP) != $productMRP);
                    $priceHasDecimal = (floor($price) != $price);
                    
                    if (!$mrpHasDecimal && $priceHasDecimal) {
                        $errorList[] = "Attribute Price cannot contain decimals because Product MRP is a whole number";
                    }
                    
                    if ($price < $productCostPrice) {
                        $errorList[] = "Attribute Price cannot be less than Cost Price";
                    }
    
                    // Validate qty
                    if (!is_numeric($qty) || $qty < 0) {
                        $errorList[] = "Invalid Quantity";
                    }else {
                        // Quantity must be whole number (no decimals)
                        if (floor($qty) != $qty) {
                            $errorList[] = "Quantity must be a whole number (no decimals)";
                        }
                    }
    
                    // Validate existing SKU
                    if (!isset($temp[$sku])) {
                        $errorList[] = "SKU '$sku' not found in product variations";
                    } else {
                        // Validate attribute value matches variation type
                        if ($temp[$sku]['type'] != $value) {
                            $errorList[] = "Attribute value mismatch for SKU '$sku'";
                        }
                    }
    
                    // Add error row if any
                    if (!empty($errorList)) {
                        // $invalidRows[] = [
                        //     'Row' => $rowNumber,
                        //     'Product_Code' => $productCode,
                        //     'Product_Name' => $row['Product_Name*'],
                        //     'Errors' => implode(" | ", $errorList)
                        // ];
                        $invalidRows[] = [
                            'Row'            => $rowNumber,
                            'Product_Code'   => $productCode,
                            'Product_Name'   => $row['Product_Name*'],
                            'Branch_Name'    => $branchName,
                            'Attribute_Name' => $row['Attribute_Name*'] ?? null,
                            'Attribute_Value'=> $row['Attribute_Value*'],
                            'SKU'            => $sku,
                            'Attribute_Price' => $row['Attribute_Price*'] ?? null,
                            'Price' => $row['Attribute_Price*'] ?? null,
                            'Qty' => $row['Quantity*'] ?? null,
                            'Errors'         => implode(' | ', $errorList),
                        ];
                        continue;
                    }
    
                    // --------------------------
                    // VALID ROW → UPDATE VALUES
                    // --------------------------
    
                    $temp[$sku]['price'] = BackEndHelper::currency_to_usd($price);
                    $temp[$sku]['qty']   = (int)$qty;
    
                    $updateCount++;
    
                    // Additional valid record for preview
                    $validRows[] = [
                        'Row' => $rowNumber,
                        'Branch_Name'    => $branchName,
                        'Product_Code' => $productCode,
                        'Product_Name' => $row['Product_Name*'],
                        'Attribute_Name' => $name,
                        'Attribute' => $value,
                        'SKU' => $sku,
                        'Price' => $price,
                        'Qty' => $qty
                    ];
                }
    
                // If product has any valid updates, apply them
                if (!empty($validRows)) {
                    $updated = array_values($temp);
                    $product->variation = json_encode($updated);
                    $product->current_stock = array_sum(array_column($updated, 'qty'));
                    $product->save();
                }
    
                $rowNum += count($items); // move row count
            }
    
            // -------------------------------
            // SAVE PREVIEW JSON FOR FRONTEND
            // -------------------------------
            $importId = time() . '_' . Str::random(4);
    
            Storage::disk('local')->put("attribute_import/{$importId}_valid.json", json_encode($validRows, JSON_PRETTY_PRINT));
            Storage::disk('local')->put("attribute_import/{$importId}_invalid.json", json_encode($invalidRows, JSON_PRETTY_PRINT));
    
            // Send users to preview page
            if (!empty($invalidRows)) {
                Toastr::error(count($invalidRows) . " invalid records found.");
            } else {
                Toastr::success("$updateCount attribute prices updated successfully!");
            }
    
            return redirect()->route('admin.product.attribute-price-upload', ['import_id' => $importId]);
    
        } catch (\Exception $exception) {
            Toastr::error($exception->getMessage());
            return back();
        }
    }
    
    
    public function attributes_price_preview($import_id, Request $request)
    {
        try {
            $page = (int)$request->get('page', 1);
            $perPage = 50;
    
            $validPath = "attribute_import/{$import_id}_valid.json";
            $invalidPath = "attribute_import/{$import_id}_invalid.json";
    
            if (!Storage::disk('local')->exists($validPath) ||
                !Storage::disk('local')->exists($invalidPath)) 
            {
                Toastr::error("Invalid import session. Please re-upload the file.");
                return back();
            }
    
            $validAll = json_decode(Storage::disk('local')->get($validPath), true);
            $invalidAll = json_decode(Storage::disk('local')->get($invalidPath), true);
    
            $totalValid = count($validAll);
            $totalInvalid = count($invalidAll);
    
            return view('admin-views.product.attributes-price-change-import', [
                'import_id'    => $import_id,
                'valid_rows'   => array_slice($validAll, ($page - 1) * $perPage, $perPage),
                'invalid_rows' => array_slice($invalidAll, ($page - 1) * $perPage, $perPage),
                'total_valid'  => $totalValid,
                'total_invalid'=> $totalInvalid,
                'page'         => $page,
                'perPage'      => $perPage
            ]);
    
        } catch (\Exception $ex) {
            Toastr::error("Preview failed: " . $ex->getMessage());
            return back();
        }
    }
    
    
    public function attributes_price_apply($import_id)
    {
        try {
            $validPath = "attribute_import/{$import_id}_valid.json";
    
            if (!Storage::disk('local')->exists($validPath)) {
                Toastr::error("No valid update file found.");
                return back();
            }
    
            $validRows = json_decode(Storage::disk('local')->get($validPath), true);
    
            $affectedProducts = [];
    
            foreach ($validRows as $row) {
                $productCode = $row['Product_Code'];
                $sku         = $row['SKU'];
                $newPrice    = BackEndHelper::currency_to_usd($row['Price']);
                $newQty      = (int)$row['Qty'];
    
                $product = Product::where('added_by', 'admin')
                    ->where('code', $productCode)
                    ->first();
    
                if ($product) {
                    $variations = json_decode($product->variation, true);
                    foreach ($variations as &$v) {
                        if ($v['sku'] == $sku) {
                            $v['price'] = $newPrice;
                            $v['qty']   = $newQty;
                        }
                    }
    
                    $product->variation = json_encode($variations);
                    $product->current_stock = array_sum(array_column($variations, 'qty'));
                    $product->save();
    
                    $affectedProducts[] = $product->id;
                }
            }
    
            Toastr::success(count($affectedProducts) . " products updated.");
    
            return redirect()->route('admin.product.attributes-price-change');
    
        } catch (\Exception $ex) {
            Toastr::error($ex->getMessage());
            return back();
        }
    }



    
    
    public function bulk_image_upload_index()
    {
        try{
        return view('admin-views.product.bulk-image-upload');
        }catch (\Exception $exception) {
            Toastr::error('');
            return back();
        }
    }
    
    
    public function bulk_image_upload(Request $request, $type){
        try{
        $products = Product::when($type == 'in_house', function ($q){
            $q->where(['added_by' => 'admin']);
        })->when($type != 'in_house',function ($q) use($request){
            $q->where(['added_by' => 'seller'])->where('request_status', $request->status);
        })->latest()->get();
        //export from product
        $data = [];
        foreach ($products as $item) {
            $category_id = 0;
            $sub_category_id = 0;
            $sub_sub_category_id = 0;
            foreach (json_decode($item->category_ids, true) as $category) {
                if ($category['position'] == 1) {
                    $category_id = $category['id'];
                } else if ($category['position'] == 2) {
                    $sub_category_id = $category['id'];
                } else if ($category['position'] == 3) {
                    $sub_sub_category_id = $category['id'];
                }
            }
            $images=json_decode($item->images,true);
            
            $data[] = [
                'code' => $item->code,
                'name' => $item->name,
                'thumbnail'             => $item->thumbnail,
                'images'                => implode(',',$images),
            ];
        }
        
        return (new FastExcel($data))->download('bulk_image_upload.xlsx');
        }catch (\Exception $exception) {
            Toastr::error('');
            return back();
        }
    }
    
    
    public function bulk_image_upload_import(Request $request){
        try {
            $collections = (new FastExcel)->import($request->file('products_file'));
        } catch (\Exception $exception) {
            Toastr::error('You have uploaded a wrong format file, please upload the right file.');
            return back();
        }
        try{
         $data = [];
         $col_key = ['code','name','thumbnail','images'];
        foreach ($collections as $collection) {
            foreach ($collection as $key => $value) {
                if ($key!="" && !in_array($key, $col_key)) {
                    Toastr::error('Please upload the correct format file.');
                    return back();
                }

                if ($key!="" && $value === "" && !in_array($key, $skip)) {
                    Toastr::error('Please fill ' . $key . ' fields');
                    return back();
                }
            }
            
            $imageArray = explode(',', $collection['images']);
            
            DB::table('products')->where(['code'=>$collection['code']])->update(['thumbnail'=>$collection['thumbnail'],'images'=>json_encode($imageArray)]);
        }
        
        
        Toastr::success(count($data) . ' - Products Updated successfully!');
        return back();
        }catch (\Exception $exception) {
            Toastr::error('');
            return back();
        }
        
    }
    
    public function notify_me(Request $request)
    {
        // $setting = BusinessSetting::where('type', 'notify_me')->first();
    
        // if ($setting) {
        //     $setting->value = $request->value;
        //     $setting->save();
        // }
        
        DB::table('business_settings')->updateOrInsert(['type' => 'notify_me'], [
            'value' => $request->value ?? 0
        ]);
     
         return response()->json([
            'status' => 'success',
            'message' => 'Notify Me updated successfully'
        ]);
    }
    
    
    public function slug_update(Request $request)
    {
        if ($request->has('product_id')) {
            // Update only one product
            DB::statement("
                UPDATE products
                SET slug = CONCAT(
                    REPLACE(
                        LOWER(
                            REPLACE(REPLACE(REPLACE(name, '(', ''), ')', ''), ' ', '-')
                        ),
                    '--', '-'),
                    '-', id
                )
                WHERE id = ?
            ", [$request->product_id]);
    
            toastr()->success('Slug updated for product ID: ' . $request->product_id);
        } else {
            // Update all products
            DB::statement("
                UPDATE products
                SET slug = CONCAT(
                    REPLACE(
                        LOWER(
                            REPLACE(REPLACE(REPLACE(name, '(', ''), ')', ''), ' ', '-')
                        ),
                    '--', '-'),
                    '-', id
                )
            ");
    
            toastr()->success('Slugs updated for all products');
        }
    
        return back();
    }
    
    
    public function sale_price_change_index_sample()
    {
        
        try{
        return view('admin-views.product.sale-price-change-import-sample');
        }catch (\Exception $exception) {
            Toastr::error($exception->getMessage());
            return back();
        }
    }
    
    
    public function sale_price_change_export_excel_sample(Request $request, $type)
    {
        try {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
    
            // Renamed 'Id' to 'Product_Code', but value will still be actual ID
            $headers = [
                'Product_Code*', 'Product_Name', 'Cost_Price*', 'Sale_Price*'
            ];
            $sheet->fromArray([$headers], null, 'A1');
    
            $boldStyleArray = [
                'font' => ['bold' => true]
            ];
            $sheet->getStyle('A1')->applyFromArray($boldStyleArray);
            $sheet->getStyle('B1')->applyFromArray($boldStyleArray);
            $sheet->getStyle('C1')->applyFromArray($boldStyleArray);
            $sheet->getStyle('D1')->applyFromArray($boldStyleArray);
    
            foreach (range('A', $sheet->getHighestColumn()) as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
    
            $writer = new Xlsx($spreadsheet);
            $fileName = 'Sale Price Change.xlsx';
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header("Content-Disposition: attachment; filename=\"$fileName\"");
            $writer->save("php://output");
            exit;
        } catch (\Exception $exception) {
            \Toastr::error($exception->getMessage());
            return back();
        }
    }
    
     public function sale_price_change_upload_sample(Request $request)
    {
        try {
            $collections = (new FastExcel)->import($request->file('products_file'));
        } catch (\Exception $exception) {
            Toastr::error('You have uploaded an incorrect format file, please upload the correct one.');
            return back();
        }
        
          try {
               $collections = (new FastExcel)->import($request->file('products_file'));
            } catch (\Exception $exception) {
                // 2️⃣ Wrong file format (can’t read as Excel)
                Toastr::error('Please select the correct file format (.xlsx or .xls).');
                return back();
            }
    
        try {
            $validProducts = Product::select('code', 'purchase_price', 'unit_price')
                ->get()
                ->keyBy('code');
    
            $dataToUpdate = [];
            $errors = [];
    
            $requiredColumns = ['Product_Code*', 'Product_Name', 'Cost_Price*', 'Sale_Price*'];
    
            $first = $collections->first();
            if (!$first) {
                Toastr::error('Uploaded file is empty.');
                return back();
            }
    
            $fileColumns = array_keys((array) $first);
            foreach ($requiredColumns as $col) {
                if (!in_array($col, $fileColumns)) {
                    Toastr::error("Missing required column: {$col}");
                    return back();
                }
            }
    
            foreach ($collections as $collection) {
                $productCode = trim($collection['Product_Code*']);
            
                if (!isset($validProducts[$productCode])) {
                    $errors[] = "Invalid Product_Code: {$productCode}";
                    continue;
                }
            
                $productDB = $validProducts[$productCode];
            
                $rawSale = isset($collection['Sale_Price*']) ? trim((string)$collection['Sale_Price*']) : '';
                $rawCost = isset($collection['Cost_Price*']) ? trim((string)$collection['Cost_Price*']) : '';
            
                $normSale = preg_replace('/[^\d\.\-]/', '', $rawSale);
                $normCost = preg_replace('/[^\d\.\-]/', '', $rawCost);
            
                // Excel data validation first
                if ($rawCost === '' || $normCost === '') {
                    $errors[] = "Cost Price cannot be empty for Product_Code: {$productCode}";
                    continue;
                }
                if ($rawSale === '' || $normSale === '' || floatval($normSale) == 0.0) {
                    $errors[] = "Sale Price cannot be empty or zero for Product_Code: {$productCode}";
                    continue;
                }
            
                $new_cost = BackEndHelper::currency_to_usd($collection['Cost_Price*']);
                $new_sale_price = BackEndHelper::currency_to_usd($collection['Sale_Price*']);
            
                if (!is_numeric($new_cost) || $new_cost < 0) {
                    $errors[] = "Cost Price cannot be negative or invalid for Product_Code: {$productCode}";
                    continue;
                }
                if (!is_numeric($new_sale_price) || $new_sale_price < 0) {
                    $errors[] = "Sale Price cannot be negative or invalid for Product_Code: {$productCode}";
                    continue;
                }
            
                // First check: Excel Sale Price vs Excel Cost Price
                if ($new_sale_price < $new_cost) {
                    $errors[] = "Sale Price ({$new_sale_price}) cannot be less than Cost Price ({$new_cost}) for Product_Code: {$productCode}";
                    continue;
                }
            
                // Second check: Sale Price vs DB purchase_price
                // if ($new_sale_price < $productDB->purchase_price) {
                //     $errors[] = "Sale Price ({$new_sale_price}) cannot be less than DB Cost Price ({$productDB->purchase_price}) for Product_Code: {$productCode}";
                //     continue;
                // }
            
                $dataToUpdate[] = [
                    'code'           => $productCode,
                    'unit_price'     => $new_sale_price,
                    'purchase_price' => $new_cost,
                    'updated_at'     => now(),
                ];
            }

    
            if (!empty($errors)) {
                foreach ($errors as $err) {
                    Toastr::error($err);
                }
                return back();
            }
    
            if (!empty($dataToUpdate)) {
                foreach ($dataToUpdate as $updateRow) {
                    Product::where('code', $updateRow['code'])
                        ->update([
                            'unit_price'     => $updateRow['unit_price'],
                            'purchase_price' => $updateRow['purchase_price'],
                            'updated_at'     => $updateRow['updated_at'],
                        ]);
                }
    
                Toastr::success(count($dataToUpdate) . " product prices updated successfully for all matching codes!");
            } else {
                Toastr::info('No changes detected in the uploaded file.');
            }
    
            return back();
    
        } catch (\Exception $exception) {
            Toastr::error('An error occurred while processing the file.');
            return back();
        }
    }
    
    public function refund_status(Request $request)
    {
        try {
            $request->validate([
                'id' => 'required|integer',
                'home_status' => 'required|in:0,1'
            ]);
    
            $product = Product::findOrFail($request->id);
    
            $oldStatus = $product->refundable_status;
    
            $product->update([
                'refundable' => $request->home_status
            ]);
    
            admin_log(
                'REFUND_STATUS_UPDATE',
                "Product ID {$product->id} refundable_status changed from {$oldStatus} to {$request->home_status}",
                'product'
            );
    
            return response()->json(['success' => 1], 200);
    
        } catch (\Exception $e) {
    
            admin_log(
                'REFUND_STATUS_ERROR',
                $e->getMessage(),
                'product'
            );
    
            return response()->json(['success' => 0, 'message' => $e->getMessage()], 500);
        }
    }

    
    public function replacement_status(Request $request)
    {
        try {
            $request->validate([
                'id' => 'required|integer',
                'home_status' => 'required|in:0,1'
            ]);
    
            $product = Product::findOrFail($request->id);
    
            $oldStatus = $product->replaceable_or_exchangeable;
    
            $product->update([
                'replaceable_or_exchangeable' => $request->home_status
            ]);
    
            admin_log(
                'REPLACEMENT_STATUS_UPDATE',
                "Product ID {$product->id} replaceable_or_exchangeable changed from {$oldStatus} to {$request->home_status}",
                'product'
            );
    
            return response()->json(['success' => 1], 200);
    
        } catch (\Exception $e) {
    
            admin_log(
                'REPLACEMENT_STATUS_ERROR',
                $e->getMessage(),
                'product'
            );
    
            return response()->json(['success' => 0, 'message' => $e->getMessage()], 500);
        }
    }




}
