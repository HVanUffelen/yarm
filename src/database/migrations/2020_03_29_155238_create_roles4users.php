<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRoles4users extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('roles4users')){
        Schema::create('roles4users', function (Blueprint $table) {
            $table->bigIncrements('id')->unique();
            $table->string('slug')->unique();
            $table->string('role',100)->nullable(true)->default(NULL);
            $table->string('permissions',400)->default('{}');
            $table->enum('enabled', ['true','false'])->default('true');
            $table->timestamps();
        });}
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('roles4users');
    }
}
