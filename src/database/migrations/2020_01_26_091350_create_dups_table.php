<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDupsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('dups')){
        Schema::create('dups', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('dup_id')->nullable()->default(NULL);
            $table->bigInteger('ref_id')->nullable()->default(NULL);
            $table->bigInteger('import_id')->nullable()->default(NULL);
            $table->string('status')->nullable()->default(NULL);
            $table->bigInteger('user_id')->nullable()->default(NULL);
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
        Schema::dropIfExists('dups');
    }
}
