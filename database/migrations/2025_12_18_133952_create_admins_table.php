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
        Schema::create('admins', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 80)->nullable();
            $table->string('phone', 25)->nullable();
            $table->bigInteger('admin_role_id')->default(2);
            $table->string('image', 30)->default('def.png');
            $table->string('email', 80)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password', 80);
            $table->text('web_firebase_token')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->boolean('status')->default(true);
            $table->string('decrypt_password', 125)->nullable();
            $table->bigInteger('branch_id')->default(1);
            $table->string('branch_access', 255)->default('all');
            $table->integer('village_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('admins');
    }
};
