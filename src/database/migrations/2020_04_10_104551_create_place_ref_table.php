<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePlaceRefTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('place_ref')){
        Schema::create('place_ref', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('place_id')->nullable(true)->default(NULL);
            $table->bigInteger('ref_id')->nullable(true)->default(NULL);
            $table->bigInteger('place_original_id')->nullable(true)->default(NULL);
            $table->timestamps();
            $table->index('place_id');
            $table->index('ref_id');
        });
    }}

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('place_ref');
    }
}
