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
        Schema::create('categories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 100);
            $table->string('slug', 100);
            $table->string('icon', 250)->nullable();
            $table->integer('parent_id');
            $table->integer('position');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable();
            $table->boolean('home_status')->default(false);
            $table->integer('priority')->nullable();
            $table->string('code')->nullable();
            $table->tinyInteger('refund_status')->default(0);
            $table->tinyInteger('replacement_status')->default(0);
            $table->tinyInteger('gift_status')->nullable()->default(0);
            $table->dateTime('start_time')->nullable();
            $table->dateTime('end_time')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('categories');
    }
};
