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
        Schema::create('magnati_payment_transactions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('order_id', 100);
            $table->string('store_id', 50);
            $table->string('timeStamp', 100);
            $table->string('session_id', 255);
            $table->string('payment_method', 50)->nullable()->default('magnati');
            $table->string('transaction_ref', 255);
            $table->string('order_status', 50)->nullable()->default('pending');
            $table->text('log_details')->nullable();
            $table->decimal('order_amount', 10);
            $table->char('transaction_status', 1)->nullable()->default('N');
            $table->dateTime('created_at')->nullable()->useCurrent();
            $table->dateTime('updated_at')->nullable()->useCurrent();
            $table->integer('no_of_items')->nullable()->default(0);
            $table->integer('product_qty')->nullable()->default(0);
            $table->json('cart_details')->nullable();
            $table->json('cart_shipping_details')->nullable();
            $table->unsignedBigInteger('address_id')->nullable();
            $table->unsignedBigInteger('billing_address_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('magnati_payment_transactions');
    }
};
