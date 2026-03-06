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
        Schema::create('holiday_announcements', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('type', 30)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('week_offs', 255)->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->bigInteger('branch_id')->default(1);
            $table->bigInteger('reason_id')->nullable();
            $table->string('reason_name', 255)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('holiday_announcements');
    }
};
