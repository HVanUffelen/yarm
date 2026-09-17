<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePlacesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('places')){
        Schema::create('places', function (Blueprint $table) {
            $table->bigIncrements('id')->unique();
            $table->string('name',50)->nullable(true)->default(NULL);
            $table->string('country',50)->nullable(true)->default(NULL);
            //language -> id - in pivot place-language - language -language
            $table->float('longitude',14,10)->nullable(true)->default(NULL);
            $table->float('latitude',14,10)->nullable(true)->default(NULL);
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
        Schema::dropIfExists('places');
    }
}
