<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\SchemaGeneratorController;

Route::group(['namespace' => 'Admin', 'prefix' => 'admin', 'as' => 'admin.'], function () {

    Route::get('/', function (){
        return redirect()->route('admin.auth.login');
    });

    /*authentication*/
    Route::group(['namespace' => 'Auth', 'prefix' => 'auth', 'as' => 'auth.'], function () {
        Route::get('/code/captcha/{tmp}', 'LoginController@captcha')->name('default-captcha');
        Route::get('login', 'LoginController@login')->name('login');
        Route::post('login', 'LoginController@submit')->middleware('actch');
        Route::get('logout', 'LoginController@logout')->name('logout');
    });
    Route::get('update-status', 'OrderController@update_status')->name('update-status');
    Route::get('auto-sync-el-grocery-report', 'ELGroceryReportController@el_grocery_report_export_auto_csv')->name('auto-sync-el-grocery-report');
    Route::get('auto-sync-insta-mart-report', 'InstamartReportController@instamart_report_export_auto_csv')->name('auto-sync-insta-mart-report');
    Route::get('auto-sync-discounts', 'BusinessSettingsController@auto_update_prices_for_deals')->name('auto-sync-discounts');
    Route::get('/business-settings/firebase-config', function () {
        $row = \App\Model\BusinessSetting::where('type', 'firebase_config_web')->first();
        $json = $row ? json_decode($row->value, true) : null;
        return response()->json($json ?? []);
    })->name('firebase.config')->withoutMiddleware(['auth:admin']);
    /*authenticated*/
    Route::group(['middleware' => ['admin']], function () {
        Route::get('getCitiesByCountry', 'BusinessSettingsController@getCitiesByCountry')->name('getCitiesByCountry');
        Route::get('getAreasByCities', 'BusinessSettingsController@getAreasByCities')->name('getAreasByCities');
        //dashboard routes
        Route::get('/', 'DashboardController@dashboard')->name('dashboard');//previous dashboard route
        Route::post('subscribe-token', 'DashboardController@subscribeTokenToTopic')->name('subscribe-token');
        Route::post('unsubscribe-token', 'DashboardController@unsubscribeTokenFromAllTopics')->name('unsubscribe-token');
        Route::get('check-notification-access', 'DashboardController@checkNotificationAccess')->name('check-notification-access');
        Route::group(['prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
            Route::get('/', 'DashboardController@dashboard')->name('index');
            Route::post('order-stats', 'DashboardController@order_stats')->name('order-stats');
            Route::post('business-overview', 'DashboardController@business_overview')->name('business-overview');
            Route::get('earning-statistics', 'DashboardController@get_earning_statitics')->name('earning-statistics');
        });
        //system routes
        Route::get('import-search-function-data', 'SystemController@importSearchFunctionData')->name('import-search-function-data');
        Route::get('search-function', 'SystemController@search_function')->name('search-function');
        Route::get('maintenance-mode', 'SystemController@maintenance_mode')->name('maintenance-mode');
        Route::get('/get-order-data', 'SystemController@order_data')->name('get-order-data');
        Route::get('/get-delay-orders', 'SystemController@get_delay_orders')->name('get-delay-orders');
        Route::get('/get-support-tickets', 'SystemController@get_support_tickets')->name('get-support-tickets');

        Route::group(['prefix' => 'custom-role', 'as' => 'custom-role.','middleware'=>['module:user_section']], function () {
            Route::get('create', 'CustomRoleController@create')->name('create');
            Route::post('create', 'CustomRoleController@store')->name('store');
            Route::get('update/{id}', 'CustomRoleController@edit')->name('update');
            Route::post('update/{id}', 'CustomRoleController@update');
            Route::post('employee-role-status','CustomRoleController@employee_role_status_update')->name('employee-role-status');
            Route::get('export', 'CustomRoleController@export')->name('export');
            Route::post('delete', 'CustomRoleController@delete')->name('delete');
        });
        
        Route::group(['prefix' => 'seo', 'as' => 'seo.'], function () {
            Route::get('create', 'SeoController@create')->name('create');
            Route::post('find-what-you-need-store', 'SeoController@find_what_you_need_store')->name('find-what-you-need-store');
            Route::get('footer', 'SeoController@footer')
                ->name('footer');
            Route::post('footer/store', 'SeoController@saveFooter')
                ->name('footer-store');
        });

        Route::group(['prefix' => 'profile', 'as' => 'profile.'], function () {
            Route::get('view', 'ProfileController@view')->name('view');
            Route::get('update/{id}', 'ProfileController@edit')->name('update');
            Route::post('update/{id}', 'ProfileController@update');
            Route::post('settings-password', 'ProfileController@settings_password_update')->name('settings-password');
        });

        Route::group(['prefix' => 'withdraw', 'as' => 'withdraw.','middleware'=>['module:user_section']], function () {
            Route::post('update/{id}', 'WithdrawController@update')->name('update');
            Route::post('request', 'WithdrawController@w_request')->name('request');
            Route::post('status-filter', 'WithdrawController@status_filter')->name('status-filter');
        });

        Route::group(['prefix' => 'deal', 'as' => 'deal.','middleware'=>['module:promotion_management']], function () {
            Route::get('flash', 'DealController@flash_index')->name('flash');
            Route::post('flash', 'DealController@flash_submit');

            // feature deal
            Route::get('feature', 'DealController@feature_index')->name('feature');

            Route::get('day', 'DealController@deal_of_day')->name('day');
            Route::post('day', 'DealController@deal_of_day_submit');
            Route::post('day-status-update', 'DealController@day_status_update')->name('day-status-update');

            Route::get('day-update/{id}', 'DealController@day_edit')->name('day-update');
            Route::post('day-update/{id}', 'DealController@day_update');
            Route::post('day-delete', 'DealController@day_delete')->name('day-delete');

            Route::get('update/{id}', 'DealController@edit')->name('update');
            Route::get('edit/{id}', 'DealController@feature_edit')->name('edit');

            Route::post('update/{id}', 'DealController@update')->name('update');
            Route::post('status-update', 'DealController@status_update')->name('status-update');
            Route::post('feature-status', 'DealController@feature_status')->name('feature-status');

            Route::post('featured-update', 'DealController@featured_update')->name('featured-update');
            Route::get('add-product/{deal_id}', 'DealController@add_product')->name('add-product');
            Route::post('add-product/{deal_id}', 'DealController@add_product_submit');
            Route::post('delete-product', 'DealController@delete_product')->name('delete-product');
            
            //happy hours deals
            Route::get('happyhour', 'DealController@happyhours_index')->name('happyhour');
            Route::get('add-product-happy-hour/{deal_id}', 'DealController@add_product_happy')->name('add-product-happy-hour');
            Route::post('add-product-happy-hour/{deal_id}', 'DealController@add_product_happy_submit');
            Route::get('happy-edit/{id}', 'DealController@happy_hour_edit')->name('happy-edit');
            Route::get('flash_happyhours', 'DealController@happy_index')->name('flash_happyhours');
            Route::post('flash_happyhours', 'DealController@happy_submit');
            Route::post('happy-status', 'DealController@happy_status')->name('happy-status');
            
            Route::post('delete-happy-product', 'DealController@delete_happy_product')->name('delete-happy-product');
            
            Route::post('update_happy/{id}', 'DealController@update_happy')->name('update_happy');
            Route::get('select2', 'DealController@select2Products')->name('select2');
            
            //order value promo
            Route::get('order_value_promo', 'DealController@order_value_promo_index')->name('order_value_promo');
            Route::post('order_value_promo','DealController@order_value_promo_submit');
            Route::get('order-promo-edit/{id}','DealController@order_promo_edit')->name('order-promo-edit');
            Route::post('update_order_promo/{id}', 'DealController@update_order_promo')->name('update_order_promo');
            Route::get('add-product-order-value-promo/{deal_id}', 'DealController@add_product_order_value_promo')->name('add-product-order-value-promo');
            Route::post('add-product-order-value-promo/{deal_id}', 'DealController@add_product_order_promo_submit');
            Route::post('order-value-status', 'DealController@order_value_status')->name('order-value-status');
            Route::post('delete-order-value-product', 'DealController@delete_order_value_product')->name('delete-order-value-product');
            
            //aniversary discount
            Route::get('anniversary_discount', 'DealController@anniversary_discount_index')->name('anniversary_discount');
            Route::post('add_anniversary_discount', 'DealController@add_anniversary')->name('add_anniversary_discount');
            Route::get('anniversary_discount_edit/{id}', 'DealController@edit_anniversary_discount')->name('anniversary_discount_edit');
            // Route::get('anniversary_discount_delete/{id}', 'DealController@delete_anniversary_discount')->name('anniversary_discount_delete');
            Route::get('anniversary_discount_delete/{id}', 'DealController@delete_anniversary_discount')->name('anniversary_discount_delete');
            Route::post('anniversary_discount_update/{id}', 'DealController@update_anniversary_discount')->name('anniversary_discount_update');
            
        });

        Route::group(['prefix' => 'business-settings', 'as' => 'business-settings.','middleware'=>['module:promotion_management']], function () {
            Route::get('announcement', 'BusinessSettingsController@announcement')->name('announcement');
            Route::post('create-announcement','BusinessSettingsController@createAnnouncement')->name('create-announcement');
            //Route::post('update-announcement','BusinessSettingsController@updateAnnouncement')->name('update-announcement');
            Route::post('update-announcement/{id}', 'BusinessSettingsController@updateAnnouncement')->name('update-announcement');
            Route::post('announcement-status', 'BusinessSettingsController@announcement_status_update')->name('announcement-status');
            Route::delete('announcement-delete/{id}', 'BusinessSettingsController@announcement_delete')->name('announcement-delete');
            Route::get('announcement-edit/{id}', 'BusinessSettingsController@announcement_edit')->name('announcement-edit');
            
        });
        
        Route::group(['prefix' => 'branch', 'as' => 'branch.','middleware'=>['module:system_settings']], function () {
            Route::get('add-new', 'BranchController@index')->name('add-new');
            Route::get('list', 'BranchController@list')->name('list');
            Route::post('store', 'BranchController@store')->name('store');
            Route::get('edit/{id}', 'BranchController@edit')->name('edit');
            Route::post('update/{id}', 'BranchController@update')->name('update');
            Route::delete('delete/{id}', 'BranchController@delete')->name('delete');
            Route::get('status/{id}/{status}', 'BranchController@status')->name('status');
        });

        Route::group(['prefix' => 'employee', 'as' => 'employee.'], function () {
            Route::get('add-new', 'EmployeeController@add_new')->name('add-new');
            Route::post('add-new', 'EmployeeController@store');
            Route::get('list', 'EmployeeController@list')->name('list');
            Route::get('update/{id}', 'EmployeeController@edit')->name('update');
            Route::post('update/{id}', 'EmployeeController@update');
            Route::post('status', 'EmployeeController@status')->name('status');
            Route::get('villages/index', 'EmployeeController@village_index')->name('villages.index');
            Route::post('villages/store', 'EmployeeController@village_store')->name('villages.store');
            Route::put('villages/{village}', 'EmployeeController@village_update')->name('villages.update');
        });

        Route::group(['prefix' => 'category', 'as' => 'category.','middleware'=>['module:product_management']], function () {
            Route::get('view', 'CategoryController@index')->name('view');
            Route::get('fetch', 'CategoryController@fetch')->name('fetch');
            Route::post('store', 'CategoryController@store')->name('store');
            Route::get('edit/{id}', 'CategoryController@edit')->name('edit');
            Route::post('update/{id}', 'CategoryController@update')->name('update');
            Route::post('delete', 'CategoryController@delete')->name('delete');
            Route::post('status', 'CategoryController@status')->name('status');
            Route::post('refund-status', 'CategoryController@refund_status')->name('refund-status');
            Route::post('replacement-status', 'CategoryController@replacement_status')->name('replacement-status');
            Route::get('category-export', 'CategoryController@category_export')->name('category-export');
            
            //category import
            Route::get('category-import', 'CategoryController@category_import_index')->name('category-import');
            Route::post('category-import', 'CategoryController@category_import');
        });

        Route::group(['prefix' => 'sub-category', 'as' => 'sub-category.','middleware'=>['module:product_management']], function () {
            Route::get('view', 'SubCategoryController@index')->name('view');
            Route::get('fetch', 'SubCategoryController@fetch')->name('fetch');
            Route::post('store', 'SubCategoryController@store')->name('store');
            Route::post('edit', 'SubCategoryController@edit')->name('edit');
            Route::post('update', 'SubCategoryController@update')->name('update');
            Route::post('delete', 'SubCategoryController@delete')->name('delete');
        });

        Route::group(['prefix' => 'sub-sub-category', 'as' => 'sub-sub-category.','middleware'=>['module:product_management']], function () {
            Route::get('view', 'SubSubCategoryController@index')->name('view');
            Route::get('fetch', 'SubSubCategoryController@fetch')->name('fetch');
            Route::post('store', 'SubSubCategoryController@store')->name('store');
            Route::post('edit', 'SubSubCategoryController@edit')->name('edit');
            Route::post('update', 'SubSubCategoryController@update')->name('update');
            Route::post('delete', 'SubSubCategoryController@delete')->name('delete');
            Route::post('get-sub-category', 'SubSubCategoryController@getSubCategory')->name('getSubCategory');
            Route::post('get-category-id', 'SubSubCategoryController@getCategoryId')->name('getCategoryId');
        });

        Route::group(['prefix' => 'brand', 'as' => 'brand.','middleware'=>['module:product_management']], function () {
            Route::get('add-new', 'BrandController@add_new')->name('add-new');
            Route::post('add-new', 'BrandController@store');
            Route::get('list', 'BrandController@list')->name('list');
            Route::get('update/{id}', 'BrandController@edit')->name('update');
            Route::post('update/{id}', 'BrandController@update');
            Route::post('delete', 'BrandController@delete')->name('delete');
            Route::get('export', 'BrandController@export')->name('export');
            Route::post('status-update', 'BrandController@status_update')->name('status-update');
        });

        Route::group(['prefix' => 'banner', 'as' => 'banner.','middleware'=>['module:promotion_management']], function () {
            Route::post('add-new', 'BannerController@store')->name('store');
            Route::get('list', 'BannerController@list')->name('list');
            Route::post('delete', 'BannerController@delete')->name('delete');
            Route::post('status', 'BannerController@status')->name('status');
            Route::get('edit/{id}', 'BannerController@edit')->name('edit');
            Route::put('update/{id}', 'BannerController@update')->name('update');
            Route::get('dbSchema', 'BannerController@dbSchema')->name('dbSchema');
           
        });
        
        Route::group([
            'prefix' => 'schema-generator',
            'as' => 'schema-generator.',
            'middleware' => ['module:system_settings']
        ], function () {
            Route::get('index', 'SchemaGeneratorController@index')->name('index');
            Route::post('full', 'SchemaGeneratorController@generateFull')->name('full');
            Route::post('download', 'SchemaGeneratorController@download')->name('download');
            Route::post('update', 'SchemaGeneratorController@generateSchemaUpdate')->name('update');
            
        });
        
        Route::group(['prefix' => 'unit', 'as' => 'unit.','middleware'=>['module:product_management']], function () {
            Route::get('add-new', 'UnitController@add_new')->name('add-new');
            Route::post('add-new', 'UnitController@store')->name('store');
            Route::get('list', 'UnitController@list')->name('list');
            Route::post('delete', 'UnitController@delete')->name('delete');
            Route::post('status', 'UnitController@status')->name('status');
            Route::get('edit/{id}', 'UnitController@edit')->name('edit');
            Route::post('status-update', 'UnitController@status_update')->name('status-update');
            Route::get('export', 'UnitController@export')->name('export');
            Route::get('update/{id}', 'UnitController@edit')->name('update');
            Route::post('update/{id}', 'UnitController@update');
        });

        Route::group(['prefix' => 'attribute', 'as' => 'attribute.','middleware'=>['module:product_management']], function () {
            Route::get('view', 'AttributeController@index')->name('view');
            Route::get('fetch', 'AttributeController@fetch')->name('fetch');
            Route::post('store', 'AttributeController@store')->name('store');
            Route::get('edit/{id}', 'AttributeController@edit')->name('edit');
            Route::post('update/{id}', 'AttributeController@update')->name('update');
            Route::post('delete', 'AttributeController@delete')->name('delete');
        });

        Route::group(['prefix' => 'coupon', 'as' => 'coupon.','middleware'=>['module:promotion_management']], function () {
            Route::get('add-new', 'CouponController@add_new')->name('add-new')->middleware('actch');
            Route::post('store-coupon', 'CouponController@store')->name('store-coupon');
            Route::get('update/{id}', 'CouponController@edit')->name('update')->middleware('actch');
            Route::post('update/{id}', 'CouponController@update');
            Route::get('quick-view-details', 'CouponController@quick_view_details')->name('quick-view-details');
            Route::get('status/{id}/{status}', 'CouponController@status')->name('status');
            Route::delete('delete/{id}', 'CouponController@delete')->name('delete');
            Route::post('ajax-get-seller', 'CouponController@ajax_get_seller')->name('ajax-get-seller');
            
            //corporate creation
            Route::get('corporate-creation', 'CorporateCouponController@add_new')->name('corporate-creation')->middleware('actch');
            Route::post('store-corporate', 'CorporateCouponController@storeCorporateCoupon')->name('store-corporate');
            Route::post('update-corporate', 'CorporateCouponController@updateCorporateCoupon')->name('update-corporate');
            Route::post('corporate-status', 'CorporateCouponController@corporate_status')->name('corporate-status');
        });

        Route::group(['prefix' => 'shiprocket', 'as' => 'shiprocket.'], function () {
            Route::post('login', 'ShipRocketController@login')->name('login');
            Route::get('dashboard', 'ShipRocketController@index')->name('index');
        });
        
        // Excel Upload Management        
 
        Route::group(['prefix' => 'excel_upload_management', 'as' => 'excel_upload_management.','middleware'=>['module:excel_upload_management']], function () {
 
            //Area Creation Excel Upload
            Route::get('area_creation_excel_upload', 'AreaCreationExcelUploadController@area_creation_excel_upload_view')->name('area_creation_excel_upload');            
            Route::get('area_creation_export_excel', 'AreaCreationExcelUploadController@area_creation_export_excel')->name('area_creation_export_excel');
            Route::post('area_creation_excel_import_data', 'AreaCreationExcelUploadController@area_creation_excel_import_data') ->name('area_creation_excel_import_data');  
            Route::post('area_creation_excel_upload_save', 'AreaCreationExcelUploadController@area_creation_excel_upload_save')->name('area_creation_excel_upload_save');      
            Route::get('area_creation_excel_upload_reset', 'AreaCreationExcelUploadController@area_creation_excel_upload_reset')->name('area_creation_excel_upload_reset');
            Route::get('area_creation_excel_upload_download_saved_data','AreaCreationExcelUploadController@download_saved_excel')->name('area_creation_excel_upload_download_saved_data');
 
        });

        Route::group(['prefix' => 'social-login', 'as' => 'social-login.','middleware'=>['module:system_settings']], function () {
            Route::get('view', 'BusinessSettingsController@viewSocialLogin')->name('view');
            Route::post('update/{service}', 'BusinessSettingsController@updateSocialLogin')->name('update');
        });

        Route::group(['prefix' => 'social-media-chat', 'as' => 'social-media-chat.','middleware'=>['module:system_settings']], function () {
            Route::get('view', 'BusinessSettingsController@view_social_media_chat')->name('view');
            Route::post('update/{service}', 'BusinessSettingsController@update_social_media_chat')->name('update');
        });

        Route::group(['prefix' => 'product-settings', 'as' => 'product-settings.','middleware'=>['module:system_settings']], function () {
            Route::get('/', 'BusinessSettingsController@productSettings')->name('index');
            Route::get('inhouse-shop', 'InhouseShopController@edit')->name('inhouse-shop');
            Route::post('inhouse-shop', 'InhouseShopController@update');
            Route::post('inhouse-shop-temporary-close', 'InhouseShopController@temporary_close')->name('inhouse-shop-temporary-close');
            Route::post('vacation-add', 'InhouseShopController@vacation_add')->name('vacation-add');
            Route::post('stock-limit-warning', 'BusinessSettingsController@stock_limit_warning')->name('stock-limit-warning');
            Route::post('update-digital-product', 'BusinessSettingsController@updateDigitalProduct')->name('update-digital-product');
            Route::post('update-product-brand', 'BusinessSettingsController@updateProductBrand')->name('update-product-brand');
        });

        Route::group(['prefix' => 'currency', 'as' => 'currency.','middleware'=>['module:system_settings']], function () {
            Route::get('view', 'CurrencyController@index')->name('view')->middleware('actch');
            Route::get('fetch', 'CurrencyController@fetch')->name('fetch');
            Route::post('store', 'CurrencyController@store')->name('store');
            Route::get('edit/{id}', 'CurrencyController@edit')->name('edit');
            Route::post('update/{id}', 'CurrencyController@update')->name('update');
            Route::post('delete', 'CurrencyController@delete')->name('delete');
            Route::post('status', 'CurrencyController@status')->name('status');
            Route::post('system-currency-update', 'CurrencyController@systemCurrencyUpdate')->name('system-currency-update');
        });

        Route::group(['prefix' => 'support-ticket', 'as' => 'support-ticket.','middleware'=>['module:support_section']], function () {
            Route::get('view', 'SupportTicketController@index')->name('view');
            Route::post('status', 'SupportTicketController@status')->name('status');
            Route::post('ticket-priority', 'SupportTicketController@ticket_priority')->name('ticket-priority');
            Route::get('close/{id}', 'SupportTicketController@support_ticket_close')->name('close');
            Route::get('single-ticket/{id}', 'SupportTicketController@single_ticket')->name('singleTicket');
            Route::post('single-ticket/{id}', 'SupportTicketController@replay_submit')->name('replay');
        });
        Route::group(['prefix' => 'notification', 'as' => 'notification.','middleware'=>['module:promotion_management']], function () {
            Route::get('add-new', 'NotificationController@index')->name('add-new');
            Route::post('store', 'NotificationController@store')->name('store');
            Route::get('edit/{id}', 'NotificationController@edit')->name('edit');
            Route::post('update/{id}', 'NotificationController@update')->name('update');
            Route::post('status', 'NotificationController@status')->name('status');
            Route::post('resend-notification', 'NotificationController@resendNotification')->name('resend-notification');
            Route::post('delete', 'NotificationController@delete')->name('delete');
            Route::get('customers', 'NotificationController@customer_list')->name('customers');
        });
        Route::group(['prefix' => 'reviews', 'as' => 'reviews.','middleware'=>['module:user_section']], function () {
            Route::get('list', 'ReviewsController@list')->name('list')->middleware('actch');
            Route::get('export', 'ReviewsController@export')->name('export')->middleware('actch');
            Route::get('status/{id}/{status}', 'ReviewsController@status')->name('status');
        });

        Route::group(['prefix' => 'customer', 'as' => 'customer.','middleware'=>['module:user_section']], function () {
            Route::get('list', 'CustomerController@customer_list')->name('list');
            Route::post('status-update', 'CustomerController@status_update')->name('status-update');
            Route::get('view/{user_id}', 'CustomerController@view')->name('view');
            Route::delete('delete/{id}','CustomerController@delete')->name('delete');
            Route::get('subscriber-list', 'CustomerController@subscriber_list')->name('subscriber-list');
            Route::get('customer-list-search','CustomerController@get_customers')->name('customer-list-search');
            
            Route::get('add-new', 'CustomerController@add_new')->name('add-new');
            Route::post('create-customer', 'CustomerController@create_customer')->name('create-customer');
            Route::post('update-customer/{user_id}', 'CustomerController@update_customer')->name('update-customer');
            Route::get('edit-customer/{user_id}', 'CustomerController@edit_customer')->name('edit-customer');
            Route::post('store', 'CustomerController@store')->name('store');
            
            // Add new route for Pending Approval
            Route::get('pending-approval', 'CustomerController@pending_approval')->name('pending-approval');
            Route::post('approve', 'CustomerController@approve_customers')->name('approve');
            Route::post('reject', 'CustomerController@reject_customers')->name('reject');

            Route::get('export', 'CustomerController@export')->name('export');

            Route::group(['prefix' => 'wallet', 'as' => 'wallet.'], function () {
                Route::post('add-fund', 'CustomerWalletController@add_fund')->name('add-fund');
                Route::get('report', 'CustomerWalletController@report')->name('report');
                Route::get('wallet-export', 'CustomerWalletController@wallet_export')->name('wallet-export');
            });
            
            Route::group(['prefix' => 'loyalty', 'as' => 'loyalty.'], function () {
                Route::get('report', 'CustomerLoyaltyController@report')->name('report');
            });
            
            Route::group(['prefix' => 'customer-type', 'as' => 'customer-type.'], function () {
                Route::get('index', 'CustomerTypeController@index')->name('index');
                Route::post('store', 'CustomerTypeController@store')->name('store');
                Route::get('edit/{id}', 'CustomerTypeController@edit')->name('edit');
                Route::post('update/{id}    ', 'CustomerTypeController@update')->name('update');
                Route::get('status/{id}', 'CustomerTypeController@status')->name('status');
                Route::delete('delete/{id}','CustomerTypeController@destroy')->name('delete');
            });
            
            Route::group(['prefix' => 'customer-wise-price-change', 'as' => 'customer-wise-price-change.'], function () {
                Route::get('index', 'CustomerWisePriceChangeController@index')->name('index');
                Route::get('get-users', 'CustomerWisePriceChangeController@get_users')->name('get-users');
                Route::get('get-products','CustomerWisePriceChangeController@get_products')->name('get-products');
                Route::get('get-products-details','CustomerWisePriceChangeController@getProductDetails')->name('get-products-details');
                Route::post('save','CustomerWisePriceChangeController@store')->name('save');
            });
            
            Route::group(['prefix' => 'customer-wise-price-change-excel', 'as' => 'customer-wise-price-change-excel.'], function () {
                Route::get('index', 'CustomerWisePriceChangeXLController@index')->name('index');
                Route::get('export-template', 'CustomerWisePriceChangeXLController@exportTemplate')->name('export-template');
                Route::post('import', 'CustomerWisePriceChangeXLController@importExcel')->name('import');
                Route::post('confirm', 'CustomerWisePriceChangeXLController@confirmUpload')->name('confirm');
                Route::get('reset', 'CustomerWisePriceChangeXLController@resetPreview')->name('reset');
            }); 

        });

        Route::group(['prefix' => 'refund-section', 'as' => 'refund-section.','middleware'=>['module:order_management']], function () {
            Route::get('refund-index', 'RefundController@index')->name('refund-index');
            Route::post('refund-update', 'RefundController@update')->name('refund-update');

            Route::group(['prefix' => 'refund', 'as' => 'refund.'], function () {
                Route::get('list/{status}', 'RefundController@list')->name('list');
                Route::get('details/{id}', 'RefundController@details')->name('details');
                Route::get('inhouse-order-filter', 'RefundController@inhouse_order_filter')->name('inhouse-order-filter');
                Route::post('refund-status-update', 'RefundController@refund_status_update')->name('refund-status-update');
                Route::post('assign-deliveryman', 'RefundController@assignDeliveryMan')->name('assign-deliveryman');

            });
        });
        
        
         Route::group(['prefix' => 'replacement-section', 'as' => 'replacement-section.' ,'middleware'=>['module:order_management']], function () {
            //refund request
            Route::group(['prefix' => 'replacement', 'as' => 'replacement.'], function () {
                Route::get('list/{status}', 'ReplaceableController@list')->name('list');
                Route::get('details/{id}', 'ReplaceableController@details')->name('details');
                Route::get('inhouse-order-filter', 'ReplaceableController@inhouse_order_filter')->name('inhouse-order-filter');
                Route::post('replacement-status-update', 'ReplaceableController@replacement_status_update')->name('replacement-status-update');
                Route::post('replacement-assign-deliveryman', 'ReplaceableController@replacement_assign_deliveryman')->name('replacement-assign-deliveryman');
                Route::post('refund-assign-deliveryman', 'ReplaceableController@returned_assign_deliveryman')->name('refund-assign-deliveryman');

            });

            
            
            Route::get('replacement-index','ReplaceableController@index')->name('replacement-index');
            Route::post('replacement-update','ReplaceableController@update')->name('replacement-update');
            Route::post('replacement-terms-and-condition-update','ReplaceableController@terms_and_conditions_update')->name('replacement-terms-and-condition-update');
        });

        Route::group(['middleware'=>['module:system_settings']],function () {
            Route::group(['prefix' => 'customer', 'as' => 'customer.'],function (){
                Route::get('customer-settings','CustomerController@customer_settings')->name('customer-settings');
                Route::post('customer-settings-update','CustomerController@customer_update_settings')->name('customer-settings-update');
            });
        });

        ///Report
        Route::group(['prefix' => 'report', 'as' => 'report.' ,'middleware'=>['module:report']], function () {
            Route::get('earning', 'ReportController@earning_index')->name('earning');
            Route::get('admin-earning', 'ReportController@admin_earning')->name('admin-earning');
            Route::get('admin-earning-excel-export', 'ReportController@admin_earning_excel_export')->name('admin-earning-excel-export');
            Route::post('admin-earning-duration-download-pdf', 'ReportController@admin_earning_duration_download_pdf')->name('admin-earning-duration-download-pdf');
            Route::get('seller-earning', 'ReportController@seller_earning')->name('seller-earning');
            Route::get('seller-earning-excel-export', 'ReportController@seller_earning_excel_export')->name('seller-earning-excel-export');
            Route::any('set-date', 'ReportController@set_date')->name('set-date');
            //sale report inhouse
            Route::get('inhoue-product-sale', 'InhouseProductSaleController@index')->name('inhoue-product-sale');
            Route::get('seller-report', 'SellerProductSaleReportController@seller_report')->name('seller-report');
            Route::get('seller-report-excel', 'SellerProductSaleReportController@seller_report_excel')->name('seller-report-excel');

            Route::get('all-product', 'ProductReportController@all_product')->name('all-product');
            Route::get('all-product-excel', 'ProductReportController@all_product_export_excel')->name('all-product-excel');

            Route::get('order', 'OrderReportController@order_list')->name('order');
            Route::any('order-report-excel', 'OrderReportController@order_report_export_excel')->name('order-report-excel');
            
            Route::get('delivery-manager-report', 'DeliveryManagerReportController@new_delivery_manager_report')->name('delivery-manager-report');
            Route::post('delivery-manager-report', 'DeliveryManagerReportController@new_delivery_manager_report')->name('delivery-manager-report');
            Route::get('delivery-manager-report-export', 'DeliveryManagerReportController@export_new_delivery_manager_report')->name('delivery-manager-report-export');
            
            Route::get('picker-report', 'PickerReportController@new_picker_report')->name('picker-report');
            Route::post('picker-report', 'PickerReportController@new_picker_report')->name('picker-report');
            
            
            Route::get('delivery-man-cash-report', 'DeliveryManCashReportController@index')->name('delivery-man-cash-report');
            Route::post('delivery-man-cash-report', 'DeliveryManCashReportController@index');
            Route::get('delivery-man-cash-report-export', 'DeliveryManCashReportController@export')->name('delivery-man-cash-report-export');
            
            Route::get('admin-collect-cash-report', 'AdminCollectCashReportController@index')->name('admin-collect-cash-report');
            Route::post('admin-collect-cash-report', 'AdminCollectCashReportController@index');
            Route::get('admin-collect-cash-report-export', 'AdminCollectCashReportController@export')->name('admin-collect-cash-report-export');
            
            Route::get('collect-cash-in-hand-report', 'CashInHandReportController@index')->name('collect-cash-in-hand-report');
            Route::post('collect-cash-in-hand-report', 'CashInHandReportController@index');
            Route::get('collect-cash-in-hand-report-export', 'CashInHandReportController@export')->name('collect-cash-in-hand-report-export');
            
            Route::get('el-grocery-report', 'ELGroceryReportController@el_grocery_report')->name('el-grocery-report');
            Route::post('el-grocery-report', 'ELGroceryReportController@el_grocery_report');
            Route::get('el-grocery-report-export', 'ELGroceryReportController@el_grocery_report_export')->name('el-grocery-report-export');
            
            //insta mart report
            Route::get('insta-mart-report', 'InstamartReportController@instamart_report')->name('insta-mart-report');
            Route::post('insta-mart-report', 'InstamartReportController@instamart_report');
            Route::get('insta-mart-report-export', 'InstamartReportController@instamart_report_export')->name('insta-mart-report-export');
            
            //customer wise sale 
            Route::get('customer-wise-sale', 'CustomerWiseSaleReportController@order_list')->name('customer-wise-sale');
            Route::get('customer-report-excel', 'CustomerWiseSaleReportController@order_report_export_excel')->name('customer-report-excel');
            
            Route::get('order-detail-report', 'OrderDetailReportController@order_detail_report')->name('order-detail-report');
            Route::post('order-detail-report', 'OrderDetailReportController@order_detail_report')->name('order-detail-report');
            Route::get('order-detail-report-export', 'OrderDetailReportController@order_detail_report_export')->name('order-detail-report-export');
            
            Route::get('order-performance-report', 'OrderPerformanceReportController@order_performance_report')->name('order-performance-report');
            Route::post('order-performance-report', 'OrderPerformanceReportController@order_performance_report')->name('order-performance-report');
            Route::get('order-performance-report-export', 'OrderPerformanceReportController@order_performance_report_export')->name('order-performance-report-export');
            
             //Variant Sale Report
            Route::any('variant-sale-report', 'VariantSaleReportController@variant_sale_report')->name('variant-sale-report');
            // Route::post('variant-sale-report', 'VariantSaleReportController@variant_sale_report');
            Route::get('variant-sale-report-export', 'VariantSaleReportController@variant_sale_report_export')->name('variant-sale-report-export');
            
            Route::get('kpi-index', 'KPIReportController@kpi_index')->name('kpi-index');
            
            //abondoned-cart
            Route::get('abondoned-cart', 'AbandonedCartController@abondoned_cart_index')->name('abondoned-cart');
            Route::get('abondoned-cart-export', 'AbandonedCartController@export_abandoned_cart_data')->name('abondoned-cart-export');
            
            //media sales report
            Route::get('media-sales-report', 'MediaSalesReportController@index')->name('media-sales-report');
            Route::get('media-sales-generate-excel', 'MediaSalesReportController@export')->name('media-sales-generate-excel');
            
            //Offers & Deals 
            Route::get('offers-and-deals-report', 'OffersAndDealsReportController@offers_and_deals_report')->name('offers-and-deals-report');
            Route::post('offers-and-deals-report', 'OffersAndDealsReportController@offers_and_deals_report');
            
            //ProfitMargin Report
            Route::any('profit-margin-report', 'ProfitMarginReportController@profit_margin_report')->name('profit-margin-report');
            Route::get('profit-margin-report-export', 'ProfitMarginReportController@profit_margin_report_export')->name('profit-margin-report-export');
            
            // Non Completed Orders Report
            Route::get('non-completed-orders-report', 'NonCompletedOrdersReportController@non_completed_orders_report')->name('non-completed-orders-report');
            Route::post('non-completed-orders-report', 'NonCompletedOrdersReportController@non_completed_orders_report');
            Route::get('non-completed-orders-report-export', 'NonCompletedOrdersReportController@non_completed_orders_report_export')->name('non-completed-orders-report-export');
            
            //Replacement report
            Route::get('replacement-report', 'ReplacementReportController@index')->name('replacement-report');
            Route::post('replacement-report', 'ReplacementReportController@index');
            Route::get('replacement-report-export', 'ReplacementReportController@export')->name('replacement-report-export');
            
            //Delivery Manager Perfomrance report
            Route::any('delivery-manager-report-v1', 'DeliveryManagerReportController@delivery_manager_report_v1')->name('delivery-manager-report-v1');
            Route::get('delivery-manager-report-v1-export', 'DeliveryManagerReportController@export_delivery_manager_report_v1')->name('delivery-manager-report-v1-export');
            
            //loyalty points report
            Route::get('loyalty-report', 'LoyaltyReportController@index')->name('loyalty-report');
            Route::post('loyalty-report', 'LoyaltyReportController@index');
            Route::get('loyalty-report-export', 'LoyaltyReportController@export')->name('loyalty-report-export');
            
        });
        Route::group(['prefix' => 'stock', 'as' => 'stock.' ,'middleware'=>['module:report']], function () {
            //product stock report
            Route::get('product-stock', 'ProductStockReportController@index')->name('product-stock');
            Route::get('product-stock-export', 'ProductStockReportController@export')->name('product-stock-export');
            Route::post('ps-filter', 'ProductStockReportController@filter')->name('ps-filter');
            //product in wishlist report
            Route::get('product-in-wishlist', 'ProductWishlistReportController@index')->name('product-in-wishlist');
            Route::get('wishlist-product-export', 'ProductWishlistReportController@export')->name('wishlist-product-export');
        });
        Route::group(['prefix' => 'sellers', 'as' => 'sellers.','middleware'=>['module:user_section']], function () {
            Route::get('seller-add', 'SellerController@add_seller')->name('seller-add');
            Route::get('seller-list', 'SellerController@index')->name('seller-list');
            Route::get('order-list/{seller_id}', 'SellerController@order_list')->name('order-list');
            Route::get('product-list/{seller_id}', 'SellerController@product_list')->name('product-list');

            Route::get('order-details/{order_id}/{seller_id}', 'SellerController@order_details')->name('order-details');
            Route::get('verification/{id}', 'SellerController@view')->name('verification');
            Route::get('view/{id}/{tab?}', 'SellerController@view')->name('view');
            Route::post('update-status', 'SellerController@updateStatus')->name('updateStatus');
            Route::post('withdraw-status/{id}', 'SellerController@withdrawStatus')->name('withdraw_status');
            Route::get('withdraw_list', 'SellerController@withdraw')->name('withdraw_list');
            Route::get('withdraw-list-export-excel', 'SellerController@withdraw_list_export_excel')->name('withdraw-list-export-excel');
            Route::get('withdraw-view/{withdraw_id}/{seller_id}', 'SellerController@withdraw_view')->name('withdraw_view');

            Route::post('sales-commission-update/{id}', 'SellerController@sales_commission_update')->name('sales-commission-update');

            Route::group(['prefix' => 'withdraw-method', 'as' => 'withdraw-method.'], function () {
                Route::get('list', 'WithdrawalMethodController@list')->name('list');
                Route::get('create', 'WithdrawalMethodController@create')->name('create');
                Route::post('store', 'WithdrawalMethodController@store')->name('store');
                Route::get('edit/{id}', 'WithdrawalMethodController@edit')->name('edit');
                Route::put('update', 'WithdrawalMethodController@update')->name('update');
                Route::delete('delete/{id}', 'WithdrawalMethodController@delete')->name('delete');
                Route::post('status-update', 'WithdrawalMethodController@status_update')->name('status-update');
                Route::post('default-status-update', 'WithdrawalMethodController@default_status_update')->name('default-status-update');
            });
        });
        
        Route::group(['prefix' => 'payment-transaction', 'as' => 'payment-transaction.','middleware'=>['module:payment_transaction_management']], function () {
                Route::get('adcb-index', 'PaymentTransactionsController@adcb_index')->name('adcb-index');
                Route::post('refund-callback', 'PaymentTransactionsController@adcb_refund_callback')->name('refund-callback');
                Route::post('adcb-index', 'PaymentTransactionsController@adcb_index')->name('adcb-index');
                Route::get('adcb-get-order-details/{order_id}', 'PaymentTransactionsController@get_order_details_callback')->name('adcb-get-order-details');
                Route::get('adcb-get-wallet-details/{order_id}', 'PaymentTransactionsController@get_order_details_callback_wallet')->name('adcb-get-wallet-details');
                Route::get('adcb-export-excel', 'PaymentTransactionsController@adcb_transactions_export')->name('adcb-export-excel');
                
                //wallet Transactions
                Route::get('adcb-wallet-index', 'PaymentTransactionsController@adcb_wallet_index')->name('adcb-wallet-index');
                Route::any('adcb-wallet-index', 'PaymentTransactionsController@adcb_wallet_index')->name('adcb-wallet-index');
                Route::get('adcb-wallet-export-excel', 'PaymentTransactionsController@adcb_wallet_transactions_export')->name('adcb-wallet-export-excel');
        });
        
        
        Route::group(['prefix' => 'product', 'as' => 'product.','middleware'=>['module:product_management']], function () {
            Route::get('add-new', 'ProductController@add_new')->name('add-new');
            Route::post('store', 'ProductController@store')->name('store');
            Route::get('remove-image', 'ProductController@remove_image')->name('remove-image');
            Route::post('status-update', 'ProductController@status_update')->name('status-update');
            Route::get('list/{type}', 'ProductController@list')->name('list');
            Route::get('export-excel/{type}', 'ProductController@export_excel')->name('export-excel');
            Route::get('stock-limit-list/{type}', 'ProductController@stock_limit_list')->name('stock-limit-list');
            Route::get('get-variations', 'ProductController@get_variations')->name('get-variations');
            Route::post('update-quantity', 'ProductController@update_quantity')->name('update-quantity');
            Route::get('edit/{id}', 'ProductController@edit')->name('edit');
            Route::post('update/{id}', 'ProductController@update')->name('update');
            Route::post('featured-status', 'ProductController@featured_status')->name('featured-status');
            Route::get('approve-status', 'ProductController@approve_status')->name('approve-status');
            Route::post('deny', 'ProductController@deny')->name('deny');
            Route::post('sku-combination', 'ProductController@sku_combination')->name('sku-combination');
            Route::get('get-categories', 'ProductController@get_categories')->name('get-categories');
            Route::delete('delete/{id}', 'ProductController@delete')->name('delete');
            Route::get('updated-product-list','ProductController@updated_product_list')->name('updated-product-list');
            Route::post('updated-shipping','ProductController@updated_shipping')->name('updated-shipping');
            Route::post('refund-status', 'ProductController@refund_status')->name('refund-status');
            Route::post('replacement-status', 'ProductController@replacement_status')->name('replacement-status');

            Route::get('view/{id}', 'ProductController@view')->name('view');
            Route::get('bulk-import', 'ProductController@bulk_import_index')->name('bulk-import');
            Route::post('bulk-import', 'ProductController@bulk_import_data');
            Route::get('bulk-export', 'ProductController@bulk_export_data')->name('bulk-export');
            Route::get('barcode/{id}', 'ProductController@barcode')->name('barcode');
            Route::get('barcode/generate', 'ProductController@barcode_generate')->name('barcode.generate');
            
            //attribute price change
            Route::get('attributes-price-change', 'ProductController@attributes_price_change_index')->name('attributes-price-change');
            Route::post('attributes-price-change', 'ProductController@attributes_price_change_upload');
            Route::get('attributes-price-change-export-excel/{type}', 'ProductController@attributes_price_change_export_excel')->name('attributes-price-change-export-excel');
            Route::get('attributes-price-preview/{import_id}', 'ProductController@attributes_price_preview')->name('attribute-price-upload');
            Route::post('attributes-price-apply/{import_id}', 'ProductController@attributes_price_apply')->name('attribute-price-apply');
            
            //sale price change
            Route::get('sale-price-change-upload', 'ProductController@sale_price_change_index')->name('sale-price-change-upload');
            Route::post('sale-price-change-upload', 'ProductController@sale_price_change_upload');
            Route::get('sale-price-change-export-excel/{type}', 'ProductController@sale_price_change_export_excel')->name('sale-price-change-export-excel');
            
            //name description change
            Route::get('name-description-change-upload', 'ProductController@name_description_change_index')->name('name-description-change-upload');
            Route::post('name-description-change-upload', 'ProductController@name_description_change_upload');
            Route::get('name-description-change-export-excel/{type}', 'ProductController@name_description_change_export_excel')->name('name-description-change-export-excel');
            Route::get('name-description-change-confirm-update', 'ProductController@name_description_change_confirm_update')->name('name-description-change-confirm-update');
            
            //bulk image upload
            Route::get('bulk-image-upload', 'ProductController@bulk_image_upload_index')->name('bulk-image-upload');
            Route::get('export-bulk-image-upload-excel/{type}', 'ProductController@bulk_image_upload')->name('export-bulk-image-upload-excel');
            Route::post('bulk-image-upload-import', 'ProductController@bulk_image_upload_import')->name('bulk-image-upload-import');
            
            Route::post('notify-me','ProductController@notify_me')->name('notify-me');
            Route::get('slug-update', 'ProductController@slug_update')->name('slug-update');
            
            //sale-price-change-upload-sample
            Route::get('sale-price-change-upload-sample', 'ProductController@sale_price_change_index_sample')->name('sale-price-change-upload-sample');
            Route::post('sale-price-change-upload-sample', 'ProductController@sale_price_change_upload_sample');
            Route::get('sale-price-change-export-excel-sample/{type}', 'ProductController@sale_price_change_export_excel_sample')->name('sale-price-change-export-excel-sample');
            
        });

        Route::group(['prefix' => 'transaction', 'as' => 'transaction.' ,'middleware'=>['module:report']], function () {
            Route::get('order-transaction-list', 'TransactionReportController@order_transaction_list')->name('order-transaction-list');
            Route::get('pdf-order-wise-transaction', 'TransactionReportController@pdf_order_wise_transaction')->name('pdf-order-wise-transaction');
            Route::get('order-transaction-export-excel', 'TransactionReportController@order_transaction_export_excel')->name('order-transaction-export-excel');
            Route::get('order-transaction-summary-pdf', 'TransactionReportController@order_transaction_summary_pdf')->name('order-transaction-summary-pdf');

            Route::get('expense-transaction-list', 'TransactionReportController@expense_transaction_list')->name('expense-transaction-list');
            Route::get('pdf-order-wise-expense-transaction', 'TransactionReportController@pdf_order_wise_expense_transaction')->name('pdf-order-wise-expense-transaction');
            Route::get('expense-transaction-export-excel', 'TransactionReportController@expense_transaction_export_excel')->name('expense-transaction-export-excel');
            Route::get('expense-transaction-summary-pdf', 'TransactionReportController@expense_transaction_summary_pdf')->name('expense-transaction-summary-pdf');

            Route::get('refund-transaction-list', 'RefundTransactionController@refund_transaction_list')->name('refund-transaction-list');
            Route::get('refund-transaction-export-excel', 'RefundTransactionController@refund_transaction_export_excel')->name('refund-transaction-export-excel');
            Route::get('refund-transaction-summary-pdf', 'RefundTransactionController@refund_transaction_summary_pdf')->name('refund-transaction-summary-pdf');
        });


        Route::group(['prefix' => 'business-settings', 'as' => 'business-settings.'], function () {
            Route::group(['middleware'=>['module:system_settings']],function (){
                Route::get('sms-module', 'SMSModuleController@sms_index')->name('sms-module');
                Route::post('sms-module-update/{sms_module}', 'SMSModuleController@sms_update')->name('sms-module-update');
            });

            Route::group(['middleware'=>['module:system_settings']],function (){
                Route::get('cookie-settings', 'BusinessSettingsController@cookie_settings')->name('cookie-settings');
                Route::post('cookie-settings-update', 'BusinessSettingsController@cookie_setting_update')->name('cookie-settings-update');

                Route::get('all-pages-banner', 'BusinessSettingsController@all_pages_banner')->name('all-pages-banner');
                Route::post('all-pages-banner-store', 'BusinessSettingsController@all_pages_banner_store')->name('all-pages-banner-store');
                Route::get('all-pages-banner-edit/{id}', 'BusinessSettingsController@all_pages_banner_edit')->name('all-pages-banner-edit');
                Route::post('all-pages-banner-update', 'BusinessSettingsController@all_pages_banner_update')->name('all-pages-banner-update');
                Route::post('all-pages-banner-status', 'BusinessSettingsController@all_pages_banner_status')->name('all-pages-banner-status');
                Route::post('all-pages-banner-delete', 'BusinessSettingsController@all_pages_banner_delete')->name('all-pages-banner-delete');

                Route::get('otp-setup', 'BusinessSettingsController@otp_setup')->name('otp-setup');
                Route::post('otp-setup-update', 'BusinessSettingsController@otp_setup_update')->name('otp-setup-update');
                
                Route::get('delivery-setup', 'BusinessSettingsController@delivery_index')->name('delivery-setup');
                Route::post('delivery-setup-update', 'BusinessSettingsController@delivery_setup_update')->name('delivery-setup-update');
            });

            Route::group(['prefix' => 'shipping-method', 'as' => 'shipping-method.','middleware'=>['module:system_settings']], function () {
                Route::get('by/admin', 'ShippingMethodController@index_admin')->name('by.admin');
                Route::post('add', 'ShippingMethodController@store')->name('add');
                Route::get('edit/{id}', 'ShippingMethodController@edit')->name('edit');
                Route::put('update/{id}', 'ShippingMethodController@update')->name('update');
                Route::post('delete', 'ShippingMethodController@delete')->name('delete');
                Route::post('status-update', 'ShippingMethodController@status_update')->name('status-update');
                Route::get('setting', 'ShippingMethodController@setting')->name('setting');
                Route::post('shipping-store','ShippingMethodController@shippingStore')->name('shipping-store');
            });
            
            
            Route::group(['prefix' => 'timeSlot', 'as' => 'timeSlot.', 'middleware' =>['module:system_settings']], function (){
                Route::get('/', 'TimeSlotController@add_new')->name('add-new');
                Route::post('store', 'TimeSlotController@store')->name('store');
                Route::get('update/{id}', 'TimeSlotController@edit')->name('update');
                Route::post('update/{id}', 'TimeSlotController@update');
                Route::get('status', 'TimeSlotController@status')->name('status');
                Route::delete('delete/{id}', 'TimeSlotController@delete')->name('delete');
                Route::post('time-slot-restriction-status-change', 'TimeSlotController@timeSlotRestrictionStatusChange')->name('time-slot-restriction-status-change');
            });
            
            Route::group(['prefix' => 'delivery-charge', 'as' => 'delivery-charge.', 'middleware' =>['module:system_settings']], function (){
                Route::post('store', 'DeliveryChargeController@store')->name('store');
                Route::post('update', 'DeliveryChargeController@update')->name('update');
                Route::get('status', 'DeliveryChargeController@status')->name('status');
                Route::delete('delete/{id}', 'DeliveryChargeController@delete')->name('delete');
            });
            
            Route::group(['prefix' => 'support-reason', 'as' => 'support-reason.', 'middleware' =>['module:system_settings']], function (){
                Route::get('/', 'SupportTicketController@sr_index')->name('add-new');
                Route::post('store', 'SupportTicketController@sr_store')->name('store');
                Route::get('edit/{id}', 'SupportTicketController@sr_edit')->name('edit');
                Route::post('update/{id}', 'SupportTicketController@sr_update')->name('update');
                Route::post('status', 'SupportTicketController@sr_status')->name('status');
                Route::post('delete', 'SupportTicketController@sr_delete')->name('delete');
                Route::post('status-change', 'SupportTicketController@sr_support_reason_status')->name('status-change');
                Route::get('export','SupportTicketController@sr_export_excel')->name('export');
            });
            
            Route::group(['prefix' => 'replacement-reasons', 'as' => 'replacement-reasons.', 'middleware' =>['module:system_settings']], function (){
                Route::get('/', 'ReplacementReasonController@add_new')->name('add-new');
                Route::post('store', 'ReplacementReasonController@store')->name('store');
                Route::get('update/{id}', 'ReplacementReasonController@edit')->name('update');
                Route::post('update/{id}', 'ReplacementReasonController@update');
                Route::post('status', 'ReplacementReasonController@status')->name('status');
                Route::delete('delete/{id}', 'ReplacementReasonController@delete')->name('delete');
                Route::post('replacement-reasons-status-change', 'ReplacementReasonController@RelacementOrExchangeReasonsStatusChange')
                        ->name('replacement-reasons-status-change');
            });
            
            Route::group(['prefix' => 'express-delivery', 'as' => 'express-delivery.'], function () {
                Route::get('/', 'ExpressDeliveryController@index')->name('index');
                Route::post('update', 'ExpressDeliveryController@update')->name('update');
            });

            Route::group(['prefix' => 'free-shipping-min-order-amount', 'as' => 'free-shipping-min-order-amount.'], function () {
                Route::get('/', 'FreeShippingMinOrderAmountController@index')->name('index');
                Route::post('update', 'FreeShippingMinOrderAmountController@update')->name('update');
            });

            Route::group(['prefix' => 'platform-fee', 'as' => 'platform-fee.'], function () {
                Route::get('/', 'PlatformFeeSettingsController@index')->name('index');
                Route::post('update', 'PlatformFeeSettingsController@update')->name('update');
            });
            
            Route::group(['prefix' => 'branchwise-business-setup', 'as' => 'branchwise-business-setup.'], function () {
                Route::get('/', 'BranchWiseBusinessSetupController@index')->name('index');
                Route::post('store', 'BranchWiseBusinessSetupController@store')->name('store');
                Route::post('edit-branch-settings', 'BranchWiseBusinessSetupController@getBranchSettings')->name('edit-branch-settings');
            });
            
            
            Route::group(['prefix' => 'delivery-cancellation-reasons', 'as' => 'delivery-cancellation-reasons.', 'middleware' =>['module:system_settings']], function (){
                Route::get('/', 'CancellationReasonsController@add_new')->name('add-new');
                Route::post('store', 'CancellationReasonsController@store')->name('store');
                Route::get('update/{id}', 'CancellationReasonsController@edit')->name('update');
                Route::post('update/{id}', 'CancellationReasonsController@update');
                Route::get('status', 'CancellationReasonsController@status')->name('status');
                Route::delete('delete/{id}', 'CancellationReasonsController@delete')->name('delete');
                Route::post('delivery-cancellation-reasons-status-change', 'CancellationReasonsController@cacellationReasonsStatusChange')->name('delivery-cancellation-reasons-status-change');
            });
            
            Route::group(['prefix' => 'branch-wise-role-setup', 'as' => 'branch-wise-role-setup.', 'middleware' =>['module:system_settings']], function (){
                Route::get('/', 'BranchWiseRoleSetupController@add_new')->name('add-new');
                Route::post('store', 'BranchWiseRoleSetupController@store')->name('store');
                Route::get('update/{id}', 'BranchWiseRoleSetupController@edit')->name('update');
                Route::post('update/{id}', 'BranchWiseRoleSetupController@update');
                Route::get('status', 'BranchWiseRoleSetupController@status')->name('status');
                Route::get('delete/{id}', 'BranchWiseRoleSetupController@delete')->name('delete');
            });

            Route::group(['prefix' => 'shipping-type', 'as' => 'shipping-type.','middleware'=>['module:system_settings']], function () {
                Route::post('store', 'ShippingTypeController@store')->name('store');
            });

            Route::group(['prefix' => 'category-shipping-cost', 'as' => 'category-shipping-cost.','middleware'=>['module:system_settings']], function () {
                Route::post('store', 'CategoryShippingCostController@store')->name('store');
            });

            Route::group(['prefix' => 'language', 'as' => 'language.','middleware'=>['module:system_settings']], function () {
                Route::get('', 'LanguageController@index')->name('index');
                Route::post('add-new', 'LanguageController@store')->name('add-new');
                Route::get('update-status', 'LanguageController@update_status')->name('update-status');
                Route::get('update-default-status', 'LanguageController@update_default_status')->name('update-default-status');
                Route::post('update', 'LanguageController@update')->name('update');
                Route::get('translate/{lang}', 'LanguageController@translate')->name('translate');
                Route::post('translate-submit/{lang}', 'LanguageController@translate_submit')->name('translate-submit');
                Route::post('remove-key/{lang}', 'LanguageController@translate_key_remove')->name('remove-key');
                Route::get('delete/{lang}', 'LanguageController@delete')->name('delete');
                Route::any('auto-translate/{lang}', 'LanguageController@auto_translate')->name('auto-translate');
            });

            Route::group(['prefix' => 'mail', 'as' => 'mail.','middleware'=>['module:system_settings']], function () {
                Route::get('/', 'MailController@index')->name('index');
                Route::post('update', 'MailController@update')->name('update');
                Route::post('update-sendgrid', 'MailController@update_sendgrid')->name('update-sendgrid');
                Route::post('send', 'MailController@send')->name('send');
            });

            Route::group(['prefix' => 'web-config', 'as' => 'web-config.','middleware'=>['module:system_settings']], function () {
                Route::get('/', 'BusinessSettingsController@companyInfo')->name('index')->middleware('actch');
                Route::post('update-colors', 'BusinessSettingsController@update_colors')->name('update-colors');
                Route::post('update-language', 'BusinessSettingsController@update_language')->name('update-language');
                Route::post('update-company', 'BusinessSettingsController@updateCompany')->name('company-update');
                Route::post('update-company-email', 'BusinessSettingsController@updateCompanyEmail')->name('company-email-update');
                Route::post('update-company-phone', 'BusinessSettingsController@updateCompanyPhone')->name('company-phone-update');
                Route::post('upload-web-logo', 'BusinessSettingsController@uploadWebLogo')->name('company-web-logo-upload');
                Route::post('upload-mobile-logo', 'BusinessSettingsController@uploadMobileLogo')->name('company-mobile-logo-upload');
                Route::post('upload-footer-log', 'BusinessSettingsController@uploadFooterLog')->name('company-footer-logo-upload');
                Route::post('upload-fav-icon', 'BusinessSettingsController@uploadFavIcon')->name('company-fav-icon');
                Route::post('update-company-copyRight-text', 'BusinessSettingsController@updateCompanyCopyRight')->name('company-copy-right-update');
                Route::post('app-store/{name}', 'BusinessSettingsController@update')->name('app-store-update');
                Route::get('currency-symbol-position/{side}', 'BusinessSettingsController@currency_symbol_position')->name('currency-symbol-position');
                Route::post('shop-banner', 'BusinessSettingsController@shop_banner')->name('shop-banner');
                Route::get('app-settings', 'BusinessSettingsController@app_settings')->name('app-settings');

                Route::get('db-index', 'DatabaseSettingController@db_index')->name('db-index');
                Route::post('db-clean', 'DatabaseSettingController@clean_db')->name('clean-db');

                Route::get('environment-setup', 'EnvironmentSettingsController@environment_index')->name('environment-setup');
                Route::post('update-environment', 'EnvironmentSettingsController@environment_setup')->name('update-environment');

                //sitemap generate
                Route::get('mysitemap','SiteMapController@index')->name('mysitemap');
                Route::get('mysitemap-download','SiteMapController@download')->name('mysitemap-download');

                Route::group(['prefix' => 'theme', 'as' => 'theme.'], function () {
                    Route::get('setup', 'ThemeController@theme_index')->name('setup');
                    Route::post('setup', 'ThemeController@theme_setup');
                    Route::post('install', 'ThemeController@theme_install')->name('install');
                    Route::post('publish', 'ThemeController@publish')->name('publish');
                    Route::post('activation', 'ThemeController@activation')->name('activation');
                    Route::post('delete', 'ThemeController@delete_theme')->name('delete');
                });

            });

            Route::group(['prefix' => 'order-settings', 'as' => 'order-settings.','middleware'=>['module:system_settings']], function () {
                Route::get('index', 'OrderSettingsController@order_settings')->name('index');
                Route::post('update-order-settings','OrderSettingsController@update_order_settings')->name('update-order-settings');
            });

            Route::group(['prefix' => 'seller-settings', 'as' => 'seller-settings.','middleware'=>['module:system_settings']], function () {
                Route::get('/', 'BusinessSettingsController@seller_settings')->name('index')->middleware('actch');
                Route::post('update-seller-settings', 'BusinessSettingsController@sales_commission')->name('update-seller-settings');
                Route::post('update-seller-registration', 'BusinessSettingsController@seller_registration')->name('update-seller-registration');
                Route::post('seller-pos-settings', 'BusinessSettingsController@seller_pos_settings')->name('seller-pos-settings');
                Route::get('business-mode-settings/{mode}', 'BusinessSettingsController@business_mode_settings')->name('business-mode-settings');
                Route::post('product-approval', 'BusinessSettingsController@product_approval')->name('product-approval');
            });

            Route::group(['prefix' => 'payment-method', 'as' => 'payment-method.','middleware'=>['module:system_settings']], function () {
                Route::get('/', 'PaymentMethodController@index')->name('index')->middleware('actch');
                Route::post('{name}', 'PaymentMethodController@update')->name('update');
            });

            Route::group(['middleware'=>['module:system_settings']],function(){
                Route::get('general-settings', 'BusinessSettingsController@index')->name('general-settings')->middleware('actch');
                Route::get('update-language', 'BusinessSettingsController@update_language')->name('update-language');
                Route::get('about-us', 'BusinessSettingsController@about_us')->name('about-us');
                Route::post('about-us', 'BusinessSettingsController@about_usUpdate')->name('about-update');
                Route::post('update-info','BusinessSettingsController@updateInfo')->name('update-info');
                //Social Icon
                Route::get('social-media', 'BusinessSettingsController@social_media')->name('social-media');
                Route::get('fetch', 'BusinessSettingsController@fetch')->name('fetch');
                Route::post('social-media-store', 'BusinessSettingsController@social_media_store')->name('social-media-store');
                Route::post('social-media-edit', 'BusinessSettingsController@social_media_edit')->name('social-media-edit');
                Route::post('social-media-update', 'BusinessSettingsController@social_media_update')->name('social-media-update');
                Route::post('social-media-delete', 'BusinessSettingsController@social_media_delete')->name('social-media-delete');
                Route::post('social-media-status-update', 'BusinessSettingsController@social_media_status_update')->name('social-media-status-update');

                Route::get('page/{page}', 'BusinessSettingsController@page')->name('page');
                Route::post('page/{page}', 'BusinessSettingsController@page_update')->name('page-update');

                Route::get('terms-condition', 'BusinessSettingsController@terms_condition')->name('terms-condition');
                Route::post('terms-condition', 'BusinessSettingsController@updateTermsCondition')->name('update-terms');
                Route::get('privacy-policy', 'BusinessSettingsController@privacy_policy')->name('privacy-policy');
                Route::post('privacy-policy', 'BusinessSettingsController@privacy_policy_update')->name('privacy-policy');

                Route::get('fcm-index', 'BusinessSettingsController@fcm_index')->name('fcm-index');
                Route::post('update-fcm', 'BusinessSettingsController@update_fcm')->name('update-fcm');

                //captcha
                Route::get('captcha', 'BusinessSettingsController@recaptcha_index')->name('captcha');
                Route::post('recaptcha-update', 'BusinessSettingsController@recaptcha_update')->name('recaptcha_update');
                //google map api
                Route::get('map-api', 'BusinessSettingsController@map_api')->name('map-api');
                Route::post('map-api-update', 'BusinessSettingsController@map_api_update')->name('map-api-update');

                Route::post('update-fcm-messages', 'BusinessSettingsController@update_fcm_messages')->name('update-fcm-messages');


                //analytics
                Route::get('analytics-index', 'BusinessSettingsController@analytics_index')->name('analytics-index');
                Route::post('analytics-update', 'BusinessSettingsController@analytics_update')->name('analytics-update');
                Route::post('analytics-update-google-tag', 'BusinessSettingsController@google_tag_analytics_update')->name('analytics-update-google-tag');

                // Features Section
                Route::get('features-section', 'BusinessSettingsController@features_section')->name('features-section');
                Route::post('features-section/submit', 'BusinessSettingsController@features_section_submit')->name('features-section.submit');
                Route::post('features-section/icon-remove', 'BusinessSettingsController@features_section_icon_remove')->name('features-section.icon-remove');

            });

            Route::group(['prefix' => 'delivery-restriction', 'as' => 'delivery-restriction.', 'middleware' =>['module:system_settings']], function (){
                Route::get('/', 'DeliveryRestrictionController@index')->name('index');
                Route::post('add-delivery-country', 'DeliveryRestrictionController@addDeliveryCountry')->name('add-delivery-country');
                Route::delete('delivery-country-delete', 'DeliveryRestrictionController@deliveryCountryDelete')->name('delivery-country-delete');
                Route::post('country-restriction-status-change', 'BusinessSettingsController@countryRestrictionStatusChange')->name('country-restriction-status-change');

                Route::post('add-zip-code', 'DeliveryRestrictionController@addZipCode')->name('add-zip-code');
                Route::delete('zip-code-delete', 'DeliveryRestrictionController@zipCodeDelete')->name('zip-code-delete');
                Route::post('zipcode-restriction-status-change', 'BusinessSettingsController@zipcodeRestrictionStatusChange')->name('zipcode-restriction-status-change');
            });

        });

        Route::group(['prefix' => 'system-settings', 'as' => 'system-settings.'], function () {
            Route::get('software-update','SoftwareUpdateController@index')->name('software-update');
            Route::post('software-update','SoftwareUpdateController@upload_and_update');

            /*Route::group(['prefix' => 'maintenance-mode', 'as' => 'maintenance-mode.'], function () {
                Route::get('activate','SoftwareUpdateController@activate_maintenance_mode')->name('activate');
            });*/
        });

        //order management
        Route::group(['prefix' => 'orders', 'as' => 'orders.','middleware'=>['module:order_management']], function () {
            Route::get('list/{status}', 'OrderController@list')->name('list');
            Route::get('details/{id}', 'OrderController@details')->name('details');
            Route::post('status', 'OrderController@status')->name('status');
            Route::post('amount-date-update', 'OrderController@amount_date_update')->name('amount-date-update');
            Route::post('payment-status', 'OrderController@payment_status')->name('payment-status');
            Route::post('productStatus', 'OrderController@productStatus')->name('productStatus');
            Route::get('generate-invoice/{id}', 'OrderController@generate_invoice')->name('generate-invoice')->withoutMiddleware(['module:order_management']);
            Route::get('inhouse-order-filter', 'OrderController@inhouse_order_filter')->name('inhouse-order-filter');
            Route::post('digital-file-upload-after-sell', 'OrderController@digital_file_upload_after_sell')->name('digital-file-upload-after-sell');

            Route::post('update-deliver-info','OrderController@update_deliver_info')->name('update-deliver-info');
            Route::post('add-delivery-man/{order_id}/{d_man_id}', 'OrderController@add_delivery_man')->name('add-delivery-man');
            Route::post('add-picker-man/{order_id}/{d_man_id}', 'OrderController@add_picker_man')->name('add-picker-man');

            Route::get('export-order-data/{status}', 'OrderController@bulk_export_data')->name('order-bulk-export');
            
            Route::post('cancel-reason', 'OrderController@order_cancel_reason')->name('cancel-reason');
            Route::post('reject-reason', 'OrderController@order_rejection_reason')->name('reject-reason');
            
            Route::get('generate-pick-list-invoice', 'OrderController@generate_pick_list_invoice')->name('generate-pick-list-invoice')->withoutMiddleware(['module:order_management']);
            Route::get('refund-invoice/{id}', 'OrderController@refund_generate_invoice')->name('refund-invoice')->withoutMiddleware(['module:order_management']);
            Route::get('branch-change', 'OrderController@change_dashboard')->name('branch-change');
            
            Route::post('verify-otp', 'OrderController@verifyOtp')->name('verify-otp');
            Route::post('resend-otp', 'OrderController@resendOtp')->name('resend-otp');
            
            Route::post('delete', 'OrderController@delete')->name('delete');
            Route::get('edit', 'OrderController@edit')->name('edit');
            Route::post('update', 'OrderController@update')->name('update');
            
            
            Route::post('selected-orders-delivery', 'OrderController@selected_orders_delivery')->name('selected-orders-delivery');
            Route::post('selected-orders', 'OrderController@selected_orders')->name('selected-orders');
            
            // Route::get('kot-print-generate-invoice/{id}', 'OrderController@generate_kot_print')->name('kot-print-generate-invoice')->withoutMiddleware(['module:order_management']);
            
            Route::get('kot-print-details', 'OrderController@kot_print_details')->name('kot-print-details')->withoutMiddleware(['module:order_management']);
            Route::get('update-kot-status', 'OrderController@update_Kot_status')->name('update-kot-status')->withoutMiddleware(['module:order_management']);
            Route::get('print-bill-invoice', 'OrderController@bill_invoice')->name('print-bill-invoice')->withoutMiddleware(['module:order_management']);
            Route::post('{id}/print-data', 'OrderController@generate_kot_print_data')
                ->name('print-data') // final name: orders.print-data
        ->withoutMiddleware(['module:order_management']);
            Route::post('kot-print-generate-invoice/{id}', 'OrderController@generate_kot_print')->name('kot-print-generate-invoice')->withoutMiddleware(['module:order_management']);
            Route::get('qr-scan', 'OrderController@scanPage')->name('qr.scan');
            
            Route::post('order-transfer', 'OrderController@updateBranchTransfer')->name('order-transfer')->withoutMiddleware(['module:order_management']);
        });

        //pos management
        Route::group(['prefix' => 'pos', 'as' => 'pos.','middleware'=>['module:pos_management']], function () {
            Route::get('/', 'POSController@index')->name('index');
            Route::get('quick-view', 'POSController@quick_view')->name('quick-view');
            Route::post('variant_price', 'POSController@variant_price')->name('variant_price');
            Route::post('add-to-cart', 'POSController@addToCart')->name('add-to-cart');
            Route::post('remove-from-cart', 'POSController@removeFromCart')->name('remove-from-cart');
            Route::post('cart-items', 'POSController@cart_items')->name('cart_items');
            Route::post('update-quantity', 'POSController@updateQuantity')->name('updateQuantity');
            Route::post('empty-cart', 'POSController@emptyCart')->name('emptyCart');
            Route::post('tax', 'POSController@update_tax')->name('tax');
            Route::post('discount', 'POSController@update_discount')->name('discount');
            Route::get('customers', 'POSController@get_customers')->name('customers');
            Route::post('order', 'POSController@place_order')->name('order');
            Route::get('orders', 'POSController@order_list')->name('orders');
            Route::get('order-details/{id}', 'POSController@order_details')->name('order-details');
            Route::post('digital-file-upload-after-sell', 'POSController@digital_file_upload_after_sell')->name('digital-file-upload-after-sell');
            Route::get('invoice/{id}', 'POSController@generate_invoice');
            Route::any('store-keys', 'POSController@store_keys')->name('store-keys');
            Route::get('search-products','POSController@search_product')->name('search-products');
            Route::get('order-bulk-export','POSController@bulk_export_data')->name('order-bulk-export');


            Route::post('coupon-discount', 'POSController@coupon_discount')->name('coupon-discount');
            Route::get('change-cart','POSController@change_cart')->name('change-cart');
            Route::get('new-cart-id','POSController@new_cart_id')->name('new-cart-id');
            Route::post('remove-discount','POSController@remove_discount')->name('remove-discount');
            Route::get('clear-cart-ids','POSController@clear_cart_ids')->name('clear-cart-ids');
            Route::get('get-cart-ids','POSController@get_cart_ids')->name('get-cart-ids');

            Route::post('customer-store', 'POSController@customer_store')->name('customer-store');
        });

        Route::group(['prefix' => 'helpTopic', 'as' => 'helpTopic.','middleware'=>['module:system_settings']], function () {
            Route::get('list', 'HelpTopicController@list')->name('list');
            Route::post('add-new', 'HelpTopicController@store')->name('add-new');
            Route::get('status/{id}', 'HelpTopicController@status');
            Route::get('edit/{id}', 'HelpTopicController@edit');
            Route::post('update/{id}', 'HelpTopicController@update');
            Route::post('delete', 'HelpTopicController@destroy')->name('delete');
        });

        Route::group(['prefix' => 'contact', 'as' => 'contact.','middleware'=>['module:support_section']], function () {
            Route::post('contact-store', 'ContactController@store')->name('store');
            Route::get('list', 'ContactController@list')->name('list');
            Route::post('delete', 'ContactController@destroy')->name('delete');
            Route::get('view/{id}', 'ContactController@view')->name('view');
            Route::post('update/{id}', 'ContactController@update')->name('update');
            Route::post('send-mail/{id}', 'ContactController@send_mail')->name('send-mail');
        });

        Route::group(['prefix' => 'delivery-man', 'as' => 'delivery-man.', 'middleware'=>['module:user_section']], function () {
            Route::get('add', 'DeliveryManController@index')->name('add');
            Route::post('store', 'DeliveryManController@store')->name('store');
            Route::get('list', 'DeliveryManController@list')->name('list');
            Route::get('review-list/{id}', 'DeliveryManController@review_list')->name('review-list');
            Route::get('preview/{id}', 'DeliveryManController@preview')->name('preview');
            Route::get('edit/{id}', 'DeliveryManController@edit')->name('edit');
            Route::post('update/{id}', 'DeliveryManController@update')->name('update');
            Route::delete('delete/{id}', 'DeliveryManController@delete')->name('delete');
            Route::post('search', 'DeliveryManController@search')->name('search');
            Route::post('status-update', 'DeliveryManController@status')->name('status-update');
            Route::get('earning-statement-overview/{id}', 'DeliveryManController@earning_statement_overview')->name('earning-statement-overview');
            Route::get('collect-cash/{id}', 'DeliveryManCashCollectController@collect_cash')->name('collect-cash');
            Route::post('cash-receive/{id}', 'DeliveryManCashCollectController@cash_receive')->name('cash-receive');
            Route::get('order-history-log/{id}', 'DeliveryManController@order_history_log')->name('order-history-log');
            Route::get('order-wise-earning/{id}', 'DeliveryManController@order_wise_earning')->name('order-wise-earning');
            Route::get('ajax-order-status-history/{order}', 'DeliveryManController@ajax_order_status_history')->name('ajax-order-status-history');

            Route::get('withdraw-list', 'DeliverymanWithdrawController@withdraw')->name('withdraw-list');
            Route::get('withdraw-list-export', 'DeliverymanWithdrawController@export')->name('withdraw-list-export');
            Route::post('status-filter', 'DeliverymanWithdrawController@status_filter')->name('status-filter');
            Route::get('withdraw-view/{withdraw_id}', 'DeliverymanWithdrawController@withdraw_view')->name('withdraw-view');
            Route::post('withdraw-status/{id}', 'DeliverymanWithdrawController@withdraw_status')->name('withdraw_status');

            Route::get('chat', 'ChattingController@chat')->name('chat');
            Route::get('ajax-message-by-delivery-man', 'ChattingController@ajax_message_by_delivery_man')->name('ajax-message-by-delivery-man');
            Route::post('admin-message-store', 'ChattingController@ajax_admin_message_store')->name('ajax-admin-message-store');

            Route::group(['prefix' => 'emergency-contact', 'as' => 'emergency-contact.'], function (){
                Route::get('/', 'EmergencyContactController@emergency_contact')->name('index');
                Route::post('add', 'EmergencyContactController@add')->name('add');
                Route::post('ajax-status-change', 'EmergencyContactController@ajax_status_change')->name('ajax-status-change');
                Route::delete('destroy', 'EmergencyContactController@destroy')->name('destroy');
            });

            Route::get('rating/{id}', 'DeliveryManController@rating')->name('rating');
        });
        
        
        Route::group(['prefix' => 'picker-man', 'as' => 'picker-man.', 'middleware'=>['module:user_section']], function () {
            Route::get('add', 'PickerManController@index')->name('add');
            Route::get('list', 'PickerManController@list')->name('list');
            Route::post('store', 'PickerManController@store')->name('store');
            Route::get('edit/{id}', 'PickerManController@edit')->name('edit');
            Route::post('update/{id}', 'PickerManController@update')->name('update');
            Route::delete('delete/{id}', 'PickerManController@delete')->name('delete');
            Route::post('status-update', 'PickerManController@status')->name('status-update');
        });
        
        Route::group(['prefix' => 'area-creation', 'as' => 'area-creation.', 'middleware'=>['module:user_section']], function () {
            Route::get('add', 'AreaCreationController@index')->name('add');
            Route::get('list', 'AreaCreationController@list')->name('list');
            Route::post('store', 'AreaCreationController@store')->name('store');
            Route::get('edit/{id}', 'AreaCreationController@edit')->name('edit');
            Route::post('update/{id}', 'AreaCreationController@update')->name('update');
            Route::delete('delete/{id}', 'AreaCreationController@delete')->name('delete');
            Route::post('status-update', 'AreaCreationController@status')->name('status-update');
        });

        Route::group(['prefix' => 'file-manager', 'as' => 'file-manager.','middleware'=>['module:system_settings']], function () {
            Route::get('/download/{file_name}', 'FileManagerController@download')->name('download');
            Route::get('/index/{folder_path?}', 'FileManagerController@index')->name('index');
            Route::post('/image-upload', 'FileManagerController@upload')->name('image-upload');
            Route::delete('/delete/{file_path}', 'FileManagerController@destroy')->name('destroy');
        });
        
         Route::group(['prefix' => 'refer-earn', 'as' => 'refer-earn.','middleware' => ['module:promotion_management']], function () {
            Route::get('index', 'ReferEarnController@index')->name('index');
            Route::get('add', 'ReferEarnController@add')->name('add');
            Route::post('store','ReferEarnController@store')->name('store');
        });
        
    });
    

    //for test

    /*Route::get('login', 'testController@login')->name('login');*/
});
