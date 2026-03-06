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
        Schema::table('rule_conditions', function (Blueprint $table) {
            $table->foreign(['rule_id'], 'rule_conditions_ibfk_1')->references(['id'])->on('rules')->onDelete('CASCADE');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('rule_conditions', function (Blueprint $table) {
            $table->dropForeign('rule_conditions_ibfk_1');
        });
    }
};
