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
use App\Model\Referral; 
use App\Model\ReferEarn; 
use Illuminate\Support\Facades\File; 
use Illuminate\Support\Facades\Mail; 
use App\Model\WalletTransaction; 
use App\CPU\OrderManager; 
use App\Model\Coupon; 
use App\CPU\SMS_module; 
use App\CPU\Convert; 
use App\CPU\CustomerManager;
use Illuminate\Support\Facades\DB; 
use Illuminate\Support\Facades\Hash;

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
        Helpers::sendWhatsappTemplate($user->phone,$user->f_name);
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
    
    public function membership_register(Request $request)
    {
        error_log("[" . date('Y-m-d H:i:s') . "] membership register User: " .  json_encode($request->all()) . PHP_EOL, 3, 'signUpLog.txt');
        $validator = Validator::make($request->all(), [
            'membershipid' => 'nullable|unique:users,prompt_membership_id',
            'villageid'    => 'required',
            'fName'        => 'required',
            'lName'        => 'required',
            'phone'        => 'required|unique:users,phone',
            'address'      => 'required',
            'zipcode'  => 'required',
        ], [
            'fName.required' => 'The first name field is required.',
            'lName.required' => 'The last name field is required.',
            'phone.unique' => 'You already registered, please proceed with login.',
            'zipcode.required' => 'Zipcode is required',
            // 'zipcode.exists' => translate('Delivery_unavailable_for_this_zip_code_area')
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'errors' => Helpers::error_processor($validator)
            ], 403);
        }
        
        // Get gramsathi_id from admins table using villageid
        $gramsathiId = DB::table('admins')
            ->where('village_id', $request->villageid)
            ->value('id'); 
        
        if (!$gramsathiId) {
            return response()->json([
                'errors' => [
                    [
                        'code' => 'villageid',
                        'message' => 'Invalid village selected.'
                    ]
                ]
            ], 403);
        }
        
        // Get zipcode from gramsathi_addresses
        $gramsathiZip = DB::table('gramsathi_addresses')
            ->where('employee_id', $gramsathiId)
            ->value('zip');
        
        if (!$gramsathiZip || $gramsathiZip != $request->zipcode) {
            return response()->json([
                'errors' => [
                    [
                        'code' => 'zipcode',
                        'message' => translate('Delivery_unavailable_for_this_zip_code_area')
                    ]
                ]
            ], 403);
        }

    
        DB::beginTransaction();
    
        try {
    
            $temporary_token = Str::random(40);
    
            $user = User::create([
                'prompt_membership_id' => $request->membershipid,
                'village_id'           => $request->villageid,
                'f_name'               => $request->fName,
                'l_name'               => $request->lName,
                'phone'                => $request->phone,
                'email'                => $request->phone . '@gmail.com',
                'password'             => bcrypt('Eretail@12'),
                'decrypt_password'     => 'Eretail@12',
                'street_address'       => $request->address,
                'approval_status'      => 0,
                'is_active'            => 1,
                'zip'                  => $request->zipcode,
                'temporary_token'      => $temporary_token,
            ]);
    
            DB::table('shipping_addresses')->insert([
                'customer_id' => $user->id,
                'address'     => $request->address,
                'landmark'    => $request->landmark ?? '',
                'village_id'  => $request->villageid,
                'zip'         => $request->zipcode,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
    
            DB::commit();
            
            error_log("[" . date('Y-m-d H:i:s') . "]  Member Signup: " . json_encode($user) . PHP_EOL, 3, 'signUpLog.txt');
            $notifySent = CustomerManager::sendCustomerNotification(
                        "New Customer Created",
                        "New Customer on boarded, Check Please."
                    );
            $token = $user->createToken('LaravelAuthApp')->accessToken;
 
            return response()->json([
                'message' => 'Your registration has been successfully completed. Your account is pending approval. Once approved, we will notify you.',
                'token' => $token
            ], 200);
    
        } catch (\Exception $e) {
    
            DB::rollBack();
    
            return response()->json([
                'message' => 'Registration failed',
                'error'   => $e->getMessage()
            ], 500);
        }
    }


    
    public function welcome_whatsapp(Request $request)
    {
        return $request;
        Helpers::sendWhatsappTemplate($users);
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
    
    // public function login_new(Request $request)
    // {
         
    //     $login_type;
    //     $new_user=false;
    //     if(isset($request->phone)&& !empty($request->phone)){
    //         $login_type = 'mobile';
    //     }else if(isset($request->email)&& !empty($request->email)){
    //         $login_type = 'email';
    //     }
        
        
       
    //     if(preg_match('/^\+?\d+$/', $request->phone)){
    //         $user_exist_with_country = User::where(['phone' => $request->phone])->first();
    //         $user = User::where(['phone' => $request->phone])->Where(['country_code' => $request->country_code])->first();
    //         if(isset($user_exist_with_country) && !isset($user)){
    //             Toastr::error(translate('Invalid Country Selection..!'));
    //             return view('customer-view.auth.login',compact('email_or_mobile_number','country_code','telephone_codes'));
    //         }
    //         if(!isset($user) && isset($user_exist_with_country)){
    //             return response()->json([
    //                 'errors' => [['code' => 'email', 'message' => 'Invalid Country Code Selection...!']]
    //             ], 403);
    //         }
    //         if(!isset($user) && !isset($user_exist_with_country)){
    //              $new_user=true;
    //         }
    //     }else{
    //         $user = User::where(['email' => $request->email,'password'=>$request->password])->first();
    //         if(isset($user)){
    //           return response()->json([
    //                 'errors' => [['code' => 'email', 'message' => 'Invalid Password...!']]
    //             ], 403);
    //         }else{
    //             $new_user=true;
    //         }
    //     }
        
          
    
    //     // $branch_id = $request->branch_id;
    //     $temporary_token = Str::random(40);
        
    //     if($login_type=='mobile'){
            
    //       $user = User::where('phone', $request->phone)->first();
          
    //       $user_exist_with_country = User::where(['phone' => $request->phone])->Where(['country_code' => $request->country_code])->first();
          
    //       if(!isset($user_exist_with_country) && isset($user)){
    //         //   return response()->json($user_exist_with_country);
    //         return response()->json([
    //             'errors' => [['code' => 'email', 'message' => 'Invalid Country Code Selection...!']]
    //         ], 403);
    //       }
    //     }else{
    //       $user = User::where('email', $request->email)->first();
    //     } 
        
    
       
    //     if(!isset($user)){
    //         if($new_user==true){
    //             if($login_type=='mobile'){
    //                  $validator = Validator::make($request->all(), [ 
    //                     'phone' => 'required|unique:users',
                        
    //                 ]);
    //             }else{
    //                 //  $validator = Validator::make($request->all(), [ 
    //                 //     'email' => 'required|unique:users',
    //                 //     'password' => [
    //                 //         'required',
    //                 //         'min:8',
    //                 //         'max:12',
    //                 //         'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/'
    //                 //     ]
    //                 // ]);
    //                  $validator = Validator::make($request->all(), [
    //                     'email' => 'required|unique:users',
    //                     'password' => [
    //                         'required',
    //                         'min:8',
    //                         'max:12',
    //                         'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/'
    //                     ]
    //                 ], [
    //                     'email.required' => 'The email address is required.',
    //                     'email.unique' => 'This email address is already registered.',
    //                     'password.required' => 'The password is required.',
    //                     'password.min' => 'The password must be at least 8 characters.',
    //                     'password.max' => 'The password must not exceed 12 characters.',
    //                     'password.regex' => 'The password must include an uppercase letter, a lowercase letter, a digit, and a special character.',
    //                 ]);
    //             } 
    //         }else{
    //             if($login_type=='mobile'){
    //                  $validator = Validator::make($request->all(), [ 
    //                     'phone' => 'required|unique:users',
    //                 ]);
    //             }else{
    //                  $validator = Validator::make($request->all(), [ 
    //                     'email' => 'required|unique:users',
    //                 ]);
    //             } 
    //         }
            
            
    //         if ($validator->fails()) {
    //             return response()->json(['errors' => Helpers::error_processor($validator)], 403);
    //         }
           
    //         if($login_type=='mobile'){
                
               
                
    //             $user = new User();
    //             $user->email = $request->phone.'@gmail.com'??'';
    //             $user->name = '';
    //             $user->f_name = '';
    //             $user->phone = $request->phone??'';
    //             $user->country_code = $request->country_code??'';
    //             $user->password = bcrypt($request->password);
    //             $user->decrypt_password = $request->password;  
    //             $user->user_created_by  = 'phone';
    //             $user->save();  
               
    //         }else{
               
    //             $user = new User();
    //             $user->email = $request->email??'';
    //             $user->name = '';
    //             $user->f_name = '';
    //             $user->password = bcrypt($request->password);
    //             $user->decrypt_password = $request->password;  
    //             $user->user_created_by  = 'email';
    //             $user->save();  
               
    //         } 
            
            
            
    //     }
     
    //     if($login_type=='mobile'){
    //       $user = User::where('phone', $request->phone)->first();
    //     }else{
    //       $user = User::where('email', $request->email)->first();
    //     } 
        
    //     if ($user) {
            
    //         if($login_type=='mobile'){
    //           $user_id = $request['phone'];
    //         }else{
    //           $user_id = $request['email'];
    //         } 
            
    //         // Process login for an existing user
            
             
    
    //         if (empty($request['country_code'])) {
    //             // Validate email
    //             if (filter_var($user_id, FILTER_VALIDATE_EMAIL)) {
                     
    //                 $medium = 'email';
    //             } else {
                      
    //                 return response()->json([
    //                     'errors' => [['code' => 'email', 'message' => 'Invalid Email']]
    //                 ], 403);
    //             }
    //         }
          
    //         if (!empty($request['country_code'])) {
    //             // Validate phone number
    //             $count = strlen(preg_replace("/[^\d]/", "", $user_id));
                
    //             if ($count >= 7 && $count <= 15) {
                     
    //                 $medium = 'phone';
                    
    //             } else {
                    
    //                 return response()->json([
    //                     'errors' => [['code' => 'phone', 'message' => 'Phone number must be between 7 to 15 digits']]
    //                 ], 403);
    //             }
    //         }
    //      $users = User::where('phone', $request->phone)->first();
       
    //      if (!$request->password) { 
    //             $decryptedPassword =  $users->decrypt_password;   
    //             $data = [
    //               $medium => $user_id,  
    //                 'password' => $decryptedPassword,  
    //             ]; 
              
    //         }else{
               
    //             $data = [
    //                 $medium => $user_id,
    //                 'password' => $request->password
    //             ];
    //         }
    //         $user = User::where([$medium => $user_id])->first();
      
    //     if (isset($user) && $user->is_active && auth()->attempt($data)) {
    //         $user->temporary_token = Str::random(40);
    //         $user->save();
               
    //         $phone_verification = Helpers::get_business_settings('phone_verification');
    //         $email_verification = Helpers::get_business_settings('email_verification');
            
    //         if ($phone_verification && !$user->is_phone_verified) {
    //             return response()->json(['temporary_token' => $user->temporary_token], 200);
    //         }
    //         if ($email_verification && !$user->is_email_verified) {
    //             return response()->json(['temporary_token' => $user->temporary_token], 200);
    //         }
              
    //          $token = auth()->user()->createToken('LaravelAuthApp')->accessToken;
          

    //         return response()->json(['user' => $new_user ,'token' => $token], 200);
    //     }
    //     else {
            
    //         $errors = [];
    //         array_push($errors, ['code' => 'auth-001', 'message' => translate('Customer_not_found_or_Account_has_been_suspended')]);
    //         return response()->json([
    //             'errors' => $errors
    //         ], 401);
    //       }
    //     } else {
    //         // Create a new user if none exists
    //         $user = User::create([
    //             'f_name' => $request->f_name,
    //             'l_name' => $request->l_name,
    //             'email' => $request->email,
    //             'country_code' => $request->country_code,
    //             'phone' => $request->phone,
    //             'is_active' => 1,
    //             'password' => bcrypt($request->password),
    //             'decrypt_password' => $request->password,
    //             'temporary_token' => $temporary_token,
    //         ]);
    
    //         // External service to create customer in another system
    //         $prana_tenant_id = BusinessSetting::where(['type' => 'prana_tenantId'])->first()->value;
    
    //         if ($prana_tenant_id != null) {
    //             $tenantid = $prana_tenant_id;
    //             $user_details = User::where(['phone' => $request->phone, 'email' => $request->email])->first()->id;
    //             Helpers::Customer_Creation($tenantid, $loc, $user_details);
    //         }
    
    //         // Handle verification
    //         $phone_verification = Helpers::get_business_settings('phone_verification');
    //         $email_verification = Helpers::get_business_settings('email_verification');
    
    //         if ($phone_verification && !$user->is_phone_verified) {
    //             return response()->json(['temporary_token' => $temporary_token], 200);
    //         }
    //         if ($email_verification && !$user->is_email_verified) {
    //             return response()->json(['temporary_token' => $temporary_token], 200);
    //         }
    
    //         $token = $user->createToken('LaravelAuthApp')->accessToken;
    //         return response()->json(['token' => $token], 200);
    //     }
    // }
    
    public function login_new(Request $request){
        $login_mode = $request->input('login_type_mode'); // "otp" or "password"
        if ($login_mode == 'otp') {
            return $this->login_new_otp($request);
        } else {
            return $this->login_new_email_or_phone($request);
        }
    }
    

    public function login_new_email_or_phone(Request $request)
    {
        try {
             
            $login_type = null;
            $new_user = false;
    
            // Determine login type
            if (!empty($request->phone)) {
                $login_type = 'mobile';
            } elseif (!empty($request->email)) {
                $login_type = 'email';
            }
           
            // Validate mobile login and user existence
            if ($login_type === 'mobile' && preg_match('/^\+?\d+$/', $request->phone)) {
                $user_exist_with_country = User::where('phone', $request->phone)->first();
                $user = User::where('phone', $request->phone)->where('country_code', $request->country_code)->first();
    
                if ($user_exist_with_country && !$user) {
                    return response()->json([
                        'errors' => [['code' => 'phone', 'message' => 'Invalid Country Code Selection...!']]
                    ], 403);
                }
    
                if (!$user && !$user_exist_with_country) {
                    $new_user = true;
                }
            } else if ($login_type === 'email') {
              
                $user = User::where('email', $request->email)->first();
                
                if (!$user) {
                    $new_user = true;
                } 
                elseif (!Hash::check($request->password, $user->password)) {
                    return response()->json([
                        'errors' => [['code' => 'email', 'message' => 'Invalid Password...!']]
                    ], 403);
                }
            }
     
            $temporary_token = Str::random(40);
    
            // Validate new user
            if (!isset($user)) {
                
                $rules = [];
                $messages = [];
    
                if ($login_type === 'mobile') {
                    $rules['phone'] = 'required|unique:users';
                } else {
                    $rules['email'] = 'required|unique:users';
                    $rules['password'] = [
                        'required', 'min:8', 'max:12',
                        'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/'
                    ];
    
                    $messages = [
                        'email.required' => 'The email address is required.',
                        'email.unique' => 'This email address is already registered.',
                        'password.required' => 'The password is required.',
                        'password.min' => 'The password must be at least 8 characters.',
                        'password.max' => 'The password must not exceed 12 characters.',
                        'password.regex' => 'The password must include an uppercase letter, a lowercase letter, a digit, and a special character.',
                    ];
                }
                
                $validator = Validator::make($request->all(), $rules, $messages);
    
                if ($validator->fails()) {
                    return response()->json(['errors' => Helpers::error_processor($validator)], 403);
                }
               
                // Create new user
                $user = new User();
                $user->email = $login_type === 'mobile' ? ($request->phone . '@gmail.com') : $request->email;
                $user->name = '';
                $user->f_name = '';
                $user->phone = $request->phone ?? '';
                $user->country_code = $request->country_code;
                $user->referral_code = $request->referral_code;
                $user->referral_customer_id = $request->referral_customer_id;
                $user->password = bcrypt($request->password);
                $user->decrypt_password = $request->password;
                $user->user_created_by = $login_type;
                $user->save();
                
                
    
                // Handle referral
                $referralResponse = $this->handleReferral($request, $user);
                if ($referralResponse instanceof \Illuminate\Http\JsonResponse) {
                    //return $referralResponse;
                }
            }
    
            // Process login
            $medium = $login_type === 'mobile' ? 'phone' : 'email';
            $user_id = $request->$medium;
    
            if (!$request->password && isset($user->decrypt_password)) {
                $request->merge(['password' => $user->decrypt_password]);
            }
    
            if (auth()->attempt([$medium => $user_id, 'password' => $request->password])) {
                $user->temporary_token = $temporary_token;
                $user->save();
    
                $phone_verification = Helpers::get_business_settings('phone_verification');
                $email_verification = Helpers::get_business_settings('email_verification');
    
                if (($phone_verification && !$user->is_phone_verified) ||
                    ($email_verification && !$user->is_email_verified)) {
                    return response()->json(['temporary_token' => $user->temporary_token], 200);
                }
    
                $token = $user->createToken('LaravelAuthApp')->accessToken;
                return response()->json(['user' => $new_user, 'token' => $token], 200);
            } else {
                return response()->json([
                    'errors' => [['code' => 'auth-001', 'message' => 'Invalid email address or phone number']]
                ], 401);
            }
        } catch (\Exception $e) {
            \Log::error('Login Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Something went wrong during login. Please try again later.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    
    
    public function login_new_otp(Request $request)
    {
        try {
            $login_type = null;

            if (!empty($request->phone)) {
                $login_type = 'mobile';
            } elseif (!empty($request->email)) {
                $login_type = 'email';
            } else {
                return response()->json(['errors' => [['message' => 'Email or phone is required.']]], 422);
            }

            // $user = $login_type === 'mobile'
            //     ? User::where('phone', $request->phone)->first()
            //     : User::where('email', $request->email)->first();
            if ($login_type === 'mobile') {

                $inputPhone = preg_replace('/\D/', '', $request->phone);
            
                $formattedPhone = '+91' . $inputPhone;
            
                $user = User::where(function ($q) use ($inputPhone, $formattedPhone) {
                    $q->where('phone', $formattedPhone)                     // +919876543210
                      ->orWhere('phone', $inputPhone)                      // 9876543210
                      ->orWhere('phone', '91' . $inputPhone)               // 919876543210
                      ->orWhereRaw("RIGHT(phone, 10) = ?", [$inputPhone]); // last 10 digits match
                })->first();
            
            }
            else {
                $user = User::where('email', $request->email)->first();
            }

            error_log("[" . date('Y-m-d H:i:s') . "] Singup User: " . json_encode($user) . PHP_EOL, 3, 'signUpLog.txt');
            

            if (!$user) {
                $validator = Validator::make($request->all(), [
                    $login_type === 'mobile' ? 'phone' : 'email' => 'required|unique:users',
                ]);

                if ($validator->fails()) {
                    return response()->json(['errors' => $validator->errors()], 422);
                }

                $user = new User();
                if ($login_type === 'mobile') {
                    $user->phone = $request->phone;
                    $user->email = $request->phone . '@auto.com';
                    $user->user_created_by = 'phone';
                } else {
                    $user->email = $request->email;
                    $user->user_created_by = 'email';
                }
                $user->password = bcrypt(Str::random(10));
                $user->decrypt_password = null;
                $user->temporary_token = Str::random(40);
                $user->save();
                
                // Handle referral
                $referralResponse = $this->handleReferral($request, $user);
                if ($referralResponse instanceof \Illuminate\Http\JsonResponse) {
                    return $referralResponse;
                }
            } else {
                $user->temporary_token = Str::random(40);
                $user->save();
            }
         
            $temporary_token = $user->temporary_token;
            $otp = rand(1000, 9999);
           
            DB::table('phone_or_email_verifications')->updateOrInsert(
                ['phone_or_email' => $login_type == 'mobile' ? $user->phone : $user->email],
                ['token' => $otp, 'created_at' => now(), 'updated_at' => now()]
            );

            if ($login_type == 'mobile') {
                //SMS_module::send($user->phone, $otp);
                return response()->json(['temporary_token' => $temporary_token, 'message' => 'OTP sent to phone'], 200);
            }
       
            $emailServices_smtp = Helpers::get_business_settings('mail_config');
            
            if ($emailServices_smtp['status'] == 0) {
                $emailServices_smtp = Helpers::get_business_settings('mail_config_sendgrid');
            }
           
            if ($emailServices_smtp['status'] == 1) {
                Mail::to($user->email)->send(new \App\Mail\EmailVerification($otp));
                $response = translate('check_your_email');
            } else {
                $response = translate('email_failed');
            }

            return response()->json(['temporary_token' => $temporary_token, 'message' => $response], 200);

        } catch (\Exception $e) {
            return response()->json(['errors' => [['message' => 'Something went wrong.', 'details' => $e->getMessage()]]], 200);
        }
    }
    
    // public function handleReferral($request, $user)
    // {
    //     try {
    //         if ($request->referral_code) {
    
    //             $referEarn = ReferEarn::where([
    //                 'referral_code' => $request->referral_code,
    //                 'user_type' => 'referee'
    //             ])
    //             ->whereDate('start_date', '<=', now())
    //             ->whereDate('end_date', '>=', now())
    //             ->first();
    
    //              if (!$referEarn) {
    //                 return response()->json([
    //                     'status'  => 'error',
    //                     'message' => 'Invalid referral code.'
    //                 ], 422); // Unprocessable Entity
    //             }
    
    //               // ✅ Validate referral usage limit
    //             $currentReferralCount = Referral::where('referral_code', $request->referral_code)->count();
    //             if (!is_null($referEarn->max_referral_count) && $currentReferralCount >= $referEarn->max_referral_count) {
    //                 return response()->json([
    //                     'status'  => 'error',
    //                     'message' => 'Referral code usage limit reached.'
    //                 ], 422);
    //             }
                
    //             $referral = new Referral(); 
    //             $referral->referrer_user_id = $request->referral_customer_id;
    //             $referral->referee_user_id  = $user->id;
    //             $referral->referral_code    = $referEarn->referral_code;
    //             $referral->reward_type      = $referEarn->referree_type;
    
    //             switch ($referEarn->referree_type) {
    //                 case 'wallet_credit':
    //                     $referral->reward_value = $referEarn->wallet_credit_amount;
    //                     break;
    //                 case 'discount_coupon':
    //                     $referral->reward_value = $referEarn->discount_value;
    //                     break;
    //                 case 'free_product':
    //                     $referral->reward_value = $referEarn->free_product_ids;
    //                     break;
    //                 default:
    //                     $referral->reward_value = '';
    //             }
    
    //             $referral->save();
    //             File::append(storage_path('logs/referral-log.txt'), now() . " - Referral Saved: " . json_encode($referral->toArray()) . PHP_EOL);
    //             $randomCode = strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8));
    //             if ($referral->reward_type == 'wallet_credit') {
    //                 $current_wallet = $user->wallet_balance ?? 0;
    //                 $reward_value = $referral->reward_value;
    //                 $new_wallet_balance = $current_wallet + $reward_value;
    
    //                 User::where('id', $user->id)->update(['wallet_balance' => $new_wallet_balance]);
                    
    //                 File::append(storage_path('logs/referral-log.txt'), now() . " - Wallet Updated for User ID {$user->id}: New Balance = $new_wallet_balance" . PHP_EOL);
    
    //                 $transactionData = [
    //                     'user_id' => $user->id,
    //                     'transaction_id' => OrderManager::gen_unique_id(),
    //                     'credit' => $reward_value,
    //                     'debit' => 0.00,
    //                     'admin_bonus' => 0.00,
    //                     'balance' => $new_wallet_balance,
    //                     'transaction_type' => 'add_wallet',
    //                     'reference' => 'refer_and_earn',
    //                     'created_at' => now(),
    //                     'updated_at' => now(),
    //                 ];
    
    //                 WalletTransaction::create($transactionData);
    //                 File::append(storage_path('logs/referral-log.txt'), now() . " - WalletTransaction Created: " . json_encode($transactionData) . PHP_EOL);
    //             }
    
    //             if ($referral->reward_type == 'free_delivery_voucher') {
    //                 $coupon = new Coupon();
    //                 $coupon->coupon_type = 'free_delivery';
    //                 $coupon->title = 'free_delivery_voucher';
    //                 $coupon->code = $randomCode;
    //                 $coupon->start_date = $referEarn->start_date;
    //                 $coupon->expire_date = $referEarn->end_date;
    //                 $coupon->status = 1;
    //                 $coupon->min_purchase = Convert::usd($referEarn->minimum_order_amount);
    //                 $coupon->coupon_bearer = 'inhouse';
    //                 $coupon->seller_id = null;
    //                 $coupon->customer_id = $user->id;
    //                 $coupon->limit = 1;
    //                 $coupon->save();
    
    //                 File::append(storage_path('logs/referral-log.txt'), now() . " - Free Delivery Coupon Created: " . json_encode($coupon->toArray()) . PHP_EOL);
    //             }
    
    //             if ($referral->reward_type == 'discount_coupon') {
    //                 $discount_type = $referEarn->discount_type === 'flat' ? 'amount' : 'percentage';
    
    //                 $coupon = new Coupon();
    //                 $coupon->coupon_type = 'discount_on_purchase';
    //                 $coupon->title = 'discount_coupon';
    //                 $coupon->code = $randomCode;
    //                 $coupon->start_date = $referEarn->start_date;
    //                 $coupon->expire_date = $referEarn->end_date;
    //                 $coupon->status = 1;
    //                 $coupon->min_purchase = Convert::usd($referEarn->minimum_order_amount);
    //                 $coupon->coupon_bearer = 'inhouse';
    //                 $coupon->seller_id = null;
    //                 $coupon->customer_id = $user->id;
    //                 $coupon->limit = 1;
    //                 $coupon->discount_type = $discount_type; 
    //                 $coupon->discount = $discount_type === 'amount' ? Convert::usd($referEarn->discount_value) : $referEarn['discount'];
    //                 $coupon->max_discount = '1000';
    //                 $coupon->save();
    
    //                 File::append(storage_path('logs/referral-log.txt'), now() . " - Discount Coupon Created: " . json_encode($coupon->toArray()) . PHP_EOL);
    //             }
    //         }
    //     } catch (\Exception $ex) {
    //         File::append(storage_path('logs/referral-log.txt'), now() . ' - Referral Error: ' . $ex->getMessage() . PHP_EOL);
    
    //         // Return the error to the frontend
    //         return response()->json([
    //             'status'  => 'error',
    //             'message' => 'Referral Error: ' . $ex->getMessage(),
    //         ], 500);
    //     }
    // }
    
    public function handleReferral($request, $user)
    {
        File::append(storage_path('logs/referral-log.txt'), "\n===== REFERRAL PROCESS START : ".now()." =====\n");
    
        try {
    
            if (!$request->referral_code) {
                File::append(storage_path('logs/referral-log.txt'), "No referral code provided.\n");
                return; // nothing to do
            }
    
            File::append(storage_path('logs/referral-log.txt'), "Referral Code: {$request->referral_code}\n");
            File::append(storage_path('logs/referral-log.txt'), "Referral Customer ID: {$request->referral_customer_id}\n");
    
            // ============================
            // 1. Validate Referral Campaign
            // ============================
            $referEarn = ReferEarn::where([
                    'referral_code' => $request->referral_code,
                    'user_type'     => 'referee'
                ])
                ->whereDate('start_date', '<=', now())
                ->whereDate('end_date', '>=', now())
                ->first();
                
            $referEarnTwo = ReferEarn::where([
                    'referral_code' => $request->referral_code,
                    'user_type'     => 'referrer'
                ])
                ->whereDate('start_date', '<=', now())
                ->whereDate('end_date', '>=', now())
                ->first();
    
            if (!$referEarn) {
                File::append(storage_path('logs/referral-log.txt'), "ERROR: Invalid referral code\n");
    
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Invalid referral code.'
                ], 422);
            }
    
            File::append(storage_path('logs/referral-log.txt'), "Referral code validated.\n");
    
            // ============================
            // 2. Validate Referral Usage Limit
            // ============================
            $currentReferralCount = Referral::where('referral_code', $request->referral_code)->where('referrer_user_id',$request->referral_customer_id)->count();
    
            File::append(storage_path('logs/referral-log.txt'), "Current referral usage: $currentReferralCount / Max: {$referEarnTwo->max_referrals_per_customer}\n");
    
            if (!is_null($referEarnTwo->max_referrals_per_customer)
                && $currentReferralCount >= $referEarnTwo->max_referrals_per_customer) 
            {
                File::append(storage_path('logs/referral-log.txt'), "ERROR: Referral usage limit reached.\n");
    
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Referral code usage limit reached.'
                ], 422);
            }
    
            // ============================
            // 3. Create Referral Entry
            // ============================
            $referral = new Referral();
            $referral->referrer_user_id = $request->referral_customer_id;
            $referral->referee_user_id  = $user->id;
            $referral->referral_code    = $referEarn->referral_code;
            $referral->reward_type      = $referEarn->referree_type;
    
            switch ($referEarn->referree_type) {
                case 'wallet_credit':
                    $referral->reward_value = $referEarn->wallet_credit_amount;
                    break;
    
                case 'discount_coupon':
                    $referral->reward_value = $referEarn->discount_value;
                    break;
    
                case 'free_product':
                    $referral->reward_value = $referEarn->free_product_ids;
                    break;
    
                default:
                    $referral->reward_value = '';
            }
    
            $referral->save();
    
            File::append(storage_path('logs/referral-log.txt'), "Referral Saved: ".json_encode($referral->toArray())."\n");
    
            // Random Code (used for coupons)
            $randomCode = strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8));
    
            // ============================
            // 4. WALLET CREDIT
            // ============================
            if ($referral->reward_type == 'wallet_credit') 
            {
                $current_wallet = $user->wallet_balance ?? 0;
                $reward_value   = $referral->reward_value;
                $new_wallet     = $current_wallet + $reward_value;
    
                User::where('id', $user->id)->update(['wallet_balance' => $new_wallet]);
    
                File::append(storage_path('logs/referral-log.txt'),
                    "Wallet Updated: User {$user->id}, Old: $current_wallet, Added: $reward_value, New: $new_wallet\n"
                );
    
                WalletTransaction::create([
                    'user_id'          => $user->id,
                    'transaction_id'   => OrderManager::gen_unique_id(),
                    'credit'           => $reward_value,
                    'debit'            => 0.00,
                    'admin_bonus'      => 0.00,
                    'balance'          => $new_wallet,
                    'transaction_type' => 'add_wallet',
                    'reference'        => 'refer_and_earn',
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
    
                File::append(storage_path('logs/referral-log.txt'), "WalletTransaction created.\n");
            }
    
            // ============================
            // 5. FREE DELIVERY VOUCHER
            // ============================
            if ($referral->reward_type == 'free_delivery_voucher') 
            {
                $coupon = new Coupon();
                $coupon->coupon_type = 'free_delivery';
                $coupon->title       = $referEarn->title ?? 'free_delivery_voucher';
                $coupon->code        = $randomCode;
                $coupon->start_date  = $referEarn->start_date;
                $coupon->expire_date = $referEarn->end_date;
                $coupon->status      = 1;
                $coupon->min_purchase = Convert::usd($referEarn->minimum_order_amount);
                $coupon->coupon_bearer = 'inhouse';
                $coupon->customer_id = $user->id;
                $coupon->limit       = 1;
                $coupon->save();
    
                File::append(storage_path('logs/referral-log.txt'),
                    "Free Delivery Coupon Created: ".json_encode($coupon->toArray())."\n"
                );
            }
    
            // ============================
            // 6. DISCOUNT COUPON
            // ============================
            if ($referral->reward_type == 'discount_coupon') 
            {
                $discountType = $referEarn->discount_type === 'flat' ? 'amount' : 'percentage';
    
                $coupon = new Coupon();
                $coupon->coupon_type  = 'discount_on_purchase';
                $coupon->title        = $referEarn->title ?? 'discount_coupon';
                $coupon->code         = $randomCode;
                $coupon->start_date   = $referEarn->start_date;
                $coupon->expire_date  = $referEarn->end_date;
                $coupon->status       = 1;
                $coupon->min_purchase = Convert::usd($referEarn->minimum_order_amount);
                $coupon->coupon_bearer = 'inhouse';
                $coupon->customer_id  = $user->id;
                $coupon->limit        = 1;
                $coupon->discount_type = $discountType;
    
                $coupon->discount = $discountType === 'amount'
                    ? Convert::usd($referEarn->discount_value)
                    : $referEarn->discount_percentage;
    
                $coupon->max_discount = 1000;
                $coupon->save();
    
                File::append(storage_path('logs/referral-log.txt'),
                    "Discount Coupon Created: ".json_encode($coupon->toArray())."\n"
                );
            }
    
            File::append(storage_path('logs/referral-log.txt'), "===== REFERRAL PROCESS END =====\n\n");
    
        } catch (\Exception $ex) {
    
            File::append(
                storage_path('logs/referral-log.txt'),
                "ERROR: ".$ex->getMessage()." at ".$ex->getFile().":".$ex->getLine()."\n"
            );
    
            return response()->json([
                'status'  => 'error',
                'message' => 'Referral Error: '.$ex->getMessage(),
            ], 500);
        }
    }

}
