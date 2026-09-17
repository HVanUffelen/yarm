<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRoles4userUser extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('roles4user_user')){
        Schema::create('roles4user_user', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('user_id')->unsigned();
            $table->bigInteger('roles4user_id')->unsigned();
            $table->timestamps();

            //$table->unique(['user_id','user_roles4user_id']);
            //$table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            //$table->foreign('user_roles4user_id')->references('id')->on('user_roles4user')->onDelete('cascade');

            $table->index('user_id');
            $table->index('roles4user_id');
        });
    }}

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('roles4user_user');
    }
}
