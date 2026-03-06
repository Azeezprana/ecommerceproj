<?php

namespace App\Http\Controllers\Customer\Auth;

use App\CPU\CartManager;
use App\CPU\Helpers;
use App\CPU\RecentlyViewedHelper;
use App\Http\Controllers\Controller;
use App\Model\BusinessSetting;
use App\Model\ProductCompare;
use App\Model\Wishlist;
use App\User;
use Brian2694\Toastr\Facades\Toastr;
use Carbon\Carbon;
use Carbon\CarbonInterval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Gregwar\Captcha\CaptchaBuilder;
use Illuminate\Support\Facades\Session;
use Gregwar\Captcha\PhraseBuilder;
use App\Model\PhoneOrEmailVerification;

class LoginController extends Controller
{
    public $company_name;

    public function __construct()
    {
        $this->middleware('guest:customer', ['except' => ['logout']]);
    }

    public function captcha(Request $request, $tmp)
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

        if(Session::has($request->captcha_session_id)) {
            Session::forget($request->captcha_session_id);
        }
        Session::put($request->captcha_session_id, $phrase);
        header("Cache-Control: no-cache, must-revalidate");
        header("Content-Type:image/jpeg");
        $builder->output();
    }

    public function login()
    {
        if(auth('customer')->check()){
            session()->put('keep_return_url', url()->previous());
            return view('customer-view.auth.login');
        }else{
            return redirect()->route('home');
        }
    }
    
    public function login_with_otp()
    {
        session()->put('keep_return_url', url()->previous());
        $telephone_codes = TELEPHONE_CODES;
        return view(VIEW_FILE_NAMES['login_with_otp'], compact('telephone_codes'));
    }

    public function submit(Request $request)
    {
        $request->validate([
            'user_id' => 'required',
            'password' => 'required'
        ]);

        //recaptcha validation start
        // $recaptcha = Helpers::get_business_settings('recaptcha');
        // if (isset($recaptcha) && $recaptcha['status'] == 1) {
        //     try {
        //         $request->validate([
        //             'g-recaptcha-response' => [
        //                 function ($attribute, $value, $fail) {
        //                     $secret_key = Helpers::get_business_settings('recaptcha')['secret_key'];
        //                     $response = $value;
        //                     $url = 'https://www.google.com/recaptcha/api/siteverify?secret=' . $secret_key . '&response=' . $response;
        //                     $response = \file_get_contents($url);
        //                     $response = json_decode($response);
        //                     if (!$response->success) {
        //                         $fail(\App\CPU\translate('ReCAPTCHA Failed'));
        //                     }
        //                 },
        //             ],
        //         ]);
        //     } catch (\Exception $exception) {}
        // } else {
        //     if (strtolower($request->default_recaptcha_id_customer_login) != strtolower(Session('default_recaptcha_id_customer_login'))) {
        //         if($request->ajax()) {
        //             return response()->json([
        //                 'status'=>'error',
        //                 'message'=>translate('Captcha_Failed.'),
        //                 'redirect_url'=>''
        //             ]);
        //         }else {
        //             Session::forget('default_recaptcha_id_customer_login');
        //             Toastr::error('Captcha Failed.');
        //             return back();
        //         }
        //     }
        // }
        //recaptcha validation end
        
        
    
        $user = User::where(['phone' => $request->user_id])->orWhere('phone', '+'.$request->user_id)->orWhere(['email' => $request->user_id])->first();
        $remember = ($request['remember']) ? true : false;

        //login attempt check start
        $max_login_hit = Helpers::get_business_settings('maximum_login_hit') ?? 5;
        $temp_block_time = Helpers::get_business_settings('temporary_login_block_time') ?? 5; //seconds
        if (isset($user) == false) {
            if($request->ajax()) {
                return response()->json([
                    'status'=>'error',
                    'message'=>translate('credentials_do_not_match_or_account_has_been_suspended'),
                    'redirect_url'=>''
                ]);
            }else{
                Toastr::error(translate('credentials_do_not_match_or_account_has_been_suspended'));
                return back()->withInput();
            }
        }
        //login attempt check end

        //phone or email verification check start
        $phone_verification = Helpers::get_business_settings('phone_verification');
        $email_verification = Helpers::get_business_settings('email_verification');
        if ($phone_verification && !$user->is_phone_verified) {
            if($request->ajax()) {
                return response()->json([
                    'status'=>'error',
                    'message'=>translate('account_phone_not_verified'),
                    'redirect_url'=>route('customer.auth.check', [$user->id]),
                ]);
            }else{
                return redirect(route('customer.auth.check', [$user->id]));
            }
        }
        if ($email_verification && !$user->is_email_verified) {
            if($request->ajax()) {
                return response()->json([
                    'status'=>'error',
                    'message'=>translate('account_email_not_verified'),
                    'redirect_url'=>route('customer.auth.check', [$user->id]),
                ]);
            }else{
                return redirect(route('customer.auth.check', [$user->id]));
            }
        }
        //phone or email verification check end

        if(isset($user->temp_block_time ) && Carbon::parse($user->temp_block_time)->DiffInSeconds() <= $temp_block_time){
            $time = $temp_block_time - Carbon::parse($user->temp_block_time)->DiffInSeconds();

            if($request->ajax()) {
                return response()->json([
                    'status'=>'error',
                    'message'=>translate('please_try_again_after_') . CarbonInterval::seconds($time)->cascade()->forHumans(),
                    'redirect_url'=>''
                ]);
            }else{
                Toastr::error(translate('please_try_again_after_') . CarbonInterval::seconds($time)->cascade()->forHumans());
                return back()->withInput();
            }
        }

        if (isset($user) && $user->is_active && auth('customer')->attempt(['email' => $user->email, 'password' => $request->password], $remember)) {
            $wish_list = Wishlist::whereHas('wishlistProduct',function($q){
                return $q;
            })->where('customer_id', auth('customer')->user()->id)->pluck('product_id')->toArray();

            $compare_list = ProductCompare::where('user_id', auth('customer')->id())->pluck('product_id')->toArray();

            session()->put('wish_list', $wish_list);
            session()->put('compare_list', $compare_list);
            Toastr::info('Welcome to ' . Helpers::get_business_settings('company_name') . '!');
            CartManager::cart_to_db();
            RecentlyViewedHelper::merge_rvp_on_login();

            $user->login_hit_count = 0;
            $user->is_temp_blocked = 0;
            $user->temp_block_time = null;
            $user->updated_at = now();
            $user->save();

            if($request->ajax()) {
                return response()->json([
                    'status'=>'success',
                    'message'=>translate('login_successful'),
                    'redirect_url'=>'samepage',
                ]);
            }else{
                return redirect(session('keep_return_url'));
            }

        }else{

            //login attempt check start
            if(isset($user->temp_block_time ) && Carbon::parse($user->temp_block_time)->diffInSeconds() <= $temp_block_time){
                $time= $temp_block_time - Carbon::parse($user->temp_block_time)->diffInSeconds();

                $ajax_message = [
                    'status'=>'error',
                    'message'=> translate('please_try_again_after_') . CarbonInterval::seconds($time)->cascade()->forHumans(),
                    'redirect_url'=>''
                ];
                Toastr::error(translate('please_try_again_after_') . CarbonInterval::seconds($time)->cascade()->forHumans());

            }elseif($user->is_temp_blocked == 1 && Carbon::parse($user->temp_block_time)->diffInSeconds() >= $temp_block_time){

                $user->login_hit_count = 0;
                $user->is_temp_blocked = 0;
                $user->temp_block_time = null;
                $user->updated_at = now();
                $user->save();

                $ajax_message = [
                    'status'=>'error',
                    'message'=> translate('credentials_do_not_match_or_account_has_been_suspended'),
                    'redirect_url'=>''
                ];
                Toastr::error(translate('credentials_do_not_match_or_account_has_been_suspended'));

            }elseif($user->login_hit_count >= $max_login_hit &&  $user->is_temp_blocked == 0){
                $user->is_temp_blocked = 1;
                $user->temp_block_time = now();
                $user->updated_at = now();
                $user->save();

                $time= $temp_block_time - Carbon::parse($user->temp_block_time)->diffInSeconds();

                $ajax_message = [
                    'status'=>'error',
                    'message'=> translate('too_many_attempts. please_try_again_after_'). CarbonInterval::seconds($time)->cascade()->forHumans(),
                    'redirect_url'=>''
                ];
                Toastr::error(translate('too_many_attempts. please_try_again_after_'). CarbonInterval::seconds($time)->cascade()->forHumans());
            }else{
                $ajax_message = [
                    'status'=>'error',
                    'message'=> translate('credentials_do_not_match_or_account_has_been_suspended'),
                    'redirect_url'=>''
                ];
                Toastr::error(translate('credentials_do_not_match_or_account_has_been_suspended'));

                $user->login_hit_count += 1;
                $user->save();
            }
            //login attempt check end

            if($request->ajax()) {
                return response()->json($ajax_message);
            }else{
                return back()->withInput();
            }
        }
    }

    public function logout(Request $request)
    {
        RecentlyViewedHelper::merge_rvp_on_login();
        auth()->guard('customer')->logout();
        session()->forget('wish_list');
        Toastr::info('Come back soon, ' . '!');
        return redirect()->route('home');
    }
    
    
    public function otp_login_verification_submit(Request $request)
    {
        $max_otp_hit = Helpers::get_business_settings('maximum_otp_hit') ?? 5;
        $temp_block_time = Helpers::get_business_settings('temporary_block_time') ?? 5; // minute
        

        $password_reset_token = PhoneOrEmailVerification::where(['token' => $request['otp']])
            ->where('phone_or_email', 'like', $request['identity'])
            ->latest()
            ->first();

        if (isset($password_reset_token)) {
            if (isset($password_reset_token->temp_block_time) && Carbon::parse($password_reset_token->temp_block_time)->diffInSeconds() <= $temp_block_time) {
                $time = $temp_block_time - Carbon::parse($password_reset_token->temp_block_time)->diffInSeconds();

                Toastr::error(translate('please_try_again_after_') . CarbonInterval::seconds($time)->cascade()->forHumans());
                return redirect()->back();
            }
            $token = $request['otp'];
            //$identity = $request['identity'];

            // // Normalize
            // $input = str_replace(' ', '', $identity);
            // $input_no_plus = ltrim($input, '+');
            // $input_last10 = substr($input_no_plus, -10);
            
            // // Build formats
            
            // $possiblePhones = [
            //     $input_last10,
            //     '91' . $input_last10,
            //     '+91' . $input_last10,
            // ];
            
            // // Query
            // $user = User::whereIn('phone', $possiblePhones)
            //             ->orWhere('email', $identity)
            //             ->first();
            
            $identity = $request['identity'];

            // Normalize: remove spaces, dashes, +, etc.
            $clean = preg_replace('/\D/', '', $identity);
            
            // Extract candidates
            $last9  = substr($clean, -9);   // UAE mobile
            $last10 = substr($clean, -10);  // India / global mobile
            
            $user = User::where(function($q) use ($last9, $last10) {
                        $q->where('phone', 'like', "%$last9")
                          ->orWhere('phone', 'like', "%$last10");
                    })
                    ->orWhere('email', $identity)
                    ->first();
                    
            //$user = User::where(['phone' => $request['identity']])->orWhere('phone', '+'.$request['identity'])->orWhere(['email' => $request['identity']])->first();
            $password= isset($user) ? $user->decrypt_password : "Eretail@12";
            if (isset($user) && $user->is_active && auth('customer')->attempt(['email' => $user->email, 'password' => $password], false)) {
                $wish_list = Wishlist::whereHas('wishlistProduct',function($q){
                    return $q;
                })->where('customer_id', auth('customer')->user()->id)->pluck('product_id')->toArray();
    
                $compare_list = ProductCompare::where('user_id', auth('customer')->id())->pluck('product_id')->toArray();
    
                session()->put('wish_list', $wish_list);
                session()->put('compare_list', $compare_list);
                Toastr::info('Welcome to ' . Helpers::get_business_settings('company_name') . '!');
                CartManager::cart_to_db();
                RecentlyViewedHelper::merge_rvp_on_login();
                $user->login_hit_count = 0;
                $user->is_temp_blocked = 0;
                $user->temp_block_time = null;
                $user->updated_at = now();
                $user->save();
    
                if($request->ajax()) {
                    return response()->json([
                        'status'=>'success',
                        'message'=>translate('login_successful'),
                        'redirect_url'=>'samepage',
                    ]);
                }else{
                    return redirect(session('keep_return_url'));
                }
            }else{
                Toastr::error(translate('invalid_USER'));
                return redirect()->back();
            }

        } else {
            Toastr::error(translate('invalid_OTP'));
            return redirect()->back();
        }
    }
    
    public function otp_login_verification_submit_ajax(Request $request)
    {
        $request->validate([
            'otp' => 'required|digits:4',
            'identity' => 'required',
        ]);
    
        $otpValiditySeconds = Helpers::get_business_settings('otp_resend_time') ?? 1;;
    
        // Business settings
        $max_otp_hit     = Helpers::get_business_settings('maximum_otp_hit') ?? 5;
        $temp_block_time = Helpers::get_business_settings('temporary_block_time') ?? 10; // seconds
    
        $tokenInfo = PhoneOrEmailVerification::where('phone_or_email', $request->identity)
            ->latest()
            ->first();
    
        /* =====================================================
           OTP NOT FOUND OR OTP MISMATCHED (ajax_verify logic)
        ===================================================== */
        if (!$tokenInfo || $tokenInfo->token != $request->otp) {
    
            $verification = PhoneOrEmailVerification::where('phone_or_email', $request->identity)->first();
    
            if ($verification) {
    
                // 1️⃣ Still temporarily blocked
                if (
                    isset($verification->temp_block_time) &&
                    Carbon::parse($verification->temp_block_time)->diffInSeconds() <= $temp_block_time
                ) {
    
                    $time = $temp_block_time - Carbon::parse($verification->temp_block_time)->diffInSeconds();
    
                    return response()->json([
                        'status' => false,
                        'message' => translate('please_try_again_after_') .
                            CarbonInterval::seconds($time)->cascade()->forHumans(),
                    ], 429);
                }
    
                // 2️⃣ Block expired → reset block
                elseif (
                    $verification->is_temp_blocked == 1 &&
                    Carbon::parse($verification->created_at)->diffInSeconds() >= $temp_block_time
                ) {
    
                    $verification->otp_hit_count = 1;
                    $verification->is_temp_blocked = 0;
                    $verification->temp_block_time = null;
                    $verification->updated_at = now();
                    $verification->save();
                }
    
                // 3️⃣ Max OTP hit reached → block user
                elseif ($verification->otp_hit_count >= $max_otp_hit && $verification->is_temp_blocked == 0) {
    
                    $verification->is_temp_blocked = 1;
                    $verification->temp_block_time = now();
                    $verification->updated_at = now();
                    $verification->save();
    
                    $time = $temp_block_time - Carbon::parse($verification->temp_block_time)->diffInSeconds();
    
                    return response()->json([
                        'status' => false,
                        'message' => translate('too_many_attempts. please_try_again_after_') .
                            CarbonInterval::seconds($time)->cascade()->forHumans(),
                    ], 429);
                }
    
                // 4️⃣ Normal wrong OTP attempt
                else {
                    $verification->otp_hit_count += 1;
                    $verification->save();
                }
            }
    
            return response()->json([
                'status' => false,
                'message' => translate('Invalid OTP. Please enter the correct OTP.'),
            ], 422);
        }
    
        
        // if (Carbon::parse($tokenInfo->created_at)->diffInSeconds() > $otpValiditySeconds) {
        //     return response()->json([
        //         'status' => false,
        //         'message' => translate('OTP expired, please resend'),
        //     ], 422);
        // }
    
        $identity = trim($request->identity);

        if (preg_match('/^\+?\d+$/', $identity)) {
        
            // numeric → phone
            $inputPhone = preg_replace('/\D/', '', $identity);
            $last10 = substr($inputPhone, -10);
        
            $user = User::where(function ($q) use ($inputPhone, $last10) {
                $q->where('phone', $inputPhone)
                  ->orWhere('phone', '+' . $inputPhone)
                  ->orWhereRaw('RIGHT(phone, 10) = ?', [$last10]);
            })->first();
        
        } else {
        
            // email
            $user = User::where('email', $identity)->first();
        }

    
        if (!$user || !$user->is_active) {
            return response()->json([
                'status' => false,
                'message' => translate('Invalid user'),
            ], 422);
        }
    
        /* =====================================================
           LOGIN
        ===================================================== */
        // $password = $user->decrypt_password ?? 'Eretail@12';
    
        // if (!auth('customer')->attempt(['email' => $user->email, 'password' => $password], false)) {
        //     return response()->json([
        //         'status' => false,
        //         'message' => translate('Login failed'),
        //     ], 422);
        // }
        auth('customer')->login($user);
    
        /* =====================================================
           POST LOGIN SETUP
        ===================================================== */
        $wish_list = Wishlist::where('customer_id', auth('customer')->id())
            ->pluck('product_id')->toArray();
    
        $compare_list = ProductCompare::where('user_id', auth('customer')->id())
            ->pluck('product_id')->toArray();
    
        session()->put('wish_list', $wish_list);
        session()->put('compare_list', $compare_list);
    
        CartManager::cart_to_db();
        RecentlyViewedHelper::merge_rvp_on_login();
        /* =====================================================
           RESET LOGIN BLOCKS (USER TABLE)
        ===================================================== */
        $user->login_hit_count = 0;
        $user->is_temp_blocked = 0;
        $user->temp_block_time = null;
        $user->save();
    
        /* =====================================================
           CLEAN OTP RECORD
        ===================================================== */
        $tokenInfo->delete();
    
        return response()->json([
            'status' => true,
            'message' => translate('Login successful'),
            'redirect' => session('keep_return_url') ?? url()->previous(),
        ]);
    }
}
