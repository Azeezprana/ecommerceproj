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
        Schema::create('users', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 80)->nullable();
            $table->string('f_name', 255)->nullable();
            $table->string('l_name', 255)->nullable();
            $table->string('phone', 25);
            $table->string('image', 30)->default('def.png');
            $table->string('email', 80)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password', 80);
            $table->rememberToken();
            $table->timestamps();
            $table->string('street_address', 250)->nullable();
            $table->string('country', 50)->nullable();
            $table->string('city', 50)->nullable();
            $table->string('zip', 20)->nullable();
            $table->string('house_no', 50)->nullable();
            $table->string('apartment_no', 50)->nullable();
            $table->string('cm_firebase_token')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('payment_card_last_four')->nullable();
            $table->string('payment_card_brand')->nullable();
            $table->text('payment_card_fawry_token')->nullable();
            $table->string('login_medium')->nullable();
            $table->string('social_id')->nullable();
            $table->boolean('is_phone_verified')->default(false);
            $table->string('temporary_token')->nullable();
            $table->boolean('is_email_verified')->default(false);
            $table->double('wallet_balance', 8, 2)->nullable();
            $table->double('loyalty_point', 8, 2)->nullable();
            $table->tinyInteger('login_hit_count')->default(0);
            $table->boolean('is_temp_blocked')->default(false);
            $table->timestamp('temp_block_time')->nullable();
            $table->string('country_code', 80)->nullable();
            $table->string('decrypt_password', 255)->nullable();
            $table->string('state', 250)->nullable();
            $table->date('dob')->nullable();
            $table->integer('dob_is_active')->default(0);
            $table->bigInteger('route_id')->nullable();
            $table->tinyInteger('checked')->default(0);
            $table->bigInteger('branch_id')->nullable();
            $table->string('loc_code', 250)->nullable();
            $table->longText('shop_address')->nullable();
            $table->string('business_name', 151)->nullable();
            $table->string('user_type', 121)->nullable();
            $table->string('identity_type')->nullable();
            $table->longText('identity_image')->nullable();
            $table->string('identity_number')->nullable();
            $table->bigInteger('priority')->default(1);
            $table->string('gst_number', 155)->nullable();
            $table->string('fssai_number', 155)->nullable();
            $table->bigInteger('user_sale_type')->default(0);
            $table->tinyInteger('credit_status')->default(0);
            $table->decimal('credit_amount', 18, 3)->default(0);
            $table->decimal('utilized_credit_amount', 18, 3)->default(0);
            $table->decimal('available_credit_balance', 18, 3)->default(0);
            $table->longText('web_device_token')->nullable();
            $table->string('otp', 6)->nullable();
            $table->string('user_created_by', 55)->nullable();
            $table->bigInteger('member_ship_id')->nullable();
            $table->date('member_ship_start_date')->nullable();
            $table->date('member_ship_end_date')->nullable();
            $table->boolean('member_ship_active')->nullable()->default(false);
            $table->decimal('member_ship_amount', 10, 3)->nullable()->default(0);
            $table->string('member_ship_type', 50)->nullable();
            $table->string('member_ship_plan', 50)->nullable();
            $table->string('member_ship_cash_back_type', 50)->nullable();
            $table->decimal('member_ship_cash_back_amount', 10, 3)->nullable()->default(0);
            $table->boolean('member_ship_delivery_charge')->nullable()->default(false);
            $table->string('referral_code', 255)->nullable();
            $table->string('referral_customer_id', 255)->nullable();
            $table->integer('approval_status')->default(1);
            $table->string('prompt_membership_id', 50);
            $table->integer('village_id');
            $table->string('rejection_reason', 255);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('users');
    }
};
