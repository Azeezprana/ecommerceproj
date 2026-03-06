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
        Schema::create('update_qoh', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('loc_code', 255)->nullable();
            $table->string('code', 255)->nullable();
            $table->string('qoh', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('update_qoh');
    }
};
