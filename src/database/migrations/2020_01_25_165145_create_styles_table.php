<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStylesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('styles')){
        Schema::create('styles', function (Blueprint $table) {
            $table->bigIncrements('id')->unique();
            $table->string('name',100)->nullable(true)->default(NULL);
            $table->enum('enabled', ['true','false'])->default('true');
            $table->string('order',100)->nullable(true)->default(NULL);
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
        Schema::dropIfExists('styles');
    }
}
