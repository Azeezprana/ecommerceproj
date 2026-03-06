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
        Schema::create('deleted_free_products', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->bigInteger('customer_id');
            $table->bigInteger('product_id');
            $table->bigInteger('promo_id');
            $table->dateTime('created_at')->nullable()->useCurrent();
            $table->dateTime('updated_at')->nullable()->useCurrent();
            $table->dateTime('deleted_at')->nullable();
            $table->bigInteger('order_id')->nullable();
            $table->longText('product_details')->nullable();
            $table->bigInteger('qty')->default(1);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('deleted_free_products');
    }
};
