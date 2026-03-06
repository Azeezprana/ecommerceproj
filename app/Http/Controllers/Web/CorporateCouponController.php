<?php

namespace App\Http\Controllers\Web;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\BusinessSetting;
use App\Model\CorporateCoupon;
use App\Traits\CommonTrait;
use Brian2694\Toastr\Facades\Toastr;
use App\Model\CorporateUser;

class CorporateCouponController extends Controller{
    use CommonTrait;
    
    public function __construct(
        private CorporateCoupon $corporate_coupons,
    ) {

    }
    
    public function handleCoupon($code)
    {
        if (auth('customer')->check()) {
            Toastr::warning('You are already logged in.');
            return redirect()->route('home');
        }
        $last_segment = basename(parse_url($code, PHP_URL_PATH)); // gets "corporate-customer111-1752066419358"
        
        // Remove the trailing hyphen + number
        $corporate_slug = preg_replace('/-\d+$/', '', $last_segment);
       
        // Convert slug to displayable name
        $corporate_name = strtoupper(str_replace('-', ' ', $corporate_slug));
         
        // If name not found, redirect
        if (!$corporate_name) {
            return view(VIEW_FILE_NAMES['corporate_registration']);
        }
        
        // Now normalize and search in DB
        $cleaned_name = strtolower(
            preg_replace('/\s+/', '-', 
                preg_replace('/[^a-zA-Z0-9 ]/', '', $corporate_name)
            )
        );
        
        $corporate_coupon = CorporateCoupon::whereRaw('LOWER(REPLACE(REGEXP_REPLACE(corporate_name, "[^a-zA-Z0-9 ]", ""), " ", "-")) = ?', [$cleaned_name])
            ->where('status', 1)
            ->first();
        
        // If corporate coupon is found and user limit not reached
        if ($corporate_coupon) {
            $corporate_users_count = CorporateUser::where('corporate_id', $corporate_coupon->id)->count();
            if($corporate_coupon->estimated_employees=='0'){
                return view(VIEW_FILE_NAMES['corporate_registration'], compact('corporate_name', 'corporate_coupon'));
            }
            else if ($corporate_coupon->estimated_employees > $corporate_users_count) {
                return view(VIEW_FILE_NAMES['corporate_registration'], compact('corporate_name', 'corporate_coupon'));
            }else{
                Toastr::warning('The registration limit for this corporate account has been reached. You can still register as an individual and enjoy our services.');
                return redirect()->route('home');
            }
        }else{
            Toastr::warning('The corporate account is currently inactive or unavailable.');
            return redirect()->route('home');
        }
    
        // If not valid or limit exceeded
        return view(VIEW_FILE_NAMES['corporate_registration']);
    }

}