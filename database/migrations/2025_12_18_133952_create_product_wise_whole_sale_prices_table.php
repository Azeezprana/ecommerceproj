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
        Schema::create('product_wise_whole_sale_prices', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('branch_id')->nullable();
            $table->bigInteger('product_id')->nullable();
            $table->decimal('purchase_price', 18, 3)->default(0);
            $table->decimal('unit_price', 18, 3)->default(0);
            $table->bigInteger('user_sale_type')->nullable();
            $table->decimal('whole_sale_price', 18, 3)->default(0);
            $table->bigInteger('customer_id')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->string('code', 150)->nullable();
            $table->string('name', 150)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('product_wise_whole_sale_prices');
    }
};
