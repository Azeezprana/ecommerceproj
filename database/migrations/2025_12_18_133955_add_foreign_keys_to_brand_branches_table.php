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
        Schema::table('brand_branches', function (Blueprint $table) {
            $table->foreign(['brand_id'], 'brand_branches_ibfk_1')->references(['id'])->on('brands')->onDelete('CASCADE');
            $table->foreign(['branch_id'], 'brand_branches_ibfk_2')->references(['id'])->on('branches')->onDelete('CASCADE');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('brand_branches', function (Blueprint $table) {
            $table->dropForeign('brand_branches_ibfk_1');
            $table->dropForeign('brand_branches_ibfk_2');
        });
    }
};
