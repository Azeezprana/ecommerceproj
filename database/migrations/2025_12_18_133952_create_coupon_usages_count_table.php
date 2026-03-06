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
        Schema::create('coupon_usages_count', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('coupon_id')->nullable();
            $table->string('coupon_type', 50)->nullable();
            $table->bigInteger('customer_id')->nullable();
            $table->string('title', 100)->nullable();
            $table->string('code', 15)->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->integer('limit')->nullable();
            $table->integer('order_count')->nullable();
            $table->bigInteger('pos_no')->nullable();
            $table->bigInteger('bill_no')->nullable();
            $table->string('loc_code', 50)->nullable();
            $table->string('t_id', 255)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('coupon_usages_count');
    }
};
