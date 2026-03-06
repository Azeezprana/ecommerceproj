<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Brian2694\Toastr\Facades\Toastr;
use function App\CPU\translate;
use App\Model\RefundRequest;
use App\Model\Order;
use App\Model\AdminWallet;
use App\Model\SellerWallet;
use App\Model\RefundTransaction;
use App\CPU\Helpers;
use App\Model\OrderDetail;
Use App\Model\RefundStatus;
use App\CPU\CustomerManager;
use App\User;
use App\CPU\Convert;
use App\CPU\BackEndHelper;
use App\CPU\ImageManager;
use Session;
use App\Model\DeliveryMan;

class RefundController extends Controller
{
    public function list(Request $request, $status)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $search = $request->search;
        if (session()->has('show_inhouse_orders') && session('show_inhouse_orders') == 1) {
            $refund_list = RefundRequest::whereHas('order', function ($query) {
                $query->where('seller_is', 'admin');
            });

        }else{
            $refund_list = new RefundRequest;
        }

        if ($request->has('search')) {
            $key = explode(' ', $request['search']);
            $refund_list = $refund_list->where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->orWhere('order_id', 'like', "%{$value}%")
                        ->orWhere('id', 'like', "%{$value}%");
                }
            });
            $query_param = ['search' => $request['search']];
        }
        // $refund_list = $refund_list->where('status',$status)->latest()->paginate(Helpers::pagination_limit());
        
        // Load refunds + refund status (with all statuses for refunded view)
        $refund_list = $refund_list
            ->where('status', $status)
            ->with(['refund_status' => function ($q) use ($status) {
                if ($status !== 'pending') {
                    // For refunded view we need all status history (not just one)
                    if ($status === 'refunded') {
                        $q->orderByDesc('created_at');
                    } else {
                        $q->where('status', $status)->orderByDesc('created_at');
                    }
                }
            }])
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
            ->latest()
            ->paginate(\App\CPU\Helpers::pagination_limit());

        
        return view('admin-views.refund.list',compact('refund_list','search','status'));
    }
    
    // public function details($id)
    // {
    //     $branch_id = session()->get('admin_branch_id') ?? 1;
    //     $refund = RefundRequest::find($id);
    //     $delivery_man = DeliveryMan::where('is_active', 1)->get();
    //     $refundDocuments = [
    //         'approved' => RefundStatus::whereNotNull('documents')
    //             ->where(['refund_request_id'=> $refund->id,'status' => 'approved'])
    //             ->latest()->first(),
    //         'refunded' => RefundStatus::whereNotNull('documents')
    //             ->where(['refund_request_id'=> $refund->id,'status' => 'refunded'])
    //             ->latest()->first(),
    //         'rejected' => RefundStatus::whereNotNull('documents')
    //             ->where(['refund_request_id'=> $refund->id,'status' => 'rejected'])
    //             ->latest()->first(),
    //     ];
        
    //     // return $refund;  
    //     return view('admin-views.refund.details',compact('refund','refundDocuments','delivery_man'));
    // }
    
    public function details($id)
    {
        $branch_id = session('admin_branch_id', 1);
    
        // Fetch the refund request
        $refund = RefundRequest::findOrFail($id);
    
        // 🚫 Prevent viewing other branch refunds
        if ($branch_id !== 'all' && $refund->branch_id != $branch_id) {
            abort(403, 'You are not authorized to view this refund request.');
        }
    
        $delivery_man = DeliveryMan::where('is_active', 1)->get();
    
        // Group refund documents by status (approved, refunded, rejected)
        $refundDocuments = [
            'approved' => RefundStatus::where('refund_request_id', $refund->id)
                ->where('status', 'approved')
                ->whereNotNull('documents')
                ->latest()
                ->first(),
            'refunded' => RefundStatus::where('refund_request_id', $refund->id)
                ->where('status', 'refunded')
                ->whereNotNull('documents')
                ->latest()
                ->first(),
            'rejected' => RefundStatus::where('refund_request_id', $refund->id)
                ->where('status', 'rejected')
                ->whereNotNull('documents')
                ->latest()
                ->first(),
        ];
    
        return view('admin-views.refund.details', compact('refund', 'refundDocuments', 'delivery_man'));
    }

    // public function refund_status_update(Request $request)
    // {
    //     return $request;
       
    //     $refund = RefundRequest::find($request->id);
    //     $user = User::find($refund->customer_id);

    //     if(!isset($user))
    //     {
    //         Toastr::warning(translate('This account has been deleted, you can not modify the status!!'));
    //         return back();
    //     }

    //     $wallet_status = Helpers::get_business_settings('wallet_status');
    //     $loyalty_point_status = Helpers::get_business_settings('loyalty_point_status');
    //     $loyalty_point = CustomerManager::count_loyalty_point_for_amount($refund->order_details_id);

    //     if( $loyalty_point_status == 1)
    //     {

    //         if($user->loyalty_point < $loyalty_point && ($request->refund_status == 'refunded' || $request->refund_status == 'approved'))
    //         {
    //             Toastr::warning(translate('Customer has not sufficient loyalty point to take refund for this order!!'));
    //             return back();
    //         }
    //     }

   

    //     if($request->refund_status == 'refunded' && $refund->status != 'refunded')
    //     {
    //         $order = Order::find($refund->order_id);
    //         if($order->seller_is == 'admin')
    //         {
                 
    //             $admin_wallet = AdminWallet::where('admin_id',$order->seller_id)->first();
    //             $admin_wallet->inhouse_earning = $admin_wallet->inhouse_earning - $refund->amount;
    //             $admin_wallet->save();

    //             $transaction = new RefundTransaction;
    //             $transaction->order_id = $refund->order_id;
    //             $transaction->payment_for = 'Refund Request';
    //             $transaction->payer_id = $order->seller_id;
    //             $transaction->payment_receiver_id = $refund->customer_id;
    //             $transaction->paid_by = $order->seller_is;
    //             $transaction->paid_to = 'customer';
    //             $transaction->payment_method = $request->payment_method;
    //             $transaction->payment_status = $request->payment_method !=null?'paid':'unpaid';
    //             $transaction->amount = $refund->amount;
    //             $transaction->transaction_type = 'Refund';
    //             $transaction->order_details_id = $refund->order_details_id;
    //             $transaction->refund_id = $refund->id;
    //             $transaction->save();
       
    //         }else{
              
    //             $seller_wallet = SellerWallet::where('seller_id',$order->seller_id)->first();
    //             $seller_wallet->total_earning = $seller_wallet->total_earning - $refund->amount;
    //             $seller_wallet->save();

    //             $transaction = new RefundTransaction;
    //             $transaction->order_id = $refund->order_id;
    //             $transaction->payment_for = 'Refund Request';
    //             $transaction->payer_id = $order->seller_id;
    //             $transaction->payment_receiver_id = $refund->customer_id;
    //             $transaction->paid_by = $order->seller_is;
    //             $transaction->paid_to = 'customer';
    //             $transaction->payment_method = $request->payment_method;
    //             $transaction->payment_status = $request->payment_method !=null?'paid':'unpaid';
    //             $transaction->amount = $refund->amount;
    //             $transaction->transaction_type = 'Refund';
    //             $transaction->order_details_id = $refund->order_details_id;
    //             $transaction->refund_id = $refund->id;
    //             $transaction->save();
    //         }
                 
           
    //         if($order['payment_method'] == 'adcb'){
              
    //             $transaction_ref = str_replace("ADCB_", "", $order['transaction_ref']);
                
    //             $refund_status=Helpers::adcb_refund_callback(BackEndHelper::usd_to_currency($refund->amount),$transaction_ref);
                
    //             if($refund_status == "APPROVED"){
                    
    //                 $user = User::find($order->customer_id);
    //                 $fcm_token = $user->cm_firebase_token;
    //                 $value = Helpers::order_status_update_message('refund_to_digital');
    //                 Helpers::brand_master_order_status_messages($order->id, $user->id, 'refund_to_digital');
                    
                   
                    
    //                 if($fcm_token && $value){
                  
    //                     $data = [
    //                         'title' => translate('order'),
    //                         'description' => translate('Refund amount: ' . BackEndHelper::usd_to_currency($order->order_amount) .' '. $value),
    //                         'order_id' => $request->id,
    //                         'image' => '',
    //                     ];
                       
    //                     // Helpers::send_push_notif_to_device($fcm_token, $data);
    //                 }
                         
    //                 Toastr::success(translate('amount_refuned_successfully'));
    //                   return back();
                   
    //             }else{
    //                 //  return 123; 
    //               Toastr::error(translate($refund_status)); 
    //             }
    //         }
            
    //     }
        
      
    //         $order_details = OrderDetail::find($refund->order_details_id);

    //         $refund_status = new RefundStatus;
    //         $refund_status->refund_request_id = $refund->id;
    //         $refund_status->change_by = 'admin';
    //         $refund_status->change_by_id = auth('admin')->id();
    //         $refund_status->status = $request->refund_status;

    //         if($request->refund_status == 'pending')
    //         {
    //             $order_details->refund_request = 1;
    //         }
    //         elseif($request->refund_status == 'approved')
    //         {
    //             $order_details->refund_request = 2;
    //             $refund->approved_note = $request->approved_note;

    //             $refund_status->message = $request->approved_note;

    //         }
    //         elseif($request->refund_status == 'rejected')
    //         {
    //             $order_details->refund_request = 3;
    //             $refund->rejected_note = $request->rejected_note;

    //             $refund_status->message = $request->rejected_note;
    //         }
    //         elseif($request->refund_status == 'refunded')
    //         {
    //             $order_details->refund_request = 4;
    //             $refund->payment_info = $request->payment_info;
    //             $refund_status->message = $request->payment_info;

    //             if($loyalty_point > 0 && $loyalty_point_status == 1)
    //             {
    //                 CustomerManager::create_loyalty_point_transaction($refund->customer_id, $refund->order_id, $loyalty_point, 'refund_order');
    //             }

    //             $wallet_add_refund = Helpers::get_business_settings('wallet_add_refund');

    //             if($wallet_add_refund==1 && $request->payment_method == 'customer_wallet')
    //             {
    //                 $user = User::find($order->customer_id);
    //                 $fcm_token = $user->cm_firebase_token;
    //                 $value = Helpers::order_status_update_message('refund_to_wallet');
    //                 Helpers::brand_master_order_status_messages($order->id, $user->id, 'refund_to_wallet');
    //                 if($fcm_token && $value){
    //                     $data = [
    //                         'title' => translate('order'),
    //                         'description' => translate('Refund amount : ' . BackEndHelper::usd_to_currency($refund->amount) .' '.$value),
    //                         'order_id' => $request->id,
    //                         'image' => '',
    //                     ];
    //                     Helpers::send_push_notif_to_device($fcm_token, $data);
    //                 }
    //                 CustomerManager::create_wallet_transaction($refund->customer_id, Convert::default($refund->amount), 'order_refund','order_refund');
                    
    //             }
    //         }
    //         $order_details->save();

    //         $refund->status = $request->refund_status;
    //         $refund->change_by = 'admin';
    //         $refund->save();
    //         $refund_status->save();


    //         Toastr::success(translate('refund_status_updated!!'));
    //         return back();

    //     // }else{
    //     //     Toastr::warning(translate('refunded status can not be changed!!'));
    //     //     return back();
    //     // }

 
    // }
    
    public function refund_status_update(Request $request)
    {
          
        $refund = RefundRequest::find($request->id);
        
        // Prevent duplicate refund status updates
        $existing = RefundStatus::where('refund_request_id', $refund->id)
            ->where('status', $request->refund_status)
            ->latest()
            ->first();
        
        if ($existing) {
            Toastr::warning(translate('This refund status has already been updated.'));
            return back();
        }
        
        $user = User::find($refund->customer_id);

        if(!isset($user))
        {
            Toastr::warning(translate('This account has been deleted, you can not modify the status!!'));
            return back();
        }

        $wallet_status = Helpers::get_business_settings('wallet_status');
        $loyalty_point_status = Helpers::get_business_settings('loyalty_point_status');
        $loyalty_point = CustomerManager::count_loyalty_point_for_amount($refund->order_details_id);

        if( $loyalty_point_status == 1)
        {

            if($user->loyalty_point < $loyalty_point && ($request->refund_status == 'refunded' || $request->refund_status == 'approved'))
            {
                Toastr::warning(translate('Customer has not sufficient loyalty point to take refund for this order!!'));
                return back();
            }
        }

   

        if($request->refund_status == 'refunded' && $refund->status != 'refunded')
        {
            $order = Order::find($refund->order_id);
            if($order->seller_is == 'admin')
            {
                 
                $admin_wallet = AdminWallet::where('admin_id',$order->seller_id)->first();
                $admin_wallet->inhouse_earning = $admin_wallet->inhouse_earning - $refund->amount;
                $admin_wallet->save();

                $transaction = new RefundTransaction;
                $transaction->order_id = $refund->order_id;
                $transaction->payment_for = 'Refund Request';
                $transaction->payer_id = $order->seller_id;
                $transaction->payment_receiver_id = $refund->customer_id;
                $transaction->paid_by = $order->seller_is;
                $transaction->paid_to = 'customer';
                $transaction->payment_method = $request->payment_method;
                $transaction->payment_status = $request->payment_method !=null?'paid':'unpaid';
                $transaction->amount = $refund->amount;
                $transaction->transaction_type = 'Refund';
                $transaction->order_details_id = $refund->order_details_id;
                $transaction->refund_id = $refund->id;
                $transaction->branch_id = $order->branch_id ?? 1;
                $transaction->save();
       
            }else{
              
                $seller_wallet = SellerWallet::where('seller_id',$order->seller_id)->first();
                $seller_wallet->total_earning = $seller_wallet->total_earning - $refund->amount;
                $seller_wallet->save();

                $transaction = new RefundTransaction;
                $transaction->order_id = $refund->order_id;
                $transaction->payment_for = 'Refund Request';
                $transaction->payer_id = $order->seller_id;
                $transaction->payment_receiver_id = $refund->customer_id;
                $transaction->paid_by = $order->seller_is;
                $transaction->paid_to = 'customer';
                $transaction->payment_method = $request->payment_method;
                $transaction->payment_status = $request->payment_method !=null?'paid':'unpaid';
                $transaction->amount = $refund->amount;
                $transaction->transaction_type = 'Refund';
                $transaction->order_details_id = $refund->order_details_id;
                $transaction->refund_id = $refund->id;
                $transaction->branch_id = $order->branch_id ?? 1;
                $transaction->save();
            }
                 
           
            if($order['payment_method'] == 'adcb'){
              
                $transaction_ref = str_replace("ADCB_", "", $order['transaction_ref']);
                
                $refund_status=Helpers::adcb_refund_callback(BackEndHelper::usd_to_currency($refund->amount),$transaction_ref);
                
                if($refund_status == "APPROVED"){
                    
                    $user = User::find($order->customer_id);
                    $fcm_token = $user->cm_firebase_token;
                    $value = Helpers::order_status_update_message('refund_to_digital');
                    Helpers::brand_master_order_status_messages($order->id, $user->id, 'refund_to_digital');
                     
                    if($fcm_token && $value){
                  
                        $data = [
                            'title' => translate('order'),
                            'description' => translate('Refund amount: ' . BackEndHelper::usd_to_currency($order->order_amount) .' '. $value),
                            'order_id' => $order->id,
                            'image' => '',
                        ];
                       
                        // Helpers::send_push_notif_to_device($fcm_token, $data);
                    }
                    
                    $order_details = OrderDetail::find($refund->order_details_id);

                    $refund_status = new RefundStatus;
                    $refund_status->refund_request_id = $refund->id;
                    $refund_status->change_by = 'admin';
                    $refund_status->change_by_id = auth('admin')->id();
                    $refund_status->status = $request->refund_status;
                    
                    if($request->refund_status == 'refunded')
                    {
                       
                        $order_details->refund_request = 4;
                        $refund->payment_info = $request->payment_info;
                        $refund_status->message = $request->payment_info;
       
                        if($loyalty_point > 0 && $loyalty_point_status == 1)
                        {
                            CustomerManager::create_loyalty_point_transaction($refund->customer_id, $refund->order_id, $loyalty_point, 'refund_order');
                        }
        
                        $wallet_add_refund = Helpers::get_business_settings('wallet_add_refund');
          
                        if($wallet_add_refund==1 && $request->payment_method == 'customer_wallet')
                        {
                           
                            $user = User::find($order->customer_id);
                            $fcm_token = $user->cm_firebase_token;
                            $value = Helpers::order_status_update_message('refund_to_wallet');
                            Helpers::brand_master_order_status_messages($order->id, $user->id, 'refund_to_wallet');
                           
                            if($fcm_token && $value){
                                $data = [
                                    'title' => translate('order'),
                                    'description' => translate('Refund amount : ' . BackEndHelper::usd_to_currency($refund->amount) .' '.$value),
                                    'order_id' => $order->id,
                                    'image' => '',
                                ];
                                try{
                                    Helpers::send_push_notif_to_device($fcm_token, $data);
                                }catch(\Exception $ex){
                                    
                                }
                                
                            }
                            CustomerManager::create_wallet_transaction($refund->customer_id, Convert::default($refund->amount), 'order_refund','order_refund',$order->id);
                            
                        }
                    }
                    $order_details->save();
        
                    $refund->status = $request->refund_status;
                    $refund->change_by = 'admin';
                    $refund->save();
                    $refund_status->save();
                         
                    Toastr::success(translate('amount_refuned_successfully'));
                      return back();
                   
                }else{
                    //  return 123; 
                   Toastr::error(translate($refund_status)); 
                }
            }
            
        }
       
        if($refund->status != 'refunded')
        {
            $image_array = [];

            if ($request->hasFile('imageUpload')) {
                foreach ($request->file('imageUpload') as $file) {
                    if ($file->isValid()) {
                        $extension = $file->getClientOriginalExtension(); // e.g., pdf, png, jpg
                        $image_array[] = ImageManager::upload('refund/', $extension, $file);
                    }
                }
            }
            
            $order_details = OrderDetail::find($refund->order_details_id);

            $refund_status = new RefundStatus;
            $refund_status->refund_request_id = $refund->id;
            $refund_status->change_by = 'admin';
            $refund_status->change_by_id = auth('admin')->id();
            $refund_status->status = $request->refund_status;
            $refund_status->documents = json_encode($image_array);
            if($request->refund_status == 'pending')
            {
                $order_details->refund_request = 1;
            }
            elseif($request->refund_status == 'approved')
            {
                $order_details->refund_request = 2;
                $refund->approved_note = $request->approved_note;

                $refund_status->message = $request->approved_note;

            }
            elseif($request->refund_status == 'rejected')
            {
                $order_details->refund_request = 3;
                $refund->rejected_note = $request->rejected_note;

                $refund_status->message = $request->rejected_note;
            }
            elseif($request->refund_status == 'pick_up')
            {
                $order_details->refund_request = 5;
                $refund->pickup_note = $request->pickup_note;
                $refund_status->message = $request->pickup_note;
            }
            elseif($request->refund_status == 'refunded')
            {
                $order_details->refund_request = 4;
                $refund->payment_info = $request->payment_info;
                $refund_status->message = $request->payment_info;

                if($loyalty_point > 0 && $loyalty_point_status == 1)
                {
                    CustomerManager::create_loyalty_point_transaction($refund->customer_id, $refund->order_id, $loyalty_point, 'refund_order');
                }

                $wallet_add_refund = Helpers::get_business_settings('wallet_add_refund');

                if($wallet_add_refund==1 && $request->payment_method == 'customer_wallet')
                {
                    $user = User::find($order->customer_id);
                    $fcm_token = $user->cm_firebase_token;
                    $value = Helpers::order_status_update_message('refund_to_wallet');
                    Helpers::brand_master_order_status_messages($order->id, $user->id, 'refund_to_wallet');
                    if($fcm_token && $value){
                        $data = [
                            'title' => translate('order'),
                            'description' => translate('Refund amount : ' . BackEndHelper::usd_to_currency($refund->amount) .' '.$value),
                            'order_id' => $order->id,
                            'image' => '',
                        ];
                        try{
                            Helpers::send_push_notif_to_device($fcm_token, $data);
                        } catch(\Exception $ex){
                            
                        }
                        
                    }
                    CustomerManager::create_wallet_transaction($refund->customer_id, Convert::default($refund->amount), 'order_refund','order_refund',$order->id);
                    
                }
            }
            $order_details->save();

            $refund->status = $request->refund_status;
            $refund->change_by = 'admin';
            $refund->save();
            $refund_status->save();


            Toastr::success(translate('refund_status_updated!!'));
            return back();

        }else{
            Toastr::warning(translate('refunded status can not be changed!!'));
            return back();
        }

 
    }
    
    
    public function assignDeliveryMan(Request $request)
    {
        try {
            if ($request->filled(['order_detail_id', 'delivery_man_id'])) {
                $orderDetail = OrderDetail::findOrFail($request->order_detail_id);
                $orderDetail->delivery_man_id = $request->delivery_man_id;
                $orderDetail->updated_at = now();
                $orderDetail->save();

                $order = Order::find($orderDetail->order_id);
                $order->replacement_status = 'returned';
                $order->save();

                Toastr::success(translate('Refund deliveryman assigned successfully!'));
            } else {
                Toastr::error(translate('Refund deliveryman assignment failed!'));
            }
        } catch (\Exception $ex) {
            Toastr::error(translate('Something went wrong!'));
        }
        return back();
    }
    
    public function index()
    {
        return view('admin-views.refund.index');
    }
    public function update(Request $request)
    {
        $request->validate([
            'refund_day_limit' => 'required',
        ]);

        DB::table('business_settings')->updateOrInsert(['type' => 'refund_day_limit'], [
            'value' => $request['refund_day_limit']
        ]);
        Toastr::success(translate('refund_day_limit_updated!!'));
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
