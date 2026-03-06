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
        Schema::create('customer_price_customers', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->bigInteger('master_id');
            $table->bigInteger('customer_id');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate()->nullable()->useCurrent();

            $table->index(['customer_id', 'master_id'], 'idx_cpc_customer_master');
            $table->unique(['master_id', 'customer_id'], 'uniq_master_customer');
            $table->index(['customer_id', 'master_id'], 'idx_cpc_customer');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('customer_price_customers');
    }
};
