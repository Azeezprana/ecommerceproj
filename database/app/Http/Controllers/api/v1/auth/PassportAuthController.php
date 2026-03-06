<?php

namespace App\Http\Controllers\api\v1\auth;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\User;
use Carbon\Carbon;
use Carbon\CarbonInterval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use function App\CPU\translate;

class PassportAuthController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'f_name' => 'required',
            'l_name' => 'required',
            'email' => 'required|unique:users',
            'phone' => 'required|unique:users',
            'password' => 'required|min:8',
        ], [
            'f_name.required' => 'The first name field is required.',
            'l_name.required' => 'The last name field is required.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $temporary_token = Str::random(40);
        $user = User::create([
            'f_name' => $request->f_name,
            'l_name' => $request->l_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'is_active' => 1,
            'password' => bcrypt($request->password),
            'temporary_token' => $temporary_token,
            'decrypt_password' => $request['password']
        ]);
        
        $phone_verification = Helpers::get_business_settings('phone_verification');
        $email_verification = Helpers::get_business_settings('email_verification');
        if ($phone_verification && !$user->is_phone_verified) {
            return response()->json(['temporary_token' => $temporary_token], 200);
        }
        
        if ($email_verification && !$user->is_email_verified) {
            return response()->json(['temporary_token' => $temporary_token], 200);
        }
        $users = User::find($user->id);
         error_log("[" . date('Y-m-d H:i:s') . "] Singup User: " .  json_encode($users) . PHP_EOL, 3, 'signUpLog.txt');
        Helpers::update_wallet_balance($users);
        Helpers::brand_master_order_status_messages('',$user->id,'sign_up');
        $token = $user->createToken('LaravelAuthApp')->accessToken;
        return response()->json(['token' => $token], 200);
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required',
            'password' => 'required|min:6'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $user_id = $request['email'];
        if (filter_var($user_id, FILTER_VALIDATE_EMAIL)) {
            $medium = 'email';
        } else {
            $count = strlen(preg_replace("/[^\d]/", "", $user_id));
            if ($count >= 9 && $count <= 15) {
                $medium = 'phone';
            } else {
                $errors = [];
                array_push($errors, ['code' => 'email', 'message' => 'Invalid email address or phone number']);
                return response()->json([
                    'errors' => $errors
                ], 403);
            }
        }

        $data = [
            $medium => $user_id,
            'password' => $request->password
        ];

        $user = User::where([$medium => $user_id])->first();
        $max_login_hit = Helpers::get_business_settings('maximum_login_hit') ?? 5;
        $temp_block_time = Helpers::get_business_settings('temporary_login_block_time') ?? 5; //minute

        if (isset($user)) {
            $user->temporary_token = Str::random(40);
            $user->save();

            $phone_verification = Helpers::get_business_settings('phone_verification');
            $email_verification = Helpers::get_business_settings('email_verification');
            if ($phone_verification && !$user->is_phone_verified) {
                return response()->json(['temporary_token' => $user->temporary_token], 200);
            }
            if ($email_verification && !$user->is_email_verified) {
                return response()->json(['temporary_token' => $user->temporary_token], 200);
            }

            if(isset($user->temp_block_time ) && Carbon::parse($user->temp_block_time)->diffInSeconds() <= $temp_block_time){
                $time = $temp_block_time - Carbon::parse($user->temp_block_time)->diffInSeconds();

                $errors = [];
                array_push($errors, ['code' => 'auth-001', 'message' => translate('please_try_again_after_') . CarbonInterval::seconds($time)->cascade()->forHumans()]);
                return response()->json([
                    'errors' => $errors
                ], 401);
            }

            if($user->is_active && auth()->attempt($data)){
                $token = auth()->user()->createToken('LaravelAuthApp')->accessToken;

                $user->login_hit_count = 0;
                $user->is_temp_blocked = 0;
                $user->temp_block_time = null;
                $user->updated_at = now();
                $user->save();

                return response()->json(['token' => $token], 200);
            }else{
                //login attempt check start
                if(isset($user->temp_block_time ) && Carbon::parse($user->temp_block_time)->diffInSeconds() <= $temp_block_time){
                    $time= $temp_block_time - Carbon::parse($user->temp_block_time)->diffInSeconds();

                    $errors = [];
                    array_push($errors, ['code' => 'auth-001', 'message' => translate('please_try_again_after_') . CarbonInterval::seconds($time)->cascade()->forHumans()]);
                    return response()->json([
                        'errors' => $errors
                    ], 401);

                }elseif($user->is_temp_blocked == 1 && Carbon::parse($user->temp_block_time)->diffInSeconds() >= $temp_block_time){

                    $user->login_hit_count = 0;
                    $user->is_temp_blocked = 0;
                    $user->temp_block_time = null;
                    $user->updated_at = now();
                    $user->save();

                    $errors = [];
                    array_push($errors, ['code' => 'auth-001', 'message' => "Invalid User name and Password"]);
                    return response()->json([
                        'errors' => $errors
                    ], 401);

                }elseif($user->login_hit_count >= $max_login_hit &&  $user->is_temp_blocked == 0){
                    $user->is_temp_blocked = 1;
                    $user->temp_block_time = now();
                    $user->updated_at = now();
                    $user->save();

                    $time= $temp_block_time - Carbon::parse($user->temp_block_time)->diffInSeconds();

                    $errors = [];
                    array_push($errors, ['code' => 'auth-001', 'message' => translate('too_many_attempts. please_try_again_after_'). CarbonInterval::seconds($time)->cascade()->forHumans()]);
                    return response()->json([
                        'errors' => $errors
                    ], 401);

                }else{

                    $user->login_hit_count += 1;
                    $user->save();

                    $errors = [];
                    array_push($errors, ['code' => 'auth-001', 'message' => "Invalid User name and Password"]);
                    return response()->json([
                        'errors' => $errors
                    ], 401);
                }
                //login attempt check end
            }
        } else {
            $errors = [];
            array_push($errors, ['code' => 'auth-001', 'message' => "Invalid User name and Password"]);
            return response()->json([
                'errors' => $errors
            ], 401);
        }
    }
    
    public function login_new(Request $request)
    {
         
        $login_type;
        $new_user=false;
        if(isset($request->phone)&& !empty($request->phone)){
            $login_type = 'mobile';
        }else if(isset($request->email)&& !empty($request->email)){
            $login_type = 'email';
        }
        
        
       
        if(preg_match('/^\+?\d+$/', $request->phone)){
            $user_exist_with_country = User::where(['phone' => $request->phone])->first();
            $user = User::where(['phone' => $request->phone])->Where(['country_code' => $request->country_code])->first();
            if(isset($user_exist_with_country) && !isset($user)){
                Toastr::error(translate('Invalid Country Selection..!'));
                return view('customer-view.auth.login',compact('email_or_mobile_number','country_code','telephone_codes'));
            }
            if(!isset($user) && isset($user_exist_with_country)){
                return response()->json([
                    'errors' => [['code' => 'email', 'message' => 'Invalid Country Code Selection...!']]
                ], 403);
            }
            if(!isset($user) && !isset($user_exist_with_country)){
                 $new_user=true;
            }
        }else{
            $user = User::where(['email' => $request->email,'password'=>$request->password])->first();
            if(isset($user)){
               return response()->json([
                    'errors' => [['code' => 'email', 'message' => 'Invalid Password...!']]
                ], 403);
            }else{
                $new_user=true;
            }
        }
        
          
    
        // $branch_id = $request->branch_id;
        $temporary_token = Str::random(40);
        
        if($login_type=='mobile'){
            
          $user = User::where('phone', $request->phone)->first();
          
          $user_exist_with_country = User::where(['phone' => $request->phone])->Where(['country_code' => $request->country_code])->first();
          
          if(!isset($user_exist_with_country) && isset($user)){
            //   return response()->json($user_exist_with_country);
            return response()->json([
                'errors' => [['code' => 'email', 'message' => 'Invalid Country Code Selection...!']]
            ], 403);
          }
        }else{
          $user = User::where('email', $request->email)->first();
        } 
        
    
       
        if(!isset($user)){
            if($new_user==true){
                if($login_type=='mobile'){
                     $validator = Validator::make($request->all(), [ 
                        'phone' => 'required|unique:users',
                        
                    ]);
                }else{
                    //  $validator = Validator::make($request->all(), [ 
                    //     'email' => 'required|unique:users',
                    //     'password' => [
                    //         'required',
                    //         'min:8',
                    //         'max:12',
                    //         'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/'
                    //     ]
                    // ]);
                     $validator = Validator::make($request->all(), [
                        'email' => 'required|unique:users',
                        'password' => [
                            'required',
                            'min:8',
                            'max:12',
                            'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/'
                        ]
                    ], [
                        'email.required' => 'The email address is required.',
                        'email.unique' => 'This email address is already registered.',
                        'password.required' => 'The password is required.',
                        'password.min' => 'The password must be at least 8 characters.',
                        'password.max' => 'The password must not exceed 12 characters.',
                        'password.regex' => 'The password must include an uppercase letter, a lowercase letter, a digit, and a special character.',
                    ]);
                } 
            }else{
                if($login_type=='mobile'){
                     $validator = Validator::make($request->all(), [ 
                        'phone' => 'required|unique:users',
                    ]);
                }else{
                     $validator = Validator::make($request->all(), [ 
                        'email' => 'required|unique:users',
                    ]);
                } 
            }
            
            
            if ($validator->fails()) {
                return response()->json(['errors' => Helpers::error_processor($validator)], 403);
            }
           
            if($login_type=='mobile'){
                
               
                
                $user = new User();
                $user->email = $request->phone.'@gmail.com'??'';
                $user->name = '';
                $user->f_name = '';
                $user->phone = $request->phone??'';
                $user->country_code = $request->country_code??'';
                $user->password = bcrypt($request->password);
                $user->decrypt_password = $request->password;  
                $user->user_created_by  = 'phone';
                $user->save();  
               
            }else{
               
                $user = new User();
                $user->email = $request->email??'';
                $user->name = '';
                $user->f_name = '';
                $user->password = bcrypt($request->password);
                $user->decrypt_password = $request->password;  
                $user->user_created_by  = 'email';
                $user->save();  
               
            } 
            
            
            
        }
     
        if($login_type=='mobile'){
          $user = User::where('phone', $request->phone)->first();
        }else{
          $user = User::where('email', $request->email)->first();
        } 
        
        if ($user) {
            
            if($login_type=='mobile'){
              $user_id = $request['phone'];
            }else{
              $user_id = $request['email'];
            } 
            
            // Process login for an existing user
            
             
    
            if (empty($request['country_code'])) {
                // Validate email
                if (filter_var($user_id, FILTER_VALIDATE_EMAIL)) {
                     
                    $medium = 'email';
                } else {
                      
                    return response()->json([
                        'errors' => [['code' => 'email', 'message' => 'Invalid Email']]
                    ], 403);
                }
            }
          
            if (!empty($request['country_code'])) {
                // Validate phone number
                $count = strlen(preg_replace("/[^\d]/", "", $user_id));
                
                if ($count >= 7 && $count <= 15) {
                     
                    $medium = 'phone';
                    
                } else {
                    
                    return response()->json([
                        'errors' => [['code' => 'phone', 'message' => 'Phone number must be between 7 to 15 digits']]
                    ], 403);
                }
            }
         $users = User::where('phone', $request->phone)->first();
       
         if (!$request->password) { 
                $decryptedPassword =  $users->decrypt_password;   
                $data = [
                   $medium => $user_id,  
                    'password' => $decryptedPassword,  
                ]; 
              
            }else{
               
                $data = [
                    $medium => $user_id,
                    'password' => $request->password
                ];
            }
            $user = User::where([$medium => $user_id])->first();
      
        if (isset($user) && $user->is_active && auth()->attempt($data)) {
            $user->temporary_token = Str::random(40);
            $user->save();
               
            $phone_verification = Helpers::get_business_settings('phone_verification');
            $email_verification = Helpers::get_business_settings('email_verification');
            
            if ($phone_verification && !$user->is_phone_verified) {
                return response()->json(['temporary_token' => $user->temporary_token], 200);
            }
            if ($email_verification && !$user->is_email_verified) {
                return response()->json(['temporary_token' => $user->temporary_token], 200);
            }
              
             $token = auth()->user()->createToken('LaravelAuthApp')->accessToken;
          

            return response()->json(['user' => $new_user ,'token' => $token], 200);
        }
        else {
            
            $errors = [];
            array_push($errors, ['code' => 'auth-001', 'message' => translate('Customer_not_found_or_Account_has_been_suspended')]);
            return response()->json([
                'errors' => $errors
            ], 401);
          }
        } else {
            // Create a new user if none exists
            $user = User::create([
                'f_name' => $request->f_name,
                'l_name' => $request->l_name,
                'email' => $request->email,
                'country_code' => $request->country_code,
                'phone' => $request->phone,
                'is_active' => 1,
                'password' => bcrypt($request->password),
                'decrypt_password' => $request->password,
                'temporary_token' => $temporary_token,
            ]);
    
            // External service to create customer in another system
            $prana_tenant_id = BusinessSetting::where(['type' => 'prana_tenantId'])->first()->value;
    
            if ($prana_tenant_id != null) {
                $tenantid = $prana_tenant_id;
                $user_details = User::where(['phone' => $request->phone, 'email' => $request->email])->first()->id;
                Helpers::Customer_Creation($tenantid, $loc, $user_details);
            }
    
            // Handle verification
            $phone_verification = Helpers::get_business_settings('phone_verification');
            $email_verification = Helpers::get_business_settings('email_verification');
    
            if ($phone_verification && !$user->is_phone_verified) {
                return response()->json(['temporary_token' => $temporary_token], 200);
            }
            if ($email_verification && !$user->is_email_verified) {
                return response()->json(['temporary_token' => $temporary_token], 200);
            }
    
            $token = $user->createToken('LaravelAuthApp')->accessToken;
            return response()->json(['token' => $token], 200);
        }
    }
}
