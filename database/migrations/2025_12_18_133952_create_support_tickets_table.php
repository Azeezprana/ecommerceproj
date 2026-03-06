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
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('customer_id')->nullable();
            $table->string('subject', 150)->nullable();
            $table->string('type', 50)->nullable();
            $table->string('priority', 15)->default('low');
            $table->string('description', 255)->nullable();
            $table->string('reply', 255)->nullable();
            $table->string('status', 15)->default('open');
            $table->timestamps();
            $table->longText('images')->nullable();
            $table->bigInteger('order_id')->nullable();
            $table->string('platform', 255)->default('web');
            $table->tinyInteger('checked')->default(0);
            $table->integer('branch_id')->default(1);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('support_tickets');
    }
};
