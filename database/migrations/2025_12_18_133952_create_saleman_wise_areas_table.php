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
        Schema::create('saleman_wise_areas', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('sale_man_id', 600)->nullable();
            $table->longText('assigned_areas')->nullable();
            $table->bigInteger('branch_id')->nullable();
            $table->tinyInteger('status')->default(0);
            $table->timestamps();
            $table->longText('assigned_categories')->nullable();
            $table->tinyInteger('category_status')->default(1);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('saleman_wise_areas');
    }
};
