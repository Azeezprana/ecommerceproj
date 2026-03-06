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
        Schema::create('sellers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('f_name', 30)->nullable();
            $table->string('l_name', 30)->nullable();
            $table->string('phone', 25)->nullable();
            $table->string('image', 30)->default('def.png');
            $table->string('email', 80)->unique();
            $table->string('password', 80)->nullable();
            $table->string('status', 15)->default('pending');
            $table->rememberToken();
            $table->timestamps();
            $table->string('bank_name')->nullable();
            $table->string('branch')->nullable();
            $table->string('account_no')->nullable();
            $table->string('holder_name')->nullable();
            $table->text('auth_token')->nullable();
            $table->double('sales_commission_percentage', 8, 2)->nullable();
            $table->string('gst')->nullable();
            $table->string('cm_firebase_token')->nullable();
            $table->boolean('pos_status')->default(false);
            $table->integer('branch_id')->nullable();
            $table->longText('rejection_note')->nullable();
            $table->string('secondary_person_image', 155)->nullable();
            $table->string('secondary_person_full_name', 155)->nullable();
            $table->string('secondary_person_email', 155)->nullable();
            $table->string('secondary_person_phone', 155)->nullable();
            $table->string('business_licence_file', 155)->nullable();
            $table->string('trade_licence_file', 155)->nullable();
            $table->string('commercial_licence_file', 155)->nullable();
            $table->string('gst_or_vat_file', 155)->nullable();
            $table->date('gst_or_vat_expiry_date')->nullable();
            $table->date('rejected_date')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('sellers');
    }
};
