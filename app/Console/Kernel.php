<?php

namespace App\Console;

use App\Model\RecentlyViewedProduct;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Register custom commands
     */
    protected $commands = [
        \App\Console\Commands\GenerateSitemap::class,
    ];

    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Resolve discounts every minute
        $schedule->command('products:resolve-discounts')
            ->everyMinute()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/products_resolve.log'));

        // Generate sitemap daily at 2 AM
        $schedule->command('sitemap:generate')
            ->dailyAt('02:00')
            ->appendOutputTo(storage_path('logs/sitemap_generate.log'));
            
        // 🔥 Recently Viewed Products cleanup (60 days)
        $schedule->call(function () {
    
            $days = 30;
    
            $deleted = RecentlyViewedProduct::where(
                'viewed_at',
                '<',
                now()->subDays($days)
            )->delete();
    
            logger()->info('RVP cron cleanup executed', [
                'deleted_records' => $deleted,
                'retention_days'  => $days,
            ]);
    
        })
        ->name('rvp-cleanup')          // ✅ REQUIRED
        ->dailyAt('02:10')
        ->withoutOverlapping()         // ✅ NOW SAFE
        ->appendOutputTo(storage_path('logs/rvp_cleanup.log'));
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
