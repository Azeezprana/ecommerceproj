<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PhonePeController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
 */

Route::group(['namespace' => 'api\v1', 'prefix' => 'v1', 'middleware' => ['api_lang']], function () {
    
    Route::get('customer/villages/list','CustomerController@get_villages_list');
    Route::get('customer/areas/list','CustomerController@get_areas_list');
    Route::post('customer/validate-area-coverage','CustomerController@validateAreaCoverage');
    // Route::get('customer/userinfo','CustomerController@prompt_user_info');
    Route::get('customer/generatewhatsappotp','CustomerController@sendOtp');
    Route::get('customer/verifywhatsappotp','CustomerController@validateOtp');
    
    Route::group(['prefix' => 'auth', 'namespace' => 'auth'], function () {
        Route::post('register', 'PassportAuthController@register');
        Route::get('membershipregister', 'PassportAuthController@membership_register');
        Route::post('welcome-whatsapp', 'PassportAuthController@welcome_whatsapp');
        Route::post('login', 'PassportAuthController@login');

        Route::post('check-phone', 'PhoneVerificationController@check_phone');
        Route::post('resend-otp-check-phone', 'PhoneVerificationController@resend_otp_check_phone');
        Route::post('verify-phone', 'PhoneVerificationController@verify_phone');

        Route::post('check-email', 'EmailVerificationController@check_email');
        Route::post('resend-otp-check-email', 'EmailVerificationController@resend_otp_check_email');
        Route::post('verify-email', 'EmailVerificationController@verify_email');

        Route::post('forgot-password', 'ForgotPassword@reset_password_request');
        Route::post('verify-otp', 'ForgotPassword@otp_verification_submit');
        Route::put('reset-password', 'ForgotPassword@reset_password_submit');

        Route::any('social-login', 'SocialAuthController@social_login');
        Route::post('update-phone', 'SocialAuthController@update_phone');
        
        Route::post('check-login-phone', 'PhoneVerificationController@check_login_phone');
        Route::post('check-login-email', 'EmailVerificationController@check_login_email');
        Route::put('set-password', 'ForgotPassword@set_password_submit');
        Route::post('login-new', 'PassportAuthController@login_new');
        
    });
    
    Route::get('get-referral-list','CustomerController@get_active_referral_offers');
    Route::get('get-users-list','CustomerController@users_list');
    Route::get('get-all-referral-data-list/{id}','CustomerController@get_refferal_list');

    Route::group(['prefix' => 'config'], function () {
        Route::get('/', 'ConfigController@configuration');
        Route::get('order-value-promo', 'CustomerController@get_order_value_promos');
        Route::get('areas', 'ConfigController@getUaeAreas');
        Route::get('cities', 'ConfigController@getUaeCities');
        Route::get('cities', 'ConfigController@getUaeCities');
        Route::get('refund-replacement-config', 'ConfigController@get_refund_replacement_configurations');
    });
    
    Route::group(['prefix' => 'phonepe','middleware'=>'auth:api'], function () {
        Route::post('create', [PhonePeController::class, 'createPayment']);
        Route::post('order-status-check', [PhonePeController::class, 'phone_pay_success']);
    });

    Route::group(['prefix' => 'shipping-method','middleware'=>'auth:api'], function () {
        Route::get('detail/{id}', 'ShippingMethodController@get_shipping_method_info');
        Route::get('by-seller/{id}/{seller_is}', 'ShippingMethodController@shipping_methods_by_seller');
        Route::post('choose-for-order', 'ShippingMethodController@choose_for_order');
        Route::get('chosen', 'ShippingMethodController@chosen_shipping_methods');
        Route::post('wallet-amount-order', 'ShippingMethodController@set_cart_wallet_amount');

        Route::get('check-shipping-type','ShippingMethodController@check_shipping_type');
        Route::post('cart-shipping-creation','ShippingMethodController@cart_shipping_creation');
        Route::get('express-delivery-chosen','ShippingMethodController@express_delivery');
    });

    Route::group(['prefix' => 'cart','middleware'=>'auth:api'], function () {
        Route::get('/', 'CartController@cart');
        Route::post('add', 'CartController@add_to_cart');
        Route::put('update', 'CartController@update_cart');
        Route::delete('remove', 'CartController@remove_from_cart');
        Route::delete('remove-all','CartController@remove_all_from_cart');
        Route::post('remove-free-product', 'CartController@delete_free_product');
        Route::post('notify-me', 'CartController@notify_me');
        Route::post('removecartdata', 'CartController@remove_cart_data');
        Route::get('loyality-status', 'CartController@applyRedemption');

    });

    Route::get('faq', 'GeneralController@faq');

    Route::group(['prefix' => 'products'], function () {
        Route::get('latest', 'ProductController@get_latest_products');
        Route::get('featured', 'ProductController@get_featured_products');
        Route::get('top-rated', 'ProductController@get_top_rated_products');
        Route::any('search', 'ProductController@get_searched_products');
        Route::get('details/{slug}/{user_id}', 'ProductController@get_product');
        Route::get('related-products/{product_id}/{branch_id}/{user_id}', 'ProductController@get_related_products');
        Route::get('reviews/{product_id}', 'ProductController@get_product_reviews');
        Route::get('rating/{product_id}', 'ProductController@get_product_rating');
        Route::get('counter/{product_id}', 'ProductController@counter');
        Route::get('shipping-methods', 'ProductController@get_shipping_methods');
        Route::get('social-share-link/{product_id}', 'ProductController@social_share_link');
        Route::post('reviews/submit', 'ProductController@submit_product_review')->middleware('auth:api');
        Route::post('reviews/afterorder', 'ProductController@submit_product_review_two');
        Route::get('best-sellings', 'ProductController@get_best_sellings');
        Route::get('home-categoriest/{branchId}/{user_id}', 'ProductController@get_home_categories');
        ROute::get('discounted-product', 'ProductController@get_discounted_product');
        Route::get('recent-order', 'ProductController@get_recent_order_products');
        // Route::get('re-order','OrderController@reorder_order_details');
    });
    
      Route::get('refund-generate-invoice/{id}', 'OrderController@refund_generate_invoice');
    
    Route::group(['prefix' => 'timeSlot'], function () {
        // Route::get('/', 'TimeSlotController@getTime_slot'); 
        Route::get('time/{branch_id}', 'TimeSlotController@getTime_slot');
        Route::get('get-type-based-time-slots', 'TimeSlotController@get_type_based_time_slots');
        Route::get('delivery-charges', 'TimeSlotController@getDelivery_charges');
        Route::get('getTime_slot_index', 'TimeSlotController@getTime_slot_index');
        Route::get('get-slots-by-configuration', 'TimeSlotController@get_slots_by_configuration');
    });

    Route::group(['prefix' => 'notifications'], function () {
        Route::get('/', 'NotificationController@get_notifications');
    });

    Route::group(['prefix' => 'brands'], function () {
       Route::get('/', 'BrandController@get_brands');
       Route::get('products/{brand_id}/{branch_id}/{user_id}', 'BrandController@get_products');
    });

    Route::group(['prefix' => 'attributes'], function () {
        Route::get('/', 'AttributeController@get_attributes');
    });

    Route::group(['prefix' => 'flash-deals'], function () {
        Route::get('/', 'FlashDealController@get_flash_deal');
        Route::get('products/{deal_id}/{user_id}/{branchId}', 'FlashDealController@get_products');
    });
    
    Route::group(['prefix' => 'happy-hours'], function () {
        Route::get('/', 'HappyHoursDealController@get_happy_hours');
        Route::get('products/{productID}', 'HappyHoursDealController@get_products');
    });

    Route::group(['prefix' => 'deals'], function () {
        Route::get('featured', 'DealController@get_featured_deal');
    });

    Route::group(['prefix' => 'dealsoftheday'], function () {
        Route::get('deal-of-the-day/{branch_id}/{user_id}', 'DealOfTheDayController@get_deal_of_the_day_product');
    });

    Route::group(['prefix' => 'categories'], function () {
        Route::get('/', 'CategoryController@get_categories');
        Route::get('products/{category_id}/{branch_id}/{user_id}', 'CategoryController@get_products');
    });
    
    Route::group(['prefix' => 'checkout'], function () {
        Route::get('checkout', 'CheckoutController@checkout_api');
    });
    
    Route::group(['prefix' => 'customer', 'middleware' => 'auth:api'], function () {
        Route::get('info', 'CustomerController@info');
        Route::get('corporate-info', 'CustomerController@corporate_info');
        Route::put('update-profile', 'CustomerController@update_profile');
        Route::put('cm-firebase-token', 'CustomerController@update_cm_firebase_token');
        Route::get('account-delete/{id}','CustomerController@account_delete');
        Route::get('order-value-promo', 'CustomerController@get_order_value_promos');
        Route::get('get-free-product-items','CustomerController@get_free_products_list');
        Route::get('get-restricted-country-list','CustomerController@get_restricted_country_list');
        Route::get('get-cancel-order-list','CustomerController@get_order_cancel_reason_list');
        Route::get('get-restricted-zip-list','CustomerController@get_restricted_zip_list');
        Route::get('get-replacement-order-list','CustomerController@get_order_replacement_reason_list');
        // Route::get('villages/list','CustomerController@get_villages_list');

        Route::group(['prefix' => 'address'], function () {
            Route::get('list', 'CustomerController@address_list');
            Route::get('review-list', 'CustomerController@reviwe_list');
            Route::get('get/{id}', 'CustomerController@get_address');
            Route::post('add', 'CustomerController@add_new_address');
            Route::put('update', 'CustomerController@update_address');
            Route::post('/', 'CustomerController@update_default_address');
            Route::delete('/', 'CustomerController@delete_address');
        });

        Route::group(['prefix' => 'support-ticket'], function () {
            Route::post('create', 'CustomerController@create_support_ticket');
            Route::get('get', 'CustomerController@get_support_tickets');
            Route::get('get-reason', 'CustomerController@get_support_reasons');
            Route::get('conv/{ticket_id}', 'CustomerController@get_support_ticket_conv');
            Route::post('reply/{ticket_id}', 'CustomerController@reply_support_ticket');
        });

        Route::group(['prefix' => 'wish-list'], function () {
            Route::get('/', 'CustomerController@wish_list');
            Route::post('add', 'CustomerController@add_to_wishlist');
            Route::delete('remove', 'CustomerController@remove_from_wishlist');
        });

        Route::group(['prefix' => 'order'], function () {
            Route::get('list', 'CustomerController@get_order_list');
            Route::get('details', 'CustomerController@get_order_details');
            Route::get('get-order-by-id', 'CustomerController@get_order_by_id');
            Route::get('place', 'OrderController@place_order');
            Route::get('place-by-offline-payment', 'OrderController@place_order_by_offline_payment');
            Route::get('place-by-wallet', 'OrderController@place_order_by_wallet');
            Route::get('refund', 'OrderController@refund_request');
            Route::post('refund-store', 'OrderController@store_refund');
            Route::get('refund-details', 'OrderController@refund_details');
            Route::post('deliveryman-reviews/submit', 'ProductController@submit_deliveryman_review')->middleware('auth:api');
            Route::get('digital-product-download/{id}', 'OrderController@digital_product_download');
            Route::get('update_ordertype', 'CustomerController@update_order_type');
            Route::get('update_time_slot', 'CustomerController@update_time_slot');
            Route::post('update-refund-qty', 'OrderController@update_refund_qty');
            Route::post('order-note','OrderController@add_order_note');
            Route::post('re-order','OrderController@reorder_order_details')->middleware('auth:api');
            Route::get('check-reorder-products', 'OrderController@checkProductsAvaible')->middleware('auth:api');
            
            //replacement
            Route::get('replacement', 'ReplacementController@replacement_request');   
            Route::post('replacement-store', 'ReplacementController@store_replacement'); 
            Route::post('replacement-stock', 'ReplacementController@stock_check');
            Route::get('replacement-details', 'ReplacementController@replacement_details');
            Route::post('update-replacement-qty', 'ReplacementController@update_replacement_qty');
            Route::get('get-replacement-order-list','ReplacementController@get_order_replacement_reason_list')->middleware('auth:api');
            Route::get('get-replacement-reasons','ReplacementController@getReplacementReasons');
        });
        // Chatting
        Route::group(['prefix' => 'chat'], function () {
            Route::get('list/{type}', 'ChatController@list');
            Route::get('get-messages/{type}/{id}', 'ChatController@get_message');
            Route::post('send-message/{type}', 'ChatController@send_message');
            Route::get('search/{type}', 'ChatController@search');
        });

        //wallet
        Route::group(['prefix' => 'wallet'], function () {
            Route::get('list', 'UserWalletController@list');
        });
        //loyalty
        Route::group(['prefix' => 'loyalty'], function () {
            Route::get('list', 'UserLoyaltyController@list');
            Route::post('loyalty-exchange-currency', 'UserLoyaltyController@loyalty_exchange_currency');
        });
    });

    Route::group(['prefix' => 'order'], function () {
        Route::get('track', 'OrderController@track_order');
        Route::get('cancel-order','OrderController@order_cancel');
    });

    Route::group(['prefix' => 'banners'], function () {
        Route::get('/', 'BannerController@get_banners');
    });

    Route::group(['prefix' => 'seller'], function () {
        Route::get('/', 'SellerController@get_seller_info');
        Route::get('{seller_id}/products', 'SellerController@get_seller_products');
        Route::get('{seller_id}/all-products', 'SellerController@get_seller_all_products');
        Route::get('top/{branch_id}', 'SellerController@get_top_sellers');
        Route::get('all', 'SellerController@get_all_sellers');
    });

    Route::group(['prefix' => 'coupon','middleware' => 'auth:api'], function () {
        Route::get('apply', 'CouponController@apply');
        Route::get('list','CouponController@list');
    });



    //map api
    Route::group(['prefix' => 'mapapi'], function () {
        Route::get('place-api-autocomplete', 'MapApiController@place_api_autocomplete');
        Route::get('distance-api', 'MapApiController@distance_api');
        Route::get('place-api-details', 'MapApiController@place_api_details');
        Route::get('geocode-api', 'MapApiController@geocode_api');
    });
});
