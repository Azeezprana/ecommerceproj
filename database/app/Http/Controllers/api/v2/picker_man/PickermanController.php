<?php

namespace App\Http\Controllers\api\v2\picker_man;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\DeliveryHistory;
use App\Model\DeliveryMan;
use App\Model\PickerMan;
use App\Model\Order;
use App\Model\OrderDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Model\BusinessSetting;
use App\Model\Branch;


class PickermanController extends Controller
{

    public function get_profile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = PickerMan::where(['auth_token' => $request['token']])->first();
        if (isset($dm) == false) {
            return response()->json([
                'errors' => [
                    ['code' => 'picker-man', 'message' => 'Invalid token!']
                ]
            ], 401);
        }
        return response()->json($dm, 200);
    }



    public function update_fcm_token(Request $request)
    {
        return response()->json(['message'=>$request['token']], 200);
        $validator = Validator::make($request->all(), [
            'token' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = PickerMan::where(['auth_token' => $request['token']])->first();
        if (isset($dm) == false) {
            return response()->json([
                'errors' => [
                    ['code' => 'picker-man', 'message' => 'Invalid token!']
                ]
            ], 401);
        }

        PickerMan::where(['id' => $dm['id']])->update([
            'fcm_token' => $request['fcm_token']
        ]);

        return response()->json(['message'=>'successfully updated!'], 200);
    }


    public function picker_update_order_status(Request $request)
    {
       
        $validator = Validator::make($request->all(), [
            'token' => 'required',
            'order_id' => 'required',
            'status' => 'required'
        ]);
         
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        
        $dm = PickerMan::where(['auth_token' => $request['token']])->first();
        if (isset($dm) == false) {
            return response()->json([
                'errors' => [
                    ['code' => 'picker-man', 'message' => 'Invalid token!']
                ]
            ], 401);
        }
        
        Order::where(['id' => $request['order_id'], 'picker_man_id' => $dm['id']])->update([
            'order_status' => $request['status'],
        ]);
        
        if($request['status']=='pickingcompleted'){
                $orderd= Order::where(['id' => $request['order_id'], 'picker_man_id' => $dm['id']])->first();
                
            Order::where(['id' => $request['order_id'], 'picker_man_id' => $dm['id']])->update([
                'order_status' => $request['status'],'picking_completed_date'=>date('Y-m-d H:i:s',strtotime(now()))
            ]);
            if($orderd->partially_picked_status==1){

                $od=OrderDetail::where('order_id',$request['order_id'])->get();

                foreach($od as $details){

                    $qty=$details['qty']-$details['partially_picked_qty'];

                    OrderDetail::where(['order_id' => $details['orderId'],'id'=>$details['id'],'product_id' => $details['product_id']])

                    ->update(['scanned_qty' => $details['scanned_qty'],'partially_picked_qty'=>$details['scanned_qty'],'temp_partially_picked_qty'=>$qty,'updated_at'=>now()]);

                }

            }

        }

        

        if($request['status']=='partially_picked'){

            Order::where(['id' => $request['order_id'], 'picker_man_id' => $dm['id']])->update([

                'order_status' => $request['status'],'updated_at'=>now(),'partially_picked_status'=>1

            ]);

            $data = json_decode($request['scannedModel'], true);

            

            foreach($data['scannedModel'] as $details)

            {

                if(!empty($details['order_detail_id'])){

                    

                    OrderDetail::where(['order_id' => $details['orderId'],'id'=>$details['order_detail_id'],'product_id' => $details['productId']])

                    ->update(['scanned_qty' => $details['scannedQty'],'partially_picked_qty'=>$details['scannedQty'],'updated_at'=>now()]);

                }else{

                    

                    OrderDetail::where(['order_id' => $details['orderId'],'product_id' => $details['productId']])

                    ->update(['scanned_qty' => $details['scannedQty'],'partially_picked_qty'=>$details['scannedQty'],'updated_at'=>now()]);

                }

                

            }

        }
        
        //return response()->json(102);
        $order=Order::find($request['order_id']);
        $fcm_token=$order->customer->cm_firebase_token;

        if ($request['status']=='picking'){
            $value=Helpers::order_status_update_message('picker_assign');
            Helpers::brand_master_order_status_messages($order->id, $order->customer_id, 'picking');
        }elseif ($request['status']=='pickingcompleted'){
            $value=Helpers::order_status_update_message('pickingcompleted');
            Helpers::brand_master_order_status_messages($order->id, $order->customer_id, 'pickingcompleted');
            if($request['status']=='pickingcompleted')
            {
            //   $prana_tenant_id=BusinessSetting::where(['type' => 'prana_tenantId'])->first();
            //   if($prana_tenant_id!=null){
            //         $orderid=$order['id'];
            //         $loc_code=$order['branch_id'];
            //         $loc_name=Branch::where(['id'=>settype($loc_code,'integer')])->first();
            //         $prana_tenant_id=BusinessSetting::where(['type' => 'prana_tenantId'])->first();
            //         $tenantid=$prana_tenant_id['value'];
            //         $loc=$loc_name['name'];
            //         Helpers::Inventory_Update($tenantid,$orderid,$loc);
            //     }
            }
        }

        try {
            if ($value){
                $data=[
                    'title'=>'Order',
                    'description'=>$value,
                    'order_id'=>$order['id'],
                    'image'=>'',
                ];
                Helpers::send_push_notif_to_device($fcm_token,$data);
            }
        } catch (\Exception $e) {

        }

        return response()->json(['message' => 'Status updated'], 200);
    }


    public function picker_get_current_order(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = PickerMan::where(['auth_token' => $request['token']])->first();
        if (isset($dm) == false) {
            return response()->json([
                'errors' => [
                    ['code' => 'picker-man', 'message' => 'Invalid token!']
                ]
            ], 401);
        }
        $orders = Order::with(['customer'])->whereIn('order_status', ['pending', 'confirmed', 'processing', 'picking'])
            ->where(['picker_man_id' => $dm['id']])->get();

        return response()->json($orders, 200);
    }


    public function picker_get_hold_order(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = PickerMan::where(['auth_token' => $request['token']])->first();
        if (isset($dm) == false) {
            return response()->json([
                'errors' => [
                    ['code' => 'picker-man', 'message' => 'Invalid token!']
                ]
            ], 401);
        }

            $orders_list = Order::with(['customer'])->whereIn('order_status', ['pending', 'confirmed', 'processing', 'picking','hold'])
            ->where(['picker_man_id' => $dm['id']])->get();
        return response()->json($orders_list, 200);
    }

   public function picker_update_hold_order_status(Request $request)
    {


        $validator = Validator::make($request->all(), [
                        'orderId' => 'required'

        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }


        foreach($request['scannedModel'] as $details)
        {
            $a=$details['orderId'];
            $b=$details['productId'];
            OrderDetail::where(['order_id' => $details['orderId'],'id'=> $details['orderDetailId'] ,'product_id' => $details['productId']])->update(['scanned_qty' => $details['scannedQty']]);
        }

        Order::where(['id' => $request['orderId']])->update(['order_status' => $request['status'],'hold_order_comments' => $request['reason']]);
        $order=Order::find($request['orderId']);
        //$fcm_token=$order->customer->cm_firebase_token;
        if ($request['status']=='hold'){
            $value=Helpers::order_status_update_message('hold');
            Helpers::brand_master_order_status_messages($order->id, $order->customer_id, 'hold');
        }
        return response()->json(['message' => 'Order Hold Successfully'], 200);
    }

    public function picker_get_order_details(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = PickerMan::where(['auth_token' => $request['token']])->first();
        if (isset($dm) == false) {
            return response()->json([
                'errors' => [
                    ['code' => 'picker-man', 'message' => 'Invalid token!']
                ]
            ], 401);
        }
        $order = Order::with(['details'])->where(['picker_man_id' => $dm['id'], 'id' => $request['order_id']])->first();

        $details = $order->details;
        foreach ($details as $det) {
            $det['add_on_ids'] = json_decode($det['add_on_ids']);
            $det['add_on_qtys'] = json_decode($det['add_on_qtys']);
            $det['variation'] = json_decode($det['variation']);
            $det['product_details'] = Helpers::product_data_formatting(json_decode($det['product_details'], true));
        }
        return response()->json($details, 200);
    }


    public function get_order_details(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = PickerMan::where(['auth_token' => $request['token']])->first();
        if (isset($dm) == false) {
            return response()->json([
                'errors' => [
                    ['code' => 'picker-man', 'message' => 'Invalid token!']
                ]
            ], 401);
        }
        $order = Order::with(['details'])->where(['picker_man_id' => $dm['id'], 'id' => $request['order_id']])->first();
        
        
        // $ean_numbers=DB::query()
        //                 ->select('p.id','ep.ean_number') // need to use selectRaw for aggregate values like this.
        //                 ->from('order_details', 'od')
        //                 ->join('orders as o', 'o.id', 'od.order_id')
        //                 ->join('products as p','od.product_id','p.id')
        //                 ->join('ean_products as ep','ep.code','p.code')
        //                 ->where('o.picker_man_id', $dm['id'])
        //                 ->where('o.id', $request['order_id'])
        //                 ->get();
       // return response()->json($ean_numbers);
        $details = $order->details;
    
        
        
        foreach ($details as $det) {
            
            $det['add_on_ids'] = json_decode($det['add_on_ids']);
            $det['add_on_qtys'] = json_decode($det['add_on_qtys']);
            $det['variation'] = json_decode($det['variation']);
            $det['product_details'] = Helpers::product_data_formatting(json_decode($det['product_details'], true));
        }
        
        return response()->json($details, 200);
    }
    
    
    public function scan_ean_code(Request $request){
       
        $validator = Validator::make($request->all(), [
            'token' => 'required'
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        
        $dm = PickerMan::where(['auth_token' => $request['token']])->first();
        if (isset($dm) == false) {
            return response()->json([
                'errors' => [
                    ['code' => 'picker-man', 'message' => 'Invalid token!']
                ]
            ], 401);
        }
        $eancode=$request['product_id'];
        
        $order_id=$request['order_id'];
        
        $ean_numbers=DB::query()
            ->select('p.id','ep.ean_number') // need to use selectRaw for aggregate values like this.
            ->from('order_details', 'od')
            ->join('orders as o', 'o.id', 'od.order_id')
            ->join('products as p','od.product_id','p.id')
            ->join('ean_products as ep','ep.code','p.code')
            ->where('o.picker_man_id', $dm['id'])
            ->where('o.id', $request['order_id'])
            ->where('od.product_id', $eancode)
            ->orwhere('ep.ean_number', $eancode)
            ->get();
            if($ean_numbers->count()==0){
                $ean_numbers=DB::query()
            ->select('p.id') // need to use selectRaw for aggregate values like this.
            ->from('order_details', 'od')
            ->join('orders as o', 'o.id', 'od.order_id')
            ->join('products as p','od.product_id','p.id')
            ->where('o.picker_man_id', $dm['id'])
            ->where('o.id', $request['order_id'])
            ->where('od.product_id', $eancode)
            ->get();
            }
        
        
        
        
        return response()->json($ean_numbers, 200);
    }
    
    public function scan_ean_code_dev(Request $request){
       
        $validator = Validator::make($request->all(), [
            'token' => 'required'
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        
        $dm = PickerMan::where(['auth_token' => $request['token']])->first();
        if (isset($dm) == false) {
            return response()->json([
                'errors' => [
                    ['code' => 'picker-man', 'message' => 'Invalid token!']
                ]
            ], 401);
        }
        $eancode=$request['product_id'];
        
        $order_id=$request['order_id'];
        
         $ean_numbers=DB::query()
                        ->from('products as p')
                        ->join('order_details as od', 'p.id', '=', 'od.product_id')
                        ->join('orders as o', 'o.id', '=', 'od.order_id')
                        ->join('ean_products as e', 'e.code', '=', 'p.code')
                        ->select('od.product_id', 'od.id', 'od.order_id', 'od.variant_skucode')
                        ->where(function ($query) use ($request) {
                            $query->where('p.code', '=', $request->input('product_id'))
                                ->orWhere('od.variant_skucode', '=', $request->input('product_id'))
                                ->orWhere('e.ean_number', '=', $request->input('product_id'));
                        })
                        ->where('od.order_id', '=', $request->input('order_id'))
                        ->where('o.picker_man_id', '=', $dm['id'])
                        ->get();
        if($ean_numbers->count()==0){
           $ean_numbers = DB::table('products as p')
                            ->join('order_details as od', 'p.id', '=', 'od.product_id')
                            ->join('orders as o', 'o.id', '=', 'od.order_id')
                            ->select('od.product_id', 'od.id', 'od.order_id', 'od.variant_skucode')
                            ->where(function ($query) use ($request) {
                                $query->where('p.code', '=', $request->input('product_id'))
                                      ->orWhere('od.variant_skucode', '=', $request->input('product_id'));
                            })
                            ->where('od.order_id', '=', $request->input('order_id'))
                            ->where('o.picker_man_id', '=', $dm['id'])
                            ->get();
        }
        
        return response()->json($ean_numbers, 200);
    }

    public function get_current_orders(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();
        if (isset($dm) == false) {
            return response()->json([
                'errors' => [
                    ['code' => 'delivery-man', 'message' => 'Invalid token!']
                ]
            ], 401);
        }
        $orders = Order::with(['customer'])->whereIn('order_status', ['pending', 'confirmed', 'processing', 'out_for_delivery'])
            ->where(['delivery_man_id' => $dm['id']])->get();
        return response()->json($orders, 200);
    }

    public function record_location_data(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required',
            'order_id' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();
        if (isset($dm) == false) {
            return response()->json([
                'errors' => [
                    ['code' => 'delivery-man', 'message' => 'Invalid token!']
                ]
            ], 401);
        }
        DB::table('delivery_histories')->insert([
            'order_id' => $request['order_id'],
            'deliveryman_id' => $dm['id'],
            'longitude' => $request['longitude'],
            'latitude' => $request['latitude'],
            'time' => now(),
            'location' => $request['location'],
            'created_at' => now(),
            'updated_at' => now()
        ]);
        return response()->json(['message' => 'location recorded'], 200);
    }

    public function get_order_history(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required',
            'order_id' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();
        if (isset($dm) == false) {
            return response()->json([
                'errors' => [
                    ['code' => 'delivery-man', 'message' => 'Invalid token!']
                ]
            ], 401);
        }

        $history = DeliveryHistory::where(['order_id' => $request['order_id'], 'deliveryman_id' => $dm['id']])->get();
        return response()->json($history, 200);
    }

    public function update_order_status(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required',
            'order_id' => 'required',
            'status' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();
        if (isset($dm) == false) {
            return response()->json([
                'errors' => [
                    ['code' => 'delivery-man', 'message' => 'Invalid token!']
                ]
            ], 401);
        }

        Order::where(['id' => $request['order_id'], 'delivery_man_id' => $dm['id']])->update([
            'order_status' => $request['status'],'out_for_delivery_date'=>now(),'delivery_completed_date'=>now()
        ]);

        $order=Order::find($request['order_id']);
        $fcm_token=$order->customer->cm_firebase_token;

        if ($request['status']=='out_for_delivery'){
            $value=Helpers::order_status_update_message('ord_start');
            Helpers::brand_master_order_status_messages($order->id, $order->customer_id, 'out_for_delivery');
        }elseif ($request['status']=='delivered'){
            $value=Helpers::order_status_update_message('delivery_boy_delivered');
            Helpers::brand_master_order_status_messages($order->id, $order->customer_id, 'delivered');
        }

        try {
            if ($value){
                $data=[
                    'title'=>'Order',
                    'description'=>$value,
                    'order_id'=>$order['id'],
                    'image'=>'',
                    'type' => 'order'
                ];
                Helpers::send_push_notif_to_device($fcm_token,$data);
            }
        } catch (\Exception $e) {

        }

        return response()->json(['message' => 'Status updated'], 200);
    }

    // public function get_order_details(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'token' => 'required'
    //     ]);
    //     if ($validator->fails()) {
    //         return response()->json(['errors' => Helpers::error_processor($validator)], 403);
    //     }
    //     $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();
    //     if (isset($dm) == false) {
    //         return response()->json([
    //             'errors' => [
    //                 ['code' => 'delivery-man', 'message' => 'Invalid token!']
    //             ]
    //         ], 401);
    //     }
    //     $order = Order::with(['details'])->where(['delivery_man_id' => $dm['id'], 'id' => $request['order_id']])->first();
    //     $details = $order->details;
    //     foreach ($details as $det) {
    //         $det['add_on_ids'] = json_decode($det['add_on_ids']);
    //         $det['add_on_qtys'] = json_decode($det['add_on_qtys']);
    //         $det['variation'] = json_decode($det['variation']);
    //         $det['product_details'] = Helpers::product_data_formatting(json_decode($det['product_details'], true));
    //     }
    //     return response()->json($details, 200);
    // }

    public function get_all_orders(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = PickerMan::where(['auth_token' => $request['token']])->first();
        if (isset($dm) == false) {
            return response()->json([
                'errors' => [
                    ['code' => 'picker-man', 'message' => 'Invalid token!']
                ]
            ], 401);
        }
        $orders = Order::with(['shippingAddress','customer'])->where(['picker_man_id' => $dm['id']])->get();
        return response()->json($orders, 200);
    }

    public function get_last_location(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $last_data = DeliveryHistory::where(['order_id' => $request['order_id']])->latest()->first();
        return response()->json($last_data, 200);
    }

    public function order_payment_status_update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();
        if (isset($dm) == false) {
            return response()->json([
                'errors' => [
                    ['code' => 'delivery-man', 'message' => 'Invalid token!']
                ]
            ], 401);
        }

        if (Order::where(['delivery_man_id' => $dm['id'], 'id' => $request['order_id']])->first()) {
            Order::where(['delivery_man_id' => $dm['id'], 'id' => $request['order_id']])->update([
                'payment_status' => $request['status']
            ]);
            return response()->json(['message' => 'Payment status updated'], 200);
        }
        return response()->json([
            'errors' => [
                ['code' => 'order', 'message' => 'not found!']
            ]
        ], 404);
    }
    
    public function picker_get_partial_picked_order(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = PickerMan::where(['auth_token' => $request['token']])->first();
        if (isset($dm) == false) {
            return response()->json([
                'errors' => [
                    ['code' => 'picker-man', 'message' => 'Invalid token!']
                ]
            ], 401);
        }
        $orders_list = Order::with(['customer'])->where('order_status', 'partially_picked')
            ->where(['picker_man_id' => $dm['id']])->get();

        return response()->json($orders_list, 200);
    }
    
     public function picker_get_partial_order(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = PickerMan::where(['auth_token' => $request['token']])->first();
        if (isset($dm) == false) {
            return response()->json([
                'errors' => [
                    ['code' => 'picker-man', 'message' => 'Invalid token!']
                ]
            ], 401);
        }

            $orders_list = Order::with(['customer'])->whereIn('order_status', ['partial'])
            ->where(['picker_man_id' => $dm['id']])->get();
        return response()->json($orders_list, 200);
    }

    public function picker_partial_picked_order_status(Request $request)
    {
        
        $validator = Validator::make($request->all(), [
                        'orderId' => 'required'

        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        
         if($request['status']=='partially_picked'){
            Order::where(['id' => $request['orderId']])->update([
                'order_status' => $request['status'],'updated_at'=>now(),'partially_picked_status'=>1
            ]);
            foreach($request['scannedModel'] as $details)
            {
                if(!empty($details['order_detail_id'])){
                    $od=OrderDetail::where(['order_id' => $details['orderId'],'id'=>$details['order_detail_id'],'product_id' => $details['productId']])->first();
                    $od_temp_qty=$od->partially_picked_qty??0;
                    $temp_qty=$details['scannedQty']-$od_temp_qty;
                    OrderDetail::where(['order_id' => $details['orderId'],'id'=>$details['order_detail_id'],'product_id' => $details['productId']])
                    ->update(['scanned_qty' => $details['scannedQty'],'partially_picked_qty'=>$details['scannedQty'],'temp_partially_picked_qty'=>$temp_qty,'partially_picked_status'=>1]);
                }else{
                    $od=OrderDetail::where(['order_id' => $details['orderId'],'id'=>$details['orderDetailId'],'product_id' => $details['productId']])->first();
                    $od_temp_qty=$od->partially_picked_qty??0;
                    $temp_qty=$details['scannedQty']-$od_temp_qty;
                    OrderDetail::where(['order_id' => $details['orderId'],'id'=>$details['orderDetailId'],'product_id' => $details['productId']])
                    ->update(['scanned_qty' => $details['scannedQty'],'partially_picked_qty'=>$details['scannedQty'],'temp_partially_picked_qty'=>$temp_qty,'partially_picked_status'=>1]);
                }
                
            }  
         }
        
            
        Order::where(['id' => $request['orderId']])->update(['order_status' => $request['status']]);
        $order=Order::find($request['orderId']);
        $fcm_token=$order->customer->cm_firebase_token;
        
        if ($request['status']=='partially_picked'){
            $value=Helpers::order_status_update_message('partially_picked');
        }
       
        if ($value && !empty($fcm_token)) {
            $data = [
                'title' => translate('order'),
                'description' => $value,
                'order_id' => $order['id'],
                'image' => '',
            ];
            
            Helpers::send_push_notif_to_device($fcm_token, $data);
        }
     
        return response()->json(['message' => 'Order Partially Picked Successfully'], 200);
    }

}
