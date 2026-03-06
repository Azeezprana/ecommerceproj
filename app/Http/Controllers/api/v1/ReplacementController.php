<?php

namespace App\Http\Controllers\api\v1;

use App\CPU\CartManager;
use App\CPU\Convert;
use App\CPU\Helpers;
use App\CPU\OrderManager;
use App\Http\Controllers\Controller;
use App\Model\Admin;
use App\Model\Cart;
use App\Model\Order;
use App\Model\OrderDetail;
use App\Model\Seller;
use App\Model\ShippingAddress;
use App\Traits\CommonTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use function App\CPU\translate;
use App\Model\RefundRequest;
use App\CPU\ImageManager;
use App\Model\DeliveryMan;
use App\CPU\CustomerManager;
use App\CPU\BackEndHelper;
use Carbon\Carbon;
use App\Model\TimeSlot;
use App\Model\BusinessSetting;
use App\Model\CartShipping;
use App\Model\CorporateUser;
use App\Model\Coupon;
use App\User;
use App\Model\Color;
use App\Model\Product;
use App\Model\Branch;
use App\CPU\WMSIntegration;
use App\Model\ReplacementReason;
use App\Model\ReplaceableRequest;

class ReplacementController extends Controller
{
    use CommonTrait;
    
    public function get_order_replacement_reason_list(Request $request)
    {
        $cancelreason = ReplacementReason::orderBy('created_at', 'ASC')
            ->when($request->search, function ($query) use($request){
                $query->where('reason', 'like', "%{$request->search}%");
            })
            ->get();

        return response()->json($cancelreason, 200);
    }
    
    public function getReplacementReasons(Request $request)
    {
        // Validate request (optional but recommended)
        $validator = Validator::make($request->all(), [
            'branch_id' => 'nullable|integer',
            'search'    => 'nullable|string|max:100',
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors'  => Helpers::error_processor($validator)
            ], 422);
        }
    
        $branch_id = $request->branch_id ?? 1;
    
        $reasons = ReplacementReason::where('status', 1)
            ->where('type', 'replacement')
            ->when($branch_id, function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
            ->when($request->search, function ($query) use ($request) {
                return $query->where('reason', 'like', '%' . $request->search . '%');
            })
            ->orderBy('reason', 'ASC')
            ->get();
    
        return response()->json([
            'message' => 'Replacement reasons fetched successfully',
            'data'    => $reasons
        ], 200);
    }
    
    
    public function replacement_request(Request $request)
    {
        $order_details = OrderDetail::find($request->order_details_id);

        $user = $request->user();

        if($order_details->delivery_status == 'delivered')
        {
            $order = Order::find($order_details->order_id);
            
            $total_product_price = 0;
            $refund_amount = 0;
            $data = [];
            foreach ($order->details as $key => $or_d) {
                $total_product_price += ($or_d->qty*$or_d->price) + $or_d->tax - $or_d->discount;
            }

            $subtotal = ($order_details->price * $order_details->qty) - $order_details->discount + $order_details->tax;

            $coupon_discount = ($order->discount_amount*$subtotal)/$total_product_price;

            $refund_amount = $subtotal - $coupon_discount;
            
            $data['product_id'] = $order_details->product_id; 
            $data['product_price'] = $order_details->price;
            $data['quntity'] = $order_details->qty;
            $data['product_total_discount'] = $order_details->discount;
            $data['product_total_tax'] = $order_details->tax;
            $data['subtotal'] = $subtotal;
            $data['coupon_discount'] = $coupon_discount;
            $data['refund_amount'] = $refund_amount;

            $refund_day_limit = Helpers::get_business_settings('replacement_day_limit');
            $order_details_date = $order_details->created_at;
            $current = \Carbon\Carbon::now();
            $length = $order_details_date->diffInDays($current);
            $expired = false;
            $already_requested = false;
            if($order_details->replaceable_or_exchangeable_status != 0)
            {
                $already_requested = true;
            }
            if($length > $refund_day_limit )
            {
                $expired = true;
            }
            return response()->json(['already_requested'=>$already_requested,'expired'=>$expired,'refund'=>$data], 200);
        }else{
            return response()->json(['message'=>translate('You_can_request_for_replacement_after_order_delivered')], 200);
        }

    }
    
    
    // public function store_replacement(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //                 'request_type' => 'required',
                    
    //                 ]);
    //                 if ($validator->fails()) {
    //                     return response()->json(['errors' => Helpers::error_processor($validator)], 403);
    //                 }
                    
                    
    //     if($request['request_type']=='replacement'){
            
            
            
    //         $order_details = OrderDetail::find($request->order_details_id);
    //         if($order_details->replaceable_or_exchangeable_status == 0){
                
    //             $validator = Validator::make($request->all(), [
    //                 'order_details_id' => 'required',
    //                 'amount' => 'required',
    //                 'replacement_reason' => 'required',
    //                 'quntity' => 'required'
    
    //             ]);
    //             if ($validator->fails()) {
    //                 return response()->json(['errors' => Helpers::error_processor($validator)], 403);
    //             }
                
                
    //             $user = $request->user();
                
    //             $refund_request = new ReplaceableRequest;
    //             $refund_request->order_details_id = $request->order_details_id;
    //             $refund_request->customer_id = $request->user()->id;
    //             $refund_request->status = 'pending';
    //             $refund_request->amount = $request->amount;
    //             $refund_request->product_id = $order_details->product_id;
    //             $refund_request->order_id = $order_details->order_id;
    //             $refund_request->replaceable_reason = $request->replacement_reason;
    //             $refund_request->branch_id = $order->branch_id??1;
        
    //             if ($request->file('images')) {
    //                 foreach ($request->file('images') as $img) {
    //                     $product_images[] = ImageManager::upload('replacement/', 'png', $img);
    //                 }
    //                 $refund_request->images = json_encode($product_images);
    //             }
    //             $refund_request->save();
        
    //             $order_details->replaceable_or_exchangeable_status = 1;
    //             $order_details->replacement_qty = $request->quntity;
    //             $order_details->save();
    //             return response()->json(translate('replacement_request_updated_successfully!!'), 200);
    //         }else{
    //             return response()->json(translate('already_applied_for_replacement_request!!'), 302);
    //         }
            
    //     }else{
    //         $order_details = OrderDetail::find($request->order_details_id);

    //         $user = $request->user();
    
    
    //         $loyalty_point_status = Helpers::get_business_settings('loyalty_point_status');
    //         if($loyalty_point_status == 1)
    //         {
    //             $loyalty_point = CustomerManager::count_loyalty_point_for_amount($request->order_details_id);
    
    //             if($user->loyalty_point < $loyalty_point)
    //             {
    //                 return response()->json(translate('you have not sufficient loyalty point to refund this order!!'), 200);
    //             }
    //         }
    
    //         if($order_details->refund_request == 0){
    
    //             $validator = Validator::make($request->all(), [
    //                 'order_details_id' => 'required',
    //                 'amount' => 'required',
    //                 'replacement_reason' => 'required'
    
    //             ]);
    //             if ($validator->fails()) {
    //                 return response()->json(['errors' => Helpers::error_processor($validator)], 403);
    //             }
    //             $refund_request = new RefundRequest;
    //             $refund_request->order_details_id = $request->order_details_id;
    //             $refund_request->customer_id = $request->user()->id;
    //             $refund_request->status = 'pending';
    //             $refund_request->amount = $request->amount;
    //             $refund_request->product_id = $order_details->product_id;
    //             $refund_request->order_id = $order_details->order_id;
    //             $refund_request->refund_reason = $request->replacement_reason;
    
    //             if ($request->file('images')) {
    //                 foreach ($request->file('images') as $img) {
    //                     $product_images[] = ImageManager::upload('refund/', 'png', $img);
    //                 }
    //                 $refund_request->images = json_encode($product_images);
    //             }
    //             $refund_request->save();
    
    //             $order_details->refund_request = 1;
    //             $order_details->replacement_qty = $request->quntity;
    //             $order_details->save();
    
    //             return response()->json(translate('refunded_request_updated_successfully!!'), 200);
    //         }else{
    //             return response()->json(translate('already_applied_for_refund_request!!'), 302);
    //         }
    //     }

    // }
    
    public function store_replacement(Request $request)
    {
        // Basic validation
        $validator = Validator::make($request->all(), [
            'request_type'      => 'required|in:replacement,refund',
            'order_details_id'  => 'required|exists:order_details,id',
            'amount'            => 'required|numeric',
            'replacement_reason'=> 'required|string',
            'quantity'          => 'nullable|integer|min:1',
            'images.*'          => 'nullable|image|mimes:jpg,jpeg,png|max:2048'
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'errors' => Helpers::error_processor($validator)
            ], 422);
        }
    
        $orderDetails = OrderDetail::find($request->order_details_id);
    
        if (!$orderDetails) {
            return response()->json(['message' => 'Order details not found'], 404);
        }
    
        $user = $request->user();
    
        // =========================
        // REPLACEMENT REQUEST
        // =========================
        if ($request->request_type === 'replacement') {
    
            if ($orderDetails->replaceable_or_exchangeable_status == 1) {
                return response()->json([
                    'message' => 'Already applied for replacement request'
                ], 409);
            }
    
            $replacement = new ReplaceableRequest();
            $replacement->order_details_id     = $orderDetails->id;
            $replacement->customer_id          = $user->id;
            $replacement->status               = 'pending';
            $replacement->amount               = $request->amount;
            $replacement->product_id           = $orderDetails->product_id;
            $replacement->order_id             = $orderDetails->order_id;
            $replacement->replaceable_reason   = $request->replacement_reason;
            $replacement->branch_id            = $orderDetails->branch_id ?? 1;
    
            // Upload Images
            if ($request->hasFile('images')) {
                $productImages = [];
                foreach ($request->file('images') as $img) {
                    $productImages[] = ImageManager::upload('replacement/', 'png', $img);
                }
                $replacement->images = json_encode($productImages);
            }
    
            $replacement->save();
    
            $orderDetails->replaceable_or_exchangeable_status = 1;
            $orderDetails->replacement_qty = $request->quantity ?? 1;
            $orderDetails->save();
    
            return response()->json([
                'message' => 'Replacement request submitted successfully'
            ], 200);
        }
    
        // =========================
        // REFUND REQUEST
        // =========================
    
        if ($orderDetails->refund_request == 1) {
            return response()->json([
                'message' => 'Already applied for refund request'
            ], 409);
        }
    
        // Loyalty point check
        $loyaltyPointStatus = Helpers::get_business_settings('loyalty_point_status');
        if ($loyaltyPointStatus == 1) {
            $requiredPoints = CustomerManager::count_loyalty_point_for_amount($orderDetails->id);
    
            if ($user->loyalty_point < $requiredPoints) {
                return response()->json([
                    'message' => 'Insufficient loyalty points to refund this order'
                ], 400);
            }
        }
    
        $refund = new RefundRequest();
        $refund->order_details_id = $orderDetails->id;
        $refund->customer_id      = $user->id;
        $refund->status           = 'pending';
        $refund->amount           = $request->amount;
        $refund->product_id       = $orderDetails->product_id;
        $refund->order_id         = $orderDetails->order_id;
        $refund->refund_reason    = $request->replacement_reason;
    
        if ($request->hasFile('images')) {
            $productImages = [];
            foreach ($request->file('images') as $img) {
                $productImages[] = ImageManager::upload('refund/', 'png', $img);
            }
            $refund->images = json_encode($productImages);
        }
    
        $refund->save();
    
        $orderDetails->refund_request = 1;
        $orderDetails->replacement_qty = $request->quantity ?? 1;
        $orderDetails->save();
    
        return response()->json([
            'message' => 'Refund request submitted successfully'
        ], 200);
    }
    
    
    public function stock_check(Request $request){    
        $order_details = OrderDetail::find($request['order_details_id']);
        $order = Order::find($order_details->order_id);
        $product_in=Product::where('id',$order_details->product_id)->active()->get();
        if(isset($product_in))
        {
            $product=Product::where('id',$order_details->product_id)->active()->first();
            if($product->current_stock>0){
                
            }else{
                return response()->json(['message'=>translate('sorry_stock_is_not_available, you_can_choose_refund_request !')], 202); 
                
            }
            
            if ($order_details['variant'] != null) {
                $type = $order_details['variant'];
                $var_store = [];
                foreach (json_decode($product['variation'], true) as $var) {
                    if ($type == $var['type']) {
                        if($var['qty']>0){
                            
                        }else{
                            return response()->json(['message'=>translate('sorry_stock_is_not_available, you_can_choose_refund_request !')], 202);  
                            
                        }
                    }   
                }
                
            }
        }
        return response()->json(['message'=>translate('ok')], 200); 
    }
    
    
    public function replacement_details(Request $request)
    {
        $order_details = OrderDetail::find($request->id);
        $refund = ReplaceableRequest::where('customer_id',$request->user()->id)
                                ->where('order_details_id',$order_details->id )->get();
        $refund = $refund->map(function($query){
            $query['images'] = json_decode($query['images']);
            return $query;
        });

        $order = Order::find($order_details->order_id);

            $total_product_price = 0;
            $refund_amount = 0;
            $data = [];
            foreach ($order->details as $key => $or_d) {
                $total_product_price += ($or_d->qty*$or_d->price) + $or_d->tax - $or_d->discount;
            }

            $subtotal = ($order_details->price * $order_details->qty) - $order_details->discount + $order_details->tax;

            $coupon_discount = ($order->discount_amount*$subtotal)/$total_product_price;

            $refund_amount = $subtotal - $coupon_discount;

            $data['product_price'] = $order_details->price;
            $data['quntity'] = $order_details->qty;
            $data['product_total_discount'] = $order_details->discount;
            $data['product_total_tax'] = $order_details->tax;
            $data['subtotal'] = $subtotal;
            $data['coupon_discount'] = $coupon_discount;
            $data['refund_amount'] = $refund_amount;
            $data['refund_request']=$refund;

        return response()->json($data, 200);
    }
    
    
    public function update_replacement_qty(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_detail_id' => 'required', 
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
         
            OrderDetail::where(['id' => $request->order_detail_id])->update([ 
                 'replacement_qty'=>$request['replacement_qty'], 
            ]);

            return response()->json(translate('Added Sussecfully'), 200); 
    }
}
