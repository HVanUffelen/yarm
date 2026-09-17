<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateGroupUserTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('group_user')){
        Schema::create('group_user', function (Blueprint $table) {
            $table->bigIncrements('id')->unique();
            $table->bigInteger('group_id')->default(NULL);
            $table->bigInteger('user_id')->default(NULL);
            $table->enum('preselected', ['true','false'])->default('true');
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
        Schema::dropIfExists('group_user');
    }
}
