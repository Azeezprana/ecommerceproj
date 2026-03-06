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
        Schema::create('refer_earns', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->string('title', 250);
            $table->string('referrer_type', 250)->nullable();
            $table->double('wallet_credit_amount')->nullable();
            $table->string('free_product_ids', 255)->nullable();
            $table->bigInteger('quantity')->nullable();
            $table->string('discount_type', 255)->nullable();
            $table->double('discount_value')->nullable();
            $table->double('discount_percentage')->nullable();
            $table->integer('order_limit')->nullable();
            $table->double('max_discount_per_order')->nullable();
            $table->double('max_discount_per_referrer')->nullable();
            $table->timestamps();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->double('minimum_order_amount')->nullable();
            $table->integer('max_referrals_per_customer')->nullable();
            $table->boolean('enable_referrer_reward')->nullable()->default(true);
            $table->string('referral_url', 255)->nullable();
            $table->string('referral_code', 255)->nullable();
            $table->string('user_type', 255)->nullable();
            $table->string('referree_type', 250)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('refer_earns');
    }
};
