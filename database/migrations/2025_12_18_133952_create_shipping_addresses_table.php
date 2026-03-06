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
        Schema::create('shipping_addresses', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('customer_id', 15)->nullable();
            $table->string('contact_person_name', 50)->nullable();
            $table->string('address_type', 20)->default('home');
            $table->string('flat_no', 255)->nullable();
            $table->string('land_mark', 255)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('city', 50)->nullable();
            $table->string('zip', 10)->nullable();
            $table->string('phone', 20)->nullable();
            $table->timestamps();
            $table->string('state')->nullable();
            $table->string('country')->nullable();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->boolean('is_billing')->nullable();
            $table->string('email', 255)->nullable();
            $table->integer('is_default')->default(0);
            $table->tinyInteger('is_sub_address')->nullable()->default(0);
            $table->string('area', 255)->nullable();
            $table->string('falt_no', 255)->nullable();
            $table->string('apartment_number', 255)->nullable();
            $table->string('apartment_name', 255)->nullable();
            $table->string('landmark', 255)->nullable();
            $table->integer('village_id')->nullable();
            $table->string('district', 100)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('shipping_addresses');
    }
};
