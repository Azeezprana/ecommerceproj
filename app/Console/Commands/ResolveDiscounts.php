<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Model\Product;
use App\Model\FlashDealProduct;
use App\Model\HappyHourProduct;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ResolveDiscounts extends Command
{
    protected $signature = 'products:resolve-discounts';
    protected $description = 'Resolve product discounts based on active deals (optimized)';

    public function handle()
    {
        $now = Carbon::now();

        // 🔹 Preload all active flash deals and happy hours in memory
        $flashDeals = FlashDealProduct::with(['flashDeal' => function ($q) use ($now) {
            $q->where('status', 1)
                ->whereDate('start_date', '<=', $now)
                ->whereDate('end_date', '>=', $now);
        }])->get()->filter(fn($fd) => $fd->flashDeal !== null);

        $happyHours = HappyHourProduct::with(['happyHour' => function ($q) use ($now) {
            $q->where('status', 1)
                ->where('start_time', '<=', $now)
                ->where('end_time', '>=', $now);
        }])->get()->filter(fn($hh) => $hh->happyHour !== null);

        // 🔹 Index by product_id for fast lookup
        $flashDealsByProduct = $flashDeals->groupBy('product_id');
        $happyHoursByProduct = $happyHours->groupBy('product_id');

        $updatedCount = 0;

        // 🔹 Process products in chunks to save memory
        Product::select('id', 'discount', 'discount_type', 'max_order_qty')
            ->chunkById(500, function ($products) use (
                $flashDealsByProduct,
                $happyHoursByProduct,
                &$updatedCount
            ) {
                $now = Carbon::now();
                $updates = [];

                foreach ($products as $product) {
                    $discountData = $this->resolveDiscount(
                        $product,
                        $flashDealsByProduct,
                        $happyHoursByProduct,
                        $now
                    );

                    $updates[] = [
                        'id' => $product->id,
                        'resolved_discount_json' => json_encode($discountData),
                    ];
                }

                // 🔹 Bulk update using raw SQL for speed
                $cases = [];
                $ids = [];
                foreach ($updates as $u) {
                    $id = (int) $u['id'];
                    $json = addslashes($u['resolved_discount_json']);
                    $cases[] = "WHEN {$id} THEN '{$json}'";
                    $ids[] = $id;
                }

                if (!empty($cases)) {
                    $idsStr = implode(',', $ids);
                    $caseStr = implode(' ', $cases);
                    DB::statement("UPDATE products SET resolved_discount_json = CASE id {$caseStr} END WHERE id IN ({$idsStr})");
                    $updatedCount += count($ids);
                }
            });

        $this->info("✅ Discounts resolved for {$updatedCount} products.");
    }

    private function resolveDiscount($product, $flashDealsByProduct, $happyHoursByProduct, $now)
    {
        // 🔹 Flash deal priority
        if (isset($flashDealsByProduct[$product->id])) {
            $fdp = $flashDealsByProduct[$product->id]->first();
            $fd = $fdp->flashDeal;

            if ($fd && $fd->deal_type === 'flash_deal') {
                return [
                    'discount'      => $fdp->discount,
                    'discount_type' => strtolower($fdp->discount_type) === 'amount' ? 'flat' : 'percent',
                    'max_order_qty' => $fdp->max_order_qty,
                    'start_date'    => $fd->start_date,
                    'end_date'      => $fd->end_date,
                ];
            }

            if ($fd && $fd->deal_type === 'feature_deal') {
                return [
                    'discount'      => $fdp->discount,
                    'discount_type' => strtolower($fdp->discount_type) === 'amount' ? 'flat' : 'percent',
                    'max_order_qty' => $fdp->max_order_qty,
                    'start_date'    => $fd->start_date,
                    'end_date'      => $fd->end_date,
                ];
            }
        }

        // 🔹 Happy hour
        if (isset($happyHoursByProduct[$product->id])) {
            $hhp = $happyHoursByProduct[$product->id]->first();
            $hh = $hhp->happyHour;

            return [
                'discount'      => $hhp->discount,
                'discount_type' => strtolower($hhp->discount_type) === 'flat' ? 'flat' : 'percent',
                'max_order_qty' => $hhp->max_order_qty,
                'start_date'    => $hh->start_time,
                'end_date'      => $hh->end_time,
            ];
        }

        // 🔹 Default
        return [
            'discount'      => $product->discount,
            'discount_type' => strtolower($product->discount_type) === 'flat' ? 'flat' : 'percent',
            'max_order_qty' => $product->max_order_qty ?? 0,
            'start_date'    => null,
            'end_date'      => null,
        ];
    }
}
