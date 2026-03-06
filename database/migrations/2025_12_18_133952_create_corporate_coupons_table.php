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
        Schema::create('corporate_coupons', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('corporate_name', 255);
            $table->string('email', 255);
            $table->string('country', 100);
            $table->string('city', 100);
            $table->string('area', 100);
            $table->text('address');
            $table->string('contact_person', 255);
            $table->string('mobile_number', 50);
            $table->integer('estimated_employees');
            $table->enum('discount_type', ['percentage', 'amount']);
            $table->decimal('discount_amount', 10);
            $table->string('coupon_url', 255)->unique('coupon_url');
            $table->text('other_details')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate()->nullable()->useCurrent();
            $table->boolean('status')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('corporate_coupons');
    }
};
