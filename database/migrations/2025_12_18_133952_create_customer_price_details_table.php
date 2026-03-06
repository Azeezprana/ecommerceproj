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
        Schema::create('customer_price_details', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->bigInteger('master_id');
            $table->bigInteger('product_id');
            $table->decimal('mrp_price', 10, 3)->nullable();
            $table->decimal('cost_price', 10, 3)->nullable();
            $table->decimal('sale_price', 10, 3)->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate()->nullable()->useCurrent();

            $table->index(['product_id', 'master_id'], 'idx_cpd_product');
            $table->unique(['master_id', 'product_id'], 'uniq_master_product');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('customer_price_details');
    }
};
