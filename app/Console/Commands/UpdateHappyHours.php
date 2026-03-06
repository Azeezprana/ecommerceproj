<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class UpdateHappyHours extends Command
{
    /**
     * The name and signature of the console command.
     *
     * Run using: php artisan happyhours:update
     */
    protected $signature = 'happyhours:update';

    /**
     * The console command description.
     */
    protected $description = 'Update product discounts based on active Happy Hours, Flash Deals, and Feature Deals';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        try {
            // Call your helper method (make sure it is publicly accessible)
            \App\CPU\Helpers::happy_hours_prices_update();

            $this->info('✅ Happy hours and deals discounts updated successfully.');
        } catch (\Exception $e) {
            $this->error('❌ Error while updating happy hour prices: ' . $e->getMessage());
        }
    }
}
