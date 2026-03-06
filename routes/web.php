<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
 */
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Cart\CartAjaxController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\HDFCOnlineController;
use App\Model\RecentlyViewedProduct;


// Robots.txt route
Route::get('/robots.txt', function () {
    return response()->view('robots')->header('Content-Type', 'text/plain');
})->withoutMiddleware([\App\Http\Middleware\BlockBadBots::class]);

// Sitemap route
Route::get('/sitemap.xml', [SitemapController::class, 'index'])
    ->withoutMiddleware([\App\Http\Middleware\BlockBadBots::class]);


Route::get('/update-product-thumbnails', function () {

    $files = Storage::files('public/product');

    $updated = 0;
    $skipped = 0;

    foreach ($files as $file) {
        $filename  = basename($file);
        $code      = pathinfo($filename, PATHINFO_FILENAME);
        $extension = pathinfo($filename, PATHINFO_EXTENSION);

        $affected = DB::table('products')
            ->where('code', $code)
            ->update([
                'thumbnail' => $code . '.' . $extension
            ]);

        if ($affected > 0) {
            $updated++;
        } else {
            $skipped++; // no product found with this code
        }
    }

    return response()->json([
        'total_files' => count($files),
        'updated'     => $updated,
        'skipped'     => $skipped,
        'message'     => 'Product thumbnails update completed'
    ]);
});

Route::get('/update-product-images', function () {

    $files = Storage::files('public/product');

    $updated = 0;
    $skipped = 0;

    foreach ($files as $file) {
        $filename  = basename($file);
        $code      = pathinfo($filename, PATHINFO_FILENAME);
        $extension = pathinfo($filename, PATHINFO_EXTENSION);

        $affected = DB::table('products')
            ->where('code', $code)
            ->update([
                'images' => json_encode([$code . '.' . $extension])
            ]);

        if ($affected > 0) {
            $updated++;
        } else {
            $skipped++;
        }
    }

    return response()->json([
        'total_files' => count($files),
        'updated'     => $updated,
        'skipped'     => $skipped,
        'message'     => 'Product images update completed successfully'
    ]);
});


Route::post('/recently-viewed/store', function (Request $request) {

    $productId = (int) $request->product_id;

    $recent = session()->get('recently_viewed_products', []);
    $recent = is_array($recent) ? $recent : [];

    $recent = array_values(array_filter($recent, fn($id) => $id != $productId));
    array_unshift($recent, $productId);
    $recent = array_slice($recent, 0, 10);

    session()->put('recently_viewed_products', $recent);

    // Persist if logged in
    if (auth('customer')->check()) {
        RecentlyViewedProduct::updateOrCreate(
            [
                'user_id'    => auth('customer')->id(),
                'product_id' => $productId
            ],
            ['viewed_at' => now()]
        );
    }

    return response()->json(['status' => 'ok']);
});




//for maintenance mode
Route::get('maintenance-mode', 'Web\WebController@maintenance_mode')->name('maintenance-mode');
Route::get('download-app', 'Web\WebController@redirect')->name('download-app');

Route::group(['namespace' => 'Web','middleware'=>['maintenance_mode','blockbots']], function () {
    
    
    Route::get('app-generate-invoice/{id}', 'UserProfileController@generate_invoice')->name('app-generate-invoice');
    Route::get('/', 'HomeController@index')->name('home');
    Route::post('/nearest-branch', 'HomeController@getNearestBranch')->name('nearest-branch');
    
    Route::get('/check-session', function () {
        return response()->json([
            "session_active" => session()->has('branch_id')
        ]);
    });
    Route::get('smartbuy', 'HomeController@index')->name('smartbuy');
    
    Route::get('coupon/{code}','CorporateCouponController@handleCoupon')->name('coupon');
    
    Route::get('disk', 'DiskController@index')->name('disk');

    Route::get('quick-view', 'WebController@quick_view')->name('quick-view');
    Route::get('searched-products', 'WebController@searched_products')->name('searched-products');
    
    Route::get('self-pickup-order-auto-cancel', 'UserProfileController@self_pick_up_order_cancel')->name('self-pickup-order-auto-cancel');

    Route::group(['middleware'=>['customer']], function () {
        Route::get('checkout-details', 'WebController@checkout_details')->name('checkout-details');
        Route::get('checkout-shipping', 'WebController@checkout_shipping')->name('checkout-shipping')->middleware('customer');
        Route::get('checkout-payment', 'WebController@checkout_payment')->name('checkout-payment')->middleware('customer');
        Route::get('checkout-review', 'WebController@checkout_review')->name('checkout-review')->middleware('customer');
        Route::get('checkout-complete', 'WebController@checkout_complete')->name('checkout-complete')->middleware('customer');
        Route::get('loyalty-payment-checkout-complete', 'WebController@loyalty_payment_checkout_complete')->name('loyalty-payment-checkout-complete')->middleware('customer');
        Route::post('offline-payment-checkout-complete', 'WebController@offline_payment_checkout_complete')->name('offline-payment-checkout-complete')->middleware('customer');
        Route::get('order-placed', 'WebController@order_placed')->name('order-placed')->middleware('customer');
        Route::get('shop-cart', 'WebController@shop_cart')->name('shop-cart');
        Route::post('order_note', 'WebController@order_note')->name('order_note');
        Route::get('digital-product-download/{id}', 'WebController@digital_product_download')->name('digital-product-download')->middleware('customer');
        Route::get('submit-review/{id}','UserProfileController@submit_review')->name('submit-review');
        Route::post('review', 'ReviewController@store')->name('review.store');
        Route::get('deliveryman-review/{id}','ReviewController@delivery_man_review')->name('deliveryman-review');
        Route::post('submit-deliveryman-review','ReviewController@delivery_man_submit')->name('submit-deliveryman-review');
        Route::get('getCitiesByCountry', 'WebController@getCitiesByCountry')->name('getCitiesByCountry');
        Route::get('getAreasByCities', 'WebController@getAreasByCities')->name('getAreasByCities');
    });

    //wallet payment
    Route::get('checkout-complete-wallet', 'WebController@checkout_complete_wallet')->name('checkout-complete-wallet');

    Route::post('subscription', 'WebController@subscription')->name('subscription');
    Route::get('search-shop', 'WebController@search_shop')->name('search-shop');

    Route::get('categories', 'WebController@all_new_categories')->name('categories');
    Route::get('category-ajax/{id}', 'WebController@categories_by_category')->name('category-ajax');

    Route::get('brands', 'WebController@all_brands')->name('brands');
    Route::get('sellers', 'WebController@all_sellers')->name('sellers');
    Route::get('seller-profile/{id}', 'WebController@seller_profile')->name('seller-profile');

    Route::get('flash-deals/{id}', 'WebController@flash_deals')->name('flash-deals');
    Route::get('happy-deals/{id}', 'WebController@happy_deals')->name('happy-deals'); 
    Route::get('featured_deals/{id}', 'WebController@feature_deals')->name('feature-deals');

    /** Pages */
    Route::get('terms', 'PageController@termsand_condition')->name('terms');
    Route::get('privacy-policy', 'PageController@privacy_policy')->name('privacy-policy');
    Route::get('refund-policy', 'PageController@refund_policy')->name('refund-policy');
    Route::get('return-policy', 'PageController@return_policy')->name('return-policy');
    Route::get('cancellation-policy', 'PageController@cancellation_policy')->name('cancellation-policy');
    Route::get('helpTopic', 'PageController@helpTopic')->name('helpTopic');
    Route::get('contacts', 'PageController@contacts')->name('contacts');
    Route::get('about-us', 'PageController@about_us')->name('about-us');
    
    
    Route::get('no-products', 'ProductListController@noProductsFound')->name('no-products');
    Route::get('/products/{slug}', 'ProductDetailsController@product')->name('product');
    Route::get('brands/{brand_name}/{brand_id}', 'ProductListController@theme_aster_products')->name('brand');
    Route::get('categories/{category_name}/{category_id}', 'ProductListController@theme_aster_products')->name('category');
    Route::get('latest', 'ProductListController@theme_aster_products')->name('latest');
    Route::get('recently-viewed', 'ProductListController@theme_aster_products')->name('recently-viewed');
    Route::get('products', 'ProductListController@products')->name('products');
    Route::post('ajax-fashion-products', 'ShopViewController@ajax_fashion_products')->name('ajax-fashion-products'); // theme fashion
    Route::get('orderDetails', 'WebController@orderdetails')->name('orderdetails');
    Route::get('discounted-products', 'WebController@discounted_products')->name('discounted-products');
    Route::post('/products-view-style', 'WebController@product_view_style')->name('product_view_style');

    Route::post('review-list-product','WebController@review_list_product')->name('review-list-product');
    Route::post('review-list-shop','WebController@review_list_shop')->name('review-list-shop'); // theme fashion
    //Chat with seller from product details
    Route::get('chat-for-product', 'WebController@chat_for_product')->name('chat-for-product');

    Route::get('wishlists', 'WebController@viewWishlist')->name('wishlists')->middleware('customer');
    Route::post('store-wishlist', 'WebController@storeWishlist')->name('store-wishlist');
    Route::post('delete-wishlist', 'WebController@deleteWishlist')->name('delete-wishlist');
    Route::get('delete-wishlist-all', 'WebController@delete_wishlist_all')->name('delete-wishlist-all')->middleware('customer');

    Route::post('/currency', 'CurrencyController@changeCurrency')->name('currency.change');

    // theme_aster compare list
    Route::get('compare-list', 'CompareController@index')->name('compare-list');
    Route::get('delete-compare-list-all', 'CompareController@delete_compare_list_all')->name('delete-compare-list-all');
    Route::any('store-compare-list', 'CompareController@store_compare_list')->name('store-compare-list');
    // end theme_aster compare list
    Route::get('searched-products-for-compare', 'WebController@searched_products_for_compare_list')->name('searched-products-compare'); // theme fashion compare list
    Route::get('delete-compare-list', 'CompareController@delete_compare_list')->name('delete-compare-list');

    //profile Route
    Route::get('user-profile', 'UserProfileController@user_profile')->name('user-profile')->middleware('customer'); //theme_aster
    Route::get('user-account', 'UserProfileController@user_account')->name('user-account')->middleware('customer');
    Route::post('user-account-update', 'UserProfileController@user_update')->name('user-update');
    Route::post('user-account-picture', 'UserProfileController@user_picture')->name('user-picture');
    Route::get('account-address-add', 'UserProfileController@account_address_add')->name('account-address-add');
    Route::get('account-address', 'UserProfileController@account_address')->name('account-address');
    Route::post('account-address-store', 'UserProfileController@address_store')->name('address-store');
    Route::get('account-address-delete', 'UserProfileController@address_delete')->name('address-delete');
    ROute::get('account-address-edit/{id}','UserProfileController@address_edit')->name('address-edit');
    Route::post('account-address-update', 'UserProfileController@address_update')->name('address-update');
    Route::get('account-payment', 'UserProfileController@account_payment')->name('account-payment');
    Route::get('account-oder', 'UserProfileController@account_oder')->name('account-oder')->middleware('customer');
    Route::get('account-order-details', 'UserProfileController@account_order_details')->name('account-order-details')->middleware('customer');
    Route::get('account-order-details-seller-info', 'UserProfileController@account_order_details_seller_info')->name('account-order-details-seller-info')->middleware('customer');
    Route::get('account-order-details-delivery-man-info', 'UserProfileController@account_order_details_delivery_man_info')->name('account-order-details-delivery-man-info')->middleware('customer');
    Route::get('generate-invoice/{id}', 'UserProfileController@generate_invoice')->name('generate-invoice');
    Route::get('refund-invoice/{id}', 'UserProfileController@refund_generate_invoice')->name('refund-invoice')->middleware('customer');
    Route::get('account-wishlist', 'UserProfileController@account_wishlist')->name('account-wishlist'); //add to card not work
    Route::get('refund-request/{id}','UserProfileController@refund_request')->name('refund-request');
    Route::get('refund-details/{id}','UserProfileController@refund_details')->name('refund-details');
    Route::post('refund-store','UserProfileController@store_refund')->name('refund-store');
    Route::post('partial-refund-store','UserProfileController@partialStoreRefund')->name('partial-refund-store');
    Route::post('partial-refund-replacement-store','UserProfileController@partialStoreRefundOrReplacement')->name('partial-refund-replacement-store');
    Route::post('cancel-refund','UserProfileController@cancelRefund')->name('cancel-refund');
    Route::get('create-refund-form', 'UserProfileController@createRefundForm')->name('create-refund-form');
    Route::get('account-tickets', 'UserProfileController@account_tickets')->name('account-tickets');
    Route::get('order-cancel/{id}', 'UserProfileController@order_cancel')->name('order-cancel');
    Route::post('ticket-submit', 'UserProfileController@ticket_submit')->name('ticket-submit');
    Route::get('account-delete/{id}','UserProfileController@account_delete')->name('account-delete');
    
    Route::get('rate-order', 'UserProfileController@rate_order')->name('rate-order');
    Route::post('store-batch', 'ReviewController@storeBatch')->name('review.store.batch');
    
    Route::post('order-cancel-reason', 'UserProfileController@order_cancel_reason')->name('order-cancel-reason');
    // Chatting start
    Route::get('chat/{type}', 'ChattingController@chat_list')->name('chat');
    Route::get('messages', 'ChattingController@messages')->name('messages');
    Route::post('messages-store', 'ChattingController@messages_store')->name('messages_store');
    // chatting end

    //Support Ticket
    Route::group(['prefix' => 'support-ticket', 'as' => 'support-ticket.'], function () {
        Route::get('{id}', 'UserProfileController@single_ticket')->name('index');
        Route::post('{id}', 'UserProfileController@comment_submit')->name('comment');
        Route::get('delete/{id}', 'UserProfileController@support_ticket_delete')->name('delete');
        Route::get('close/{id}', 'UserProfileController@support_ticket_close')->name('close');
    });

    Route::get('account-transaction', 'UserProfileController@account_transaction')->name('account-transaction');
    Route::get('account-wallet-history', 'UserProfileController@account_wallet_history')->name('account-wallet-history');

    Route::get('wallet-account','UserWalletController@my_wallet_account')->name('wallet-account'); //theme fashion
    Route::get('wallet','UserWalletController@index')->name('wallet');
    Route::get('loyalty','UserLoyaltyController@index')->name('loyalty');
    Route::post('loyalty-exchange-currency','UserLoyaltyController@loyalty_exchange_currency')->name('loyalty-exchange-currency');

    Route::group(['prefix' => 'track-order', 'as' => 'track-order.'], function () {
        Route::get('', 'UserProfileController@track_order')->name('index');
        Route::get('result-view', 'UserProfileController@track_order_result')->name('result-view');
        Route::get('last', 'UserProfileController@track_last_order')->name('last');
        Route::any('result', 'UserProfileController@track_order_result')->name('result');
        Route::get('order-wise-result-view', 'UserProfileController@track_order_wise_result')->name('order-wise-result-view');
    });

    //sellerShop
    Route::get('shopView/{id}', 'ShopViewController@seller_shop')->name('shopView');
    Route::post('shopView/{id}', 'WebController@seller_shop_product');
    Route::post('shop-follow', 'ShopFollowerController@shop_follow')->name('shop_follow');

    //top Rated
    Route::get('top-rated', 'WebController@top_rated')->name('topRated');
    Route::get('best-sell', 'WebController@best_sell')->name('bestSell');
    Route::get('new-product', 'WebController@new_product')->name('newProduct');

    Route::group(['prefix' => 'contact', 'as' => 'contact.'], function () {
        Route::post('store', 'WebController@contact_store')->name('store');
        Route::get('/code/captcha/{tmp}', 'WebController@captcha')->name('default-captcha');
    });
    
    Route::fallback(function (Request $request) {
        if ($request->is('admin') || $request->is('admin/*')) {
            abort(404);
        }
        return response()->view('theme-views.errors.404', [], 404);
    });
    
});

//Seller shop apply
Route::group(['prefix' => 'shop', 'as' => 'shop.', 'namespace' => 'Seller\Auth'], function () {
    Route::get('apply', 'RegisterController@create')->name('apply');
    Route::post('apply', 'RegisterController@store');

});

//check done
// Route::group(['prefix' => 'cart', 'as' => 'cart.', 'namespace' => 'Web'], function () {
//     Route::post('variant_price', 'CartController@variant_price')->name('variant_price');
//     Route::post('add', 'CartController@addToCart')->name('add');
//     Route::post('update-variation', 'CartController@update_variation')->name('update-variation');//theme fashion
//     Route::post('remove', 'CartController@removeFromCart')->name('remove');
//     Route::get('remove-all', 'CartController@remove_all_cart')->name('remove-all');//theme fashion
//     Route::post('nav-cart-items', 'CartController@updateNavCart')->name('nav-cart');
//     Route::post('updateQuantity', 'CartController@updateQuantity')->name('updateQuantity');
//     Route::post('updateQuantity-guest', 'CartController@updateQuantity_guest')->name('updateQuantity.guest');
//     Route::post('order-again', 'CartController@order_again')->name('order-again');
//     Route::post('update-notes', 'CartController@updateOrderNotes')->name('update-notes');
//     Route::get('check-variation/{id}', 'CartController@checkVariation')->name('check-variation');
//     Route::post('delelte-free-product', 'CartController@delete_free_product')->name('delelte-free-product');
//     Route::post('add-free-product', 'CartController@add_free_product')->name('add-free-product');
    
//     Route::post('cart/update-qty', [CartAjaxController::class, 'updateQty'])->name('cart.updateQuantity');
// Route::post('cart/remove', [CartAjaxController::class, 'remove'])->name('cart.remove');
// Route::post('cart/update-notes', [CartAjaxController::class, 'updateNotes'])->name('cart.update-notes');
// });

    //check done
    Route::group(['prefix' => 'cart', 'as' => 'cart.', 'namespace' => 'Web'], function () {
        Route::post('variant_price', 'CartController@variant_price')->name('variant_price');
        Route::post('add', 'CartController@addToCart')->name('add');
        Route::post('update-variation', 'CartController@update_variation')->name('update-variation');//theme fashion
        Route::post('remove', 'CartController@removeFromCart')->name('remove');
        Route::get('remove-all', 'CartController@remove_all_cart')->name('remove-all');//theme fashion
        Route::post('nav-cart-items', 'CartController@updateNavCart')->name('nav-cart');
        Route::post('updateQuantity', 'CartController@updateQuantity')->name('updateQuantity');
        Route::post('updateQuantity-guest', 'CartController@updateQuantity_guest')->name('updateQuantity.guest');
        Route::post('order-again', 'CartController@order_again')->name('order-again');
        Route::post('update-notes', 'CartController@updateOrderNotes')->name('update-notes');
        Route::get('check-variation/{id}', 'CartController@checkVariation')->name('check-variation');
        Route::post('delelte-free-product', 'CartController@delete_free_product')->name('delelte-free-product');
        Route::post('add-free-product', 'CartController@add_free_product')->name('add-free-product');
        
        // NEW: fast AJAX endpoints that your cart.js uses via meta tags
        Route::post('ajax/update-qty', 'CartAjaxController@updateQty')->name('ajax.update-qty');
        Route::post('ajax/remove',     'CartAjaxController@remove')->name('ajax.remove');
        Route::post('ajax/update-notes','CartAjaxController@updateNotes')->name('ajax.update-notes');
        Route::post('validate', 'CartController@validateCart')->name('validate');
        Route::post('apply-redemption', 'CartController@applyRedemption')->name('apply-redemption');
     });

    // Route::group(['prefix' => 'cart', 'as' => 'cart.', 'namespace' => 'Web'], function () {
    
    //     // Existing Working Routes
    //     Route::post('variant_price', 'CartController@variant_price')->name('variant_price');
    //     Route::post('add', 'CartController@addToCart')->name('add');
    //     Route::post('update-variation', 'CartController@update_variation')->name('update-variation');
    //     Route::post('remove', 'CartController@removeFromCart')->name('remove');
    //     Route::get('remove-all', 'CartController@remove_all_cart')->name('remove-all');
    //     Route::post('nav-cart-items', 'CartController@updateNavCart')->name('nav-cart');
    //     Route::get('check-variation/{id}', 'CartController@checkVariation')->name('check-variation');
    //     // ORIGINAL qty update (customer)
    //     Route::post('updateQuantity', 'CartController@updateQuantity')->name('updateQuantity');
    
    //     // ORIGINAL qty update (guest)
    //     Route::post('updateQuantity-guest', 'CartController@updateQuantity_guest')->name('updateQuantity.guest');
    
    //     // order again
    //     Route::post('order-again', 'CartController@order_again')->name('order-again');
    
    //     // per-item order notes
    //     Route::post('update-notes', 'CartController@updateOrderNotes')->name('update-notes');
    
    //     // free gift delete / add
    //     Route::post('delete-free-product', 'CartController@delete_free_product')->name('delete-free-product');
    //     Route::post('add-free-product', 'CartController@add_free_product')->name('add-free-product');
    
    
    //     /**
    //      * NEW – AJAX routes (MUST NOT have prefix "cart/cart")
    //      * MUST NOT duplicate existing route names
    //      */
    //     // NEW: fast AJAX endpoints that your cart.js uses via meta tags
    //     Route::post('ajax/update-qty', 'CartAjaxController@updateQty')->name('ajax.update-qty');
    //     Route::post('ajax/remove',     'CartAjaxController@remove')->name('ajax.remove');
    //     Route::post('ajax/update-notes','CartAjaxController@updateNotes')->name('ajax.update-notes');
    
    // });


//Seller shop apply
Route::group(['prefix' => 'coupon', 'as' => 'coupon.', 'namespace' => 'Web'], function () {
    Route::post('apply', 'CouponController@apply')->name('apply');
});
//check done
Route::post('select-payment-method', 'Customer\PaymentController@wallet_paymentby_payment_method')->name('select-payment-method');
// SSLCOMMERZ Start
/*Route::get('/example1', 'SslCommerzPaymentController@exampleEasyCheckout');
Route::get('/example2', 'SslCommerzPaymentController@exampleHostedCheckout');*/
Route::post('pay-ssl', 'SslCommerzPaymentController@index');
Route::post('/success', 'SslCommerzPaymentController@success')->name('ssl-success');
Route::post('/fail', 'SslCommerzPaymentController@fail')->name('ssl-fail');
Route::post('/cancel', 'SslCommerzPaymentController@cancel')->name('ssl-cancel');
Route::post('/ipn', 'SslCommerzPaymentController@ipn')->name('ssl-ipn');
//SSLCOMMERZ END

/*paypal*/
/*Route::get('/paypal', function (){return view('paypal-test');})->name('paypal');*/
Route::post('pay-paypal', 'PaypalPaymentController@payWithpaypal')->name('pay-paypal');
Route::get('paypal-status', 'PaypalPaymentController@getPaymentStatus')->name('paypal-status');
Route::get('paypal-success', 'PaypalPaymentController@success')->name('paypal-success');
Route::get('paypal-fail', 'PaypalPaymentController@fail')->name('paypal-fail');
/*paypal*/

/*Route::get('stripe', function (){
return view('stripe-test');
});*/
Route::get('pay-stripe', 'StripePaymentController@payment_process_3d')->name('pay-stripe');
Route::get('pay-stripe/success', 'StripePaymentController@success')->name('pay-stripe.success');
Route::get('pay-stripe/fail', 'StripePaymentController@success')->name('pay-stripe.fail');

// Get Route For Show Payment razorpay Form
Route::get('paywithrazorpay', 'RazorPayController@payWithRazorpay')->name('paywithrazorpay');
Route::post('payment-razor', 'RazorPayController@payment')->name('payment-razor');
Route::post('payment-razor/payment2', 'RazorPayController@payment_mobile')->name('payment-razor.payment2');
Route::get('payment-razor/success', 'RazorPayController@success')->name('payment-razor.success');
Route::get('payment-razor/fail', 'RazorPayController@success')->name('payment-razor.fail');

Route::get('payment-success', 'Customer\PaymentController@success')->name('payment-success');
Route::get('payment-fail', 'Customer\PaymentController@fail')->name('payment-fail');


//senang pay
Route::match(['get', 'post'], '/return-senang-pay', 'SenangPayController@return_senang_pay')->name('return-senang-pay');

//paystack
Route::post('/paystack-pay', 'PaystackController@redirectToGateway')->name('paystack-pay');
Route::get('/paystack-callback', 'PaystackController@handleGatewayCallback')->name('paystack-callback');
Route::get('/paystack',function (){
    return view('paystack');
});

// paymob
Route::post('/paymob-credit', 'PaymobController@credit')->name('paymob-credit');
Route::get('/paymob-callback', 'PaymobController@callback')->name('paymob-callback');


//paytabs
Route::any('/paytabs-payment', 'PaytabsController@payment')->name('paytabs-payment');
Route::any('/paytabs-response', 'PaytabsController@callback_response')->name('paytabs-response');

//bkash
Route::group(['prefix'=>'bkash'], function () {
    // Payment Routes for bKash
    Route::get('make-payment', 'BkashPaymentController@make_tokenize_payment')->name('bkash-make-payment');
    Route::any('callback', 'BkashPaymentController@callback')->name('bkash-callback');

    // Refund Routes for bKash
    Route::get('refund', 'BkashRefundController@index')->name('bkash-refund');
    Route::post('refund', 'BkashRefundController@refund')->name('bkash-refund');
});

//ADCB Payment Gateway
Route::group(['prefix'=>'adcb'], function () {
    // Payment Routes for ADCB
    Route::get('make-payment', 'ADCBPaymentController@createHyperpayCheckout')->name('adcb-make-payment');
      Route::any('sucess-callback-webhook', 'ADCBPaymentController@success_callback_webhook')->name('adcb-success-callback-webhook');
    Route::any('sucess-callback', 'ADCBPaymentController@success_callback')->name('adcb-success-callback');
    Route::any('sucess-callback-new', 'ADCBPaymentController@success_callback_new')->name('adcb-success-callback-new');
  Route::get('success-callback-orderid/{order_id}', 'ADCBPaymentController@success_callback_orderid')
    ->where('order_id', '[0-9]+')
    ->name('adcb-success-callback-orderid');

    Route::any('failure-callback', 'ADCBPaymentController@failure_callback')->name('adcb-failure-callback');
    Route::get('get-order-details/{order_id}', 'ADCBPaymentController@get_order_details_callback')->name('get-order-details');
    
    Route::any('make-wallet-payment', 'ADCBPaymentController@createADCBWalletCheckout')->name('adcb-make-wallet-payment');
    Route::any('sucess-wallet-callback', 'ADCBPaymentController@wallet_success_callback')->name('adcb-wallet-success-callback');
    Route::any('failure-wallet-callback', 'ADCBPaymentController@wallet_failure_callback')->name('adcb-wallet-failure-callback');
});

//fawry
Route::get('/fawry', 'FawryPaymentController@index')->name('fawry');
Route::any('/fawry-payment', 'FawryPaymentController@payment')->name('fawry-payment');

// The callback url after a payment
Route::get('mercadopago/home', 'MercadoPagoController@index')->name('mercadopago.index');
Route::post('mercadopago/make-payment', 'MercadoPagoController@make_payment')->name('mercadopago.make_payment');
Route::get('mercadopago/get-user', 'MercadoPagoController@get_test_user')->name('mercadopago.get-user');

// The route that the button calls to initialize payment
Route::post('/flutterwave-pay','FlutterwaveController@initialize')->name('flutterwave_pay');
// The callback url after a payment
Route::get('/rave/callback', 'FlutterwaveController@callback')->name('flutterwave_callback');

// The callback url after a payment PAYTM
Route::get('paytm-payment', 'PaytmController@payment')->name('paytm-payment');
Route::any('paytm-response', 'PaytmController@callback')->name('paytm-response');

// The callback url after a payment LIQPAY
Route::get('liqpay-payment', 'LiqPayController@payment')->name('liqpay-payment');
Route::any('liqpay-callback', 'LiqPayController@callback')->name('liqpay-callback');

//Phonepe

Route::get('phonepe-payment', 'PhonePeController@initiate_payment')->name('phonepe-payment');
Route::any('phonepe-callback/', 'PhonePeController@phone_pay_success')->name('phonepe-callback');

//network

Route::get('network-payment', 'NetworkPaymentController@initiate_payment_page')->name('network-payment');
Route::any('create-websdk-order', 'NetworkPaymentController@createWebSdkOrder')->name('create-websdk-order');
Route::post('get-order-details-network', 'NetworkPaymentController@getOrderDetails')->name('get-order-details-network');
Route::post('payments-capture', 'NetworkPaymentController@captureAuthorisedPayment')->name('payments-capture');
Route::post('success-callback-network', 'NetworkPaymentController@success_callback')->name('success-callback-network');


//// The callback url after a payment hdfc smarthub
Route::prefix('hdfc')->group(function () {
    Route::prefix('smart-hub')->name('hdfc.smart-hub.')->group(function () {
        Route::get('payment', [HDFCOnlineController::class, 'smartHubPayment'])
            ->name('payment');

        Route::any('callback', [HDFCOnlineController::class, 'smartHubCallback'])
            ->name('callback');
    });
});



Route::get('/test', function (){
    return view('welcome');
});