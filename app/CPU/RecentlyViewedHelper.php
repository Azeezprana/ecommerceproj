<?php

namespace App\CPU;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Model\RecentlyViewedProduct;

class RecentlyViewedHelper
{
    /**
     * SESSION → DB (LOGOUT)
     */
    public static function offline_rvp_to_db(): bool
    {
        if (!auth('customer')->check()) {
            return false;
        }

        $userId = auth('customer')->id();
        $recent = session()->get('recently_viewed_products', []);

        if (!is_array($recent) || empty($recent)) {
            return true;
        }

        DB::beginTransaction();

        try {
            foreach ($recent as $productId) {
                if (!is_numeric($productId)) {
                    continue;
                }

                RecentlyViewedProduct::updateOrCreate(
                    [
                        'user_id'    => $userId,
                        'product_id' => (int) $productId,
                    ],
                    [
                        'viewed_at' => now(),
                    ]
                );
            }

            // Keep only last 10
            $keepIds = RecentlyViewedProduct::where('user_id', $userId)
                ->orderBy('viewed_at', 'desc')
                ->orderBy('id', 'desc')
                ->limit(10)
                ->pluck('id')
                ->toArray();
            
            if (!empty($keepIds)) {
                RecentlyViewedProduct::where('user_id', $userId)
                    ->whereNotIn('id', $keepIds)
                    ->delete();
            }

            DB::commit();
            return true;

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::channel('recently_viewed')->error('offline_rvp_to_db failed', [
                'user_id' => $userId,
                'error'   => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * SESSION + DB → MERGE (LOGIN)
     */
    public static function merge_rvp_on_login(): bool
    {
        Log::channel('recently_viewed')->info('merge_rvp_on_login started');

        if (!auth('customer')->check()) {
            Log::channel('recently_viewed')->warning('User not authenticated');
            return false;
        }

        $userId = auth('customer')->id();

        // Session
        $sessionIds = session()->get('recently_viewed_products', []);
        $sessionIds = is_array($sessionIds) ? $sessionIds : [];

        // DB
        $dbIds = RecentlyViewedProduct::where('user_id', $userId)
            ->orderBy('viewed_at', 'desc')
            ->orderBy('id', 'desc')
            ->limit(10)
            ->pluck('product_id')
            ->toArray();

        // Merge (session priority)
        $merged = array_unique(array_merge($sessionIds, $dbIds));
        $merged = array_slice(array_map('intval', $merged), 0, 10);

        Log::channel('recently_viewed')->info('Merged IDs', $merged);

        if (empty($merged)) {
            Log::channel('recently_viewed')->info('Nothing to merge');
            return true;
        }

        DB::beginTransaction();

        try {
            foreach ($merged as $productId) {
                RecentlyViewedProduct::updateOrCreate(
                    [
                        'user_id'    => $userId,
                        'product_id' => $productId,
                    ],
                    [
                        'viewed_at' => now(),
                    ]
                );
            }

            // Keep only last 10 (stable ordering)
            $keepIds = RecentlyViewedProduct::where('user_id', $userId)
                ->orderBy('viewed_at', 'desc')
                ->orderBy('id', 'desc')
                ->limit(10)
                ->pluck('id')
                ->toArray();
            
            if (!empty($keepIds)) {
                RecentlyViewedProduct::where('user_id', $userId)
                    ->whereNotIn('id', $keepIds)
                    ->delete();
            }

            // Session becomes UI source of truth
            session()->put('recently_viewed_products', $merged);

            DB::commit();

            Log::channel('recently_viewed')->info('merge_rvp_on_login completed');
            return true;

        } catch (\Throwable $e) {
            DB::rollBack();

            Log::channel('recently_viewed')->error('merge_rvp_on_login failed', [
                'user_id' => $userId,
                'error'   => $e->getMessage(),
            ]);

            return false;
        }
    }
}
