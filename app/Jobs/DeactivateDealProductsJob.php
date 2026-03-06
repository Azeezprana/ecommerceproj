<?php

namespace App\Jobs;

use App\Model\FlashDeal;
use App\Model\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DeactivateDealProductsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $dealId;

    public function __construct($dealId)
    {
        $this->dealId = $dealId;
    }

    public function handle()
    {
        $deal = FlashDeal::with('products')->find($this->dealId);

        if (!$deal) {
            return;
        }

        // ✅ Mark deal as inactive
        $deal->status = 0;
        $deal->save();

        // ✅ Restore normal product discounts
        foreach ($deal->products as $dealProduct) {
            $product = Product::find($dealProduct->product_id);

            if ($product) {
                $product->resolved_discount_json = json_encode([
                    'discount'      => $product->discount,
                    'discount_type' => strtolower($product->discount_type) === 'flat' ? 'flat' : 'percent',
                    'max_order_qty' => $product->max_order_qty ?? 0,
                    'start_date'    => null,
                    'end_date'      => null,
                ]);
                $product->save();
            }
        }
    }
}
