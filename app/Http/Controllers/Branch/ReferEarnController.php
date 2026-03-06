<?php

namespace App\Http\Controllers\Branch;

use App\CPU\Helpers;
use App\CPU\ImageManager;
use App\Http\Controllers\Controller; 
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Model\Product;
use App\Model\ReferEarn;
  
class ReferEarnController extends Controller
{
    function index(Request $request)
    {   
        $refer_earn = ReferEarn::orderBy('id', 'desc')->get();
       
 
        return view('branch-views.refer-earn.list', compact('refer_earn'));
        // return view('branch-views.refer-earn.index');
    }
    
    function add()
    {   
        $products = Product::where('free_product_status',1)->get();
        return view('branch-views.refer-earn.index',compact('products'));
    }

    public function store(Request $request)
    {
        // Optional: Add validation here
        // $request->validate([...]);
    
        // Shared data
        $title = $request->input('title');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $referralCode = $request->input('refer_code');
    
        // First Record: Referrer
        $referrer = new ReferEarn();
        $referrer->title                          = $title;
        $referrer->referrer_type                  = $request->input('referrer');
        $referrer->wallet_credit_amount           = $request->input('wallet_credit_amount');
        $referrer->free_product_ids               = json_encode($request->input('free_product', []));
        $referrer->quantity                       = $request->input('quantity');
        $referrer->discount_type                  = $request->input('discount_type');
        $referrer->discount_value                 = $request->input('discount_value');
        $referrer->discount_percentage            = $request->input('discount_percentage');
        $referrer->order_limit                    = $request->input('order_limit');
        $referrer->max_discount_per_order         = $request->input('max_discount_per_order');
        $referrer->max_discount_per_referrer      = $request->input('max_discount_per_referrer');
        $referrer->start_date                     = $startDate;
        $referrer->end_date                       = $endDate;
        $referrer->minimum_order_amount           = $request->input('minimum_order_amount');
        $referrer->max_referrals_per_customer     = $request->input('max_referrals_per_customer');
        $referrer->enable_referrer_reward         = $request->has('checkbox') && $request->checkbox == 'on' ? 1 : 0;
        $referrer->user_type                      = 'referrer';
        $referrer->referral_url                   = $request->input('refer_earn_url');
        $referrer->referral_code                  = $referralCode;
        $referrer->save();
    
        // Second Record: Referee (if exists)
        if ($request->filled('referree')) {
            $referee = new ReferEarn();
            $referee->title                          = $title;
            $referee->referree_type                  = $request->input('referree');
            $referee->wallet_credit_amount           = $request->input('referee_wallet_credit_amount');
            $referee->free_product_ids               = json_encode($request->input('referee_free_product', []));
            $referee->quantity                       = $request->input('referee_quantity');
            $referee->order_limit                    = $request->input('referee_order_limit');
            $referee->discount_type                  = $request->input('referee_discount_type');
            $referee->discount_value                 = $request->input('referee_discount_value');
            $referee->discount_percentage            = $request->input('referee_discount_percentage');
            $referee->minimum_order_amount           = $request->input('referee_min_order_amount');
            $referee->start_date                     = $startDate;
            $referee->end_date                       = $endDate;
            $referee->referral_code                  = $referralCode; // If same referral code is used
            $referee->user_type                      = 'referee';
            $referee->save();
        }
    
        Toastr::success('Referrer and Referee records added successfully!');
        return back();
    }

    
    // public function store(Request $request)
    // {
       
    //   $referrer = new ReferEarn();
    //     $referrer->title                          = $request->title ?? null;
    //     $referrer->referrer_type                  = $request->referrer ?? null;
    //     $referrer->wallet_credit_amount           = $request->wallet_credit_amount ?? null;
    //     $referrer->free_product_ids               = json_encode($request->free_product ?? []);
    //     $referrer->quantity                       = $request->quantity ?? null;
    //     $referrer->discount_type                  = $request->discount_type ?? null;
    //     $referrer->discount_value                 = $request->discount_value ?? null;
    //     $referrer->discount_percentage            = $request->discount_percentage ?? null;
    //     $referrer->order_limit                    = $request->order_limit ?? null;
    //     $referrer->max_discount_per_order         = $request->max_discount_per_order ?? null;
    //     $referrer->max_discount_per_referrer      = $request->max_discount_per_referrer ?? null;
    //     $referrer->start_date                     = $request->start_date ?? null;
    //     $referrer->end_date                       = $request->end_date ?? null;
    //     $referrer->minimum_order_amount           = $request->minimum_order_amount ?? null;
    //     $referrer->max_referrals_per_customer     = $request->max_referrals_per_customer ?? null;
    //     $referrer->enable_referrer_reward         = $request->checkbox == 'on' ? 1 : 0;
    //     $referrer->user_type                      = 'referrer';  
    //     $referrer->referral_url                   = $request->refer_earn_url ?? null;
    //     $referrer->referral_code                  = $request->refer_code ?? null;
    //     $referrer->save();
        
    //     // Second Record: Referee
    //     if ($request->referree) {
    //         $referee = new ReferEarn();
    //         $referee->title                          = $request->title ?? null;
    //         $referee->referree_type                  = $request->referree ?? null;
    //         $referee->wallet_credit_amount           = $request->referee_wallet_credit_amount ?? null;
    //         $referee->free_product_ids               = json_encode($request->referee_free_product ?? []);
    //         $referee->quantity                       = $request->referee_quantity ?? null;
    //         $referee->order_limit                    = $request->referee_order_limit ?? null;
    //         $referee->start_date                     = $request->start_date ?? null; // Corrected here
    //         $referee->end_date                       = $request->end_date ?? null;   // Corrected here
    //         $referee->discount_type                  = $request->referee_discount_type ?? null;
    //         $referee->discount_value                 = $request->referee_discount_value ?? null;
    //         $referee->discount_percentage            = $request->referee_discount_percentage ?? null;
    //         $referee->minimum_order_amount           = $request->referee_min_order_amount ?? null; 
    //         $referrer->referral_code                 = $request->refer_code ?? null;
    //         $referee->user_type                      = 'referee';
    //         $referee->save();
    //     }

    //     Toastr::success('Referrer and Referee records added successfully!');
    //     return back();
    // }
    
        
    
}
