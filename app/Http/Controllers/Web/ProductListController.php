<?php

namespace App\Http\Controllers\Web;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\Brand;
use App\Model\Category;
use App\Model\FlashDeal;
use App\Model\FlashDealProduct;
use App\Model\OrderDetail;
use App\Model\Product;
use App\Model\Review;
use App\Model\Translation;
use App\Model\Wishlist;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use function App\CPU\translate;
use App\Model\Seo;

class ProductListController extends Controller
{
    public function products(Request $request)
    {
        $theme_name = theme_root_path();

        return match ($theme_name){
            'default' => self::default_theme($request),
            'theme_aster' => self::theme_aster($request),
            'theme_fashion' => self::theme_fashion($request),
            'theme_all_purpose' => self::theme_all_purpose($request),
        };
    }
    
    public function theme_aster_products(Request $request)
    {
        $theme_name = theme_root_path();

        return match ($theme_name){
            'default' => self::default_theme($request),
            'theme_aster' => self::theme_aster_new($request),
            'theme_fashion' => self::theme_fashion($request),
            'theme_all_purpose' => self::theme_all_purpose($request),
        };
    }

    public function default_theme($request){
        $request['sort_by'] == null ? $request['sort_by'] == 'latest' : $request['sort_by'];

        $porduct_data = Product::active()->with(['reviews']);

        if ($request['data_from'] == 'category') {
            $products = $porduct_data->get();
            $product_ids = [];
            foreach ($products as $product) {
                foreach (json_decode($product['category_ids'], true) as $category) {
                    if ($category['id'] == $request['id']) {
                        array_push($product_ids, $product['id']);
                    }
                }
            }
            $query = $porduct_data->whereIn('id', $product_ids);
        }

        if ($request['data_from'] == 'brand') {
            $query = $porduct_data->where('brand_id', $request['id']);
        }

        if (!$request->has('data_from') || $request['data_from'] == 'latest') {
            $query = $porduct_data;
        }

        if ($request['data_from'] == 'top-rated') {
            $reviews = Review::select('product_id', DB::raw('AVG(rating) as count'))
                ->groupBy('product_id')
                ->orderBy("count", 'desc')->get();
            $product_ids = [];
            foreach ($reviews as $review) {
                array_push($product_ids, $review['product_id']);
            }
            $query = $porduct_data->whereIn('id', $product_ids);
        }

        if ($request['data_from'] == 'best-selling') {
            $details = OrderDetail::with('product')
                ->select('product_id', DB::raw('COUNT(product_id) as count'))
                ->groupBy('product_id')
                ->orderBy("count", 'desc')
                ->get();
            $product_ids = [];
            foreach ($details as $detail) {
                array_push($product_ids, $detail['product_id']);
            }
            $query = $porduct_data->whereIn('id', $product_ids);
        }

        if ($request['data_from'] == 'most-favorite') {
            $details = Wishlist::with('product')
                ->select('product_id', DB::raw('COUNT(product_id) as count'))
                ->groupBy('product_id')
                ->orderBy("count", 'desc')
                ->get();
            $product_ids = [];
            foreach ($details as $detail) {
                array_push($product_ids, $detail['product_id']);
            }
            $query = $porduct_data->whereIn('id', $product_ids);
        }

        if ($request['data_from'] == 'featured') {
            $query = Product::with(['reviews'])->active()->where('featured', 1);
        }

        if ($request['data_from'] == 'featured_deal') {
            $featured_deal_id = FlashDeal::where(['status'=>1])->where(['deal_type'=>'feature_deal'])->pluck('id')->first();
            $featured_deal_product_ids = FlashDealProduct::where('flash_deal_id',$featured_deal_id)->pluck('product_id')->toArray();
            $query = Product::with(['reviews'])->active()->whereIn('id', $featured_deal_product_ids);
        }

        if ($request['data_from'] == 'search') {
            $key = explode(' ', $request['name']);
            $product_ids = Product::where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->orWhere('name', 'like', "%{$value}%")
                        ->orWhereHas('tags',function($query)use($value){
                            $query->where('tag', 'like', "%{$value}%");
                        });
                }
            })->pluck('id');

            if($product_ids->count()==0)
            {
                $product_ids = Translation::where('translationable_type', 'App\Model\Product')
                    ->where('key', 'name')
                    ->where(function ($q) use ($key) {
                        foreach ($key as $value) {
                            $q->orWhere('value', 'like', "%{$value}%");
                        }
                    })
                    ->pluck('translationable_id');


            }

            $query = $porduct_data->WhereIn('id', $product_ids);

        }

        if ($request['data_from'] == 'discounted') {
            $query = Product::with(['reviews'])->active()->where('discount', '!=', 0);
        }

        if ($request['sort_by'] == 'latest') {
            $fetched = $query->latest();
        } elseif ($request['sort_by'] == 'low-high') {
            $fetched = $query->orderBy('unit_price', 'ASC');
        } elseif ($request['sort_by'] == 'high-low') {
            $fetched = $query->orderBy('unit_price', 'DESC');
        } elseif ($request['sort_by'] == 'a-z') {
            $fetched = $query->orderBy('name', 'ASC');
        } elseif ($request['sort_by'] == 'z-a') {
            $fetched = $query->orderBy('name', 'DESC');
        } else {
            $fetched = $query->latest();
        }

        if ($request['min_price'] != null || $request['max_price'] != null) {
            $fetched = $fetched->whereBetween('unit_price', [Helpers::convert_currency_to_usd($request['min_price']), Helpers::convert_currency_to_usd($request['max_price'])]);
        }

        $data = [
            'id' => $request['id'],
            'name' => $request['name'],
            'data_from' => $request['data_from'],
            'sort_by' => $request['sort_by'],
            'page_no' => $request['page'],
            'min_price' => $request['min_price'],
            'max_price' => $request['max_price'],
        ];

        $products = $fetched->paginate(20)->appends($data);

        if ($request->ajax()) {

            return response()->json([
                'total_product'=>$products->total(),
                'view' => view('web-views.products._ajax-products', compact('products'))->render()
            ], 200);
        }
        if ($request['data_from'] == 'category') {
            $data['brand_name'] = Category::find((int)$request['id'])->name;
        }
        if ($request['data_from'] == 'brand') {
            $brand_data = Brand::active()->find((int)$request['id']);
            if($brand_data) {
                $data['brand_name'] = $brand_data->name;
            }else {
                Toastr::warning(translate('not_found'));
                return redirect('/');
            }
        }

        return view(VIEW_FILE_NAMES['products_view_page'], compact('products', 'data'));
    }

    public function theme_aster($request){
        try{
            
        
        $branch_id = session()->get('branch_id') ?? 1;
        $customerId = Auth::guard('customer')->user()->id ?? 0;
        $request['sort_by'] == null ? $request['sort_by'] == 'latest' : $request['sort_by'];
        
        $meta_title = '';
        $meta_description = '';

        $porduct_data = Product::active()
        ->where('products.branch_id', $branch_id)
        ->withCustomerPrice($branch_id, $customerId) // ✅ ADD HERE ONLY
        ->with([
            'reviews','rating',
            'seller.shop',
            'wish_list'=>function($query){
                return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
            },
            'compare_list'=>function($query){
                return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
            }
        ]);

        $product_ids = [];
        
        if ($request['data_from'] == 'category') {
            
            $products = $porduct_data->get();
            $product_ids = [];
            foreach ($products as $product) {
                foreach (json_decode($product['category_ids'], true) as $category) {
                    if ($category['id'] == $request['id']) {
                        array_push($product_ids, $product['id']);
                    }
                }
            }
            $query = $porduct_data->whereIn('products.id', $product_ids);
        }

        if ($request->has('search_category_value') && $request['search_category_value'] != 'all') {
            $products = $porduct_data->get();
            $product_ids = [];
            foreach ($products as $product) {
                foreach (json_decode($product['category_ids'], true) as $category) {
                    if ($category['id'] == $request['search_category_value']) {
                        array_push($product_ids, $product['id']);
                    }
                }
            }
            $query = $porduct_data->whereIn('products.id', $product_ids);
        }

        if ($request['data_from'] == 'brand') {
            $query = $porduct_data->where('products.brand_id', $request['id']);
        }

        if (!$request->has('data_from') || $request['data_from'] == 'latest') {
            $query = $porduct_data;
            
            $seo = Seo::where('meta_type', 'footer_latest_products')->first();
        
            $meta_title = $seo->meta_title ?? translate('latest_products');
            $meta_description = $seo->meta_description ?? '';
            
        }

        if ($request['data_from'] == 'top-rated') {
            $reviews = Review::select('product_id', DB::raw('AVG(rating) as count'))
                ->groupBy('product_id')
                ->orderBy("count", 'desc')->get();
            $product_ids = [];
            foreach ($reviews as $review) {
                array_push($product_ids, $review['product_id']);
            }
            $query = $porduct_data->whereIn('products.id', $product_ids);
        }

        if ($request['data_from'] == 'best-selling') {
            $details = OrderDetail::with('product')
                ->select('product_id', DB::raw('COUNT(product_id) as count'))
                ->where('branch_id',$branch_id)
                ->groupBy('product_id')
                ->orderBy("count", 'desc')
                ->get();
            $product_ids = [];
            foreach ($details as $detail) {
                array_push($product_ids, $detail['product_id']);
            }
            $query = $porduct_data->whereIn('products.id', $product_ids);
        }

        if ($request['data_from'] == 'most-favorite') {
            $details = Wishlist::with('product')
                ->whereHas('product', function ($q) use ($branch_id) {
                    $q->where('branch_id', $branch_id);
                })
                ->select('product_id', DB::raw('COUNT(product_id) as count'))
                ->groupBy('product_id')
                ->orderBy("count", 'desc')
                ->get();
            $product_ids = [];
            foreach ($details as $detail) {
                array_push($product_ids, $detail['product_id']);
            }
            $query = $porduct_data->whereIn('products.id', $product_ids);
        }

        if ($request['data_from'] == 'featured') {
            
            $seo = Seo::where('meta_type', 'footer_featured_products')->first();
        
            $meta_title = $seo->meta_title ?? translate('feature_products');
            $meta_description = $seo->meta_description ?? '';
            
            $query = Product::withCustomerPrice($branch_id, $customerId) // ✅ ADD HERE ONLY
                ->with([
                'reviews','seller.shop',
                'wish_list'=>function($query){
                    return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
                },
                'compare_list'=>function($query){
                    return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
                }
            ])->active()->where('featured', 1)->where('products.branch_id',$branch_id);
        }

        if ($request['data_from'] == 'featured_deal') {

            $current_date = date('Y-m-d H:i:s');
            $currentTime = Carbon::now()->format('Y-m-d H:i:s');
            $currentTimetwo = now()->format('H:i:s');
            
            $featured_deal_id = FlashDeal::where(['status'=>1])->where(['deal_type'=>'feature_deal'])->pluck('id')->first();
            $featured_deal_product_ids = FlashDealProduct::where('flash_deal_id',$featured_deal_id)->pluck('product_id')->toArray();
            $query = Product::withCustomerPrice($branch_id, $customerId) // ✅ ADD HERE ONLY
                ->with([
                'reviews','seller.shop',
                'wish_list'=>function($query){
                    return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
                },
                'compare_list'=>function($query){
                    return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
                }
            ])
            ->whereDate('start_date', '<=', date('Y-m-d'))
                        ->whereDate('end_date', '>=', date('Y-m-d'))
                        ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTimetwo])
                        ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTimetwo])
            ->active()->where('products.branch_id',$branch_id)->whereIn('products.id', $featured_deal_product_ids);
        }

        // if ($request['data_from'] == 'search') {
        //     $key = explode(' ', $request['name']);
        //         $product_ids = Product::with([
        //             'seller.shop',
        //             'wish_list'=>function($query){
        //                 return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
        //             },
        //             'compare_list'=>function($query){
        //                 return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
        //             }
        //         ])
        //         ->where(function ($q) use ($key) {
        //             foreach ($key as $value) {
        //                 $q->orWhere('name', 'like', "%{$value}%")
        //                     ->orWhereHas('tags',function($query)use($value){
        //                         $query->where('tag', 'like', "%{$value}%");
        //                     });
        //             }
        //         })->pluck('id');

        //     if($product_ids->count()==0)
        //     {
        //         $product_ids = Translation::where('translationable_type', 'App\Model\Product')
        //             ->where('key', 'name')
        //             ->where(function ($q) use ($key) {
        //                 foreach ($key as $value) {
        //                     $q->orWhere('value', 'like', "%{$value}%");
        //                 }
        //             })
        //             ->pluck('translationable_id');
        //     }

        //     $query = $porduct_data->WhereIn('id', $product_ids);
        // }
        
        // if ($request['data_from'] == 'search') {
        //     $key = explode(' ', $request['name']);

        //     $customerId = Auth::guard('customer')->user()->id ?? 0;
            
        //     $tagMatchedProductIds = [];
        //     $nameMatchedProductIds = [];
            
        //     // First, get tag-matched product IDs
        //     foreach ($key as $value) {
        //         $matchedByTag = Product::whereHas('tags', function ($query) use ($value) {
        //             $query->where('tag', 'like', "%{$value}%");
        //         })->pluck('id')->toArray();
            
        //         $tagMatchedProductIds = array_merge($tagMatchedProductIds, $matchedByTag);
            
        //         $matchedByName = Product::where('name', 'like', "%{$value}%")
        //             ->pluck('id')->toArray();
            
        //         $nameMatchedProductIds = array_merge($nameMatchedProductIds, $matchedByName);
        //     }
            
        //     // Remove duplicates and prioritize tag-matched ones
        //     $tagMatchedProductIds = array_unique($tagMatchedProductIds);
        //     $nameMatchedProductIds = array_unique(array_diff($nameMatchedProductIds, $tagMatchedProductIds));
            
        //     // Final ordered product IDs
        //     $orderedProductIds = array_merge($tagMatchedProductIds, $nameMatchedProductIds);
            
        //     if (empty($orderedProductIds)) {
        //         $orderedProductIds = Translation::where('translationable_type', 'App\Model\Product')
        //             ->where('key', 'name')
        //             ->where(function ($q) use ($key) {
        //                 foreach ($key as $value) {
        //                     $q->orWhere('value', 'like', "%{$value}%");
        //                 }
        //             })
        //             ->pluck('translationable_id')
        //             ->toArray();
        //     }
            
        //     $query = Product::with([
        //         'seller.shop',
        //         'wish_list' => function ($query) use ($customerId) {
        //             return $query->where('customer_id', $customerId);
        //         },
        //         'compare_list' => function ($query) use ($customerId) {
        //             return $query->where('user_id', $customerId);
        //         }
        //     ])->whereIn('id', $orderedProductIds)
        //     ->orderByRaw("FIELD(id, " . implode(',', $orderedProductIds) . ")");

        // }
        
        
        try{
            // if ($request['data_from'] == 'search') {
            //     $key = explode(' ', $request['name']);
            //     $customerId = Auth::guard('customer')->user()->id ?? 0;
                
            //     $tagMatchedProductIds = [];
            //     $nameMatchedProductIds = [];
            
            //     foreach ($key as $value) {
            //         $matchedByTag = Product::withCustomerPrice($branch_id, $customerId) // ✅ ADD HERE ONLY
            //         ->where('products.branch_id',$branch_id)->whereHas('tags', function ($query) use ($value) {
            //             $query->where('tag', 'like', "%{$value}%");
            //         })->pluck('id')->toArray();
            
            //         $tagMatchedProductIds = array_merge($tagMatchedProductIds, $matchedByTag);
            
            //         $matchedByName = Product::withCustomerPrice($branch_id, $customerId)
            //             ->where('products.branch_id',$branch_id)->where('products.name', 'like', "%{$value}%")
            //             ->pluck('id')->toArray();
            
            //         $nameMatchedProductIds = array_merge($nameMatchedProductIds, $matchedByName);
            //     }
            
            //     $tagMatchedProductIds = array_unique($tagMatchedProductIds);
            //     $nameMatchedProductIds = array_unique(array_diff($nameMatchedProductIds, $tagMatchedProductIds));
            
            //     $orderedProductIds = array_merge($tagMatchedProductIds, $nameMatchedProductIds);
            
            //     if (empty($orderedProductIds)) {
            //         $orderedProductIds = Translation::where('translationable_type', 'App\Model\Product')
            //             ->where('key', 'name')
            //             ->where(function ($q) use ($key) {
            //                 foreach ($key as $value) {
            //                     $q->orWhere('value', 'like', "%{$value}%");
            //                 }
            //             })
            //             ->pluck('translationable_id')
            //             ->toArray();
            //     }
            
            //     $query = Product::active()->withCustomerPrice($branch_id, $customerId)->where('products.branch_id',$branch_id)->with([
            //         'seller.shop',
            //         'wish_list' => function ($query) use ($customerId) {
            //             return $query->where('customer_id', $customerId);
            //         },
            //         'compare_list' => function ($query) use ($customerId) {
            //             return $query->where('user_id', $customerId);
            //         }
            //     ]);
                
    
            //     if (!empty($orderedProductIds)) {
            //         $query->whereIn('products.id', $orderedProductIds)
            //               ->orderByRaw("FIELD(products.id, " . implode(',', $orderedProductIds) . ")");
            //     } else {
            //         // Optional: show nothing or latest products
            //         $query->whereRaw('0 = 1'); // returns empty result
            //         // Or: $query->latest();    // returns latest products
            //     }
            
            //     // $products = $query->get();
            // }
            if ($request['data_from'] === 'search') {

                $key = explode(' ', trim($request['name']));
                $customerId = Auth::guard('customer')->id() ?? 0;
            
                // 🔹 Admin search mode
                // 0 = contains, 1 = starts_with
                $searchMode = Helpers::get_business_settings('product_search_mode') ?? 0;
            
                $tagMatchedProductIds = [];
                $nameMatchedProductIds = [];
                $eanMatchedProductIds = [];
            
                foreach ($key as $value) {
            
                    $pattern = $searchMode == 1
                        ? "{$value}%"
                        : "%{$value}%";
            
                    // 🔹 TAG MATCH
                    $matchedByTag = Product::active()
                        ->withCustomerPrice($branch_id, $customerId)
                        ->where('products.branch_id', $branch_id)
                        ->whereHas('tags', function ($query) use ($pattern) {
                            $query->where('tag', 'like', $pattern);
                        })
                        ->orderByDesc('discount')
                        ->pluck('id')
                        ->toArray();
            
                    // 🔹 NAME MATCH
                    $matchedByName = Product::active()
                        ->withCustomerPrice($branch_id, $customerId)
                        ->where('products.branch_id', $branch_id)
                        ->where('products.name', 'like', $pattern)
                        ->orderByDesc('discount')
                        ->pluck('id')
                        ->toArray();
            
                    // 🔹 EAN MATCH (MISSING EARLIER)
                    $matchedByEan = Product::active()
                        ->withCustomerPrice($branch_id, $customerId)
                        ->where('products.branch_id', $branch_id)
                        ->where('products.ean_code', 'like', $pattern)
                        ->pluck('id')
                        ->toArray();
            
                    $tagMatchedProductIds  = array_merge($tagMatchedProductIds, $matchedByTag);
                    $nameMatchedProductIds = array_merge($nameMatchedProductIds, $matchedByName);
                    $eanMatchedProductIds  = array_merge($eanMatchedProductIds, $matchedByEan);
                }
            
                // 🔹 Remove duplicates & preserve priority
                $tagMatchedProductIds  = array_unique($tagMatchedProductIds);
                $eanMatchedProductIds  = array_unique(array_diff($eanMatchedProductIds, $tagMatchedProductIds));
                $nameMatchedProductIds = array_unique(array_diff($nameMatchedProductIds, array_merge($tagMatchedProductIds, $eanMatchedProductIds)));
            
                // 🔹 FINAL ORDER: TAG → EAN → NAME
                $orderedProductIds = array_merge(
                    $tagMatchedProductIds,
                    $eanMatchedProductIds,
                    $nameMatchedProductIds
                );
            
                /* ----------------------------
                 | TRANSLATION FALLBACK
                 |----------------------------- */
                if (empty($orderedProductIds)) {
                    $orderedProductIds = Translation::where('translationable_type', 'App\Model\Product')
                        ->where('key', 'name')
                        ->where(function ($q) use ($key, $searchMode) {
                            foreach ($key as $value) {
                                $pattern = $searchMode == 1
                                    ? "{$value}%"
                                    : "%{$value}%";
                                $q->orWhere('value', 'like', $pattern);
                            }
                        })
                        ->pluck('translationable_id')
                        ->toArray();
                }
            
                /* ----------------------------
                 | FINAL QUERY
                 |----------------------------- */
                $query = Product::active()
                    ->withCustomerPrice($branch_id, $customerId)
                    ->where('products.branch_id', $branch_id)
                    ->with([
                        'seller.shop',
                        'wish_list' => fn ($q) => $q->where('customer_id', $customerId),
                        'compare_list' => fn ($q) => $q->where('user_id', $customerId),
                    ]);
            
                if (!empty($orderedProductIds)) {
                    $query->whereIn('products.id', $orderedProductIds)
                          ->orderByRaw("FIELD(products.id, " . implode(',', $orderedProductIds) . ")");
                } else {
                    $query->whereRaw('0 = 1'); // no results
                }
            }

        }
        catch (\Exception $ex)
        {
            Toastr::warning(translate('not_found'));
            return redirect('/');
        }

        if ($request['data_from'] == 'discounted') {
            $query = Product::withCustomerPrice($branch_id, $customerId) // ✅ ADD HERE ONLY
                ->with([
                'reviews','seller.shop',
                'wish_list'=>function($query){
                    return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
                },
                'compare_list'=>function($query){
                    return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
                }
            ])->where('products.branch_id',$branch_id)->active()->where('products.discount', '!=', 0);
        }
        $query = $query->orderByRaw('(products.current_stock > 0) DESC');

        if ($request['sort_by'] == 'latest') {
            $fetched = $query->latest();
        } elseif ($request['sort_by'] == 'low-high') {
            $fetched = $query->orderBy('unit_price', 'ASC');
        } elseif ($request['sort_by'] == 'high-low') {
            $fetched = $query->orderBy('unit_price', 'DESC');
        } elseif ($request['sort_by'] == 'a-z') {
            $fetched = $query->orderBy('name', 'ASC');
        } elseif ($request['sort_by'] == 'z-a') {
            $fetched = $query->orderBy('name', 'DESC');
        } else {
            $fetched = $query->latest();
        }

        if ($request['min_price'] != null || $request['max_price'] != null) {
            $fetched = $fetched->whereBetween('products.unit_price', [Helpers::convert_currency_to_usd($request['min_price']), Helpers::convert_currency_to_usd($request['max_price'])]);
        }

        if ($request['ratings'] != null)
        {
            $fetched->with('rating')->whereHas('rating', function($query) use($request){
                return $query;
            });
        }

        $data = [
            'id' => $request['id'],
            'name' => $request['name'],
            'data_from' => $request['data_from'],
            'sort_by' => $request['sort_by'],
            'page_no' => $request['page'],
            'min_price' => $request['min_price'],
            'max_price' => $request['max_price'],
        ];
        $common_query = $fetched;

        $rating_1 = 0;
        $rating_2 = 0;
        $rating_3 = 0;
        $rating_4 = 0;
        $rating_5 = 0;

        foreach($common_query->get() as $rating){
            if(isset($rating->rating[0]['average']) && ($rating->rating[0]['average'] >0 && $rating->rating[0]['average'] <2)){
                $rating_1 += 1;
            }elseif(isset($rating->rating[0]['average']) && ($rating->rating[0]['average'] >=2 && $rating->rating[0]['average'] <3)){
                $rating_2 += 1;
            }elseif(isset($rating->rating[0]['average']) && ($rating->rating[0]['average'] >=3 && $rating->rating[0]['average'] <4)){
                $rating_3 += 1;
            }elseif(isset($rating->rating[0]['average']) && ($rating->rating[0]['average'] >=4 && $rating->rating[0]['average'] <5)){
                $rating_4 += 1;
            }elseif(isset($rating->rating[0]['average']) && ($rating->rating[0]['average'] == 5)){
                $rating_5 += 1;
            }
        }
        $ratings = [
            'rating_1'=>$rating_1,
            'rating_2'=>$rating_2,
            'rating_3'=>$rating_3,
            'rating_4'=>$rating_4,
            'rating_5'=>$rating_5,
        ];

        $products = $common_query->paginate(20)->appends($data);
        
        // ✅ If search and no products found → go to custom page
        if (($request['data_from'] ?? '') === 'search' && $products->total() == 0) {
            return redirect()->route('no-products', ['q' => $request['name'] ?? '']);
        }

        if ($request['ratings'] != null)
        {
            $products = $products->map(function($product) use($request){
                $product->rating = $product->rating->pluck('average')[0];
                return $product;
            });
            $products = $products->where('rating','>=',$request['ratings'])
                ->where('rating','<',$request['ratings']+1)
                ->paginate(20)->appends($data);
        }

        if ($request->ajax()) {
            return response()->json([
                'total_product'=>$products->total(),
                'view' => view(VIEW_FILE_NAMES['products__ajax_partials'], compact('products','product_ids'))->render(),
            ], 200);
        }
        if ($request['data_from'] == 'category') {
            $data['brand_name'] = Category::find((int)$request['id'])->name;
        }
        if ($request['data_from'] == 'brand') {
            $brand_data = Brand::active()->find((int)$request['id']);
            if($brand_data) {
                $data['brand_name'] = $brand_data->name;
            }else {
                Toastr::warning(translate('not_found'));
                return redirect('/');
            }
        }

        return view(VIEW_FILE_NAMES['products_view_page'], compact('products', 'data', 'ratings', 'product_ids', 'meta_title', 'meta_description'));
        } catch(\Exception $ex){
            Toastr::error(translate('not_found'));
            return redirect('/');
        }
    }
    
    public function theme_aster_new(Request $request)
    {
        try{
        $branch_id = session()->get('branch_id') ?? 1;
        $customerId = Auth::guard('customer')->id() ?? 0;
        $meta_title = '';
        $meta_description = '';
        
        
        /*
        |--------------------------------------------------------------------------
        | NORMALIZE ROUTE INPUT
        |--------------------------------------------------------------------------
        */
        if ($request->routeIs('category')) {
            $request['data_from'] = 'category';
            $request['id']        = $request->category_id;
            $request['name']      = $request->category_name;
            $request['page']      = $request->page ?? 1;
        }
    
        if ($request->routeIs('brand')) {
            $request['data_from'] = 'brand';
            $request['id']        = $request->brand_id;
            $request['name']      = $request->brand_name;
            $request['page']      = $request->page ?? 1;
        }
        
        if($request->routeIs('recently-viewed')){
            $request['data_from'] = 'recently_viewed';
            $request['page']      = $request->page ?? 1;
        }
    
        /*
        |--------------------------------------------------------------------------
        | BASE PRODUCT QUERY (BRANCH)
        |--------------------------------------------------------------------------
        */
        $baseQuery = Product::active()
            ->where('products.branch_id', $branch_id)
            ->withCustomerPrice($branch_id, $customerId) // ✅ ADD HERE ONLY
            ->with([
                'reviews',
                'rating',
                'seller.shop',
                'wish_list' => function ($q) {
                    return $q->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
                },
                'compare_list' => function ($q) {
                    return $q->where('user_id', Auth::guard('customer')->user()->id ?? 0);
                }
            ]);
    
        $query = $baseQuery;
        $product_ids = [];
    
        /*
        |--------------------------------------------------------------------------
        | CATEGORY FILTER
        |--------------------------------------------------------------------------
        */
        if ($request['data_from'] == 'category') {
            $products = $baseQuery->get();
    
            foreach ($products as $product) {
                foreach (json_decode($product->category_ids, true) as $category) {
                    if ($category['id'] == $request['id']) {
                        $product_ids[] = $product->id;
                    }
                }
            }
            
            $category = Category::find($request['id']);

            $meta_title = $category->meta_title
                            ?? $category->name
                            ?? '';  
                            
            $meta_description = $category->meta_description
            ?? $category->name
            ?? '';  
    
            $query = $baseQuery->whereIn('products.id', $product_ids);
        }
    
        /*
        |--------------------------------------------------------------------------
        | BRAND FILTER
        |--------------------------------------------------------------------------
        */
        if ($request['data_from'] == 'brand') {
            
            $brand = Brand::find($request['id']);
            
            $meta_title = !empty($brand->meta_title)
                ? $brand->meta_title
                : ($brand->name ?? '');
            
            $meta_description = !empty($brand->meta_description)
                ? $brand->meta_description
                : ($brand->name ?? ''); 
                            
                            
            $query = $baseQuery->where('products.brand_id', $request['id']);
        }
        
        /*
        |--------------------------------------------------------------------------
        | RECENTLY VIEWED FILTER (SESSION ONLY)
        |--------------------------------------------------------------------------
        */
        if ($request['data_from'] == 'recently_viewed') {
        
            // 🔥 SESSION is the ONLY source of truth
            $recentlyViewedIds = session()->get('recently_viewed_products', []);
            
            if (!empty($recentlyViewedIds) && is_array($recentlyViewedIds)) {
        
                // Sanitize & limit
                $recentlyViewedIds = array_slice(
                    array_map('intval', $recentlyViewedIds),
                    0,
                    10
                );
        
                $query = $baseQuery
                    ->whereIn('products.id', $recentlyViewedIds)
                    ->orderByRaw(
                        'FIELD(products.id, ' . implode(',', $recentlyViewedIds) . ')'
                    );
            } else {
                // No recently viewed → empty result
                $query = $baseQuery->whereRaw('1 = 0');
            }
        }
    
        /*
        |--------------------------------------------------------------------------
        | TOP RATED
        |--------------------------------------------------------------------------
        */
        if ($request['data_from'] == 'top-rated') {
            $rated = Review::select('product_id', DB::raw('AVG(rating) AS count'))
                ->groupBy('product_id')
                ->orderBy('count', 'desc')
                ->get();
    
            foreach ($rated as $row) {
                $product_ids[] = $row->product_id;
            }
    
            $query = $baseQuery->whereIn('products.id', $product_ids);
        }
    
        /*
        |--------------------------------------------------------------------------
        | BEST SELLING
        |--------------------------------------------------------------------------
        */
        if ($request['data_from'] == 'best-selling') {
            $details = OrderDetail::select('product_id', DB::raw('COUNT(product_id) AS count'))
                ->where('branch_id', $branch_id)
                ->groupBy('product_id')
                ->orderBy('count', 'DESC')
                ->get();
    
            foreach ($details as $detail) {
                $product_ids[] = $detail->product_id;
            }
    
            $query = $baseQuery->whereIn('products.id', $product_ids);
        }
    
        /*
        |--------------------------------------------------------------------------
        | MOST FAVORITE
        |--------------------------------------------------------------------------
        */
        if ($request['data_from'] == 'most-favorite') {
            $fav = Wishlist::select('product_id', DB::raw('COUNT(product_id) AS count'))
                ->whereHas('product', function ($q) use ($branch_id) {
                    $q->where('products.branch_id', $branch_id);
                })
                ->groupBy('product_id')
                ->orderBy('count', 'DESC')
                ->get();
    
            foreach ($fav as $row) {
                $product_ids[] = $row->product_id;
            }
    
            $query = $baseQuery->whereIn('products.id', $product_ids);
        }
    
        /*
        |--------------------------------------------------------------------------
        | FEATURED PRODUCTS
        |--------------------------------------------------------------------------
        */
        if ($request['data_from'] == 'featured') {
            $query = Product::active()
                ->withCustomerPrice($branch_id, $customerId) // ✅ HERE
                ->where('products.branch_id', $branch_id)
                ->where('featured', 1)
                ->with(['reviews', 'seller.shop']);
        }
    
        /*
        |--------------------------------------------------------------------------
        | FEATURED DEAL PRODUCTS
        |--------------------------------------------------------------------------
        */
        if ($request['data_from'] == 'featured_deal') {
    
            $currentTime = now()->format('H:i:s');
    
            $dealId = FlashDeal::where('status', 1)
                
                ->where('deal_type', 'feature_deal')
                ->value('id');
    
            $dealProductIDs = FlashDealProduct::where('flash_deal_id', $dealId)
                ->pluck('product_id')
                ->toArray();
    
            $query = Product::active()
                ->withCustomerPrice($branch_id, $customerId) // ✅ HERE
                ->whereIn('products.id', $dealProductIDs)
                ->where('products.branch_id', $branch_id)
                ->whereDate('start_date', '<=', now())
                ->whereDate('end_date', '>=', now())
                ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTime])
                ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTime]);
        }
    
        /*
        |--------------------------------------------------------------------------
        | DISCOUNTED PRODUCTS
        |--------------------------------------------------------------------------
        */
        if ($request['data_from'] == 'discounted') {
            $query = $baseQuery->where('products.discount', '!=', 0);
        }
    
        /*
        |--------------------------------------------------------------------------
        | SORTING
        |--------------------------------------------------------------------------
        */
        $query->orderByRaw('(current_stock > 0) DESC');
    
        switch ($request->sort_by) {
            case 'low-high':
                $query->orderBy('unit_price', 'ASC');
                break;
    
            case 'high-low':
                $query->orderBy('unit_price', 'DESC');
                break;
    
            case 'a-z':
                $query->orderBy('name', 'ASC');
                break;
    
            case 'z-a':
                $query->orderBy('name', 'DESC');
                break;
    
            default:
                $query->latest();
        }
    
        /*
        |--------------------------------------------------------------------------
        | PRICE FILTER (min / max)
        |--------------------------------------------------------------------------
        */
        if ($request->min_price && $request->max_price) {
            $query->whereBetween('unit_price', [
                Helpers::convert_currency_to_usd($request->min_price),
                Helpers::convert_currency_to_usd($request->max_price)
            ]);
        }
    
        /*
        |--------------------------------------------------------------------------
        | PAGINATION WITH FILTER PERSISTENCE
        |--------------------------------------------------------------------------
        */
        $data = [
            'id'        => $request['id'],
            'name'      => $request['name'],
            'data_from' => $request['data_from'],
            'sort_by'   => $request['sort_by'],
            'min_price' => $request->min_price,
            'max_price' => $request->max_price
        ];
    
        $products = $query->paginate(20)->appends([
            'sort_by'   => $request->sort_by,
            'min_price' => $request->min_price,
            'max_price' => $request->max_price,
        ]);
    
        /*
        |--------------------------------------------------------------------------
        | RATING BUCKETS
        |--------------------------------------------------------------------------
        */
        $bucket = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
    
        $query->with('rating')->get()->each(function ($product) use (&$bucket) {
    
            $avg = optional($product->rating->first())->average;
    
            if ($avg === null) return;
    
            if ($avg < 2)       $bucket[1]++;
            elseif ($avg < 3)  $bucket[2]++;
            elseif ($avg < 4)  $bucket[3]++;
            elseif ($avg < 5)  $bucket[4]++;
            elseif ($avg == 5) $bucket[5]++;
        });
    
        $ratings = [
            'rating_1' => $bucket[1],
            'rating_2' => $bucket[2],
            'rating_3' => $bucket[3],
            'rating_4' => $bucket[4],
            'rating_5' => $bucket[5]
        ];
    
        /*
        |--------------------------------------------------------------------------
        | FINAL VIEW
        |--------------------------------------------------------------------------
        */
        return view(VIEW_FILE_NAMES['products_view_page'], compact('products', 'data', 'ratings', 'product_ids', 'meta_title', 'meta_description'));
        } catch(\Exception $ex){
            Toastr::error(translate('not_found'));
            return redirect('/');
        }
    }




    public function theme_fashion(Request $request)
    {
        $request['sort_by'] == null ? $request['sort_by'] == 'latest' : $request['sort_by'];

        $porduct_data = Product::active()->with(['reviews','rating','wish_list'=>function($query){
                            return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
                        },
                        'compare_list'=>function($query){
                            return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
                        }]);

        $product_ids = [];
        if ($request['data_from'] == 'category') {
            $products = $porduct_data->get();
            $product_ids = [];
            foreach ($products as $product) {
                foreach (json_decode($product['category_ids'], true) as $category) {
                    if ($category['id'] == $request['id']) {
                        array_push($product_ids, $product['id']);
                    }
                }
            }
            $query = $porduct_data->whereIn('id', $product_ids);
        }

        if ($request->has('search_category_value') && $request['search_category_value'] != 'all') {
            $products = $porduct_data->get();
            $product_ids = [];
            foreach ($products as $product) {
                foreach (json_decode($product['category_ids'], true) as $category) {
                    if ($category['id'] == $request['search_category_value']) {
                        array_push($product_ids, $product['id']);
                    }
                }
            }
            $query = $porduct_data->whereIn('id', $product_ids);
        }

        if ($request['data_from'] == 'brand') {
            $query = $porduct_data->where('brand_id', $request['id']);
        }

        if (!$request->has('data_from') || $request['data_from'] == 'latest') {
            $query = $porduct_data;
        }

        if ($request['data_from'] == 'top-rated') {
            $reviews = Review::select('product_id', DB::raw('AVG(rating) as count'))
                ->groupBy('product_id')
                ->orderBy("count", 'desc')->get();
            $product_ids = [];
            foreach ($reviews as $review) {
                array_push($product_ids, $review['product_id']);
            }
            $query = $porduct_data->whereIn('id', $product_ids);
        }

        if ($request['data_from'] == 'best-selling') {
            $details = OrderDetail::with('product')
                ->select('product_id', DB::raw('COUNT(product_id) as count'))
                ->groupBy('product_id')
                ->orderBy("count", 'desc')
                ->get();
            $product_ids = [];
            foreach ($details as $detail) {
                array_push($product_ids, $detail['product_id']);
            }
            $query = $porduct_data->whereIn('id', $product_ids);
        }

        if ($request['data_from'] == 'most-favorite') {
            $details = Wishlist::with('product')
                ->select('product_id', DB::raw('COUNT(product_id) as count'))
                ->groupBy('product_id')
                ->orderBy("count", 'desc')
                ->get();
            $product_ids = [];
            foreach ($details as $detail) {
                array_push($product_ids, $detail['product_id']);
            }
            $query = $porduct_data->whereIn('id', $product_ids);
        }

        if ($request['data_from'] == 'featured') {
            $query = Product::with(['reviews'])->active()->where('featured', 1);
        }

        if ($request['data_from'] == 'featured_deal') {
            $featured_deal_id = FlashDeal::where(['status'=>1])->where(['deal_type'=>'feature_deal'])->pluck('id')->first();
            $featured_deal_product_ids = FlashDealProduct::where('flash_deal_id',$featured_deal_id)->pluck('product_id')->toArray();
            $query = Product::with(['reviews'])->active()->whereIn('id', $featured_deal_product_ids);
        }

        if ($request['data_from'] == 'search') {
            $key = explode(' ', $request['name']);
            $product_ids = Product::where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->orWhere('name', 'like', "%{$value}%")
                        ->orWhereHas('tags',function($query)use($value){
                            $query->where('tag', 'like', "%{$value}%");
                        });
                }
            })->pluck('id');

            if($product_ids->count()==0)
            {
                $product_ids = Translation::where('translationable_type', 'App\Model\Product')
                    ->where('key', 'name')
                    ->where(function ($q) use ($key) {
                        foreach ($key as $value) {
                            $q->orWhere('value', 'like', "%{$value}%");
                        }
                    })
                    ->pluck('translationable_id');
            }

            $query = $porduct_data->WhereIn('id', $product_ids);

        }

        if ($request['data_from'] == 'discounted') {
            $query = Product::with(['reviews'])->active()->where('discount', '!=', 0);
        }

        if ($request['sort_by'] == 'latest') {
            $fetched = $query->latest();
        } elseif ($request['sort_by'] == 'low-high') {
            $fetched = $query->orderBy('unit_price', 'ASC');
        } elseif ($request['sort_by'] == 'high-low') {
            $fetched = $query->orderBy('unit_price', 'DESC');
        } elseif ($request['sort_by'] == 'a-z') {
            $fetched = $query->orderBy('name', 'ASC');
        } elseif ($request['sort_by'] == 'z-a') {
            $fetched = $query->orderBy('name', 'DESC');
        } else {
            $fetched = $query->latest();
        }

        if ($request['min_price'] != null || $request['max_price'] != null) {
            $fetched = $fetched->whereBetween('unit_price', [Helpers::convert_currency_to_usd($request['min_price']), Helpers::convert_currency_to_usd($request['max_price'])]);
        }
        $common_query = $fetched;

        $products = $common_query->paginate(20);

        if ($request['ratings'] != null)
        {
            $products = $products->map(function($product) use($request){
                $product->rating = $product->rating->pluck('average')[0];
                return $product;
            });
            $products = $products->where('rating','>=',$request['ratings'])
                ->where('rating','<',$request['ratings']+1)
                ->paginate(20);
        }

        // Categories start
        $categories = [];
        $category_info_for_fashion = Category::where('position',0)->pluck('id');
        foreach ($category_info_for_fashion as $category_id) {
            $category = Category::withCount(['product'=>function($qc1){
                $qc1->where(['status'=>'1']);
            }])->with(['childes' => function ($qc2) {
                $qc2->with(['childes' => function ($qc3) {
                    $qc3->withCount(['sub_sub_category_product'])->where('position', 2);
                }])->withCount(['sub_category_product'])->where('position', 1);
            }, 'childes.childes'])
                ->where('position', 0)
                ->find($category_id);

            if ($category != null) {
                array_push($categories, $category);
            }
        }
        $categories = array_unique($categories);
        // Categories End

        // Colors Start
        $colors_in_shop_merge = [];
        $colors_collection = Product::active()
            ->where('colors', '!=', '[]')
            ->pluck('colors')
            ->unique()
            ->toArray();

        foreach ($colors_collection as $color_json) {
            $color_array = json_decode($color_json, true);
            $colors_in_shop_merge = array_merge($colors_in_shop_merge, $color_array);
        }
        $colors_in_shop = array_unique($colors_in_shop_merge);
        // Colors End
        $banner = \App\Model\BusinessSetting::where('type', 'banner_product_list_page')->whereJsonContains('value', ['status' => '1'])->first();

        if ($request->ajax()) {
            return response()->json([
                'total_product'=>$products->total(),
                'view' => view(VIEW_FILE_NAMES['products__ajax_partials'], compact('products','product_ids'))->render(),
            ], 200);
        }

        if ($request['data_from'] == 'brand') {
            $brand_data = Brand::active()->find((int)$request['id']);
            if(!$brand_data) {
                Toastr::warning(translate('not_found'));
                return redirect('/');
            }
        }

        return view(VIEW_FILE_NAMES['products_view_page'], compact('products',  'product_ids','categories','colors_in_shop','banner'));
    }

    public function theme_all_purpose(Request $request)
    {
        $request['sort_by'] == null ? $request['sort_by'] == 'latest' : $request['sort_by'];

        $porduct_data = Product::active()->with(['reviews','rating']);

        $product_ids = [];
        if ($request['data_from'] == 'category') {
            $products = $porduct_data->get();
            $product_ids = [];
            foreach ($products as $product) {
                foreach (json_decode($product['category_ids'], true) as $category) {
                    if ($category['id'] == $request['id']) {
                        array_push($product_ids, $product['id']);
                    }
                }
            }
            $query = $porduct_data->whereIn('id', $product_ids);
        }

        if ($request->has('search_category_value') && $request['search_category_value'] != 'all') {
            $products = $porduct_data->get();
            $product_ids = [];
            foreach ($products as $product) {
                foreach (json_decode($product['category_ids'], true) as $category) {
                    if ($category['id'] == $request['search_category_value']) {
                        array_push($product_ids, $product['id']);
                    }
                }
            }
            $query = $porduct_data->whereIn('id', $product_ids);
        }

        if ($request['data_from'] == 'brand') {
            $query = $porduct_data->where('brand_id', $request['id']);
        }

        if (!$request->has('data_from') || $request['data_from'] == 'latest') {
            $query = $porduct_data;
        }

        if ($request['data_from'] == 'top-rated') {
            $reviews = Review::select('product_id', DB::raw('AVG(rating) as count'))
                ->groupBy('product_id')
                ->orderBy("count", 'desc')->get();
            $product_ids = [];
            foreach ($reviews as $review) {
                array_push($product_ids, $review['product_id']);
            }
            $query = $porduct_data->whereIn('id', $product_ids);
        }

        if ($request['data_from'] == 'best-selling') {
            $details = OrderDetail::with('product')
                ->select('product_id', DB::raw('COUNT(product_id) as count'))
                ->groupBy('product_id')
                ->orderBy("count", 'desc')
                ->get();
            $product_ids = [];
            foreach ($details as $detail) {
                array_push($product_ids, $detail['product_id']);
            }
            $query = $porduct_data->whereIn('id', $product_ids);
        }

        if ($request['data_from'] == 'most-favorite') {
            $details = Wishlist::with('product')
                ->select('product_id', DB::raw('COUNT(product_id) as count'))
                ->groupBy('product_id')
                ->orderBy("count", 'desc')
                ->get();
            $product_ids = [];
            foreach ($details as $detail) {
                array_push($product_ids, $detail['product_id']);
            }
            $query = $porduct_data->whereIn('id', $product_ids);
        }

        if ($request['data_from'] == 'featured') {
            $query = Product::with(['reviews'])->active()->where('featured', 1);
        }

        if ($request['data_from'] == 'featured_deal') {
            $featured_deal_id = FlashDeal::where(['status'=>1])->where(['deal_type'=>'feature_deal'])->pluck('id')->first();
            $featured_deal_product_ids = FlashDealProduct::where('flash_deal_id',$featured_deal_id)->pluck('product_id')->toArray();
            $query = Product::with(['reviews'])->active()->whereIn('id', $featured_deal_product_ids);
        }

        if ($request['data_from'] == 'search') {
            $key = explode(' ', $request['name']);
            $product_ids = Product::where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->orWhere('name', 'like', "%{$value}%")
                        ->orWhereHas('tags',function($query)use($value){
                            $query->where('tag', 'like', "%{$value}%");
                        });
                }
            })->pluck('id');

            if($product_ids->count()==0)
            {
                $product_ids = Translation::where('translationable_type', 'App\Model\Product')
                    ->where('key', 'name')
                    ->where(function ($q) use ($key) {
                        foreach ($key as $value) {
                            $q->orWhere('value', 'like', "%{$value}%");
                        }
                    })
                    ->pluck('translationable_id');
            }

            $query = $porduct_data->WhereIn('id', $product_ids);

        }

        if ($request['data_from'] == 'discounted') {
            $query = Product::with(['reviews'])->active()->where('discount', '!=', 0);
        }

        if ($request['sort_by'] == 'latest') {
            $fetched = $query->latest();
        } elseif ($request['sort_by'] == 'low-high') {
            $fetched = $query->orderBy('unit_price', 'ASC');
        } elseif ($request['sort_by'] == 'high-low') {
            $fetched = $query->orderBy('unit_price', 'DESC');
        } elseif ($request['sort_by'] == 'a-z') {
            $fetched = $query->orderBy('name', 'ASC');
        } elseif ($request['sort_by'] == 'z-a') {
            $fetched = $query->orderBy('name', 'DESC');
        } else {
            $fetched = $query->latest();
        }

        if ($request['min_price'] != null || $request['max_price'] != null) {
            $fetched = $fetched->whereBetween('unit_price', [Helpers::convert_currency_to_usd($request['min_price']), Helpers::convert_currency_to_usd($request['max_price'])]);
        }
        $common_query = $fetched;

        $products = $common_query->paginate(20);

        if ($request['ratings'] != null)
        {
            $products = $products->map(function($product) use($request){
                $product->rating = $product->rating->pluck('average')[0];
                return $product;
            });
            $products = $products->where('rating','>=',$request['ratings'])
                ->where('rating','<',$request['ratings']+1)
                ->paginate(20);
        }

        // Categories start
        $categories = [];
        $category_info_for_fashion = Category::where('position',0)->pluck('id');
        foreach ($category_info_for_fashion as $category_id) {
            $category = Category::withCount(['product'=>function($qc1){
                $qc1->where(['status'=>'1']);
            }])->with(['childes' => function ($qc2) {
                $qc2->with(['childes' => function ($qc3) {
                    $qc3->withCount(['sub_sub_category_product'])->where('position', 2);
                }])->withCount(['sub_category_product'])->where('position', 1);
            }, 'childes.childes'])
                ->where('position', 0)
                ->find($category_id);

            if ($category != null) {
                array_push($categories, $category);
            }
        }
        $categories = array_unique($categories);
        // Categories End

        // Colors Start
        $colors_in_shop_merge = [];
        $colors_collection = Product::active()
            ->where('colors', '!=', '[]')
            ->pluck('colors')
            ->unique()
            ->toArray();

        foreach ($colors_collection as $color_json) {
            $color_array = json_decode($color_json, true);
            $colors_in_shop_merge = array_merge($colors_in_shop_merge, $color_array);
        }
        $colors_in_shop = array_unique($colors_in_shop_merge);
        // Colors End
        $banner = \App\Model\BusinessSetting::where('type', 'banner_product_list_page')->whereJsonContains('value', ['status' => '1'])->first();

        if ($request->ajax()) {
            return response()->json([
                'total_product'=>$products->total(),
                'view' => view(VIEW_FILE_NAMES['products__ajax_partials'], compact('products','product_ids'))->render(),
            ], 200);
        }

        if ($request['data_from'] == 'brand') {
            $brand_data = Brand::active()->find((int)$request['id']);
            if(!$brand_data) {
                Toastr::warning(translate('not_found'));
                return redirect('/');
            }
        }
        return view(VIEW_FILE_NAMES['products_view_page'], compact('products',  'product_ids','categories','colors_in_shop','banner'));
    }
    
    public function noProductsFound(Request $request)
    {
        $keyword = $request->get('q');   // search text (optional)
    
        $meta_title = 'No Product Found';
        $meta_description = 'Sorry, the product you are looking for was not found.';
    
        return view('theme-views.product.no-products-found', compact(
            'keyword',
            'meta_title',
            'meta_description'
        ));
    }
}
