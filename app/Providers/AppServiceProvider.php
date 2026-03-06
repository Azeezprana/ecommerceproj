<?php

namespace App\Providers;

use App\CPU\Helpers;
use App\Model\Banner;
use App\Model\BusinessSetting;
use App\Model\Category;
use App\Model\Currency;
use App\Model\FlashDeal;
use App\Model\HappyHour;
use App\Model\Product;
use App\Model\Shop;
use App\Model\SocialMedia;
use App\Model\Tag;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

ini_set('memory_limit', -1);
ini_set('upload_max_filesize', '180M');
ini_set('post_max_size', '200M');

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        if ($this->app->isLocal()) {
            $this->app->register(\Amirami\Localizator\ServiceProvider::class);
        }
    }

    public function boot()
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        Paginator::useBootstrap();

        try {
            if (!Schema::hasTable('business_settings')) {
                return;
            }

            $web = BusinessSetting::all();

            /* ---------------- COLORS ---------------- */
            $colorsSetting = Helpers::get_settings($web, 'colors');
            $colors = json_decode($colorsSetting['value'] ?? '{}', true);

            /* ---------------- META INFO ---------------- */
            $aboutUsMeta = json_decode(Helpers::get_settings($web, 'about_us_meta_info'), true) ?? [];
            $contactUsMeta = json_decode(Helpers::get_settings($web, 'contact_us_meta_info'), true) ?? [];

            /* ---------------- BASIC CONFIG ---------------- */
            $web_config = [
                'primary_color' => $colors['primary'] ?? '',
                'secondary_color' => $colors['secondary'] ?? '',
                'primary_color_light' => $colors['primary_light'] ?? '',

                'name' => Helpers::get_settings($web, 'company_name'),
                'phone' => Helpers::get_settings($web, 'company_phone'),
                'email' => Helpers::get_settings($web, 'company_email'),
                'about' => Helpers::get_settings($web, 'about_us'),

                'web_logo' => Helpers::get_settings($web, 'company_web_logo'),
                'mob_logo' => Helpers::get_settings($web, 'company_mobile_logo'),
                'footer_logo' => Helpers::get_settings($web, 'company_footer_logo'),
                'fav_icon' => Helpers::get_settings($web, 'company_fav_icon'),

                'copyright_text' => Helpers::get_settings($web, 'company_copyright_text'),

                'decimal_point_settings' => Helpers::get_business_settings('decimal_point_settings') ?? 0,
                'seller_registration' => BusinessSetting::where('type', 'seller_registration')->value('value') ?? 0,
                'wallet_status' => Helpers::get_business_settings('wallet_status'),
                'loyalty_point_status' => Helpers::get_business_settings('loyalty_point_status'),

                /* SEO */
                'company_meta_title' => Helpers::get_settings($web, 'company_meta_title'),
                'company_meta_description' => Helpers::get_settings($web, 'company_meta_description'),
                'about_us_meta_title' => $aboutUsMeta['company_meta_title'] ?? '',
                'about_us_meta_description' => $aboutUsMeta['company_meta_description'] ?? '',
                'contact_us_meta_title' => $contactUsMeta['company_meta_title'] ?? '',
                'contact_us_meta_description' => $contactUsMeta['company_meta_description'] ?? '',
            ];

            /* ---------------- FRONTEND ONLY ---------------- */
            if (!Request::is('admin') && !Request::is('admin/*') && !Request::is('seller/*')) {

                $today = now()->format('Y-m-d');
                $currentTime = now()->format('H:i:s');
                $nowDateTime = now()->format('Y-m-d H:i:s');

                /* -------- FLASH DEAL -------- */
                $flash_deals = FlashDeal::with(['products.product.reviews', 'products.product' => fn($q) => $q->active()])
                    ->where('deal_type', 'flash_deal')
                    ->where('status', 1)
                    ->whereDate('start_date', '<=', $today)
                    ->whereDate('end_date', '>=', $today)
                    ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTime])
                    ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTime])
                    ->first();

                /* -------- HAPPY HOURS -------- */
                $happy_hours_deals = HappyHour::with(['products.product.reviews', 'products.product' => fn($q) => $q->active()])
                    ->where('deal_type', 'happy_hours')
                    ->where('status', 1)
                    ->whereDate('start_time', '<=', $today)
                    ->whereDate('end_time', '>=', $today)
                    ->whereRaw('TIME(TRIM(start_time)) <= ?', [$currentTime])
                    ->whereRaw('TIME(TRIM(end_time)) >= ?', [$currentTime])
                    // ->where('start_time', '<=', $nowDateTime)
                    // ->where('end_time', '>=', $nowDateTime)
                    ->first();

                /* -------- FEATURED DEAL PRODUCTS -------- */
                $featured_deals = Product::active()
                    ->with([
                        'seller.shop',
                        'flash_deal_product.feature_deal',
                        'happy_hours_deal_product.happy_hours_deal',
                        'flash_deal_product.flash_deal' => function ($q) use ($today, $currentTime) {
                            $q->whereDate('start_date', '<=', $today)
                              ->whereDate('end_date', '>=', $today)
                              ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTime])
                              ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTime]);
                        }
                    ])
                    ->whereHas('flash_deal_product.feature_deal', function ($q) use ($today, $currentTime) {
                        $q->whereDate('start_date', '<=', $today)
                          ->whereDate('end_date', '>=', $today)
                          ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTime])
                          ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTime]);
                    })
                    ->get();

                foreach ($featured_deals as $product) {
                    $flashStatus = 0;
                    $flashEnd = null;
                    $happyStatus = 0;
                    $happyEnd = null;

                    foreach ($product->flash_deal_product as $deal) {
                        if ($deal->flash_deal) {
                            $flashStatus = 1;
                            $flashEnd = $deal->flash_deal->end_date;
                        }
                    }

                    foreach ($product->happy_hours_deal_product as $deal) {
                        if ($deal->happy_hours_deal) {
                            $happyStatus = 1;
                            $happyEnd = $deal->happy_hours_deal->end_time;
                        }
                    }

                    $product['flash_deal_status'] = $flashStatus;
                    $product['flash_deal_end_date'] = $flashEnd;
                    $product['happy_hour_deal_status'] = $happyStatus;
                    $product['happy_hour_deal_end_date'] = $happyEnd;
                }

                /* -------- OTHER DATA -------- */
                $shops = Shop::whereHas('seller', fn($q) => $q->approved())->take(9)->get();
                $recaptcha = Helpers::get_business_settings('recaptcha');
                $socials_login = Helpers::get_business_settings('social_login') ?? [];
                $social_login_text = collect($socials_login)->contains(fn($s) => isset($s['status']) && $s['status']);

                $popup_banner = Banner::where('banner_type', 'Popup Banner')->where('published', 1)->inRandomOrder()->first();
                $header_banner = Banner::where('banner_type', 'Header Banner')->where('published', 1)->latest()->first();

                $payments_list = BusinessSetting::whereIn('type', [
                    'ssl_commerz_payment', 'paypal', 'stripe', 'razor_pay', 'senang_pay',
                    'paytabs', 'paystack', 'paymob_accept', 'fawry_pay', 'mercadopago',
                    'liqpay', 'flutterwave', 'paytm', 'bkash'
                ])->whereJsonContains('value->status', '1')->pluck('type');

                $web_config += [
                    'cookie_setting' => Helpers::get_settings($web, 'cookie_setting'),
                    'announcement' => Helpers::get_business_settings('announcement'),
                    'currency_model' => Helpers::get_business_settings('currency_model'),
                    'currencies' => Currency::where('status', 1)->get(),
                    'main_categories' => Category::with(['childes.childes'])
                        ->where(['position' => 0, 'home_status' => 1])->priority()->get(),
                    'business_mode' => Helpers::get_business_settings('business_mode'),
                    'social_media' => SocialMedia::where('active_status', 1)->get(),
                    'ios' => Helpers::get_business_settings('download_app_apple_stroe'),
                    'android' => Helpers::get_business_settings('download_app_google_stroe'),
                    'refund_policy' => Helpers::get_business_settings('refund-policy'),
                    'return_policy' => Helpers::get_business_settings('return-policy'),
                    'cancellation_policy' => Helpers::get_business_settings('cancellation-policy'),
                    'flash_deals' => $flash_deals,
                    'happy_hours_deals' => $happy_hours_deals,
                    'featured_deals' => $featured_deals,
                    'shops' => $shops,
                    'brand_setting' => Helpers::get_business_settings('product_brand'),
                    'discount_product' => Product::active()->where('discount', '!=', 0)->count(),
                    'recaptcha' => $recaptcha,
                    'socials_login' => $socials_login,
                    'social_login_text' => $social_login_text,
                    'popup_banner' => $popup_banner,
                    'header_banner' => $header_banner,
                    'payments_list' => $payments_list,
                ];

                /* -------- THEME FASHION -------- */
                if (theme_root_path() === 'theme_fashion') {
                    $web_config += [
                        'features_section' => [
                            'features_section_top' => BusinessSetting::where('type', 'features_section_top')->value('value') ?? [],
                            'features_section_middle' => BusinessSetting::where('type', 'features_section_middle')->value('value') ?? [],
                            'features_section_bottom' => BusinessSetting::where('type', 'features_section_bottom')->value('value') ?? [],
                        ],
                        'tags' => Tag::orderByDesc('visit_count')->take(15)->get(),
                        'total_discount_products' => Product::active()->where('discount', '!=', 0)->count(),
                    ];
                }
            }

            /* -------- LANGUAGE & CURRENCY -------- */
            $language = BusinessSetting::where('type', 'language')->first();
            Helpers::currency_load();

            View::share(['web_config' => $web_config, 'language' => $language]);
            Schema::defaultStringLength(191);

        } catch (\Exception $e) {
            Log::error('AppServiceProvider Error: ' . $e->getMessage());
        }

        /* -------- PAGINATION MACRO -------- */
        Collection::macro('paginate', function ($perPage, $total = null, $page = null, $pageName = 'page') {
            $page = $page ?: LengthAwarePaginator::resolveCurrentPage($pageName);

            return new LengthAwarePaginator(
                $this->forPage($page, $perPage),
                $total ?: $this->count(),
                $perPage,
                $page,
                [
                    'path' => LengthAwarePaginator::resolveCurrentPath(),
                    'pageName' => $pageName,
                ]
            );
        });
    }
}

// namespace App\Providers;

// use App\CPU\CartManager;
// use App\CPU\Helpers;
// use App\Model\Banner;
// use App\Model\BusinessSetting;
// use App\Model\Category;
// use App\Model\Currency;
// use App\Model\FlashDeal;
// use App\Model\FlashDealProduct;
// use App\Model\HappyHour;
// use App\Model\HappyHourProduct;
// use App\Model\SocialMedia;
// use App\User;
// use Illuminate\Pagination\LengthAwarePaginator;
// use Illuminate\Pagination\Paginator;
// use Illuminate\Support\Collection;
// use Illuminate\Support\Facades\Request;
// use Illuminate\Support\Facades\Schema;
// use Illuminate\Support\Facades\View;
// use Illuminate\Support\ServiceProvider;
// use App\Model\Shop;
// use App\Model\Brand;
// use App\Model\Product;
// use App\Model\Tag;
// use Illuminate\Support\Facades\Auth;
// use Illuminate\Support\Facades\URL;
// use Carbon\Carbon;

// ini_set('memory_limit', -1);
// ini_set('upload_max_filesize', '180M');
// ini_set('post_max_size', '200M');

// class AppServiceProvider extends ServiceProvider
// {
//     /**
//      * Register any application services.
//      *
//      * @return void
//      */
//     public function register()
//     {
//         if ($this->app->isLocal()) {
//             $this->app->register(\Amirami\Localizator\ServiceProvider::class);
//         }
//     }

//     /**
//      * Bootstrap any application services.
//      *
//      * @return void
//      */

//     public function boot()
//     {
        
//         Paginator::useBootstrap();
       
//         try {
//             if (Schema::hasTable('business_settings')) {

//                 $web = BusinessSetting::all();
//                 $settings = Helpers::get_settings($web, 'colors');
//                 $data = json_decode($settings['value'], true);
//                 $aboutUs = Helpers::get_settings($web, 'about_us_meta_info');
//                 $aboutUs = json_decode($aboutUs, true) ?? [];
//                 $contactUs = Helpers::get_settings($web, 'contact_us_meta_info');
//                 $contactUs = json_decode($contactUs, true) ?? [];
//                 $currentTimetwo = now()->format('H:i:s');
//                 $web_config = [
//                     'primary_color' => $data['primary'],
//                     'secondary_color' => $data['secondary'],
//                     'primary_color_light' => isset($data['primary_light']) ? $data['primary_light'] : '',
//                     'name' => Helpers::get_settings($web, 'company_name'),
//                     'phone' => Helpers::get_settings($web, 'company_phone'),
//                     'web_logo' => Helpers::get_settings($web, 'company_web_logo'),
//                     'mob_logo' => Helpers::get_settings($web, 'company_mobile_logo'),
//                     'fav_icon' => Helpers::get_settings($web, 'company_fav_icon'),
//                     'email' => Helpers::get_settings($web, 'company_email'),
//                     'about' => Helpers::get_settings($web, 'about_us'),
//                     'footer_logo' => Helpers::get_settings($web, 'company_footer_logo'),
//                     'copyright_text' => Helpers::get_settings($web, 'company_copyright_text'),
//                     'decimal_point_settings' => !empty(\App\CPU\Helpers::get_business_settings('decimal_point_settings')) ? \App\CPU\Helpers::get_business_settings('decimal_point_settings') : 0,
//                     'seller_registration' => BusinessSetting::where(['type' => 'seller_registration'])->first()->value,
//                     'wallet_status' => Helpers::get_business_settings('wallet_status'),
//                     'loyalty_point_status' => Helpers::get_business_settings('loyalty_point_status'),
//                     'company_meta_title' => Helpers::get_settings($web, 'company_meta_title'),
//                     'company_meta_description' => Helpers::get_settings($web, 'company_meta_description'),
//                     'about_us_meta_title' => $aboutUs['company_meta_title'] ?? '',
//                     'about_us_meta_description' => $aboutUs['company_meta_description'] ?? '',
//                     'contact_us_meta_title' => $contactUs['company_meta_title'] ?? '',
//                     'contact_us_meta_description' => $contactUs['company_meta_description'] ?? '',
                    
//                 ];

//                 if (!Request::is('admin') && !Request::is('admin/*') && !Request::is('seller/*')) {
//                     $flash_deals = FlashDeal::with(['products.product.reviews', 'products.product' => function ($query) {
//                         $query->active();
//                     }])->where(['deal_type' => 'flash_deal', 'status' => 1])
//                         ->whereDate('start_date', '<=', date('Y-m-d'))
//                         ->whereDate('end_date', '>=', date('Y-m-d'))
//                         ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTimetwo])
//                         ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTimetwo])
//                         ->first();
                    
//                     $currentTime = Carbon::now()->format('Y-m-d H:i:s');
//                     $happy_hours_deals = HappyHour::with(['products.product.reviews', 'products.product' => function ($query) {
//                         $query->active();
//                     }])->where(['deal_type' => 'happy_hours', 'status' => 1])
//                         ->where('start_time', '<=', $currentTime)
//                         ->where('end_time', '>=', $currentTime)
//                         ->first();

//                     $featured_deals = Product::active()
//                         ->with([
//                             'seller.shop',
//                             'flash_deal_product.feature_deal','happy_hours_deal_product.happy_hours_deal',
//                             'flash_deal_product.flash_deal' => function ($query) use($currentTimetwo) {
//                                 return $query->whereDate('start_date', '<=', date('Y-m-d'))
//                                     ->whereDate('end_date', '>=', date('Y-m-d'))
//                                     ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTimetwo])
//                                     ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTimetwo]);
//                             },
                            
//                         ])
//                         ->whereHas('flash_deal_product.feature_deal', function ($query) use($currentTimetwo) {
//                             $query->whereDate('start_date', '<=', date('Y-m-d'))
//                                 ->whereDate('end_date', '>=', date('Y-m-d'))
//                                 ->whereRaw('TIME(TRIM(temp_start_time)) <= ?', [$currentTimetwo])
//                                 ->whereRaw('TIME(TRIM(temp_end_time)) >= ?', [$currentTimetwo]);
//                         })
//                         ->get();

//                     if ($featured_deals) {
//                         foreach ($featured_deals as $product) {
//                             $flash_deal_status = 0;
//                             $flash_deal_end_date = 0;
                            
//                             $happy_hour_deal_status = 0;
//                             $happy_hour_deal_end_date = 0;

//                             foreach ($product->flash_deal_product as $deal) {
//                                 $flash_deal_status = $deal->flash_deal ? 1 : $flash_deal_status;
//                                 $flash_deal_end_date = isset($deal->flash_deal->end_date) ? date('Y-m-d H:i:s', strtotime($deal->flash_deal->end_date)) : $flash_deal_end_date;
//                             }
                            
//                             foreach ($product->happy_hours_deal_product as $deal) {
//                                 $happy_hour_deal_status = $deal->happy_hours_deal ? 1 : $happy_hour_deal_status;
//                                 $happy_hour_deal_end_date = isset($deal->happy_hours_deal->end_time) ? date('H:i:s', strtotime($deal->happy_hours_deal->end_time)) : $flash_deal_end_date;
//                             }
                            
//                             $product['happy_hour_deal_status'] = $happy_hour_deal_status;
//                             $product['happy_hour_deal_end_date'] = $happy_hour_deal_end_date;
                            
//                             $product['flash_deal_status'] = $flash_deal_status;
//                             $product['flash_deal_end_date'] = $flash_deal_end_date;
//                         }
//                     }

//                     $shops = Shop::whereHas('seller', function ($query) {
//                         return $query->approved();
//                     })->take(9)->get();

//                     $recaptcha = Helpers::get_business_settings('recaptcha');
//                     $socials_login = Helpers::get_business_settings('social_login');
//                     $social_login_text = false;
//                     foreach ($socials_login as $socialLoginService) {
//                         if (isset($socialLoginService) && $socialLoginService['status'] == true) {
//                             $social_login_text = true;
//                         }
//                     }

//                     $popup_banner = Banner::inRandomOrder()->where(['published' => 1, 'banner_type' => 'Popup Banner'])->first();

//                     $header_banner = Banner::where('banner_type', 'Header Banner')->where('published', 1)->latest()->first();

//                     $payments_name_list = ['ssl_commerz_payment', 'paypal', 'stripe', 'razor_pay', 'senang_pay',
//                         'paytabs', 'paystack', 'paymob_accept', 'fawry_pay', 'mercadopago', 'liqpay', 'flutterwave',
//                         'paytm', 'bkash'];
//                     $payments_list = BusinessSetting::whereIn('type', $payments_name_list)->whereJsonContains('value->status', '1')->pluck('type');

//                     $web_config += [
//                         'cookie_setting' => Helpers::get_settings($web, 'cookie_setting'),
//                         'announcement' => Helpers::get_business_settings('announcement'),
//                         'currency_model' => Helpers::get_business_settings('currency_model'),
//                         'currencies' => Currency::where('status', 1)->get(),
//                         'main_categories' => Category::with(['childes.childes'])->where(['position' => 0, 'home_status' => 1])->priority()->get(),
//                         'business_mode' => Helpers::get_business_settings('business_mode'),
//                         'social_media' => SocialMedia::where('active_status', 1)->get(),
//                         'ios' => Helpers::get_business_settings('download_app_apple_stroe'),
//                         'android' => Helpers::get_business_settings('download_app_google_stroe'),
//                         'refund_policy' => Helpers::get_business_settings('refund-policy'),
//                         'return_policy' => Helpers::get_business_settings('return-policy'),
//                         'cancellation_policy' => Helpers::get_business_settings('cancellation-policy'),
//                         'flash_deals' => $flash_deals,
//                         'happy_hours_deals' => $happy_hours_deals,
//                         'featured_deals' => $featured_deals,
//                         'shops' => $shops,
//                         'brand_setting' => Helpers::get_business_settings('product_brand'),
//                         'discount_product' => Product::with(['reviews'])->active()->where('discount', '!=', 0)->count(),
//                         'recaptcha' => $recaptcha,
//                         'socials_login' => $socials_login,
//                         'social_login_text' => $social_login_text,
//                         'popup_banner' => $popup_banner,
//                         'header_banner' => $header_banner,
//                         'payments_list' => $payments_list, // fashion_theme
//                     ];

//                     if (theme_root_path() == "theme_fashion") {

//                         $features_section = [
//                             'features_section_top' => BusinessSetting::where('type', 'features_section_top')->first() ? BusinessSetting::where('type', 'features_section_top')->first()->value : [],
//                             'features_section_middle' => BusinessSetting::where('type', 'features_section_middle')->first() ? BusinessSetting::where('type', 'features_section_middle')->first()->value : [],
//                             'features_section_bottom' => BusinessSetting::where('type', 'features_section_bottom')->first() ? BusinessSetting::where('type', 'features_section_bottom')->first()->value : [],
//                         ];

//                         // dd($features_section);
//                         $tags = Tag::orderBy('visit_count', 'desc')->take(15)->get();

//                         $total_discount_products = Product::with(['reviews'])->active()->where('discount', '!=', 0)->count();

//                         $web_config += [
//                             'tags' => $tags,
//                             'features_section' => $features_section,
//                             'total_discount_products' => $total_discount_products,
//                         ];
//                     }
//                 }

//                 //language
//                 $language = BusinessSetting::where('type', 'language')->first();

//                 //currency
//                 \App\CPU\Helpers::currency_load();

//                 View::share(['web_config' => $web_config, 'language' => $language]);

//                 Schema::defaultStringLength(191);
                
//             }
//         }catch (\Exception $exception){

//         }

//         /**
//          * Paginate a standard Laravel Collection.
//          *
//          * @param int $perPage
//          * @param int $total
//          * @param int $page
//          * @param string $pageName
//          * @return array
//          */

//         Collection::macro('paginate', function ($perPage, $total = null, $page = null, $pageName = 'page') {
//             $page = $page ?: LengthAwarePaginator::resolveCurrentPage($pageName);

//             return new LengthAwarePaginator(
//                 $this->forPage($page, $perPage),
//                 $total ?: $this->count(),
//                 $perPage,
//                 $page,
//                 [
//                     'path' => LengthAwarePaginator::resolveCurrentPath(),
//                     'pageName' => $pageName,
//                 ]
//             );
//         });

//     }
// }
