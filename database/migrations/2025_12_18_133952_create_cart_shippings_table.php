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
        Schema::create('cart_shippings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('cart_group_id')->nullable();
            $table->bigInteger('shipping_method_id')->nullable();
            $table->double('shipping_cost', 8, 2)->default(0);
            $table->timestamps();
            $table->date('delivery_date')->nullable();
            $table->integer('time_slot_id')->nullable();
            $table->date('exp_delivery_date')->nullable();
            $table->tinyInteger('express_delivery')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('cart_shippings');
    }
};
