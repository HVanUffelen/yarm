<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateImportsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('imports')){
        Schema::create('imports', function (Blueprint $table) {
            $table->bigIncrements('id')->unique();
            $table->bigInteger('ref_id');
            $table->bigInteger('user_id');
            $table->string('abbrev_journal',255)->nullable(true)->default(NULL);
            $table->text('abstract')->nullable(true)->default(NULL);
            $table->text('comments_on_illustrations')->nullable(true)->default(NULL);
            $table->text('comments_on_publication')->nullable(true)->default(NULL);
            $table->text('comments_on_preface_postface')->nullable(true)->default(NULL);
            $table->text('comments_on_translation')->nullable(true)->default(NULL);
            $table->string('conference',100)->nullable(true)->default(NULL);
            $table->string('container',255)->nullable(true)->default(NULL);
            $table->smallInteger('edition')->nullable(true)->default(NULL);;
            $table->mediumInteger('first_page')->nullable(true)->default(NULL);;
            $table->string('issue',50)->nullable(true)->default(NULL);
            $table->string('issue_title',100)->nullable(true)->default(NULL);
            $table->mediumText('keywords')->nullable(true)->default(NULL);;
            $table->enum('literature', ['true','false'])->default('true');
            $table->text('orig_title')->nullable(true)->default(NULL);
            $table->string('pages',100)->nullable(true)->default(NULL);
            $table->bigInteger('parent_id')->nullable(true)->default(NULL);;
            $table->string('physical_description',100)->nullable(true)->default(NULL);
            $table->string('place',100)->nullable(true)->default(NULL);
            $table->text('preface_postface')->nullable(true)->default(NULL);
            $table->string('publish',255)->nullable(true)->default(NULL);
            $table->string('medium',50)->nullable(true)->default(NULL);
            $table->longText('notes')->nullable(true)->default(NULL);;
            $table->text('title')->nullable(true)->default(NULL);
            $table->text('subtitle')->nullable(true)->default(NULL);
            $table->smallInteger('year')->nullable(true)->default(NULL);;
            $table->smallInteger('year_original_title')->nullable(true)->default(NULL);;
            $table->string('volume',50)->nullable(true)->default(NULL);
            $table->smallInteger('volume_numeric')->nullable(true)->default(NULL);;
            $table->string('series_editor',100)->nullable(true)->default(NULL);
            $table->string('series_issue',100)->nullable(true)->default(NULL);
            $table->string('series_title',100)->nullable(true)->default(NULL);
            $table->string('series_volume',100)->nullable(true)->default(NULL);
            $table->string('signature',100)->nullable(true)->default(NULL);
            $table->mediumInteger('series_volume_numeric')->nullable(true)->default(NULL);
            $table->string('source_library',100)->nullable(true)->default(NULL);
            $table->mediumInteger('version')->nullable(true)->default(NULL);
            $table->string('hash',255)->nullable(true)->default(NULL);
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
        Schema::dropIfExists('imports');
    }
}
