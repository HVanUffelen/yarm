<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRolesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('roles')){
        Schema::create('roles', function (Blueprint $table) {
            $table->bigIncrements('id')->unique();
            $table->string('name',100)->nullable(true)->default(NULL);
            $table->enum('enabled', ['true','false'])->default('true');
            $table->timestamps();
        });
    }}

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('roles');
    }
}
