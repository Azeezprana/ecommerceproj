<?php

namespace App\Http\Controllers\Web;

use App\CPU\Helpers;
use App\CPU\OrderManager;
use App\CPU\ProductManager;
use App\CPU\CartManager;
use App\Http\Controllers\Controller;
use App\Model\Admin;
use App\Model\Banner;
use App\Model\Brand;
use App\Model\BusinessSetting;
use App\Model\Cart;
use App\Model\CartShipping;
use App\Model\Category;
use App\Model\Contact;
use App\Model\Coupon;
use App\Model\Currency;
use App\Model\DealOfTheDay;
use App\Model\DeliveryCountryCode;
use App\Model\DeliveryZipCode;
use App\Model\FlashDeal;
use App\Model\FlashDealProduct;
use App\Model\HelpTopic;
use App\Model\OrderDetail;
use App\Model\Product;
use App\Model\Review;
use App\Model\Seller;
use App\Model\ShippingAddress;
use App\Model\Subscription;
use App\Model\ShippingMethod;
use App\Model\Shop;
use App\Model\Order;
use App\Model\Transaction;
use App\Model\Translation;
use App\Traits\CommonTrait;
use App\User;
use App\Model\Wishlist;
use App\Model\ShopFollower;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use function App\CPU\translate;
use App\Model\ShippingType;
use Facade\FlareClient\Http\Response;
use Gregwar\Captcha\PhraseBuilder;
use Gregwar\Captcha\CaptchaBuilder;
use App\CPU\CustomerManager;
use App\CPU\Convert;
use App\Model\ProductCompare;
use Carbon\Carbon;
use App\CPU\BackEndHelper;
use App\Model\HappyHour;
use App\Model\HappyHourProduct;
use App\Model\CorporateUser;
use App\Model\AnniversaryDiscount;
use App\Model\TimeSlot;
use App\Model\Area;
use App\Services\CartPageService;

class WebController extends Controller
{
    use CommonTrait;

    public function __construct(
        private OrderDetail $order_details,
        private Product $product,
        private Wishlist $wishlist,
        private Order $order,
        private Category $category,
        private Brand $brand,
        private Seller $seller,
        private ProductCompare $compare,
    ) {

    }

    public function maintenance_mode()
    {
        $maintenance_mode = Helpers::get_business_settings('maintenance_mode') ?? 0;
        if ($maintenance_mode) {
            return view(VIEW_FILE_NAMES['maintenance_mode']);
        }
        return redirect()->route('home');
    }

    // public function flash_deals($id)
    // {
    //     $customerId = Auth::guard('customer')->id() ?? 0;
    //     $branch_id  = session()->get('branch_id') ?? 1;
    //     $currentTimetwo = now()->format('H:i:s');
    //     $deal = FlashDeal::with(['products.product.reviews', 
    //             'products.product' => function ($query) use ($branch_id, $customerId) {
    //                 $query->active()
    //                       ->where('products.branch_id', $branch_id)
    //                       ->withCustomerPrice($branch_id, $customerId); // ✅ ADD HERE
    //             }
    //         ])
    //         ->where(['id' => $id, 'status' => 1])
    //         ->whereDate('start_date', '<=', date('Y-m-d'))
    //         ->whereDate('end_date', '>=', date('Y-m-d'))
    //         ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTimetwo])
    //         ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTimetwo])
    //         ->first();
            
    //         if (!$deal) {
    //             Toastr::warning(translate('Deal not found or expired.'));
    //             return redirect()->back();
    //         }
            
    //         if (!$deal->products || $deal->products->count() == 0) {

    //             Toastr::warning(translate('No products found for this deal.'));

    //             return redirect()->back();

    //         }

    //         // $discountPrice = FlashDealProduct::with(['product'])->whereHas('product', function ($query) {
    //         //     $query->active();
    //         // })->get()->map(function ($data) {
    //         //     return [
    //         //         'discount' => $data->discount,
    //         //         'sellPrice' => isset($data->product->unit_price) ? $data->product->unit_price : 0,
    //         //         'discountedPrice' => isset($data->product->unit_price) ? $data->product->unit_price - $data->discount : 0,

    //         //     ];
    //         // })->toArray();
            
    //         $discountPrice = FlashDealProduct::with([
    //             'product' => function ($query) use ($branch_id, $customerId) {
    //                 $query->active()
    //                       ->where('products.branch_id', $branch_id)
    //                       ->withCustomerPrice($branch_id, $customerId); // ✅ ADD HERE
    //             }
    //         ])
    //         ->whereHas('product', function ($query) {
    //             $query->active();
    //         })
    //         ->get()
    //         ->map(function ($data) {
    //             $price = $data->product->final_price ?? $data->product->unit_price;
        
    //             return [
    //                 'discount'         => $data->discount,
    //                 'sellPrice'        => $price,
    //                 'discountedPrice' => max($price - $data->discount, 0),
    //             ];
    //         })
    //         ->toArray();


    //     if (isset($deal)) {
    //         return view(VIEW_FILE_NAMES['flash_deals'], compact('deal', 'discountPrice'));
    //     }
    //     Toastr::warning(translate('not_found'));
    //     return back();
    // }
    
    public function flash_deals($id)
    {
        $customerId = Auth::guard('customer')->id() ?? 0;
        $branch_id  = session()->get('branch_id') ?? 1;
        $currentTime = now()->format('H:i:s');
    
        $deal = FlashDeal::with([
                'products.product' => function ($query) use ($branch_id, $customerId) {
                    $query->active()
                          ->where('products.branch_id', $branch_id)
                          ->withCustomerPrice($branch_id, $customerId);
                },
                'products.product.reviews'
            ])
            ->where('id', $id)
            ->where('branch_id',$branch_id)
            ->where('status', 1)
            ->whereDate('start_date', '<=', now()->toDateString())
            ->whereDate('end_date', '>=', now()->toDateString())
            ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTime])
            ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTime])
            ->first();
    
        if (!$deal) {
            Toastr::warning(translate('Deal not found or expired.'));
            return back();
        }
    
        if ($deal->products->isEmpty()) {
            Toastr::warning(translate('No products found for this deal.'));
            return back();
        }
    
        /* -----------------------------------------
           FIXED DISCOUNT PRICE CALCULATION
        ------------------------------------------*/
    
        $discountPrice = $deal->products
            ->filter(fn ($item) => $item->product) // ✅ skip null products
            ->map(function ($item) {
    
                $product = $item->product;
    
                $price = $product->final_price ?? $product->unit_price ?? 0;
    
                return [
                    'product_id'       => $product->id,
                    'discount'         => $item->discount,
                    'sellPrice'        => $price,
                    'discountedPrice' => max($price - $item->discount, 0),
                ];
            })
            ->values()
            ->toArray();
    
        return view(VIEW_FILE_NAMES['flash_deals'], compact('deal', 'discountPrice'));
    }

    
    // public function feature_deals($id)
    // {
    //     // return $id;
    //     $customerId = Auth::guard('customer')->id() ?? 0;
    //     $currentTimetwo = now()->format('H:i:s');
    //     $branch_id  = session()->get('branch_id') ?? 1;
    //     $deal = FlashDeal::with(['products.product.reviews', 
    //                 'products.product' => function ($query) use ($branch_id, $customerId) {
    //                 $query->active()
    //                       ->where('products.branch_id', $branch_id)
    //                       ->withCustomerPrice($branch_id, $customerId); // ✅ ADD HERE
    //             }
    //         ])
    //         ->where(['id' => $id, 'status' => 1])
    //         ->whereDate('start_time', '<=', date('Y-m-d'))
    //         ->whereDate('end_time', '>=', date('Y-m-d'))
    //         ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTimetwo])
    //         ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTimetwo])
    //         ->first();
            
    //          if (!$deal) {
    //             Toastr::warning(translate('Deal not found or expired.'));
    //             return redirect()->back();
    //         }
            
    //          if (!$deal->products || $deal->products->count() == 0) {
    //             Toastr::warning(translate('No products found for this deal.'));
    //             return redirect()->back();
    //         }

    //         // $discountPrice = FlashDealProduct::with(['product'])->whereHas('product', function ($query) {
    //         //     $query->active();
    //         // })->get()->map(function ($data) {
    //         //     return [
    //         //         'discount' => $data->discount,
    //         //         'sellPrice' => isset($data->product->unit_price) ? $data->product->unit_price : 0,
    //         //         'discountedPrice' => isset($data->product->unit_price) ? $data->product->unit_price - $data->discount : 0,

    //         //     ];
    //         //})->toArray();
    //         $discountPrice = FlashDealProduct::with([
    //             'product' => function ($query) use ($branch_id, $customerId) {
    //                 $query->active()
    //                       ->where('products.branch_id', $branch_id)
    //                       ->withCustomerPrice($branch_id, $customerId); // ✅ ADD HERE
    //             }
    //         ])
    //         ->whereHas('product', function ($query) {
    //             $query->active();
    //         })
    //         ->get()
    //         ->map(function ($data) {
    //             $price = $data->product->final_price ?? $data->product->unit_price;
        
    //             return [
    //                 'discount'         => $data->discount,
    //                 'sellPrice'        => $price,
    //                 'discountedPrice' => max($price - $data->discount, 0),
    //             ];
    //         })
    //         ->toArray();
          

    //     if (isset($deal)) {
    //         return view(VIEW_FILE_NAMES['feature_deals'], compact('deal', 'discountPrice'));
    //     }
    //     Toastr::warning(translate('not_found'));
    //     return back();
    // }
    
    public function feature_deals($id)
    {
        $customerId   = Auth::guard('customer')->id() ?? 0;
        $branch_id    = session()->get('branch_id') ?? 1;
        $currentTime  = now()->format('H:i:s');
    
        $deal = FlashDeal::with([
                'products.product' => function ($query) use ($branch_id, $customerId) {
                    $query->active()
                          ->where('products.branch_id', $branch_id)
                          ->withCustomerPrice($branch_id, $customerId);
                },
                'products.product.reviews'
            ])
            ->where('id', $id)
            ->where('status', 1)
            ->where('branch_id',$branch_id)
            ->whereDate('start_time', '<=', now()->toDateString())
            ->whereDate('end_time', '>=', now()->toDateString())
            ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTime])
            ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTime])
            ->first();
    
        if (!$deal) {
            Toastr::warning(translate('Deal not found or expired.'));
            return back();
        }
    
        if ($deal->products->isEmpty()) {
            Toastr::warning(translate('No products found for this deal.'));
            return back();
        }
    
        /* -----------------------------------------
           SAFE DISCOUNT PRICE CALCULATION
        ------------------------------------------*/
    
        $discountPrice = $deal->products
            ->filter(fn ($item) => $item->product) // ✅ avoid null product
            ->map(function ($item) {
    
                $product = $item->product;
                $price   = $product->final_price ?? $product->unit_price ?? 0;
    
                return [
                    'product_id'       => $product->id,
                    'discount'         => $item->discount,
                    'sellPrice'        => $price,
                    'discountedPrice' => max($price - $item->discount, 0),
                ];
            })
            ->values()
            ->toArray();
    
        return view(VIEW_FILE_NAMES['feature_deals'], compact('deal', 'discountPrice'));
    }

    
    
        // public function happy_deals($id)
        // {
        //     $customerId = Auth::guard('customer')->id() ?? 0;
        //     $branch_id  = session()->get('branch_id') ?? 1;
        //     $currentTime = date('Y-m-d H:i:s');
            
        //     $deal = HappyHour::with(['products.product.reviews', 
        //         'products.product' => function ($query) use ($branch_id, $customerId) {
        //                 $query->active()
        //                       ->where('products.branch_id', $branch_id)
        //                       ->withCustomerPrice($branch_id, $customerId); // ✅ ADD HERE
        //             }
        //         ])
        //         ->where(['id' => $id, 'status' => 1])
        //         ->where('start_time', '<=', $currentTime)
        //         ->where('end_time', '>=', $currentTime)
        //         ->first();
            
            
        //      if (!$deal) {
        //         Toastr::warning(translate('Deal not found or expired.'));
        //         return redirect()->back();
        //     }
            
        //         // $discountPrice = HappyHourProduct::with(['product'])->whereHas('product', function ($query) {
        //         //     $query->active();
        //         // })->get()->map(function ($data) {
        //         //     return [
        //         //         'discount' => $data->discount,
        //         //         'sellPrice' => isset($data->product->unit_price) ? $data->product->unit_price : 0,
        //         //         'discountedPrice' => isset($data->product->unit_price) ? $data->product->unit_price - $data->discount : 0,
    
        //         //     ];
        //         // })->toArray();
        //         $discountPrice = FlashDealProduct::with([
        //             'product' => function ($query) use ($branch_id, $customerId) {
        //                 $query->active()
        //                       ->where('products.branch_id', $branch_id)
        //                       ->withCustomerPrice($branch_id, $customerId); // ✅ ADD HERE
        //             }
        //         ])
        //         ->whereHas('product', function ($query) {
        //             $query->active();
        //         })
        //         ->get()
        //         ->map(function ($data) {
        //             $price = $data->product->final_price ?? $data->product->unit_price;
            
        //             return [
        //                 'discount'         => $data->discount,
        //                 'sellPrice'        => $price,
        //                 'discountedPrice' => max($price - $data->discount, 0),
        //             ];
        //         })
        //         ->toArray();
    
            
        //     if (isset($deal)) {
        //         return view(VIEW_FILE_NAMES['happy_hour_deals'], compact('deal', 'discountPrice'));
        //     }
        //     Toastr::warning(translate('not_found'));
        //     return back();
        // }
        
    public function happy_deals($id)
    {
        $customerId  = Auth::guard('customer')->id() ?? 0;
        $branch_id   = session()->get('branch_id') ?? 1;
        $currentTimetwo = now()->format('H:i:s');
    
        $deal = HappyHour::with([
                'products.product' => function ($query) use ($branch_id, $customerId) {
                    $query->active()
                          ->where('products.branch_id', $branch_id)
                          ->withCustomerPrice($branch_id, $customerId);
                },
                'products.product.reviews'
            ])
            ->where('id', $id)
            ->where('branch_id',$branch_id)
            ->where('status', 1)
            ->whereDate('start_time', '<=', date('Y-m-d'))
            ->whereDate('end_time', '>=', date('Y-m-d'))
            ->whereTime('start_time', '<=', $currentTimetwo)
            ->whereTime('end_time', '>=', $currentTimetwo)
            ->first();
    
        if (!$deal) {
            Toastr::warning(translate('Deal not found or expired.'));
            return back();
        }
    
        if ($deal->products->isEmpty()) {
            Toastr::warning(translate('No products found for this deal.'));
            return back();
        }
    
        /* -----------------------------------------
           SAFE DISCOUNT PRICE CALCULATION
        ------------------------------------------*/
    
        $discountPrice = $deal->products
            ->filter(fn ($item) => $item->product) // ✅ skip null products
            ->map(function ($item) {
    
                $product = $item->product;
                $price   = $product->final_price ?? $product->unit_price ?? 0;
    
                return [
                    'product_id'       => $product->id,
                    'discount'         => $item->discount,
                    'sellPrice'        => $price,
                    'discountedPrice' => max($price - $item->discount, 0),
                ];
            })
            ->values()
            ->toArray();
    
        return view(
            VIEW_FILE_NAMES['happy_hour_deals'],
            compact('deal', 'discountPrice')
        );
    }


    public function search_shop(Request $request)
    {
        $key = explode(' ', $request['shop_name']);
        $sellers = Shop::where(function ($q) use ($key) {
            foreach ($key as $value) {
                $q->orWhere('name', 'like', "%{$value}%");
            }
        })->whereHas('seller', function ($query) {
            return $query->where(['status' => 'approved']);
        })->paginate(30);
        return view(VIEW_FILE_NAMES['all_stores_page'], compact('sellers'));
    }

    public function all_categories()
    {
        $categories = Category::all();
        return view('web-views.categories', compact('categories'));
    }
    
    public function all_new_categories(Request $request)
    {
        $branch_id = session()->get('branch_id') ?? 1;

        $categories = Category::withCount([
                'product as product_count' => function($q) use ($branch_id) {
                    $q->where('branch_id', $branch_id);
                }
            ])
            ->when($request->order_by, function($q) use ($request) {
                $q->orderBy('name', $request->order_by);
            })
            ->when($request->search, function($q) use ($request) {
                $q->where('name','LIKE','%'.$request->search.'%');
            })
            ->where('home_status', 1)
            ->where('position', 0)
            ->latest()
            ->paginate(24);


        
        $order_by = $request->order_by;
        $search_keyword = $request->search;
        return view(VIEW_FILE_NAMES['all_categories'], compact('categories','order_by','search_keyword'));
    }

    public function categories_by_category($id)
    {
        $category = Category::with(['childes.childes'])->where('id', $id)->first();
        return response()->json([
            'view' => view('web-views.partials._category-list-ajax', compact('category'))->render(),
        ]);
    }

    // public function all_brands(Request $request)
    // {
    //     $branch_id = session()->get('branch_id') ?? 1;
    //     $brands = Brand::active()->withCount('brandProducts')
    //                             ->when($request->has('order_by'), function($query) use($request){
    //                                 $query->orderBy('name', $request->order_by);
    //                             })->when($request->has('search'), function($query) use($request){
    //                                 $query->where('name', 'LIKE', '%' . $request->search . '%');
    //                             })->latest()->paginate(24);

    //     $order_by = $request->order_by;
    //     $search_keyword = $request->search;

    //     return view(VIEW_FILE_NAMES['all_brands'], compact('brands','order_by','search_keyword'));
    // }
    
    public function all_brands(Request $request)
    {
        $branch_id = session()->get('branch_id') ?? 1;
    
        $brands = Brand::active()
            ->withCount([
                'brandProducts as brand_products_count' => function($q) use ($branch_id) {
                    $q->where('branch_id', $branch_id);
                }
            ])
            ->when($request->order_by, function($query) use ($request) {
                $query->orderBy('name', $request->order_by);
            })
            ->when($request->search, function($query) use ($request) {
                $query->where('name', 'LIKE', '%' . $request->search . '%');
            })
            ->latest()
            ->paginate(24);
    
        $order_by       = $request->order_by;
        $search_keyword = $request->search;
    
        return view(VIEW_FILE_NAMES['all_brands'], compact('brands','order_by','search_keyword'));
    }

    public function all_sellers(Request $request)
    {
        $business_mode=Helpers::get_business_settings('business_mode');
        if(isset($business_mode) && $business_mode=='single')
        {
            Toastr::warning(translate('access_denied!!'));
            return back();
        }
        $sellers = Shop::with(['product.rating' => function($query){
            $query->active();
        }])->withCount('product')->whereHas('seller', function ($query) {
            return $query->approved();
        })->when($request->has('order_by'), function($query) use ($request){
            $query->orderBy('name', $request->order_by);
        })->paginate(12);

        $order_by = $request->order_by;

        return view(VIEW_FILE_NAMES['all_stores_page'], compact('sellers','order_by'));
    }

    public function seller_profile($id)
    {
        $seller_info = Seller::find($id);
        return view('web-views.seller-profile', compact('seller_info'));
    }

    public function searched_products(Request $request)
    {
        $request->validate([
            'name' => 'required',
        ], [
            'name.required' => 'Product name is required!',
        ]);

        $result = ProductManager::search_products_web($request['name'], $request['category_id']);
        $products = $result['products'];

        if ($products == null) {
            $result = ProductManager::translated_product_search_web($request['name'], $request['category_id']);
            $products = $result['products'];
        }

        return response()->json([
            'result' => view(VIEW_FILE_NAMES['product_search_result'], compact('products'))->render(),
        ]);
    }

    // global search for theme fashion compare list
    public function searched_products_for_compare_list(Request $request)
    {
        $request->validate([
            'name' => 'required',
        ], [
            'name.required' => 'Product name is required!',
        ]);
        $compare_id = $request['compare_id'];
        $result = ProductManager::search_products_web($request['name']);
        $products = $result['products'];
        if ($products == null) {
            $result = ProductManager::translated_product_search_web($request['name']);
            $products = $result['products'];
        }
        return response()->json([
            'result' => view(VIEW_FILE_NAMES['product_search_result_for_compare_list'], compact('products','compare_id'))->render(),
        ]);

    }

    // public function checkout_details(Request $request)
    // {
    //     $cart_group_ids = CartManager::get_cart_group_ids();
    //     $shippingMethod = Helpers::get_business_settings('shipping_method');
        
    //     $self_pickup_process_type = 'delivery';
    //     $physical_product_view = false;
    //     foreach($cart_group_ids as $group_id) {
    //         $carts = Cart::where('cart_group_id', $group_id)->get();
    //         foreach ($carts as $cart) {
    //             if ($cart->product_type == 'physical') {
    //                 $physical_product_view = true;
    //             }
    //         }
    //     }

    //     foreach($cart_group_ids as $group_id) {
    //         $carts = Cart::where('cart_group_id', $group_id)->get();

    //         $physical_product = false;
    //         foreach ($carts as $cart) {
    //             $self_pickup_process_type = $cart->self_shipping_type;
    //             if ($cart->product_type == 'physical') {
    //                 $physical_product = true;
    //             }
    //         }
    //         if($physical_product) {
    //             foreach ($carts as $cart) {
    //                 if ($shippingMethod == 'inhouse_shipping') {
    //                     $admin_shipping = ShippingType::where('seller_id', 0)->first();
    //                     $shipping_type = isset($admin_shipping) == true ? $admin_shipping->shipping_type : 'order_wise';
    //                 } else {
    //                     if ($cart->seller_is == 'admin') {
    //                         $admin_shipping = ShippingType::where('seller_id', 0)->first();
    //                         $shipping_type = isset($admin_shipping) == true ? $admin_shipping->shipping_type : 'order_wise';
    //                     } else {
    //                         $seller_shipping = ShippingType::where('seller_id', $cart->seller_id)->first();
    //                         $shipping_type = isset($seller_shipping) == true ? $seller_shipping->shipping_type : 'order_wise';
    //                     }
    //                 }
                    
    //                 $free_shipping_limit_cost = Helpers::get_business_settings('free_delivery_order_amount');
    //                 $grand_total = CartManager::cart_grand_total_without_shipping_cost();
    //                 $total_amount = BackEndHelper::usd_to_currency($grand_total - (session()->has('coupon_discount') ? session('coupon_discount') : 0));
    //                 $cart_shipping_method=Helpers::get_business_settings('cart_shipping_method');
    //                 $radius_based_delivery_status = Helpers::get_business_settings('radius_based_delivery_status');
    //                 if ($physical_product && $shipping_type == 'order_wise' && $cart_shipping_method == 1) {
    //                     $cart_shipping = CartShipping::where('cart_group_id', $cart->cart_group_id)->first();
    //                     if ((!isset($cart_shipping)||$cart_shipping->shipping_method_id==NULL) && $cart->self_shipping_type=='delivery' && floatval($total_amount) < floatval($free_shipping_limit_cost) && $radius_based_delivery_status == 0) {
    //                         if (floatval($total_amount) < floatval($free_shipping_limit_cost)){
    //                             Toastr::info(translate('select_shipping_method_first'));
    //                             return redirect('shop-cart');
    //                         }
                           
    //                     }
    //                 }
                    
    //                 $time_slot_enable=BusinessSetting::where('type','delivery_time_slot_restriction')->first('value')->value;
    //                 $area_wise_time_slots=BusinessSetting::where('type','area_wise_time_slots')->first('value')->value;
    //                 if($time_slot_enable==1 && $area_wise_time_slots==0){
                        
    //                     $cart_shipping_del_date = CartShipping::where(['cart_group_id'=> $cart->cart_group_id])->first('delivery_date');
    //                     if ($cart_shipping_del_date==null||$cart_shipping_del_date->delivery_date==null) {
    //                         Toastr::info(translate('Select Delivery Date'));
    //                         return redirect('shop-cart');
    //                     }
    //                     $cart_shipping_time_slot = CartShipping::where(['cart_group_id'=> $cart->cart_group_id])->first('time_slot_id');
    //                     if (($cart_shipping_del_date==null||$cart_shipping_time_slot->time_slot_id==null)) {
    //                         Toastr::info(translate('Select Delivery Time Slot'));
    //                         return redirect('shop-cart');
    //                     }
                        
    //                     $selected_date = $cart_shipping_del_date->delivery_date;
    //                     $time_slot_id = $cart_shipping_time_slot->time_slot_id;
                        
    //                     $current_date = Carbon::now()->format('Y-m-d');
    //                     $current_time = Carbon::now(); // only once
    //                     if ($selected_date < $current_date) {
    //                         Toastr::info(translate('Selected delivery date is in the past. Please choose a valid date.'));
    //                         return redirect('shop-cart');
    //                     }
    //                     if ($selected_date == $current_date && $time_slot_id != null) {
    //                         $time_slot = TimeSlot::find($time_slot_id); // Get time slot details
                        
    //                         if ($time_slot && $time_slot->start_time) {
    //                             $slot_start_time = Carbon::createFromFormat('H:i:s', $time_slot->start_time);
                        
    //                             // If cut_off_time is null, use default "00:00:00"
    //                             $cutoff_string = trim($time_slot->cut_off_time ?? '00:00:00');
    //                             [$cutoffHours, $cutoffMinutes, $cutoffSeconds] = explode(':', $cutoff_string);
                        
    //                             $cutoff_time = $slot_start_time->copy()
    //                                 ->subHours((int) $cutoffHours)
    //                                 ->subMinutes((int) $cutoffMinutes)
    //                                 ->subSeconds((int) $cutoffSeconds);
                        
    //                             if ($current_time->gt($cutoff_time)) {
    //                                 Toastr::info(translate('Selected time slot is no longer available. Please choose another.'));
    //                                 return redirect('checkout-payment');
    //                             }
    //                         }
    //                     }
                        
                        
                        
    //                 }
    //             }
    //         }
    //     }
        
    //     $now = Carbon::now();
    //     $sub_total=0;
    //     $total_tax=0;
    //     $total_discount_on_product=0;
    //     $discount = 0;
    //     $mimimum_order_amount=BusinessSetting::where('type','minimum_order_amount')->first()->value;
    //     $cart=CartManager::get_cart();
    //     if($cart->count() > 0){
    //         foreach($cart as $key => $cartItem){
    //             $sub_total+=$cartItem['price']*$cartItem['quantity'];
    //             $total_tax+=$cartItem['tax_model']=='exclude' ? ($cartItem['tax']*$cartItem['quantity']):0;
    //             $total_discount_on_product+=$cartItem['discount']*$cartItem['quantity'];
    //         }
    //         $amount = $sub_total-$total_discount_on_product;
    //         $amount = BackEndHelper::usd_to_currency($amount);
    //         if($mimimum_order_amount>$amount){
    //             Toastr::info(translate('Minimum Order Amount '.$mimimum_order_amount.' !'));
    //             return redirect('shop-cart');
    //         }
    //         $type_of_d = 'anniversary_discounts';
    //         $customerId = auth('customer')->id() ?? 0;
    //         $corporatedata = CorporateUser::join(
    //                 'anniversary_discounts',
    //                 'corporate_users.corporate_id',
    //                 '=',
    //                 'anniversary_discounts.customer_type'
    //             )
    //             ->where('corporate_users.customer_id', $customerId)
    //             ->where('anniversary_discounts.status', 1)
    //             ->where('anniversary_discounts.start_time', '<=', $now)
    //             ->where('anniversary_discounts.end_time', '>=', $now)
    //             ->first();
            
    //         if(!isset($corporatedata)){
    //             $type_of_d = 'standard_discount';
    //             $corporatedata = CorporateUser::join('corporate_coupons', 'corporate_users.corporate_id', '=', 'corporate_coupons.id')
    //             ->where('corporate_users.customer_id', $customerId)
    //             ->where('corporate_coupons.status', 1)
    //             ->first();
    //         }
            
    //         $coupon = optional($corporatedata)->corporate_id
    //             ? Coupon::where('corporate_id', $corporatedata->corporate_id)->first()
    //             : null;
            
    //         // Step 2: Get the coupon code safely
    //         $couponCode = optional($coupon)->code;
            
    //         // Step 3: Check if the logged-in customer has already used this coupon
    //         $hasUsedCoupon = false;
            
    //         if ($couponCode) {
    //             $hasUsedCoupon = Order::where('customer_id', Auth::guard('customer')->id())
    //                 ->where('coupon_code', $couponCode)
    //                 ->groupBy('order_group_id')
    //                 ->exists(); // more efficient than count()
    //         }
    //         if(!session()->has('coupon_discount') && isset($corporatedata) && !empty($corporatedata) && ($hasUsedCoupon || $type_of_d == 'anniversary_discounts')){
    //             if($corporatedata->discount_type == 'percentage'){
    //                 $discount = (($amount / 100) * $corporatedata->discount_amount);
    //             }else{
    //                 if ($amount > $corporatedata->discount_amount){
    //                     $discount = $corporatedata->discount_amount;
    //                 }
    //             }
    //             session()->put('coupon_discount', $discount);
    //             session()->put('coupon_corporate_id', $corporatedata->corporate_id);
    //             session()->put('coupon_corporate_name', $corporatedata->corporate_name);
    //             session()->put('coupon_corporate_type', 'corporate_coupon');
    //             session()->put('coupon_corporate_type_of_d', $type_of_d);
    //         }
            
    //     }

    //     $country_restrict_status = Helpers::get_business_settings('delivery_country_restriction');
    //     $zip_restrict_status = Helpers::get_business_settings('delivery_zip_code_area_restriction');

    //     if ($country_restrict_status) {
    //         $countries = $this->get_delivery_country_array();
    //     } else {
    //         $countries = COUNTRIES;
    //     }
    //     $cities = UAE_CITIES;
    //     if ($zip_restrict_status) {
    //         $zip_codes = DeliveryZipCode::all();
    //     } else {
    //         $zip_codes = 0;
    //     }

    //     $billing_input_by_customer=Helpers::get_business_settings('billing_input_by_customer');
    //     $default_location=Helpers::get_business_settings('default_location');
    //     $shipping_addresses = ShippingAddress::where('customer_id',auth('customer')->id())->where('is_billing',0)->get();
    //     $billing_addresses = ShippingAddress::where('customer_id',auth('customer')->id())->where('is_billing',1)->get();

    //     if (count($cart_group_ids) > 0) {
    //         if($self_pickup_process_type == 'self_pickup' && (count($shipping_addresses)>0 || count($billing_addresses)>0)){

    //             if(count($shipping_addresses)>0 && count($billing_addresses)>0){

    //                 session()->put('address_id', $shipping_addresses->sortByDesc('updated_at')->first()->id);

    //                 session()->put('billing_address_id', $billing_addresses->sortByDesc('updated_at')->first()->id);

    //             }else{

    //                 $latestShippingId = $shipping_addresses->sortByDesc('updated_at')->first()->id;

    //                 session()->put('address_id', $latestShippingId);

    //                 session()->put('billing_address_id', $latestShippingId);

    //             }
    //             return redirect()->route('checkout-payment');
    //         }else{
    //             return view(VIEW_FILE_NAMES['order_shipping'], compact('physical_product_view', 'zip_codes', 'country_restrict_status',
    //                 'zip_restrict_status', 'countries','billing_input_by_customer','default_location','shipping_addresses','billing_addresses', 'cities'));
    //         }

    //     }

    //     Toastr::info(translate('no_items_in_basket'));
    //     return redirect('/');
    // }
    
    
    public function checkout_details(Request $request)
    {
        $cart_group_ids = CartManager::get_cart_group_ids();
        if (empty($cart_group_ids)) {
            Toastr::info(translate('no_items_in_basket'));
            return redirect('/');
        }
        
        // 2️⃣ Find cart issues that BLOCK checkout
        $cartAlerts = Cart::where('customer_id', auth('customer')->id() ?? 0)
            ->whereIn('price_change_status', [2, 3, 4]) // ❌ BLOCKING STATES
            ->get();
    
        if ($cartAlerts->isNotEmpty()) {
    
            // 3️⃣ Show detailed toastr messages (customer friendly)
            foreach ($cartAlerts as $item) {
    
                switch ($item->price_change_status) {
    
                    case 2:
                        Toastr::error(
                            translate('Some products are no longer available. Please remove them to continue.')
                        );
                        break;
    
                    case 3:
                        Toastr::error(
                            translate('Some selected variants are unavailable. Please update your cart.')
                        );
                        break;
    
                    case 4:
                        Toastr::error(
                            translate('Some items are out of stock. Please adjust quantities.')
                        );
                        break;
                }
            }
    
            // 4️⃣ Redirect back to cart page
            return redirect()->route('shop-cart');
        }
        
        // 🔹 Preload all settings at once
        $free_shipping_limit_cost = CartManager::get_free_delivery_order_amount();
            if (empty($free_shipping_limit_cost)) {
                $free_shipping_limit_cost = Helpers::get_business_settings('free_delivery_order_amount') ?? 0;
            }
            $express = CartManager::get_express_delivery();
        $settings = [
            'shipping_method' => Helpers::get_business_settings('shipping_method'),
            'free_shipping_limit_cost' => $free_shipping_limit_cost,
            'cart_shipping_method' => Helpers::get_business_settings('cart_shipping_method'),
            'radius_based_delivery_status' => Helpers::get_business_settings('radius_based_delivery_status'),
            'delivery_time_slot_restriction' => optional(BusinessSetting::where('type','delivery_time_slot_restriction')->first())->value,
            'area_wise_time_slots' => optional(BusinessSetting::where('type','area_wise_time_slots')->first())->value,
            'minimum_order_amount' => optional(BusinessSetting::where('type','minimum_order_amount')->first())->value,
            'country_restrict_status' => Helpers::get_business_settings('delivery_country_restriction'),
            'zip_restrict_status' => Helpers::get_business_settings('delivery_zip_code_area_restriction'),
            'billing_input_by_customer' => Helpers::get_business_settings('billing_input_by_customer'),
            'default_location' => Helpers::get_business_settings('default_location'),
            'express_order_start_time' => $express['express_order_start_time'],
            'express_order_end_time' => $express['express_order_end_time'],
        ];
        
        $currentTime = Carbon::now()->format('H:i');
        $isExpressAvailable = $currentTime >= $settings['express_order_start_time'] && $currentTime <= $settings['express_order_end_time'];
        $shippingTypes = ShippingType::whereIn('seller_id', array_merge([0], Cart::distinct('seller_id')->pluck('seller_id')->toArray()))
            ->get()
            ->keyBy('seller_id');
    
        $physical_product_view = false;
        $now = Carbon::now();
    
        // 🔹 Preload all carts in one query
        $allCarts = Cart::whereIn('cart_group_id', $cart_group_ids)->get()->groupBy('cart_group_id');
        
        
        
        // ✅ Preload all necessary data before looping
        $groupIds = array_keys($allCarts->toArray());
        
        // 🔹 If express delivery is not available, disable it in CartShipping
        if (!$isExpressAvailable) {
            CartShipping::whereIn('cart_group_id', $groupIds)
                ->update(['express_delivery' => 0]);
        }
        
        $cartShippings = CartShipping::whereIn('cart_group_id', $groupIds)->get()->keyBy('cart_group_id');
        $timeSlotIds = $cartShippings->pluck('time_slot_id')->filter()->unique();
        $timeSlots = TimeSlot::whereIn('id', $timeSlotIds)->get()->keyBy('id');
        
        // ✅ Pre-calculate total amount once
        $total_amount = BackEndHelper::usd_to_currency(
            CartManager::cart_grand_total_without_shipping_cost() -
            (session('coupon_discount') ?? 0)
        );
        
        // ✅ Cache default shipping type
        $default_shipping_type = optional($shippingTypes->get(0))->shipping_type ?? 'order_wise';
        
        foreach ($allCarts as $group_id => $carts) {
            $hasPhysical = $carts->contains('product_type', 'physical');
            if ($hasPhysical) {
                $physical_product_view = true;
            }
        
            // Get cart_shipping once per group
            $cart_shipping = $cartShippings->get($group_id);
        
            // Get first cart for common values
            $firstCart = $carts->first();
            $seller_id = $firstCart->seller_id ?? 0;
            $self_shipping_type = $firstCart->self_shipping_type ?? 'delivery';
        
            // Determine shipping type once
            $shipping_type = $settings['shipping_method'] == 'inhouse_shipping'
                ? $default_shipping_type
                : (optional($shippingTypes->get($seller_id))->shipping_type ?? 'order_wise');
        
            // ✅ Shipping validation (executed once per group)
            if (
                $hasPhysical &&
                $shipping_type == 'order_wise' &&
                $settings['cart_shipping_method'] == 1 &&
                $settings['radius_based_delivery_status'] == 0
            ) {
                if (
                    (!$cart_shipping || $cart_shipping->shipping_method_id == null) &&
                    $self_shipping_type == 'delivery' &&
                    floatval($total_amount) < floatval($settings['free_shipping_limit_cost'])
                ) {
                    Toastr::info(translate('select_shipping_method_first'));
                    return redirect('shop-cart');
                }
            }
        
            // 🕒 Delivery time slot checks
            if ($settings['delivery_time_slot_restriction'] == 1 && $settings['area_wise_time_slots'] == 0) {
                if (!$cart_shipping || (!$cart_shipping->delivery_date && $cart_shipping->express_delivery == 0)) {
                    Toastr::info(translate('Select Delivery Date'));
                    return redirect('shop-cart');
                }
        
                if (!$cart_shipping->time_slot_id && $cart_shipping->express_delivery == 0) {
                    Toastr::info(translate('Select Delivery Time Slot'));
                    return redirect('shop-cart');
                }
        
                $selected_date = $cart_shipping->delivery_date;
                $time_slot = $timeSlots->get($cart_shipping->time_slot_id);
                $current_date = $now->format('Y-m-d');
        
                // 🚫 Past date check
                if ($selected_date < $current_date) {
                    Toastr::info(translate('Selected delivery date is in the past. Please choose a valid date.'));
                    return redirect('shop-cart');
                }
        
                // 🚫 Same-day cutoff validation
                if ($selected_date == $current_date && $time_slot && $time_slot->start_time) {
                    $slot_start = Carbon::createFromFormat('H:i:s', $time_slot->start_time);
                    $cutoff_string = trim($time_slot->cut_off_time ?? '00:00:00');
                    [$h, $m, $s] = explode(':', $cutoff_string);
                    $cutoff_time = $slot_start->copy()->subHours($h)->subMinutes($m)->subSeconds($s);
        
                    if ($now->gt($cutoff_time)) {
                        Toastr::info(translate('Selected time slot is no longer available. Please choose another.'));
                        return redirect('shop-cart');
                    }
                }
            }
        }
 
        // 🧾 Cart summary and minimum order check
        $cart = CartManager::get_cart();
        if ($cart->isEmpty()) {
            Toastr::info(translate('no_items_in_basket'));
            return redirect('/');
        }
    
        $sub_total = $cart->sum(fn($c) => $c['price'] * $c['quantity']);
        $total_discount = $cart->sum(fn($c) => $c['discount'] * $c['quantity']);
        $amount = BackEndHelper::usd_to_currency($sub_total - $total_discount);
    
        if ($amount < $settings['minimum_order_amount']) {
            Toastr::info(translate('Minimum Order Amount '.$settings['minimum_order_amount'].' !'));
            return redirect('shop-cart');
        }
    
        // 🏢 Corporate / anniversary discount logic
        $customerId = auth('customer')->id() ?? 0;
        // $corporatedata = CorporateUser::join('anniversary_discounts', 'corporate_users.corporate_id', '=', 'anniversary_discounts.customer_type')
        //     ->where('corporate_users.customer_id', $customerId)
        //     ->where('anniversary_discounts.status', 1)
        //     ->whereBetween($now, ['anniversary_discounts.start_time', 'anniversary_discounts.end_time'])
        //     ->first();
    
        // $type_of_d = $corporatedata ? 'anniversary_discounts' : 'standard_discount';
        // if (!$corporatedata) {
        //     $corporatedata = CorporateUser::join('corporate_coupons', 'corporate_users.corporate_id', '=', 'corporate_coupons.id')
        //         ->where('corporate_users.customer_id', $customerId)
        //         ->where('corporate_coupons.status', 1)
        //         ->first();
        // }
        
        $corporatedata = CorporateUser::join(
        'anniversary_discounts',
        'corporate_users.corporate_id',
        '=',
        'anniversary_discounts.customer_type'
        )
        ->where('corporate_users.customer_id', $customerId)
        ->where('anniversary_discounts.status', 1)
        ->whereRaw('? BETWEEN anniversary_discounts.start_time AND anniversary_discounts.end_time', [$now])
        ->first();

        $type_of_d = $corporatedata ? 'anniversary_discounts' : 'standard_discount';
        
        if (!$corporatedata) {
            $corporatedata = CorporateUser::join('corporate_coupons', 'corporate_users.corporate_id', '=', 'corporate_coupons.id')
                ->where('corporate_users.customer_id', $customerId)
                ->where('corporate_coupons.status', 1)
                ->first();
        }

    
        if ($corporatedata && !session()->has('coupon_discount')) {
            // $coupon = Coupon::where('corporate_id', $corporatedata->corporate_id)->first();
            // $couponCode = $coupon->code ?? null;
    
            // $hasUsed = $couponCode && Order::where('customer_id', $customerId)
            //     ->where('coupon_code', $couponCode)
            //     ->exists();
    
            // if ($hasUsed || $type_of_d == 'anniversary_discounts') {
            //     $discount = ($corporatedata->discount_type == 'percentage')
            //         ? ($amount * $corporatedata->discount_amount / 100)
            //         : min($amount, $corporatedata->discount_amount);
    
            //     session([
            //         'coupon_discount' => $discount,
            //         'coupon_corporate_id' => $corporatedata->corporate_id,
            //         'coupon_corporate_name' => $corporatedata->corporate_name,
            //         'coupon_corporate_type' => 'corporate_coupon',
            //         'coupon_corporate_type_of_d' => $type_of_d,
            //     ]);
            // }
            $corporateCouponCodes = Coupon::where('corporate_id', $corporatedata->corporate_id)
                ->where('status', 1)
                ->pluck('code')
                ->toArray();

            $hasUsedAnyCorporateCoupon = false;
            if (!empty($corporateCouponCodes)) {
                $hasUsedAnyCorporateCoupon = Order::where('customer_id', $customerId)
                    ->whereIn('coupon_code', $corporateCouponCodes)
                    ->exists();
            }
            
            if ($type_of_d === 'anniversary_discounts' || $hasUsedAnyCorporateCoupon) {
            
                $discount = ($corporatedata->discount_type === 'percentage')
                    ? ($amount * $corporatedata->discount_amount / 100)
                    : min($amount, $corporatedata->discount_amount);
            
                session([
                    'coupon_discount' => $discount,
                    'coupon_corporate_id' => $corporatedata->corporate_id,
                    'coupon_corporate_name' => $corporatedata->corporate_name,
                    'coupon_corporate_type' => 'corporate_coupon',
                    'coupon_corporate_type_of_d' => $type_of_d,
                ]);
            }
        }
    
        // 🌍 Delivery restriction
        $countries = $settings['country_restrict_status'] ? $this->get_delivery_country_array() : COUNTRIES;
        $cities = UAE_CITIES;
        $zip_codes = $settings['zip_restrict_status'] ? DeliveryZipCode::all() : collect();
    
        // 📦 Shipping and billing
        $shipping_addresses = ShippingAddress::where('customer_id', auth('customer')->id())->get();
        $billing_addresses = $shipping_addresses->where('is_billing', 1);
        $shipping_addresses = $shipping_addresses->where('is_billing', 0);
    
        $self_pickup_process_type = $allCarts->flatten()->first()->self_shipping_type ?? 'delivery';
    
        if ($self_pickup_process_type == 'self_pickup' && ($shipping_addresses->isNotEmpty() || $billing_addresses->isNotEmpty())) {
            $latestShip = $shipping_addresses->sortByDesc('updated_at')->first();
            $latestBill = $billing_addresses->sortByDesc('updated_at')->first() ?? $latestShip;
    
            session()->put('address_id', $latestShip->id ?? null);
            session()->put('billing_address_id', $latestBill->id ?? null);
    
            return redirect()->route('checkout-payment');
        }
        $country_restrict_status = $settings['country_restrict_status'];
        $zip_restrict_status = $settings['zip_restrict_status'];
        $billing_input_by_customer = $settings['billing_input_by_customer'];
        $default_location = $settings['default_location'];
        $branchId = session('branch_id');

        $query = Area::where('status', 1);
        
        if ($branchId && $branchId !== 'all') {
            $query->where('branch_id', $branchId);
        }
        
        $areas = Helpers::get_business_settings('area_creation_flag') == 1
            ? $query->orderBy('area_name')->get()
            : collect();
        
        return view(VIEW_FILE_NAMES['order_shipping'], compact(
            'physical_product_view', 'zip_codes',
            'countries', 'cities',
            'shipping_addresses', 'billing_addresses',
            'country_restrict_status',
            'zip_restrict_status',
            'billing_input_by_customer',
            'default_location',
            'areas'
            
        ));
        
        
    }

    
    
    public function getCitiesByCountry(Request $request){
        if($request->country_code){
            if($request->country_code == "United Arab Emirates" || $request->country_code == "AE"){
                $cities = UAE_CITIES;
                return response()->json(['status' => 1 , 'data' => $cities ]);
            } else if($request->country_code == "India" || $request->country_code == "IN"){
                return response()->json(['status' => 2 , 'data' => 'No citites Found' ]);
            } else{
                return response()->json(['status' => 0 , 'data' => 'No citites Found' ]);
            }
        }
    }
    
    
    public function getAreasByCities(Request $request){
         
        if($request->city_code){
            if($request->city_code == "Abu Dhabi" || $request->city_code == "AUH" || 
               $request->city_code == "Dubai" || $request->city_code == "DXB" ||
               $request->city_code == "Sharjah" || $request->city_code == "SHJ" ||
               $request->city_code == "Al Ain" || $request->city_code == "AAN" ||
               $request->city_code == "Ajman" || $request->city_code == "AJM" ||
               $request->city_code == "Ras Al Khaimah" || $request->city_code == "RAK" ||
               $request->city_code == "Fujairah" || $request->city_code == "FUJ" ||
               $request->city_code == "Umm Al-Quwain" || $request->city_code == "UAQ" ||
               $request->city_code == "Khor Fakkan" || $request->city_code == "KFK" ||
               $request->city_code == "Kalba" || $request->city_code == "KAL" ||
               $request->city_code == "Dibba Al-Fujairah" || $request->city_code == "DBF" ||
               $request->city_code == "Dibba Al-Hisn" || $request->city_code == "DBH" ||
               $request->city_code == "Madinat Zayed" || $request->city_code == "MDZ" ||
               $request->city_code == "Ruwais" || $request->city_code == "RUW"){
               $areas = UAE_AREA_CODES;
               $cityCode = $request->city_code;
               $filteredAreas = collect($areas)->filter(function ($area) use ($cityCode) {
                    return ($area['city_code'] === $cityCode || $area['city_name'] === $cityCode) && (!isset($area['status']) || $area['status'] == 1);
               })->values();
               
               if ($filteredAreas) {
                    return response()->json(['status' => 1, 'data' => $filteredAreas]);
                }
                
                return response()->json(['status' => 1 , 'data' => 'No Areas Found' ]);
            }else{
                return response()->json(['status' => 0 , 'data' => 'No Areas Found' ]);
            }
        }
    }

    // public function checkout_payment()
    // {
    //     $cart_group_ids = CartManager::get_cart_group_ids();
    //     $shippingMethod = Helpers::get_business_settings('shipping_method');

    //     $physical_products[] = false;
    //     foreach($cart_group_ids as $group_id) {
    //         $carts = Cart::where('cart_group_id', $group_id)->get();
    //         $physical_product = false;
    //         foreach ($carts as $cart) {
    //             if ($cart->product_type == 'physical') {
    //                 $physical_product = true;
    //             }
    //         }
    //         $physical_products[] = $physical_product;
    //     }
    //     unset($physical_products[0]);

    //     $cod_not_show = in_array(false, $physical_products);

    //     foreach($cart_group_ids as $group_id) {
    //         $carts = Cart::where('cart_group_id', $group_id)->get();

    //         $physical_product = false;
    //         foreach ($carts as $cart) {
    //             if ($cart->product_type == 'physical') {
    //                 $physical_product = true;
    //             }
    //         }

    //         if($physical_product) {
    //             foreach ($carts as $cart) {
    //                 if ($shippingMethod == 'inhouse_shipping') {
    //                     $admin_shipping = ShippingType::where('seller_id', 0)->first();
    //                     $shipping_type = isset($admin_shipping) == true ? $admin_shipping->shipping_type : 'order_wise';
    //                 } else {
    //                     if ($cart->seller_is == 'admin') {
    //                         $admin_shipping = ShippingType::where('seller_id', 0)->first();
    //                         $shipping_type = isset($admin_shipping) == true ? $admin_shipping->shipping_type : 'order_wise';
    //                     } else {
    //                         $seller_shipping = ShippingType::where('seller_id', $cart->seller_id)->first();
    //                         $shipping_type = isset($seller_shipping) == true ? $seller_shipping->shipping_type : 'order_wise';
    //                     }
    //                 }
    //                 $cart_shipping_method=Helpers::get_business_settings('cart_shipping_method');
    //                 $free_shipping_limit_cost = Helpers::get_business_settings('free_delivery_order_amount');
    //                 $grand_total = CartManager::cart_grand_total_without_shipping_cost();
    //                 $total_amount = BackEndHelper::usd_to_currency($grand_total - (session()->has('coupon_discount') ? session('coupon_discount') : 0));
    //                 $radius_based_delivery_status = Helpers::get_business_settings('radius_based_delivery_status');
                    
    //                 if ($shipping_type == 'order_wise'  && $cart_shipping_method == 1) {
    //                     $cart_shipping = CartShipping::where('cart_group_id', $cart->cart_group_id)->first();
    //                     if ((!isset($cart_shipping)|| $cart_shipping->shipping_method_id==NULL) && $cart->self_shipping_type=='delivery' && floatval($total_amount) < floatval($free_shipping_limit_cost) && $radius_based_delivery_status == 0) {
    //                         if (floatval($total_amount) < floatval($free_shipping_limit_cost)){
    //                             Toastr::info(translate('select_shipping_method_first'));
    //                             return redirect('shop-cart');
    //                         }
                            
    //                     }
    //                 }
                    
    //                 $time_slot_enable=BusinessSetting::where('type','delivery_time_slot_restriction')->first('value')->value;
    //                 $area_wise_time_slots=BusinessSetting::where('type','area_wise_time_slots')->first('value')->value;
    //                 if($time_slot_enable==1 && $area_wise_time_slots== 0){
                        
    //                     $cart_shipping_del_date = CartShipping::where(['cart_group_id'=> $cart->cart_group_id])->first('delivery_date');
    //                     if ($cart_shipping_del_date==null||$cart_shipping_del_date->delivery_date==null) {
    //                         Toastr::info(translate('Select Delivery Date'));
    //                         return redirect('shop-cart');
    //                     }
    //                     $cart_shipping_time_slot = CartShipping::where(['cart_group_id'=> $cart->cart_group_id])->first('time_slot_id');
    //                     if (($cart_shipping_del_date==null||$cart_shipping_time_slot->time_slot_id==null)) {
    //                         Toastr::info(translate('Select Delivery Time Slot'));
    //                         return redirect('shop-cart');
    //                     }
                        
    //                     $selected_date = $cart_shipping_del_date->delivery_date;
    //                     $time_slot_id = $cart_shipping_time_slot->time_slot_id;
                        
    //                     $current_date = Carbon::now()->format('Y-m-d');
    //                     $current_time = Carbon::now(); // only once
    //                     if ($selected_date < $current_date) {
    //                         Toastr::info(translate('Selected delivery date is in the past. Please choose a valid date.'));
    //                         return redirect('checkout-payment');
    //                     }
    //                     if ($selected_date == $current_date && $time_slot_id != null) {
    //                         $time_slot = TimeSlot::find($time_slot_id); // Get time slot details
                        
    //                         if ($time_slot && $time_slot->start_time) {
    //                             $slot_start_time = Carbon::createFromFormat('H:i:s', $time_slot->start_time);
                        
    //                             // If cut_off_time is null, use default "00:00:00"
    //                             $cutoff_string = trim($time_slot->cut_off_time ?? '00:00:00');
    //                             [$cutoffHours, $cutoffMinutes, $cutoffSeconds] = explode(':', $cutoff_string);
                        
    //                             $cutoff_time = $slot_start_time->copy()
    //                                 ->subHours((int) $cutoffHours)
    //                                 ->subMinutes((int) $cutoffMinutes)
    //                                 ->subSeconds((int) $cutoffSeconds);
                        
    //                             if ($current_time->gt($cutoff_time)) {
    //                                 Toastr::info(translate('Selected time slot is no longer available. Please choose another.'));
    //                                 return redirect('checkout-payment');
    //                             }
    //                         }
    //                     }
                        
                        
    //                 }
    //             }
    //         }
    //     }
    //     $now = Carbon::now(); // or Carbon::parse('2025-09-04 20:00:00') for testing
    //     $sub_total=0;
    //     $total_tax=0;
    //     $discount = 0;
    //     $total_discount_on_product=0;
    //     $mimimum_order_amount=BusinessSetting::where('type','minimum_order_amount')->first()->value;
    //     $cart=CartManager::get_cart();
    //     if($cart->count() > 0){
    //         foreach($cart as $key => $cartItem){
    //             $sub_total+=$cartItem['price']*$cartItem['quantity'];
    //             $total_tax+=$cartItem['tax_model']=='exclude' ? ($cartItem['tax']*$cartItem['quantity']):0;
    //             $total_discount_on_product+=$cartItem['discount']*$cartItem['quantity'];
    //         }
    //         $amount = $sub_total-$total_discount_on_product;
    //         $amount = BackEndHelper::usd_to_currency($amount);
    //         if($mimimum_order_amount>$amount){
    //             Toastr::info(translate('Minimum Order Amount '.$mimimum_order_amount.' !'));
    //             return redirect('shop-cart');
    //         }
    //         $type_of_d = 'anniversary_discounts';
    //         $customerId = auth('customer')->id() ?? 0;
    //         $corporatedata = CorporateUser::join(
    //                 'anniversary_discounts',
    //                 'corporate_users.corporate_id',
    //                 '=',
    //                 'anniversary_discounts.customer_type'
    //             )
    //             ->where('corporate_users.customer_id', $customerId)
    //             ->where('anniversary_discounts.status', 1)
    //             ->where('anniversary_discounts.start_time', '<=', $now)
    //             ->where('anniversary_discounts.end_time', '>=', $now)
    //             ->first();
    //         if(!isset($corporatedata)){
    //             $type_of_d = 'standard_discount';
    //             $corporatedata = CorporateUser::join('corporate_coupons', 'corporate_users.corporate_id', '=', 'corporate_coupons.id')
    //                 ->where('corporate_users.customer_id', $customerId)
    //                 ->where('corporate_coupons.status', 1)
    //                 ->first();
    //         }
                
    //         $coupon = optional($corporatedata)->corporate_id
    //             ? Coupon::where('corporate_id', $corporatedata->corporate_id)->first()
    //             : null;
            
    //         // Step 2: Get the coupon code safely
    //         $couponCode = optional($coupon)->code;
            
    //         // Step 3: Check if the logged-in customer has already used this coupon
    //         $hasUsedCoupon = false;
            
    //         if ($couponCode) {
    //             $hasUsedCoupon = Order::where('customer_id', Auth::guard('customer')->id())
    //                 ->where('coupon_code', $couponCode)
    //                 ->groupBy('order_group_id')
    //                 ->exists(); // more efficient than count()
    //         }
            
    //         if(!session()->has('coupon_discount') && isset($corporatedata) && !empty($corporatedata) && ($hasUsedCoupon || $type_of_d == 'anniversary_discounts')){
    //             if($corporatedata->discount_type == 'percentage'){
    //                 $discount = (($amount / 100) * $corporatedata->discount_amount);
    //             }else{
    //                 if ($amount > $corporatedata->discount_amount){
    //                     $discount = $corporatedata->discount_amount;
    //                 }
    //             }
    //             session()->put('coupon_discount', $discount);
    //             session()->put('coupon_corporate_id', $corporatedata->corporate_id);
    //             session()->put('coupon_corporate_name', $corporatedata->corporate_name);
    //             session()->put('coupon_corporate_type', 'corporate_coupon');
    //             session()->put('coupon_corporate_type_of_d', $type_of_d);
    //         }
            
    //     }

    //     $order = Order::find(session('order_id'));
    //     $coupon_discount = session()->has('coupon_discount') ? session('coupon_discount') : 0;
    //     $amount = CartManager::cart_grand_total() - $coupon_discount;
    //     $inr=Currency::where(['symbol'=>'₹'])->first();
    //     $usd=Currency::where(['code'=>'USD'])->first();
    //     $myr=Currency::where(['code'=>'MYR'])->first();

    //     $cash_on_delivery = Helpers::get_business_settings('cash_on_delivery');
    //     $digital_payment = Helpers::get_business_settings('digital_payment');
    //     $wallet_status = Helpers::get_business_settings('wallet_status');
    //     $offline_payment = Helpers::get_business_settings('offline_payment');
    //     $ssl_commerz_payment = Helpers::get_business_settings('ssl_commerz_payment');
    //     $paypal = Helpers::get_business_settings('paypal');
    //     $stripe = Helpers::get_business_settings('stripe');
    //     $razor_pay = Helpers::get_business_settings('razor_pay');
    //     $paystack = Helpers::get_business_settings('paystack');
    //     $senang_pay = Helpers::get_business_settings('senang_pay');
    //     $paymob_accept = Helpers::get_business_settings('paymob_accept');
    //     $bkash = Helpers::get_business_settings('bkash');
    //     $adcb = Helpers::get_business_settings('adcb');
    //     $paytabs = Helpers::get_business_settings('paytabs');
    //     $mercadopago = Helpers::get_business_settings('mercadopago');
    //     $flutterwave = Helpers::get_business_settings('flutterwave');
    //     $paytm = Helpers::get_business_settings('paytm');
    //     $liqpay = Helpers::get_business_settings('liqpay');
    //     $phonepe = Helpers::get_business_settings('phonepe');
    //     $network = Helpers::get_business_settings('network_international');
        

    //     if (session()->has('address_id') && count($cart_group_ids) > 0) {
    //         return view(
    //             VIEW_FILE_NAMES['payment_details'],
    //             compact(
    //                 'cod_not_show','order','cash_on_delivery','digital_payment','offline_payment','ssl_commerz_payment','paypal','stripe',
    //                 'razor_pay','paystack','senang_pay','paymob_accept','bkash','adcb','paytabs','mercadopago','flutterwave','paytm','liqpay','wallet_status',
    //                 'coupon_discount','amount','inr','usd','myr','phonepe','network'
    //             ));
    //     }

    //     Toastr::error(translate('incomplete_info'));
    //     return back();
    // }
    
    public function checkout_payment()
    {
        $cart_group_ids = CartManager::get_cart_group_ids();
    
        // Quick exit if no groups
        if (empty($cart_group_ids)) {
            Toastr::error(translate('incomplete_info'));
            return back();
        }
        
        // 2️⃣ Find cart issues that BLOCK checkout
        $cartAlerts = Cart::where('customer_id', auth('customer')->id() ?? 0)
            ->whereIn('price_change_status', [2, 3, 4]) // ❌ BLOCKING STATES
            ->get();
    
        if ($cartAlerts->isNotEmpty()) {
    
            // 3️⃣ Show detailed toastr messages (customer friendly)
            foreach ($cartAlerts as $item) {
    
                switch ($item->price_change_status) {
    
                    case 2:
                        Toastr::error(
                            translate('Some products are no longer available. Please remove them to continue.')
                        );
                        break;
    
                    case 3:
                        Toastr::error(
                            translate('Some selected variants are unavailable. Please update your cart.')
                        );
                        break;
    
                    case 4:
                        Toastr::error(
                            translate('Some items are out of stock. Please adjust quantities.')
                        );
                        break;
                }
            }
    
            // 4️⃣ Redirect back to cart page
            return redirect()->route('shop-cart');
        }
    
        // -------------------------
        // Preload settings once
        // -------------------------
        $free_shipping_limit_cost = CartManager::get_free_delivery_order_amount();
            if (empty($free_shipping_limit_cost)) {
                $free_shipping_limit_cost = Helpers::get_business_settings('free_delivery_order_amount') ?? 0;
            }
        $express = CartManager::get_express_delivery();

        $settings = [
            'shipping_method' => Helpers::get_business_settings('shipping_method'),
            'cart_shipping_method' => Helpers::get_business_settings('cart_shipping_method'),
            'free_shipping_limit_cost' => $free_shipping_limit_cost,
            'radius_based_delivery_status' => Helpers::get_business_settings('radius_based_delivery_status'),
            'time_slot_enable' => optional(BusinessSetting::where('type','delivery_time_slot_restriction')->first())->value,
            'area_wise_time_slots' => optional(BusinessSetting::where('type','area_wise_time_slots')->first())->value,
            'minimum_order_amount' => optional(BusinessSetting::where('type','minimum_order_amount')->first())->value,
            'express_delivery' => $express['express_delivery'],
            'delivery_order_timeline_in_minutes' => $express['delivery_order_timeline_in_minutes'],
            'express_order_start_time' => $express['express_order_start_time'],
            'express_order_end_time' => $express['express_order_end_time'],
        ];
        
        $currentTime = Carbon::now()->format('H:i');
        $isExpressAvailable = $currentTime >= $settings['express_order_start_time'] && $currentTime <= $settings['express_order_end_time'];
    
        // -------------------------
        // Preload carts grouped by cart_group_id (one query)
        // -------------------------
        $allCarts = Cart::whereIn('cart_group_id', $cart_group_ids)
            ->get()
            ->groupBy('cart_group_id'); // collection keyed by group id
        
        // 🔹 If express delivery is not available, disable it in CartShipping
        if (!$isExpressAvailable) {
            CartShipping::whereIn('cart_group_id', $allCarts->keys())
                ->update(['express_delivery' => 0]);
        }
        // -------------------------
        // Preload CartShipping and TimeSlots once
        // -------------------------
        $cartShippings = CartShipping::whereIn('cart_group_id', $allCarts->keys())->get()->keyBy('cart_group_id');
        $timeSlotIds = $cartShippings->pluck('time_slot_id')->filter()->unique();
        $timeSlots = $timeSlotIds->isNotEmpty()
            ? TimeSlot::whereIn('id', $timeSlotIds)->get()->keyBy('id')
            : collect();
    
        // -------------------------
        // Preload shipping types for admin (0) and all seller ids present
        // -------------------------
        $sellerIds = $allCarts->flatten()->pluck('seller_id')->unique()->filter()->values()->toArray();
        $sellerLookupIds = array_merge([0], $sellerIds);
        $shippingTypes = ShippingType::whereIn('seller_id', $sellerLookupIds)->get()->keyBy('seller_id');
        $defaultShippingType = optional($shippingTypes->get(0))->shipping_type ?? 'order_wise';
    
        // -------------------------
        // Calculate physical_products array and cod_not_show (do this with grouped data, no repeated queries)
        // -------------------------
        $physical_products = [];
        foreach ($allCarts as $group_id => $carts) {
            $physical_products[$group_id] = $carts->contains('product_type', 'physical');
        }
        // original code built an array starting with a false element then unset it
        $physical_products_values = array_values($physical_products);
        $cod_not_show = in_array(false, $physical_products_values, true);
    
        // -------------------------
        // Cache grand total (without shipping) and coupon discount once
        // -------------------------
        $grandTotal = CartManager::cart_grand_total_without_shipping_cost();
        $couponDiscount = session('coupon_discount', 0);
        $total_amount = BackEndHelper::usd_to_currency($grandTotal - $couponDiscount);
    
        $now = Carbon::now();
    
        // -------------------------
        // Iterate per group (not per cart) and run validations once per group
        // -------------------------
        foreach ($allCarts as $group_id => $carts) {
            $hasPhysical = $physical_products[$group_id] ?? false;
            if (!$hasPhysical) {
                // if no physical products in this group, skip all shipping/time checks
                continue;
            }
    
            // Fetch a representative cart to derive seller/self_shipping_type (all carts in group share cart_group_id)
            $firstCart = $carts->first();
            $self_shipping_type = $firstCart->self_shipping_type ?? 'delivery';
            $seller_id = $firstCart->seller_id ?? 0;
    
            // Determine shipping_type once per group
            if ($settings['shipping_method'] === 'inhouse_shipping') {
                $shipping_type = $defaultShippingType;
            } else {
                $shipping_type = optional($shippingTypes->get($seller_id))->shipping_type ?? 'order_wise';
            }
    
            // Shipping method check (matches original logic)
            if (
                $shipping_type === 'order_wise' &&
                $settings['cart_shipping_method'] == 1 &&
                $settings['radius_based_delivery_status'] == 0 &&
                $self_shipping_type === 'delivery' &&
                floatval($total_amount) < floatval($settings['free_shipping_limit_cost'])
            ) {
                $cart_shipping = $cartShippings->get($group_id);
                if (!$cart_shipping || $cart_shipping->shipping_method_id === null) {
                    Toastr::info(translate('select_shipping_method_first'));
                    return redirect('shop-cart');
                }
            }
    
            // Delivery time slot checks (once per group)
            if ($settings['time_slot_enable'] == 1 && $settings['area_wise_time_slots'] == 0) {
                $cart_shipping = $cartShippings->get($group_id);
                if (!$cart_shipping || (!$cart_shipping->delivery_date && $cart_shipping->express_delivery == 0)) {
                    Toastr::info(translate('Select Delivery Date'));
                    return redirect('shop-cart');
                }
                if (!$cart_shipping->time_slot_id && $cart_shipping->express_delivery == 0) {
                    Toastr::info(translate('Select Delivery Time Slot'));
                    return redirect('shop-cart');
                }
    
                $selected_date = $cart_shipping->delivery_date;
                $time_slot = $timeSlots->get($cart_shipping->time_slot_id);
                $current_date = $now->format('Y-m-d');
                $current_time = $now;
    
                if ($selected_date < $current_date) {
                    Toastr::info(translate('Selected delivery date is in the past. Please choose a valid date.'));
                    return redirect('checkout-payment');
                }
    
                if ($selected_date == $current_date && $time_slot && $time_slot->start_time) {
                    $slot_start_time = Carbon::createFromFormat('H:i:s', $time_slot->start_time);
    
                    $cutoff_string = trim($time_slot->cut_off_time ?? '00:00:00');
                    [$cutoffHours, $cutoffMinutes, $cutoffSeconds] = explode(':', $cutoff_string);
    
                    $cutoff_time = $slot_start_time->copy()
                        ->subHours((int) $cutoffHours)
                        ->subMinutes((int) $cutoffMinutes)
                        ->subSeconds((int) $cutoffSeconds);
    
                    if ($current_time->gt($cutoff_time)) {
                        Toastr::info(translate('Selected time slot is no longer available. Please choose another.'));
                        return redirect('checkout-payment');
                    }
                }
            }
        }
    
        // -------------------------
        // Cart totals & minimum amount validations (same logic, but fewer loops)
        // -------------------------
        $sub_total = 0;
        $total_tax = 0;
        $total_discount_on_product = 0;
        $cart = CartManager::get_cart();
    
        if ($cart->count() > 0) {
            foreach ($cart as $cartItem) {
                $sub_total += ($cartItem['price'] * $cartItem['quantity']);
                $total_tax += ($cartItem['tax_model'] == 'exclude') ? ($cartItem['tax'] * $cartItem['quantity']) : 0;
                $total_discount_on_product += ($cartItem['discount'] * $cartItem['quantity']);
            }
    
            $amount = $sub_total - $total_discount_on_product;
            $amount = BackEndHelper::usd_to_currency($amount);
    
            if ($settings['minimum_order_amount'] > $amount) {
                Toastr::info(translate('Minimum Order Amount ' . $settings['minimum_order_amount'] . ' !'));
                return redirect('shop-cart');
            }
    
            // -------------------------
            // Corporate/anniversary discount logic (optimized queries)
            // -------------------------
            $type_of_d = 'anniversary_discounts';
            $customerId = auth('customer')->id() ?? 0;
    
            // Use whereRaw with binding to check "now between start and end"
            $corporatedata = CorporateUser::join(
                    'anniversary_discounts',
                    'corporate_users.corporate_id',
                    '=',
                    'anniversary_discounts.customer_type'
                )
                ->where('corporate_users.customer_id', $customerId)
                ->where('anniversary_discounts.status', 1)
                ->whereRaw('? BETWEEN anniversary_discounts.start_time AND anniversary_discounts.end_time', [$now])
                ->first();
    
            if (!isset($corporatedata)) {
                $type_of_d = 'standard_discount';
                $corporatedata = CorporateUser::join('corporate_coupons', 'corporate_users.corporate_id', '=', 'corporate_coupons.id')
                    ->where('corporate_users.customer_id', $customerId)
                    ->where('corporate_coupons.status', 1)
                    ->first();
            }
    
            // $coupon = optional($corporatedata)->corporate_id
            //     ? Coupon::where('corporate_id', $corporatedata->corporate_id)->first()
            //     : null;
    
            // $couponCode = optional($coupon)->code;
    
            // $hasUsedCoupon = false;
            // if ($couponCode) {
            //     $hasUsedCoupon = Order::where('customer_id', Auth::guard('customer')->id())
            //         ->where('coupon_code', $couponCode)
            //         ->groupBy('order_group_id')
            //         ->exists();
            // }
    
            // if (
            //     !session()->has('coupon_discount') &&
            //     isset($corporatedata) &&
            //     !empty($corporatedata) &&
            //     ($hasUsedCoupon || $type_of_d == 'anniversary_discounts')
            // ) {
            //     if ($corporatedata->discount_type == 'percentage') {
            //         $discount = (($amount / 100) * $corporatedata->discount_amount);
            //     } else {
            //         $discount = ($amount > $corporatedata->discount_amount) ? $corporatedata->discount_amount : 0;
            //     }
            //     session()->put('coupon_discount', $discount);
            //     session()->put('coupon_corporate_id', $corporatedata->corporate_id);
            //     session()->put('coupon_corporate_name', $corporatedata->corporate_name);
            //     session()->put('coupon_corporate_type', 'corporate_coupon');
            //     session()->put('coupon_corporate_type_of_d', $type_of_d);
            // }
            
            if ($corporatedata && (!session()->has('coupon_discount') || session()->has('coupon_code') == 0)) {
                
                $corporateCouponCodes = Coupon::where('corporate_id', $corporatedata->corporate_id)
                    ->where('status', 1)
                    ->pluck('code')
                    ->toArray();
    
                $hasUsedAnyCorporateCoupon = false;
                if (!empty($corporateCouponCodes)) {
                    $hasUsedAnyCorporateCoupon = Order::where('customer_id', $customerId)
                        ->whereIn('coupon_code', $corporateCouponCodes)
                        ->exists();
                }
                
                if ($type_of_d === 'anniversary_discounts' || $hasUsedAnyCorporateCoupon) {
                
                    $discount = ($corporatedata->discount_type === 'percentage')
                        ? ($amount * $corporatedata->discount_amount / 100)
                        : min($amount, $corporatedata->discount_amount);
                
                    session([
                        'coupon_discount' => $discount,
                        'coupon_corporate_id' => $corporatedata->corporate_id,
                        'coupon_corporate_name' => $corporatedata->corporate_name,
                        'coupon_corporate_type' => 'corporate_coupon',
                        'coupon_corporate_type_of_d' => $type_of_d,
                    ]);
                }
            }
        }
    
        // -------------------------
        // Load order & currencies once
        // -------------------------
        $order = Order::find(session('order_id'));
        $coupon_discount = session('coupon_discount', 0);
        $amount = CartManager::cart_grand_total() - $coupon_discount;
        
        $inr = Currency::where(['symbol' => '₹'])->first();
        $usd = Currency::where(['code' => 'USD'])->first();
        $myr = Currency::where(['code' => 'MYR'])->first();
    
        // -------------------------
        // Payment method settings (preload once)
        // -------------------------
        $paymentSettings = [
            'cash_on_delivery' => Helpers::get_business_settings('cash_on_delivery'),
            'digital_payment' => Helpers::get_business_settings('digital_payment'),
            'wallet_status' => Helpers::get_business_settings('wallet_status'),
            'offline_payment' => Helpers::get_business_settings('offline_payment'),
            'ssl_commerz_payment' => Helpers::get_business_settings('ssl_commerz_payment'),
            'paypal' => Helpers::get_business_settings('paypal'),
            'stripe' => Helpers::get_business_settings('stripe'),
            'razor_pay' => Helpers::get_business_settings('razor_pay'),
            'paystack' => Helpers::get_business_settings('paystack'),
            'senang_pay' => Helpers::get_business_settings('senang_pay'),
            'paymob_accept' => Helpers::get_business_settings('paymob_accept'),
            'bkash' => Helpers::get_business_settings('bkash'),
            'adcb' => Helpers::get_business_settings('adcb'),
            'paytabs' => Helpers::get_business_settings('paytabs'),
            'mercadopago' => Helpers::get_business_settings('mercadopago'),
            'flutterwave' => Helpers::get_business_settings('flutterwave'),
            'paytm' => Helpers::get_business_settings('paytm'),
            'liqpay' => Helpers::get_business_settings('liqpay'),
            'network' => Helpers::get_business_settings('network_international'),
            'phonepe' => Helpers::get_business_settings('phonepe'),
            'hdfc_smart_hub' => Helpers::get_business_settings('hdfc_smart_hub')
        ];
    
        // -------------------------
        // Final view condition (same as original)
        // -------------------------
        if (session()->has('address_id') && count($cart_group_ids) > 0) {
            return view(
                VIEW_FILE_NAMES['payment_details'],
                array_merge(
                    [
                        'cod_not_show' => $cod_not_show,
                        'order' => $order,
                        'coupon_discount' => $coupon_discount,
                        'amount' => $amount,
                        'inr' => $inr,
                        'usd' => $usd,
                        'myr' => $myr,
                        'isExpressAvailable' => $isExpressAvailable,
                    ],
                    $paymentSettings,$settings
                )
            );
        }
    
        Toastr::error(translate('incomplete_info'));
        return back();
    }


    public function checkout_complete(Request $request)
    {
       try{
           if($request->payment_method != 'cash_on_delivery'){
                return back()->with('error', 'Something went wrong!');
            }
            $unique_id = OrderManager::gen_unique_id();
            $order_ids = [];
            $cart_group_ids = CartManager::get_cart_group_ids();
            
            // 2️⃣ Find cart issues that BLOCK checkout
            $cartAlerts = Cart::where('customer_id', auth('customer')->id() ?? 0)
                ->whereIn('price_change_status', [2, 3, 4]) // ❌ BLOCKING STATES
                ->get();
        
            if ($cartAlerts->isNotEmpty()) {
        
                // 3️⃣ Show detailed toastr messages (customer friendly)
                foreach ($cartAlerts as $item) {
        
                    switch ($item->price_change_status) {
        
                        case 2:
                            Toastr::error(
                                translate('Some products are no longer available. Please remove them to continue.')
                            );
                            break;
        
                        case 3:
                            Toastr::error(
                                translate('Some selected variants are unavailable. Please update your cart.')
                            );
                            break;
        
                        case 4:
                            Toastr::error(
                                translate('Some items are out of stock. Please adjust quantities.')
                            );
                            break;
                    }
                }
        
                // 4️⃣ Redirect back to cart page
                return redirect()->route('shop-cart');
            }
            $express = CartManager::get_express_delivery();
            
            $express_order_start_time = $express['express_order_start_time'];
            $express_order_end_time = $express['express_order_end_time'];
            $currentTime = Carbon::now()->format('H:i');
            $isExpressAvailable = $currentTime >= $express_order_start_time && $currentTime <= $express_order_end_time;
            
            if(!$isExpressAvailable){
                CartShipping::where('cart_group_id',$cart_group_ids)->update(['express_delivery'=> 0]);
            }
            
            $carts = Cart::whereIn('cart_group_id', $cart_group_ids)->get();
            
            $time_slot_enable = BusinessSetting::where('type', 'delivery_time_slot_restriction')->first('value')->value;
            $area_wise_time_slots = BusinessSetting::where('type', 'area_wise_time_slots')->first('value')->value;
            
            // if ($time_slot_enable == 1 && $area_wise_time_slots == 1) {
            //     $cart_shipping_del_date = CartShipping::where('cart_group_id', $carts->first()->cart_group_id)->first('delivery_date');
            //     if ($cart_shipping_del_date == null || ($cart_shipping_del_date->delivery_date == null && $cart_shipping_del_date->express_delivery == 0)) {
            //         Toastr::info(translate('Select Delivery Date'));
            //         return redirect('checkout-payment');
            //     }
            
            //     $cart_shipping_time_slot = CartShipping::where('cart_group_id', $carts->first()->cart_group_id)->first('time_slot_id');
            //     if ($cart_shipping_time_slot == null || ($cart_shipping_time_slot->time_slot_id == null && $cart_shipping_time_slot->express_delivery == 0) ) {
            //         Toastr::info(translate('Select Delivery Time Slot'));
            //         return redirect('checkout-payment');
            //     }
                
            //     $selected_date = $cart_shipping_del_date->delivery_date;
            //     $time_slot_id = $cart_shipping_time_slot->time_slot_id;
                
            //     $current_date = Carbon::now()->format('Y-m-d');
            //     $current_time = Carbon::now(); // only once
            //     if ($selected_date < $current_date) {
            //         Toastr::info(translate('Selected delivery date is in the past. Please choose a valid date.'));
            //         return redirect('checkout-payment');
            //     }
            //     if ($selected_date == $current_date && $time_slot_id != null) {
            //         $time_slot = TimeSlot::find($time_slot_id); // Get time slot details
                
            //         if ($time_slot && $time_slot->start_time) {
            //             $slot_start_time = Carbon::createFromFormat('H:i:s', $time_slot->start_time);
                
            //             // If cut_off_time is null, use default "00:00:00"
            //             $cutoff_string = trim($time_slot->cut_off_time ?? '00:00:00');
            //             [$cutoffHours, $cutoffMinutes, $cutoffSeconds] = explode(':', $cutoff_string);
                
            //             $cutoff_time = $slot_start_time->copy()
            //                 ->subHours((int) $cutoffHours)
            //                 ->subMinutes((int) $cutoffMinutes)
            //                 ->subSeconds((int) $cutoffSeconds);
                
            //             if ($current_time->gt($cutoff_time)) {
            //                 Toastr::info(translate('Selected time slot is no longer available. Please choose another.'));
            //                 return redirect('checkout-payment');
            //             }
            //         }
            //     }
            // }
            
            if ($time_slot_enable == 1 && $area_wise_time_slots == 1) {
                $cartGroupId = optional($carts->first())->cart_group_id;
            
                if (!$cartGroupId) {
                    Toastr::info(translate('Cart group not found.'));
                    return redirect('checkout-payment');
                }
            
                $cartShipping = CartShipping::where('cart_group_id', $cartGroupId)->first();
            
                // Validate delivery date
                if (!$cartShipping || ($cartShipping->delivery_date == null && $cartShipping->express_delivery == 0)) {
                    Toastr::info(translate('Select Delivery Date'));
                    return redirect('checkout-payment');
                }
            
                // Validate time slot
                if ($cartShipping->time_slot_id == null && $cartShipping->express_delivery == 0) {
                    Toastr::info(translate('Select Delivery Time Slot'));
                    return redirect('checkout-payment');
                }
            
                $selectedDate = $cartShipping->delivery_date;
                $timeSlotId = $cartShipping->time_slot_id;
            
                $currentDate = Carbon::now()->format('Y-m-d');
                $currentTime = Carbon::now();
            
                // Check if selected date is in the past
                if ($selectedDate < $currentDate) {
                    Toastr::info(translate('Selected delivery date is in the past. Please choose a valid date.'));
                    return redirect('checkout-payment');
                }
            
                // Validate time slot cutoff for current day
                if ($selectedDate == $currentDate && $timeSlotId) {
                    $timeSlot = TimeSlot::find($timeSlotId);
            
                    if ($timeSlot && $timeSlot->start_time) {
                        $slotStartTime = Carbon::createFromFormat('H:i:s', $timeSlot->start_time);
            
                        // Handle null or empty cutoff time safely
                        $cutoffString = trim($timeSlot->cut_off_time ?? '00:00:00');
                        [$cutoffHours, $cutoffMinutes, $cutoffSeconds] = explode(':', $cutoffString);
            
                        $cutoffTime = $slotStartTime->copy()
                            ->subHours((int) $cutoffHours)
                            ->subMinutes((int) $cutoffMinutes)
                            ->subSeconds((int) $cutoffSeconds);
            
                        if ($currentTime->gt($cutoffTime)) {
                            Toastr::info(translate('Selected time slot is no longer available. Please choose another.'));
                            return redirect('checkout-payment');
                        }
                    }
                }
            } else if ($time_slot_enable == 1 && $area_wise_time_slots == 0) {
                $cartGroupId = optional($carts->first())->cart_group_id;
            
                if (!$cartGroupId) {
                    Toastr::info(translate('Cart group not found.'));
                    return redirect('shop-cart');
                }
            
                $cartShipping = CartShipping::where('cart_group_id', $cartGroupId)->first();
            
                // Validate delivery date
                if (!$cartShipping || ($cartShipping->delivery_date == null && $cartShipping->express_delivery == 0)) {
                    Toastr::info(translate('Select Delivery Date'));
                    return redirect('shop-cart');
                }
            
                // Validate time slot
                if ($cartShipping->time_slot_id == null && $cartShipping->express_delivery == 0) {
                    Toastr::info(translate('Select Delivery Time Slot'));
                    return redirect('shop-cart');
                }
            
                $selectedDate = $cartShipping->delivery_date;
                $timeSlotId = $cartShipping->time_slot_id;
            
                $currentDate = Carbon::now()->format('Y-m-d');
                $currentTime = Carbon::now();
            
                // Check if selected date is in the past
                if ($selectedDate < $currentDate) {
                    Toastr::info(translate('Selected delivery date is in the past. Please choose a valid date.'));
                    return redirect('shop-cart');
                }
            
                // Validate time slot cutoff for current day
                if ($selectedDate == $currentDate && $timeSlotId) {
                    $timeSlot = TimeSlot::whereNull('area')->find($timeSlotId);

                    if (!$timeSlot) {
                        Toastr::info(translate('Select Delivery Time Slot'));
                        return redirect('shop-cart');
                    }
                    
                    if ($timeSlot && $timeSlot->start_time) {
                        $slotStartTime = Carbon::createFromFormat('H:i:s', $timeSlot->start_time);
            
                        // Handle null or empty cutoff time safely
                        $cutoffString = trim($timeSlot->cut_off_time ?? '00:00:00');
                        [$cutoffHours, $cutoffMinutes, $cutoffSeconds] = explode(':', $cutoffString);
            
                        $cutoffTime = $slotStartTime->copy()
                            ->subHours((int) $cutoffHours)
                            ->subMinutes((int) $cutoffMinutes)
                            ->subSeconds((int) $cutoffSeconds);
            
                        if ($currentTime->gt($cutoffTime)) {
                            Toastr::info(translate('Selected time slot is no longer available. Please choose another.'));
                            return redirect('shop-cart');
                        }
                    }
                }
            }
    
            $physical_product = false;
            foreach($carts as $cart){
                if($cart->product_type == 'physical'){
                    $physical_product = true;
                }
            }
            
            if($physical_product) {
                
                foreach ($cart_group_ids as $group_id) {
                    $cart = Cart::where('cart_group_id', $group_id)->first();
                    session()->put('self_shipping_type', isset($cart->self_shipping_type) ? $cart->self_shipping_type : 'delivery');
                    $CartShipping = CartShipping::where('cart_group_id', $group_id)->first();
                    
                    $data = [
                        'payment_method' => 'cash_on_delivery',
                        'order_status' => 'pending',
                        'payment_status' => 'unpaid',
                        'transaction_ref' => '',
                        'order_group_id' => $unique_id,
                        'cart_group_id' => $group_id,
                        'order_from' => 'WEB',
                        'delivery_date' => $CartShipping['delivery_date']??null,
                        'time_slot_id' => $CartShipping['time_slot_id']??null,
                        'express_order'=>$CartShipping['express_delivery']??null,
                    ];
                    
                    $order_id = OrderManager::generate_order($data);
                    array_push($order_ids, $order_id);
                }
    
                CartManager::cart_clean();
                
    
                return view(VIEW_FILE_NAMES['order_complete']);
            }
    
            return back()->with('error', 'Something went wrong!');
       }catch(\Exception $ex){
        Toastr::error($ex->getMessage());
        return $ex->getMessage();
          //return redirect()->route('home');
       }
        
    }
    
    public function loyalty_payment_checkout_complete(Request $request)
    {
       try{
           if($request->payment_method != 'loyalty'){
                return back()->with('error', 'Something went wrong!');
            }
            $unique_id = OrderManager::gen_unique_id();
            $order_ids = [];
            $cart_group_ids = CartManager::get_cart_group_ids();
            
            // 2️⃣ Find cart issues that BLOCK checkout
            $cartAlerts = Cart::where('customer_id', auth('customer')->id() ?? 0)
                ->whereIn('price_change_status', [2, 3, 4]) // ❌ BLOCKING STATES
                ->get();
        
            if ($cartAlerts->isNotEmpty()) {
        
                // 3️⃣ Show detailed toastr messages (customer friendly)
                foreach ($cartAlerts as $item) {
        
                    switch ($item->price_change_status) {
        
                        case 2:
                            Toastr::error(
                                translate('Some products are no longer available. Please remove them to continue.')
                            );
                            break;
        
                        case 3:
                            Toastr::error(
                                translate('Some selected variants are unavailable. Please update your cart.')
                            );
                            break;
        
                        case 4:
                            Toastr::error(
                                translate('Some items are out of stock. Please adjust quantities.')
                            );
                            break;
                    }
                }
        
                // 4️⃣ Redirect back to cart page
                return redirect()->route('shop-cart');
            }
            $express = CartManager::get_express_delivery();
            
            $express_order_start_time = $express['express_order_start_time'];
            $express_order_end_time = $express['express_order_end_time'];
            $currentTime = Carbon::now()->format('H:i');
            $isExpressAvailable = $currentTime >= $express_order_start_time && $currentTime <= $express_order_end_time;
            
            if(!$isExpressAvailable){
                CartShipping::where('cart_group_id',$cart_group_ids)->update(['express_delivery'=> 0]);
            }
            
            $carts = Cart::whereIn('cart_group_id', $cart_group_ids)->get();
            
            $time_slot_enable = BusinessSetting::where('type', 'delivery_time_slot_restriction')->first('value')->value;
            $area_wise_time_slots = BusinessSetting::where('type', 'area_wise_time_slots')->first('value')->value;
            
            // if ($time_slot_enable == 1 && $area_wise_time_slots == 1) {
            //     $cart_shipping_del_date = CartShipping::where('cart_group_id', $carts->first()->cart_group_id)->first('delivery_date');
            //     if ($cart_shipping_del_date == null || ($cart_shipping_del_date->delivery_date == null && $cart_shipping_del_date->express_delivery == 0)) {
            //         Toastr::info(translate('Select Delivery Date'));
            //         return redirect('checkout-payment');
            //     }
            
            //     $cart_shipping_time_slot = CartShipping::where('cart_group_id', $carts->first()->cart_group_id)->first('time_slot_id');
            //     if ($cart_shipping_time_slot == null || ($cart_shipping_time_slot->time_slot_id == null && $cart_shipping_time_slot->express_delivery == 0) ) {
            //         Toastr::info(translate('Select Delivery Time Slot'));
            //         return redirect('checkout-payment');
            //     }
                
            //     $selected_date = $cart_shipping_del_date->delivery_date;
            //     $time_slot_id = $cart_shipping_time_slot->time_slot_id;
                
            //     $current_date = Carbon::now()->format('Y-m-d');
            //     $current_time = Carbon::now(); // only once
            //     if ($selected_date < $current_date) {
            //         Toastr::info(translate('Selected delivery date is in the past. Please choose a valid date.'));
            //         return redirect('checkout-payment');
            //     }
            //     if ($selected_date == $current_date && $time_slot_id != null) {
            //         $time_slot = TimeSlot::find($time_slot_id); // Get time slot details
                
            //         if ($time_slot && $time_slot->start_time) {
            //             $slot_start_time = Carbon::createFromFormat('H:i:s', $time_slot->start_time);
                
            //             // If cut_off_time is null, use default "00:00:00"
            //             $cutoff_string = trim($time_slot->cut_off_time ?? '00:00:00');
            //             [$cutoffHours, $cutoffMinutes, $cutoffSeconds] = explode(':', $cutoff_string);
                
            //             $cutoff_time = $slot_start_time->copy()
            //                 ->subHours((int) $cutoffHours)
            //                 ->subMinutes((int) $cutoffMinutes)
            //                 ->subSeconds((int) $cutoffSeconds);
                
            //             if ($current_time->gt($cutoff_time)) {
            //                 Toastr::info(translate('Selected time slot is no longer available. Please choose another.'));
            //                 return redirect('checkout-payment');
            //             }
            //         }
            //     }
            // }
            
            if ($time_slot_enable == 1 && $area_wise_time_slots == 1) {
                $cartGroupId = optional($carts->first())->cart_group_id;
            
                if (!$cartGroupId) {
                    Toastr::info(translate('Cart group not found.'));
                    return redirect('checkout-payment');
                }
            
                $cartShipping = CartShipping::where('cart_group_id', $cartGroupId)->first();
            
                // Validate delivery date
                if (!$cartShipping || ($cartShipping->delivery_date == null && $cartShipping->express_delivery == 0)) {
                    Toastr::info(translate('Select Delivery Date'));
                    return redirect('checkout-payment');
                }
            
                // Validate time slot
                if ($cartShipping->time_slot_id == null && $cartShipping->express_delivery == 0) {
                    Toastr::info(translate('Select Delivery Time Slot'));
                    return redirect('checkout-payment');
                }
            
                $selectedDate = $cartShipping->delivery_date;
                $timeSlotId = $cartShipping->time_slot_id;
            
                $currentDate = Carbon::now()->format('Y-m-d');
                $currentTime = Carbon::now();
            
                // Check if selected date is in the past
                if ($selectedDate < $currentDate) {
                    Toastr::info(translate('Selected delivery date is in the past. Please choose a valid date.'));
                    return redirect('checkout-payment');
                }
            
                // Validate time slot cutoff for current day
                if ($selectedDate == $currentDate && $timeSlotId) {
                    $timeSlot = TimeSlot::find($timeSlotId);
            
                    if ($timeSlot && $timeSlot->start_time) {
                        $slotStartTime = Carbon::createFromFormat('H:i:s', $timeSlot->start_time);
            
                        // Handle null or empty cutoff time safely
                        $cutoffString = trim($timeSlot->cut_off_time ?? '00:00:00');
                        [$cutoffHours, $cutoffMinutes, $cutoffSeconds] = explode(':', $cutoffString);
            
                        $cutoffTime = $slotStartTime->copy()
                            ->subHours((int) $cutoffHours)
                            ->subMinutes((int) $cutoffMinutes)
                            ->subSeconds((int) $cutoffSeconds);
            
                        if ($currentTime->gt($cutoffTime)) {
                            Toastr::info(translate('Selected time slot is no longer available. Please choose another.'));
                            return redirect('checkout-payment');
                        }
                    }
                }
            } else if ($time_slot_enable == 1 && $area_wise_time_slots == 0) {
                $cartGroupId = optional($carts->first())->cart_group_id;
            
                if (!$cartGroupId) {
                    Toastr::info(translate('Cart group not found.'));
                    return redirect('shop-cart');
                }
            
                $cartShipping = CartShipping::where('cart_group_id', $cartGroupId)->first();
            
                // Validate delivery date
                if (!$cartShipping || ($cartShipping->delivery_date == null && $cartShipping->express_delivery == 0)) {
                    Toastr::info(translate('Select Delivery Date'));
                    return redirect('shop-cart');
                }
            
                // Validate time slot
                if ($cartShipping->time_slot_id == null && $cartShipping->express_delivery == 0) {
                    Toastr::info(translate('Select Delivery Time Slot'));
                    return redirect('shop-cart');
                }
            
                $selectedDate = $cartShipping->delivery_date;
                $timeSlotId = $cartShipping->time_slot_id;
            
                $currentDate = Carbon::now()->format('Y-m-d');
                $currentTime = Carbon::now();
            
                // Check if selected date is in the past
                if ($selectedDate < $currentDate) {
                    Toastr::info(translate('Selected delivery date is in the past. Please choose a valid date.'));
                    return redirect('shop-cart');
                }
            
                // Validate time slot cutoff for current day
                if ($selectedDate == $currentDate && $timeSlotId) {
                    $timeSlot = TimeSlot::whereNull('area')->find($timeSlotId);

                    if (!$timeSlot) {
                        Toastr::info(translate('Select Delivery Time Slot'));
                        return redirect('shop-cart');
                    }
                    
                    if ($timeSlot && $timeSlot->start_time) {
                        $slotStartTime = Carbon::createFromFormat('H:i:s', $timeSlot->start_time);
            
                        // Handle null or empty cutoff time safely
                        $cutoffString = trim($timeSlot->cut_off_time ?? '00:00:00');
                        [$cutoffHours, $cutoffMinutes, $cutoffSeconds] = explode(':', $cutoffString);
            
                        $cutoffTime = $slotStartTime->copy()
                            ->subHours((int) $cutoffHours)
                            ->subMinutes((int) $cutoffMinutes)
                            ->subSeconds((int) $cutoffSeconds);
            
                        if ($currentTime->gt($cutoffTime)) {
                            Toastr::info(translate('Selected time slot is no longer available. Please choose another.'));
                            return redirect('shop-cart');
                        }
                    }
                }
            }
    
            $physical_product = false;
            foreach($carts as $cart){
                if($cart->product_type == 'physical'){
                    $physical_product = true;
                }
            }
            
            if($physical_product) {
                
                foreach ($cart_group_ids as $group_id) {
                    $cart = Cart::where('cart_group_id', $group_id)->first();
                    session()->put('self_shipping_type', isset($cart->self_shipping_type) ? $cart->self_shipping_type : 'delivery');
                    $CartShipping = CartShipping::where('cart_group_id', $group_id)->first();
                    
                    $data = [
                        'payment_method' => 'loyalty',
                        'order_status' => 'confirmed',
                        'payment_status' => 'paid',
                        'transaction_ref' => '',
                        'order_group_id' => $unique_id,
                        'cart_group_id' => $group_id,
                        'order_from' => 'WEB',
                        'delivery_date' => $CartShipping['delivery_date']??null,
                        'time_slot_id' => $CartShipping['time_slot_id']??null,
                        'express_order'=>$CartShipping['express_delivery']??null,
                    ];
                    
                    $order_id = OrderManager::generate_order($data);
                    array_push($order_ids, $order_id);
                }
    
                CartManager::cart_clean();
                
    
                return view(VIEW_FILE_NAMES['order_complete']);
            }
    
            return back()->with('error', 'Something went wrong!');
       }catch(\Exception $ex){
        //   Toastr::error($ex->getMessage());
          return redirect()->route('home');
       }
        
    }

    public function offline_payment_checkout_complete(Request $request)
    {
        try{
            if($request->payment_method != 'offline_payment'){
                return back()->with('error', 'Something went wrong!');
            }
            $unique_id = OrderManager::gen_unique_id();
            $order_ids = [];
            $cart_group_ids = CartManager::get_cart_group_ids();
            $express = CartManager::get_express_delivery();
            $express_order_start_time = $express['express_order_start_time'];
            $express_order_end_time = $express['express_order_end_time'];
            $currentTime = Carbon::now()->format('H:i');
            $isExpressAvailable = $currentTime >= $express_order_start_time && $currentTime <= $express_order_end_time;
            
            if(!$isExpressAvailable){
                CartShipping::where('cart_group_id',$cart_group_ids)->update(['express_delivery'=> 0]);
            }
            
            $carts = Cart::whereIn('cart_group_id', $cart_group_ids)->get();
            
            $time_slot_enable = BusinessSetting::where('type', 'delivery_time_slot_restriction')->first('value')->value;
            $area_wise_time_slots = BusinessSetting::where('type', 'area_wise_time_slots')->first('value')->value;
            
            // if ($time_slot_enable == 1 && $area_wise_time_slots == 1) {
            //     $cart_shipping_del_date = CartShipping::where('cart_group_id', $carts->first()->cart_group_id)->first('delivery_date');
            //     if ($cart_shipping_del_date == null || ($cart_shipping_del_date->delivery_date == null && $cart_shipping_del_date->express_delivery == 0)) {
            //         Toastr::info(translate('Select Delivery Date'));
            //         return redirect('checkout-payment');
            //     }
            
            //     $cart_shipping_time_slot = CartShipping::where('cart_group_id', $carts->first()->cart_group_id)->first('time_slot_id');
            //     if ($cart_shipping_time_slot == null || ($cart_shipping_time_slot->time_slot_id == null && $cart_shipping_time_slot->express_delivery == 0) ) {
            //         Toastr::info(translate('Select Delivery Time Slot'));
            //         return redirect('checkout-payment');
            //     }
                
            //     $selected_date = $cart_shipping_del_date->delivery_date;
            //     $time_slot_id = $cart_shipping_time_slot->time_slot_id;
                
            //     $current_date = Carbon::now()->format('Y-m-d');
            //     $current_time = Carbon::now(); // only once
            //     if ($selected_date < $current_date) {
            //         Toastr::info(translate('Selected delivery date is in the past. Please choose a valid date.'));
            //         return redirect('checkout-payment');
            //     }
            //     if ($selected_date == $current_date && $time_slot_id != null) {
            //         $time_slot = TimeSlot::find($time_slot_id); // Get time slot details
                
            //         if ($time_slot && $time_slot->start_time) {
            //             $slot_start_time = Carbon::createFromFormat('H:i:s', $time_slot->start_time);
                
            //             // If cut_off_time is null, use default "00:00:00"
            //             $cutoff_string = trim($time_slot->cut_off_time ?? '00:00:00');
            //             [$cutoffHours, $cutoffMinutes, $cutoffSeconds] = explode(':', $cutoff_string);
                
            //             $cutoff_time = $slot_start_time->copy()
            //                 ->subHours((int) $cutoffHours)
            //                 ->subMinutes((int) $cutoffMinutes)
            //                 ->subSeconds((int) $cutoffSeconds);
                
            //             if ($current_time->gt($cutoff_time)) {
            //                 Toastr::info(translate('Selected time slot is no longer available. Please choose another.'));
            //                 return redirect('checkout-payment');
            //             }
            //         }
            //     }
            // }
            
            if ($time_slot_enable == 1 && $area_wise_time_slots == 1) {
                $cartGroupId = optional($carts->first())->cart_group_id;
            
                if (!$cartGroupId) {
                    Toastr::info(translate('Cart group not found.'));
                    return redirect('checkout-payment');
                }
            
                $cartShipping = CartShipping::where('cart_group_id', $cartGroupId)->first();
            
                // Validate delivery date
                if (!$cartShipping || ($cartShipping->delivery_date == null && $cartShipping->express_delivery == 0)) {
                    Toastr::info(translate('Select Delivery Date'));
                    return redirect('checkout-payment');
                }
            
                // Validate time slot
                if ($cartShipping->time_slot_id == null && $cartShipping->express_delivery == 0) {
                    Toastr::info(translate('Select Delivery Time Slot'));
                    return redirect('checkout-payment');
                }
            
                $selectedDate = $cartShipping->delivery_date;
                $timeSlotId = $cartShipping->time_slot_id;
            
                $currentDate = Carbon::now()->format('Y-m-d');
                $currentTime = Carbon::now();
            
                // Check if selected date is in the past
                if ($selectedDate < $currentDate) {
                    Toastr::info(translate('Selected delivery date is in the past. Please choose a valid date.'));
                    return redirect('checkout-payment');
                }
            
                // Validate time slot cutoff for current day
                if ($selectedDate == $currentDate && $timeSlotId) {
                    $timeSlot = TimeSlot::find($timeSlotId);
            
                    if ($timeSlot && $timeSlot->start_time) {
                        $slotStartTime = Carbon::createFromFormat('H:i:s', $timeSlot->start_time);
            
                        // Handle null or empty cutoff time safely
                        $cutoffString = trim($timeSlot->cut_off_time ?? '00:00:00');
                        [$cutoffHours, $cutoffMinutes, $cutoffSeconds] = explode(':', $cutoffString);
            
                        $cutoffTime = $slotStartTime->copy()
                            ->subHours((int) $cutoffHours)
                            ->subMinutes((int) $cutoffMinutes)
                            ->subSeconds((int) $cutoffSeconds);
            
                        if ($currentTime->gt($cutoffTime)) {
                            Toastr::info(translate('Selected time slot is no longer available. Please choose another.'));
                            return redirect('checkout-payment');
                        }
                    }
                }
            } else if ($time_slot_enable == 1 && $area_wise_time_slots == 0) {
                $cartGroupId = optional($carts->first())->cart_group_id;
            
                if (!$cartGroupId) {
                    Toastr::info(translate('Cart group not found.'));
                    return redirect('shop-cart');
                }
            
                $cartShipping = CartShipping::where('cart_group_id', $cartGroupId)->first();
            
                // Validate delivery date
                if (!$cartShipping || ($cartShipping->delivery_date == null && $cartShipping->express_delivery == 0)) {
                    Toastr::info(translate('Select Delivery Date'));
                    return redirect('shop-cart');
                }
            
                // Validate time slot
                if ($cartShipping->time_slot_id == null && $cartShipping->express_delivery == 0) {
                    Toastr::info(translate('Select Delivery Time Slot'));
                    return redirect('shop-cart');
                }
            
                $selectedDate = $cartShipping->delivery_date;
                $timeSlotId = $cartShipping->time_slot_id;
            
                $currentDate = Carbon::now()->format('Y-m-d');
                $currentTime = Carbon::now();
            
                // Check if selected date is in the past
                if ($selectedDate < $currentDate) {
                    Toastr::info(translate('Selected delivery date is in the past. Please choose a valid date.'));
                    return redirect('shop-cart');
                }
            
                // Validate time slot cutoff for current day
                if ($selectedDate == $currentDate && $timeSlotId) {
                    $timeSlot = TimeSlot::whereNull('area')->find($timeSlotId);

                    if (!$timeSlot) {
                        Toastr::info(translate('Select Delivery Time Slot'));
                        return redirect('shop-cart');
                    }
            
                    if ($timeSlot && $timeSlot->start_time) {
                        $slotStartTime = Carbon::createFromFormat('H:i:s', $timeSlot->start_time);
            
                        // Handle null or empty cutoff time safely
                        $cutoffString = trim($timeSlot->cut_off_time ?? '00:00:00');
                        [$cutoffHours, $cutoffMinutes, $cutoffSeconds] = explode(':', $cutoffString);
            
                        $cutoffTime = $slotStartTime->copy()
                            ->subHours((int) $cutoffHours)
                            ->subMinutes((int) $cutoffMinutes)
                            ->subSeconds((int) $cutoffSeconds);
            
                        if ($currentTime->gt($cutoffTime)) {
                            Toastr::info(translate('Selected time slot is no longer available. Please choose another.'));
                            return redirect('shop-cart');
                        }
                    }
                }
            }
    
            foreach ($cart_group_ids as $group_id) {
                
                $cart = Cart::where('cart_group_id', $group_id)->first();
                session()->put('self_shipping_type', isset($cart->self_shipping_type) ? $cart->self_shipping_type : 'delivery');
                $CartShipping = CartShipping::where('cart_group_id', $group_id)->first();
                
                $data = [
                    'payment_method' => 'offline_payment',
                    'order_status' => 'pending',
                    'payment_status' => 'unpaid',
                    'transaction_ref' => $request->transaction_ref,
                    'payment_by' => $request->payment_by,
                    'payment_note' => $request->payment_note,
                    'order_group_id' => $unique_id,
                    'cart_group_id' => $group_id,
                    'delivery_date' => $CartShipping['delivery_date']??null,
                    'time_slot_id' => $CartShipping['time_slot_id']??null,
                    'express_order'=>$CartShipping['express_delivery']??null,
                ];
                $order_id = OrderManager::generate_order($data);
                array_push($order_ids, $order_id);
            }
    
            CartManager::cart_clean();
    
    
            return view(VIEW_FILE_NAMES['order_complete']);
        }catch(\Exception $ex){
        //   Toastr::error($ex->getMessage());
          return redirect()->route('home');
       }
    }
    public function checkout_complete_wallet(Request $request = null)
    {
        try{
            $cartTotal = CartManager::cart_grand_total();
            $user = Helpers::get_customer($request);
            
            // 2️⃣ Find cart issues that BLOCK checkout
            $cartAlerts = Cart::where('customer_id', auth('customer')->id() ?? 0)
                ->whereIn('price_change_status', [2, 3, 4]) // ❌ BLOCKING STATES
                ->get();
        
            if ($cartAlerts->isNotEmpty()) {
        
                // 3️⃣ Show detailed toastr messages (customer friendly)
                foreach ($cartAlerts as $item) {
        
                    switch ($item->price_change_status) {
        
                        case 2:
                            Toastr::error(
                                translate('Some products are no longer available. Please remove them to continue.')
                            );
                            break;
        
                        case 3:
                            Toastr::error(
                                translate('Some selected variants are unavailable. Please update your cart.')
                            );
                            break;
        
                        case 4:
                            Toastr::error(
                                translate('Some items are out of stock. Please adjust quantities.')
                            );
                            break;
                    }
                }
        
                // 4️⃣ Redirect back to cart page
                return redirect()->route('shop-cart');
            }
            if( $cartTotal > $user->wallet_balance)
            {
                Toastr::warning(translate('inefficient balance in your wallet to pay for this order!!'));
                return back();
            }else{
                $unique_id = OrderManager::gen_unique_id();
                $order_ids = [];
                $cart_group_ids = CartManager::get_cart_group_ids();
                $express = CartManager::get_express_delivery();
                
                $express_order_start_time = $express['express_order_start_time'];
                $express_order_end_time = $express['express_order_end_time'];
                $currentTime = Carbon::now()->format('H:i');
                $isExpressAvailable = $currentTime >= $express_order_start_time && $currentTime <= $express_order_end_time;
                
                if(!$isExpressAvailable){
                    CartShipping::where('cart_group_id',$cart_group_ids)->update(['express_delivery'=> 0]);
                }
                
                $carts = Cart::whereIn('cart_group_id', $cart_group_ids)->get();
                $time_slot_enable = BusinessSetting::where('type', 'delivery_time_slot_restriction')->first('value')->value;
                $area_wise_time_slots = BusinessSetting::where('type', 'area_wise_time_slots')->first('value')->value;
                
                if ($time_slot_enable == 1 && $area_wise_time_slots == 1) {
                    $cartGroupId = optional($carts->first())->cart_group_id;
                
                    if (!$cartGroupId) {
                        Toastr::info(translate('Cart group not found.'));
                        return redirect('checkout-payment');
                    }
                
                    $cartShipping = CartShipping::where('cart_group_id', $cartGroupId)->first();
                
                    // Validate delivery date
                    if (!$cartShipping || ($cartShipping->delivery_date == null && $cartShipping->express_delivery == 0)) {
                        Toastr::info(translate('Select Delivery Date'));
                        return redirect('checkout-payment');
                    }
                
                    // Validate time slot
                    if ($cartShipping->time_slot_id == null && $cartShipping->express_delivery == 0) {
                        Toastr::info(translate('Select Delivery Time Slot'));
                        return redirect('checkout-payment');
                    }
                
                    $selectedDate = $cartShipping->delivery_date;
                    $timeSlotId = $cartShipping->time_slot_id;
                
                    $currentDate = Carbon::now()->format('Y-m-d');
                    $currentTime = Carbon::now();
                
                    // Check if selected date is in the past
                    if ($selectedDate < $currentDate) {
                        Toastr::info(translate('Selected delivery date is in the past. Please choose a valid date.'));
                        return redirect('checkout-payment');
                    }
                
                    // Validate time slot cutoff for current day
                    if ($selectedDate == $currentDate && $timeSlotId) {
                        $timeSlot = TimeSlot::find($timeSlotId);
                
                        if ($timeSlot && $timeSlot->start_time) {
                            $slotStartTime = Carbon::createFromFormat('H:i:s', $timeSlot->start_time);
                
                            // Handle null or empty cutoff time safely
                            $cutoffString = trim($timeSlot->cut_off_time ?? '00:00:00');
                            [$cutoffHours, $cutoffMinutes, $cutoffSeconds] = explode(':', $cutoffString);
                
                            $cutoffTime = $slotStartTime->copy()
                                ->subHours((int) $cutoffHours)
                                ->subMinutes((int) $cutoffMinutes)
                                ->subSeconds((int) $cutoffSeconds);
                
                            if ($currentTime->gt($cutoffTime)) {
                                Toastr::info(translate('Selected time slot is no longer available. Please choose another.'));
                                return redirect('checkout-payment');
                            }
                        }
                    }
                } else if ($time_slot_enable == 1 && $area_wise_time_slots == 0) {
                    $cartGroupId = optional($carts->first())->cart_group_id;
                
                    if (!$cartGroupId) {
                        Toastr::info(translate('Cart group not found.'));
                        return redirect('shop-cart');
                    }
                
                    $cartShipping = CartShipping::where('cart_group_id', $cartGroupId)->first();
                
                    // Validate delivery date
                    if (!$cartShipping || ($cartShipping->delivery_date == null && $cartShipping->express_delivery == 0)) {
                        Toastr::info(translate('Select Delivery Date'));
                        return redirect('shop-cart');
                    }
                
                    // Validate time slot
                    if ($cartShipping->time_slot_id == null && $cartShipping->express_delivery == 0) {
                        Toastr::info(translate('Select Delivery Time Slot'));
                        return redirect('shop-cart');
                    }
                
                    $selectedDate = $cartShipping->delivery_date;
                    $timeSlotId = $cartShipping->time_slot_id;
                
                    $currentDate = Carbon::now()->format('Y-m-d');
                    $currentTime = Carbon::now();
                
                    // Check if selected date is in the past
                    if ($selectedDate < $currentDate) {
                        Toastr::info(translate('Selected delivery date is in the past. Please choose a valid date.'));
                        return redirect('shop-cart');
                    }
                
                    // Validate time slot cutoff for current day
                    if ($selectedDate == $currentDate && $timeSlotId) {
                        $timeSlot = TimeSlot::whereNull('area')->find($timeSlotId);

                        if (!$timeSlot) {
                            Toastr::info(translate('Select Delivery Time Slot'));
                            return redirect('shop-cart');
                        }
                
                        if ($timeSlot && $timeSlot->start_time) {
                            $slotStartTime = Carbon::createFromFormat('H:i:s', $timeSlot->start_time);
                
                            // Handle null or empty cutoff time safely
                            $cutoffString = trim($timeSlot->cut_off_time ?? '00:00:00');
                            [$cutoffHours, $cutoffMinutes, $cutoffSeconds] = explode(':', $cutoffString);
                
                            $cutoffTime = $slotStartTime->copy()
                                ->subHours((int) $cutoffHours)
                                ->subMinutes((int) $cutoffMinutes)
                                ->subSeconds((int) $cutoffSeconds);
                
                            if ($currentTime->gt($cutoffTime)) {
                                Toastr::info(translate('Selected time slot is no longer available. Please choose another.'));
                                return redirect('shop-cart');
                            }
                        }
                    }
                }

                foreach (CartManager::get_cart_group_ids() as $group_id) {
                    $cart = Cart::where('cart_group_id', $group_id)->first();
                    session()->put('self_shipping_type', isset($cart->self_shipping_type) ? $cart->self_shipping_type : 'delivery');
                    $CartShipping = CartShipping::where('cart_group_id', $group_id)->first();
                    
                    $data = [
                        'payment_method' => 'pay_by_wallet',
                        'order_status' => 'confirmed',
                        'payment_status' => 'paid',
                        'transaction_ref' => '',
                        'order_group_id' => $unique_id,
                        'cart_group_id' => $group_id,
                        'delivery_date' => $CartShipping['delivery_date']??null,
                        'time_slot_id' => $CartShipping['time_slot_id']??null,
                        'express_order'=>$CartShipping['express_delivery']??null,
                    ];
                    
                    $order_id = OrderManager::generate_order($data);
                    array_push($order_ids, $order_id);
                }
    
                //CustomerManager::create_wallet_transaction($user->id, Convert::default($cartTotal), 'order_place','order payment');
                CartManager::cart_clean();
            }
    
            if (session()->has('payment_mode') && session('payment_mode') == 'app') {
                return redirect()->route('payment-success');
            }
            return view(VIEW_FILE_NAMES['order_complete']);
        }catch(\Exception $ex){
        //   Toastr::error($ex->getMessage());
          return redirect()->route('home');
       }
    }

    public function order_placed()
    {
        return view(VIEW_FILE_NAMES['order_complete']);
    }

    public function shop_cart(Request $request, CartPageService $service)
    {
        // if (auth('customer')->check() && Cart::where(['customer_id' => auth('customer')->id()])->count() > 0) {
        //     CartManager::update_cart_prices(auth('customer')->id());
        //     return view(VIEW_FILE_NAMES['cart_list']);
        // }
        if (auth('customer')->check() && Cart::where(['customer_id' => auth('customer')->id()])->exists()) {
            CartManager::update_cart_prices(auth('customer')->id());
            $vm = $service->build(); // <- precomputed data
            return view(VIEW_FILE_NAMES['cart_list'], $vm);
        }
        Toastr::info(translate('no_items_in_basket'));
        return redirect('/');
    }

    //ajax filter (category based)
    public function seller_shop_product(Request $request, $id)
    {
        $products = Product::active()->with('shop')->where(['added_by' => 'seller'])
        ->where('user_id', $id)
        ->whereJsonContains('category_ids', [
            ['id' => strval($request->category_id)],
            ])
            ->paginate(12);
        $shop = Shop::where('seller_id', $id)->first();
        if ($request['sort_by'] == null) {
            $request['sort_by'] = 'latest';
        }

        if ($request->ajax()) {
            return response()->json([
                'view' => view(VIEW_FILE_NAMES['products__ajax_partials'], compact('products'))->render(),
            ], 200);

        }

        return view(VIEW_FILE_NAMES['shop_view_page'], compact('products', 'shop'))->with('seller_id', $id);
    }

    public function quick_view(Request $request)
    {
        $customerId = Auth::guard('customer')->id() ?? 0;
        $product = ProductManager::get_product($request->product_id);
        
        $product = Product::query()
            ->withCustomerPrice($product->branch_id, $customerId)
            ->where('products.id', $request->product_id)
            ->active()
            ->firstOrFail();
            
        $branch_id  = session('branch_id') ?? 1; // used ONLY for pricing logic
        
        $order_details = OrderDetail::where('product_id', $product->id)->get();
        $wishlists = Wishlist::where('product_id', $product->id)->get();
        $wishlist_status = Wishlist::where(['product_id'=>$product->id, 'customer_id'=>auth('customer')->id()])->count();
        $countOrder = count($order_details);
        $countWishlist = count($wishlists);
        $relatedProducts = Product::query()
            ->withCustomerPrice($branch_id, $customerId)
            ->with(['reviews'])
            ->where('category_ids', $product->category_ids)
            ->where('products.id', '!=', $product->id)
            ->where('products.branch_id', $branch_id)
            ->active()
            ->limit(12)
            ->get();
        $current_date = date('Y-m-d');
        $seller_vacation_start_date = ($product->added_by == 'seller' && isset($product->seller->shop->vacation_start_date)) ? date('Y-m-d', strtotime($product->seller->shop->vacation_start_date)) : null;
        $seller_vacation_end_date = ($product->added_by == 'seller' && isset($product->seller->shop->vacation_end_date)) ? date('Y-m-d', strtotime($product->seller->shop->vacation_end_date)) : null;
        $seller_temporary_close = ($product->added_by == 'seller' && isset($product->seller->shop->temporary_close)) ? $product->seller->shop->temporary_close : false;

        $temporary_close = Helpers::get_business_settings('temporary_close');
        $inhouse_vacation = Helpers::get_business_settings('vacation_add');
        $inhouse_vacation_start_date = $product->added_by == 'admin' ? $inhouse_vacation['vacation_start_date'] : null;
        $inhouse_vacation_end_date = $product->added_by == 'admin' ? $inhouse_vacation['vacation_end_date'] : null;
        $inhouse_vacation_status = $product->added_by == 'admin' ? $inhouse_vacation['status'] : false;
        $inhouse_temporary_close = $product->added_by == 'admin' ? $temporary_close['status'] : false;

        // Newly Added From Blade
        $overallRating = ProductManager::get_overall_rating($product->reviews);
        $rating = ProductManager::get_rating($product->reviews);
        $reviews_of_product = Review::where('product_id',$product->id)->latest()->paginate(2);
        $decimal_point_settings = \App\CPU\Helpers::get_business_settings('decimal_point_settings');
        $more_product_from_seller = Product::query()
            ->withCustomerPrice($branch_id, $customerId)
            ->active()
            ->where('products.added_by', $product->added_by)
            ->where('products.user_id', $product->user_id)
            ->where('products.id', '!=', $product->id)
            ->where('products.branch_id', $branch_id)
            ->latest('products.id')
            ->take(5)
            ->get();

        return response()->json([
            'success' => 1,
            'product' => $product,
            'view' => view(VIEW_FILE_NAMES['product_quick_view_partials'], compact('product', 'countWishlist', 'countOrder',
                'relatedProducts', 'current_date', 'seller_vacation_start_date', 'seller_vacation_end_date', 'seller_temporary_close',
                'inhouse_vacation_start_date', 'inhouse_vacation_end_date','inhouse_vacation_status', 'inhouse_temporary_close','wishlist_status','overallRating'))->render(),
        ]);
    }

    public function discounted_products(Request $request)
    {
        $branch_id = session()->get('branch_id') ?? 1;
        $request['sort_by'] == null ? $request['sort_by'] == 'latest' : $request['sort_by'];

        $porduct_data = Product::active()->where('branch_id',$branch_id)->with(['reviews']);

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

        if ($request['data_from'] == 'latest') {
            $query = $porduct_data->orderBy('id', 'DESC');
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
                ->where('branch_id',$branch_id)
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
            $query = $porduct_data->whereIn('id', $product_ids);
        }

        if ($request['data_from'] == 'featured') {
            $query = Product::with(['reviews'])->active()->where('featured', 1)->where('branch_id',$branch_id);
        }

        if ($request['data_from'] == 'search') {
            $key = explode(' ', $request['name']);
            $key = [$name];
            $query = $porduct_data->where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->orWhere('name', 'like', "%{$value}%")
                    ->orWhere('ean_code', 'like', "{$value}%")
                    ;
                }
            });
        }

        if ($request['data_from'] == 'discounted_products') {
            $query = Product::with(['reviews'])->active()->where('branch_id',$branch_id)->where('discount', '!=', 0);
        }

        if ($request['sort_by'] == 'latest') {
            $fetched = $query->latest();
        } elseif ($request['sort_by'] == 'low-high') {
            return "low";
            $fetched = $query->orderBy('unit_price', 'ASC');
        } elseif ($request['sort_by'] == 'high-low') {
            $fetched = $query->orderBy('unit_price', 'DESC');
        } elseif ($request['sort_by'] == 'a-z') {
            $fetched = $query->orderBy('name', 'ASC');
        } elseif ($request['sort_by'] == 'z-a') {
            $fetched = $query->orderBy('name', 'DESC');
        } else {
            $fetched = $query;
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

        $products = $fetched->paginate(5)->appends($data);

        if ($request->ajax()) {
            return response()->json([
                'view' => view(VIEW_FILE_NAMES['products__ajax_partials'], compact('products'))->render()
            ], 200);
        }
        if ($request['data_from'] == 'category') {
            $data['brand_name'] = Category::find((int)$request['id'])->name;
        }
        if ($request['data_from'] == 'brand') {
            $data['brand_name'] = Brand::active()->find((int)$request['id'])->name;
        }

        return view(VIEW_FILE_NAMES['products_view_page'], compact('products', 'data'), $data);

    }

    public function viewWishlist(Request $request)
    {
        $brand_setting = BusinessSetting::where('type', 'product_brand')->first()->value;

        $wishlists = Wishlist::with([
            'product_full_info',
            'product_full_info.compare_list'=>function($query){
                return $query->where('user_id', auth('customer')->id() ?? 0);
            }
        ])
        ->whereHas('wishlistProduct', function ($q) use ($request) {
            $q->when($request['search'],function ($query) use ($request) {
                $query->where('name', 'like', "%{$request['search']}%")
                    ->orWhereHas('category', function ($qq) use ($request) {
                        $qq->where('name', 'like', "%{$request['search']}%");
                    });
            });
        })
        ->where('customer_id', auth('customer')->id())->paginate(15);

        return view(VIEW_FILE_NAMES['account_wishlist'], compact('wishlists', 'brand_setting'));
    }

    public function storeWishlist(Request $request)
    {
        if ($request->ajax()) {
            if (auth('customer')->check()) {
                $wishlist = Wishlist::where('customer_id', auth('customer')->id())->where('product_id', $request->product_id)->first();
                if ($wishlist) {
                    $wishlist->delete();

                    $countWishlist = Wishlist::whereHas('wishlistProduct',function($q){
                        return $q;
                    })->where('customer_id', auth('customer')->id())->count();
                    $product_count = Wishlist::where(['product_id' => $request->product_id])->count();
                    session()->put('wish_list', Wishlist::where('customer_id', auth('customer')->user()->id)->pluck('product_id')->toArray());

                    return response()->json([
                        'error' => translate("wishlist_Removed"),
                        'value' => 2,
                        'count' => $countWishlist,
                        'product_count' => $product_count
                    ]);

                } else {
                    $wishlist = new Wishlist;
                    $wishlist->customer_id = auth('customer')->id();
                    $wishlist->product_id = $request->product_id;
                    $wishlist->save();

                    $countWishlist = Wishlist::whereHas('wishlistProduct',function($q){
                        return $q;
                    })->where('customer_id', auth('customer')->id())->count();

                    $product_count = Wishlist::where(['product_id' => $request->product_id])->count();
                    session()->put('wish_list', Wishlist::where('customer_id', auth('customer')->user()->id)->pluck('product_id')->toArray());

                    return response()->json([
                        'success' => translate("Product has been added to wishlist"),
                        'value' => 1, 'count' => $countWishlist,
                        'id' => $request->product_id,
                        'product_count' => $product_count
                    ]);
                }

            } else {
                return response()->json(['error' => translate('login_first'), 'value' => 0]);
            }
        }
    }

    public function deleteWishlist(Request $request)
    {
        $this->wishlist->where(['product_id' => $request['id'], 'customer_id' => auth('customer')->id()])->delete();
        $data = "Product has been remove from wishlist!";
        $wishlists = $this->wishlist->where('customer_id', auth('customer')->id())->paginate(15);
        $brand_setting = BusinessSetting::where('type', 'product_brand')->first()->value;
        session()->put('wish_list', $this->wishlist->where('customer_id', auth('customer')->user()->id)->pluck('product_id')->toArray());
        return response()->json([
            'success' => $data,
            'count' => count($wishlists),
            'id' => $request->id,
            'wishlist' => view(VIEW_FILE_NAMES['account_wishlist_partials'], compact('wishlists', 'brand_setting'))->render(),
        ]);
    }

    public function delete_wishlist_all(){
        $this->wishlist->where('customer_id', auth('customer')->id())->delete();
        session()->put('wish_list', $this->wishlist->where('customer_id', auth('customer')->user()->id)->pluck('product_id')->toArray());
        return redirect()->back();
    }

    //order Details

    public function orderdetails()
    {
        return view('web-views.orderdetails');
    }

    public function chat_for_product(Request $request)
    {
        return $request->all();
    }

    public function supportChat()
    {
        return view('web-views.users-profile.profile.supportTicketChat');
    }

    public function error()
    {
        return view('web-views.404-error-page');
    }

    public function contact_store(Request $request)
    {
        //recaptcha validation
        $recaptcha = Helpers::get_business_settings('recaptcha');
        if (isset($recaptcha) && $recaptcha['status'] == 1) {

            try {
                $request->validate([
                    'g-recaptcha-response' => [
                        function ($attribute, $value, $fail) {
                            $secret_key = Helpers::get_business_settings('recaptcha')['secret_key'];
                            $response = $value;
                            $url = 'https://www.google.com/recaptcha/api/siteverify?secret=' . $secret_key . '&response=' . $response;
                            $response = \file_get_contents($url);
                            $response = json_decode($response);
                            if (!$response->success) {
                                $fail(\App\CPU\translate('ReCAPTCHA Failed'));
                            }
                        },
                    ],
                ]);

            } catch (\Exception $exception) {
                return back()->withErrors(\App\CPU\translate('Captcha Failed'))->withInput($request->input());
            }
        } else {
            if (strtolower($request->default_captcha_value) != strtolower(Session('default_captcha_code'))) {
                Session::forget('default_captcha_code');
                return back()->withErrors(\App\CPU\translate('Captcha Failed'))->withInput($request->input());
            }
        }

        $request->validate([
            'mobile_number' => 'required',
            'subject' => 'required',
            'message' => 'required',
        ], [
            'mobile_number.required' => 'Mobile Number is Empty!',
            'subject.required' => ' Subject is Empty!',
            'message.required' => 'Message is Empty!',

        ]);
        $contact = new Contact;
        $contact->name = $request->name;
        $contact->email = $request->email;
        $contact->mobile_number = $request->mobile_number;
        $contact->subject = $request->subject;
        $contact->message = $request->message;
        $contact->save();
        Toastr::success(translate('Your Message Send Successfully'));
        return back();
    }

    public function captcha($tmp)
    {

        $phrase = new PhraseBuilder;
        $code = $phrase->build(4);
        $builder = new CaptchaBuilder($code, $phrase);
        $builder->setBackgroundColor(220, 210, 230);
        $builder->setMaxAngle(25);
        $builder->setMaxBehindLines(0);
        $builder->setMaxFrontLines(0);
        $builder->build($width = 100, $height = 40, $font = null);
        $phrase = $builder->getPhrase();

        if(Session::has('default_captcha_code')) {
            Session::forget('default_captcha_code');
        }
        Session::put('default_captcha_code', $phrase);
        header("Cache-Control: no-cache, must-revalidate");
        header("Content-Type:image/jpeg");
        $builder->output();
    }

    public function order_note(Request $request)
    {
        if ($request->has('order_note')) {
            session::put('order_note', $request->order_note);
        }
        return response()->json();
    }

    public function digital_product_download($id)
    {
        $order_data = OrderDetail::with('order.customer')->find($id);
        $customer_id = auth('customer')->id();
        if($order_data->order->customer->id != $customer_id){
            Toastr::info(translate('Invalid customer'));
            return redirect('/');
        }

        if( $order_data->product->digital_product_type == 'ready_product' && $order_data->product->digital_file_ready) {
            $file_path = storage_path('app/public/product/digital-product/' .$order_data->product->digital_file_ready);
        }else{
            $file_path = storage_path('app/public/product/digital-product/' . $order_data->digital_file_after_sell);
        }

        return \response()->download($file_path);
    }

    public function subscription(Request $request)
    {
        $subscription_email = Subscription::where('email',$request->subscription_email)->first();
        if(isset($subscription_email))
        {
            Toastr::info(translate('You already subcribed this site!!'));
            return back();
        }else{
            $new_subcription = new Subscription;
            $new_subcription->email = $request->subscription_email;
            $new_subcription->save();

            Toastr::success(translate('Your subscription successfully done!!'));
            return back();

        }

    }
    public function review_list_product(Request $request)
    {
        $productReviews =Review::where('product_id',$request->product_id)->latest()->paginate(2, ['*'], 'page', $request->offset);
        $checkReviews =Review::where('product_id',$request->product_id)->latest()->paginate(2, ['*'], 'page', ($request->offset+1));
        return response()->json([
            'productReview'=> view(VIEW_FILE_NAMES['product_reviews_partials'],compact('productReviews'))->render(),
            'not_empty'=>$productReviews->count(),
            'checkReviews'=>$checkReviews->count(),
        ]);
    }
    public function review_list_shop(Request $request)
    {
        $seller_id = 0;
        if($request->shop_id != 0)
        {
            $seller_id = Shop::where('id',$request->shop_id)->first()->seller_id;
        }
        $product_ids = Product::active()
            ->when($request->shop_id == 0, function ($query) {
                return $query->where(['added_by' => 'admin']);
            })
            ->when($request->shop_id != 0, function ($query) use ($seller_id) {
                return $query->where(['added_by' => 'seller'])
                    ->where('user_id', $seller_id);
            })
            ->pluck('id')->toArray();

        $productReviews =Review::whereIn('product_id',$product_ids)->latest()->paginate(4, ['*'], 'page', $request->offset);
        $checkReviews =Review::whereIn('product_id',$product_ids)->latest()->paginate(4, ['*'], 'page', ($request->offset+1));
        // dd($productReviews);
        return response()->json([
            'productReview'=> view(VIEW_FILE_NAMES['product_reviews_partials'],compact('productReviews'))->render(),
            'not_empty'=>$productReviews->count(),
            'checkReviews'=>$checkReviews->count(),
        ]);
    }
    public function product_view_style(Request $request)
    {
        Session::put('product_view_style', $request->value);
        return response()->json([
            'message'=>translate('View_style_updated')."!",
        ]);
    }
    
    
    public function redirect(Request $request)
    {
        $ios = Helpers::get_business_settings('download_app_apple_stroe');
        $android = Helpers::get_business_settings('download_app_google_stroe');
        $userAgent = $request->header('User-Agent');

        if (stripos($userAgent, 'Android') !== false) {
            if($android['status']){
                return redirect($android['link']);
            }else{
                return redirect(env('APP_URL'));
            }
        } elseif (stripos($userAgent, 'iPhone') !== false || stripos($userAgent, 'iPad') !== false) {
            if($ios['status']){
                return redirect($ios['link']);
            }else{
                return redirect(env('APP_URL'));
            }
        } else {
            return redirect(env('APP_URL')); // Fallback URL
        }
    }
    
    public function kot_print_details(Request $request){
        return 123;
        $branch = DB::table('orders as o')
                    ->join('branches as b', 'o.branch_id', '=', 'b.id')
                    ->where('o.branch_id', $request->branch_id)
                    ->where('o.kot_status', 0)
                    ->select('o.*', 'b.*')
                    ->first();
        if($branch){
            $orders = DB::table('orders')
                ->join('order_details', 'orders.id', '=', 'order_details.order_id')
                ->join('products', 'order_details.product_id', '=', 'products.id')
                ->join('users', 'orders.customer_id', '=', 'users.id')
                ->leftJoin('shipping_addresses as sa', 'sa.id', '=', 'orders.shipping_address')
                ->where('orders.branch_id', $branch->id)
                ->where('orders.kot_status', 0)
                ->select(
                    'order_details.order_id',
                    'orders.order_amount',
                    'orders.discount_amount as coupon_discount_amount',
                    'order_details.discount',
                    'order_details.order_note as item_wise_note',
                    'order_details.tax',
                    'orders.shipping_cost',
                    'orders.payment_method',
                    'products.id',
                    'products.code as product_code',
                    'products.name',
                    'order_details.qty as quantity',
                    'order_details.price',
                    'order_details.parent_code',
                    'orders.customer_id as user_id',
                    'users.f_name',
                    'users.l_name',
                    'users.phone',
                    'users.email',
                    'orders.deliveryman_charge as delivery_charge',
                    'sa.contact_person_name as person_name',
                    'sa.address_type',
                    'sa.address',
                    'sa.city',
                    'sa.zip',
                    'sa.phone',
                    'sa.state',
                    'sa.country',
                    'sa.latitude',
                    'sa.longitude',
                    'orders.created_at',
                    'orders.order_note',
                    'order_details.parent_code'
                )
                ->get();
            
            $company_info = [
                'CompanyName' => DB::table('business_settings')->where('type', 'company_name')->first()->value,
                'CompanyEmail' => DB::table('business_settings')->where('type', 'company_email')->first()->value,
                'CompanyPhone' => DB::table('business_settings')->where('type', 'company_phone')->first()->value,
                'CompanyAddress' => DB::table('business_settings')->where('type', 'shop_address')->first()->value,
            ];
            
            if ($orders->isNotEmpty()) {
                $kotData = $orders->map(function ($order) use ($company_info, $branch) {
                    return [
                        'BillNo' => $order->order_id,
                        'OrderId' => $order->order_id,
                        'SkuCode' => $order->product_code ?? '',
                        'SkuLongName' => $order->name ?? '',
                        'Qty' => $order->quantity ?? 0,
                        'KOTNO' => $order->order_id,
                        'CompanyName' => $company_info['CompanyName'],
                        'LocName' => $branch->name,
                        'ParentCode' => $order->parent_code ?? '',
                        'OrderInstruction' => $order->order_note ?? '',
                        'Note' => $order->item_wise_note ?? '',
                    ];
                });
        
                return response()->json([
                    'kotData' => $kotData,
                    'BillNo' => $orders[0]->order_id,
                    'OrderId' => $orders[0]->order_id,
                    'Note' => $orders[0]->order_note ?? '',
                ], 200);
            }
        }else{
            return response()->json(["errors" => 'Branch Not Found'],302);
        }
        
        
    }
    
    public function update1(Request $request){
        return response()->json(123);
        DB::table('orders')
        ->where('branch_id', $request->branch_id)
        ->update(['kot_status' => 1]);
        return response()->json(["success" => 'success'],200);
    }
    public function update_Kot_status(Request $request){
        DB::table('orders')
        ->where('branch_id', $request->branch_id)
        ->update(['kot_status' => 1]);
        return response()->json(["success" => 'success'],200);
    }

}
