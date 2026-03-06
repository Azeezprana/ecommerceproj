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
        Schema::create('time_slots', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->time('cut_off_time')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->date('date')->nullable();
            $table->integer('min_order_qty')->nullable();
            $table->bigInteger('branch_id')->nullable()->default(1);
            $table->string('time_slot_type', 155)->default('customer');
            $table->longText('days')->nullable();
            $table->string('area', 255)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('time_slots');
    }
};
