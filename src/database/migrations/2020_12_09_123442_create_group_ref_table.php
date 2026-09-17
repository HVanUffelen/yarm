<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateGroupRefTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('group_ref')){
        Schema::create('group_ref', function (Blueprint $table) {
        $table->bigIncrements('id')->unique();
        $table->bigInteger('group_id');
        $table->bigInteger('ref_id');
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
        Schema::dropIfExists('group_ref');
    }
}
