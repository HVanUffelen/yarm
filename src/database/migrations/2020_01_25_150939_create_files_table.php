<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


class CreateFilesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('files')){
        Schema::create('files', function (Blueprint $table) {
            $table->bigIncrements('id')->unique();
            $table->bigInteger('ref_id')->default(0);;
            $table->index(['ref_id'], 'idx_files_ref_id');
            $table->bigInteger('license_id')->default(0);;
            $table->string('name',200)->nullable(true)->default(NULL);
            $table->string('comment',800)->nullable(true)->default(NULL);
            $table->smallInteger('r4phaidra')->default(0);
            $table->smallInteger('phaidra_status')->default(0);
            $table->string('phaidra_error',50)->nullable(true)->default(0);
            $table->smallInteger('tei')->default(0);
            $table->string('readable',10)->nullable(true)->default('yes');
            $table->string('esearch',50)->nullable(true)->default('no');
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
        Schema::dropIfExists('files');
    }
}
