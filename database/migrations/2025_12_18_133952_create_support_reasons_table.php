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
        Schema::create('support_reasons', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('reason_code', 50)->nullable();
            $table->string('reason_title', 255);
            $table->enum('reason_type', ['ORDER', 'PAYMENT', 'DELIVERY', 'RETURN', 'ACCOUNT', 'OTHER']);
            $table->text('description')->nullable();
            $table->boolean('status')->default(true)->comment('1 = Active, 0 = Inactive');
            $table->bigInteger('branch_id')->default(1);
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
        Schema::dropIfExists('support_reasons');
    }
};
