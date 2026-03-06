<?php

namespace App\Http\Controllers\Admin;

use App\CPU\BackEndHelper;
use App\CPU\Helpers;
use App\CPU\ImageManager;
use App\Http\Controllers\Controller;
use App\Model\DealOfTheDay;
use App\Model\FlashDeal;
use App\Model\FlashDealProduct;
use App\Model\Product;
use App\Model\Translation;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Model\HappyHour;
use App\Model\HappyHourProduct;
use function App\CPU\translate;
use App\Model\OrderValuePromo;
use App\Model\AnniversaryDiscount;
use App\Model\CorporateCoupon;
use Carbon\Carbon;

class DealController extends Controller
{
    public function flash_index(Request $request)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $query_param = [];
        $search = $request['search'];
        if ($request->has('search')) {
            $key = explode(' ', $request['search']);
            $flash_deal = FlashDeal::withCount('products')
                ->where('deal_type', 'flash_deal')
                ->where(function ($q) use ($key) {
                    foreach ($key as $value) {
                        $q->Where('title', 'like', "%{$value}%");
                    }
                });
            $query_param = ['search' => $request['search']];
        } else {
            $flash_deal = FlashDeal::withCount('products')->where('deal_type', 'flash_deal');
        }
        $flash_deal = $flash_deal->with('branch')
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->latest()->paginate(Helpers::pagination_limit())->appends($query_param);

        return view('admin-views.deal.flash-index', compact('flash_deal', 'search'));
    }

    // public function flash_submit(Request $request)
    // {
    //     $flash_deal_id = DB::table('flash_deals')->insertGetId([
    //         'title' => $request['title'][array_search('en', $request->lang)],
    //         'start_date' => $request['start_date'],
    //         'end_date' => $request['end_date'],
    //         'background_color' => $request['background_color'],
    //         'text_color' => $request['text_color'],
    //         'banner' => $request->has('image') ? ImageManager::upload('deal/', 'png', $request->file('image')) : 'def.png',
    //         'slug' => Str::slug($request['title'][array_search('en', $request->lang)]),
    //         'featured' => $request['featured'] == 1 ? 1 : 0,
    //         'deal_type' => $request['deal_type'] == 'flash_deal' ? 'flash_deal' : 'feature_deal',
    //         'status' => 0,
    //         'created_at' => now(),
    //         'updated_at' => now(),
    //     ]);

    //     if($flash_deal_id) {
    //         foreach ($request->lang as $index => $key) {
    //             if ($request->title[$index] && $key != 'en') {
    //                 Translation::updateOrInsert(
    //                     ['translationable_type' => 'App\Model\FlashDeal',
    //                         'translationable_id' => $flash_deal_id,
    //                         'locale' => $key,
    //                         'key' => 'title'],
    //                     ['value' => $request->title[$index]]
    //                 );
    //             }
    //         }
    //     }

    //     Toastr::success('Deal added successfully!');
    //     return back();
    // }
    
    public function flash_submit(Request $request)
    {
        $branch_id = session()->get('admin_branch_id') == 'all' ? 1 : session()->get('admin_branch_id') ?? 1;
        $request->validate([

        'image' => 'required|image|mimes:jpg,jpeg,png,webp,avif|max:2048',

        ], [

            'image.required' => 'Please upload an image.', 

        ]);
        
        $dealType = $request->deal_type;
    
        $title = $request['title'][array_search('en', $request->lang)];
    
        // Check for duplicate title + deal_type
        $existingDeal = DB::table('flash_deals')
            ->where('branch_id',$branch_id)
            ->where('title', $title)
            ->where('deal_type', $dealType)
            ->exists();
    
        if ($existingDeal) {
            Toastr::error(translate('A Deal with this Title already exists.'));
            return back();
        }
    
        // Parse datetime range and check for overlaps
        if (!empty($request->start_date) && !empty($request->end_date)) {
            $startDateTime = Carbon::parse($request->start_date);
            $endDateTime = Carbon::parse($request->end_date);
        
            $startDate = $startDateTime->toDateString(); // 'Y-m-d'
            $endDate = $endDateTime->toDateString();     // 'Y-m-d'
        
            $startTime = $startDateTime->toTimeString(); // 'H:i:s'
            $endTime = $endDateTime->toTimeString();     // 'H:i:s'
        
            $overlappingDeals = DB::table('flash_deals')
                ->where('branch_id',$branch_id)
                ->where('deal_type', $dealType)
                ->where(function ($query) use ($startDate, $endDate, $startTime, $endTime) {
                    $query->whereDate('start_date', '<=', $endDate)
                          ->whereDate('end_date', '>=', $startDate)
                          ->whereTime('start_time', '<', $endTime)
                          ->whereTime('end_time', '>', $startTime);
                })
                ->exists();
        
            if ($overlappingDeals) {
                Toastr::error(translate('The selected date and time range overlaps with an existing slot.'));
                return back();
            }
        }

    
        // Insert the new deal
        $flash_deal_id = DB::table('flash_deals')->insertGetId([
            'title' => $title,
            'start_date' => $request['start_date'],
            'end_date' => $request['end_date'],
            'background_color' => $request['background_color'],
            'text_color' => $request['text_color'],
            'banner' => $request->hasFile('image') 
                ? ImageManager::upload('deal/', 'avif', $request->file('image')) 
                : 'def.png',
            'slug' => Str::slug($title),
            'start_time' => $request['start_date'], // Ensure this is datetime in DB
            'end_time' => $request['end_date'],
            'temp_start_time' => date('H:i:s', strtotime($request['start_date'])),
            'temp_end_time'  => date('H:i:s', strtotime($request['end_date'])),
            'featured' => $request['featured'] == 1 ? 1 : 0,
            'deal_type' => $dealType == 'flash_deal' ? 'flash_deal' : 'feature_deal',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
            'branch_id' => $branch_id,
        ]);
    
        // Handle translations
        if ($flash_deal_id) {
            foreach ($request->lang as $index => $langKey) {
                if (!empty($request->title[$index]) && $langKey != 'en') {
                    Translation::updateOrInsert(
                        [
                            'translationable_type' => 'App\Model\FlashDeal',
                            'translationable_id' => $flash_deal_id,
                            'locale' => $langKey,
                            'key' => 'title',
                        ],
                        ['value' => $request->title[$index]]
                    );
                }
            }
        }
    
        Toastr::success('Deal added successfully!');
        return back();
    }

    public function edit($deal_id)
    {
        $deal = FlashDeal::withoutGlobalScope('translate')->find($deal_id);
        return view('admin-views.deal.flash-update', compact('deal'));
    }

    public function feature_edit($deal_id)
    {
        $deal = FlashDeal::withoutGlobalScope('translate')->find($deal_id);
        return view('admin-views.deal.feature-update', compact('deal'));
    }

    // public function update(Request $request, $deal_id)
    // {
    //     $deal = FlashDeal::find($deal_id);
    //     if ($request->image) {
    //         $deal['banner'] = ImageManager::update('deal/', $deal['banner'], 'png', $request->file('image'));
    //     }

    //     DB::table('flash_deals')->where(['id' => $deal_id])->update([
    //         'title' => $request['title'][array_search('en', $request->lang)],
    //         'start_date' => $request['start_date'],
    //         'end_date' => $request['end_date'],
    //         'background_color' => $request['background_color'],
    //         'text_color' => $request['text_color'],
    //         'banner' => $deal['banner'],
    //         'slug' => Str::slug($request['title'][array_search('en', $request->lang)]),
    //         'featured' => $request['featured'] == 'on' ? 1 : 0,
    //         'deal_type' => $request['deal_type'] == 'flash_deal' ? 'flash_deal' : 'feature_deal',
    //         // 'deal_type'        => $request['feature_deal'] == 2 ? 2 : 0,
    //         'status' => $deal['status'],
    //         'updated_at' => now(),
    //     ]);

    //     foreach ($request->lang as $index => $key) {
    //         if ($request->title[$index] && $key != 'en') {
    //             Translation::updateOrInsert(
    //                 ['translationable_type' => 'App\Model\FlashDeal',
    //                     'translationable_id' => $deal_id,
    //                     'locale' => $key,
    //                     'key' => 'title'],
    //                 ['value' => $request->title[$index]]
    //             );
    //         }
    //     }

    //     Toastr::success('Deal updated successfully!');
    //     return back();
    // }
    
    public function update(Request $request, $deal_id)
    {
        $deal = FlashDeal::find($deal_id);
    
        if (!$deal) {
            Toastr::error('Deal not found.');
            return back();
        }
    
        $start_time = $request->start_date;
        $end_time = $request->end_date;
        $dealType = $request->deal_type;
        $title = $request['title'][array_search('en', $request->lang)];
    
        // Check for duplicate title (excluding current deal)
        $existingDeal = DB::table('flash_deals')
            ->where('id', '!=', $deal_id)
            ->where('title', $title)
            ->where('deal_type', $dealType)
            ->exists();
    
        if ($existingDeal) {
            Toastr::error(translate('A Deal with this Title already exists.'));
            return back();
        }
    
        // Check for overlapping deals only if dates are provided
         // Parse datetime range and check for overlaps
        if (!empty($request->start_date) && !empty($request->end_date)) {
            $startDateTime = Carbon::parse($request->start_date);
            $endDateTime = Carbon::parse($request->end_date);
        
            $startDate = $startDateTime->toDateString(); // 'Y-m-d'
            $endDate = $endDateTime->toDateString();     // 'Y-m-d'
        
            $startTime = $startDateTime->toTimeString(); // 'H:i:s'
            $endTime = $endDateTime->toTimeString();     // 'H:i:s'
        
            $overlappingDeals = DB::table('flash_deals')
                ->where('id', '!=', $deal_id)
                ->where('deal_type', $dealType)
                ->where(function ($query) use ($startDate, $endDate, $startTime, $endTime) {
                    $query->whereDate('start_date', '<=', $endDate)
                          ->whereDate('end_date', '>=', $startDate)
                          ->whereTime('start_time', '<', $endTime)
                          ->whereTime('end_time', '>', $startTime);
                })
                ->exists();
        
            if ($overlappingDeals) {
                Toastr::error(translate('The selected date and time range overlaps with an existing slot.'));
                return back();
            }
        }
    
        // Handle image update
        if ($request->hasFile('image')) {
            $deal['banner'] = ImageManager::update('deal/', $deal['banner'], 'avif', $request->file('image'));
        }
    
        // Update deal
        DB::table('flash_deals')->where('id', $deal_id)->update([
            'title' => $title,
            'start_date' => $start_time,
            'end_date' => $end_time,
            'background_color' => $request['background_color'],
            'text_color' => $request['text_color'],
            'banner' => $deal['banner'],
            'slug' => Str::slug($title),
            'start_time' => $start_time,
            'end_time' => $end_time,
            'temp_start_time' => date('H:i:s',strtotime($start_time)),
            'temp_end_time'  => date('H:i:s',strtotime($end_time)),
            'featured' => $request['featured'] == 'on' ? 1 : 0,
            'deal_type' => $dealType == 'flash_deal' ? 'flash_deal' : 'feature_deal',
            'status' => $deal['status'],
            'updated_at' => now(),
        ]);
    
        // Update translations
        foreach ($request->lang as $index => $key) {
            if (!empty($request->title[$index]) && $key != 'en') {
                Translation::updateOrInsert(
                    [
                        'translationable_type' => 'App\Model\FlashDeal',
                        'translationable_id' => $deal_id,
                        'locale' => $key,
                        'key' => 'title',
                    ],
                    ['value' => $request->title[$index]]
                );
            }
        }
    
        Toastr::success('Deal updated successfully!');
        return back();
    }

    public function status_update(Request $request)
    {

        //FlashDeal::where(['status' => 1])->where(['deal_type' => 'flash_deal'])->update(['status' => 0]);
        FlashDeal::where(['id' => $request['id']])->update([
            'status' => $request['status'],
        ]);
        return response()->json([
            'success' => 1,
        ], 200);
    }

    public function feature_status(Request $request)
    {

        //FlashDeal::where(['status' => 1])->where(['deal_type' => 'feature_deal'])->update(['status' => 0]);
        FlashDeal::where(['id' => $request['id']])->update([
            'status' => $request['status'],
        ]);
        return response()->json([
            'success' => 1,
        ], 200);
    }

    public function featured_update(Request $request)
    {
        // FlashDeal::where(['featured' => 1])->update(['featured' => 0]);
        FlashDeal::where(['id' => $request['id']])->update([
            'featured' => $request['featured'],
        ]);
        return response()->json([
            'success' => 1,
        ], 200);
    }


    // Feature Deal
    public function feature_index(Request $request)
    {
        $query_param = [];
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $search = $request['search'];
        if ($request->has('search')) {
            $key = explode(' ', $request['search']);
            $flash_deals = FlashDeal::where('deal_type', 'feature_deal')
                ->where(function ($q) use ($key) {
                    foreach ($key as $value) {
                        $q->Where('title', 'like', "%{$value}%");
                    }
                });
            $query_param = ['search' => $request['search']];
        } else {
            $flash_deals = FlashDeal::where('deal_type', 'feature_deal');
        }
        $flash_deals = $flash_deals->with('branch')
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->orderByDesc('id')->paginate(Helpers::pagination_limit())->appends($query_param);
        return view('admin-views.deal.feature-index', compact('flash_deals', 'search'));
    }

    public function add_product($deal_id)
    {
        $branch_id = session()->get('admin_branch_id')== 'all' ? 1 : session()->get('admin_branch_id') ?? 1;
        $flash_deal_products = FlashDealProduct::where('flash_deal_id', $deal_id)->pluck('product_id');

        $products = Product::whereIn('id', $flash_deal_products)->where('branch_id', $branch_id)->paginate(Helpers::pagination_limit());
        
        $deal = FlashDeal::with(['products.product'])->where('id', $deal_id)->first();
        
        $branch_products = Product::active()->where('variation',"[]")->where('branch_id',$deal->branch_id)->orderBy('name', 'asc')->get();

        
        
        return view('admin-views.deal.add-product', compact('deal', 'products','flash_deal_products','branch_products'));
    }

    // public function add_product_submit(Request $request, $deal_id)
    // {
    //     $this->validate($request, [
    //         'product_id' => 'required'
    //     ]);
    //     $flash_deal_products = FlashDealProduct::where('flash_deal_id', $deal_id)->where('product_id',$request['product_id'])->first();

    //     if(!isset($flash_deal_products))
    //     {
    //         DB::table('flash_deal_products')->insertOrIgnore([
    //             'product_id' => $request['product_id'],
    //             'flash_deal_id' => $deal_id,
    //             'discount' => $request['discount'],
    //             'discount_type' => $request['discount_type'],
    //             'created_at' => now(),
    //             'updated_at' => now(),
    //         ]);

    //         Toastr::success('Product added successfully!');
    //         return back();
    //     }else{
    //         Toastr::info('Product already added!');
    //         return back();
    //     }

    // }
    
    // public function add_product_submit(Request $request, $deal_id)
    // {
        
    //     $this->validate($request, [ 
    //         'product_id' => 'required',
    //         'discount_type' => 'required',
    //         'discount' => 'required|numeric|min:0' 
    //     ]);
    
    //     try {
    //         $product_id = $request->input('product_id');
            
    //          $existing_flash_deal_product = FlashDealProduct::where('product_id', $product_id)->first();
                
    //         if ($existing_flash_deal_product) {
    //           return back()->withErrors([
    //                 'message' => 'The product has already been added to this other deal.'
    //             ]);
    //         }
            
    //         $existing_happy_hour_product = HappyHourProduct::where('product_id', $request->product_id)->first();
                    
    //         if ($existing_happy_hour_product) {
    //           return back()->withErrors([
    //                 'message' => 'The product has already been added to Happy Hours deal.'
    //             ]);
    //         }
    
    //         $existing_flash_deal_product = FlashDealProduct::where('flash_deal_id', $deal_id)
    //             ->where('product_id', $product_id)
    //             ->first();
                
            
    
    //         if ($existing_flash_deal_product) {
    //             Toastr::info('Product already added!');
    //             return back();
    //         }
    
    //         $product = Product::find($product_id);
    
    //         if (!$product) {
    //             return back()->withErrors(['message' => 'Product not found!']);
    //         }
    
    //         $unit_price = \App\CPU\BackEndHelper::usd_to_currency($product->unit_price);
    //         $discount = $request->input('discount');
    //         $discount_type = $request->input('discount_type');
    
    //         if ($discount_type === 'Amount' && $discount > $unit_price) {
                
    //             return back()->withErrors([
    //                 'message' => 'Final Price value should not be more than the Price.'
    //             ]);
                
    //             // return back()->withErrors([
    //             //     'message' => 'Discount amount for product ' . $product->name . ' cannot exceed the sale price!'
    //             // ]);
    //         }
    
    //         DB::table('flash_deal_products')->insert([
    //             'product_id' => $product_id,
    //             'flash_deal_id' => $deal_id,
    //             'discount' => $discount,
    //             'discount_type' => $discount_type,
    //             'created_at' => now(),
    //             'updated_at' => now(),
    //         ]);
    
    //         Toastr::success('Product added successfully!');
    //         return back();
            
    //     } catch (\Exception $e) {
    //         // Log the error if needed
    //         \Log::error('Error adding product to flash deal: ' . $e->getMessage());
    
    //         return back()->withErrors([
    //             'message' => 'Something went wrong while adding the product. Please try again.'
    //         ]);
    //     }
    // }
    
    
    
     public function add_product_submit(Request $request, $deal_id)
    {
        
        // return $request;
        $this->validate($request, [
            'product_id' => 'required'
        ]);
    
        // Fetch deal times
        $happyHour = FlashDeal::find($deal_id);
        if (!$happyHour) {  
            return back()->withErrors(['message' => 'Happy Hour Deal not found!']);
        }
    
        $startDate = Carbon::parse($happyHour->start_date);
        $endDate = Carbon::parse($happyHour->end_date);
        $startTime = Carbon::parse($happyHour->temp_start_time);
        $endTime = Carbon::parse($happyHour->temp_end_time);
   
        $product_ids = in_array('all_products', $request->product_id)
            ? Product::where('subscribe_status', 0)->where('branch_id',$happyHour->branch_id)->pluck('id')
            : Product::where('subscribe_status', 0)->whereIn('id', $request->product_id)->pluck('id');
        
        // $product_ids = in_array('all_products', (array) $request->product_id)
        //     ? Product::where('subscribe_status', 0)->pluck('id')
        //     : Product::where('subscribe_status', 0)->whereIn('id', (array) $request->product_id)->pluck('id');
        $branch_id = $happyHour->branch_id;
        
        foreach ($product_ids as $product_id) {
            // 1. Check overlapping Flash Deals
            $conflictingFlashDeal = FlashDealProduct::where('product_id', $product_id)
                ->whereHas('flashDeal', function ($query) use ($deal_id, $startDate, $endDate, $startTime, $endTime, $branch_id) {
                    $query->where('id', '!=', $deal_id)
                        ->where('branch_id',$branch_id)
                        ->where(function ($q) use ($startDate, $endDate) {
                            $q->whereDate('start_date', '<=', $endDate)
                                ->whereDate('end_date', '>=', $startDate);
                        })->where(function ($q) use ($startTime, $endTime) {
                            $q->whereTime('temp_start_time', '<=', $endTime)
                                ->whereTime('temp_end_time', '>=', $startTime);
                        });
                })->first();
    
            if ($conflictingFlashDeal) {
                return back()->withErrors([
                    'message' => 'Product ' . Product::find($product_id)->name . ' is already in another Deal of the Day during this time.'
                ]);
            }

            // 2. Check overlapping Happy Hours
            $conflictingHappyHour = HappyHourProduct::where('product_id', $product_id)
                ->whereHas('happyHour', function ($query) use ($deal_id, $startDate, $endDate, $startTime, $endTime, $branch_id) {
                    $query->where('id', '!=', $deal_id)
                        ->where('branch_id',$branch_id)
                        ->where(function ($q) use ($startDate, $endDate) {
                            $q->whereDate('start_date', '<=', $endDate)
                                ->whereDate('end_date', '>=', $startDate);
                        })->where(function ($q) use ($startTime, $endTime) {
                            $q->whereTime('start_time', '<=', $endTime)
                                ->whereTime('end_time', '>=', $startTime);
                        });
                })->first();
    
            if ($conflictingHappyHour) {
                return back()->withErrors([
                    'message' => 'Product ' . Product::find($product_id)->name . ' is already in another Happy Hour during this time.'
                ]);
            }
        }
    
        // Existing happy hour check (for current deal only)
        $existing_products = DB::table('flash_deal_products')
            ->where('flash_deal_id', $deal_id)
            ->where('branch_id', $branch_id)
            ->whereIn('product_id', $product_ids)
            ->pluck('product_id');
    
        if ($existing_products->isNotEmpty()) {
            $names = Product::whereIn('id', $existing_products)->pluck('name')->implode(', ');
            return back()->withErrors([
                'message' => 'The following products are already in the flash deal: ' . $names
            ]);
        }
    // return $product_id;
        // Now insert
        $data = [];
        foreach ($product_ids as $product_id) {
            $product = Product::find($product_id);
            if (!$product) continue;
    
            $discount = $request['discount'];
            
            //  return $discount;
            $discount_amount = $request['discount_type'] == 'Percentage'
                ? \App\CPU\BackEndHelper::usd_to_currency($product->unit_price) * (1 - ($discount / 100))
                : \App\CPU\BackEndHelper::usd_to_currency($product->unit_price) - $discount;
                
                 
    
            if ($request['discount_type'] == 'Amount'&& $discount_amount < 0) {
                return back()->withErrors([
                    'message' => 'Discount amount for product ' . $product->name . ' cannot exceed the sale price!'
                ]);
            }
            
           
            
            if ($request->discount_type == 'Offer_price') {
                $product_price = (float) $request->product_price;
                $offer_price = (float) $request->offer_price;
            
                if ($offer_price >= $product_price) {
                    return back()->withErrors([
                        'message' => 'The Offer Price should be less than the Product Price.'
                    ]);
                }
            
                $discount = $product_price - $offer_price;
                // $discount = $offer_price;
                $request['discount_type'] = 'Amount';
            }

    
            
    
            $data[] = [
                'product_id' => $product_id,
                'flash_deal_id' => $deal_id,
                'discount' => $discount,
                'discount_type' => $request['discount_type'],
                'max_order_qty' => $request['max_order_quantity'],
                'created_at' => now(),
                'updated_at' => now(),
                'branch_id'  => $branch_id
            ];
        }
    
        DB::table('flash_deal_products')->insertOrIgnore($data);
        Toastr::success('Product(s) added successfully!');
        return back();
    }
    
     // 16-07-2025
    // public function add_product_submit(Request $request, $deal_id)
    // {
        
    //     $this->validate($request, [ 
    //         'product_id' => 'required',
    //         'discount_type' => 'required',
    //         'discount' => 'required|numeric|min:0' 
    //     ]);
    
    //     try {
    //         $product_id = $request->input('product_id');
            
    //         $flash_deal_data = FlashDeal::find($deal_id);
            
    //         // Convert input to Carbon instances
    //         $startDate = Carbon::parse($flash_deal_data->start_date);
    //         $endDate = Carbon::parse($flash_deal_data->end_date);
    //         $startTime = Carbon::parse($flash_deal_data->temp_start_time);
    //         $endTime = Carbon::parse($flash_deal_data->temp_end_time);
            
    //         $conflictingFlashDeal = FlashDealProduct::where('product_id', $product_id)
    //             ->whereHas('flashDeal', function ($query) use ($deal_id, $startDate, $endDate, $startTime, $endTime) {
    //                 $query->where('id', '!=', $deal_id)
    //                       ->where(function ($q) use ($startDate, $endDate) {
    //                           $q->where(function ($subQ) use ($startDate, $endDate) {
    //                               $subQ->whereDate('start_date', '<=', $endDate)
    //                                   ->whereDate('end_date', '>=', $startDate);
    //                           });
    //                       })
    //                       ->where(function ($q) use ($startTime, $endTime) {
    //                           $q->whereTime('temp_start_time', '<=', $endTime)
    //                             ->whereTime('temp_end_time', '>=', $startTime);
    //                       });
    //             })
    //             ->first();
            
    //         if ($conflictingFlashDeal) {
    //             return back()->withErrors([
    //                 'message' => 'The product has already been added to another Flash Deal during this time period.'
    //             ]);
    //         }
            
            
            
            
    //         // 2. Check if product is in any Happy Hour that overlaps
    //         $conflictingHappyHour = HappyHourProduct::where('product_id', $product_id)
    //             ->whereHas('happyHour', function ($query) use ($startDate, $endDate, $startTime, $endTime) {
    //                 $query->where(function ($q) use ($startDate, $endDate) {
    //                     $q->whereDate('start_time', '<=', $endDate)
    //                       ->whereDate('end_time', '>=', $startDate);
    //                 })->where(function ($q) use ($startTime, $endTime) {
    //                     $q->whereTime('start_time', '<=', $endTime)
    //                       ->whereTime('end_time', '>=', $startTime);
    //                 });
    //             })
    //             ->first();
            
    //         if ($conflictingHappyHour) {
    //             return back()->withErrors([
    //                 'message' => 'The product is already part of a Happy Hour during this time period.'
    //             ]);
    //         }
            
    //         // 3. Optional: Confirm it’s not already added to this deal
    //         $alreadyAdded = FlashDealProduct::where('flash_deal_id', $deal_id)
    //             ->where('product_id', $product_id)
    //             ->first();
            
    //         if ($alreadyAdded) {
    //             Toastr::info('Product already added!');
    //             return back();
    //         }
    
    //         $product = Product::find($product_id);
    
    //         if (!$product) {
    //             return back()->withErrors(['message' => 'Product not found!']);
    //         }
    
    //         $unit_price = \App\CPU\BackEndHelper::usd_to_currency($product->unit_price);
    //         $discount = $request->input('discount');
    //         $discount_type = $request->input('discount_type');
    
    //         if ($discount_type === 'Amount' && $discount > $unit_price) {
                
    //             return back()->withErrors([
    //                 'message' => 'Final Price value should not be more than the Price.'
    //             ]);
                
    //             // return back()->withErrors([
    //             //     'message' => 'Discount amount for product ' . $product->name . ' cannot exceed the sale price!'
    //             // ]);
    //         }
    
    //         DB::table('flash_deal_products')->insert([
    //             'product_id' => $product_id,
    //             'flash_deal_id' => $deal_id,
    //             'discount' => $discount,
    //             'discount_type' => $discount_type,
    //             'created_at' => now(),
    //             'updated_at' => now(),
    //         ]);
    
    //         Toastr::success('Product added successfully!');
    //         return back();
            
    //     } catch (\Exception $e) {
    //         // Log the error if needed
    //         \Log::error('Error adding product to flash deal: ' . $e->getMessage());
    
    //         return back()->withErrors([
    //             'message' => $e->getMessage()
    //         ]);
    //     }
    // }
    
    

    public function delete_product(Request $request)
    {
        FlashDealProduct::where('product_id', $request->id)->delete();

        return response()->json();
    }

    public function deal_of_day(Request $request)
    {
        $query_param = [];
        $search = $request['search'];
        if ($request->has('search')) {
            $key = explode(' ', $request['search']);
            $deals = DealOfTheDay::where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->Where('title', 'like', "%{$value}%");
                }
            });
            $query_param = ['search' => $request['search']];
        } else {
            $deals = new DealOfTheDay();
        }
        $deals = $deals->latest()->paginate(Helpers::pagination_limit())->appends($query_param);
        return view('admin-views.deal.day-index', compact('deals', 'search'));
    }

    public function deal_of_day_submit(Request $request)
    {
        $product = Product::find($request['product_id']);
        $deal_id = DB::table('deal_of_the_days')->insertGetId([
            'title' => $request['title'][array_search('en', $request->lang)],
            'discount' => $product['discount_type'] == 'amount' ? BackEndHelper::currency_to_usd($product['discount']) : $product['discount'],
            'discount_type' => $product['discount_type'],
            'product_id' => $request['product_id'],
            'status' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if($deal_id) {
            foreach ($request->lang as $index => $key) {
                if ($request->title[$index] && $key != 'en') {
                    Translation::updateOrInsert(
                        ['translationable_type' => 'App\Model\DealOfTheDay',
                            'translationable_id' => $deal_id,
                            'locale' => $key,
                            'key' => 'title'],
                        ['value' => $request->title[$index]]
                    );
                }
            }
        }

        Toastr::success('Deal added successfully!');
        return back();
    }

    public function day_status_update(Request $request)
    {
        DealOfTheDay::where(['status' => 1])->update(['status' => 0]);
        DealOfTheDay::where(['id' => $request['id']])->update([
            'status' => $request['status'],
        ]);
        return response()->json([
            'success' => 1,
        ], 200);
    }

    public function day_edit($deal_id)
    {
        $deal = DealOfTheDay::withoutGlobalScope('translate')->find($deal_id);
        return view('admin-views.deal.day-update', compact('deal'));
    }

    public function day_update(Request $request, $deal_id)
    {
        $product = Product::find($request['product_id']);
        DB::table('deal_of_the_days')->where(['id' => $deal_id])->update([
            'title' => $request['title'][array_search('en', $request->lang)],
            'discount' => $product['discount_type'] == 'amount' ? BackEndHelper::currency_to_usd($product['discount']) : $product['discount'],
            'discount_type' => $product['discount_type'],
            'product_id' => $request['product_id'],
            'status' => 0,
            'updated_at' => now(),
        ]);

        foreach ($request->lang as $index => $key) {
            if ($request->title[$index] && $key != 'en') {
                Translation::updateOrInsert(
                    ['translationable_type' => 'App\Model\DealOfTheDay',
                        'translationable_id' => $deal_id,
                        'locale' => $key,
                        'key' => 'title'],
                    ['value' => $request->title[$index]]
                );
            }
        }

        Toastr::success('Deal updated successfully!');
        return redirect()->route('admin.deal.day');
    }

    public function day_delete(Request $request)
    {
        DealOfTheDay::destroy($request->id);

        return response()->json();
    }
    
    
    public function happyhours_index(Request $request)
    {
        try{
            $query_param = [];
            $search = $request['search'];
            $branch_id = session()->get('admin_branch_id') ?? 1;
            if ($request->has('search')) {
                $key = explode(' ', $request['search']);
                $happy_deals = HappyHour::where('deal_type', 'happy_hours')
                    ->where(function ($q) use ($key) {
                        foreach ($key as $value) {
                            $q->Where('title', 'like', "%{$value}%");
                        }
                    });
                $query_param = ['search' => $request['search']];
            } else {
                $happy_deals = HappyHour::where('deal_type', 'happy_hours');
            }
            
            $happy_deals = $happy_deals->withCount('products')->with('branch')
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
            ->orderBy('id', 'desc')
            ->paginate(Helpers::pagination_limit())->appends($query_param);
            
        } catch(\Exception $ex){
            return $ex->getMessage();
        } 
        
        return view('admin-views.deal.happyhour-index', compact('happy_deals', 'search'));
    }
    
    public function happy_index(Request $request)
    {
        $query_param = [];
        $search = $request['search'];
        if ($request->has('search')) {
            $key = explode(' ', $request['search']);
            $flash_deal = HappyHour::withCount('products')
                ->where('deal_type', 'happy_hours')
                ->where(function ($q) use ($key) {
                    foreach ($key as $value) {
                        $q->Where('title', 'like', "%{$value}%");
                    }
                });
            $query_param = ['search' => $request['search']];
        } else {
            $flash_deal = HappyHour::withCount('products')->where('deal_type', 'happy_hours');
        }
        $flash_deal = $flash_deal->latest()->paginate(Helpers::pagination_limit())->appends($query_param);

        return view('admin-views.deal.happyhour-index', compact('flash_deal', 'search'));
    }
    
    public function happy_submit(Request $request)
    {
        try{
            $branch_id = session()->get('admin_branch_id')== 'all' ? 1 : session()->get('admin_branch_id') ?? 1;
            $start_time = $request->start_time;
            $end_time = $request->end_time;
            $now = Carbon::now();
            foreach ($request->title as $index => $title) {
                // Check for duplicate title in any language
                $existingDeal = DB::table('happy_hours')
                    ->where('branch_id',$branch_id)
                    ->whereRaw('LOWER(title) = ?', [strtolower($title)])
                    ->where('start_time', '<=', $now)
                    ->where('end_time', '>=', $now)
                    ->first();
                
                if ($existingDeal) {
                    Toastr::error(translate('Title already exists!'));
                    return back();
                }
            }
            
            $slots = DB::table('happy_hours')->where('branch_id',$branch_id)->latest()->get(['start_time', 'end_time']);
            foreach ($slots as $slot) {
                $exist_start = date('Y-m-d H:i:s', strtotime($slot->start_time));
                $exist_end = date('Y-m-d H:i:s', strtotime($slot->end_time));
                
                if(($start_time >= $exist_start && $start_time <= $exist_end) || ($end_time >= $exist_start && $end_time <= $exist_end)) {
                    Toastr::error(translate('Time slot overlaps with existing timeslot...'));
                    return back();
                }
                if(($exist_start >= $start_time && $exist_start <= $end_time) || ($exist_end >= $start_time && $exist_end <= $end_time)) {
                    Toastr::error(translate('Time slot overlaps with existing timeslot!!!'));
                    return back();
                }
            }
            $happy_id = DB::table('happy_hours')->insertGetId([
                'title' => $request['title'][array_search('en', $request->lang)],
                'start_date' => $request['start_date'],
                'end_date' => $request['end_date'],
                'background_color' => $request['background_color'],
                'text_color' => $request['text_color'],
                'banner' => $request->has('image') ? ImageManager::upload('deal/', 'png', $request->file('image')) : 'def.png',
                'slug' => Str::slug($request['title'][array_search('en', $request->lang)]),
                'featured' => $request['featured'] == 1 ? 1 : 0,
                'deal_type' => $request['deal_type'] == 'happy_hours' ? 'happy_hours' : 'happy_hours',
                'start_time'=> $request['start_time'],
                'end_time'=> $request['end_time'],
                'status' => 0,
                'created_at' => now(),
                'updated_at' => now(),
                'branch_id' => $branch_id
            ]);
    
            if($happy_id) {
                foreach ($request->lang as $index => $key) {
                    if ($request->title[$index] && $key != 'en') {
                        Translation::updateOrInsert(
                            ['translationable_type' => 'App\Model\HappyHour',
                                'translationable_id' => $happy_id,
                                'locale' => $key,
                                'key' => 'title'],
                            ['value' => $request->title[$index]]
                        );
                    }
                }
            }
    
            Toastr::success('Deal added successfully!');
            return back();
        } catch(\Exception $ex){
            return $ex->getMessage();
        }
        
    }
    
    public function happy_status(Request $request)
    { 
        //HappyHour::where(['status' => 1])->where(['deal_type' => 'happy_hours'])->update(['status' => 0]);
        HappyHour::where(['id' => $request['id']])->update([
            'status' => $request['status'],
        ]);
        return response()->json(['success' => 1,], 200);
    }
    
    public function add_product_happy($deal_id)
    {
        try {
            $branch_id = session()->get('admin_branch_id') ?? 1;
    
            // Load deal
            $deal = HappyHour::with(['products.product'])->where('id', $deal_id)->first();
            if (!$deal) {
                return back()->withErrors(['message' => 'Happy Hour Deal not found!']);
            }
    
            // Load happy hour products for this deal (once)
            $happy_deal_products = DB::table('happy_hours_products')
                ->where('happy_hour_id', $deal_id)
                ->select('product_id', 'discount', 'discount_type', 'max_order_qty')
                ->get();
                

            $product_ids = $happy_deal_products->pluck('product_id')->toArray();
    
            // Pagination list
            $products = Product::where('branch_id', $deal->branch_id)
                ->whereIn('id', $product_ids)
                ->paginate(Helpers::pagination_limit());
    
            // Maps for quick lookup in blade if you want (optional use)
            $discounts = $happy_deal_products->pluck('discount', 'product_id');
    
        } catch (\Exception $ex) {
            return $ex->getMessage();
        }
    
        return view('admin-views.deal.add-product-happyhour', compact('deal', 'products', 'discounts'));
    }
    
    public function select2Products(Request $request)
    {
        $branch_id = session()->get('admin_branch_id')== 'all' ? 1 : session()->get('admin_branch_id') ?? 1;
    
        $q = trim($request->get('q', ''));
        $page = (int) $request->get('page', 1);
        $perPage = 20;
    
        $query = Product::query()
            ->where('branch_id', $branch_id)
            ->where('subscribe_status', 0)
            ->active()
            ->when($q !== '', function ($qq) use ($q) {
                $qq->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                      ->orWhere('code', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->select('id', 'name', 'unit_price');
    
        $p = $query->paginate($perPage, ['*'], 'page', $page);
    
        return response()->json([
            'results' => $p->map(fn($x) => [
                'id' => $x->id,
                'text' => $x->name,
                'unit_price' => $x->unit_price,
            ]),
            'more' => $p->hasMorePages(),
        ]);
    }


    
    
    // public function add_product_happy_submit(Request $request, $deal_id)
    // {
        
    //     $this->validate($request, [
    //         'product_id' => 'required'
    //     ]);
    //     if (in_array('all_products', $request->product_id)) {
    //         // If "all_products" is present, return all products
    //         $product_ids = Product::where('subscribe_status',0)->pluck('id');
    //     } else {
    //         // Otherwise, return only the selected products
    //         $product_ids = Product::where('subscribe_status',0)->whereIn('id', $request->product_id)->pluck('id');
    //     }
        
    //     $existing_flash_deal_product = FlashDealProduct::where('product_id', $request->product_id)->first();
                
    //     if ($existing_flash_deal_product) {
    //       return back()->withErrors([
    //             'message' => 'The product has already been added to the other deal.'
    //         ]);
    //     }
        
    //     // Check for existing products in happy_hours_products for the given deal_id
    //     $existing_happy_deal_products = DB::table('happy_hours_products')
    //         ->where('happy_hour_id', $deal_id)
    //         ->whereIn('product_id', $product_ids)
    //         ->pluck('product_id');  // Get the IDs of existing products
        
        
    //     if ($existing_happy_deal_products->isNotEmpty()) {
    //         // If some products already exist in happy_hours_products, get their names or details
    //         $existing_products = Product::whereIn('id', $existing_happy_deal_products)
    //                                     ->pluck('name');  // Assuming the product name is stored in 'name'
        
    //         // Convert the product names into a comma-separated string
    //         $existing_product_names = $existing_products->implode(', ');
        
    //         // Return an error message listing the existing products
    //         return back()->withErrors([
    //             'message' => 'The following products are already in the happy hour deal: ' . $existing_product_names
    //         ]);
    //     } else {
    //         $product_ids = $request['product_id'];
    //         $data = [];
            
    //         foreach ($product_ids as $product_id) {
    //             $product = Product::find($product_id); // or Product::where('id', $product_id)->first();
            
    //             if ($product) {
    //                 // Get the discount from the request
    //                 $discount = $request['discount'];
    //                 $discount_amount = 0;
            
    //                 // Calculate the discounted amount based on the discount type (flat or percentage)
    //                 if ($request['discount_type'] == 'percent') {
    //                     // Percentage discount
    //                     $discount_amount = \App\CPU\BackEndHelper::usd_to_currency($product->unit_price) - (\App\CPU\BackEndHelper::usd_to_currency($product->unit_price) * ($discount / 100));
    //                 } else {
    //                     // Flat discount
    //                     $discount_amount = \App\CPU\BackEndHelper::usd_to_currency($product->unit_price) - $discount;
    //                 }
            
    //                 // Check if the discount amount is greater than the sale price (unit_price)
    //                 if ($discount_amount < 0) {
    //                     // If discount amount is negative or greater than unit price, return an error message
    //                     return back()->withErrors([
    //                         'message' => 'Discount amount for product ' . $product->name . ' cannot exceed the sale price!'
    //                     ]);
    //                 }
            
    //                 // Add data to the array for inserting into the happy_hours_products table
    //                 $data[] = [
    //                     'product_id' => $product_id,
    //                     'happy_hour_id' => $deal_id,
    //                     'discount' => $request['discount'],
    //                     'discount_type' => $request['discount_type'],
    //                     'created_at' => now(),
    //                     'updated_at' => now(),
    //                     'discount_amount' => $discount_amount, 
    //                     'actual_discount' => $product['discount'],
    //                     'actual_discount_type' => $product['discount_type'],
    //                 ];
    //             }
    //         }
             
    //         DB::table('happy_hours_products')->insertOrIgnore($data);
    //         Toastr::success('Product added successfully!');
    //         return back();
    //     }
    //     // $happy_deal_products = DB::table('happy_hours_products')->where('happy_hour_id', $deal_id)->where('product_id',$request['product_id'])->first();
         
    //     // if(!isset($happy_deal_products))
    //     // {  
    //     //     try{  
                
    //     //     }catch(\Exception $ex){
    //     //         return $ex->getMessage();
    //     //     }    
    //     //     Toastr::success('Product added successfully!');
    //     //     return back();
        
           
    //     // }else{
    //     //     Toastr::info('Product already added!');
    //     //     return back();
    //     // }

    // }
    
    
    public function add_product_happy_submit(Request $request, $deal_id)
    {
        $this->validate($request, [
            'product_id' => 'required'
        ]);
    
        // Fetch deal times
        $happyHour = HappyHour::find($deal_id);
        if (!$happyHour) {
            return back()->withErrors(['message' => 'Happy Hour Deal not found!']);
        }
    
        $startDate = Carbon::parse($happyHour->start_date);
        $endDate   = Carbon::parse($happyHour->end_date);
        $startTime = Carbon::parse($happyHour->start_time);
        $endTime   = Carbon::parse($happyHour->end_time);
    
        // Normalize product ids input
        $inputProducts = (array) $request->product_id;
        $branch_id = $happyHour->branch_id;
        // Same logic: all_products or selected products
        $product_ids = in_array('all_products', $inputProducts)
            ? Product::where('subscribe_status', 0)->where('branch_id',$branch_id)->pluck('id')->toArray()
            : Product::where('subscribe_status', 0)->where('branch_id',$branch_id)->whereIn('id', $inputProducts)->pluck('id')->toArray();
    
        if (empty($product_ids)) {
            return back()->withErrors(['message' => 'No products found to add.']);
        }
    
        // Load all products once (removes N+1 Product::find)
        $products = Product::whereIn('id', $product_ids)
            ->select('id', 'name', 'unit_price', 'discount', 'discount_type')
            ->get()
            ->keyBy('id');
    
        // ---------------------------
        // 1) Check overlapping Flash Deals (bulk)
        // ---------------------------
        $conflictingFlash = FlashDealProduct::whereIn('product_id', $product_ids)
            ->whereHas('flashDeal', function ($query) use ($deal_id, $startDate, $endDate, $startTime, $endTime, $branch_id) {
                $query->where('id', '!=', $deal_id)
                    ->where('branch_id',$branch_id)
                    ->where(function ($q) use ($startDate, $endDate) {
                        $q->whereDate('start_date', '<=', $endDate)
                          ->whereDate('end_date', '>=', $startDate);
                    })
                    ->where(function ($q) use ($startTime, $endTime) {
                        $q->whereTime('temp_start_time', '<=', $endTime)
                          ->whereTime('temp_end_time', '>=', $startTime);
                    });
            })
            ->select('product_id')
            ->first();
    
        if ($conflictingFlash) {
            $name = $products[$conflictingFlash->product_id]->name ?? ('ID: ' . $conflictingFlash->product_id);
            return back()->withErrors([
                'message' => 'Product ' . $name . ' is already in another Deal of the Day during this time.'
            ]);
        }
    
        // ---------------------------
        // 2) Check overlapping Happy Hours (bulk)
        // ---------------------------
        $conflictingHappy = HappyHourProduct::whereIn('product_id', $product_ids)
            ->whereHas('happyHour', function ($query) use ($deal_id, $startDate, $endDate, $startTime, $endTime, $branch_id) {
                $query->where('id', '!=', $deal_id)
                    ->where('branch_id',$branch_id)
                    ->where(function ($q) use ($startDate, $endDate) {
                        $q->whereDate('start_date', '<=', $endDate)
                          ->whereDate('end_date', '>=', $startDate);
                    })
                    ->where(function ($q) use ($startTime, $endTime) {
                        $q->whereTime('start_time', '<=', $endTime)
                          ->whereTime('end_time', '>=', $startTime);
                    });
            })
            ->select('product_id')
            ->first();
    
        if ($conflictingHappy) {
            $name = $products[$conflictingHappy->product_id]->name ?? ('ID: ' . $conflictingHappy->product_id);
            return back()->withErrors([
                'message' => 'Product ' . $name . ' is already in another Happy Hour during this time.'
            ]);
        }
    
        // ---------------------------
        // Existing happy hour check (for current deal only) - same logic
        // ---------------------------
        $existing_products = DB::table('happy_hours_products')
            ->where('branch_id',$branch_id)
            ->where('happy_hour_id', $deal_id)
            ->whereIn('product_id', $product_ids)
            ->pluck('product_id');
    
        if ($existing_products->isNotEmpty()) {
            // avoid extra query (use loaded products)
            $names = collect($existing_products)->map(function ($id) use ($products) {
                return $products[$id]->name ?? $id;
            })->implode(', ');
    
            return back()->withErrors([
                'message' => 'The following products are already in the happy hour deal: ' . $names
            ]);
        }
    
        // ---------------------------
        // Now insert (same logic, optimized)
        // ---------------------------
        $data = [];
    
        // keep request values same behavior
        $reqDiscountType = $request->discount_type;  // flat/percent/Offer_price
        $reqDiscount     = $request->discount;       // can be null
        $maxQty          = $request->max_order_quantity;
    
        foreach ($product_ids as $product_id) {
            $product = $products[$product_id] ?? null;
            if (!$product) continue;
    
            // same meaning as earlier
            $discountType = $reqDiscountType;
            $discount     = $reqDiscount;
    
            // Compute discount amount (same formula, but without currency helper)
            $unitPrice = (float) $product->unit_price;
    
            $discount_amount = ($discountType == 'percent')
                ? ($unitPrice * (1 - ((float)$discount / 100)))
                : ($unitPrice - (float)$discount);
    
            if ($discount_amount < 0) {
                return back()->withErrors([
                    'message' => 'Discount amount for product ' . $product->name . ' cannot exceed the sale price!'
                ]);
            }
    
            // Offer price logic (same)
            if ($reqDiscountType == 'Offer_price') {
                $product_price = (float) $request->product_price;
                $offer_price   = (float) $request->offer_price;
    
                if ($offer_price >= $product_price) {
                    return back()->withErrors([
                        'message' => 'The Offer Price should be less than the Product Price.'
                    ]);
                }
    
                $discount = $product_price - $offer_price;
                $discount_amount = $offer_price;
    
                // same end result as your code: store type as flat
                $discountType = 'flat';
            }
    
            $data[] = [
                'product_id'            => $product_id,
                'happy_hour_id'         => $deal_id,
                'discount'              => $discount,
                'discount_type'         => $discountType,
                'discount_amount'       => $discount_amount,
                'actual_discount'       => $product->discount,
                'actual_discount_type'  => $product->discount_type,
                'max_order_qty'         => $maxQty,
                'created_at'            => now(),
                'updated_at'            => now(),
                'branch_id'             => $branch_id
            ];
        }
    
        DB::table('happy_hours_products')->insertOrIgnore($data);
    
        Toastr::success('Product(s) added successfully!');
        return back();
    }

    
    
    // 16-07-2025
    // public function add_product_happy_submit(Request $request, $deal_id)
    // {
    //     $this->validate($request, [
    //         'product_id' => 'required'
    //     ]);
    
    //     // Fetch deal times
    //     $happyHour = HappyHour::find($deal_id);
    //     if (!$happyHour) {
    //         return back()->withErrors(['message' => 'Happy Hour Deal not found!']);
    //     }
    
    //     $startDate = Carbon::parse($happyHour->start_date);
    //     $endDate = Carbon::parse($happyHour->end_date);
    //     $startTime = Carbon::parse($happyHour->start_time);
    //     $endTime = Carbon::parse($happyHour->end_time);
    
    //     $product_ids = in_array('all_products', $request->product_id)
    //         ? Product::where('subscribe_status', 0)->pluck('id')
    //         : Product::where('subscribe_status', 0)->whereIn('id', $request->product_id)->pluck('id');
    
    //     foreach ($product_ids as $product_id) {
    //         // 1. Check overlapping Flash Deals
    //         $conflictingFlashDeal = FlashDealProduct::where('product_id', $product_id)
    //             ->whereHas('flashDeal', function ($query) use ($deal_id, $startDate, $endDate, $startTime, $endTime) {
    //                 $query->where('id', '!=', $deal_id)
    //                     ->where(function ($q) use ($startDate, $endDate) {
    //                         $q->whereDate('start_date', '<=', $endDate)
    //                             ->whereDate('end_date', '>=', $startDate);
    //                     })->where(function ($q) use ($startTime, $endTime) {
    //                         $q->whereTime('temp_start_time', '<=', $endTime)
    //                             ->whereTime('temp_end_time', '>=', $startTime);
    //                     });
    //             })->first();
    
    //         if ($conflictingFlashDeal) {
    //             return back()->withErrors([
    //                 'message' => 'Product ' . Product::find($product_id)->name . ' is already in another Flash Deal during this time.'
    //             ]);
    //         }
    
    //         // 2. Check overlapping Happy Hours
    //         $conflictingHappyHour = HappyHourProduct::where('product_id', $product_id)
    //             ->whereHas('happyHour', function ($query) use ($deal_id, $startDate, $endDate, $startTime, $endTime) {
    //                 $query->where('id', '!=', $deal_id)
    //                     ->where(function ($q) use ($startDate, $endDate) {
    //                         $q->whereDate('start_date', '<=', $endDate)
    //                             ->whereDate('end_date', '>=', $startDate);
    //                     })->where(function ($q) use ($startTime, $endTime) {
    //                         $q->whereTime('start_time', '<=', $endTime)
    //                             ->whereTime('end_time', '>=', $startTime);
    //                     });
    //             })->first();
    
    //         if ($conflictingHappyHour) {
    //             return back()->withErrors([
    //                 'message' => 'Product ' . Product::find($product_id)->name . ' is already in another Happy Hour during this time.'
    //             ]);
    //         }
    //     }
    
    //     // Existing happy hour check (for current deal only)
    //     $existing_products = DB::table('happy_hours_products')
    //         ->where('happy_hour_id', $deal_id)
    //         ->whereIn('product_id', $product_ids)
    //         ->pluck('product_id');
    
    //     if ($existing_products->isNotEmpty()) {
    //         $names = Product::whereIn('id', $existing_products)->pluck('name')->implode(', ');
    //         return back()->withErrors([
    //             'message' => 'The following products are already in the happy hour deal: ' . $names
    //         ]);
    //     }
    
    //     // Now insert
    //     $data = [];
    //     foreach ($product_ids as $product_id) {
    //         $product = Product::find($product_id);
    //         if (!$product) continue;
    
    //         $discount = $request['discount'];
    //         $discount_amount = $request['discount_type'] == 'percent'
    //             ? \App\CPU\BackEndHelper::usd_to_currency($product->unit_price) * (1 - ($discount / 100))
    //             : \App\CPU\BackEndHelper::usd_to_currency($product->unit_price) - $discount;
    
    //         if ($discount_amount < 0) {
    //             return back()->withErrors([
    //                 'message' => 'Discount amount for product ' . $product->name . ' cannot exceed the sale price!'
    //             ]);
    //         }
    
    //         $data[] = [
    //             'product_id' => $product_id,
    //             'happy_hour_id' => $deal_id,
    //             'discount' => $discount,
    //             'discount_type' => $request['discount_type'],
    //             'discount_amount' => $discount_amount,
    //             'actual_discount' => $product->discount,
    //             'actual_discount_type' => $product->discount_type,
    //             'created_at' => now(),
    //             'updated_at' => now(),
    //         ];
    //     }
    
    //     DB::table('happy_hours_products')->insertOrIgnore($data);
    //     Toastr::success('Product(s) added successfully!');
    //     return back();
    // }
    
    public function delete_happy_product(Request $request)
    {
        DB::table('happy_hours_products')->where('product_id', $request->id)->delete();

        return response()->json();
    }
    
    public function happy_hour_edit($deal_id)
    {
        try{
            $deal = HappyHour::withoutGlobalScope('translate')->find($deal_id); 
            return view('admin-views.deal.happyhour-update', compact('deal'));
        }catch(\Exception $ex){
                return $ex->getMessage();
        }  
      
    }
    
    public function update_happy(Request $request, $deal_id)
    {
        $now = Carbon::now();
        $deal = HappyHour::find($deal_id);
        if ($request->hasFile('image')) {
            
            $deal['banner'] = ImageManager::update('deal/', $deal['banner'], 'png', $request->file('image'));
        }
        
        $slots = DB::table('happy_hours')->where('id', '!=', $deal_id)->latest()->get(['start_time', 'end_time']);
        $start_time = $request->start_time;
        $end_time = $request->end_time;
        foreach ($slots as $slot) {
            $exist_start = date('Y-m-d H:i:s', strtotime($slot->start_time));
            $exist_end = date('Y-m-d H:i:s', strtotime($slot->end_time));
            
            if(($start_time >= $exist_start && $start_time <= $exist_end) || ($end_time >= $exist_start && $end_time <= $exist_end)) {
                Toastr::error(translate('Time slot overlaps with existing timeslot...'));
                return back();
            }
            if(($exist_start >= $start_time && $exist_start <= $end_time) || ($exist_end >= $start_time && $exist_end <= $end_time)) {
                Toastr::error(translate('Time slot overlaps with existing timeslot!!!'));
                return back();
            }
        }
        
        foreach ($request->title as $index => $title) {
            // Check for duplicate title in any language, excluding the current deal being updated
            $existingDeal = DB::table('happy_hours')
                ->whereRaw('LOWER(title) = ?', [strtolower($title)])
                ->where('start_time', '<=', $now)
                ->where('end_time', '>=', $now)
                ->where('id', '!=', $deal_id)  // Exclude current record
                ->first();
    
            if ($existingDeal) {
                Toastr::error(translate('Title already exists!'));
                return back();
            }
        }
        
        DB::table('happy_hours')->where(['id' => $deal_id])->update([
            'title' => $request['title'][array_search('en', $request->lang)],
            'start_date' => $request['start_date'],
            'end_date' => $request['end_date'],
            'background_color' => $request['background_color'],
            'text_color' => $request['text_color'],
            'banner' => $deal['banner'],
            'slug' => Str::slug($request['title'][array_search('en', $request->lang)]),
            'featured' => $request['featured'] == 'on' ? 1 : 0,
            'deal_type' => $request['deal_type'] == 'happy_hours' ? 'happy_hours' : 'happy_hours',
            // 'deal_type'        => $request['feature_deal'] == 2 ? 2 : 0,
            'status' => $deal['status'],
            'updated_at' => now(),
            'start_time' => $request['start_time'],
            'end_time' => $request['end_time'],
        ]);

        foreach ($request->lang as $index => $key) {
            if ($request->title[$index] && $key != 'en') {
                Translation::updateOrInsert(
                    ['translationable_type' => 'App\Model\HappyHour',
                        'translationable_id' => $deal_id,
                        'locale' => $key,
                        'key' => 'title'],
                    ['value' => $request->title[$index]]
                );
            }
        }

        Toastr::success('Deal updated successfully!');
        return back();
    }
    
    
    public function order_value_promo_index(Request $request)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $query_param = [];
        $search = $request->input('search');
    
        // Build OrderValuePromo query with optional search
        $order_value_promo = OrderValuePromo::query();
    
        if ($search) {
            $query_param = ['search' => $search];
            $keywords = explode(' ', $search);
    
            $order_value_promo->where(function ($q) use ($keywords) {
                foreach ($keywords as $word) {
                    $q->where('title', 'like', "%{$word}%");
                }
            });
        }
       $current_time = now();
        DB::table('order_value_promos')
        ->where('end_time', '<', $current_time)
        ->update(['status' => 0]);
        $order_value_promo = $order_value_promo->with('branch')
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
            ->paginate(Helpers::pagination_limit())
            ->appends($query_param);
    
        // Get eligible free products
        $free_products = Product::where('free_product_status', 1)
            ->where('status', 1)
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                $query->where('branch_id', $branch_id);
            })
            ->when($branch_id === 'all', function ($query) {
                $query->where('branch_id', 1);
            })
            ->get();
    
        // Pass both to view
        return view('admin-views.deal.ordervaluepromo-index', compact('order_value_promo', 'search', 'free_products'));
    }

    public function order_value_promo_submit(Request $request)
    {
       $request->validate([
            'title'         => 'required|array|min:1',  
            'order_value'   => 'required|numeric|min:0',
            'order_limit'   => 'required|numeric',
            'free_products' => 'required|array|min:1',
            'start_time'    => 'required|date',
            'end_time'      => 'required|date',
            'quantity'      => 'required|integer|min:1',
        ], [
            'title.required'         => translate('Please enter the Tittle.'),  
            'order_value.required'   => translate('Please Enter the Bill value.'), 
            'order_limit.required'   => translate('Please Enter Order limit.'),  
            'free_products.required' => translate('Please select a free product.'),
            'start_time.required'    => translate('Please Select Start time.'), 
            'end_time.required'      => translate('Please Select End time.'), 
            'quantity.required'      => translate('Please Enter the Quantity.'), 
        ]);
        
        $now = Carbon::now();
        try{
            $current_time = date('Y-m-d H:i:s');

            
            
                $branch_id = session()->get('admin_branch_id') == 'all' ? 1 : session()->get('admin_branch_id') ?? 1;
                $start_time = $request->start_time;
                $end_time = $request->end_time;
               
                $product_ids = $request['free_products'];
                sort($product_ids);  
                $product_ids_json = json_encode($product_ids); 
                   
               $query = DB::table('order_value_promos')
                ->where('order_value',$request['order_value'])
                ->where('branch_id', $branch_id)
                ->whereDate('start_time', '<=', date('Y-m-d'))
                ->whereDate('end_time', '>=', date('Y-m-d'))
                ->whereTime('start_time', '<=', date('H:i:s'))
                ->whereTime('end_time', '>=', date('H:i:s'))
                ->where(function($q) use ($product_ids) {
                    foreach ($product_ids as $id) {
                        $q->orWhereRaw('JSON_CONTAINS(product_id, ?)', [json_encode([$id])]);
                    }
                });
                $exists = $query->exists();
              
                if ($exists) {
                    Toastr::error(translate('"Amount already applied with a different order value'));
                    return back();
                    
                }
                
                
                foreach ($request->title as $index => $title) {
                   
                    $existingDeal = DB::table('order_value_promos')
                        ->where('branch_id', $branch_id)
                        ->whereDate('start_time', '<=', date('Y-m-d'))
                        ->whereDate('end_time', '>=', date('Y-m-d'))
                        ->whereTime('start_time', '<=', date('H:i:s'))
                        ->whereTime('end_time', '>=', date('H:i:s'))
                        ->whereRaw('LOWER(title) = ?', [strtolower($title)])
                        ->first();
                    
                    if ($existingDeal) {
                        Toastr::error(translate('Title already exists!'));
                        return back();
                    }
                }
                
            
           
           
            $order_promo_id = DB::table('order_value_promos')->insertGetId([
                'title' => $request['title'][array_search('en', $request->lang)],  
                'order_value' => $request['order_value'],
                'order_limit' => $request['order_limit'],
                'product_id'  => json_encode($request['free_products']),
                'start_time'  => $request['start_time'],
                'end_time'    => $request['end_time'],
                'quantity'    => $request['quantity'],
                'status'      => 0,
                'created_at'  => now(),
                'updated_at'  => now(),
                'branch_id'   => $branch_id,
            ]);
    
            if($order_promo_id) {
                foreach ($request->lang as $index => $key) {
                    if ($request->title[$index] && $key != 'en') {
                        Translation::updateOrInsert(
                            ['translationable_type' => 'App\Model\OrderValuePromo',
                                'translationable_id' => $order_promo_id,
                                'locale' => $key,
                                'key' => 'title'],
                            ['value' => $request->title[$index]]
                        );
                    }
                }
            }
    
            Toastr::success('Deal added successfully!');
            return back();
        } catch(\Exception $ex){
           
            return $ex->getMessage();
        }
        
    }
    
    public function order_promo_edit($deal_id)
    {
        
        try{
            $deal = OrderValuePromo::withoutGlobalScope('translate')->find($deal_id); 
            // return $deal;
            return view('admin-views.deal.ordervaluepromo-update', compact('deal'));
        }catch(\Exception $ex){
                return $ex->getMessage();
        }  
      
    }
    
    public function update_order_promo(Request $request, $deal_id)
    {
       
            $request->validate([
            'title'         => 'required|array|min:1', 
            'lang'          => 'required|array|min:1',
            'order_value'   => 'required|numeric|min:0',
            'order_limit'   => 'required|numeric',
            'free_products' => 'required|array|min:1',
            'start_time'    => 'required|date',
            'end_time'      => 'required|date',
            'quantity'      => 'required|integer|min:1',
        ], [
            'title.required'         => translate('Please enter the Tittle.'),  
            'order_value.required'   => translate('Please Enter the Bill value.'), 
            'order_limit.required'   => translate('Please Enter the Order limit.'),  
            'free_products.required' => translate('Please select a free product.'),
            'start_time.required'    => translate('Please select Start time.'), 
            'end_time.required'      => translate('Please select End time.'), 
            'quantity.required'      => translate('Please Enter the Quantity.'), 
        ]);
//   return $deal_id;
        try { 
        //      $deal = FlashDeal::find($deal_id);
    
        // if (!$deal) {
        //     Toastr::error('Deal not found.');
        //     return back();
        // }
        $branch_id = session()->get('admin_branch_id') == 'all' ? 1 : session()->get('admin_branch_id') ?? 1;
        $start_time = $request->start_time;
        $end_time = $request->end_time;
        $dealType = $request->deal_type;
        $title = $request['title'][array_search('en', $request->lang)];
     
        // Check for duplicate title (excluding current deal)
        $existingDeal = DB::table('order_value_promos')
            ->where('id', '!=', $deal_id)
            ->where('branch_id', $branch_id)
            ->whereDate('start_time', '<=', date('Y-m-d'))
            ->whereDate('end_time', '>=', date('Y-m-d'))
            ->whereTime('start_time', '<=', date('H:i:s'))
            ->whereTime('end_time', '>=', date('H:i:s'))
            ->where('title', $title) 
            ->exists();
    
        if ($existingDeal) {
            Toastr::error(translate('A Deal with this Title already exists.'));
            return back();
        }
       
        //   $product_ids = $request['free_products'];
        //     sort($product_ids);  
        //     $product_ids_json = json_encode($product_ids); 
               
        //   $query = DB::table('order_value_promos')
        //     ->where('order_value',$request['order_value'])
        //     ->where(function($q) use ($product_ids) {
        //         foreach ($product_ids as $id) {
        //             $q->orWhereRaw('JSON_CONTAINS(product_id, ?)', [json_encode([$id])]);
        //         }
        //     });
            // $exists = $query->exists();
          
            // if ($exists) {
            //     Toastr::error(translate('"Amount already applied with a different order value'));
            //     return back();
                
            // }
        
        
        
        
     
        // Check for overlapping deals only if dates are provided
        // if (!empty($start_time) && !empty($end_time)) {
        //     $start_time_parsed = Carbon::parse($start_time);
        //     $end_time_parsed = Carbon::parse($end_time);
    
        //     $overlappingDeals = DB::table('order_value_promos')
        //         ->where('id', '!=', $deal_id) 
        //         ->where(function ($query) use ($start_time_parsed, $end_time_parsed) {
        //             $query->where('start_time', '<=', $end_time_parsed)
        //                   ->where('end_time', '>=', $start_time_parsed);
        //         })
        //         ->get();
    
        //     foreach ($overlappingDeals as $existing) {
        //         if (!empty($existing->start_date) && !empty($existing->end_time)) {
        //             $existing_start = Carbon::parse($existing->start_time);
        //             $existing_end = Carbon::parse($existing->end_time);
    
        //             $existing_start_time = $existing_start->format('H:i');
        //             $existing_end_time = $existing_end->format('H:i');
        //             $new_start_time = $start_time_parsed->format('H:i');
        //             $new_end_time = $end_time_parsed->format('H:i');
    
        //             if (
        //                 $existing_start_time < $new_end_time &&
        //                 $existing_end_time > $new_start_time
        //             ) {
        //                 Toastr::error(translate('The selected date and time range overlaps with an existing slot.'));
        //                 return back();
        //             }
        //         }
        //     }
        // }
            
            
            
            foreach ($request->title as $index => $title) {
                $existingDeal = DB::table('order_value_promos')
                    ->whereRaw('LOWER(title) = ?', [strtolower($title)])
                    ->where('id', '!=', $deal_id)
                    ->where('branch_id', $branch_id)
                    ->whereDate('start_time', '<=', date('Y-m-d'))
                    ->whereDate('end_time', '>=', date('Y-m-d'))
                    ->whereTime('start_time', '<=', date('H:i:s'))
                    ->whereTime('end_time', '>=', date('H:i:s'))
                    ->first();
    
                if ($existingDeal) {
                    Toastr::error(translate('Title already exists!'));
                    return back();
                }
            }
    
            // Update the main promo record
            DB::table('order_value_promos')->where('id', $deal_id)->update([
                'title' => $request['title'][array_search('en', $request->lang)],
                'order_value' => $request['order_value'],
                'order_limit' => $request['order_limit'],
                'product_id'  => json_encode($request['free_products']),
                'start_time'  => $request['start_time'],
                'end_time'    => $request['end_time'],
                'quantity'    => $request['quantity'],
                'updated_at'  => now(),
            ]);
    
            // Update translations
            foreach ($request->lang as $index => $key) {
                if ($request->title[$index] && $key != 'en') {
                    Translation::updateOrInsert(
                        [
                            'translationable_type' => 'App\Model\OrderValuePromo',
                            'translationable_id'   => $deal_id,
                            'locale'               => $key,
                            'key'                  => 'title',
                        ],
                        ['value' => $request->title[$index]]
                    );
                }
            }
    
            Toastr::success(translate('Deal updated successfully!'));
            return back();
    
        } catch (\Exception $ex) {
            return $ex->getMessage();
        }
        
    }
    public function order_value_status(Request $request)
    {  
        OrderValuePromo::where(['id' => $request['id']])->update([
            'status' => $request['status'],
        ]);
        return response()->json(['success' => 1,], 200);
    }
    
   public function delete_order_value_product(Request $request)
    {
        try {
            DB::table('order_value_promos')->where('id', $request->id)->delete();
    
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    
    public function add_product_order_value_promo($deal_id)
    {
   
        try { 
            $order_value_products = DB::table('order_value_products')
                ->where('order_value_promo_id', $deal_id)
                ->select('product_id', 'discount')
                ->get();
          return $order_value_products;
            $product_ids = isset($order_value_products) ? $order_value_products->pluck('product_id') : [];
            $products = Product::whereIn('id', $product_ids)->paginate(Helpers::pagination_limit());
     
            $discounts = $order_value_products->pluck('discount', 'product_id');
         
    
            $deal = HappyHour::with(['products.product'])->where('id', $deal_id)->first();
        } catch (\Exception $ex) {
            return $ex->getMessage();
        }
    
        return view('admin-views.deal.add-product-happyhour', compact('deal', 'products', 'discounts'));
    }
    
       public function anniversary_discount_index(Request $request)
    {
        $query_param = [];
    
        $anniversary = AnniversaryDiscount::query()
            ->leftJoin('corporate_coupons', 'anniversary_discounts.corporate_id', '=', 'corporate_coupons.id')
            ->select('anniversary_discounts.*', 'corporate_coupons.corporate_name'); // select needed fields
    
        $corporate_coupons = CorporateCoupon::get();
    
        $search = $request->search ?? null;
    
        if ($request->has('search')) {
            $key = explode(' ', $search);
            $anniversary->where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->where('anniversary_discounts.offer_name', 'like', "%{$value}%")
                      ->orWhere('corporate_coupons.corporate_name', 'like', "%{$value}%");
                }
            });
            $query_param = ['search' => $search];
        }
    
        $anniversary = $anniversary->latest('anniversary_discounts.id')
            ->paginate(Helpers::pagination_limit())
            ->appends($query_param);
    
        return view('admin-views.deal.annivesary-dicount-index', compact('anniversary', 'corporate_coupons', 'search'));
    }
 
        
    public function add_anniversary(Request $request)
    {
       
        try {
            
            $exists = AnniversaryDiscount::where('offer_name', $request->offer_name)->exists();
            if ($exists) {
                
                Toastr::error(translate('Offer name already exists!')); 
                return back();  
            }
            
            
            $start = $request->start_time;
            $end   = $request->end_time;
    
            $overlapExists = AnniversaryDiscount::where('customer_type', $request->customer_type)
                ->where(function ($q) use ($start, $end) {
                    $q->whereBetween('start_time', [$start, $end]) // existing start within new range
                      ->orWhereBetween('end_time', [$start, $end]) // existing end within new range
                      ->orWhere(function ($q2) use ($start, $end) {
                          $q2->where('start_time', '<=', $start)
                             ->where('end_time', '>=', $end); // existing fully covers new range
                      });
                })
                ->exists();
    
            if ($overlapExists) {
                Toastr::error(translate('Another discount already exists for this customer type within the selected date range!'));
                return back();
            }

            
            $data = new AnniversaryDiscount();
           
            $data->offer_name = $request['offer_name'];
            $data->customer_type = $request['customer_type'];
            $data->discount_type = $request['discount_type'] == 'flat' ? 'amount' : 'percentage'; 
            if ($request['discount_type'] === 'flat') {
                $data->discount_amount = $request['discount_amount'];
            } elseif ($request['discount_type'] === 'percent') {
                $data->discount_amount = $request['discount_percentage'];
            } else {
                $data->discount_amount = 0;  
            } 
            $data->start_time = $request['start_time'];
            $data->end_time = $request['end_time'];
            $data->corporate_id = $request['customer_type'];
            $data->created_at = now();
            $data->updated_at = now();
            
        
            $data->save();
     
            Toastr::success(translate('Anniversary Discount created successfully!'));
            return back();
    
        } catch (\Exception $ex) {
             
             return ($ex->getMessage());
        } 
    }
    
    public function edit_anniversary_discount(Request $request)
    {
        //  return $request;
        $anniversary = AnniversaryDiscount::where('id', $request->id)->get()->first();
        
        $corporate_coupons = CorporateCoupon::get();
       
    
        return view('admin-views.deal.edit-annivesary-dicount-index',compact('anniversary','corporate_coupons',));
    }
    
    public function delete_anniversary_discount(Request $request)
    {
        // return $id;
        $deleted = AnniversaryDiscount::where('id', $request->id)->delete();
    
        if ($deleted) {
            Toastr::success(translate('Record deleted successfully'));
        } else {
            Toastr::error(translate('Failed to delete record'));
        }
    
        return back();
    }
     

    public function update_anniversary_discount(Request $request)
    {
        try {
            $data = AnniversaryDiscount::find($request->id);
    
            if (!$data) {
                return response()->json(['success' => false, 'message' => 'Record not found.']);
            }
    
            // Check duplicate offer name (exclude current record)
            $duplicate = AnniversaryDiscount::where('offer_name', $request->offer_name)
                ->where('id', '!=', $request->id)
                ->exists();
    
            if ($duplicate) {
                return response()->json(['success' => false, 'message' => 'Offer name already exists.']);
            }
    
            $start = $request->start_time;
            $end   = $request->end_time;
    
            // Check overlapping date ranges (exclude current record)
            $overlapExists = AnniversaryDiscount::where('customer_type', $request->customer_type)
                ->where('id', '!=', $request->id)
                ->where(function ($q) use ($start, $end) {
                    $q->whereBetween('start_time', [$start, $end]) // existing start within new range
                      ->orWhereBetween('end_time', [$start, $end]) // existing end within new range
                      ->orWhere(function ($q2) use ($start, $end) {
                          $q2->where('start_time', '<=', $start)
                             ->where('end_time', '>=', $end); // existing fully covers new range
                      });
                })
                ->exists();
    
            if ($overlapExists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Another discount already exists for this customer type within the selected date range!'
                ]);
            }
    
            // Update fields
            $data->offer_name    = $request->offer_name;
            $data->customer_type = $request->customer_type;
            $data->discount_type = $request->discount_type; // keep same as frontend: flat/percent
    
            if ($request->discount_type === 'flat') {
                $data->discount_amount = $request->discount_amount;
            } elseif ($request->discount_type === 'percent') {
                $data->discount_amount = $request->discount_percentage;
            } else {
                $data->discount_amount = 0;
            }
    
            $data->start_time   = $start;
            $data->end_time     = $end;
            $data->corporate_id = $request->customer_type;
    
            if ($data->save()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Anniversary Discount updated successfully!'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Update failed.'
                ]);
            }
    
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => $ex->getMessage()]);
        }
    }
    
    
}
