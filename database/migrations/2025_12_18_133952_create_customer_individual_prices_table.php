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
        Schema::create('customer_individual_prices', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->bigInteger('master_id');
            $table->bigInteger('customer_id');
            $table->bigInteger('product_id');
            $table->decimal('customer_sale_price', 10, 3);
            $table->boolean('is_active')->nullable()->default(true);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate()->nullable()->useCurrent();

            $table->index(['master_id', 'customer_id', 'product_id', 'is_active'], 'idx_cip_lookup');
            $table->unique(['master_id', 'customer_id', 'product_id'], 'uniq_customer_product');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('customer_individual_prices');
    }
};
