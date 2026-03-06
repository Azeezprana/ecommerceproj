<?php

namespace App\Http\Controllers\api\v1;

use App\CPU\CartManager;
use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use function App\CPU\translate;
use App\Model\Product;
use Illuminate\Support\Facades\DB;
use App\Model\NotifyMe;
use App\Services\CartRedemptionService;
use Illuminate\Support\Facades\Log;
use App\User;

class CartController extends Controller
{

    public function cart(Request $request)
    {
        
        
        $user = Helpers::get_customer($request);
        CartManager::update_cart_prices($user->id); 
        // Ensure branch_id is provided
        if (!$request->has('branch_id')) {
            return response()->json(['error' => 'branch_id is required'], 400);
        }
        
        $branchId = $request->branch_id;

        // Fix: Only performs cleanup, no JSON response
        $this->removeCartData($user->id, $branchId);
        $cart = Cart::with('product:id,name,slug,current_stock,minimum_order_qty,variation')
            ->where(['customer_id' => $user->id])
            ->get();

        if($cart) {
            foreach($cart as $key => $value){
                if(!isset($value['product'])){
                    $cart_data = Cart::find($value['id']);
                    $cart_data->delete();

                    unset($cart[$key]);
                }
            }

            $cart->map(function ($data) {
                $data['choices'] = json_decode($data['choices']);
                $data['variations'] = json_decode($data['variations']);

                $data['product']['total_current_stock'] = isset($data['product']['current_stock']) ? $data['product']['current_stock'] : 0;
                if (isset($data['product']['variation']) && !empty($data['product']['variation'])) {
                    $variants = json_decode($data['product']['variation']);
                    foreach ($variants as $var) {
                        if ($data['variant'] == $var->type) {
                            $data['product']['total_current_stock'] = $var->qty;
                        }
                    }
                }
                unset($data['product']['variation']);

                return $data;
            });
        }
        
         

        return response()->json($cart, 200);
    }
    
    private function removeCartData($customerId, $nearestBranchId)
    {
        // Get all items of customer
        $cartItems = Cart::where('customer_id', $customerId)->get();
    
        if ($cartItems->isEmpty()) {
            return;
        }
    
        $branches = $cartItems->pluck('branch_id')->unique();
    
        // If customer has items from multiple branches OR not matching nearest
        if ($branches->count() > 1 || !$branches->contains($nearestBranchId)) {
    
            // Delete cart items from other branches
            Cart::where('customer_id', $customerId)
                ->where('branch_id', '!=', $nearestBranchId)
                ->delete();
        }
    }
    
    // public function cart(Request $request)
    // {
         
    //     $user = Helpers::get_customer($request);
    
    //       $cart = Cart::with('product:id,name,slug,current_stock,minimum_order_qty,variation')
    //     ->where('customer_id', $user->id)
    //     ->when($request->branch_id, function ($q) use ($request) {
    //         $q->where('branch_id', (int) $request->branch_id);
    //     })
    //     ->get();
    
    //     if($cart->count() > 0) {
    //         foreach($cart as $key => $value){
    //             if(!isset($value['product'])){
    //                 Cart::where('id', $value['id'])->delete();
    //                 unset($cart[$key]);
    //             }
    //         }
    
    //         $cart->map(function ($data) {
    //             $data['choices'] = json_decode($data['choices']);
    //             $data['variations'] = json_decode($data['variations']);
    
    //             $data['product']['total_current_stock'] =
    //                 $data['product']['current_stock'] ?? 0;
    
    //             if (!empty($data['product']['variation'])) {
    //                 $variants = json_decode($data['product']['variation']);
    //                 foreach ($variants as $var) {
    //                     if ($data['variant'] == $var->type) {
    //                         $data['product']['total_current_stock'] = $var->qty;
    //                     }
    //                 }
    //             }
    
    //             unset($data['product']['variation']);
    //             return $data;
    //         });
    //     }
    
    //     return response()->json($cart, 200);
    // }

    public function add_to_cart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required',
            'quantity' => 'required',
        ], [
            'id.required' => translate('Product ID is required!')
        ]);

        if ($validator->errors()->count() > 0) {
            return response()->json(['errors' => Helpers::error_processor($validator)]);
        }

        $cart = CartManager::add_to_cart($request);
        return response()->json($cart, 200);
    }

    public function update_cart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'key' => 'required',
            'quantity' => 'required',
        ], [
            'key.required' => translate('Cart key or ID is required!')
        ]);

        if ($validator->errors()->count() > 0) {
            return response()->json(['errors' => Helpers::error_processor($validator)]);
        }

        $response = CartManager::update_cart_qty($request);
        return response()->json($response);
    }

    public function remove_from_cart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'key' => 'required'
        ], [
            'key.required' => translate('Cart key or ID is required!')
        ]);

        if ($validator->errors()->count() > 0) {
            return response()->json(['errors' => Helpers::error_processor($validator)]);
        }

        $user = Helpers::get_customer($request);
        Cart::where(['id' => $request->key, 'customer_id' => $user->id])->delete();
        return response()->json(translate('successfully_removed'));
    }
    public function remove_all_from_cart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'key' => 'required'
        ], [
            'key.required' => translate('Cart key or ID is required!')
        ]);

        if ($validator->errors()->count() > 0) {
            return response()->json(['errors' => Helpers::error_processor($validator)]);
        }

        $user = Helpers::get_customer($request);
        Cart::where(['customer_id' => $user->id])->delete();
        return response()->json(translate('successfully_removed'));
    }
    
    public function delete_free_product(Request $request)
    {
        try {
            $user = Helpers::get_customer($request);
            
            $user_id = $user->id;
            
            $product = Product::find($request->product_id);
            
            DB::table('deleted_free_products')->whereNULL('order_id')->updateOrInsert(
                [
                    'customer_id' => $user_id,
                    'product_id' => $request->product_id,
                    'promo_id' => $request->promo_id,
                    'order_id'    => null,
                ],
                [
                    'product_details' => $product ? json_encode($product) : null,
                    'updated_at' => now(),
                    'deleted_at' => now()
                ]
            );
    
            return response()->json(['status' => 1, 'message' => 'Free product removed successfully'], 200); 
    
        } catch (\Exception $e) {
            \Log::error('Delete Free Product Error: '.$e->getMessage());
            return response()->json(['status' => 0, 'message' => 'Something went wrong.'], 500);
        }
    }
    
     public function notify_me(Request $request)
    {
       
            $productId = $request->product_id; 
            $cust_id   = $request->customer_id;   
    
            $existingNotify = NotifyMe::where([
                                'product_id' => $productId,
                                'customer_id' => $cust_id,
                                'notified' => 0
                              ])->first(); 
                              
            if ($existingNotify) {
                return response()->json([
                    'success' => false,
                    'message' => 'Thank you! You’ve already requested a notification for this item.',
                ]); 
            }
    
            $notify_me = new NotifyMe(); 
            
            $notify_me->product_id  = $productId;
            $notify_me->customer_id = $cust_id ?? '';
            $notify_me->notified    = 0;
    
            $notify_me->save(); 
    
            return response()->json([
                'success' => true,
                'message' => 'Thank you! We will notify you once the product is available again.', 
            ]); 
    
         
    }
    
    // public function remove_cart_data(Request $request)
    // {
    //     // return $request;
    //     try {
    //         $deleted = Cart::where([
    //             'branch_id' => $request->branch_id,
    //             'customer_id' => $request->user_id, 
    //         ])->delete();
    
    //         return response()->json([
    //             'success' => true,
    //             'message' => $deleted ? 'Existing branch data deleted' : 'No matching data found'
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json($e->getMessage(), 500);
    //     }

    // }
    
    public function remove_cart_data(Request $request)
    {
        try {
            $customerId = $request->user_id;
            $nearestBranchId = $request->branch_id; // branch you want to keep
    
            // Get all cart items for this customer
            $existingCart = Cart::where('customer_id', $customerId)->get();
    
            $cartCleared = false;
    
            if ($existingCart->count() > 0) {
    
                // Get distinct branch IDs from cart
                $branchesInCart = $existingCart->pluck('branch_id')->unique();
    
                // If cart has items from more than one branch OR not from nearest branch
                if ($branchesInCart->count() > 1 || !$branchesInCart->contains($nearestBranchId)) {
    
                    // Delete all items from other branches
                    Cart::where('customer_id', $customerId)
                        ->where('branch_id', '!=', $nearestBranchId)
                        ->delete();
    
                    $cartCleared = true;
                }
            }
    
            return response()->json([
                'success' => true,
                'cart_cleared' => $cartCleared,
                'message' => $cartCleared 
                    ? 'Cart items from other branches were removed.' 
                    : 'No conflicting cart items found.'
            ]);
    
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
//     public function remove_cart_data(Request $request)
//     {
//     try {
//         $customerId = $request->user_id;
//         $branchId = $request->branch_id;

//         $cartExists = Cart::where('customer_id', $customerId)
//             ->where('branch_id', $branchId)
//             ->exists();

//         if ($cartExists) {
//             Cart::where('customer_id', $customerId)
//                 ->where('branch_id', $branchId)
//                 ->delete();

//             return response()->json([
//                 'success' => true,
//                 'cart_cleared' => true,
//                 'message' => 'Cart items deleted on matching branch.'
//             ]);
//         }

//         return response()->json([
//             'success' => true,
//             'cart_cleared' => false,
//             'message' => 'No cart found for this branch.'
//         ]);

//     } catch (\Exception $e) {
//         return response()->json([
//             'success' => false,
//             'error' => $e->getMessage()
//         ], 500);
//     }
//   }

    public function applyRedemption(Request $request)
    {
        Log::channel('applyredemption')->info('Controller: applyRedemption called', [
            'payload' => $request->only(['use_loyalty', 'use_wallet', 'user_id']),
        ]);
    
        try {
            /* ======================
             | 1️⃣ VALIDATION
             |======================*/
            $validated = $request->validate([
                'use_loyalty' => 'required',
                'use_wallet'  => 'required',
                'user_id'     => 'required|exists:users,id',
            ]);
            
            Log::channel('applyredemption')->info('Validation passed', $validated);
    
            /* ======================
             | 2️⃣ USER LOAD
             |======================*/
            $user = User::findOrFail($validated['user_id']);
    
            Log::channel('applyredemption')->info('User loaded', [
                'customer_id' => $user->id,
            ]);
    
            /* ======================
             | 3️⃣ SESSION SET
             |======================*/
            session()->put('customer_id', $user->id);
    
            Log::channel('applyredemption')->info('Session customer_id set', [
                'customer_id' => $user->id,
            ]);
    
            /* ======================
             | 4️⃣ SERVICE CALL
             |======================*/
            $result = \App\Services\CartRedemptionService::apply(
                (bool) $validated['use_loyalty'],
                (bool) $validated['use_wallet'],
                $user
            );
    
            Log::channel('applyredemption')->info('Service response received', [
                'customer_id' => $user->id,
                'result'      => $result,
            ]);
    
            /* ======================
             | 5️⃣ FAILURE RESPONSE
             |======================*/
            if (!$result['success']) {
                Log::channel('applyredemption')->warning('Redemption failed in service', [
                    'customer_id' => $user->id,
                    'message'     => $result['message'] ?? null,
                ]);
    
                return response()->json([
                    'status'  => 0,
                    'message' => $result['message'] ?? 'Unable to apply redemption',
                ], 400);
            }
    
            /* ======================
             | 6️⃣ SESSION CLEAR
             |======================*/
            session()->forget('customer_id');
    
            Log::channel('applyredemption')->info('Session customer_id cleared', [
                'customer_id' => $user->id,
            ]);
    
            /* ======================
             | 7️⃣ SUCCESS RESPONSE
             |======================*/
            Log::channel('applyredemption')->info('Redemption applied successfully', [
                'customer_id' => $user->id,
                'loyalty'     => $result['loyalty_amount'],
                'wallet'      => $result['wallet_used_amount'],
            ]);
    
            return response()->json([
                'status' => 1,
                'data'   => [
                    'loyalty_applied'     => $result['loyalty_applied'],
                    'loyalty_amount'      => $result['loyalty_amount'],
                    'wallet_applied'      => $result['wallet_applied'],
                    'wallet_used_amount'  => \App\CPU\Helpers::currency_converter(
                        $result['wallet_used_amount']
                    ),
                ],
            ], 200);
    
        } catch (\Throwable $e) {
    
            Log::channel('applyredemption')->error('Controller: applyRedemption exception', [
                'customer_id' => $request->user_id ?? null,
                'error'       => $e->getMessage(),
                'trace'       => $e->getTraceAsString(),
            ]);
    
            return response()->json([
                'status'  => 0,
                'message' => $e->getMessage(),
            ], 500);
        }
    }



    
    
}
