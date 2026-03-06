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
        Schema::create('customer_price_master', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->bigInteger('branch_id');
            $table->bigInteger('customer_type_id');
            $table->bigInteger('created_by');
            $table->boolean('status')->nullable()->default(true);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate()->nullable()->useCurrent();

            $table->index(['branch_id', 'status', 'id'], 'idx_cpm_branch_status');
            $table->index(['branch_id', 'customer_type_id', 'status'], 'idx_cpm_branch_type');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('customer_price_master');
    }
};
