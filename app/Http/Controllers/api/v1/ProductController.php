<?php

namespace App\Http\Controllers\api\v1;

use App\CPU\CategoryManager;
use App\CPU\Helpers;
use App\CPU\ImageManager;
use App\CPU\ProductManager;
use App\Http\Controllers\Controller;
use App\Model\Category;
use App\Model\Order;
use App\Model\OrderDetail;
use App\Model\Product;
use App\Model\Review;
use App\Model\ShippingMethod;
use App\Model\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use function App\CPU\translate;

class ProductController extends Controller
{
    public function get_latest_products(Request $request)
    {
        $user_id = $request->user_id ?? 0;
        $products = ProductManager::get_latest_products($request['limit'], $request['offset'],$request['branch_id']??1, $user_id);
        $products['products'] = Helpers::product_data_formatting($products['products'], true);
        return response()->json($products, 200);
    }
    
    public function get_recent_order_products(Request $request)
    { 
        $user_id = $request->user_id ?? 0;
        $products = ProductManager::get_recent_order_products($request['limit'], $request['offset'],$request['user_id'],$request['branch_id'] ?? 1, $user_id);
        $products['products'] = Helpers::product_data_formatting($products['products'], true);
        return response()->json($products, 200);
    }

    public function get_featured_products(Request $request)
    {
        $limit = $request->limit ?? 10;
        $offset = $request->offset ?? 1;
        $branch_id = $request->branch_id ?? 1;
        $user_id = $request->user_id ?? 0;
         
        // return $request;
        // Get featured products from ProductManager
        $products = ProductManager::get_featured_products($limit, $offset, $branch_id, $user_id);
    
        // Inject resolved discount into each product
        foreach ($products['products'] as $product) {
            $discount = json_decode($product->resolved_discount_json, true);
    
            if (is_array($discount)) {
                $product->discount = $discount['discount'] ?? 0;
                $product->discount_type = $discount['discount_type'] ?? null;
            } else {
                $product->discount = 0;
                $product->discount_type = null;
            }
        }
    
        // Format product data
        $products['products'] = Helpers::product_data_formatting($products['products'], true);
    
        return response()->json($products, 200);
    }

    public function get_top_rated_products(Request $request)
    {
        $user_id = $request->user_id ?? 0;
        $products = ProductManager::get_top_rated_products($request['limit'], $request['offset'], $request['branch_id']??1, $user_id);
        $products['products'] = Helpers::product_data_formatting($products['products'], true);
        return response()->json($products, 200);
    }

    public function get_searched_products(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);
        
         $branchId = $request['branch_id'];
         $user_id = $request['user_id'] ?? 0;

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $products = ProductManager::search_products($request['name'], 'all', $request['limit'], $request['offset'], $branchId, $user_id);
        if ($products['products'] == null) {
            $products = ProductManager::translated_product_search($request['name'], 'all', $request['limit'], $request['offset'],$branchId);
        }
        $products['products'] = Helpers::product_data_formatting($products['products'], true);
        return response()->json($products, 200);
    }

    public function get_product($slug, $user_id = 0)
    {
        // Step 1: Find product by slug
        $baseProduct = Product::where('slug', $slug)->firstOrFail();
        
        // Step 2: Load with customer price
        $product = Product::query()
            ->with(['reviews.customer', 'seller.shop', 'tags'])
            ->active()
            ->withCustomerPrice($baseProduct->branch_id, $user_id ?? 0)
            ->where('products.id', $baseProduct->id)
            ->first();
        if (isset($product)) {
            $product = Helpers::product_data_formatting($product, false);

            if(isset($product->reviews) && !empty($product->reviews)){
                $overallRating = \App\CPU\ProductManager::get_overall_rating($product->reviews);
                $product['average_review'] = $overallRating[0];
            }else{
                $product['average_review'] = 0;
            }

            $temporary_close = Helpers::get_business_settings('temporary_close');
            $inhouse_vacation = Helpers::get_business_settings('vacation_add');
            $inhouse_vacation_start_date = $product['added_by'] == 'admin' ? $inhouse_vacation['vacation_start_date'] : null;
            $inhouse_vacation_end_date = $product['added_by'] == 'admin' ? $inhouse_vacation['vacation_end_date'] : null;
            $inhouse_temporary_close = $product['added_by'] == 'admin' ? $temporary_close['status'] : false;
            $product['inhouse_vacation_start_date'] = $inhouse_vacation_start_date;
            $product['inhouse_vacation_end_date'] = $inhouse_vacation_end_date;
            $product['inhouse_temporary_close'] = $inhouse_temporary_close;
        }
        return response()->json($product, 200);
    }

    public function get_best_sellings(Request $request)
    {
        $user_id = $request['user_id'] ?? 0;
        $products = ProductManager::get_best_selling_products($request['limit'], $request['offset'] ?? '', $request['branch_id']??1, $user_id);
        $products['products'] = Helpers::product_data_formatting($products['products'], true);

        return response()->json($products, 200);
    }
 
    public function get_home_categories($branchId, $user_id)
    {
         
        $categories = Category::where('home_status', true)->take(18)->get();
        $categories->map(function ($data) use($branchId, $user_id){
            $data['products'] = Helpers::product_data_formatting(CategoryManager::products($data['id'], $branchId, $user_id), true);
            return $data;
        });
        return response()->json($categories, 200);
    }

    public function get_related_products($id, $branch_id, $user_id)
    {
         $branch_id = $branch_id ?? 1;
        if (Product::find($id)) {
            $products = ProductManager::get_related_products($id, $branch_id, $user_id);
            $products = Helpers::product_data_formatting($products, true);
            return response()->json($products, 200);
        }
        return response()->json([
            'errors' => ['code' => 'product-001', 'message' => translate('Product not found!')]
        ], 404);
    }

    public function get_product_reviews($id)
    {
        $reviews = Review::with(['customer'])->where(['product_id' => $id])->get();

        $storage = [];
        foreach ($reviews as $item) {
            $item['attachment'] = json_decode($item['attachment']);
            array_push($storage, $item);
        }

        return response()->json($storage, 200);
    }

    public function get_product_rating($id)
    {
        try {
            $product = Product::find($id);
            $overallRating = \App\CPU\ProductManager::get_overall_rating($product->reviews);
            return response()->json(floatval($overallRating[0]), 200);
        } catch (\Exception $e) {
            return response()->json(['errors' => $e], 403);
        }
    }

    public function counter($product_id)
    {
        try {
            $countOrder = OrderDetail::where('product_id', $product_id)->count();
            $countWishlist = Wishlist::where('product_id', $product_id)->count();
            return response()->json(['order_count' => $countOrder, 'wishlist_count' => $countWishlist], 200);
        } catch (\Exception $e) {
            return response()->json(['errors' => $e], 403);
        }
    }

    public function social_share_link($product_slug)
    {
        $product = Product::where('slug', $product_slug)->first();
        $link = route('product', $product->slug);
        try {

            return response()->json($link, 200);
        } catch (\Exception $e) {
            return response()->json(['errors' => $e], 403);
        }
    }

    public function submit_product_review(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required',
            'comment' => 'required',
            'rating' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }


        $image_array = [];
        if (!empty($request->file('fileUpload'))) {
            foreach ($request->file('fileUpload') as $image) {
                if ($image != null) {
                    array_push($image_array, ImageManager::upload('review/', 'png', $image));
                }
            }
        }

        Review::updateOrCreate(
            [
                'delivery_man_id'=> null,
                'customer_id'=>$request->user()->id,
                'product_id'=>$request->product_id
            ],
            [
                'customer_id' => $request->user()->id,
                'product_id' => $request->product_id,
                'comment' => $request->comment,
                'rating' => $request->rating,
                'attachment' => json_encode($image_array),
            ]
        );

        return response()->json(['message' => translate('successfully review submitted!')], 200);
    }

    public function submit_deliveryman_review(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required',
            'comment' => 'required',
            'rating' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $order = Order::where([
                'id'=>$request->order_id,
                'customer_id'=>$request->user()->id,
                'payment_status'=>'paid'])->first();

        if(!isset($order->delivery_man_id)){
            return response()->json(['message' => translate('Invalid review!')], 403);
        }

        Review::updateOrCreate(
            [
                'delivery_man_id'=>$order->delivery_man_id,
                'customer_id'=>$request->user()->id,
                'order_id' => $order->id
            ],
            [
                'customer_id' => $request->user()->id,
                'order_id' => $order->id,
                'delivery_man_id' => $order->delivery_man_id,
                'comment' => $request->comment,
                'rating' => $request->rating,
            ]
        );

        return response()->json(['message' => translate('successfully review submitted!')], 200);
    }

    public function get_shipping_methods(Request $request)
    {
        $methods = ShippingMethod::where(['status' => 1])->get();
        return response()->json($methods, 200);
    }

    public function get_discounted_product(Request $request)
    {
        $user_id = $request['user_id'] ?? 0;
        $products = ProductManager::get_discounted_product($request['limit'], $request['offset'], $request['branch_id']??1, $user_id);
        $products['products'] = Helpers::product_data_formatting($products['products'], true);
        return response()->json($products, 200);
    }
    
    public function submit_product_review_two(Request $request)
    {
        
        // Validate the main structure
        $validator = Validator::make($request->all(), [ 
            'products' => 'required|array|min:1',
            'products.*.order_detail_id' => 'required|integer',
            'products.*.product_id' => 'required|integer', 
        ]);
    
    
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        
        
       
                
      
        // Save product reviews
        foreach ($request->products as $productReview) {
            
            $image_array = []; 
            
            if (isset($productReview['images']) && is_array($productReview['images'])) {
               
                foreach ($productReview['images'] as $imageFile) {
                    
                    if ($imageFile instanceof \Illuminate\Http\UploadedFile) {
                        
                        // Handle actual uploaded file
                        $image_array[] = ImageManager::upload('review/', 'png', $imageFile);
                    } elseif (is_string($imageFile)) {
                        // If it's a file path (e.g., from mobile app cache), save it as-is or copy/move as needed
                        $image_array[] = $imageFile;
                    }
                }
            }
    
            Review::updateOrCreate(
                [
                    'customer_id' => $request->customer_id,
                    'product_id' => $productReview['product_id'],
                    'order_id' => $productReview['order_id'],
                    'order_detail_id' => $productReview['order_detail_id'],
                ],
                [
                    'order_id' => $productReview['order_id'],
                    'order_detail_id' => $productReview['order_detail_id'],
                    'customer_id' => $request->customer_id,
                    'product_id' => $productReview['product_id'],
                    'comment' => $productReview['comment'],
                    'rating' => $productReview['rating'],
                    'attachment' => json_encode($image_array),
                ]
            );
        }
    
       
                
        // Save delivery feedback (if needed)
        if ($request->filled('delivery_feedback') || $request->filled('delivery_rating')) {
            
            Review::updateOrCreate(
            [
                'delivery_man_id'=>$request->delivery_man_id,
                'customer_id'=>$request->customer_id,
                'order_id' => $request->order_id,
            ],
            [
                'customer_id' => $request->customer_id,
                'order_id' => $request->order_id,
                'delivery_man_id' =>$request->delivery_man_id,
                'comment' => $request->delivery_feedback,
                'rating' => $request->delivery_rating,
            ]
        ); 
        }
    
        return response()->json(['message' => translate('Successfully submitted reviews!')], 200);
    }
}
