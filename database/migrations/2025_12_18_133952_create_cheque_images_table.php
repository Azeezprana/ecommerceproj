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
        Schema::create('cheque_images', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('customer_id')->nullable();
            $table->bigInteger('store_user_id')->nullable();
            $table->bigInteger('delivery_man_id')->nullable();
            $table->string('upload_type', 50)->nullable();
            $table->string('cheque_image', 255)->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_details', 255)->nullable();
            $table->string('cheque_number', 6)->nullable();
            $table->date('cheque_date')->nullable();
            $table->date('received_date')->nullable();
            $table->string('bank_branch_name', 255)->nullable();
            $table->string('account_holder_name', 100)->nullable();
            $table->string('amount', 100)->nullable();
            $table->date('start_date')->nullable();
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
        Schema::dropIfExists('cheque_images');
    }
};
