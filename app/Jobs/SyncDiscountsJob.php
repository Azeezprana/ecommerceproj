<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Services\DiscountSyncService;

class SyncDiscountsJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function handle()
    {
        app()->make(DiscountSyncService::class)->syncDiscounts();
    }
}
