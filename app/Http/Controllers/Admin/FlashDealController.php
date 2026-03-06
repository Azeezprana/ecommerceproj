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

class FlashDealController extends Controller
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
    
    
}