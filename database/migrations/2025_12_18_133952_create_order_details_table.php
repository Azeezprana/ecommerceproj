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
        Schema::create('order_details', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('order_id')->nullable();
            $table->bigInteger('product_id')->nullable();
            $table->bigInteger('seller_id')->nullable();
            $table->string('digital_file_after_sell')->nullable();
            $table->text('product_details')->nullable();
            $table->integer('qty')->default(0);
            $table->double('price')->default(0);
            $table->double('tax')->default(0);
            $table->double('discount')->default(0);
            $table->string('tax_model', 20)->default('exclude');
            $table->string('delivery_status', 15)->default('pending');
            $table->string('payment_status', 15)->default('unpaid');
            $table->timestamps();
            $table->bigInteger('shipping_method_id')->nullable();
            $table->string('variant', 255)->nullable();
            $table->string('variation', 255)->nullable();
            $table->string('discount_type', 30)->nullable();
            $table->boolean('is_stock_decreased')->default(true);
            $table->integer('refund_request')->default(0);
            $table->bigInteger('customer_id')->nullable();
            $table->integer('returned_item_picked_status')->default(0);
            $table->tinyInteger('replaceable_or_exchangeable_status')->default(0);
            $table->bigInteger('delivery_man_id')->nullable();
            $table->tinyInteger('replacement_or_exchange_request')->default(0);
            $table->integer('scanned_qty')->default(0);
            $table->bigInteger('partially_picked_qty')->nullable()->default(0);
            $table->tinyInteger('partially_picked_status')->nullable()->default(0);
            $table->bigInteger('temp_partially_picked_qty')->nullable()->default(0);
            $table->bigInteger('partially_delivered_qty')->nullable()->default(0);
            $table->bigInteger('temp_partially_delivered_qty')->nullable()->default(0);
            $table->integer('branch_id')->nullable()->default(1);
            $table->string('parent_code', 155)->nullable();
            $table->string('variant_skucode', 255)->nullable();
            $table->longText('order_note')->nullable();
            $table->string('order_status', 255)->nullable();
            $table->timestamp('order_delivered_datetime')->nullable();
            $table->bigInteger('order_replacement_against_id')->nullable();
            $table->bigInteger('store_user_id')->nullable();
            $table->string('store_business_name', 255)->nullable();
            $table->bigInteger('refund_qty')->default(0);
            $table->bigInteger('replacement_qty')->default(0);
            $table->bigInteger('case_inner_qty')->nullable()->default(1);
            $table->double('tax_perc', 18, 3)->default(0);
            $table->double('cess_percentage')->default(0);
            $table->double('additional_cess_value')->default(0);
            $table->double('coupon_discount', 18, 3)->default(0);
            $table->tinyInteger('is_deleted')->default(0);
            $table->string('deleted_reason', 255)->nullable();
            $table->tinyInteger('free_product_status')->nullable()->default(0);
            $table->tinyInteger('max_order_status')->nullable()->default(0);
            $table->double('platform_charges')->default(0);
            $table->decimal('qty_weight', 18, 3)->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('order_details');
    }
};
