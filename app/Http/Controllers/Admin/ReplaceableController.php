<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Brian2694\Toastr\Facades\Toastr;
use function App\CPU\translate;
use App\Model\ReplaceableRequest;
use App\Model\Order;
use App\Model\AdminWallet;
use App\Model\SellerWallet;
use App\Model\RefundTransaction;
use App\CPU\Helpers;
use App\Model\OrderDetail;
Use App\Model\ReplaceableStatus;
use App\CPU\CustomerManager;
use App\CPU\OrderManager;
use App\User;
use App\CPU\Convert;
use Session;
use App\Model\Product;
use Illuminate\Support\Facades\Mail;
use App\Model\Seller;
use App\Model\Admin;
use App\Traits\CommonTrait;
use App\Model\Branch;
use Carbon\Carbon;
use Illuminate\Support\Str;

class ReplaceableController extends Controller
{
    public function list(Request $request, $status)
    {
        $branch_id=Session::get('admin_branch_id')??1;
        $search = $request->search;
        if (session()->has('show_inhouse_orders') && session('show_inhouse_orders') == 1) {
            $replacement_list = ReplaceableRequest::when($branch_id!='all', function ($q) use($branch_id){
                    $q->where(['branch_id'=> $branch_id]);
                })->whereHas('order', function ($query) {
                $query->where('seller_is', 'admin');
            });

        }else{
            $replacement_list = new ReplaceableRequest;
        }

        if ($request->has('search')) {
            $key = explode(' ', $request['search']);
            $replacement_list = $replacement_list->where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->orWhere('order_id', 'like', "%{$value}%")
                        ->orWhere('id', 'like', "%{$value}%");
                }
            });
            $query_param = ['search' => $request['search']];
        }
        $replacement_list = $replacement_list->where('status',$status)->latest()->paginate(Helpers::pagination_limit());

        return view('admin-views.replacement.list',compact('replacement_list','search','status'));
    }
    public function details($id)
    {
        $replacement = ReplaceableRequest::find($id);

        return view('admin-views.replacement.details',compact('replacement'));
    }
    public function replacement_status_update(Request $request)
    {
        $replacement = ReplaceableRequest::find($request->id);
        $user = User::find($replacement->customer_id);

        if(!isset($user))
        {
            Toastr::warning(translate('This account has been deleted, you can not modify the status!!'));
            return back();
        }

        

        

        
        if($replacement->status != 'replaced')
        {
            $order_details = OrderDetail::find($replacement->order_details_id);

            $replacement_status = new ReplaceableStatus;
            $replacement_status->replaceable_request_id = $replacement->id;
            $replacement_status->change_by = 'admin';
            $replacement_status->change_by_id = auth('admin')->id();
            $replacement_status->status = $request->replacement_status;

            if($request->replacement_status == 'pending')
            {
                $order_details->replaceable_or_exchangeable_status = 1;
            }
            elseif($request->replacement_status == 'approved')
            {
                $product;
                $user;
                $order_details->replaceable_or_exchangeable_status = 2;
                $replacement->approved_note = $request->approved_note;

                $replacement_status->message = $request->approved_note;
                
                $product_in=Product::where('id',$order_details->product_id)->active()->get();
                if(isset($product_in))
                {
                    $product=Product::where('id',$order_details->product_id)->active()->first();
                    if($product->current_stock<0){
                        Toastr::info(translate('sorry_stock_is_not_available !'));
                        return back();
                    }
                    
                }
                
                
                
                $order_in=Order::where('id',$order_details->order_id)->get();
                if(isset($order_in)){
                    $order=Order::where('id',$order_details->order_id)->first();
                    $order_id = 100000 + Order::all()->count() + 1;
                    if (Order::find($order_id)) {
                        $order_id = Order::orderBy('id', 'DESC')->first()->id + 1;
                    }
                    
                    $user=User::find($order->customer_id);
                    if(!isset($user)){
                        Toastr::info(translate('customer_not_found !'));
                        return back();
                    }
                
                    $or = [
                        'id' => $order_id,
                        'verification_code' => rand(100000, 999999),
                        'customer_id' => $order->customer_id,
                        'seller_id' => $order->seller_id,
                        'seller_is' => $order->seller_is,
                        'customer_type' => $order->customer_type,
                        'payment_status' => $order->payment_status,
                        'order_status' => 'confirmed',
                        'payment_method' => $order->payment_method,
                        'transaction_ref' => $order->transaction_ref,
                        'payment_by' => isset($data['payment_by']) ? $data['payment_by'] : NULL,
                        'payment_note' => isset($data['payment_note']) ? $data['payment_note'] : NULL,
                        'order_group_id' => $order->order_group_id,
                        'discount_amount' => 0,
                        'discount_type' => 0,
                        'coupon_code' => 0,
                        'coupon_discount_bearer' => $order->coupon_discount_bearer,
                        'order_amount' => 0,
                        'admin_commission' => 0,
                        'shipping_address' => $order->shipping_address,
                        'shipping_address_data' => $order->shipping_address_data,
                        'billing_address' => $order->billing_address,
                        'billing_address_data' => $order->billing_address_data,
                        'shipping_cost' => 0,
                        'shipping_method_id' => 0,
                        'shipping_type' => $order->shipping_type,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'order_note' => $order->order_note,
                        'time_slot_id'=> NULL,
                        'delivery_date'=>NULL,
                        'shipping_delivery_type' => 'delivery',
                        'branch_id' => $order->branch_id,
                        'loc_code' => $order->loc_code??NULL,
                        'expected_delivery_date'=>NULL,
                        'replacement_order_status'=>1,
                    ];
                    
                    DB::table('orders')->insertGetId($or);
                    
                    $or_d = [
                        'order_id' => $order_id,
                        'customer_id' => $order->customer_id,
                        'product_id' => $order_details->product_id,
                        'seller_id' => $order_details->seller_id,
                        'product_details' => $order_details->product_details,
                        'qty' => $order_details->qty,
                        'price' => 0,
                        'tax' => 0,
                        'tax_model' => $order_details->tax_model,
                        'discount' => 0,
                        'discount_type' => 'discount_on_product',
                        'variant' => $order_details->variant??NULL,
                        'variation' => $order_details->variation??NULL,
                        'delivery_status' => 'pending',
                        'shipping_method_id' => null,
                        'payment_status' => 'paid',
                        'created_at' => now(),
                        'updated_at' => now(),
                        'variation' => $order_details->variation??NULL,
                        'branch_id'=>$order_details->branch_id??1,
                        'replacement_or_exchange_request' => 1,
                        'variant_skucode' =>$order_details->variant_skucode??NULL,
                        'order_replacement_against_id' => $order_details->id
                    ];
                    
                    
                    DB::table('order_transactions')->insert([
                        'transaction_id' => OrderManager::gen_unique_id(),
                        'customer_id' => $order['customer_id'],
                        'seller_id' => $order['seller_id'],
                        'seller_is' => $order['seller_is'],
                        'order_id' => $order_id,
                        'order_amount' => 0,
                        'seller_amount' => 0,
                        'admin_commission' => 0,
                        'received_by' => 'admin',
                        'status' => 'hold',
                        'delivery_charge' => 0,
                        'tax' => 0,
                        'delivered_by' => 'admin',
                        'payment_method' => $order['payment_method'],
                        'created_at' => now(),
                        'updated_at' => now(),
                        'branch_id' => $order['branch_id']??Branch::active()->first()->id,
                    ]);
                    
                    
                    if (AdminWallet::where('admin_id', 1)->first() == false) {
                        DB::table('admin_wallets')->insert([
                            'admin_id' => 1,
                            'withdrawn' => 0,
                            'commission_earned' => 0,
                            'inhouse_earning' => 0,
                            'delivery_charge_earned' => 0,
                            'pending_amount' => 0,
                            'created_at' => now(),
                            'updated_at' => now(),
                            'branch_id' => $order['branch_id']??Branch::active()->first()->id,
                        ]);
                    }
                    
                    DB::table('admin_wallets')->where('admin_id', $order['seller_id'])->increment('pending_amount', 0);
                    
                    if ($order_details['variant'] != null) {
                        $type = $order_details['variant'];
                        $var_store = [];
                        foreach (json_decode($product['variation'], true) as $var) {
                            if ($type == $var['type']) {
                                $var['qty'] -= $order_details['qty'];
                            }
                            array_push($var_store, $var);
                        }
                        Product::where(['id' => $product['id']])->update([
                            'variation' => json_encode($var_store),
                        ]);
                    }
        
                    Product::where(['id' => $product['id']])->update([
                        'current_stock' => $product['current_stock'] - $order_details['qty']
                    ]);
        
                    DB::table('order_details')->insert($or_d);
                    
                    if ($order_details->seller_is == 'admin') {
                        $seller = Admin::find($order_details->seller_id);
                    } else {
                        $seller = Seller::find($order_details->seller_id);
                    }
                    
                    try {
                        
                        $fcm_token = $user->cm_firebase_token;
                        $seller_fcm_token = $seller->cm_firebase_token;
                        $value = Helpers::order_status_update_message('confirmed');
                        Helpers::brand_master_order_status_messages($order_id, $user->id, 'confirmed');
            
                        if ($value) {
                            $data = [
                                'title' => translate('order'),
                                'description' => $value,
                                'order_id' => $order_id,
                                'image' => '',
                            ];
                            Helpers::send_push_notif_to_device($fcm_token, $data);
                            Helpers::send_push_notif_to_device($seller_fcm_token, $data);
                        }
            
                        $emailServices_smtp = Helpers::get_business_settings('mail_config');
                        if ($emailServices_smtp['status'] == 0) {
                            $emailServices_smtp = Helpers::get_business_settings('mail_config_sendgrid');
                        }
                        if ($emailServices_smtp['status'] == 1) {
                            Mail::to($user->email)->send(new \App\Mail\OrderPlaced($order_id));
                            Mail::to($seller->email)->send(new \App\Mail\OrderReceivedNotifySeller($order_id));
                        }
                    } catch (\Exception $exception) {
                        //echo $exception;
                    }
                }

            }
            elseif($request->replacement_status == 'rejected')
            {
                $order_details->replaceable_or_exchangeable_status = 3;
                $replacement->rejected_note = $request->rejected_note;

                $replacement_status->message = $request->rejected_note;
                
                $od=OrderDetail::where('order_replacement_against_id',$order_details->id)->get();
                if(isset($od)){
                    $od=OrderDetail::where('order_replacement_against_id',$order_details->id)->first();
                    if(isset($od->order_replacement_against_id)){
                        if($order_details->id==$od->order_replacement_against_id){
                            $or=Order::find($od->order_id);
                            if ($or->order_status != 'returned' || $or->order_status != 'failed' || $or->order_status != 'canceled' || $or->order_status != 'delivered'){
                                OrderManager::stock_update_on_order_status_change($or, 'canceled');
                                $or->order_status = 'canceled';
                                $or->is_pause =0;
                                $or->updated_at = now();
                                $or->save();
                            }
                            
                        }
                    }
                }
                
                
            }
            elseif($request->replacement_status == 'replaced')
            {
                $product;
                $product_in=Product::where('id',$order_details->product_id)->active()->get();
                if(isset($product_in))
                {
                    $product=Product::where('id',$order_details->product_id)->active()->first();
                }
                
                $order_in=Order::where('id',$order_details->order_id)->get();
                if(isset($order_in)){
                    $order=Order::where('id',$order_details->order_id)->first();   
                }
                if ($order_details['variant'] != null) {
                    $type = $order_details['variant'];
                    $var_store = [];
                    foreach (json_decode($product['variation'], true) as $var) {
                        if ($type == $var['type']) {
                            $var['qty'] += $order_details['qty'];
                        }
                        array_push($var_store, $var);
                    }
                    Product::where(['id' => $product['id']])->update([
                        'variation' => json_encode($var_store),
                    ]);
                }
    
                Product::where(['id' => $product['id']])->update([
                    'current_stock' => $product['current_stock'] + $order_details['qty']
                ]);
                $order_details->replaceable_or_exchangeable_status = 4;
            }
            $order_details->save();

            $replacement->status = $request->replacement_status;
            $replacement->change_by = 'admin';
            $replacement->save();
            $replacement_status->save();


            Toastr::success(translate('replacement_status_updated!!'));
            return back();

        }else{
            Toastr::warning(translate('replacement status can not be changed!!'));
            return back();
        }



    }
    
    
    public function replacement_assign_deliveryman(Request $request)
    {
        

        try{
            if(isset($request->order_detail_id)  &&  isset($request->delivery_man_id)){
                
                $order_details = OrderDetail::find($request->order_detail_id);
                $order_details->delivery_man_id =     $request->delivery_man_id;
                $order_details->updated_at      =     now();
                $order_details->save();
                $or=Order::find($order_details->order_id);
                $or->replacement_status = 'replacement';
                $or->save();
                
                Toastr::success(translate('replacement_status_updated!!'));
                return back();
            }else{
                Toastr::success(translate('replacement_status_cannot be changed!!'));
                return back();
            }
            
        }catch(\Exception $ex){
            return back();
        }



    }
    
    
    public function returned_assign_deliveryman(Request $request)
    {
        

        try{
            if(isset($request->order_detail_id)  &&  isset($request->delivery_man_id)){
                
                $order_details = OrderDetail::find($request->order_detail_id);
                $order_details->delivery_man_id =     $request->delivery_man_id;
                $order_details->updated_at      =     now();
                $order_details->save();
                $or=Order::find($order_details->order_id);
                $or->replacement_status = 'returned';
                $or->save();
                
                Toastr::success(translate('refund_status_updated!!'));
                return back();
            }else{
                Toastr::success(translate('refund_status_cannot be changed!!'));
                return back();
            }
            
        }catch(\Exception $ex){
            return back();
        }



    }
    
    
    public function index()
    {
        return view('admin-views.replacement.index');
    }
    public function update(Request $request)
    {
        $request->validate([
            'replacement_day_limit' => 'required',
        ]);

        DB::table('business_settings')->updateOrInsert(['type' => 'replacement_day_limit'], [
            'value' => $request['replacement_day_limit']
        ]);
        Toastr::success(translate('replacement_day_limit_updated!!'));
        return back();
    }
    
    
    public function terms_and_conditions_update(Request $request)
    {
        $request->validate([
            'replacement_request_terms_and_condition' => 'required',
        ]);

        DB::table('business_settings')->updateOrInsert(['type' => 'replacement_request_terms_and_condition'], [
            'value' => $request['replacement_request_terms_and_condition']
        ]);
        Toastr::success(translate('replacement_request_terms_and_condition_updated !!'));
        return back();
    }
    
    public function inhouse_order_filter()
    {
        if (session()->has('show_inhouse_orders') && session('show_inhouse_orders') == 1) {
            session()->put('show_inhouse_orders', 0);
        } else {
            session()->put('show_inhouse_orders', 1);
        }
        return back();
    }
}
