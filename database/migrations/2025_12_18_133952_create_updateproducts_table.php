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
        Schema::create('updateproducts', function (Blueprint $table) {
            $table->bigInteger('id')->primary();
            $table->string('name', 250)->nullable();
            $table->double('unit_price')->default(0);
            $table->double('purchase_price')->default(0);
            $table->boolean('status')->default(true);
            $table->string('code');
            $table->string('loc_code')->nullable();
            $table->integer('current_stock');
            $table->string('tax')->nullable();
            $table->double('cost_price')->nullable();
            $table->bigInteger('min_qty')->nullable();
            $table->string('hsn_code', 50)->nullable();
            $table->string('ean_code', 50)->nullable();
            $table->double('acp')->default(0);
            $table->double('add_cess_value')->default(0);
            $table->double('cess_perc')->default(0);
            $table->string('category_ids', 155)->nullable();
            $table->string('tax_model', 20)->default('exclude');
            $table->string('UOM', 100);

            $table->index(['id'], 'id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('updateproducts');
    }
};
