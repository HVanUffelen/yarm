<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Services\BibliographicEntityLookup;
use Yarm\Yarm\Services\ImportEditorialReview;
use Yarm\Yarm\Services\ImportProfileService;

class ImportEditorialReviewTest extends TestCase
{
    private string $connection;
    private array $candidates;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = DB::getDefaultConnection();
        config(['database.connections.editorial'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        DB::setDefaultConnection('editorial');
        DB::getSchemaBuilder()->create('names', function ($t) {
            $t->id(); $t->string('name'); $t->string('first_name');
            $t->string('GND_id')->nullable(); $t->string('VIAF_id')->nullable();
        });
        $this->candidates = [
            ['id'=>1,'name'=>'Name','first_name'=>'First','GND_id'=>'123','VIAF_id'=>'456'],
            ['id'=>2,'name'=>'Variant','first_name'=>'First','GND_id'=>'123','VIAF_id'=>'456'],
        ];
        DB::table('names')->insert($this->candidates);
        $this->mock(ImportProfileService::class, fn ($mock) => $mock->shouldReceive('profileForSource')->andReturnUsing(fn ($source)=>['key'=>$source]));
        config(['yarm-import-reviews'=>['database'=>':memory:', 'records'=>['ANL'=>['SOURCE-1'=>[
            'people'=>[['surname'=>'Name','first_name'=>'First','identifiers'=>['GND_id'=>'123'],
                'selected_id'=>1,'candidates'=>$this->candidates,'reason'=>'Reviewed authority-equivalent variants.']],
            'translation'=>['expected'=>['title'=>'Reviewed title','year'=>'1872'],
                'language_source'=>'Latin','language_target'=>'German','reason'=>'Reviewed edition evidence.'],
        ]]]]]);
    }

    protected function tearDown(): void
    {
        DB::setDefaultConnection($this->connection); DB::purge('editorial');
        parent::tearDown();
    }

    public function test_review_selects_only_the_guarded_person_without_merging(): void
    {
        $evidence = null;
        $person = app(BibliographicEntityLookup::class)->importedPerson('Name','First',['GND_id'=>'123'],'ANL','SOURCE-1',$evidence);
        $this->assertSame(1,$person->id);
        $this->assertStringContainsString('SOURCE-1',$evidence);
        $this->assertSame($this->candidates,Name::orderBy('id')->get()->toArray());
        DB::table('names')->where('id',2)->update(['VIAF_id'=>'999']);
        $this->expectException(\UnexpectedValueException::class);
        app(BibliographicEntityLookup::class)->importedPerson('Name','First',['GND_id'=>'123'],'ANL','SOURCE-1');
    }

    public function test_unreviewed_scope_and_conflicting_identifiers_still_fail(): void
    {
        foreach ([['DNB','SOURCE-1',['GND_id'=>'123']],['ANL','OTHER',['GND_id'=>'123']],['ANL','SOURCE-1',['GND_id'=>'123','VIAF_id'=>'999']]] as [$source,$record,$ids]) {
            try {
                app(BibliographicEntityLookup::class)->importedPerson('Name','First',$ids,$source,$record);
                $this->fail('Unreviewed ambiguity accepted.');
            } catch (\UnexpectedValueException $error) {
                $this->assertStringContainsString('review',$error->getMessage());
            }
        }
        config(['yarm-import-reviews.database'=>'another-database']);
        $this->assertNull(app(ImportEditorialReview::class)->person(Name::all(),'Name','First',['GND_id'=>'123'],'ANL','SOURCE-1'));
    }

    public function test_translation_requires_exact_record_profile_and_edition(): void
    {
        $review = app(ImportEditorialReview::class);
        $data = ['marc_record_identifier'=>'SOURCE-1','title'=>'Reviewed title','year'=>'1872'];
        $this->assertTrue($review->translation($data,'ANL')['accepted']);
        $this->assertSame('Latin',$review->translation($data,'ANL')['language_source']);
        $this->assertNull($review->translation($data,'DNB'));
        $data['year']='1900';
        $this->assertNull($review->translation($data,'ANL'));
    }
}
