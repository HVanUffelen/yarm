<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOptionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('options')){
        Schema::create('options', function (Blueprint $table) {
            $table->bigIncrements('id')->unique();
            $table->bigInteger('user_id');
            //$table->string('user_groups',50)->nullable(true);
            $table->smallInteger('records_per_page')->default(5);
            $table->smallInteger('max_elastic')->default(50);
            $table->enum('show_auto_completion', ['true','false'])->default('true');
            $table->enum('show_bookshelf', ['true','false'])->default('true');
            $table->enum('show_modal_names', ['true','false'])->default('false');
            $table->smallInteger('show_dups' )->default(0);
            $table->enum('check_files', ['true','false'])->default('true');
            $table->string('language',50)->nullable();
            $table->string('language_target',50)->nullable();
            $table->smallInteger('export_style')->default(0);
            $table->smallInteger('view_style')->default(0);
            $table->string('sortorder',200)->nullable(true)->default('author, title, container, year, edition');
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
        Schema::dropIfExists('options');
    }
}
