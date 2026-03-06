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
        Schema::create('abandoned_cart_coupons', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->string('code', 255);
            $table->string('coupon_discount_type', 255);
            $table->string('coupon_discount_value', 255);
            $table->longText('filters')->nullable();
            $table->boolean('associate_email')->nullable()->default(false);
            $table->integer('expiry_days')->nullable()->default(30);
            $table->string('test_email', 255)->nullable();
            $table->string('template_name', 255)->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate()->nullable()->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('abandoned_cart_coupons');
    }
};
