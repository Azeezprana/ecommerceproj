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
        Schema::create('delivery_man_incentives', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('seller_id')->default(0);
            $table->string('delivery_man_id', 20)->nullable();
            $table->unsignedBigInteger('branch_id');
            $table->string('incentive_type', 30)->nullable();
            $table->decimal('min', 10)->nullable();
            $table->decimal('max', 10)->nullable();
            $table->decimal('incentive_percentage', 5)->nullable();
            $table->boolean('status')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('delivery_man_incentives');
    }
};
