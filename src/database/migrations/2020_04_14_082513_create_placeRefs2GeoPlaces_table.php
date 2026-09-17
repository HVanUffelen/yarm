<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Createplacerefs2geoplacesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('placerefs2geoplaces')){
        Schema::create('placerefs2geoplaces', function (Blueprint $table) {
            $table->bigIncrements('id')->unique();
            $table->string('placeOriginal',200)->nullable(true);
            $table->string('placeEnglish',200)->nullable(true);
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
        Schema::dropIfExists('placerefs2geoplaces');
    }
}
