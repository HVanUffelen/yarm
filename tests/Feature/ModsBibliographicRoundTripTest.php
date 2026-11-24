<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\ExportController;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ExportQueryWorkflowService;
use Yarm\Yarm\Services\ImportConversionService;
use Yarm\Yarm\Services\ImportNoteService;

class ModsBibliographicRoundTripTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'mods_test', 'database.connections.mods_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        Schema::create('roles', function ($table) { $table->id(); $table->string('name'); });
        Schema::create('languages', function ($table) { $table->id(); $table->string('name'); $table->string('code'); });
        foreach (['author', 'translator', 'editor', 'illustrator'] as $role) {
            DB::table('roles')->insert(['name' => $role]);
        }
    }

    private function fixture(array $values = []): Ref
    {
        $ref = new class extends Ref {
            public array $bibliographic = [];
            public function prepareDataset(bool $json = false, bool $convNote2HTML = false, bool $websiteOutput = false): array
            {
                return $this->bibliographic + ['notes' => $this->notes, 'updated_at' => $this->updated_at];
            }
        };
        $ref->id = 3;
        $ref->updated_at = now();
        $ref->notes = "Ordinary note.\n" . ImportNoteService::START_MARKER . "\nInternal only\n" . ImportNoteService::END_MARKER;
        $ref->bibliographic = $values + [
            'title' => 'Der Diebstahl im Teehaus', 'subtitle' => 'die Fälle des weisen Richters Ooka',
            'type' => 'Book Whole', 'year' => 1993, 'publisher' => 'Herder',
            'place' => 'Freiburg i. Br.; Basel; Wien', 'language_target' => 'German',
            'language_source' => 'Dutch', 'pages' => '160 S.', 'genre' => 'Prose',
            'author' => 'Aafjes, Bertus', 'translator' => 'Pressler, Mirjam',
            'comments_on_illustrations' => 'Farbholzschn.',
            'comments_on_translation' => 'Translation note.', 'comments_on_year' => 'Date note.',
            'source_library' => 'Nederlands Letterenfonds (ID_NLF = example)',
            'keywords' => ['First topic', 'Second topic'],
        ];
        return $ref;
    }

    private function export(array $refs): string
    {
        return app(ExportController::class)->buildModsCollection(collect($refs), false, false, 'mods');
    }

    public function test_volume_text_and_pages_survive_without_generated_captions_or_empty_issue(): void
    {
        foreach ([null, '', '   ', '---', ' --- '] as $issue) {
            $xml = simplexml_load_string($this->export([$this->fixture([
                'type' => 'Article', 'container' => 'Nordischer Telegraph',
                'volume' => 'Jg. 1851 Bd. 2', 'issue' => $issue, 'pages' => '1193-1197',
            ])]));
            $xml->registerXPathNamespace('m', 'http://www.loc.gov/mods/v3');
            $this->assertSame('Jg. 1851 Bd. 2', (string) $xml->xpath('//m:relatedItem[@type="host"]/m:part/m:detail[@type="volume"]/m:number')[0]);
            $this->assertCount(0, $xml->xpath('//m:detail/m:caption'));
            $this->assertCount(0, $xml->xpath('//m:detail[@type="number"]'));
            $this->assertSame('1193-1197', (string) $xml->xpath('//m:relatedItem[@type="host"]/m:part/m:extent/m:list')[0]);
        }
    }

    public function test_series_volume_preserves_designation_without_generated_caption(): void
    {
        $xml = simplexml_load_string($this->export([$this->fixture([
            'series' => 'Example series', 'series_volume' => 'Bd. 7',
        ])]));
        $xml->registerXPathNamespace('m', 'http://www.loc.gov/mods/v3');
        $this->assertSame('Bd. 7', trim((string) $xml->xpath('//m:relatedItem[@type="series"]/m:part/m:detail/m:number')[0]));
        $this->assertCount(0, $xml->xpath('//m:detail/m:caption'));
    }

    public function test_nonempty_issue_is_preserved_without_an_invented_caption(): void
    {
        $xml = simplexml_load_string($this->export([$this->fixture([
            'type' => 'Article', 'container' => 'Journal', 'volume' => '2', 'issue' => 'Nr. 71',
        ])]));
        $xml->registerXPathNamespace('m', 'http://www.loc.gov/mods/v3');
        $this->assertSame('Nr. 71', (string) $xml->xpath('//m:detail[@type="number"]/m:number')[0]);
        $this->assertCount(0, $xml->xpath('//m:detail/m:caption'));
    }

    public function test_empty_original_metadata_does_not_emit_a_translation_related_item(): void
    {
        foreach ([null, '', " \t\n"] as $empty) {
            $ref = $this->fixture(['orig_title' => $empty, 'year_original_title' => $empty,
                'publisher_original_title' => $empty, 'place_original_title' => $empty, 'language_source' => $empty]);
            $xml = simplexml_load_string($this->export([$ref]));
            $this->assertNotFalse($xml);
            $this->assertCount(0, $xml->xpath('//*[local-name()="relatedItem"][@displayLabel="Translation of"]'));
        }
    }

    public function test_original_publication_metadata_is_preserved_when_present(): void
    {
        $ref = $this->fixture(['orig_title' => 'Original title', 'year_original_title' => 1980,
            'publisher_original_title' => 'Original publisher', 'place_original_title' => 'Original place']);
        $xml = simplexml_load_string($this->export([$ref]));
        $items = $xml->xpath('//*[local-name()="relatedItem"][@displayLabel="Translation of"]');
        $this->assertCount(1, $items);
        foreach (['Original title', '1980', 'Original publisher', 'Original place', 'Dutch'] as $value) {
            $this->assertStringContainsString($value, $items[0]->asXML());
            $this->assertCount(0, $items[0]->xpath('.//*[not(*) and normalize-space(.)=""]'));
        }
    }

    public function test_partial_original_metadata_is_not_discarded(): void
    {
        foreach (['orig_title' => 'Original title', 'year_original_title' => '1980',
            'publisher_original_title' => 'Original publisher', 'place_original_title' => 'Original place',
            'language_source' => 'Dutch'] as $field => $value) {
            $ref = $this->fixture([$field => $value] + ['orig_title' => '', 'year_original_title' => '',
                'publisher_original_title' => '', 'place_original_title' => '', 'language_source' => '']);
            $xml = simplexml_load_string($this->export([$ref]));
            $items = $xml->xpath('//*[local-name()="relatedItem"][@displayLabel="Translation of"]');
            $this->assertCount(1, $items, $field);
            $this->assertStringContainsString($value, $items[0]->asXML());
            $this->assertCount(0, $items[0]->xpath('.//*[not(*) and normalize-space(.)=""]'), $field);
        }
    }

    public function test_api_mods_uses_the_same_empty_original_metadata_rule(): void
    {
        Schema::create('files', function ($table) { $table->id(); $table->integer('license_id'); $table->integer('ref_id'); });
        Schema::create('licenses', function ($table) { $table->id(); $table->string('name'); });
        DB::table('files')->insert(['id' => 1, 'license_id' => 2, 'ref_id' => 3]);
        DB::table('licenses')->insert(['id' => 2, 'name' => 'All rights reserved']);
        foreach (['' => 0, 'Original title' => 1] as $title => $count) {
            $ref = $this->fixture(['orig_title' => $title, 'year_original_title' => '',
                'publisher_original_title' => '', 'place_original_title' => '', 'language_source' => '']);
            $mods = app(\Yarm\Yarm\Services\ApiRefModsService::class)->convertToMods($ref, 1);
            $xml = simplexml_load_string($mods);
            $this->assertNotFalse($xml);
            $this->assertCount($count, $xml->xpath('//*[local-name()="relatedItem"][@displayLabel="Translation of"]'));
        }
    }

    public function test_real_record_unknown_source_language_does_not_invent_an_original_publication(): void
    {
        Schema::table('roles', function ($table) { $table->string('enabled')->default('true'); });
        foreach (['groups', 'types'] as $name) {
            Schema::create($name, function ($table) {
                $table->id(); $table->string('name'); $table->string('enabled')->default('true');
            });
        }
        Schema::create('identifier_types', function ($table) { $table->id(); $table->string('name'); });
        Schema::create('files', function ($table) { $table->id(); $table->integer('license_id'); $table->integer('ref_id'); });
        Schema::create('licenses', function ($table) { $table->id(); $table->string('name'); });
        DB::table('files')->insert(['id' => 1, 'license_id' => 2, 'ref_id' => 3]);
        DB::table('licenses')->insert(['id' => 2, 'name' => 'All rights reserved']);
        DB::table('languages')->insert(['id' => 71, 'name' => 'Dutch', 'code' => 'dut']);
        \Yarm\Yarm\Services\ReferenceDataCache::clearRoles();
        \Yarm\Yarm\Services\ReferenceDataCache::clearGroups();
        \Yarm\Yarm\Services\ReferenceDataCache::clearTypes();
        \Yarm\Yarm\Services\ReferenceDataCache::clearLanguages();
        \Yarm\Yarm\Services\ReferenceDataResolver::clear();

        $ref = new Ref;
        $ref->id = 3;
        $ref->title = 'Record without original metadata';
        $ref->year = '2026';
        $ref->updated_at = now();
        foreach (['groups', 'names', 'places', 'keywords', 'identifiers'] as $relation) {
            $ref->setRelation($relation, collect());
        }
        foreach (['creator', 'modifier', 'genre'] as $relation) {
            $ref->setRelation($relation, null);
        }
        foreach ([null, 9999] as $missingLanguage) {
            $ref->language_source_id = $missingLanguage;
            $this->assertSame('Unknown', $ref->prepareDataset(false, false)['language_source']);
            foreach ([$this->export([$ref]),
                app(\Yarm\Yarm\Services\ApiRefModsService::class)->convertToMods($ref, 1)] as $mods) {
                $xml = simplexml_load_string($mods);
                $this->assertCount(0, $xml->xpath('//*[local-name()="relatedItem"][@displayLabel="Translation of"]'));
            }
            $this->assertSame($missingLanguage, $ref->language_source_id);
        }
        $ref->orig_title = 'Known original title';
        $xml = simplexml_load_string($this->export([$ref]));
        $items = $xml->xpath('//*[local-name()="relatedItem"][@displayLabel="Translation of"]');
        $this->assertCount(1, $items);
        $this->assertStringNotContainsString('Unknown', $items[0]->asXML());
        $ref->orig_title = null;
        $ref->language_source_id = 71;
        $xml = simplexml_load_string($this->export([$ref]));
        $items = $xml->xpath('//*[local-name()="relatedItem"][@displayLabel="Translation of"]');
        $this->assertCount(1, $items);
        $this->assertStringContainsString('Dutch', $items[0]->asXML());
    }

    public function test_reference_export_has_reference_identity_and_does_not_invent_file_rights(): void
    {
        $ref = $this->fixture(['id' => 999, 'file_license' => 'All rights reserved']);
        $xml = simplexml_load_string($this->export([$ref]));
        $records = $xml->xpath('//*[local-name()="mods"]');
        $this->assertSame('YARM_3', (string) $records[0]['ID']);
        $this->assertCount(0, $xml->xpath('//*[local-name()="accessCondition"]'));
    }

    public function test_file_specific_controller_and_api_exports_use_exact_file_rights_and_combined_identity(): void
    {
        Schema::create('files', function ($table) { $table->id(); $table->integer('license_id'); $table->integer('ref_id'); });
        Schema::create('licenses', function ($table) { $table->id(); $table->string('name'); });
        DB::table('licenses')->insert([['id' => 1, 'name' => 'CC BY 4.0'], ['id' => 2, 'name' => 'All rights reserved']]);
        DB::table('files')->insert([['id' => 10, 'ref_id' => 3, 'license_id' => 1], ['id' => 11, 'ref_id' => 3, 'license_id' => 2]]);
        $ref = $this->fixture();
        foreach ([10 => 'CC BY 4.0', 11 => 'All rights reserved'] as $file => $licence) {
            foreach ([app(ExportController::class)->buildModsCollection([$ref], true, $file, 'mods'),
                app(\Yarm\Yarm\Services\ApiRefModsService::class)->convertToMods($ref, $file)] as $mods) {
                $xml = simplexml_load_string($mods);
                $records = $xml->xpath('//*[local-name()="mods"]');
                $this->assertSame('YARM_3_'.$file, (string) $records[0]['ID']);
                $rights = $xml->xpath('//*[local-name()="accessCondition"][@type="use and reproduction"]');
                $this->assertCount(1, $rights);
                $this->assertSame($licence, (string) $rights[0]);
                $this->assertStringNotContainsString('<accesscondition', $mods);
            }
        }
        DB::table('files')->where('id', 10)->update(['ref_id' => 999]);
        $this->expectExceptionMessage('must belong to the reference');
        app(\Yarm\Yarm\Services\ApiRefModsService::class)->convertToMods($ref, 10);
    }

    public function test_file_export_rejects_missing_licence_instead_of_guessing_rights(): void
    {
        Schema::create('files', function ($table) { $table->id(); $table->integer('license_id'); $table->integer('ref_id'); });
        Schema::create('licenses', function ($table) { $table->id(); $table->string('name'); });
        DB::table('files')->insert(['id' => 10, 'ref_id' => 3, 'license_id' => 99]);
        $this->expectExceptionMessage('no recorded licence');
        app(ExportController::class)->buildModsCollection([$this->fixture()], true, 10, 'mods');
    }

    public function test_secondary_literature_language_alone_does_not_invent_translation_in_any_export_path(): void
    {
        Schema::create('files', function ($table) { $table->id(); $table->integer('license_id'); $table->integer('ref_id'); });
        Schema::create('licenses', function ($table) { $table->id(); $table->string('name'); });
        DB::table('files')->insert(['id' => 1961, 'ref_id' => 2319, 'license_id' => 16]);
        DB::table('licenses')->insert(['id' => 16, 'name' => 'CC BY 4.0']);
        $ref = $this->fixture(['title' => 'Vlämische Volkspoesie', 'primarytxt' => 'false',
            'orig_title' => '', 'year_original_title' => 0, 'publisher_original_title' => '',
            'place_original_title' => null, 'language_source' => 'German', 'language_target' => 'German']);
        $ref->id = 2319;
        foreach ([$this->export([$ref]), app(ExportController::class)->buildModsCollection([$ref], true, 1961, 'mods'),
            app(\Yarm\Yarm\Services\ApiRefModsService::class)->convertToMods($ref, 1961)] as $mods) {
            $xml = simplexml_load_string($mods);
            $this->assertCount(0, $xml->xpath('//*[local-name()="relatedItem"][@displayLabel="Translation of"]'));
            $this->assertSame('German', (string) $xml->xpath('//*[local-name()="mods"]/*[local-name()="language"]/*[local-name()="languageTerm"]')[0]);
        }
        $this->assertSame('German', $ref->bibliographic['language_source']);
        $this->assertSame('false', $ref->bibliographic['primarytxt']);
        $xml = simplexml_load_string($this->export([$ref]));
        $notes = $xml->xpath('//*[local-name()="note"][@type="local classification"]');
        $this->assertCount(1, $notes);
        $this->assertSame('secondary', (string) $notes[0]);
    }

    public function test_explicit_original_publication_is_preserved_for_secondary_records(): void
    {
        $ref = $this->fixture(['primarytxt' => 'false', 'orig_title' => 'Explicit original title',
            'year_original_title' => 1980, 'language_source' => 'Dutch']);
        $xml = simplexml_load_string($this->export([$ref]));
        $items = $xml->xpath('//*[local-name()="relatedItem"][@displayLabel="Translation of"]');
        $this->assertCount(1, $items);
        $this->assertStringContainsString('Explicit original title', $items[0]->asXML());
        $this->assertStringContainsString('Dutch', $items[0]->asXML());
    }

    public function test_modified_date_is_source_timestamp_in_reference_file_and_api_mods_without_other_notes(): void
    {
        Schema::create('files', function ($table) { $table->id(); $table->integer('license_id'); $table->integer('ref_id'); });
        Schema::create('licenses', function ($table) { $table->id(); $table->string('name'); });
        DB::table('files')->insert(['id' => 1961, 'ref_id' => 3, 'license_id' => 16]);
        DB::table('licenses')->insert(['id' => 16, 'name' => 'CC BY 4.0']);
        $ref = $this->fixture(['modified_date' => 'stale value']);
        $ref->notes = '';
        $ref->updated_at = '2025-10-01 13:23:00';
        $expected = $ref->updated_at->toIso8601String();
        $this->assertSame($expected, app(\Yarm\Yarm\Services\ModsExportDatasetService::class)->prepare($ref)['modified_date']);
        foreach ([$this->export([$ref]), app(ExportController::class)->buildModsCollection([$ref], true, 1961, 'mods'),
            app(\Yarm\Yarm\Services\ApiRefModsService::class)->convertToMods($ref, 1961)] as $mods) {
            $xml = simplexml_load_string($mods);
            $dates = $xml->xpath('//*[local-name()="recordInfo"]/*[local-name()="recordChangeDate"]');
            $this->assertCount(1, $dates);
            $this->assertSame($expected, (string) $dates[0]);
            $this->assertSame('iso8601', (string) $dates[0]['encoding']);
            $notes = $xml->xpath('//*[local-name()="note"][@type="source modification"]');
            $this->assertCount(1, $notes);
            $this->assertSame('Exported from YARM, last modified on '.$expected, (string) $notes[0]);
            $this->assertStringNotContainsString('stale value', $mods);
        }
    }

    public function test_missing_source_timestamp_is_omitted_instead_of_invented(): void
    {
        $ref = $this->fixture(['modified_date' => 'stale value']);
        $ref->updated_at = null;
        $xml = simplexml_load_string($this->export([$ref]));
        $this->assertCount(0, $xml->xpath('//*[local-name()="recordChangeDate"]'));
        $this->assertCount(0, $xml->xpath('//*[local-name()="note"][@type="source modification"]'));
    }

    public function test_letterenfonds_bibliographic_fields_round_trip_without_title_invention(): void
    {
        $ref = $this->fixture();
        $mods = $this->export([$ref]);
        $data = app(ImportConversionService::class)->mods2Yarm($mods, 'MODS XML')[1];
        foreach (['title', 'subtitle', 'pages', 'source_library', 'comments_on_illustrations',
            'comments_on_translation', 'comments_on_year'] as $field) {
            $this->assertSame($ref->bibliographic[$field], $data[$field], $field);
        }
        $this->assertSame('Ordinary note.', $data['notes']);
        $this->assertStringNotContainsString('type="alternative"', $mods);
        $this->assertStringNotContainsString('Internal only', $mods);
        $this->assertStringContainsString('Internal only', $ref->notes);
        $this->assertStringContainsString('<dateIssued>1993</dateIssued>', $mods);
        $this->assertSame('First topic; Second topic', $data['keywords']);
        $this->assertSame('Aafjes, Bertus', $data['author']);
        $this->assertSame('Pressler, Mirjam', $data['translator']);
        $this->assertSame('German', $data['languageTarget']);
        $this->assertSame('Dutch', $data['languageOriginal']);
        $this->assertSame('1993', $data['year']);
    }

    public function test_xml_special_characters_and_literal_entity_text_survive_http_export(): void
    {
        $title = 'A & B < C > D &amp; "quoted"';
        $ref = $this->fixture(['title' => $title, 'subtitle' => 'A : B - C', 'publisher' => 'A & Sons']);
        $query = \Mockery::mock(ExportQueryWorkflowService::class);
        $query->shouldReceive('searchData')->once()->andReturn(collect([$ref]));
        $this->app->instance(ExportQueryWorkflowService::class, $query);
        $response = app(ExportController::class)->export(new Request(['export_as' => 'mods', 'group' => '']));
        $this->assertSame(200, $response->getStatusCode());
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $data = app(ImportConversionService::class)->mods2Yarm($response->getContent(), 'MODS XML')[1];
        $this->assertSame($title, $data['title']);
        $this->assertSame('A : B - C', $data['subtitle']);
    }

    public function test_records_without_resource_types_remain_separate_and_keep_punctuation(): void
    {
        $xml = '<modsCollection xmlns="http://www.loc.gov/mods/v3">'
            . '<mods><titleInfo><title>First.</title></titleInfo><note>Text ;#; literal.</note></mods>'
            . '<mods><titleInfo><title>Second.</title><subTitle>Subtitle.</subTitle></titleInfo></mods>'
            . '</modsCollection>';
        $data = app(ImportConversionService::class)->mods2Yarm($xml, 'MODS XML');
        $this->assertCount(2, $data);
        $this->assertSame('First.', $data[1]['title']);
        $this->assertSame('Text ;#; literal.', $data[1]['notes']);
        $this->assertSame('Second.', $data[2]['title']);
        $this->assertSame('Subtitle.', $data[2]['subtitle']);
    }

    public function test_export_validates_against_the_official_mods_38_schema_offline(): void
    {
        // Unmodified official schemas: loc.gov/standards/mods/v3/mods-3-8.xsd,
        // loc.gov/standards/mods/xlink.xsd, w3.org/2001/xml.xsd.
        $directory = dirname(__DIR__) . '/fixtures/mods-schema';
        $schema = file_get_contents($directory . '/mods-3-8.xsd');
        $schema = str_replace(['http://www.loc.gov/mods/xml.xsd', 'http://www.loc.gov/standards/xlink/xlink.xsd'],
            [$directory . '/xml.xsd', $directory . '/xlink.xsd'], $schema);
        foreach (['', 'Test journal'] as $container) {
            $document = new \DOMDocument;
            $document->loadXML($this->export([$this->fixture(['container' => $container,
                'signature' => 'Shelf 123', 'url' => ['https://example.org/']])]));
            $this->assertTrue($document->schemaValidateSource($schema));
        }
    }

    public function test_single_prefixed_mods_record_is_supported(): void
    {
        $data = app(ImportConversionService::class)->mods2Yarm(
            '<m:mods xmlns:m="http://www.loc.gov/mods/v3"><m:titleInfo><m:title>Single.</m:title></m:titleInfo></m:mods>',
            'MODS XML'
        );
        $this->assertCount(1, $data);
        $this->assertSame('Single.', $data[1]['title']);
    }

    public function test_repeated_identifiers_urls_and_topics_survive(): void
    {
        Schema::create('identifier_types', function ($table) { $table->id(); $table->string('name'); });
        DB::table('identifier_types')->insert([['id' => 1, 'name' => 'ISBN'], ['id' => 2, 'name' => 'ISSN']]);
        $ref = $this->fixture(['doi' => ['10.123/one', '10.123/two'],
            'url' => ['https://example.org/?a=1&b=2', 'https://example.org/second']]);
        $ref->setRelation('identifiers', collect([
            (object) ['identifier_type_id' => 1, 'value' => '9781234567890'],
            (object) ['identifier_type_id' => 1, 'value' => '9781234567891'],
            (object) ['identifier_type_id' => 2, 'value' => '1234-5678'],
        ]));
        $mods = $this->export([$ref]);
        $data = app(ImportConversionService::class)->mods2Yarm($mods, 'MODS XML')[1];
        $this->assertSame(['9781234567890', '9781234567891'], $data['identifier']['isbn']);
        $this->assertSame(['1234-5678'], $data['identifier']['issn']);
        $this->assertSame(['10.123/one', '10.123/two'], $data['identifier']['doi']);
        $this->assertSame($ref->bibliographic['url'], $data['identifier']['url']);
        $this->assertSame('First topic; Second topic', $data['keywords']);
    }

    public function test_marc_xml_serializer_escapes_special_characters_once(): void
    {
        $marc = '<collection xmlns="http://www.loc.gov/MARC21/slim"><record>'
            . '<leader>00000nam a2200000 i 4500</leader>'
            . '<datafield tag="245" ind1="0" ind2="0"><subfield code="a">A &amp; B &lt; C</subfield></datafield>'
            . '</record></collection>';
        $mods = app(ImportConversionService::class)->marc2Mods($marc);
        $document = simplexml_load_string($mods);
        $document->registerXPathNamespace('m', 'http://www.loc.gov/mods/v3');
        $this->assertSame('A & B < C', (string) $document->xpath('//m:title')[0]);
    }

    public function test_malformed_mods_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        app(ImportConversionService::class)->mods2Yarm('<mods>', 'MODS XML');
    }

    public function test_collection_does_not_mix_names_topics_and_identifiers_between_records(): void
    {
        $first = $this->fixture(['title' => 'First', 'author' => 'First, Alice', 'keywords' => ['One'], 'doi' => ['10.123/first']]);
        $second = $this->fixture(['title' => 'Second', 'author' => 'Second, Bob', 'keywords' => ['Two'], 'doi' => ['10.123/second']]);
        $data = app(ImportConversionService::class)->mods2Yarm($this->export([$first, $second]), 'MODS XML');
        $this->assertCount(2, $data);
        foreach ([1 => ['First', 'First, Alice', 'One', '10.123/first'], 2 => ['Second', 'Second, Bob', 'Two', '10.123/second']] as $index => $expected) {
            $this->assertSame($expected, [$data[$index]['title'], $data[$index]['author'] ?? null,
                $data[$index]['keywords'], $data[$index]['identifier']['doi'][0]]);
        }
    }
}
