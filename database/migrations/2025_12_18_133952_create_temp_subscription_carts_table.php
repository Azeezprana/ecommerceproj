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
        Schema::create('temp_subscription_carts', function (Blueprint $table) {
            $table->bigIncrements('id_main');
            $table->unsignedBigInteger('id')->nullable()->default(0);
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
            $table->boolean('subscribe_status')->nullable()->default(false);
            $table->string('subscription_type', 151)->nullable();
            $table->date('subscription_start_date')->nullable();
            $table->date('subscription_end_date')->nullable();
            $table->tinyInteger('checked')->default(0);
            $table->string('subscription_id', 255)->nullable();
            $table->string('subscription_status', 255)->nullable();
            $table->bigInteger('branch_id')->nullable();
            $table->tinyInteger('subscription_cart_status')->nullable()->default(0);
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
        Schema::dropIfExists('temp_subscription_carts');
    }
};
