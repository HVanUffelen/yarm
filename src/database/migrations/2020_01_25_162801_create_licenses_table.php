<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLicensesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('licenses')){
        Schema::create('licenses', function (Blueprint $table) {
            $table->bigIncrements('id')->unique();
            $table->string('name',100)->nullable(true)->default(NULL);
            $table->string('link',100)->nullable(true)->default(NULL);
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
        Schema::dropIfExists('licenses');
    }
}
