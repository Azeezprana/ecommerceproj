<?php

namespace App\Jobs;

use App\Model\Product;
use App\Model\Branch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class DistributeProductToBranchesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $productId;

    /**
     * Create a new job instance.
     *
     * @param int $productId
     */
    public function __construct($productId)
    {
        $this->productId = $productId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // ✅ Log file path
        $logFile = storage_path('logs/distribute_product.log');

        $this->logMessage($logFile, "==== 🟢 DistributeProductToBranchesJob started for Product ID: {$this->productId} at " . now());

        $master = Product::with('tags')->find($this->productId);

        if (!$master) {
            $this->logMessage($logFile, "❌ Master product not found (ID: {$this->productId}). Aborting distribution.");
            return;
        }

        $distributedCount = 0;
        $skippedCount = 0;
        $errorCount = 0;

        Branch::chunk(500, function ($branches) use ($master, $logFile, &$distributedCount, &$skippedCount, &$errorCount) {
            foreach ($branches as $branch) {
                try {
                    // Check if already distributed
                    if (Product::where('code', $master->code)
                        ->where('branch_id', $branch->id)
                        ->exists()) {
                        $skippedCount++;
                        $this->logMessage($logFile, "⚠️ Product already exists in Branch ID: {$branch->id}, skipped.");
                        continue;
                    }

                    // Replicate product
                    $replica = $master->replicate();
                    $replica->branch_id = $branch->id;
                    $replica->master_product_id = $master->id;
                    $replica->slug = $master->slug . '-' . Str::random(4);
                    $replica->save();

                    // Attach tags
                    if ($master->tags->count() > 0) {
                        $replica->tags()->sync($master->tags->pluck('id')->toArray());
                    }

                    $distributedCount++;
                    $this->logMessage($logFile, "✅ Product ID: {$master->id} replicated to Branch ID: {$branch->id} (Replica ID: {$replica->id}).");

                } catch (\Throwable $e) {
                    $errorCount++;
                    $this->logMessage($logFile, "❌ Error replicating to Branch ID: {$branch->id}. Message: " . $e->getMessage());
                }
            }
        });

        $this->logMessage($logFile, "==== 🟣 Job completed for Product ID: {$this->productId}");
        $this->logMessage($logFile, "📊 Summary → Distributed: {$distributedCount}, Skipped: {$skippedCount}, Errors: {$errorCount}");
    }

    /**
     * Helper to write to a specific log file.
     */
    private function logMessage($filePath, $message): void
    {
        // Ensure log directory exists
        if (!file_exists(dirname($filePath))) {
            mkdir(dirname($filePath), 0755, true);
        }

        // Append timestamped log entry
        $timestamp = now()->format('Y-m-d H:i:s');
        error_log("[{$timestamp}] {$message}\n", 3, $filePath);
    }
}
