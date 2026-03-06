<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Model\FlashDeal;
use App\Jobs\ActivateDealProductsJob;
use App\Jobs\DeactivateDealProductsJob;
use Carbon\Carbon;

class ScheduleExistingDeals extends Command
{
    protected $signature = 'deals:schedule-existing';
    protected $description = 'Schedule Activate/Deactivate jobs for all active and upcoming deals';

    public function handle()
    {
        $this->info('Scheduling existing deals...');
        $now = Carbon::now();

        $deals = FlashDeal::where('end_date', '>=', $now)->get();

        foreach ($deals as $deal) {
            $start = Carbon::parse($deal->start_date);
            $end = Carbon::parse($deal->end_date)->addSecond();

            if ($now->lt($start)) {
                // future: schedule both
                ActivateDealProductsJob::dispatch($deal->id, (string)$deal->updated_at)->delay($start);
                DeactivateDealProductsJob::dispatch($deal->id, (string)$deal->updated_at)->delay($end);
            } elseif ($now->between($start, $end)) {
                // currently active: activate immediately and schedule deactivate
                ActivateDealProductsJob::dispatch($deal->id, (string)$deal->updated_at);
                DeactivateDealProductsJob::dispatch($deal->id, (string)$deal->updated_at)->delay($end);
            }
            $this->info("Scheduled deal {$deal->id}");
        }

        $this->info('Done.');
    }
}
