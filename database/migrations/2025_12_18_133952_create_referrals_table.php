<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('referrals', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->bigInteger('referrer_user_id');
            $table->bigInteger('referee_user_id')->nullable();
            $table->string('referral_code', 20);
            $table->enum('status', ['pending', 'completed', 'cancelled'])->nullable()->default('pending');
            $table->enum('reward_type', ['wallet_credit', 'discount_coupon', 'free_delivery_voucher', 'free_product']);
            $table->string('reward_value', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('referrals');
    }
};
