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
        Schema::create('temp_orders', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('customer_id', 15)->nullable();
            $table->string('customer_type', 10)->nullable();
            $table->string('payment_status', 15)->default('unpaid');
            $table->string('order_status', 50)->default('pending');
            $table->string('payment_method', 100)->nullable();
            $table->string('transaction_ref', 30)->nullable();
            $table->string('payment_by')->nullable();
            $table->text('payment_note')->nullable();
            $table->double('order_amount')->default(0);
            $table->bigInteger('dairy_route_id')->nullable();
            $table->decimal('admin_commission')->default(0);
            $table->string('is_pause', 20)->default('0');
            $table->string('cause')->nullable();
            $table->text('shipping_address')->nullable();
            $table->timestamps();
            $table->double('discount_amount')->default(0);
            $table->string('discount_type', 30)->nullable();
            $table->string('coupon_code')->nullable();
            $table->string('coupon_discount_bearer')->default('inhouse');
            $table->bigInteger('shipping_method_id')->default(0);
            $table->double('shipping_cost', 8, 2)->default(0);
            $table->string('order_group_id')->default('def-order-group');
            $table->string('verification_code')->default('0');
            $table->bigInteger('seller_id')->nullable();
            $table->string('seller_is')->nullable();
            $table->text('shipping_address_data')->nullable();
            $table->bigInteger('delivery_man_id')->nullable();
            $table->integer('picker_man_id')->nullable();
            $table->double('deliveryman_charge')->default(0);
            $table->date('expected_delivery_date')->nullable();
            $table->text('order_note')->nullable();
            $table->unsignedBigInteger('billing_address')->nullable();
            $table->text('billing_address_data')->nullable();
            $table->string('order_type')->default('default_type');
            $table->double('extra_discount', 8, 2)->default(0);
            $table->string('extra_discount_type')->nullable();
            $table->boolean('checked')->default(false);
            $table->string('shipping_type')->nullable();
            $table->string('delivery_type')->nullable();
            $table->string('delivery_service_name')->nullable();
            $table->string('third_party_delivery_tracking_id')->nullable();
            $table->integer('branch_id')->nullable();
            $table->string('loc_code', 55)->nullable();
            $table->integer('bill_no')->nullable();
            $table->bigInteger('posNo')->nullable();
            $table->bigInteger('refund_against_bill_inPrana')->nullable();
            $table->integer('time_slot_id')->nullable();
            $table->date('delivery_date')->nullable();
            $table->string('hold_order_comments', 255)->nullable();
            $table->dateTime('picking_date')->nullable();
            $table->dateTime('picking_completed_date')->nullable();
            $table->dateTime('out_for_delivery_date')->nullable();
            $table->dateTime('delivery_completed_date')->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->bigInteger('cancel_reason_id')->nullable();
            $table->integer('subscribed')->nullable()->default(0);
            $table->string('shipping_delivery_type', 255)->nullable();
            $table->integer('priority_wise_orders')->nullable()->default(1);
            $table->string('qr_code_id', 125)->nullable();
            $table->integer('order_modified')->default(0);
            $table->string('dboy_latitude', 255)->nullable();
            $table->string('dboy_longitude', 255)->nullable();
            $table->tinyInteger('kot_status')->nullable()->default(0);
            $table->string('delivery_reference_code', 255)->nullable()->default('0');
            $table->tinyInteger('partially_picked_status')->nullable()->default(0);
            $table->tinyInteger('partially_delivered_status')->nullable()->default(0);
            $table->tinyInteger('replacement_order_status')->default(0);
            $table->integer('replace_delivery_man_id')->nullable();
            $table->string('replacement_status', 255)->nullable();
            $table->bigInteger('store_user_id')->nullable();
            $table->string('store_business_name', 255)->nullable();
            $table->tinyInteger('temp_sale_order_status')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('temp_orders');
    }
};
