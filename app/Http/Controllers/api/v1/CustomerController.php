<?php

namespace App\Http\Controllers\api\v1;

use App\CPU\CustomerManager;
use App\CPU\Helpers;
use App\CPU\ImageManager;
use App\Http\Controllers\Controller;
use App\Model\DeliveryCountryCode;
use App\Model\DeliveryZipCode;
use App\Model\CancellationReason;
use App\Model\Order;
use App\Model\OrderDetail;
use App\Model\ShippingAddress;
use App\Model\SupportTicket;
use App\Model\SupportReason;
use App\Model\SupportTicketConv;
use App\Model\Wishlist;
use App\Traits\CommonTrait;
use App\User;
use App\Model\Cart;
use App\Model\Coupon;
use App\Model\CorporateUser;
use App\Model\CartShipping;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;
use function App\CPU\translate;
use App\Model\Product;
use App\Model\OrderValuePromo;
use App\Model\DeletedFreeProduct;
use App\Model\Announcement; 
use Illuminate\Support\Arr;     
use App\Model\ReplacementReason;
use App\Model\ReferEarn;
use App\Model\Referral;
use App\Model\Review;
use App\Model\Village;
use App\CPU\sms_module;
use App\Model\Area;

class CustomerController extends Controller
{
    use CommonTrait;
    public function info(Request $request)
    {
        return response()->json($request->user(), 200);
    }
    
   public function prompt_user_info(Request $request)
    {
        $request->validate([
            'mobile' => 'required|digits_between:6,15',
        ]);
    
        try {
            $user = User::where('phone', $request->mobile)->first();
    
            if (!$user) {
                return response()->json([
                    'status' => false,
                    'user' => [],
                    'token' => '',
                    'message' => 'User not found.',
                ], 200);
            }
            $token = $user->createToken('LaravelAuthApp')->accessToken;
            return response()->json([
                'status' => true,
                'user' => $user,
                'token' => $token,
                'message' => 'success'
            ], 200);
    
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'user' => [],
                'token' => '',
                'message' => 'Something went wrong.',
            ], 500);
        }
    }
    
    
    public function sendOtp(Request $request)
    {
        $request->validate([
            'mobile' => 'required|digits_between:6,15',
        ]);
    
        try {
            // Normalize phone number
            $inputPhone = preg_replace('/\D/', '', $request->mobile);
            $formattedPhone = '+91' . $inputPhone;
    
            // Find user with flexible phone matching
            $user = User::where(function ($q) use ($inputPhone, $formattedPhone) {
                $q->where('phone', $formattedPhone)        // +919876543210
                  ->orWhere('phone', $inputPhone)         // 9876543210
                  ->orWhere('phone', '91' . $inputPhone)  // 919876543210
                  ->orWhereRaw('RIGHT(phone, 10) = ?', [$inputPhone]);
            })->first();
    
            // Generate OTP & temporary token
            $otp = random_int(1000, 9999);
            $temporaryToken = Str::random(40);
            $sentmsg = CustomerManager::sendOtpWhatsapp($request->mobile, $otp);
            // Update user token only if user exists
            if ($user) {
                $user->update([
                    'temporary_token' => $temporaryToken,
                ]);
            }
    
            // Store or update OTP
            DB::table('phone_or_email_verifications')->updateOrInsert(
                ['phone_or_email' => $formattedPhone],
                [
                    'token'      => $otp,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
    
            return response()->json([
                'status'          => true,
                'temporary_token' => $temporaryToken,
                'message'         => 'OTP sent to phone',
            ], 200);
    
        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Something went wrong.',
            ], 500);
        }
    }
    
    
    // public function validateOtp(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'mobile'    => 'required|digits_between:6,15',
    //         'otp'       => 'required|digits:4',
    //         'temptoken' => 'required|string',
    //     ]);
        
    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status'  => false,
    //             'message' => $validator->errors()->first(),
    //             'errors'  => $validator->errors(),
    //         ], 422);
    //     }

    
    //     try {
    //         // Normalize phone
    //         $inputPhone = preg_replace('/\D/', '', $request->mobile);
    //         $formattedPhone = '+91' . $inputPhone;
    
    //         // Find user by temporary token + phone
    //         $user = User::where('temporary_token', $request->temptoken)
    //             ->where(function ($q) use ($inputPhone, $formattedPhone) {
    //                 $q->where('phone', $formattedPhone)
    //                   ->orWhere('phone', $inputPhone)
    //                   ->orWhere('phone', '91' . $inputPhone)
    //                   ->orWhereRaw('RIGHT(phone, 10) = ?', [$inputPhone]);
    //             })
    //             ->first();
    
    //         if (!$user) {
    //             return response()->json([
    //                 'status'  => false,
    //                 'message' => 'Invalid session or user not found',
    //             ], 401);
    //         }
    
    //         // Verify OTP
    //         $otpRecord = DB::table('phone_or_email_verifications')
    //             ->where('phone_or_email', $formattedPhone)
    //             ->where('token', $request->otp)
    //             ->first();
    
    //         if (!$otpRecord) {
    //             return response()->json([
    //                 'status'  => false,
    //                 'message' => 'Invalid OTP',
    //             ], 401);
    //         }
    
    //         // (Optional) OTP expiry check
    //         // if (Carbon::parse($otpRecord->updated_at)->addMinutes(5)->isPast()) {
    //         //     return response()->json([
    //         //         'status' => false,
    //         //         'message' => 'OTP expired',
    //         //     ], 401);
    //         // }
    //         $authToken = $request->temptoken ?? Str::random(40);
    //         if($user){
    //              // Generate auth token
    //             $authToken = $user->createToken('LaravelAuthApp')->accessToken;
        
    //             // Cleanup
    //             $user->update(['temporary_token' => null]);
    //         }
            
    //         DB::table('phone_or_email_verifications')
    //             ->where('phone_or_email', $formattedPhone)
    //             ->delete();
    
    //         return response()->json([
    //             'status' => true,
    //             'message' => 'OTP verified successfully',
    //             'token' => $authToken,
    //             'user' => $user,
    //         ], 200);
    
    //     } catch (\Throwable $e) {
    //         return response()->json([
    //             'status'  => false,
    //             'message' => 'Something went wrong. Please try again.',
    //         ], 500);
    //     }
    // }

    public function validateOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobile'    => 'required|digits_between:6,15',
            'otp'       => 'required|digits:4',
            'temptoken' => 'required|string',
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }
    
        try {
            // Normalize phone
            $inputPhone     = preg_replace('/\D/', '', $request->mobile);
            $formattedPhone = '+91' . $inputPhone;
    
            // ✅ STEP 1: Verify OTP FIRST
            $otpRecord = DB::table('phone_or_email_verifications')
                ->where('phone_or_email', $formattedPhone)
                ->where('token', $request->otp)
                ->first();
    
            if (!$otpRecord) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Invalid OTP',
                ], 401);
            }
    
            // ✅ STEP 2: Try to find user (OPTIONAL)
            $user = User::where('temporary_token', $request->temptoken)
                ->where(function ($q) use ($inputPhone, $formattedPhone) {
                    $q->where('phone', $formattedPhone)
                      ->orWhere('phone', $inputPhone)
                      ->orWhere('phone', '91' . $inputPhone)
                      ->orWhereRaw('RIGHT(phone, 10) = ?', [$inputPhone]);
                })
                ->first();
    
            $authToken = '';
    
            // ✅ STEP 3: If user exists → create auth token
            if ($user) {
                $authToken = $user->createToken('LaravelAuthApp')->accessToken;
    
                // Cleanup temp token
                $user->update(['temporary_token' => null]);
            }
    
            // ✅ STEP 4: Delete OTP after verification
            DB::table('phone_or_email_verifications')
                ->where('phone_or_email', $formattedPhone)
                ->delete();
    
            // ✅ STEP 5: Always return success
            return response()->json([
                'status'  => true,
                'message' => 'OTP verified successfully',
                'token'   => $authToken,           // empty if user not found
                'user'    => $user ?? (object)[],  // empty object if not found
            ], 200);
    
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Something went wrong. Please try again.',
            ], 500);
        }
    }



    
    public function corporate_info(Request $request)
    {
        $userId = $request->user()->id;
        $now = Carbon::now();
    
        $corporateUser = null;
        $offer_name = null;
    
        /*
        |--------------------------------------------------------------------------
        | STEP 1: Anniversary Discount (HIGHEST PRIORITY)
        |--------------------------------------------------------------------------
        */
        $anniversary = CorporateUser::join(
                'anniversary_discounts',
                'corporate_users.corporate_id',
                '=',
                'anniversary_discounts.customer_type'
            )
            ->where('corporate_users.customer_id', $userId)
            ->where('anniversary_discounts.status', 1)
            ->where('anniversary_discounts.start_time', '<=', $now)
            ->where('anniversary_discounts.end_time', '>=', $now)
            ->orderBy('anniversary_discounts.created_at', 'desc')
            ->first();
    
        if ($anniversary) {
            $corporateUser = $anniversary;
            $offer_name = 'anniversary_discount';
        }
    
        /*
        |--------------------------------------------------------------------------
        | STEP 2: Standard Discount (ONLY IF NO ANNIVERSARY)
        |--------------------------------------------------------------------------
        */
        if (!$corporateUser) {
    
            $standard = CorporateUser::join(
                    'corporate_coupons',
                    'corporate_users.corporate_id',
                    '=',
                    'corporate_coupons.id'
                )
                ->where('corporate_users.customer_id', $userId)
                ->where('corporate_coupons.status', 1)
                ->first();
    
            if ($standard && !empty($standard->corporate_id)) {
    
                // Get corporate coupon codes
                $corporateCouponCodes = Coupon::where('corporate_id', $standard->corporate_id)
                    ->where('status', 1)
                    ->pluck('code')
                    ->toArray();
    
                // Check if user used ANY corporate coupon
                if (!empty($corporateCouponCodes)) {
                    $hasUsedCorporateCoupon = Order::where('customer_id', $userId)
                        ->whereIn('coupon_code', $corporateCouponCodes)
                        ->exists();
    
                    if ($hasUsedCorporateCoupon) {
                        $corporateUser = $standard;
                        $offer_name = 'standard_discount';
                    }
                }
            }
        }
    
        /*
        |--------------------------------------------------------------------------
        | STEP 3: Append Offer Name
        |--------------------------------------------------------------------------
        */
        if ($corporateUser) {
            $corporateUser->offer_name = $offer_name;
        }
    
        return response()->json($corporateUser, 200);
    }


    public function create_support_ticket(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'subject' => 'required',
            'type' => 'required',
            'description' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $request['customer_id'] = $request->user()->id;
        $request['priority'] = 'low';
        $request['status'] = 'pending';

        try {
            // CustomerManager::create_support_ticket($request);
            $ticket = CustomerManager::create_support_ticket($request);
         
            $ticket_id = $ticket->id ?? null;
        
            if ($ticket_id) {
                $user = User::find($request->user()->id);
         
                sms_module::send_support_ticket(
                    $user->phone,
                    null, // OTP not required
                    'Support_ticket',
                    $ticket_id,
                    $request->user()->id
                );
                $notifySent = CustomerManager::sendSupportTicketNotification(
                    "New Support Ticket",
                    "A new support ticket has been submitted by a customer."
                );
            }
        } catch (\Exception $e) {
            return response()->json([
                'errors' => [
                    'code' => 'failed',
                    'message' => 'Something went wrong',
                ],
            ], 422);
        }
        return response()->json(['message' => 'Support ticket created successfully.'], 200);
    }
    public function account_delete(Request $request, $id)
    {
        if($request->user()->id == $id)
        {
            $user = User::find($id);

            ImageManager::delete('/profile/' . $user['image']);

            $user->delete();
           return response()->json(['message' => translate('Your_account_deleted_successfully!!')],200);

        }else{
            return response()->json(['message' =>'access_denied!!'],403);
        }
    }

    public function reply_support_ticket(Request $request, $ticket_id)
    {
        $support = new SupportTicketConv();
        $support->support_ticket_id = $ticket_id;
        $support->admin_id = 1;
        $support->customer_message = $request['message'];
        $support->save();
        return response()->json(['message' => 'Support ticket reply sent.'], 200);
    }

    public function get_support_tickets(Request $request)
    {
        return response()->json(SupportTicket::where('customer_id', $request->user()->id)->get(), 200);
    }
    
    public function get_support_reasons(Request $request)
    {
        // return response()->json($request, 200);
        $branch_id = $request['branch_id'] ?? 1;
        $reasons = SupportReason::where('branch_id', $branch_id)->where('status', 1)->get();
        return response()->json($reasons, 200);
    }

    public function get_support_ticket_conv($ticket_id)
    {
        return response()->json(SupportTicketConv::where('support_ticket_id', $ticket_id)->get(), 200);
    }

    public function add_to_wishlist(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $wishlist = Wishlist::where('customer_id', $request->user()->id)->where('product_id', $request->product_id)->first();

        if (empty($wishlist)) {
            $wishlist = new Wishlist;
            $wishlist->customer_id = $request->user()->id;
            $wishlist->product_id = $request->product_id;
            $wishlist->save();
            return response()->json(['message' => translate('successfully added!')], 200);
        }

        return response()->json(['message' => translate('Already in your wishlist')], 409);
    }

    public function remove_from_wishlist(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $wishlist = Wishlist::where('customer_id', $request->user()->id)->where('product_id', $request->product_id)->first();

        if (!empty($wishlist)) {
            Wishlist::where(['customer_id' => $request->user()->id, 'product_id' => $request->product_id])->delete();
            return response()->json(['message' => translate('successfully removed!')], 200);

        }
        return response()->json(['message' => translate('No such data found!')], 404);
    }

    public function wish_list(Request $request)
    {

        $wishlist = Wishlist::whereHas('wishlistProduct',function($q){
            return $q;
        })->with(['product'])->where('customer_id', $request->user()->id)->get();

        return response()->json($wishlist, 200);
    }

    public function address_list(Request $request)
    {
        return response()->json(ShippingAddress::where('customer_id', $request->user()->id)->latest()->get(), 200);
    }

    public function add_new_address(Request $request)
    {
        $countryCode = Helpers::get_business_settings('country_code');
        
        $rules = [
            // 'contact_person_name' => 'required',
            'firstname'          => 'required',
            'lastname'          => 'required',
            'address_type'        => 'required',
            'address'             => 'required',
            'city'                => 'required',
            'country'             => 'required',
            'phone'               => 'required',
            'latitude'            => 'required',
            'longitude'           => 'required',
            'is_billing'          => 'required',
        ];
         
        $promptFlag = Helpers::get_business_settings('prompt_membership_flag') ?? 0;
        // In India: area optional; outside India: area required
        if ($countryCode == 'IN' && $promptFlag == 1) {
            $rules['area'] = 'nullable|string';
        } else {
            $rules['area'] = 'required|string';
        }
    
        if ($promptFlag == 1) {
            $rules['village_id'] = 'required';
            $rules['state']      = 'required|string';
            $rules['district']   = 'required|string';
        }
        
        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $zip_restrict_status = Helpers::get_business_settings('delivery_zip_code_area_restriction');
        $country_restrict_status = Helpers::get_business_settings('delivery_country_restriction');

        if ($country_restrict_status && !self::delivery_country_exist_check($request->input('country'))) {
            return response()->json(['message' => translate('Delivery_unavailable_for_this_country')], 403);

        } elseif ($zip_restrict_status && !self::delivery_zipcode_exist_check($request->input('zip'))) {
            return response()->json(['message' => translate('Delivery_unavailable_for_this_zip_code_area')], 403);
        }


        $ship_addr=ShippingAddress::where('customer_id', $request->user()->id)->get();
 
        if($ship_addr->count()==0){
            $request->is_default=1;
        }
 
        if($request->is_default==1){
            ShippingAddress::where('customer_id', $request->user()->id)->update(['is_default' => '0']);
        }  
        // User::where('id', $request->user()->id) ->update([
        // 'name' => $request->contact_person_name,
        // 'f_name' => $request->contact_person_name
        //  ]);
        
        $user = User::where('id', $request->user()->id)->first();

        // if (empty($user->f_name) && empty($user->l_name)) {
        //     User::where('id', $request->user()->id)->update([
        //         'name' => $request->contact_person_name,
        //         'f_name' => $request->contact_person_name
        //     ]);
        // }
        
        if (empty($user->f_name) && empty($user->l_name)) {
            User::where('id', $request->user()->id)->update([
                'name' => $request->firstname . $request->lastname,
                'f_name' => $request->firstname,
                'l_name' => $request->lastname
            ]);
        }
         
         
        $address = [
            'customer_id' => $request->user()->id,
            // 'contact_person_name' => $request->contact_person_name,
            'contact_person_name' => $request->firstname . ' ' . $request->lastname,
            'address_type' => $request->address_type,
            'address' => $request->address,
            'city' => $request->city,
            'area' => $request->area,
            'zip' => $request->zip,
            'country' => $request->country,
            'phone' => $request->phone,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'is_billing' => $request->is_billing,
            'is_default' => $request->is_default ?? 0,
            'village_id'  => $request->village_id ?? null,
            'state'   => $request->state ?? null,
            'district'  => $request->district ?? null,
            'created_at' => now(),
            'updated_at' => now(),
            
            // Apartment / Address extra info
            'apartment_number'      => $request->apartment_number ?? null,
            'flat_no'      => $request->apartment_number ?? null,
            'falt_no'      => $request->apartment_number ?? null,
            'apartment_name'        => $request->apartment_name ?? null,
            'landmark'              => $request->landmark ?? null,
        ];
        ShippingAddress::insert($address);
        return response()->json(['message' => translate('successfully added!')], 200);
    }

    public function update_address(Request $request)
    {
        $shipping_address = ShippingAddress::where(['customer_id' => $request->user()->id, 'id' => $request->id])->first();
        if (!$shipping_address) {
            return response()->json(['message' => translate('not_found')], 200);
        }

        $zip_restrict_status = Helpers::get_business_settings('delivery_zip_code_area_restriction');
        $country_restrict_status = Helpers::get_business_settings('delivery_country_restriction');

        if ($country_restrict_status && !self::delivery_country_exist_check($request->input('country'))) {
            return response()->json(['message' => translate('Delivery_unavailable_for_this_country')], 403);

        } elseif ($zip_restrict_status && !self::delivery_zipcode_exist_check($request->input('zip'))) {
            return response()->json(['message' => translate('Delivery_unavailable_for_this_zip_code_area')], 403);
        }

        $shipping_address->update([
                'customer_id' => $request->user()->id,
                // 'contact_person_name' => $request->contact_person_name,
                'contact_person_name' => $request->firstname . ' ' . $request->lastname,
                'address_type' => $request->address_type,
                'address' => $request->address,
                'city' => $request->city,
                'area' => $request->area,
                'zip' => $request->zip,
                'country' => $request->country,
                'phone' => $request->phone,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'is_billing' => $request->is_billing,
                'created_at' => now(),
                'updated_at' => now(),
                // Apartment / Address extra info
                'apartment_number'      => $request->apartment_number ?? null,
                'flat_no'      => $request->apartment_number ?? null,
                'falt_no'      => $request->apartment_number ?? null,
                'apartment_name'        => $request->apartment_name ?? null,
                'landmark'              => $request->landmark ?? null,
            ]);

        return response()->json(['message' => translate('update_successful')], 200);
    }

    public function delete_address(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'address_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        if (DB::table('shipping_addresses')->where(['id' => $request['address_id'], 'customer_id' => $request->user()->id])->first()) {
            DB::table('shipping_addresses')->where(['id' => $request['address_id'], 'customer_id' => $request->user()->id])->delete();
            return response()->json(['message' => 'successfully deleted!'], 200);
        }
        return response()->json(['message' => translate('No such data found!')], 404);
    }

    public function get_order_list(Request $request)
    {
        $branch_id = $request->input('branch_id', 'all');
        $orders = Order::with('delivery_man')->where(['customer_id' => $request->user()->id])
                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                        return $query->where('branch_id', $branch_id);
                    })->get();
        $orders->map(function ($data) {
            $data['shipping_address_data'] = json_decode($data['shipping_address_data']);
            $data['billing_address_data'] = json_decode($data['billing_address_data']);
            return $data;
        });
        return response()->json($orders, 200);
    }

    public function get_order_details(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $details = OrderDetail::with('seller.shop')
            ->whereHas('order',function($query) use($request){
                $query->where(['customer_id'=>$request->user()->id]);
            })
            ->where(['order_id' => $request['order_id']])
            ->get();
        $details->map(function ($query) {
            $query['variation'] = json_decode($query['variation'], true);
            $query['product_details'] = Helpers::product_data_formatting(json_decode($query['product_details'], true));
            return $query;
        });
        return response()->json($details, 200);
    }

    public function get_order_by_id(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $order = Order::where(['id' => $request['order_id']])->first();
        $order['shipping_address_data'] = json_decode($order['shipping_address_data']);
        $order['billing_address_data'] = json_decode($order['billing_address_data']);
        return response()->json($order, 200);
    }

    public function update_profile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'f_name' => 'required',
            'l_name' => 'required',
            'phone' => 'required',
        ], [
            'f_name.required' => translate('First name is required!'),
            'l_name.required' => translate('Last name is required!'),
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        if ($request->has('image')) {
            $imageName = ImageManager::update('profile/', $request->user()->image, 'png', $request->file('image'));
        } else {
            $imageName = $request->user()->image;
        }

        if ($request['password'] != null && strlen($request['password']) > 5) {
            $pass = bcrypt($request['password']);
        } else {
            $pass = $request->user()->password;
        }

        $userDetails = [
            'f_name' => $request->f_name,
            'l_name' => $request->l_name,
            'phone' => $request->phone,
            'image' => $imageName,
            'password' => $pass,
            'updated_at' => now(),
        ];

        User::where(['id' => $request->user()->id])->update($userDetails);

        return response()->json(['message' => translate('successfully updated!')], 200);
    }

    public function update_cm_firebase_token(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cm_firebase_token' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        DB::table('users')->where('id', $request->user()->id)->update([
            'cm_firebase_token' => $request['cm_firebase_token'],
        ]);

        return response()->json(['message' => translate('successfully updated!')], 200);
    }

    public function get_restricted_country_list(Request $request)
    {
        $stored_countries = DeliveryCountryCode::orderBy('country_code', 'ASC')->pluck('country_code')->toArray();
        $country_list = COUNTRIES;

        $countries = array();

            foreach ($country_list as $country) {
                if (in_array($country['code'], $stored_countries))
                {
                    $countries []= $country['name'];
                }
            }

        if($request->search){
            $countries = array_values(preg_grep('~' . $request->search . '~i', $countries));
        }

        return response()->json($countries, 200);
    }

    public function get_restricted_zip_list(Request $request)
    {
        $zipcodes = DeliveryZipCode::orderBy('zipcode', 'ASC')
            ->when($request->search, function ($query) use($request){
                $query->where('zipcode', 'like', "%{$request->search}%");
            })
            ->get();

        return response()->json($zipcodes, 200);
    }
    
    public function get_order_cancel_reason_list(Request $request)
    {
        // return response()->json($request, 200);
        $branch_id = $request['branch_id'] ?? 1;
        $cancelreason = CancellationReason::orderBy('created_at', 'ASC')
            ->when($request->search, function ($query) use($request){
                $query->where('reason', 'like', "%{$request->search}%");
            })->where('type','customer')->where('branch_id', $branch_id)
            ->get();

        return response()->json($cancelreason, 200);
    }
    
    public function update_order_type(Request $request){
        $user = Helpers::get_customer($request); 
        Cart::where(['cart_group_id' => $request['cart_group_id'],'customer_id'=>$user->id])->update(['self_shipping_type'=>$request['type']]);
        if($request['type']=='self_pickup'){
            CartShipping::where(['cart_group_id' => $request['cart_group_id']])->delete();
        }
        return response()->json(['success' =>'1'],200);
    }
    
    public function update_time_slot(Request $request) {
        $user = Helpers::get_customer($request);
   
        Cart::where(['cart_group_id' => $request['cart_group_id'], 'customer_id' => $user->id])
            ->update([
                'time_slot_id' => $request['time_slot'],
                'delivery_date' => $request['date_slot']
            ]);
     
        CartShipping::where(['cart_group_id' => $request['cart_group_id']])
            ->update([
                'time_slot_id' => $request['time_slot'],
                'delivery_date' => $request['date_slot']
            ]);
 
        return response()->json(['success' => '1'], 200);
    }
    
    // public function get_order_value_promos(Request $request)
    // {
    //     try {
    //         $currentTime = Carbon::now();
    //         $user = Helpers::get_customer($request);
            
    //         $orders =Order::where('customer_id',$user->id)->whereNotNull('order_value_promo_id')->whereNotNull('order_promo_value')->get();
    //         $usedPromoCounts = $orders->groupBy(function ($order) {
    //             return $order->order_value_promo_id . '_' . $order->order_promo_value;
    //         })->map->count();
            
            
            

    //         $promos = OrderValuePromo::where('status', 1)
    //             ->where('start_time', '<=', $currentTime)
    //             ->where('end_time', '>=', $currentTime)
    //             ->orderBy('order_value', 'asc')
    //             ->get();
                
    //         $filteredPromos = $promos->filter(function ($promo) use ($usedPromoCounts) {
    //             $key = $promo->id . '_' . $promo->order_value;
    //             $usedCount = $usedPromoCounts->get($key, 0);
    //             return $usedCount < $promo->order_limit;
    //         })->values();
    
    //         foreach ($filteredPromos as $promo) {
    //             // Ensure it's not null or invalid
    //             $productIds = [];
    
    //             if (!empty($promo->product_id)) {
    //                 $decoded = json_decode($promo->product_id, true);
    
    //                 if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
    //                     $productIds = $decoded;
    //                 }
    //             }
    
    //             // Only query if $productIds is a valid array
    //             if (!empty($productIds)) {
    //                 $promo->products = Product::whereIn('id', $productIds)->get();
    //             } else {
    //                 $promo->products = [];
    //             }
    //         }
    
    //         return response()->json($filteredPromos, 200);
    
    //     } catch (\Exception $e) {
    //         return response()->json(['error' => $e->getMessage()], 500);
    //     }
    // }
    
     public function get_order_value_promos(Request $request)
    {
        try {
            
            $branchId = $request->branch_id ?? 1;
            
            $currentTime = Carbon::now();
            $user = Helpers::get_customer($request);
            $deletedProducts = [];
            $orders =Order::where('customer_id',$user->id)->whereNotNull('order_value_promo_id')->whereNotNull('order_promo_value')->get();
            $usedPromoCounts = $orders->groupBy(function ($order) {
                return $order->order_value_promo_id . '_' . $order->order_promo_value;
            })->map->count(); 

            $promos = OrderValuePromo::where('status', 1)
                ->where('branch_id', $branchId)
                ->where('start_time', '<=', $currentTime)
                ->where('end_time', '>=', $currentTime)
                ->orderBy('order_value', 'asc')
                ->get();
                
            $filteredPromos = $promos->filter(function ($promo) use ($usedPromoCounts) {
                $key = $promo->id . '_' . $promo->order_value;
                $usedCount = $usedPromoCounts->get($key, 0);
                return $usedCount < $promo->order_limit;
            })->values();
    
            foreach ($filteredPromos as $promo) {
                // Ensure it's not null or invalid
                $productIds = [];
    
                if (!empty($promo->product_id)) {
                    $decoded = json_decode($promo->product_id, true);
    
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $productIds = $decoded;
                    }
                }
    
                // Only query if $productIds is a valid array
                if (!empty($productIds)) {
                    $deletedProducts = DB::table('deleted_free_products')
                    ->where('customer_id', $user->id)
                    ->where('promo_id', $promo->id)
                    ->whereNull('order_id')
                    ->whereIn('product_id', $productIds)
                    ->pluck('product_id')
                    ->toArray();
                    $promo->products = Product::whereIn('id', $productIds)->get();
                    $promo->deleted_product_ids = $deletedProducts;
                } else {
                    $promo->products = [];
                    $promo->deleted_product_ids = [];
                }
            }
    
            return response()->json($filteredPromos, 200);
    
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    
    public function update_default_address(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'address_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        if (DB::table('shipping_addresses')->where(['id' => $request['address_id'], 'customer_id' => $request->user()->id])->first()) {
            DB::table('shipping_addresses')->where([ 'customer_id' => $request->user()->id, 'is_default' => '1',])->update(['is_default' => '0']);
            DB::table('shipping_addresses')->where(['id' => $request['address_id'], 'customer_id' => $request->user()->id])->update(['is_default' => '1']);
            return response()->json(['message' => 'Default Address successfully updated!'], 200);
        }
        return response()->json(['message' => translate('No such data found!')], 404);
    }
    
    public function get_free_products_list(Request $request)
    {
        try {
            $user_id = $request->user()->id;
            $currentTimeOVP = now();
            $deletedProducts =[];
            // Get customer promo usage
            $orders = Order::where('customer_id', $user_id)
                ->whereNotNull('order_value_promo_id')
                ->whereNotNull('order_promo_value')
                ->get();
    
            $usedPromoCounts = $orders->groupBy(function ($order) {
                return $order->order_value_promo_id . '_' . $order->order_promo_value;
            })->map->count();
    
            // Get active promos
            $promos = OrderValuePromo::where('status', 1)
                ->where('start_time', '<=', $currentTimeOVP)
                ->where('end_time', '>=', $currentTimeOVP)
                ->orderBy('order_value', 'asc')
                ->get();
    
            // Filter valid promos
            $filteredPromos = $promos->filter(function ($promo) use ($usedPromoCounts) {
                $key = $promo->id . '_' . $promo->order_value;
                $usedCount = $usedPromoCounts->get($key, 0);
                return $usedCount < $promo->order_limit;
            })->values();
    
            foreach ($filteredPromos as $promo) {
                $promoProductIds = json_decode($promo->product_id, true);
    
                // Get deleted products of this promo for this user
                $deletedProducts[] = DB::table('deleted_free_products')
                    ->where('customer_id', $user_id)
                    ->where('promo_id', $promo->id)
                    ->whereIn('product_id', $promoProductIds)
                    ->whereNull('order_id') // not yet used in an order
                    ->pluck('product_id')
                    ->toArray();
                    
                $deletedProducts = Arr::flatten($deletedProducts);
    
                // Compare & delete only if product exists in promo’s product list
                $toDelete = array_intersect($deletedProducts, $promoProductIds);
    
                if (!empty($toDelete)) {
                    DB::table('deleted_free_products')
                        ->where('customer_id', $user_id)
                        ->where('promo_id', $promo->id)
                        ->whereNull('order_id')
                        ->whereIn('product_id', $toDelete)
                        ->delete();
                }
            }
    
            return response()->json([
                'status' => 1,
                'message' => 'All deleted free products added successfully'
            ], 200);
    
        } catch (\Exception $e) {
            return response()->json([
                'status' => 0,
                'message' => 'Something went wrong.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    public function get_order_replacement_reason_list(Request $request)

    {
            $branch_id = $request->branch_id ?? 1;
        $cancelreason = ReplacementReason::where(['status'=>1,'type'=>'refund'])->orderBy('created_at', 'ASC')
            ->when($branch_id, function ($query) use ($branch_id) {
                $query->where('branch_id', $branch_id);
            })
            ->when($request->search, function ($query) use($request){

                $query->where('reason', 'like', "%{$request->search}%");

            })

            ->get();



        return response()->json($cancelreason, 200);

    }
    
    
    public function users_list(Request $request)
    {
        $users = DB::table('users')
            ->select('id', DB::raw("REPLACE(phone, '+971', '') as phone"))
            ->get();
    
       return response()->json($users);
    }
    
    
    public function get_refferal_list(Request $request,$id)
    {
        try {
            // $user = Helpers::get_customer($request);
    
            // if (!$user) {
            //     return response()->json([
            //         'status' => false,
            //         'message' => 'User not found',
            //     ], 404);
            // }
    
            $referrals = Referral::where('referrer_user_id',$id)
                                 ->latest()
                                 ->get();
    
            return response()->json([
                'status' => true,
                'message' => 'Referral list fetched successfully',
                'data' => $referrals
            ], 200);
    
        } catch (\Exception $e) {
            
    
            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while fetching referral data.',
                'error' => $e->getMessage(), // You can remove this in production
            ], 500);
        }
    }
    
    public function get_active_referral_offers()
    {
        try{
            
            $today = Carbon::today();
            $activeReferrals = ReferEarn::where('start_date','<=',$today)
            ->where('end_date','>=',$today)
            ->orderBy('start_date', 'desc')
            ->limit(2)
            ->get();
            
            return response()->json([
                
                'status' => true,
                'message' => 'Active referral offers fetched successfully',
                'data' => $activeReferrals
                ],200);
            
        }
        catch(\Exception $ex)
        {
            Log::error('Error fetching active referral offers: ' .$ex->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while fetching referral offers.',
                'error' => $ex->getMessage(),
                ],500);
            
        }
    }
    
    public function reviwe_list(Request $request)
    {
        return response()->json(Review::where('customer_id', $request->user()->id)->latest()->get(), 200);
    }
    
    public function get_villages_list()
    {
        try {
            $villages = Village::where('status', 1)->get();
    
            return response()->json([
                'status'  => true,
                'message' => 'Active villages list fetched successfully',
                'data'    => $villages,
            ], 200);
        } catch (\Exception $ex) {
            Log::error('Error fetching villages list: ' . $ex->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Something went wrong while fetching villages.',
                'error'   => $ex->getMessage(),
            ], 500);
        }
    }
    
    public function get_areas_list(Request $request)
    {
        try {
            $villages = Area::where('branch_id', $request->branch_id)->where('status', 1)->get();
    
            return response()->json([
                'status'  => true,
                'message' => 'Active Areas list fetched successfully',
                'data'    => $villages,
            ], 200);
        } catch (\Exception $ex) {
            Log::error('Error fetching Areas list: ' . $ex->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Something went wrong while fetching Areas.',
                'error'   => $ex->getMessage(),
            ], 500);
        }
    }
    
    public function validateAreaCoverage(Request $request)
    {
        $request->validate([
            'area_id'   => 'required|exists:areas,id',
            'latitude'  => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);
        $area = Area::findOrFail($request->area_id);
        $distance = Helpers::calculateDistance(
            $area->latitude,
            $area->longitude,
            $request->latitude,
            $request->longitude
        );
        if ($distance > $area->coverage) {
            return response()->json([
                'status' => false,
                'message' => 'Selected address is outside the delivery area'
            ], 422);
        }
        return response()->json([
            'status' => true,
            'message' => 'Address is within delivery area'
        ],200);
    }
    
}
