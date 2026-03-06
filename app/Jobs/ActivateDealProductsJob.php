<?php

namespace App\Jobs;

use App\Model\FlashDeal;
use App\Model\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ActivateDealProductsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $dealId;

    /**
     * Create a new job instance.
     */
    public function __construct($dealId)
    {
        $this->dealId = $dealId;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        $deal = FlashDeal::with('products')->find($this->dealId);

        if (!$deal) {
            return;
        }

        // ✅ Mark deal as active
        $deal->status = 1;
        $deal->save();

        // ✅ Loop through deal products & update their discount JSON
        foreach ($deal->products as $dealProduct) {
            $product = Product::find($dealProduct->product_id);

            if ($product) {
                $product->resolved_discount_json = json_encode([
                    'discount'      => $dealProduct->discount,
                    'discount_type' => $dealProduct->discount_type == 'Amount' ? 'flat' : 'percent',
                    'max_order_qty' => $dealProduct->max_order_qty,
                    'start_date'    => $deal->start_date,
                    'end_date'      => $deal->end_date,
                ]);
                $product->save();
            }
        }
    }
}
