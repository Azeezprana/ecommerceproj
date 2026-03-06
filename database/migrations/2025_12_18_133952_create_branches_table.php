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
        Schema::create('branches', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('restaurant_id')->nullable();
            $table->string('name', 255)->nullable();
            $table->string('f_name', 255)->nullable();
            $table->string('l_name', 255)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('phone', 255)->nullable();
            $table->string('password', 255)->nullable();
            $table->string('decrypt_password', 125)->nullable();
            $table->string('latitude', 255)->nullable();
            $table->string('longitude', 255)->nullable();
            $table->string('street_address', 255)->nullable();
            $table->string('street_address_line_2', 255)->nullable();
            $table->string('city', 255)->nullable();
            $table->string('state', 255)->nullable();
            $table->string('zip_code', 255)->nullable();
            $table->string('country', 255)->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->integer('coverage')->default(1);
            $table->string('remember_token', 255)->nullable();
            $table->string('image', 255)->nullable();
            $table->string('loc_code', 255)->nullable();
            $table->string('currency_symbol', 50)->nullable()->default('₹');
            $table->string('country_code', 50)->nullable();
            $table->longText('areas')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('branches');
    }
};
