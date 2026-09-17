<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateKeywordRefTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if(!Schema::hasTable('keyword_ref')){
        Schema::create('keyword_ref', function (Blueprint $table) {
            $table->bigIncrements('id')->unique();
            $table->integer('ref_id');
            $table->integer('keyword_id');
            $table->index(['keyword_id']);
            $table->index(['ref_id', 'keyword_id'], 'idx_keyword_ref_ref_keyword');
        });
    }}

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('keyword_ref');
    }
}
