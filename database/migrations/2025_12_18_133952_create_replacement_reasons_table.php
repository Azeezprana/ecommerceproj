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
        Schema::create('replacement_reasons', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('reason', 255)->nullable();
            $table->tinyInteger('status')->default(0);
            $table->timestamps();
            $table->string('type', 25)->default('refund');
            $table->bigInteger('branch_id')->default(1);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('replacement_reasons');
    }
};
