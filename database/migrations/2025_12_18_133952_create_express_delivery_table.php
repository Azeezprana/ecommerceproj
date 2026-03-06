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
        Schema::create('express_delivery', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('branch_id')->default(0)->comment('0 = all branches, else specific branch id');
            $table->boolean('express_delivery')->default(false)->comment('1 = on, 0 = off');
            $table->integer('delivery_order_timeline_in_minutes')->default(5);
            $table->decimal('express_delivery_amount', 10)->default(0);
            $table->text('express_order_start_time')->nullable();
            $table->text('express_order_end_time')->nullable();
            $table->boolean('status')->default(true)->comment('1 = active, 0 = inactive');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate()->nullable()->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('express_delivery');
    }
};
