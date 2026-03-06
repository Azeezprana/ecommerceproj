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
        Schema::create('SKU_WholeSaleCustomers', function (Blueprint $table) {
            $table->bigInteger('Id')->primary();
            $table->string('LocCode', 50)->nullable();
            $table->string('SkuCode', 50)->nullable();
            $table->decimal('MRP', 18, 3)->nullable();
            $table->string('CustType', 100)->nullable();
            $table->decimal('WholesalePrice', 18, 3)->nullable();
            $table->timestamp('CreatedAt')->useCurrent();
            $table->timestamp('UpdatedAt')->nullable();
            $table->decimal('ContractPrice', 18, 3)->default(0);
            $table->text('CustomerCode')->nullable();
            $table->boolean('IsVolumeItem')->nullable()->default(false);
            $table->decimal('AdditionAmount', 18)->nullable();
            $table->boolean('status')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('SKU_WholeSaleCustomers');
    }
};
