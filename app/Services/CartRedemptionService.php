<?php

namespace App\Services;

use App\CPU\CartManager;
use App\CPU\Helpers;
use App\Model\Cart;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CartRedemptionService
{
    // public static function apply(bool $useLoyalty, bool $useWallet, $user): array
    // {
    //     try {
            
            
    //         $cart = CartManager::get_cart();
    //         if ($cart->isEmpty()) {
    //             return ['success' => false, 'message' => 'Cart is empty'];
    //         }

    //         $grandTotal = CartManager::cart_grand_wallet_total_two();
    //         $groupIds   = CartManager::get_cart_group_ids();

    //         /* ======================
    //          | 1️⃣ LOYALTY FIRST
    //          |======================*/
    //         $loyaltyValue = 0;
    //         if ($useLoyalty && $user->loyalty_point > 0) {
    //             $rate = Helpers::get_business_settings('loyalty_point_exchange_rate') ?: 1;

    //             $loyaltyValue = min(
    //                 round($user->loyalty_point / $rate, 2),
    //                 $grandTotal
    //             );
    //         }

    //         $remaining = max($grandTotal - $loyaltyValue, 0);

    //         /* ======================
    //          | 2️⃣ WALLET NEXT
    //          |======================*/
    //         $walletValue = 0;
    //         if ($useWallet && $remaining > 0 && $user->wallet_balance > 0 && $useLoyalty) {
    //             $walletValue = min($user->wallet_balance, $remaining);
    //         }

    //         /* ======================
    //          | 3️⃣ UPDATE CART
    //          |======================*/
    //         foreach ($groupIds as $groupId) {
    //             Cart::where('cart_group_id', $groupId)
    //                 ->where('customer_id', $user->id)
    //                 ->update([
    //                     'wallet_status' => $walletValue > 0 ? 1 : 0,
    //                     'wallet_amount' => round($walletValue, 2),
    //                     'loyalty_status'  => $loyaltyValue > 0 ? 1 : 0,
    //                     'loyalty_amount'  => round($loyaltyValue, 2),
    //                 ]);
    //         }

    //         return [
    //             'success'            => true,
    //             'loyalty_applied'    => $loyaltyValue > 0,
    //             'loyalty_amount'     => round($loyaltyValue, 2),
    //             'wallet_applied'     => $walletValue > 0,
    //             'wallet_used_amount' => round($walletValue, 2),
    //         ];

    //     } catch (\Throwable $e) {

    //         Log::error('CartRedemptionService failed', [
    //             'customer_id' => $user->id,
    //             'error'       => $e->getMessage(),
    //         ]);

    //         return ['success' => false, 'message' => 'Redemption service error'];
    //     }
    // }
    
    public static function apply(bool $useLoyalty, bool $useWallet, $user): array
    {
        $loyalty_point_status = Helpers::get_business_settings('loyalty_point_status') ?? 0;
        Log::channel('applyredemption')->info('STEP 1: Method entered');
    
        Log::channel('applyredemption')->info('STEP 2: Input received', [
            'customer_id' => $user->id ?? null,
            'use_loyalty' => $useLoyalty,
            'use_wallet'  => $useWallet,
        ]);
    
        try {
            Log::channel('applyredemption')->info('STEP 3: Fetching cart');
            $cart = CartManager::get_cart();
    
            Log::channel('applyredemption')->info('STEP 4: Cart fetched', [
                'cart_count' => $cart->count(),
            ]);
    
            if ($cart->isEmpty()) {
                Log::channel('applyredemption')->warning('STEP 5: Cart is empty');
    
                return ['success' => false, 'message' => 'Cart is empty'];
            }
    
            Log::channel('applyredemption')->info('STEP 6: Calculating grand total');
            $grandTotal = CartManager::cart_grand_wallet_total_two();
    
            Log::channel('applyredemption')->info('STEP 7: Grand total calculated', [
                'grand_total' => $grandTotal,
            ]);
    
            Log::channel('applyredemption')->info('STEP 8: Fetching cart group IDs');
            $groupIds = CartManager::get_cart_group_ids();
    
            Log::channel('applyredemption')->info('STEP 9: Group IDs fetched', [
                'group_ids' => $groupIds,
            ]);
    
            /* ======================
             | LOYALTY
             |======================*/
            Log::channel('applyredemption')->info('STEP 10: Initializing loyalty value');
            $loyaltyValue = 0;
    
            Log::channel('applyredemption')->info('STEP 11: Checking loyalty conditions', [
                'use_loyalty'    => $useLoyalty,
                'loyalty_points' => $user->loyalty_point,
            ]);
    
            if ($useLoyalty && $user->loyalty_point > 0) {
    
                Log::channel('applyredemption')->info('STEP 12: Fetching loyalty exchange rate');
                $rate = Helpers::get_business_settings('loyalty_point_exchange_rate') ?: 1;
    
                Log::channel('applyredemption')->info('STEP 13: Loyalty rate fetched', [
                    'rate' => $rate,
                ]);
                
                $total = 0;

                foreach (CartManager::get_cart() as $cart) {
                
                    $price    = $cart['price'];
                    $qty      = $cart['quantity'];
                    $discount = $cart['discount'] ?? 0; // per item discount
                
                    $finalPrice = max(0, $price - $discount);
                    $total += $finalPrice * $qty;
                }
    
                Log::channel('applyredemption')->info('STEP 14: Calculating loyalty value');
                $loyaltyValue = min(
                    round($user->loyalty_point / $rate, 2),
                    $total
                );
            }
    
            Log::channel('applyredemption')->info('STEP 15: Loyalty calculation completed', [
                'loyalty_value' => $loyaltyValue,
            ]);
    
            Log::channel('applyredemption')->info('STEP 16: Calculating remaining amount');
            $remaining = max($grandTotal - $loyaltyValue, 0);
    
            Log::channel('applyredemption')->info('STEP 17: Remaining amount calculated', [
                'remaining' => $remaining,
            ]);
    
            /* ======================
             | WALLET
             |======================*/
            Log::channel('applyredemption')->info('STEP 18: Initializing wallet value');
            $walletValue = 0;
    
            Log::channel('applyredemption')->info('STEP 19: Checking wallet conditions', [
                'use_wallet'     => $useWallet,
                'wallet_balance' => $user->wallet_balance,
            ]);
    
            if ($useWallet && $remaining > 0 && $user->wallet_balance > 0) {
    
                Log::channel('applyredemption')->info('STEP 20: Calculating wallet value');
                $walletValue = min(
                    round($user->wallet_balance, 2),
                    $remaining
                );
            }
    
            Log::channel('applyredemption')->info('STEP 21: Wallet calculation completed', [
                'wallet_value' => $walletValue,
            ]);
    
            /* ======================
             | UPDATE CART
             |======================*/
            Log::channel('applyredemption')->info('STEP 22: Starting cart update loop');
    
            foreach ($groupIds as $groupId) {
    
                Log::channel('applyredemption')->info('STEP 23: Updating cart group', [
                    'group_id' => $groupId,
                ]);
    
                Cart::where('customer_id', $user->id)
                    ->update([
                        // 'wallet_status'  => $loyaltyValue > 0 ? ($walletValue > 0 ? 1 : 0) : 0,
                        // 'wallet_amount'  => $loyaltyValue > 0 ? (round($walletValue, 2)) : 0,
                        // 'loyalty_status' => $loyaltyValue > 0 ? 1 : 0,
                        // 'loyalty_amount' => round($loyaltyValue, 2),
                        'wallet_status'  => ($loyaltyValue > 0 || $loyalty_point_status == 0)
                            ? ($walletValue > 0 ? 1 : 0)
                            : 0,
                        
                        'wallet_amount'  => ($loyaltyValue > 0 || $loyalty_point_status == 0)
                            ? round($walletValue, 2)
                            : 0,
                        
                        'loyalty_status' => ($loyalty_point_status == 1 && $loyaltyValue > 0)
                            ? 1
                            : 0,
                        
                        'loyalty_amount' => ($loyalty_point_status == 1 && $loyaltyValue > 0)
                            ? round($loyaltyValue, 2)
                            : 0,
                    ]);
    
                Log::channel('applyredemption')->info('STEP 24: Cart group updated', [
                    'group_id' => $groupId,
                ]);
            }
    
            Log::channel('applyredemption')->info('STEP 25: Cart update completed');
    
            Log::channel('applyredemption')->info('STEP 26: Returning success response');
    
            return [
                'success'            => true,
                'loyalty_applied'    => $loyaltyValue > 0,
                'loyalty_amount'     => round($loyaltyValue, 2),
                'wallet_applied'     => $walletValue > 0,
                'wallet_used_amount' => round($walletValue, 2),
            ];
    
        } catch (\Throwable $e) {
    
            Log::channel('applyredemption')->error('STEP 27: Exception caught', [
                'customer_id' => $user->id ?? null,
                'error'       => $e->getMessage(),
                'trace'       => $e->getTraceAsString(),
            ]);
    
            return [
                'success' => false,
                'message' => 'Redemption service error',
            ];
        }
    }


}
