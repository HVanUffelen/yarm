<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Yarm\Yarm\Services\ImportRefPreparationService;
use Yarm\Yarm\Services\ReferenceDataResolver;

class BntlTranslationClassificationReviewTest extends TestCase
{
    public function test_translation_evidence_requires_classification_review_and_preserves_explicit_choices(): void
    {
        config(['yarm-import.profiles.BNTL' => [
            'marc_340_type_map' => ['book' => 'Book Whole', 'bookSection' => 'Book Chapter', 'journalArticle' => 'Journal Article'],
            'post_import_language_repair' => ['methods' => ['publication_language_review']],
            'default_secondary_genre' => [
                'marc_340_types' => ['book', 'bookSection', 'journalArticle'],
                'types' => ['journal article', 'book whole', 'book chapter'],
                'genre' => 'Essays',
            ],
        ]]);
        $original = DB::getDefaultConnection();
        config(['database.connections.bntl_classification'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>''], 'cache.default'=>'array']);
        DB::setDefaultConnection('bntl_classification');
        try {
            $schema = DB::connection()->getSchemaBuilder();
            foreach (['types','genres','statuses','roles','groups','languages','styles','formats','licenses','identifier_types'] as $table) {
                $schema->create($table, function ($blueprint) { $blueprint->integer('id')->primary(); $blueprint->string('name'); $blueprint->string('enabled')->default('true'); $blueprint->string('code')->nullable(); });
            }
            DB::table('types')->insert(['id'=>6,'name'=>'Book Whole']);
            DB::table('genres')->insert(['id'=>8,'name'=>'Essays']);
            DB::table('statuses')->insert(['id'=>2,'name'=>'Imported']);
            $schema->create('group_ref', function ($table) { $table->integer('ref_id'); $table->integer('group_id'); });
            $schema->create('names', function ($table) { $table->integer('id'); $table->string('name'); $table->string('first_name'); });
            $schema->create('name_ref', function ($table) { foreach (['ref_id','name_id','role_id','position'] as $column) $table->integer($column); $table->timestamps(); });
            $schema->create('places', function ($table) { $table->integer('id'); $table->string('name'); });
            $schema->create('keywords', function ($table) { $table->integer('id'); $table->string('name'); });
            $schema->create('keyword_ref', function ($table) { $table->integer('ref_id'); $table->integer('keyword_id'); });
            $schema->create('place_ref', function ($table) { $table->integer('ref_id'); $table->integer('place_id'); $table->timestamps(); });
            foreach (['identifiers','files'] as $table) $schema->create($table, function ($blueprint) { $blueprint->integer('id'); $blueprint->integer('ref_id'); $blueprint->integer('identifier_type_id')->nullable(); $blueprint->string('value')->nullable(); });
            $schema->create('refs', function ($table) {
                $table->integer('id');
                foreach (['title','year','type_id','genre_id','notes','primarytxt','literature'] as $column) $table->string($column)->nullable();
            });
            ReferenceDataResolver::clear();
            $source = ['title'=>'Das Flämische Kampfgedicht','year'=>'1942', 'marc_340_types'=>['book'],
                'translator'=>'Hatzfeld, Adolf von', 'marc_translation_evidence'=>['relator trl']];
            [$ref, $request] = app(ImportRefPreparationService::class)->setRefAndData($source, 'BNTL');
            $this->assertNull($ref->genre_id);
            $this->assertSame('false', $ref->primarytxt);
            $this->assertTrue($request->input('import_classification_review_required'));
            $this->assertStringContainsString('primary/secondary status and genre remain unreviewed', $ref->notes);
            [$explicit] = app(ImportRefPreparationService::class)->setRefAndData($source + ['primarytxt'=>'true','genre'=>'Essays'], 'BNTL');
            $this->assertSame('true', $explicit->primarytxt);
            $this->assertSame(8, $explicit->genre_id);
            foreach ([7=>'Book Chapter',14=>'Journal Article'] as $id=>$type) DB::table('types')->insert(['id'=>$id,'name'=>$type]);
            ReferenceDataResolver::clear();
            foreach (['bookSection','journalArticle'] as $medium) {
                [$secondary,$request] = app(ImportRefPreparationService::class)->setRefAndData([
                    'title'=>'Confirmed secondary record','year'=>'2026','marc_340_types'=>[$medium],
                    'primarytxt'=>'false','literature'=>'false',
                ], 'BNTL');
                $this->assertSame(8,$secondary->genre_id);
                $this->assertFalse($request->input('import_classification_review_required'));
            }
        } finally {
            DB::setDefaultConnection($original);
            DB::purge('bntl_classification');
            ReferenceDataResolver::clear();
        }
    }
}
