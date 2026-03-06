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
        Schema::create('network_transactions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('customer_id', 15)->nullable();
            $table->string('payment_status', 50);
            $table->string('order_status', 50)->default('pending');
            $table->string('paymentMethod', 100)->nullable();
            $table->longText('orderRef')->nullable();
            $table->longText('paymentRef')->nullable();
            $table->mediumText('authorizationCode')->nullable();
            $table->mediumText('cardNo')->nullable();
            $table->double('authorisedValue')->default(0);
            $table->double('capturedValue')->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent();
            $table->string('order_id', 255)->nullable();
            $table->bigInteger('address_id')->nullable();
            $table->bigInteger('billing_address_id')->nullable();
            $table->string('coupon_code', 100)->nullable()->default('0');
            $table->string('coupon_type', 50)->nullable();
            $table->string('coupon_bearer', 50)->nullable()->default('inhouse');
            $table->decimal('coupon_discount', 10)->nullable()->default(0);
            $table->string('coupon_corporate_id', 255)->nullable();
            $table->string('coupon_corporate_name', 255)->nullable();
            $table->tinyInteger('order_created')->default(0);
            $table->tinyInteger('is_processing')->default(0);
            $table->longText('cart_details')->nullable();
            $table->longText('JSON')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('network_transactions');
    }
};
