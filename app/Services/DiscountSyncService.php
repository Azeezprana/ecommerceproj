<?php

namespace App\Services;

use App\CPU\Helpers;
use App\Model\Product;
use App\CPU\ProductManager;

class DiscountSyncService
{
    public function syncDiscounts()
    {
        // Update category/banner status if needed
        Helpers::categoryStatusUpdate();
        Helpers::bannerStatusUpdate();

        // Process products in chunks to avoid memory overload
        Product::chunk(100, function ($products) {
            foreach ($products as $product) {
                try {
                    ProductManager::updateResolvedDiscount($product);
                } catch (\Exception $e) {
                    \Log::error('Failed to update discount for product ID ' . $product->id . ': ' . $e->getMessage());
                }
            }
        });

        \Log::info('Discount sync completed successfully.');
    }
}
