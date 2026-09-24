<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateRefsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('refs')){
        Schema::create('refs', function (Blueprint $table) {
            $table->bigIncrements('id')->unique();
            $table->bigInteger('user_id');
            $table->bigInteger('modifier_id');
            $table->bigInteger('language_target_id')->nullable(true)->default(NULL);
            $table->bigInteger('language_source_id')->nullable(true)->default(NULL);
            $table->bigInteger('genre_id')->nullable(true)->default(NULL);
            $table->bigInteger('type_id')->nullable(true)->default(NULL);
            $table->bigInteger('status_id')->nullable(true)->default(NULL);
            $table->text('abstract')->nullable(true)->default(NULL);
            $table->text('comments_on_illustrations')->nullable(true)->default(NULL);
            $table->text('comments_on_publication')->nullable(true)->default(NULL);
            $table->text('comments_on_preface_postface')->nullable(true)->default(NULL);
            $table->string('comments_on_year',200)->nullable(true)->default(NULL);
            $table->text('comments_on_translation')->nullable(true)->default(NULL);
            $table->string('container',500)->nullable(true)->default(NULL);
            $table->smallInteger('edition')->nullable(true)->default(NULL);
            $table->string('issue',50)->nullable(true)->default(NULL);
            $table->string('issue_title',500)->nullable(true)->default(NULL);
            $table->enum('literature', ['true','false'])->default('true');
            $table->text('orig_title')->nullable(true)->default(NULL);
            $table->string('pages',500)->nullable(true)->default(NULL);
            $table->string('physical_description',1200)->nullable(true)->default(NULL);
            $table->string('place',100)->nullable(true)->default(NULL);
            $table->string('place_original_title',100)->nullable(true)->default(NULL);
            $table->enum('primarytxt', ['true','false'])->default('true');
            $table->string('publisher',255)->nullable(true)->default(NULL);
            $table->string('publisher_original_title',100)->nullable(true)->default(NULL);
            $table->longText('notes')->nullable(true)->default(NULL);
            $table->text('title')->nullable(true)->default(NULL);
            $table->text('subtitle')->nullable(true)->default(NULL);
            $table->smallInteger('year')->nullable(true)->default(NULL);
            $table->smallInteger('year_original_title')->nullable(true)->default(NULL);;
            $table->string('volume',200)->nullable(true)->default(NULL);
            $table->smallInteger('volume_numeric')->nullable(true)->default(NULL);
            $table->string('series_editor',100)->nullable(true)->default(NULL);
            $table->string('series_issue',100)->nullable(true)->default(NULL);
            $table->string('series_title',800)->nullable(true)->default(NULL);
            $table->string('series_volume',100)->nullable(true)->default(NULL);
            $table->string('signature',200)->nullable(true)->default(NULL);
            $table->mediumInteger('series_volume_numeric')->nullable(true)->default(NULL);
            $table->string('source_library',400)->nullable(true)->default(NULL);
            $table->string('location',400)->nullable(true)->default(NULL);
            $table->mediumInteger('version')->nullable(true)->default(NULL);
            $table->string('no_dups',255)->nullable(true)->default(NULL);
            $table->string('hash',255)->nullable(true)->default(NULL);
            $table->index(['hash'])->default(NULL);
            $table->index(['publisher'], 'refs_publisher_index');
            $table->index(['container'], 'refs_container_index');
            $table->index(['year'], 'refs_year_index');
            $table->index(['edition'], 'refs_edition_index');
            $table->index(['status_id'], 'idx_refs_status_id');
            $table->index(['primarytxt'], 'idx_refs_primarytxt');
            $table->index(['status_id', 'primarytxt'], 'idx_refs_status_primarytxt');
            $table->index(['language_target_id']);
            $table->index(['language_source_id']);
            //$table->index(['title'])->default(NULL); // MYSQL did not index text
            $table->timestamps();
        });
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('CREATE INDEX refs_title_index ON refs (title(191))');
            DB::statement('CREATE INDEX subtitle_index ON refs (subtitle(191))');
        } else {
            Schema::table('refs', function (Blueprint $table) {
                $table->index('title', 'refs_title_index');
                $table->index('subtitle', 'subtitle_index');
            });
        }
    }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('refs');
    }
}
