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
        Schema::create('subscription_cart_dates', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('cart_id')->nullable();
            $table->bigInteger('customer_id')->nullable();
            $table->string('cart_group_id')->nullable();
            $table->bigInteger('product_id')->nullable();
            $table->integer('def_qty')->default(0);
            $table->integer('quantity')->default(1);
            $table->timestamps();
            $table->boolean('subscribe_status')->nullable()->default(false);
            $table->string('subscription_type', 151)->nullable();
            $table->date('subscription_date')->nullable();
            $table->string('billing_id', 150)->nullable();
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
        Schema::dropIfExists('subscription_cart_dates');
    }
};
