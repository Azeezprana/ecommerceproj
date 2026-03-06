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

class DealController extends Controller
{
    public function flash_index(Request $request)
    {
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
        $flash_deal = $flash_deal->latest()->paginate(Helpers::pagination_limit())->appends($query_param);

        return view('admin-views.deal.flash-index', compact('flash_deal', 'search'));
    }

    public function flash_submit(Request $request)
    {
        $flash_deal_id = DB::table('flash_deals')->insertGetId([
            'title' => $request['title'][array_search('en', $request->lang)],
            'start_date' => $request['start_date'],
            'end_date' => $request['end_date'],
            'background_color' => $request['background_color'],
            'text_color' => $request['text_color'],
            'banner' => $request->has('image') ? ImageManager::upload('deal/', 'png', $request->file('image')) : 'def.png',
            'slug' => Str::slug($request['title'][array_search('en', $request->lang)]),
            'featured' => $request['featured'] == 1 ? 1 : 0,
            'deal_type' => $request['deal_type'] == 'flash_deal' ? 'flash_deal' : 'feature_deal',
            'status' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if($flash_deal_id) {
            foreach ($request->lang as $index => $key) {
                if ($request->title[$index] && $key != 'en') {
                    Translation::updateOrInsert(
                        ['translationable_type' => 'App\Model\FlashDeal',
                            'translationable_id' => $flash_deal_id,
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

    public function update(Request $request, $deal_id)
    {
        $deal = FlashDeal::find($deal_id);
        if ($request->image) {
            $deal['banner'] = ImageManager::update('deal/', $deal['banner'], 'png', $request->file('image'));
        }

        DB::table('flash_deals')->where(['id' => $deal_id])->update([
            'title' => $request['title'][array_search('en', $request->lang)],
            'start_date' => $request['start_date'],
            'end_date' => $request['end_date'],
            'background_color' => $request['background_color'],
            'text_color' => $request['text_color'],
            'banner' => $deal['banner'],
            'slug' => Str::slug($request['title'][array_search('en', $request->lang)]),
            'featured' => $request['featured'] == 'on' ? 1 : 0,
            'deal_type' => $request['deal_type'] == 'flash_deal' ? 'flash_deal' : 'feature_deal',
            // 'deal_type'        => $request['feature_deal'] == 2 ? 2 : 0,
            'status' => $deal['status'],
            'updated_at' => now(),
        ]);

        foreach ($request->lang as $index => $key) {
            if ($request->title[$index] && $key != 'en') {
                Translation::updateOrInsert(
                    ['translationable_type' => 'App\Model\FlashDeal',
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

    public function status_update(Request $request)
    {

        FlashDeal::where(['status' => 1])->where(['deal_type' => 'flash_deal'])->update(['status' => 0]);
        FlashDeal::where(['id' => $request['id']])->update([
            'status' => $request['status'],
        ]);
        return response()->json([
            'success' => 1,
        ], 200);
    }

    public function feature_status(Request $request)
    {

        FlashDeal::where(['status' => 1])->where(['deal_type' => 'feature_deal'])->update(['status' => 0]);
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
        $flash_deals = $flash_deals->latest()->paginate(Helpers::pagination_limit())->appends($query_param);
        return view('admin-views.deal.feature-index', compact('flash_deals', 'search'));
    }

    public function add_product($deal_id)
    {
        $flash_deal_products = FlashDealProduct::where('flash_deal_id', $deal_id)->pluck('product_id');

        $products = Product::whereIn('id', $flash_deal_products)->paginate(Helpers::pagination_limit());

        $deal = FlashDeal::with(['products.product'])->where('id', $deal_id)->first();

        return view('admin-views.deal.add-product', compact('deal', 'products','flash_deal_products'));
    }

    public function add_product_submit(Request $request, $deal_id)
    {
        $this->validate($request, [
            'product_id' => 'required'
        ]);
        $flash_deal_products = FlashDealProduct::where('flash_deal_id', $deal_id)->where('product_id',$request['product_id'])->first();

        if(!isset($flash_deal_products))
        {
            DB::table('flash_deal_products')->insertOrIgnore([
                'product_id' => $request['product_id'],
                'flash_deal_id' => $deal_id,
                'discount' => $request['discount'],
                'discount_type' => $request['discount_type'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            Toastr::success('Product added successfully!');
            return back();
        }else{
            Toastr::info('Product already added!');
            return back();
        }

    }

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
            
            $happy_deals = $happy_deals->withCount('products')->paginate(Helpers::pagination_limit())->appends($query_param);
            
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
            $start_time = $request->start_time;
            $end_time = $request->end_time;
            
            foreach ($request->title as $index => $title) {
                // Check for duplicate title in any language
                $existingDeal = DB::table('happy_hours')
                    ->whereRaw('LOWER(title) = ?', [strtolower($title)])
                    ->first();
                
                if ($existingDeal) {
                    Toastr::error(translate('Title already exists!'));
                    return back();
                }
            }
            
            $slots = DB::table('happy_hours')->latest()->get(['start_time', 'end_time']);
            foreach ($slots as $slot) {
                $exist_start = date('H:i', strtotime($slot->start_time));
                $exist_end = date('H:i', strtotime($slot->end_time));
                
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
            $happy_deal_products = DB::table('happy_hours_products')
                ->where('happy_hour_id', $deal_id)
                ->select('product_id', 'discount')
                ->get();
     
            $product_ids = isset($happy_deal_products) ? $happy_deal_products->pluck('product_id') : [];
            $products = Product::whereIn('id', $product_ids)->paginate(Helpers::pagination_limit());
     
            $discounts = $happy_deal_products->pluck('discount', 'product_id');
         
    
            $deal = HappyHour::with(['products.product'])->where('id', $deal_id)->first();
        } catch (\Exception $ex) {
            return $ex->getMessage();
        }
    
        return view('admin-views.deal.add-product-happyhour', compact('deal', 'products', 'discounts'));
    }
    
    
    public function add_product_happy_submit(Request $request, $deal_id)
    {
        
        $this->validate($request, [
            'product_id' => 'required'
        ]);
        if (in_array('all_products', $request->product_id)) {
            // If "all_products" is present, return all products
            $product_ids = Product::where('subscribe_status',0)->pluck('id');
        } else {
            // Otherwise, return only the selected products
            $product_ids = Product::where('subscribe_status',0)->whereIn('id', $request->product_id)->pluck('id');
        }
        
        // Check for existing products in happy_hours_products for the given deal_id
        $existing_happy_deal_products = DB::table('happy_hours_products')
            ->where('happy_hour_id', $deal_id)
            ->whereIn('product_id', $product_ids)
            ->pluck('product_id');  // Get the IDs of existing products
        
        
        if ($existing_happy_deal_products->isNotEmpty()) {
            // If some products already exist in happy_hours_products, get their names or details
            $existing_products = Product::whereIn('id', $existing_happy_deal_products)
                                        ->pluck('name');  // Assuming the product name is stored in 'name'
        
            // Convert the product names into a comma-separated string
            $existing_product_names = $existing_products->implode(', ');
        
            // Return an error message listing the existing products
            return back()->withErrors([
                'message' => 'The following products are already in the happy hour deal: ' . $existing_product_names
            ]);
        } else {
            $product_ids = $request['product_id'];
            $data = [];
            
            foreach ($product_ids as $product_id) {
                $product = Product::find($product_id); // or Product::where('id', $product_id)->first();
            
                if ($product) {
                    // Get the discount from the request
                    $discount = $request['discount'];
                    $discount_amount = 0;
            
                    // Calculate the discounted amount based on the discount type (flat or percentage)
                    if ($request['discount_type'] == 'percent') {
                        // Percentage discount
                        $discount_amount = \App\CPU\BackEndHelper::usd_to_currency($product->unit_price) - (\App\CPU\BackEndHelper::usd_to_currency($product->unit_price) * ($discount / 100));
                    } else {
                        // Flat discount
                        $discount_amount = \App\CPU\BackEndHelper::usd_to_currency($product->unit_price) - $discount;
                    }
            
                    // Check if the discount amount is greater than the sale price (unit_price)
                    if ($discount_amount < 0) {
                        // If discount amount is negative or greater than unit price, return an error message
                        return back()->withErrors([
                            'message' => 'Discount amount for product ' . $product->name . ' cannot exceed the sale price!'
                        ]);
                    }
            
                    // Add data to the array for inserting into the happy_hours_products table
                    $data[] = [
                        'product_id' => $product_id,
                        'happy_hour_id' => $deal_id,
                        'discount' => $request['discount'],
                        'discount_type' => $request['discount_type'],
                        'created_at' => now(),
                        'updated_at' => now(),
                        'discount_amount' => $discount_amount, 
                        'actual_discount' => $product['discount'],
                        'actual_discount_type' => $product['discount_type'],
                    ];
                }
            }
             
            DB::table('happy_hours_products')->insertOrIgnore($data);
            Toastr::success('Product added successfully!');
            return back();
        }
        // $happy_deal_products = DB::table('happy_hours_products')->where('happy_hour_id', $deal_id)->where('product_id',$request['product_id'])->first();
         
        // if(!isset($happy_deal_products))
        // {  
        //     try{  
                
        //     }catch(\Exception $ex){
        //         return $ex->getMessage();
        //     }    
        //     Toastr::success('Product added successfully!');
        //     return back();
        
           
        // }else{
        //     Toastr::info('Product already added!');
        //     return back();
        // }

    }
    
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
       
        $deal = HappyHour::find($deal_id);
        if ($request->hasFile('image')) {
            
            $deal['banner'] = ImageManager::update('deal/', $deal['banner'], 'png', $request->file('image'));
        }
        
        $slots = DB::table('happy_hours')->where('id', '!=', $deal_id)->latest()->get(['start_time', 'end_time']);
        $start_time = $request->start_time;
        $end_time = $request->end_time;
        foreach ($slots as $slot) {
            $exist_start = date('H:i', strtotime($slot->start_time));
            $exist_end = date('H:i', strtotime($slot->end_time));
            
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
}
