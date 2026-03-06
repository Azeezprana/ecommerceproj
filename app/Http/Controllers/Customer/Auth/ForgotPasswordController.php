<?php

namespace App\Http\Controllers\Customer\Auth;

use App\CPU\Helpers;
use App\CPU\SMS_module;
use App\Http\Controllers\Controller;
use App\Model\PasswordReset;
use App\User;
use Brian2694\Toastr\Facades\Toastr;
use Carbon\Carbon;
use Carbon\CarbonInterval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use function App\CPU\translate;
use App\Model\PhoneOrEmailVerification;

class ForgotPasswordController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest:customer', ['except' => ['logout']]);
    }

    public function reset_password()
    {
        $verification_by=Helpers::get_business_settings('forgot_password_verification');

        return view(VIEW_FILE_NAMES['recover_password'], compact('verification_by'));
    }
    
    public function get_login_otp(Request $request)
    {
        $request->validate([
            'user_id' => 'required',
        ]);
    
        $token = rand(1000, 9999);
        $response = '';
        $identity = '';
        $country_code = $request->input('country_code', '');
        $email_or_mobile_number = $request->input('user_id');
    
        // Check if input is a phone number (only digits, allowing an optional '+' at the start)
        if (preg_match('/^\+?\d+$/', $email_or_mobile_number)) {
            $formatted_phone = $country_code.$email_or_mobile_number;
            
            $user = User::where(['phone' => $country_code.$email_or_mobile_number])->orWhere('phone',$email_or_mobile_number)->orWhere('phone', '+'.$country_code.$email_or_mobile_number)->orWhere(['email' => $email_or_mobile_number])->first();
    
            if (!$user) {
                Toastr::error(translate('Invalid Mobile Number...!'));
                return redirect()->back();
            }
            
            // Insert OTP record only if user exists
            DB::table('phone_or_email_verifications')->insert([
                'phone_or_email' => $formatted_phone,
                'token' => $token,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    
            $identity = $formatted_phone;
            SMS_module::send($identity, $token);
            Toastr::success(translate('Please check your SMS for OTP'));
        } else {
            // Email validation case
            $user = User::where('email', $email_or_mobile_number)->first();
    
            if (!$user) {
                Toastr::error(translate('Invalid Email...!'));
                return redirect()->back();
            }
    
            // Insert OTP record only if user exists
            DB::table('phone_or_email_verifications')->insert([
                'phone_or_email' => $email_or_mobile_number,
                'token' => $token,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    
            $identity = $email_or_mobile_number;
            Mail::to($identity)->send(new \App\Mail\EmailVerification($token));
            Toastr::success(translate('Check your email for OTP'));
    
            
        }
        
        return redirect()->route('customer.auth.login-otp-verification-page', ['identity' => $identity]);
    }
    
    public function get_login_otp_ajax(Request $request)
    {
        $request->validate([
            'user_id' => 'required',
        ]);
    
        try {
    
            $token = rand(1000, 9999);
            $country_code = $request->input('country_code', '');
            $email_or_mobile_number = trim($request->input('user_id'));
            // 👉 EMAIL FORMAT VALIDATION MESSAGE (ONLY FOR EMAIL)
            if (
                !preg_match('/^\+?\d+$/', $email_or_mobile_number) &&
                !filter_var($email_or_mobile_number, FILTER_VALIDATE_EMAIL)
            ) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Please enter valid email'
                ], 422);
            }

            $otp_interval_time = Helpers::get_business_settings('otp_resend_time') ?? 1;
    
            if (preg_match('/^\+?\d+$/', $email_or_mobile_number)) {
    
                $inputPhone = preg_replace('/\D/', '', $email_or_mobile_number);
                $formatted_phone = $country_code . $inputPhone;
    
                $user = User::where(function ($q) use ($formatted_phone, $inputPhone) {
                    $q->where('phone', $formatted_phone)
                      ->orWhere('phone', '+' . $formatted_phone)
                      ->orWhere('phone', $inputPhone)
                      ->orWhereRaw("RIGHT(phone, 10) = ?", [$inputPhone]);
                })->first();
    
                // 👉 CREATE USER IF NOT EXISTS
                if (!$user) {
                    $user = new User();
                    $user->phone = $formatted_phone;
                    $user->email = $formatted_phone . '@auto.com';
                    $user->user_created_by = 'phone';
                    $user->password = bcrypt(Str::random(10));
                    $user->save();
                }
    
                // Store OTP
                DB::table('phone_or_email_verifications')->updateOrInsert(
                    ['phone_or_email' => $formatted_phone],
                    [
                        'token' => $token,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
    
                // Send SMS
                SMS_module::send($formatted_phone, $token);
    
                return response()->json([
                    'status'   => true,
                    'new_time' => $otp_interval_time,
                    'message'  => translate('OTP sent to your mobile'),
                    'identity' => $formatted_phone,
                ]);
            }
    
            
            $email = strtolower($email_or_mobile_number);
            
    
            $user = User::where('email', $email)->first();
    
            // 👉 CREATE USER IF NOT EXISTS
            if (!$user) {
                $user = new User();
                $user->email = $email;
                $user->user_created_by = 'email';
                $user->password = bcrypt(Str::random(10));
                $user->save();
            }
    
            // Store OTP
            DB::table('phone_or_email_verifications')->updateOrInsert(
                ['phone_or_email' => $email],
                [
                    'token' => $token,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
            
            $emailServices_smtp = Helpers::get_business_settings('mail_config');
            
            if ($emailServices_smtp['status'] == 0) {
                $emailServices_smtp = Helpers::get_business_settings('mail_config_sendgrid');
            }
           
            if ($emailServices_smtp['status'] == 1) {
                Mail::to($user->email)->send(new \App\Mail\EmailVerification($token));
                $response = translate('OTP sent to your email');
            } else {
                $response = translate('OTP sent failed');
            }
    
            return response()->json([
                'status'   => true,
                'new_time' => $otp_interval_time,
                'message'  => $response,
                'identity' => $email,
            ]);
    
        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Something went wrong'
            ], 500);
        }
    }
    
    public function ajax_login_resend_otp(Request $request){
        //$customer = User::where('phone', 'like', '%'.$request['identity'].'%')->orWhere('email', 'like', '%'.$request['identity'].'%')->first();
        $identity = trim($request->input('identity'));

        // Remove everything except digits for phone comparison
        $digits = preg_replace('/\D+/', '', $identity);
    
        // Extract last 9 or 10 digits (UAE = 9, India = 10)
        $last9  = strlen($digits) >= 9  ? substr($digits, -9)  : null;
        $last10 = strlen($digits) >= 10 ? substr($digits, -10) : null;
    
        $customer = User::where(function ($q) use ($last9, $last10) {
    
                    if ($last9) {
                        // phone ends with last 9 digits
                        $q->orWhere('phone', 'like', "%{$last9}");
                    }
    
                    if ($last10) {
                        // phone ends with last 10 digits
                        $q->orWhere('phone', 'like', "%{$last10}");
                    }
    
                })
                ->orWhere('email', $identity) // exact email match
                ->first();
        if ($customer) {
            
            $token_info = PhoneOrEmailVerification::where(['phone_or_email'=> $request['identity']])->first();
            $otp_interval_time = Helpers::get_business_settings('otp_resend_time') ?? 1; //minute
            
            if(isset($token_info) &&  Carbon::parse($token_info->created_at)->diffInSeconds() < $otp_interval_time){
                $time= $otp_interval_time - Carbon::parse($token_info->created_at)->diffInSeconds();
                
                return response()->json([
                    'status'=>0,
                    'message'=> translate('please_try_again_after_'). CarbonInterval::seconds($time)->cascade()->forHumans()
                ]);
            }else {
                
                $token = rand(1000, 9999);
                $token_info->phone_or_email = $request['identity'];
                $token_info->token = $token;
                $token_info->otp_hit_count = 0;
                $token_info->is_temp_blocked = 0;
                $token_info->temp_block_time = null;
                $token_info->created_at = now();
                $token_info->save();
                if (preg_match('/^\+?\d+$/', $request['identity'])) {
                    SMS_module::send($request['identity'], $token);
                }else{
                    Mail::to($request['identity'])->send(new \App\Mail\EmailVerification($token));
                }
                

                return response()->json([
                    'status' => 1,
                    'new_time' => $otp_interval_time,
                    'message'=>translate('OTP_sent_successfully')
                ]);
            }
        }else{
            return response()->json([
                'status'=>0,
                'message'=>translate('invalid_user')
            ]);
        }
    }
    
    public function login_otp_verification(Request $request)
    {
      
        $token_info = DB::table('phone_or_email_verifications')->where('phone_or_email',$request['identity'])->latest()->first();
        if(!$token_info){
            return redirect()->route('customer.auth.login-with-otp');
        }

        $otp_resend_time = Helpers::get_business_settings('otp_resend_time') > 0 ? Helpers::get_business_settings('otp_resend_time') : 0;
        $token_time = Carbon::parse($token_info->created_at);
        $convert_time = $token_time->addSeconds($otp_resend_time);
        $identity = $request['identity'];
        $time_count = $convert_time > Carbon::now() ? Carbon::now()->diffInSeconds($convert_time) : 0;

        return view(VIEW_FILE_NAMES['log_in_otp_verification'], compact('time_count'));
    }

    public function reset_password_request(Request $request)
    {
        $request->validate([
            'identity' => 'required',
        ]);

        session()->put('forgot_password_identity', $request['identity']);
        $verification_by = Helpers::get_business_settings('forgot_password_verification');
        $otp_interval_time = Helpers::get_business_settings('otp_resend_time') ?? 1; //minute

        $password_verification_data = PasswordReset::where(['user_type'=>'customer'])->where('identity', 'like', "%{$request['identity']}%")->latest()->first();
        if ($verification_by == 'email') {
            $customer = User::Where(['email' => $request['identity']])->first();
            if (isset($customer)) {
                if(isset($password_verification_data) &&  Carbon::parse($password_verification_data->created_at)->diffInSeconds() < $otp_interval_time){
                    $time= $otp_interval_time - Carbon::parse($password_verification_data->created_at)->diffInSeconds();

                    Toastr::error(translate('please_try_again_after_') .  CarbonInterval::seconds($time)->cascade()->forHumans());
                }else{
                    $token = Str::random(120);
                    $reset_data = PasswordReset::where(['identity' => $customer['email']])->latest()->first();
                    if($reset_data){
                        $reset_data->token = $token;
                        $reset_data->created_at = now();
                        $reset_data->updated_at = now();
                        $reset_data->save();
                    }else{
                        $reset_data = new PasswordReset();
                        $reset_data->identity = $customer['email'];
                        $reset_data->token = $token;
                        $reset_data->user_type = 'customer';
                        $reset_data->created_at = now();
                        $reset_data->updated_at = now();
                        $reset_data->save();
                    }
                    $reset_url = url('/') . '/customer/auth/reset-password?token=' . $token;
                    Mail::to($customer['email'])->send(new \App\Mail\PasswordResetMail($reset_url));

                    Toastr::success('Check your email. Password reset url sent.');
                }

                return back();
            }
        } elseif ($verification_by == 'phone') {
            $customer = User::where('phone', 'like', "%{$request['identity']}%")->first();
            if (isset($customer)) {
                if(isset($password_verification_data) &&  Carbon::parse($password_verification_data->created_at)->diffInSeconds() < $otp_interval_time){
                    $time= $otp_interval_time - Carbon::parse($password_verification_data->created_at)->diffInSeconds();

                    Toastr::error(translate('please_try_again_after_'). CarbonInterval::seconds($time)->cascade()->forHumans());
                    return back();
                }else {
                    $token = rand(1000, 9999);
                    $reset_data = PasswordReset::where(['identity' => $customer['phone']])->latest()->first();
                    if($reset_data){
                        $reset_data->token = $token;
                        $reset_data->created_at = now();
                        $reset_data->updated_at = now();
                        $reset_data->save();
                    }else{
                        $reset_data = new PasswordReset();
                        $reset_data->identity = $customer['phone'];
                        $reset_data->token = $token;
                        $reset_data->user_type = 'customer';
                        $reset_data->created_at = now();
                        $reset_data->updated_at = now();
                        $reset_data->save();
                    }
                    SMS_module::send($customer->phone, $token);
                    Toastr::success('Check your phone. Password reset OTP sent.');
                    return redirect()->route('customer.auth.otp-verification', ['identity'=>$customer->phone]);
                }
            }
        }

        Toastr::error('No such user found!');
        return back();
    }

    public function ajax_resend_otp(Request $request){
        $customer = User::where('phone', 'like', '%'.$request['identity'].'%')->first();
        if ($customer) {
            $token_info = PasswordReset::where(['user_type'=>'customer', 'identity'=> $customer->phone])->first();
            $otp_interval_time = Helpers::get_business_settings('otp_resend_time') ?? 1; //minute
            if(isset($token_info) &&  Carbon::parse($token_info->created_at)->diffInSeconds() < $otp_interval_time){
                $time= $otp_interval_time - Carbon::parse($token_info->created_at)->diffInSeconds();

                return response()->json([
                    'status'=>0,
                    'message'=> translate('please_try_again_after_'). CarbonInterval::seconds($time)->cascade()->forHumans()
                ]);
            }else {
                $token = rand(1000, 9999);
                $token_info->identity = $customer['phone'];
                $token_info->token = $token;
                $token_info->otp_hit_count = 0;
                $token_info->is_temp_blocked = 0;
                $token_info->temp_block_time = null;
                $token_info->created_at = now();
                $token_info->save();
                SMS_module::send($customer->phone, $token);

                return response()->json([
                    'status' => 1,
                    'new_time' => $otp_interval_time,
                    'message'=>translate('OTP_sent_successfully')
                ]);
            }
        }else{
            return response()->json([
                'status'=>0,
                'message'=>translate('invalid_user')
            ]);
        }
    }

    public function otp_verification(Request $request)
    {
        $token_info = PasswordReset::where('identity',$request['identity'])->latest()->first();
        if(!$token_info){
            return redirect()->route('customer.auth.recover-password');
        }

        $otp_resend_time = Helpers::get_business_settings('otp_resend_time') > 0 ? Helpers::get_business_settings('otp_resend_time') : 0;
        $token_time = Carbon::parse($token_info->created_at);
        $convert_time = $token_time->addSeconds($otp_resend_time);
        $time_count = $convert_time > Carbon::now() ? Carbon::now()->diffInSeconds($convert_time) : 0;

        return view(VIEW_FILE_NAMES['otp_verification'], compact('time_count'));
    }

    public function otp_verification_submit(Request $request)
    {
        $max_otp_hit = Helpers::get_business_settings('maximum_otp_hit') ?? 5;
        $temp_block_time = Helpers::get_business_settings('temporary_block_time') ?? 5; // minute
        $id = theme_root_path() == 'default' ? session('forgot_password_identity') : $request['identity'];

        $password_reset_token = PasswordReset::where(['token' => $request['otp'], 'user_type' => 'customer'])
            ->where('identity', 'like', "%{$id}%")
            ->latest()
            ->first();

        if (isset($password_reset_token)) {
            if (isset($password_reset_token->temp_block_time) && Carbon::parse($password_reset_token->temp_block_time)->diffInSeconds() <= $temp_block_time) {
                $time = $temp_block_time - Carbon::parse($password_reset_token->temp_block_time)->diffInSeconds();

                Toastr::error(translate('please_try_again_after_') . CarbonInterval::seconds($time)->cascade()->forHumans());
                return redirect()->back();
            }

            $token = $request['otp'];
            return redirect()->route('customer.auth.reset-password', ['token' => $token]);

        } else {
            $password_reset = PasswordReset::where(['user_type' => 'customer'])
                ->where('identity', 'like', "%{$id}%")
                ->latest()
                ->first();

            if ($password_reset) {
                if (isset($password_reset->temp_block_time) && Carbon::parse($password_reset->temp_block_time)->diffInSeconds() <= $temp_block_time) {
                    $time = $temp_block_time - Carbon::parse($password_reset->temp_block_time)->diffInSeconds();

                    Toastr::error(translate('please_try_again_after_') . CarbonInterval::seconds($time)->cascade()->forHumans());
                } elseif ($password_reset->is_temp_blocked == 1 && Carbon::parse($password_reset->created_at)->diffInSeconds() >= $temp_block_time) {
                    $password_reset->otp_hit_count = 1;
                    $password_reset->is_temp_blocked = 0;
                    $password_reset->temp_block_time = null;
                    $password_reset->updated_at = now();
                    $password_reset->save();

                    Toastr::error(translate('invalid_otp'));

                } elseif ($password_reset->otp_hit_count >= $max_otp_hit && $password_reset->is_temp_blocked == 0) {
                    $password_reset->is_temp_blocked = 1;
                    $password_reset->temp_block_time = now();
                    $password_reset->updated_at = now();
                    $password_reset->save();

                    $time = $temp_block_time - Carbon::parse($password_reset->temp_block_time)->diffInSeconds();

                    Toastr::error(translate('Too_many_attempts. please_try_again_after_') . CarbonInterval::seconds($time)->cascade()->forHumans());
                } else {
                    $password_reset->otp_hit_count += 1;
                    $password_reset->save();

                    Toastr::error(translate('invalid_OTP'));
                }
            } else {
                Toastr::error(translate('invalid_OTP'));
            }

            return redirect()->back();
        }
    }
    
    
    

    public function reset_password_index(Request $request)
    {
        $data = DB::table('password_resets')->where('user_type','customer')->where(['token' => $request['token']])->first();
        if (isset($data)) {
            $token = $request['token'];
            return view(VIEW_FILE_NAMES['reset_password'], compact('token'));
        }
        Toastr::error('Invalid credentials');
        return back();
    }

    public function reset_password_submit(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'password' => 'required|same:confirm_password',
        ]);

        $token = $request['reset_token'];
        if ($validator->fails()) {
            Toastr::error(translate('password_mismatch'));
            return view(VIEW_FILE_NAMES['reset_password'], compact('token'));
        }

        $id = session('forgot_password_identity');
        $data = DB::table('password_resets')
            ->where('user_type','customer')
            ->where('identity', 'like', "%{$id}%")
            ->where(['token' => $request['reset_token']])->first();

        if (isset($data)) {
            User::where('email', 'like', "%{$data->identity}%")
                ->orWhere('phone', 'like', "%{$data->identity}%")
                ->update([
                    'password' => bcrypt(str_replace(' ', '', $request['password']))
                ]);
            Toastr::success('Password reset successfully.');
            DB::table('password_resets')->where('user_type','customer')->where(['token' => $request['reset_token']])->delete();
            return redirect('/');
        }
        Toastr::error('Invalid data.');
        return back();
    }
}
