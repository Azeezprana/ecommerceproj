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
        Schema::create('subscription_orders', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('subscribe_status', 155)->nullable()->default('active');
            $table->string('customer_id', 100);
            $table->string('order_id', 100)->nullable();
            $table->string('product_id', 100);
            $table->decimal('quantity', 18, 3);
            $table->date('date')->nullable();
            $table->string('location_code', 100);
            $table->integer('def_qty')->default(0);
            $table->integer('shipping_id')->nullable()->default(0);
            $table->string('sub_id', 250)->nullable()->default('0');
            $table->tinyInteger('is_pause')->default(0);
            $table->tinyInteger('is_active')->default(0);
            $table->string('subscription_type', 255)->nullable();
            $table->string('billing_id', 155)->nullable()->default('0');
            $table->string('cart_group_id', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
            $table->string('weekdays', 255)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('subscription_orders');
    }
};
