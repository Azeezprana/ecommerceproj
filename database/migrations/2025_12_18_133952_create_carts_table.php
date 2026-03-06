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
        Schema::create('carts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('customer_id')->nullable();
            $table->string('cart_group_id')->nullable();
            $table->bigInteger('product_id')->nullable();
            $table->string('product_type', 20)->default('physical');
            $table->string('digital_product_type', 30)->nullable();
            $table->string('color')->nullable();
            $table->text('choices')->nullable();
            $table->text('variations')->nullable();
            $table->text('variant')->nullable();
            $table->integer('quantity')->default(1);
            $table->double('price')->default(1);
            $table->double('mrp_price')->default(1);
            $table->double('tax')->default(1);
            $table->double('discount')->default(1);
            $table->string('tax_model', 20)->default('exclude');
            $table->string('slug')->nullable();
            $table->string('name')->nullable();
            $table->string('thumbnail')->nullable();
            $table->bigInteger('seller_id')->nullable();
            $table->string('seller_is')->default('admin');
            $table->timestamps();
            $table->string('shop_info')->nullable();
            $table->double('shipping_cost', 8, 2)->nullable();
            $table->string('shipping_type')->nullable();
            $table->string('variant_skucode', 255)->nullable();
            $table->double('purchase_price')->default(1);
            $table->boolean('subscribe_status')->nullable()->default(false);
            $table->string('subscription_type', 151)->nullable();
            $table->date('subscription_start_date')->nullable();
            $table->date('subscription_end_date')->nullable();
            $table->string('self_shipping_type', 155)->nullable()->default('delivery');
            $table->bigInteger('branch_id')->nullable()->default(1);
            $table->tinyInteger('subscription_cart_status')->nullable()->default(0);
            $table->longText('order_note')->nullable();
            $table->bigInteger('store_user_id')->nullable();
            $table->string('store_business_name', 255)->nullable();
            $table->decimal('wallet_amount', 18, 3)->default(0);
            $table->tinyInteger('wallet_status')->default(0);
            $table->tinyInteger('price_change_status')->default(0);
            $table->double('price_variation')->default(0);
            $table->double('old_price')->default(0);
            $table->string('self_or_others', 155)->default('self');
            $table->bigInteger('case_inner_qty')->default(1);
            $table->tinyInteger('gift_status')->default(0);
            $table->tinyInteger('max_order_status')->default(0);
            $table->integer('maximum_no_of_qty')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('carts');
    }
};
