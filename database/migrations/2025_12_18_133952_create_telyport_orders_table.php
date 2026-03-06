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
        Schema::create('telyport_orders', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('nrtc_order_id')->index('nrtc_order_id');
            $table->string('business_order_id', 255)->nullable();
            $table->string('telyport_order_id', 255)->nullable();
            $table->string('telyport_status', 100)->nullable();
            $table->string('telyport_message', 255)->nullable();
            $table->timestamp('telyport_request_time')->nullable();
            $table->json('payload_json');
            $table->json('response_json')->nullable();
            $table->timestamp('order_date')->nullable();
            $table->timestamp('delivery_date')->nullable();
            $table->string('customer_name', 255)->nullable();
            $table->string('customer_phone', 50)->nullable();
            $table->text('customer_address')->nullable();
            $table->text('pickup_address')->nullable();
            $table->decimal('pickup_lat', 10, 7)->nullable();
            $table->decimal('pickup_lng', 10, 7)->nullable();
            $table->decimal('delivery_lat', 10, 7)->nullable();
            $table->decimal('delivery_lng', 10, 7)->nullable();
            $table->string('order_type', 50)->nullable();
            $table->string('package_size', 50)->nullable();
            $table->string('urgency_level', 50)->nullable();
            $table->boolean('is_fragile')->nullable();
            $table->boolean('is_secure')->nullable();
            $table->unsignedInteger('no_of_items')->nullable();
            $table->json('item_types')->nullable();
            $table->text('instructions')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('telyport_orders');
    }
};
