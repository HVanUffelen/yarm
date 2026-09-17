<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLanguagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('languages')){
        Schema::create('languages', function (Blueprint $table) {
            $table->bigIncrements('id')->unique();
            $table->string('name',50)->nullable(true)->default(NULL);
            $table->string('code',20)->nullable(true)->default('name');
            $table->enum('enabled', ['true','false'])->default('false');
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
        Schema::dropIfExists('languages');
    }
}
