<?php

namespace App\Http\Controllers\Web;

use App\CPU\ImageManager;
use App\Http\Controllers\Controller;
use App\Model\Order;
use App\Model\OrderDetail;
use App\Model\Review;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use function App\CPU\translate;

class ReviewController extends Controller
{
    // public function store(Request $request)
    // {
    //     $image_array = [];
    //     if ($request->has('fileUpload')) {
    //         foreach ($request->file('fileUpload') as $image) {
    //             array_push($image_array, ImageManager::upload('review/', 'png', $image));
    //         }
    //     }

    //     Review::updateOrCreate(
    //         [
    //             'delivery_man_id' => null,
    //             'customer_id' => auth('customer')->id(),
    //             'product_id' => $request->product_id
    //         ],
    //         [
    //             'customer_id' => auth('customer')->id(),
    //             'product_id' => $request->product_id,
    //             'comment' => $request->comment,
    //             'rating' => $request->rating,
    //             'attachment' => json_encode($image_array),
    //         ]
    //     );

    //     Toastr::success(translate('successfully_added_review'));
    //     return redirect()->route('account-order-details', ['id' => $request->order_id]);
    // }
    
    public function store(Request $request)
    {
        
        $image_array = [];
        if ($request->has('fileUpload')) {
            foreach ($request->file('fileUpload') as $image) {
                array_push($image_array, ImageManager::upload('review/', 'png', $image));
            }
        }

        Review::updateOrCreate(
            [
                'delivery_man_id' => null,
                'customer_id' => auth('customer')->id(),
                'product_id' => $request->product_id,
                'order_id' => $request->order_id,
                'order_detail_id' => $request->order_detail_id,
            ],
            [
                'customer_id' => auth('customer')->id(),
                'product_id' => $request->product_id,
                'comment' => $request->comment,
                'rating' => $request->rating,
                'order_id' => $request->order_id,
                'order_detail_id' => $request->order_detail_id,
                'attachment' => json_encode($image_array),
            ]
        );
        
        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => translate('successfully_added_review'.$request->order_detail_id)
            ]);
        }

        Toastr::success(translate('successfully_added_review'));
        return redirect()->route('account-order-details', ['id' => $request->order_id]);
    }

    public function delivery_man_review(Request $request, $id)
    {
        $order = Order::where(['id' => $id, 'customer_id' => auth('customer')->id(), 'payment_status' => 'paid'])->first();

        if (!$order) {
            Toastr::error(translate('Invalid order!'));
            return redirect('/');
        }

        return view('web-views.users-profile.submit-delivery-man-review', compact('order'));
    }

    public function delivery_man_submit(Request $request)
    {

        $order = Order::where([
            'id' => $request->order_id,
            'customer_id' => auth('customer')->id(),
            'payment_status' => 'paid'])->first();

        if (!isset($order->delivery_man_id)) {
            Toastr::error(translate('Invalid review!'));
            return redirect('/');
        }
        Review::updateOrCreate(
            ['delivery_man_id' => $order->delivery_man_id,
                'customer_id' => auth('customer')->id(),
                'order_id' => $request->order_id
            ],
            [
                'customer_id' => auth('customer')->id(),
                'delivery_man_id' => $order->delivery_man_id,
                'order_id' => $request->order_id,
                'comment' => $request->comment,
                'rating' => $request->rating,
            ]
        );

        Toastr::success(translate('successfully_added_review'));
        if(theme_root_path() == "theme_aster"){
            return redirect()->back();
        }
        return redirect()->route('account-order-details', ['id' => $order->id]);
    }
    
    public function storeBatch(Request $request)
    {
        $customerId = $request->input('customer_id');
        $submitted = false;
    
        if ($request->has('rating')) {
            foreach ($request->rating as $detailId => $rating) {
                if (!$rating) continue;
    
                $comment = $request->comment[$detailId] ?? '';
                $orderId = $request->order_id[$detailId] ?? null;
                $orderDetailId = $request->order_detail_id[$detailId] ?? null;
    
                $orderDetail = OrderDetail::find($orderDetailId);
                if (!$orderDetail) continue;
    
                $productId = $orderDetail->product_id;
    
                $image_array = [];
                if ($request->hasFile("images.$detailId")) {
                    foreach ($request->file("images.$detailId") as $image) {
                        $image_array[] = ImageManager::upload('review/', 'png', $image);
                    }
                }
    
                Review::updateOrCreate(
                    [
                        'delivery_man_id' => null,
                        'customer_id' => $customerId,
                        'product_id' => $productId,
                        'order_id' => $orderId,
                        'order_detail_id' => $orderDetailId,
                    ],
                    [
                        'comment' => $comment,
                        'rating' => $rating,
                        'attachment' => json_encode($image_array),
                    ]
                );
    
                $submitted = true;
            }
        }
    
        // Delivery man review
        if ($request->delivery_rating && $request->filled('delivery_order_id')) {
            $deliveryOrder = Order::find($request->delivery_order_id);
    
            if ($deliveryOrder && $deliveryOrder->delivery_man_id) {
                try{
                    Review::updateOrCreate(
                        [
                            'delivery_man_id' => $deliveryOrder->delivery_man_id,
                            'customer_id' => $customerId,
                            'order_id' => $deliveryOrder->id,
                        ],
                        [
                            'customer_id' => $customerId,
                            'delivery_man_id' => $deliveryOrder->delivery_man_id,
                            'order_id' => $deliveryOrder->id,
                            'comment' => $request->delivery_comment ?? '',
                            'rating' => $request->delivery_rating,
                        ]
                    );
                    
                    
                } catch(\Exception $ex){
                    return response()->json([
                        'success' => false,
                        'message' => $ex->getMessage()
                    ], 400);
                }
                
    
                $submitted = true;
            }
        }
    
        if ($submitted) {
            return response()->json([
                'success' => true,
                'message' => 'Reviews submitted successfully.'
            ]);
        }
    
        return response()->json([
            'success' => false,
            'message' => 'No valid review data submitted.'
        ], 400);
    }
}
