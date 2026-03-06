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
        Schema::create('adcb_payment_transactions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('customer_id', 15)->nullable();
            $table->string('store_id', 15)->nullable();
            $table->string('timeStamp', 25)->nullable();
            $table->string('order_status', 50)->default('pending');
            $table->string('payment_method', 100)->nullable();
            $table->string('transaction_ref', 30)->nullable();
            $table->text('log_details')->nullable();
            $table->double('order_amount')->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent();
            $table->string('order_id', 255)->nullable();
            $table->string('client_request_id', 255)->nullable();
            $table->string('transaction_status', 255)->nullable();
            $table->bigInteger('no_of_items')->nullable();
            $table->bigInteger('product_qty')->nullable();
            $table->longText('cart_details')->nullable();
            $table->longText('raw_signature')->nullable();
            $table->longText('message_signature')->nullable();
            $table->longText('checkout_url')->nullable();
            $table->string('checkout_id', 255)->nullable();
            $table->longText('apiTransactionId')->nullable();
            $table->mediumText('ApprovalCode')->nullable();
            $table->mediumText('CardNo')->nullable();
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
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('adcb_payment_transactions');
    }
};
