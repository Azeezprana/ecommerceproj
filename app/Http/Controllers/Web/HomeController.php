<?php

namespace App\Http\Controllers\Web;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\Banner;
use App\Model\Brand;
use App\Model\BusinessSetting;
use App\Model\Category;
use App\Model\Coupon;
use App\Model\DealOfTheDay;
use App\Model\FlashDeal;
use App\Model\Order;
use App\Model\OrderDetail;
use App\Model\Product;
use App\Model\Review;
use App\Model\Seller;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Model\HappyHour;
use Carbon\Carbon;
use App\Model\CorporateUser;
use Brian2694\Toastr\Facades\Toastr;
use App\Model\Branch;
use App\Model\Cart;
use App\Model\RecentlyViewedProduct;

class HomeController extends Controller
{
    public function __construct(
        private Product      $product,
        private Order        $order,
        private OrderDetail  $order_details,
        private Category     $category,
        private Seller       $seller,
        private Review       $review,
        private DealOfTheDay $deal_of_the_day,
        private Banner       $banner,
    )
    {
    }
    
    

    /**
     * Get nearest branch based on user coordinates
     */
    public function getNearestBranch(Request $request)
    {
        try {
            // Validate inputs
            $request->validate([
                'lat' => 'required|numeric',
                'lng' => 'required|numeric'
            ]);
    
            $userLat = $request->lat;
            $userLng = $request->lng;
    
            // Fetch active branches
            $branches = Branch::select('id', 'name', 'latitude', 'longitude', 'coverage')
                ->where('status', 1)
                ->get();
    
            if ($branches->isEmpty()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No branches available.'
                ], 404);
            }
    
            $nearest = null;
            $minDistance = PHP_FLOAT_MAX;
    
            foreach ($branches as $branch) {
    
                // Skip invalid coordinates
                if (empty($branch->latitude) || empty($branch->longitude)) {
                    continue;
                }
    
                // Calculate distance
                $distance = $this->calculateDistance(
                    (float)$userLat,
                    (float)$userLng,
                    (float)$branch->latitude,
                    (float)$branch->longitude
                );
    
                // Check coverage radius
                if ($branch->coverage > 0 && $distance > $branch->coverage) {
                    continue;
                }
    
                if ($distance < $minDistance) {
                    $minDistance = $distance;
                    $nearest = $branch;
                }
            }
    
            if (!$nearest) {
                session()->forget(['branch_id', 'cart', 'offline_cart', 'user_location']);
                return response()->json([
                    'status' => 'error',
                    'message' => 'Delivery not available in your location.'
                ], 404);
            }
    
            // CLEAR SESSION
            session()->forget(['branch_id', 'cart', 'offline_cart', 'user_location']);
    
            // --- CART CLEANING LOGIC ---
            $cartCleared = false;
    
            if (auth('customer')->check()) {
    
                $customerId = auth('customer')->id();
    
                $existing_cart = Cart::where('customer_id', $customerId)->get();
    
                if ($existing_cart->count() > 0) {
    
                    $branchesInCart = $existing_cart->pluck('branch_id')->unique();
    
                    // If cart contains other branch items
                    if ($branchesInCart->count() > 1 || !$branchesInCart->contains($nearest->id)) {
    
                        Cart::where('customer_id', $customerId)
                            ->where('branch_id', '!=', $nearest->id)
                            ->delete();
    
                        $cartCleared = true; // IMPORTANT: set flag to notify frontend
                    }
                }
            }
    
            // SET NEW BRANCH IN SESSION
            $country_code = Helpers::get_business_settings('country_code');
            if($country_code == 'IN'){
                session()->put('branch_id', $nearest->id);
            }else{
                session()->put('branch_id', 1);
            }
            
    
            return response()->json([
                'status' => 'success',
                'branch' => $nearest,
                'distance_km' => round($minDistance, 2),
                'cart_cleared' => $cartCleared,  // 🚀 send this to frontend
                'message' => $cartCleared 
                    ? 'Items from another branch were removed from your cart.'
                    : 'Nearest branch selected successfully.'
            ]);
    
        } catch (\Illuminate\Validation\ValidationException $e) {
    
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid coordinates provided.',
                'errors' => $e->errors()
            ], 422);
    
        } catch (\Exception $e) {
    
            return response()->json([
                'status' => 'error',
                'message' => 'Something went wrong while finding nearest branch.',
                'error_details' => $e->getMessage()
            ], 500);
        }
    }



    /**
     * Calculate distance between two lat/lng using Haversine formula
     */
    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371; // kilometers
    
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
    
        $a = sin($dLat/2) * sin($dLat/2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon/2) * sin($dLon/2);
    
        $c = 2 * asin(sqrt($a));
    
        return $earthRadius * $c;
    }





    public function index(Request $request)
    {
        
        $theme_name = theme_root_path();

        return match ($theme_name) {
            'default' => self::default_theme($request),
            'theme_aster' => self::theme_aster($request),
            'theme_fashion' => self::theme_fashion($request),
            'theme_all_purpose' => self::theme_all_purpose($request),
        };
    }

    public function default_theme($request)
    {
        $brand_setting = BusinessSetting::where('type', 'product_brand')->first()->value;
        $home_categories = Category::where('home_status', true)->priority()->get();
        $home_categories->map(function ($data) {
            $id = '"' . $data['id'] . '"';
            $data['products'] = Product::active()
                ->where('category_ids', 'like', "%{$id}%")
                ->inRandomOrder()->take(12)->get();
        });
        //products based on top seller
        $top_sellers = Seller::approved()->with('shop')
            ->withCount(['orders'])->orderBy('orders_count', 'DESC')->take(12)->get();
        //end

        //feature products finding based on selling
        $featured_products = Product::with(['reviews'])->active()
            ->where('featured', 1)
            ->withCount(['order_details'])->orderBy('order_details_count', 'DESC')
            ->take(12)
            ->get();
        //end

        $latest_products = Product::with(['reviews'])->active()->orderBy('id', 'desc')->take(8)->get();
        $categories = Category::with('childes.childes')->where(['position' => 0, 'home_status'=>1 ])->priority()->take(11)->get();
        $brands = Brand::active()->take(15)->get();
        //best sell product
        $bestSellProduct = OrderDetail::with('product.reviews')
            ->whereHas('product', function ($query) {
                $query->active();
            })
            ->select('product_id', DB::raw('COUNT(product_id) as count'))
            ->groupBy('product_id')
            ->orderBy("count", 'desc')
            ->take(4)
            ->get();

        //Top-rated
        $topRated = Review::with('product')
            ->whereHas('product', function ($query) {
                $query->active();
            })
            ->select('product_id', DB::raw('AVG(rating) as count'))
            ->groupBy('product_id')
            ->orderBy("count", 'desc')
            ->take(4)
            ->get();

        if ($bestSellProduct->count() == 0) {
            $bestSellProduct = $latest_products;
        }

        if ($topRated->count() == 0) {
            $topRated = $bestSellProduct;
        }

        $deal_of_the_day = DealOfTheDay::join('products', 'products.id', '=', 'deal_of_the_days.product_id')->select('deal_of_the_days.*', 'products.unit_price')->where('products.status', 1)->where('deal_of_the_days.status', 1)->first();
        $main_banner = Banner::where('banner_type', 'Main Banner')->where('published', 1)->latest()->get();
        $main_section_banner = \App\Model\Banner::where('banner_type', 'Main Section Banner')->where('published', 1)->orderBy('id', 'desc')->latest()->first();

        return view(VIEW_FILE_NAMES['home'],
            compact(
                'featured_products', 'topRated', 'bestSellProduct', 'latest_products', 'categories', 'brands',
                'deal_of_the_day', 'top_sellers', 'home_categories', 'brand_setting', 'main_banner', 'main_section_banner'
            )
        );
    }

    public function theme_aster($request)
    {
        $branch_id = session()->get('branch_id') ?? 1;
        $current_date = date('Y-m-d H:i:s');
        $currentTime = Carbon::now()->format('Y-m-d H:i:s');
        $currentTimetwo = now()->format('H:i:s');
        $home_categories = $this->category
            ->where('home_status', 1)
            ->whereHas('product', function($query) use($branch_id){
                $query->where('status', 1)->where('branch_id',$branch_id); // optional: only active products
            })
            ->priority()->get();
       

        $home_categories->map(function ($data) use($branch_id) {
            $current_date = date('Y-m-d H:i:s');
            $currentTime = Carbon::now()->format('H:i:s');
            $data['products'] = Product::active()
                ->with([
                    'flash_deal_product', 'happy_hours_deal_product',
                    'wish_list'=>function($query){
                        return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
                    },
                    'compare_list'=>function($query){
                        return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
                    }
                ])
                ->withCustomerPrice($branch_id, Auth::guard('customer')->id())
                ->where('products.branch_id',$branch_id)
                ->where('category_id',$data['id'])
                ->orderByRaw('(current_stock > 0) DESC')->take(12)->get();

            //for flash deal
            $data['products']?->map(function ($product) use ($current_date, $currentTime) {
                $flash_deal_status = 0;
                
                if (count($product->flash_deal_product) > 0) {
                    $flash_deal = $product->flash_deal_product[0]->flash_deal;
                    if ($flash_deal) {
                        $start_date = date('Y-m-d H:i:s', strtotime($flash_deal->start_date));
                        $end_date = date('Y-m-d H:i:s', strtotime($flash_deal->end_date));
                        $flash_deal_status = $flash_deal->status == 1 && (($current_date >= $start_date) && ($current_date <= $end_date)) ? 1 : 0;
                    }
                }
                $product['flash_deal_status'] = $flash_deal_status;
                
                $happy_hour_deal_status = 0;
                
                if (count($product->happy_hours_deal_product) > 0) {
                    $happy_hours_deal = $product->happy_hours_deal_product[0]->happy_hours_deal;
                    if ($happy_hours_deal) {
                        $start_time = date('H:i:s', strtotime($happy_hours_deal->start_time));
                        $end_time = date('H:i:s', strtotime($happy_hours_deal->end_time));
                        $happy_hour_deal_status = $happy_hours_deal->status == 1 && (($currentTime >= $start_time) && ($currentTime <= $end_time)) ? 1 : 0;
                    }
                }
                
                $product['happy_hour_deal_status'] = $happy_hour_deal_status;
                
                return $product;
            });
        });
        $customerId = Auth::guard('customer')->id() ?? 0;
        //products based on top seller
        // $top_sellers = $this->seller->approved()->with(['shop', 'coupon', 'product' => function ($query) use($branch_id){
        //     $query->where('branch_id', $branch_id)->where('added_by', 'seller')->active();
        // }])
        // ->whereHas('product', function ($query)  use($branch_id){
        //     $query->where('branch_id', $branch_id)->where('added_by', 'seller')->active();
        // })
        // ->withCount(['product' => function ($query)  use($branch_id){
        //     $query->where('branch_id', $branch_id)->active();
        // }])
        // ->withCount(['orders'])->orderBy('orders_count', 'DESC')->take(12)->get();
        
        $top_sellers = $this->seller
                ->approved()
                ->with([
                    'shop',
                    'coupon',
                    'product' => function ($query) use ($branch_id, $customerId) {
                        $query->where('products.branch_id', $branch_id)
                              ->where('products.added_by', 'seller')
                              ->active()
                              ->withCustomerPrice($branch_id, $customerId); // ✅ ONLY HERE
                    }
                ])
                ->whereHas('product', function ($query) use ($branch_id) {
                    $query->where('products.branch_id', $branch_id)
                          ->where('products.added_by', 'seller')
                          ->active();
                })
                ->withCount([
                    'product' => function ($query) use ($branch_id) {
                        $query->where('products.branch_id', $branch_id)
                              ->active();
                    }
                ])
                ->withCount('orders')
                ->orderBy('orders_count', 'DESC')
                ->take(12)
                ->get();
                
        $top_sellers->map(function ($seller) {
            $rating = 0;
            $count = 0;
            foreach ($seller->product as $item) {
                foreach ($item->reviews as $review) {
                    $rating += $review->rating;
                    $count++;
                }
            }
            $avg_rating = $rating / ($count == 0 ? 1 : $count);
            $rating_count = $count;
            $seller['average_rating'] = $avg_rating;
            $seller['rating_count'] = $rating_count;

            $product_count = $seller->product->count();
            $random_product = Arr::random($seller->product->toArray(), $product_count < 3 ? $product_count : 3);
            $seller['product'] = $random_product;
            return $seller;
        });
        //end

        // $flash_deals = FlashDeal::with(['products'=>function($query) use($branch_id){
        //         $query->withCustomerPrice($branch_id, Auth::guard('customer')->user()->id ?? 0)->with(['product.wish_list'=>function($query){
        //             return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
        //         }, 'product.compare_list'=>function($query){
        //             return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
        //         }])->whereHas('product',function($q) use($branch_id){
        //             $q->where('branch_id', $branch_id)->active();
        //         });
        //     }])
        //     ->where(['deal_type'=>'flash_deal', 'status'=>1])
        //     ->whereDate('start_date','<=',date('Y-m-d'))
        //     ->whereDate('end_date','>=',date('Y-m-d'))
        //     ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTimetwo])
        //     ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTimetwo])
        //     ->first();
        
        

        $flash_deals = FlashDeal::with([
            'products' => function ($query) use ($branch_id, $customerId) {
                $query
                    ->with([
                        'product' => function ($q) use ($branch_id, $customerId) {
                            $q->withCustomerPrice($branch_id, $customerId)
                              ->with([
                                  'wish_list' => fn($w) =>
                                      $w->where('customer_id', $customerId),
                                  'compare_list' => fn($c) =>
                                      $c->where('user_id', $customerId),
                              ]);
                        }
                    ])
                    ->whereHas('product', function ($q) use ($branch_id, $customerId) {
                        $q->where('products.branch_id', $branch_id)
                          ->withCustomerPrice($branch_id, $customerId)
                          ->active();
                    });
            }
        ])
        ->where('branch_id',$branch_id)
        ->where('deal_type', 'flash_deal')
        ->where('flash_deals.status', 1)
        ->whereDate('start_date', '<=', date('Y-m-d'))
        ->whereDate('end_date', '>=', date('Y-m-d'))
        ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTimetwo])
        ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTimetwo])
        ->first();

            
        // $feature_deals = FlashDeal::with(['products'=>function($query) use($branch_id){
        //     $query->withCustomerPrice($branch_id, Auth::guard('customer')->user()->id ?? 0)->with(['product.wish_list'=>function($query){
        //         return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
        //     }, 'product.compare_list'=>function($query){
        //         return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
        //     }])->whereHas('product',function($q) use($branch_id){
        //         $q->where('branch_id', $branch_id)->active();
        //     });
        // }])
        // ->where(['deal_type'=>'feature_deal', 'status'=>1])
        // ->whereDate('start_date','<=',date('Y-m-d'))
        // ->whereDate('end_date','>=',date('Y-m-d'))
        //  ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTimetwo])
        //  ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTimetwo])
        // ->first();
        
        $feature_deals = FlashDeal::with([
            'products' => function ($query) use ($branch_id, $customerId) {
                $query
                    ->with([
                        'product' => function ($q) use ($branch_id, $customerId) {
                            $q->withCustomerPrice($branch_id, $customerId)
                              ->with([
                                  'wish_list' => fn($w) =>
                                      $w->where('customer_id', $customerId),
                                  'compare_list' => fn($c) =>
                                      $c->where('user_id', $customerId),
                              ]);
                        }
                    ])
                    ->whereHas('product', function ($q) use ($branch_id, $customerId) {
                        $q->where('products.branch_id', $branch_id)
                          ->withCustomerPrice($branch_id, $customerId)
                          ->active();
                    });
            }
        ])
        ->where('branch_id',$branch_id)
        ->where('deal_type', 'feature_deal')
        ->where('flash_deals.status', 1)
        ->whereDate('start_date', '<=', date('Y-m-d'))
        ->whereDate('end_date', '>=', date('Y-m-d'))
        ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTimetwo])
        ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTimetwo])
        ->first();
        
        
        /*$happy_hours_deals = HappyHour::with(['products'=>function($query)  use($branch_id){
                $query->with(['product.wish_list'=>function($query){
                    return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
                }, 'product.compare_list'=>function($query){
                    return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
                }])->whereHas('product',function($q) use($branch_id){
                    $q->where('branch_id', $branch_id)->active();
                });
            }])
            ->where(['deal_type'=>'happy_hours', 'status'=>1])
            ->where('start_time','<=',$currentTime)
            ->where('end_time','>=',$currentTime)
            ->first();*/
            
        $happy_hours_deals = HappyHour::with([
            'products' => function ($query) use ($branch_id, $customerId) {
                $query
                    ->with([
                        'product' => function ($q) use ($branch_id, $customerId) {
                            $q->withCustomerPrice($branch_id, $customerId)
                              ->with([
                                  'wish_list' => fn($w) =>
                                      $w->where('customer_id', $customerId),
                                  'compare_list' => fn($c) =>
                                      $c->where('user_id', $customerId),
                              ]);
                        }
                    ])
                    ->whereHas('product', function ($q) use ($branch_id, $customerId) {
                        $q->where('products.branch_id', $branch_id)
                          ->withCustomerPrice($branch_id, $customerId)
                          ->active();
                    });
            }
        ])
        ->where('branch_id',$branch_id)
        ->where('deal_type', 'happy_hours')
        ->where('happy_hours.status', 1)
        ->whereDate('start_time', '<=', date('Y-m-d'))
        ->whereDate('end_time', '>=', date('Y-m-d'))
        ->whereRaw('TIME(TRIM(start_time)) <= ?', [$currentTimetwo])
        ->whereRaw('TIME(TRIM(end_time)) >= ?', [$currentTimetwo])
        ->first();
       
        //find what you need
        // $find_what_you_need_categories = $this->category->where('parent_id', 0)->where('home_status',1)
        //     ->with(['childes' => function ($query) {
        //         $query->withCount(['sub_category_product' => function ($query) {
        //             return $query->active();
        //         }]);
        //     }])
        //     ->withCount(['product' => function ($query)  use($branch_id){
        //         return $query->where('branch_id', $branch_id)->active();
        //     }])
        //     ->get()->toArray();
        
        

        $find_what_you_need_categories = $this->category
            ->where('parent_id', 0)
            ->where('home_status', 1)
            ->with([
                'childes' => function ($query) use ($branch_id, $customerId) {
                    $query->withCount([
                        'sub_category_product' => function ($q) use ($branch_id, $customerId) {
                            $q->where('products.branch_id', $branch_id)
                              ->active()
                              ->whereExists(function ($sub) use ($branch_id, $customerId) {
                                  $sub->select(DB::raw(1))
                                      ->from('customer_price_master as cpm')
                                      ->join('customer_price_customers as cpc', 'cpc.master_id', '=', 'cpm.id')
                                      ->whereColumn('cpm.branch_id', 'products.branch_id')
                                      ->where('cpm.branch_id', $branch_id)
                                      ->where('cpm.status', 1)
                                      ->where('cpc.customer_id', $customerId);
                              });
                        }
                    ]);
                }
            ])
            ->withCount([
                'product' => function ($query) use ($branch_id, $customerId) {
                    $query->where('products.branch_id', $branch_id)
                          ->active()
                          ->whereExists(function ($sub) use ($branch_id, $customerId) {
                              $sub->select(DB::raw(1))
                                  ->from('customer_price_master as cpm')
                                  ->join('customer_price_customers as cpc', 'cpc.master_id', '=', 'cpm.id')
                                  ->whereColumn('cpm.branch_id', 'products.branch_id')
                                  ->where('cpm.branch_id', $branch_id)
                                  ->where('cpm.status', 1)
                                  ->where('cpc.customer_id', $customerId);
                          });
                }
            ])
            ->get()
            ->toArray();

        $get_categories = [];
        foreach($find_what_you_need_categories as $category){
            $slice = array_slice($category['childes'], 0, 3);
            $category['childes'] = $slice;
            $get_categories[] = $category;
        }

        $final_category = [];
        foreach ($get_categories as $category) {
            if (count($category['childes']) > 0) {
                $final_category[] = $category;
            }
        }
        $category_slider = array_chunk($final_category, 4);
        // end find  what you need

        // more stores
        // $more_seller = $this->seller->approved()->with(['shop', 'product.reviews'])
        //     ->withCount(['product' => function ($query)  use($branch_id){
        //         $query->where('branch_id', $branch_id)->active();
        //     }])
        //     ->inRandomOrder()
        //     ->take(7)->get();
        
        $more_seller = $this->seller
            ->approved()
            ->with([
                'shop',
                'product.reviews',
            ])
            ->withCount([
                'product' => function ($query) use ($branch_id) {
                    $query->where('products.branch_id', $branch_id)
                          ->active();
                }
            ])
            ->inRandomOrder()
            ->take(7)
            ->get();
        //end more stores

        //feature products finding based on selling
        // $featured_products = $this->product->with([
        //         'seller.shop',
        //         'flash_deal_product.flash_deal', 'happy_hours_deal_product.happy_hours_deal',
        //         'wish_list'=>function($query){
        //             return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
        //         },
        //         'compare_list'=>function($query){
        //             return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
        //         }
        //     ])->active()
        //     ->where('featured', 1)
        //     ->where('status',1)
        //     ->withCount(['order_details'])->orderBy('order_details_count', 'DESC')
        //     ->take(10)
        //     ->get();

        // $featured_products?->map(function ($product) use ($current_date, $currentTime) {
        //     $flash_deal_status = 0;
        //     $flash_deal_end_date = 0;
            
        //     $happy_hour_deal_status = 0;
        //     $happy_hour_deal_end_date = 0;
            
        //     if (count($product->flash_deal_product) > 0) {
        //         $flash_deal = $product->flash_deal_product[0]->flash_deal;
        //         if ($flash_deal) {
        //             $start_date = date('Y-m-d H:i:s', strtotime($flash_deal->start_date));
        //             $end_date = date('Y-m-d H:i:s', strtotime($flash_deal->end_date));
        //             $flash_deal_status = $flash_deal->status == 1 && (($current_date >= $start_date) && ($current_date <= $end_date)) ? 1 : 0;
        //             $flash_deal_end_date = $flash_deal->end_date;
        //         }
        //     }
            
        //     if (count($product->happy_hours_deal_product) > 0) {
        //         $happy_hours_deal = $product->happy_hours_deal_product[0]->happy_hours_deal;
        //         if ($happy_hours_deal) {
        //             $start_time = date('Y-m-d H:i:s', strtotime($happy_hours_deal->start_time));
        //             $end_time = date('Y-m-d H:i:s', strtotime($happy_hours_deal->end_time));
        //             $happy_hour_deal_status = $happy_hours_deal->status == 1 && (($currentTime >= $start_time) && ($currentTime <= $end_time)) ? 1 : 0;
        //             $happy_hour_deal_end_date = $happy_hours_deal->end_time;
        //         }
        //     }
            
        //     $product['happy_hour_deal_status'] = $happy_hour_deal_status;
        //     $product['happy_hour_deal_end_date'] = $happy_hour_deal_end_date;
            
        //     $product['flash_deal_status'] = $flash_deal_status;
        //     $product['flash_deal_end_date'] = $flash_deal_end_date;
        //     return $product;
        // });
        //end

        //latest product
        $latest_products = $this->product
            ->withCustomerPrice($branch_id, Auth::guard('customer')->id() ?? 0)
            ->with([
                'seller.shop',
                'flash_deal_product.flash_deal', 'happy_hours_deal_product.happy_hours_deal',
                'wish_list'=>function($query){
                    return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
                },
                'compare_list'=>function($query){
                    return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
                }
            ])
            ->where('products.branch_id', $branch_id)
            ->active()->orderByRaw('(current_stock > 0) DESC')->orderBy('id', 'desc')
            ->take(10)
            ->get();
        $latest_products?->map(function ($product) use ($current_date, $currentTime) {
            $flash_deal_status = 0;
            $flash_deal_end_date = 0;
            
            if (count($product->flash_deal_product) > 0) {
                $flash_deal = $product->flash_deal_product[0]->flash_deal;
                if ($flash_deal) {
                    $start_date = date('Y-m-d H:i:s', strtotime($flash_deal->start_date));
                    $end_date = date('Y-m-d H:i:s', strtotime($flash_deal->end_date));
                    $flash_deal_status = $flash_deal->status == 1 && (($current_date >= $start_date) && ($current_date <= $end_date)) ? 1 : 0;
                    $flash_deal_end_date = $flash_deal->end_date;
                }
            }
            
            
            
            
            $product['flash_deal_status'] = $flash_deal_status;
            $product['flash_deal_end_date'] = $flash_deal_end_date;
            
            
            $happy_hour_deal_status = 0;
            $happy_hour_deal_end_date = 0;
            
            if (count($product->happy_hours_deal_product) > 0) {
                $happy_hours_deal = $product->happy_hours_deal_product[0]->happy_hours_deal;
                if ($happy_hours_deal) {
                    $start_time = date('Y-m-d H:i:s', strtotime($happy_hours_deal->start_time));
                    $end_time = date('Y-m-d H:i:s', strtotime($happy_hours_deal->end_time));
                    $happy_hour_deal_status = $happy_hours_deal->status == 1 && (($currentTime >= $start_time) && ($currentTime <= $end_time)) ? 1 : 0;
                    $happy_hour_deal_end_date = $happy_hours_deal->end_time;
                }
            }
            
            $product['happy_hour_deal_status'] = $happy_hour_deal_status;
            $product['happy_hour_deal_end_date'] = $happy_hour_deal_end_date;
            
            return $product;
        });
        //end latest product

        //featured deal product start
        $featured_deals = Product::active()
            ->withCustomerPrice($branch_id, $customerId) // ✅ ADD HERE
            ->with([
                'seller.shop',
                'flash_deal_product.feature_deal',
                'happy_hours_deal_product.happy_hours_deal',
                'flash_deal_product.flash_deal' => function ($query) use ($currentTimetwo, $branch_id) {
                    $query->whereDate('start_date', '<=', date('Y-m-d'))
                          ->whereDate('end_date', '>=', date('Y-m-d'))
                          ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTimetwo])
                          ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTimetwo])
                          ->where('branch_id',$branch_id);
                },
                'wish_list' => function ($query) use ($customerId) {
                    $query->where('customer_id', $customerId);
                },
                'compare_list' => function ($query) use ($customerId) {
                    $query->where('user_id', $customerId);
                }
            ])
            ->whereHas('flash_deal_product.feature_deal', function ($query) use ($currentTimetwo, $branch_id) {
                $query->whereDate('start_date', '<=', date('Y-m-d'))
                      ->whereDate('end_date', '>=', date('Y-m-d'))
                      ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTimetwo])
                      ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTimetwo])
                      ->where('branch_id',$branch_id);
            })
            ->where('products.branch_id', $branch_id) // fully qualified ✅
            ->get();

        if($featured_deals){
            foreach($featured_deals as $product){
                $flash_deal_status = 0;
                $flash_deal_end_date = 0;

                foreach($product->flash_deal_product as $deal){
                    $flash_deal_status = $deal->flash_deal ? 1 : $flash_deal_status;
                    $flash_deal_end_date = isset($deal->flash_deal->end_date) ? date('Y-m-d H:i:s', strtotime($deal->flash_deal->end_date)) : $flash_deal_end_date;
                }

                $product['flash_deal_status'] = $flash_deal_status;
                $product['flash_deal_end_date'] = $flash_deal_end_date;
                
                
                
            }
        }
        //featured deal product end
        $customer_id = Auth::guard('customer')->user()->id ?? 0;
        //best sell product
        // $bestSellProduct = $this->order_details->with([
        //         'product.reviews',
        //         'product.flash_deal_product.flash_deal',
        //         'product.happy_hours_deal_product.happy_hours_deal',
        //         'product.seller.shop',
        //         'product.wish_list'=>function($query){
        //             return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
        //         },
        //         'product.compare_list'=>function($query){
        //             return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
        //         }
        //     ])
        //     ->whereHas('product', function ($query) {
        //         $query->active();
        //     })
        //     ->select('product_id', DB::raw('COUNT(product_id) as count'))
        //     ->groupBy('product_id')
        //     ->orderBy("count", 'desc')
        //     ->take(10)
        //     ->get();

        // $bestSellProduct?->map(function ($order) use ($current_date, $currentTime) {
        //     if(!isset($order->product)){
        //         return $order;
        //     }
        //     $flash_deal_status = 0;
        //     $flash_deal_end_date = 0;
        //     if (isset($order->product->flash_deal_product) && count($order->product->flash_deal_product) > 0) {
        //         $flash_deal = $order->product->flash_deal_product[0]->flash_deal;
        //         if ($flash_deal) {
        //             $start_date = date('Y-m-d H:i:s', strtotime($flash_deal->start_date));
        //             $end_date = date('Y-m-d H:i:s', strtotime($flash_deal->end_date));
        //             $flash_deal_status = $flash_deal->status == 1 && (($current_date >= $start_date) && ($current_date <= $end_date)) ? 1 : 0;
        //             $flash_deal_end_date = $flash_deal->end_date;
        //         }
        //     }
        //     $order->product['flash_deal_status'] = $flash_deal_status;
        //     $order->product['flash_deal_end_date'] = $flash_deal_end_date;
            
        //     $happy_hour_deal_status = 0;
        //     $happy_hour_deal_end_date = 0;
            
        //     if (isset($order->product->happy_hours_deal_product) && count($order->product->happy_hours_deal_product) > 0) {
        //         $happy_hours_deal = $order->product->happy_hours_deal_product[0]->happy_hours_deal;
        //         if ($happy_hours_deal) {
        //             $start_time = date('H:i:s', strtotime($happy_hours_deal->start_time));
        //             $end_time = date('H:i:s', strtotime($happy_hours_deal->end_time));
        //             $flash_deal_status = $happy_hours_deal->status == 1 && (($currentTime >= $start_time) && ($currentTime <= $end_time)) ? 1 : 0;
        //             $flash_deal_end_date = $happy_hours_deal->end_time;
        //         }
        //     }
            
        //     $order->product['happy_hour_deal_status'] = $happy_hour_deal_status;
        //     $order->product['happy_hour_deal_end_date'] = $happy_hour_deal_end_date;
        //     return $order;
        // });
        
        // Danayya
        // $bestSellProduct = $this->order_details
        //     ->select('product_id', DB::raw('COUNT(product_id) as count'))
        //     ->whereHas('product', function ($query) {
        //         $query->active();
        //     })
        //     ->with([
        //         'product' => function ($q) use ($customer_id) {
        //             $q->with([
        //                 'reviews',
        //                 'flash_deal_product.flash_deal:id,start_date,end_date,status',
        //                 'happy_hours_deal_product.happy_hours_deal:id,start_time,end_time,status',
        //                 'seller.shop:id,seller_id,name',
        //                 'wish_list' => fn($query) => $query->where('customer_id', $customer_id),
        //                 'compare_list' => fn($query) => $query->where('user_id', $customer_id),
        //             ]);
        //         }
        //     ])
        //     ->groupBy('product_id')
        //     ->orderBy('count', 'desc')
        //     ->take(10)
        //     ->get();
       
        // Just for you portion
        $just_for_you = collect();
        if (auth('customer')->check()) {
            $orders = $this->order->where(['customer_id' => auth('customer')->id()])->with(['details'])->get();

            if ($orders) {
                // $orders = $orders?->map(function ($order) {
                //     $order_details = $order->details->map(function ($detail) {
                //         $product = json_decode($detail->product_details);
                //         $category = json_decode($product->category_ids)[0]->id;
                //         $detail['category_id'] = $category;
                //         return $detail;
                //     });
                //     $order['id'] = $order_details[0]->id;
                //     $order['category_id'] = $order_details[0]->category_id;

                //     return $order;
                // });

                // $categories = [];
                // foreach ($orders as $order) {
                //     $categories[] = ($order['category_id']);;
                // }
                // $ids = array_unique($categories);


                // $just_for_you = $this->product
                // ->withCustomerPrice($branch_id, Auth::guard('customer')->id() ?? 0)
                // ->with([
                //     'wish_list'=>function($query){
                //         return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
                //     },
                //     'compare_list'=>function($query){
                //         return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
                //     }
                // ])->active()
                // ->where(function ($query) use ($ids) {
                //     foreach ($ids as $id) {
                //         $query->orWhere('category_ids', 'like', "%{$id}%");
                //     }
                // })
                // ->where('products.branch_id', $branch_id)
                // ->orderByRaw('(current_stock > 0) DESC')
                // ->take(8)
                // ->get();
                if (!empty($orders) && $orders->count() > 0) {

                    $orders = $orders->map(function ($order) {
                
                        // ✅ Check order details exist
                        if (empty($order->details) || $order->details->count() === 0) {
                            return null;
                        }
                
                        $order_details = $order->details->map(function ($detail) {
                
                            // ✅ product_details must exist
                            if (empty($detail->product_details)) {
                                return null;
                            }
                
                            $product = json_decode($detail->product_details);
                
                            // ✅ product decode failed
                            if (!$product || empty($product->category_ids)) {
                                return null;
                            }
                
                            $categories = json_decode($product->category_ids);
                
                            // ✅ category_ids decode failed or empty
                            if (!is_array($categories) || empty($categories[0]->id)) {
                                return null;
                            }
                
                            $detail['category_id'] = $categories[0]->id;
                
                            return $detail;
                        })->filter(); // remove null details
                
                        // ✅ If after filtering nothing remains
                        if ($order_details->count() === 0) {
                            return null;
                        }
                
                        // Attach safe values
                        $order['id'] = $order_details->first()->id ?? null;
                        $order['category_id'] = $order_details->first()->category_id ?? null;
                
                        return $order;
                    })->filter(); // remove null orders
                
                    // ✅ Extract unique category IDs safely
                    $ids = $orders
                        ->pluck('category_id')
                        ->filter()
                        ->unique()
                        ->values()
                        ->toArray();
                
                    if (!empty($ids)) {
                
                        $just_for_you = $this->product
                            ->withCustomerPrice($branch_id, Auth::guard('customer')->id() ?? 0)
                            ->with([
                                'wish_list' => function ($query) {
                                    $query->where('customer_id', Auth::guard('customer')->id() ?? 0);
                                },
                                'compare_list' => function ($query) {
                                    $query->where('user_id', Auth::guard('customer')->id() ?? 0);
                                }
                            ])
                            ->active()
                            ->where(function ($query) use ($ids) {
                                foreach ($ids as $id) {
                                    $query->orWhere('category_ids', 'like', "%{$id}%");
                                }
                            })
                            ->where('products.branch_id', $branch_id)
                            ->orderByRaw('(current_stock > 0) DESC')
                            ->take(8)
                            ->get();
                    }
                }

            } else {
                $just_for_you = $this->product
                ->withCustomerPrice($branch_id, Auth::guard('customer')->id() ?? 0)
                ->with([
                    'wish_list'=>function($query){
                        return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
                    },
                    'compare_list'=>function($query){
                        return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
                    }
                ])->active()->where('products.branch_id', $branch_id)->orderByRaw('(current_stock > 0) DESC')->take(8)->get();
            }
        } else {
            $just_for_you = $this->product
            ->withCustomerPrice($branch_id, Auth::guard('customer')->id() ?? 0)
            ->with([
                'wish_list'=>function($query){
                    return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
                },
                'compare_list'=>function($query){
                    return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
                }
            ])->active()->where('products.branch_id', $branch_id)->orderByRaw('(current_stock > 0) DESC')->take(8)->get();
        }
        // end just for you
        
        $topRated = $this->review->with([
                'product.seller.shop',
                'product.wish_list'=>function($query){
                    return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
                },
                'product.compare_list'=>function($query){
                    return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
                }
            ])
            ->whereHas('product', function ($query) use($branch_id){
                $query->where('branch_id', $branch_id)->active();
            })
            ->select('product_id', DB::raw('AVG(rating) as count'))
            ->groupBy('product_id')
            ->orderBy("count", 'desc')
            ->take(10)
            ->get();

        // if ($bestSellProduct->count() == 0) {
        //     $bestSellProduct = $latest_products;
        // }
        
         $bestSellProduct = $latest_products;

        if ($topRated->count() == 0) {
            $topRated = $bestSellProduct;
        }

        // $deal_of_the_day = $this->deal_of_the_day->join('products', 'products.id', '=', 'deal_of_the_days.product_id')->select('deal_of_the_days.*', 'products.unit_price')->where('products.status', 1)->where('deal_of_the_days.status', 1)->first();
        
        
        $deal_of_the_day = $this->deal_of_the_day
            ->join('products', 'products.id', '=', 'deal_of_the_days.product_id')
        
            // ✅ Customer price joins
            ->leftJoin('customer_price_master as cpm', function ($join) use ($branch_id) {
                $join->on('cpm.branch_id', '=', 'products.branch_id')
                     ->where('cpm.branch_id', $branch_id)
                     ->where('cpm.status', 1);
            })
            ->leftJoin('customer_price_customers as cpc', function ($join) use ($customerId) {
                $join->on('cpc.master_id', '=', 'cpm.id')
                     ->where('cpc.customer_id', $customerId);
            })
            ->leftJoin('customer_individual_prices as cip', function ($join) use ($customerId) {
                $join->on('cip.master_id', '=', 'cpm.id')
                     ->on('cip.product_id', '=', 'products.id')
                     ->where('cip.customer_id', $customerId)
                     ->where('cip.is_active', 1);
            })
        
            // ✅ Select with fallback price
            ->select(
                'deal_of_the_days.*',
                'products.unit_price',
                DB::raw('COALESCE(cip.customer_sale_price, products.unit_price) as final_price')
            )
        
            // ✅ Fully qualified filters
            ->where('products.status', 1)
            ->where('deal_of_the_days.status', 1)
            ->where('products.branch_id', $branch_id)
        
            ->first();
        $random_product = $this->product->active()->where('branch_id', $branch_id)->inRandomOrder()->first();

        $banner_list = ['Main Banner', 'Footer Banner', 'Sidebar Banner', 'Main Section Banner', 'Top Side Banner', 'Coupon Banner'];
        $banners = $this->banner->whereIn('banner_type', $banner_list)->where('published', 1)->orderBy('id', 'desc')->latest('created_at')->get();

        $main_banner = [];
        $footer_banner = [];
        $sidebar_banner = [];
        $main_section_banner = [];
        $top_side_banner = [];
        $coupon_banner = [];
        foreach($banners as $banner){
            if($banner->banner_type == 'Main Banner'){
                $main_banner[] = $banner;
            }elseif($banner->banner_type == 'Footer Banner'){
                $footer_banner[] = $banner->toArray();
            }elseif($banner->banner_type == 'Sidebar Banner'){
                $sidebar_banner[] = $banner;
            }elseif($banner->banner_type == 'Main Section Banner'){
                $main_section_banner[] = $banner;
            }elseif($banner->banner_type == 'Top Side Banner'){
                $top_side_banner[] = $banner;
            }elseif($banner->banner_type == 'Coupon Banner' && $request->has('pay_coupons')){
                $coupon_banner[] = $banner;
            }
        }
        $sidebar_banner = $sidebar_banner ? $sidebar_banner[0] : [];
        $main_section_banner = $main_section_banner ? $main_section_banner[0] : [];
        $top_side_banner = $top_side_banner ? $top_side_banner[0] : [];
        $footer_banner = $footer_banner ? array_slice($footer_banner, 0, 2):[];
        if($request->has('pay_coupons')){
           $coupon_banner  = $coupon_banner ? $coupon_banner[0] : [];
       }

        $decimal_point = Helpers::get_business_settings('decimal_point_settings');
        $decimal_point_settings = !empty($decimal_point) ? $decimal_point : 0;
        $user = Helpers::get_customer();
        $categories = Category::with('childes.childes')->where(['position' => 0,'home_status' => 1])->priority()->take(7)->get();
        
        $parent_categories = Category::where(['position' => 0,'home_status' => 1])->take(15)->priority()->get();

        //order again
        $cc = Helpers::get_business_settings('country_code') ?? 'IN'; 

        if ($user != 'offline') {
        
            $query = $this->order->with('details.product')
                ->where('order_status', 'delivered')
                ->where('customer_id', $user->id);
        
            // If India → apply branch filter
            if ($cc == 'IN') {
                $query->where('branch_id', $branch_id);
            }
        
            $order_again = $query->latest()->take(8)->get();
        
        } else {
            $order_again = [];
        }

        // $customerId = Auth::guard('customer')->user()->id ?? 0;
        // $random_coupon = collect(); // Default empty collection
        
    
        // $customerCoupons = Coupon::with('seller')
        //     ->where('status', 1)
        //     ->where('visible_status', 1)
        //     ->whereDate('start_date', '<=', date('Y-m-d'))
        //     ->whereDate('expire_date', '>=', date('Y-m-d'))
        //     ->where('customer_id', $customerId)
        //     ->inRandomOrder()
        //     ->take(3)
        //     ->get();
    
        // if ($customerCoupons->isNotEmpty()) {
        //     $random_coupon = $customerCoupons;
        // } else {
        //     // If no user-specific coupons, get public ones
        //     $publicCoupons = Coupon::with('seller')
        //         ->where('status', 1)
        //         ->where('visible_status', 1)
        //         ->whereDate('start_date', '<=', date('Y-m-d'))
        //         ->whereDate('expire_date', '>=', date('Y-m-d'))
        //         ->where('customer_id', 0)
        //         ->inRandomOrder()
        //         ->take(3)
        //         ->get();
    
        //     $random_coupon = $publicCoupons;
        // }
        
        // Step 1: Fetch customer-specific coupons
        $random_coupon = collect();
        $customerId = Auth::guard('customer')->id(); // Or your own method to fetch customer ID
        
        $isCorporate = false;
        
        // Check if logged-in
        if ($customerId) {
            // Check if the customer is a corporate user
            $corporateIds = CorporateUser::join('corporate_coupons', 'corporate_users.corporate_id', '=', 'corporate_coupons.id')
                ->where('corporate_users.customer_id', $customerId)
                ->where('corporate_coupons.status', 1)
                ->pluck('corporate_coupons.id')
                ->toArray();
        
            $isCorporate = !empty($corporateIds);
        
            // Fetch customer-specific coupons
            $customerCoupons = Coupon::with('seller')
                ->where('branch_id',$branch_id)
                ->where('status', 1)
                ->where('visible_status', 1)
                ->whereDate('start_date', '<=', now())
                ->whereDate('expire_date', '>=', now())
                ->where('customer_id', $customerId)
                ->inRandomOrder()
                ->get();
        
            $random_coupon = $random_coupon->merge($customerCoupons);
        
            // If corporate user, fetch corporate coupons
            if ($isCorporate) {
                $corporateCoupons = Coupon::with('seller')
                    ->where('branch_id',$branch_id)
                    ->whereNotNull('corporate_type')
                    ->where('status', 1)
                    ->where('visible_status', 1)
                    ->whereDate('start_date', '<=', now())
                    ->whereDate('expire_date', '>=', now())
                    ->where('customer_id', 0)
                    ->whereIn('corporate_id', $corporateIds)
                    ->inRandomOrder()
                    ->get();
        
                $random_coupon = $random_coupon->merge($corporateCoupons);
        
            } else {
                // If regular customer, include public coupons
                $publicCoupons = Coupon::with('seller')
                    ->where('branch_id',$branch_id)
                    ->whereNull('corporate_type')
                    ->where('status', 1)
                    ->where('visible_status', 1)
                    ->whereDate('start_date', '<=', now())
                    ->whereDate('expire_date', '>=', now())
                    ->where('customer_id', 0)
                    ->inRandomOrder()
                    ->get();
        
                $random_coupon = $random_coupon->merge($publicCoupons);
            }
        
        } else {
            // Guest: only public coupons
            $publicCoupons = Coupon::with('seller')
                ->where('branch_id',$branch_id)
                ->whereNull('corporate_type')
                ->where('status', 1)
                ->where('visible_status', 1)
                ->whereDate('start_date', '<=', now())
                ->whereDate('expire_date', '>=', now())
                ->where('customer_id', 0)
                ->inRandomOrder()
                ->get();
        
            $random_coupon = $random_coupon->merge($publicCoupons);
        }
        
        // Final output: remove duplicates and limit to 3
        $random_coupon = $random_coupon->unique('id')->take(3);

        
        // Finally, remove duplicates and limit to 3
        $random_coupon = $random_coupon->unique('id')->take(3);
        
        $featured_products = [];
        
        // 🔥 SESSION BASED RECENTLY VIEWED PRODUCTS
        $recentlyViewedIds = session()->get('recently_viewed_products', []);
        
        $recently_viewed_products = collect();
        if(auth('customer')->Check()){
            $recentlyViewedIds = RecentlyViewedProduct::where('user_id', auth('customer')->id())
                ->orderBy('viewed_at', 'desc')
                ->limit(10)
                ->pluck('product_id')
                ->toArray();
        }
        if (!empty($recentlyViewedIds)) {
            $recently_viewed_products = Product::active()
                ->withCustomerPrice($branch_id, $customerId)
                ->with([
                    'wish_list' => function ($query) {
                        return $query->where('customer_id', Auth::guard('customer')->id() ?? 0);
                    },
                    'compare_list' => function ($query) {
                        return $query->where('user_id', Auth::guard('customer')->id() ?? 0);
                    }
                ])
                ->whereIn('products.id', $recentlyViewedIds)
                ->orderByRaw("FIELD(products.id, " . implode(',', $recentlyViewedIds) . ")")
                ->take(10)->get();
        }

        
        // return $categories;
        return view(VIEW_FILE_NAMES['home'],
            compact(
                'topRated', 'bestSellProduct', 'latest_products', 'featured_products', 'deal_of_the_day', 'top_sellers',
                'home_categories', 'main_banner', 'footer_banner', 'random_product', 'decimal_point_settings', 'just_for_you', 'more_seller',
                'final_category', 'category_slider', 'order_again', 'sidebar_banner', 'main_section_banner', 'random_coupon', 'top_side_banner',
                'featured_deals', 'flash_deals', 'categories', 'happy_hours_deals', 'coupon_banner', 'parent_categories','feature_deals','recently_viewed_products'
            )
        );
    }

    public function theme_fashion($request)
    {
        $current_date = date('Y-m-d H:i:s');

        $main_banner = Banner::where('banner_type', 'Main Banner')->where('published', 1)->latest()->get();
        $promo_banner = Banner::where('banner_type', 'Promo Banner')->where('published', 1)->take(5)->get();
        $mega_sell_banner = Banner::where('banner_type', 'Mega Sell Banner')->where('published', 1)->first();

        //products based on top seller
        $top_sellers = Seller::approved()->with(['shop', 'coupon', 'product' => function ($query) {
            $query->where('added_by', 'seller')->active();
        }])
            ->whereHas('product', function ($query) {
                $query->where('added_by', 'seller')->active();
            })
            ->withCount(['product' => function ($query) {
                $query->active();
            }])
            ->withCount(['orders'])->orderBy('orders_count', 'DESC')->take(12)->get();

        $top_sellers->map(function ($seller) {
            $product_ids = $seller->product->pluck('id');
            $rating = Review::whereIn('product_id', $product_ids);
            $avg_rating = $rating->avg('rating');
            $rating_count = $rating->count();
            $seller['average_rating'] = $avg_rating;
            $seller['rating_count'] = $rating_count;

            $product_count = $seller->product->count();
            $random_product = Arr::random($seller->product->toArray(), $product_count < 3 ? $product_count : 3);
            $seller['product'] = $random_product;
            return $seller;
        });
        //end products based on top seller

        // more stores
        $more_seller = Seller::approved()->with(['shop', 'product.reviews'])
            ->withCount(['product' => function ($query) {
                $query->active();
            }])
            ->inRandomOrder()
            ->take(7)->get();

        // new stores
        $new_seller = Seller::approved()->with(['shop', 'product.reviews'])
            ->withCount(['product' => function ($query) {
                $query->active();
            }])
            ->latest()
            ->take(7)->get();

            $more_seller = $more_seller->map(function ($seller) {
                $review_count = 0;
                $rating = [];
                foreach ($seller->product as $product) {
                    $review_count += $product->reviews_count;
                    foreach ($product->reviews as $reviews) {
                        $rating[] = $reviews['rating'];
                    }
                }
                $seller['reviews_count'] = $review_count;
                $seller['rating'] = collect($rating)->average() ?? 0;
                return $seller;
            });

            $new_seller = $new_seller->map(function ($seller) {
                $review_count = 0;
                $rating = [];
                foreach ($seller->product as $product) {
                    $review_count += $product->reviews_count;
                    foreach ($product->reviews as $reviews) {
                        $rating[] = $reviews['rating'];
                    }
                }
                $seller['reviews_count'] = $review_count;
                $seller['rating'] = collect($rating)->average() ?? 0;
                return $seller;
            });
        //end more stores

        //latest product
        $latest_products = $this->product->with(['reviews', 'flash_deal_product.flash_deal','wish_list'=>function($query){
                return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
            }])
            ->active()->orderBy('id', 'desc')
            ->take(15)
            ->get();
        $latest_products?->map(function ($product) use ($current_date) {
            $flash_deal_status = 0;
            $flash_deal_end_date = 0;
            if (count($product->flash_deal_product) > 0) {
                $flash_deal = $product->flash_deal_product[0]->flash_deal;
                if ($flash_deal) {
                    $start_date = date('Y-m-d H:i:s', strtotime($flash_deal->start_date));
                    $end_date = date('Y-m-d H:i:s', strtotime($flash_deal->end_date));
                    $flash_deal_status = $flash_deal->status == 1 && (($current_date >= $start_date) && ($current_date <= $end_date)) ? 1 : 0;
                    $flash_deal_end_date = $flash_deal->end_date;
                }
            }
            $product['flash_deal_status'] = $flash_deal_status;
            $product['flash_deal_end_date'] = $flash_deal_end_date;
            return $product;
        });
        //end latest product

        //best sell product
        $bestSellProduct = $this->order_details->with(['product.reviews', 'product.flash_deal_product.flash_deal','product.wish_list'=>function($query){
                return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
            }])
            ->whereHas('product', function ($query) {
                $query->active();
            })
            ->select('product_id', DB::raw('COUNT(product_id) as count'))
            ->groupBy('product_id')
            ->orderBy("count", 'desc')
            ->take(10)
            ->get();

        $bestSellProduct?->map(function ($order) use ($current_date) {
            $flash_deal_status = 0;
            $flash_deal_end_date = 0;
            if (count($order->product->flash_deal_product) > 0) {
                $flash_deal = $order->product->flash_deal_product[0]->flash_deal;
                if ($flash_deal) {
                    $start_date = date('Y-m-d H:i:s', strtotime($flash_deal->start_date));
                    $end_date = date('Y-m-d H:i:s', strtotime($flash_deal->end_date));
                    $flash_deal_status = $flash_deal->status == 1 && (($current_date >= $start_date) && ($current_date <= $end_date)) ? 1 : 0;
                    $flash_deal_end_date = $flash_deal->end_date;
                }
            }
            $order->product['flash_deal_status'] = $flash_deal_status;
            $order->product['flash_deal_end_date'] = $flash_deal_end_date;
            return $order;
        });
        //end best sell product

        $deal_of_the_day = DealOfTheDay::join('products', 'products.id', '=', 'deal_of_the_days.product_id')->select('deal_of_the_days.*', 'products.unit_price')->where('products.status', 1)->where('deal_of_the_days.status', 1)->first();
        $random_product = \App\Model\Product::active()->inRandomOrder()->first();

        $main_banner = Banner::where('banner_type', 'Main Banner')->where('published', 1)->latest()->get();

        $footer_banner = Banner::where('banner_type', 'Footer Banner')->where('published', 1)->latest()->take(2)->get();
        $sidebar_banner = Banner::where('banner_type', 'Sidebar Banner')->where('published', 1)->latest()->first();
        $main_section_banner = \App\Model\Banner::where('banner_type', 'Main Section Banner')->where('published', 1)->orderBy('id', 'desc')->latest()->first();
        $top_side_banner = \App\Model\Banner::where('banner_type', 'Top Side Banner')->where('published', 1)->orderBy('id', 'desc')->latest()->first();

        $decimal_point_settings = !empty(\App\CPU\Helpers::get_business_settings('decimal_point_settings')) ? \App\CPU\Helpers::get_business_settings('decimal_point_settings') : 0;
        $user = Helpers::get_customer();

        // theme fashion -- Shop Again From Your Recent Store
        $recent_order_shops = $user != 'offline' ?
                $this->product->with('seller.orders', 'seller.shop')
                    ->whereHas('seller.orders', function ($query) {
                        $query->where(['customer_id' => auth('customer')->id(), 'seller_is' => 'seller']);
                    })->active()
                    ->inRandomOrder()->take(12)->get()
                : [];
        //end theme fashion -- Shop Again From Your Recent Store

        $most_searching_product = Product::with(['wish_list'=>function($query){
            return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
        }])->withSum('tags', 'visit_count')->orderBy('tags_sum_visit_count', 'desc')->get();

        $category_ids = $most_searching_product->pluck('category_id')->unique();

        $categories = Category::withCount(['product'=>function($qc1){
                                $qc1->where(['status'=>'1']);
                            }])->with(['childes' => function ($qc2) {
                                $qc2->with(['childes' => function ($qc3) {
                                    $qc3->withCount(['sub_sub_category_product'])->where('position', 2);
                                }])->withCount(['sub_category_product'])->where('position', 1);
                            }, 'childes.childes'])
                            ->where('position', 0)
                            ->get();

        $product_list_category = \App\CPU\CategoryManager::get_categories_with_counting();
        $colors_in_shop = \App\CPU\ProductManager::get_colors_form_products();

        $most_searching_product = $most_searching_product->take(10);

        $all_products_info = [
            'total_products' => $this->product->active()->count(),
            'total_orders' => $this->order->count(),
            'total_delivary' => $this->order_details->where('payment_status', 'paid')->count(),
            'total_reviews' => $this->review->count(),
        ];

        $most_demanded_product = OrderDetail::select('product_id', DB::raw('COUNT(*) as count'))
                                            ->with(['product'=>function($query){
                                                $query->withCount('wish_list','order_details','order_delivered');
                                            }])
                                            ->whereYear('created_at', '=', date('Y'))
                                            ->groupBy('product_id')->orderBy('count', 'desc')
                                            ->first();

        $most_demanded_product = isset($most_demanded_product)? $most_demanded_product->product : $most_demanded_product;

        // Feature products
        $featured_products = $this->product->active()->where('featured', 1)->take(4)->get();
        // dd($featured_products);
        return view(VIEW_FILE_NAMES['home'],
            compact(
                'bestSellProduct', 'latest_products', 'deal_of_the_day', 'top_sellers', 'main_banner', 'footer_banner',
                'random_product', 'decimal_point_settings', 'more_seller', 'new_seller', 'sidebar_banner', 'main_section_banner', 'top_side_banner', 'recent_order_shops',
                'categories', 'colors_in_shop', 'all_products_info', 'most_searching_product', 'most_demanded_product', 'featured_products', 'promo_banner', 'mega_sell_banner'
            )
        );
    }

    public function theme_all_purpose($request){

        $main_banner = Banner::where('banner_type','Main Banner')->where('published',1)->latest()->get();
        $footer_banner = Banner::where('banner_type', 'Footer Banner')->where('published', 1)->latest()->take(2)->get();

        // Most Searching Categories Products
        $category_ids = Product::withSum('tags', 'visit_count')->orderBy('tags_sum_visit_count', 'desc')->pluck('category_id')->unique();
        $categories = Category::withCount(['product'=>function($qc1){
            $qc1->where(['status'=>'1']);
        }])->whereIn('id', $category_ids)->orderBy('product_count', 'desc')->take(18)->get();

        $brands = Brand::active()->take(15)->get();
        //best sell product
        $bestSellProduct = OrderDetail::with(['product.category','product.wish_list'=>function($query){
                return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
            }, 'product.compare_list'=>function($query){
                return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
            }, 'product.reviews'])
            ->whereHas('product', function ($query) {
                $query->active();
            })
            ->select('product_id', DB::raw('COUNT(product_id) as count'))
            ->groupBy('product_id')
            ->orderBy("count", 'desc')
            ->take(8)
            ->get();


        //featured deal product start
        $featured_deals = Product::with([
            'seller.shop', 'category',
            'flash_deal_product.feature_deal',
            'flash_deal_product.flash_deal' => function($query){
                return $query->whereDate('start_date', '<=', date('Y-m-d'))
                    ->whereDate('end_date', '>=', date('Y-m-d'));
                }, 'wish_list'=>function($query){
                    return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
                }, 'compare_list'=>function($query){
                    return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
                }
                ])->whereHas('flash_deal_product.feature_deal', function($query){
                    $query->whereDate('start_date', '<=', date('Y-m-d'))
                        ->whereDate('end_date', '>=', date('Y-m-d'));
                })->get();
        //featured deal product end

        // Just for you portion
        if (auth('customer')->check()) {
            $orders = $this->order->where(['customer_id' => auth('customer')->id()])->with(['details'])->get();

            if ($orders) {
                $orders = $orders?->map(function ($order) {
                    $order_details = $order->details->map(function ($detail) {
                        $product = json_decode($detail->product_details);
                        $category = json_decode($product->category_ids)[0]->id;
                        $detail['category_id'] = $category;
                        return $detail;
                    });
                    $order['id'] = $order_details[0]->id;
                    $order['category_id'] = $order_details[0]->category_id;

                    return $order;
                });

                $categories = [];
                foreach ($orders as $order) {
                    $categories[] = ($order['category_id']);;
                }
                $ids = array_unique($categories);


                $just_for_you = $this->product->with(['reviews','rating',
                    'wish_list'=>function($query){
                        return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
                    },
                    'compare_list'=>function($query){
                        return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
                    }
                ])->active()->where(function ($query) use ($ids) {
                    foreach ($ids as $id) {
                        $query->orWhere('category_ids', 'like', "%{$id}%");
                    }
                })->inRandomOrder()->take(4)->get();

            } else {

                $just_for_you = $this->product->with(['reviews','rating',
                    'wish_list'=>function($query){
                        return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
                    },
                    'compare_list'=>function($query){
                        return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
                    }
                ])->active()->inRandomOrder()->take(4)->get();

            }
        } else {

            $just_for_you = $this->product->with(['reviews','rating',
                'wish_list'=>function($query){
                    return $query->where('customer_id', Auth::guard('customer')->user()->id ?? 0);
                },
                'compare_list'=>function($query){
                    return $query->where('user_id', Auth::guard('customer')->user()->id ?? 0);
                }
            ])->active()->inRandomOrder()->take(4)->get();

        }
        // end just for you
        $latest_products_count = Product::active()->count();
        $latest_products = Product::with(['category'])->active()->orderBy('id', 'desc')->take(8)->get();


        return view(VIEW_FILE_NAMES['home'], compact('main_banner', 'footer_banner', 'categories', 'bestSellProduct', 'featured_deals',
                                                    'just_for_you', 'latest_products_count', 'latest_products'));
    }


}
