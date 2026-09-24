<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNamesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('names')){
        Schema::create('names', function (Blueprint $table) {
            $table->bigIncrements('id')->unique();
            $table->string('name',100)->nullable(true);
            $table->string('first_name',100)->nullable(true);
            $table->string('VIAF_id',100)->nullable(true)->default(NULL);
            $table->string('WIKIDATA_id',100)->nullable(true)->default(NULL);
            $table->string('ISNI_id',100)->nullable(true)->default(NULL);
            $table->string('GND_id',100)->nullable(true)->default(NULL);
            $table->string('ORCID_id',100)->nullable(true)->default(NULL);
            $table->text('alternative_names')->nullable(true)->default(NULL);
            $table->enum('auto_success', ['true','false','pending'])->nullable(true)->default(NULL);
            $table->enum('checked', ['true','false','auto','pending'])->nullable(true)->default('false');
            $table->string('address',255)->nullable(true)->default(NULL);
            $table->text('xLink')->nullable(true)->default(NULL);
            $table->text('hidden_xLink')->nullable(true)->default(NULL);
            $table->enum('gender', ['a','b','c','u'])->nullable(true)->default(NULL);
            $table->string('nationality',100)->nullable(true)->default(NULL);
            $table->integer('birth_year')->nullable(true)->default(NULL);
            $table->integer('death_year')->nullable(true)->default(NULL);
            $table->string('place_birth',100)->nullable(true)->default(NULL);
            $table->string('place_death',100)->nullable(true)->default(NULL);
            $table->string('WIKIDATA_image',512)->nullable(true)->default(NULL);
            $table->text('information')->nullable(true)->default(NULL);
            $table->timestamps();
            $table->index(['name'])->default(NULL);
            $table->index(['first_name'])->default(NULL);
            $table->index(['name', 'first_name'], 'idx_names_name_first_name');
        });
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `names` ADD FULLTEXT INDEX alternative_names_index (alternative_names)');
        }
    }}

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('names', function($table) {
            //$table->dropIndex('alternative_names_index');
        });
        Schema::dropIfExists('names');
    }
}
