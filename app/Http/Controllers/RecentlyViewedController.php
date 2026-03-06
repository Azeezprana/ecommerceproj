<?php

// app/Http/Controllers/RecentlyViewedController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Model\RecentlyViewedProduct;
use App\Model\Product;

class RecentlyViewedController extends Controller
{
    const LIMIT = 10;

    /**
     * Store product view (logged-in user)
     */
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|integer|exists:products,id'
        ]);

        $userId = auth()->id();

        RecentlyViewedProduct::updateOrCreate(
            [
                'user_id' => $userId,
                'product_id' => $request->product_id
            ],
            [
                'viewed_at' => now()
            ]
        );

        // Keep only last 10
        RecentlyViewedProduct::where('user_id', $userId)
            ->orderBy('viewed_at', 'desc')
            ->skip(self::LIMIT)
            ->delete();

        return response()->json(['message' => 'Stored']);
    }

    /**
     * Sync guest data on login
     */
    public function sync(Request $request)
    {
        $request->validate([
            'product_ids' => 'array'
        ]);

        $userId = auth()->id();

        foreach ($request->product_ids ?? [] as $productId) {
            RecentlyViewedProduct::updateOrCreate(
                [
                    'user_id' => $userId,
                    'product_id' => $productId
                ],
                [
                    'viewed_at' => now()
                ]
            );
        }

        RecentlyViewedProduct::where('user_id', $userId)
            ->orderBy('viewed_at', 'desc')
            ->skip(self::LIMIT)
            ->delete();

        return response()->json(['message' => 'Synced']);
    }

    /**
     * Get recently viewed products
     */
    public function index()
    {
        $ids = RecentlyViewedProduct::where('user_id', auth()->id())
            ->orderBy('viewed_at', 'desc')
            ->limit(self::LIMIT)
            ->pluck('product_id');

        return Product::whereIn('id', $ids)
            ->orderByRaw("FIELD(id, " . $ids->implode(',') . ")")
            ->get();
    }
}
