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
        Schema::create('happy_hours_products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('happy_hour_id')->nullable();
            $table->bigInteger('product_id')->nullable();
            $table->decimal('discount')->default(0);
            $table->string('discount_type', 20)->nullable();
            $table->bigInteger('max_order_qty')->default(0);
            $table->timestamps();
            $table->decimal('discount_amount', 10, 0)->default(0);
            $table->decimal('actual_discount', 10, 0)->default(0);
            $table->string('actual_discount_type', 200)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('happy_hours_products');
    }
};
