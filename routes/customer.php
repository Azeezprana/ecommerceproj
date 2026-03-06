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

use Illuminate\Support\Facades\Route;

/*Auth::routes();*/
Route::get('authentication-failed', function () {
    $errors = [];
    array_push($errors, ['code' => 'auth-001', 'message' => 'Unauthorized.']);
    return response()->json([
        'errors' => $errors
    ], 401);
})->name('authentication-failed');

Route::group(['namespace' => 'Customer', 'prefix' => 'customer', 'as' => 'customer.'], function () {

    Route::group(['namespace' => 'Auth', 'prefix' => 'auth', 'as' => 'auth.'], function () {
        Route::get('/code/captcha/{tmp}', 'LoginController@captcha')->name('default-captcha');
        Route::get('login', 'LoginController@login')->name('login');
        Route::post('login', 'LoginController@submit');
        Route::get('logout', 'LoginController@logout')->name('logout');

        Route::get('sign-up', 'RegisterController@register')->name('sign-up');
        Route::post('sign-up', 'RegisterController@submit');

        Route::get('check/{id}', 'RegisterController@check')->name('check');

        // Customer Default Verify
        Route::post('verify', 'RegisterController@verify')->name('verify');

        // Customer Ajax Verify for theme except default
        Route::post('ajax-verify', 'RegisterController@ajax_verify')->name('ajax_verify');
        Route::post('resend-otp', 'RegisterController@resend_otp')->name('resend_otp');

        Route::get('update-phone/{id}', 'SocialAuthController@editPhone')->name('update-phone');
        Route::post('update-phone/{id}', 'SocialAuthController@updatePhone');

        Route::get('login/{service}', 'SocialAuthController@redirectToProvider')->name('service-login');
        Route::get('login/{service}/callback', 'SocialAuthController@handleProviderCallback')->name('service-callback');

        Route::get('recover-password', 'ForgotPasswordController@reset_password')->name('recover-password');
        Route::post('forgot-password', 'ForgotPasswordController@reset_password_request')->name('forgot-password');
        Route::get('otp-verification', 'ForgotPasswordController@otp_verification')->name('otp-verification');
        Route::post('otp-verification', 'ForgotPasswordController@otp_verification_submit');
        Route::get('reset-password', 'ForgotPasswordController@reset_password_index')->name('reset-password');
        Route::post('reset-password', 'ForgotPasswordController@reset_password_submit');
        Route::post('resend-otp-reset-password', 'ForgotPasswordController@ajax_resend_otp')->name('resend-otp-reset-password');
        
        Route::get('login-with-otp', 'LoginController@login_with_otp')->name('login_with-otp');
        Route::post('login-otp-verification', 'ForgotPasswordController@get_login_otp')->name('login-otp-verification');
        Route::get('login-otp-verification-page', 'ForgotPasswordController@login_otp_verification')->name('login-otp-verification-page');
        Route::post('resend-login-otp-reset-password', 'ForgotPasswordController@ajax_login_resend_otp')->name('resend-login-otp-reset-password');
        Route::post('login-otp-verification-submit', 'LoginController@otp_login_verification_submit')->name('login-otp-verification-submit');
        Route::post('login-otp-verification-ajax', 'ForgotPasswordController@get_login_otp_ajax')->name('login-otp-verification-ajax');
        Route::post('verify-login-otp', 'LoginController@otp_login_verification_submit_ajax')->name('verify-login-otp');
    });

    Route::group(['prefix' => 'payment-mobile'], function () {
        Route::get('/', 'PaymentController@payment')->name('payment-mobile');
        Route::get('wallet-mobile', 'PaymentController@wallet_payment')->name('wallet-mobile');
    });

    Route::group([], function () {
        Route::get('set-payment-method/{name}', 'SystemController@set_payment_method')->name('set-payment-method');
        Route::get('set-shipping-method', 'SystemController@set_shipping_method')->name('set-shipping-method');
        Route::get('set-shipping-delivery-method', 'SystemController@set_shipping__delivery_method')->name('set-shipping-delivery-method');
        Route::get('set-shipping-delivery-time-method', 'SystemController@set_shipping__delivery_time_method')->name('set-shipping-delivery-time-method');
        Route::post('choose-shipping-address', 'SystemController@choose_shipping_address')->name('choose-shipping-address');
        Route::post('choose-shipping-address-other', 'SystemController@choose_shipping_address_other')->name('choose-shipping-address-other');
        Route::post('choose-billing-address', 'SystemController@choose_billing_address')->name('choose-billing-address');
        Route::get('set-cart-wallet-amount', 'SystemController@set_cart_wallet_amount_method')->name('set-cart-wallet-amount');
        Route::get('set-cart-self-picking-type', 'SystemController@set_cart__self_picking_type_method')->name('set-cart-self-picking-type');
        Route::get('set-express-delivery', 'SystemController@set_express_delivery')->name('set-express-delivery');
        
        Route::post('validate-coverage-area', 'SystemController@validateAreaCoverage')->name('validate-coverage-area');
        Route::group(['prefix' => 'reward-points', 'as' => 'reward-points.', 'middleware' => ['auth:customer']], function () {
            Route::get('convert', 'RewardPointController@convert')->name('convert');
        });
    });
});

