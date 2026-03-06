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
        Schema::create('phonepe_payments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('merchant_id', 255);
            $table->string('merchant_transaction_id', 255)->unique('merchant_transaction_id');
            $table->string('transaction_id', 255)->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->decimal('amount', 10);
            $table->longText('access_token')->nullable();
            $table->enum('version', ['v1', 'v2'])->nullable()->default('v2');
            $table->string('status', 50)->nullable()->default('initiated');
            $table->unsignedBigInteger('address_id')->nullable();
            $table->unsignedBigInteger('billing_id')->nullable();
            $table->json('cart_details')->nullable();
            $table->json('cart_shipping_details')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate()->nullable()->useCurrent();
            $table->json('log_detail')->nullable();
            $table->string('coupon_code', 255)->nullable();
            $table->string('payment_mode', 155)->default('web');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('phonepe_payments');
    }
};
