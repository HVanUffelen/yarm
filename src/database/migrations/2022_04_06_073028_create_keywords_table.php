<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateKeywordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('keywords')){
        Schema::create('keywords', function (Blueprint $table) {
            $table->bigIncrements('id')->unique();
            $table->string('name',800)->nullable(false);
            $table->string('translation',800)->nullable(true);
            $table->bigInteger('name_id')->nullable(true);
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
        Schema::dropIfExists('keywords');
    }
}
