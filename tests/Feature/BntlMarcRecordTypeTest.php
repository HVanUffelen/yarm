<?php

namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Yarm\Yarm\Services\ImportConversionService;
use Yarm\Yarm\Services\ImportProfileService;

class BntlMarcRecordTypeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Standalone Core tests supply an example profile without requiring
        // Catalog Import or installation-owned configuration.
        config()->set('yarm-import.profiles.BNTL', [
            'source_library'=>'Data imported from Database BNTL',
            'marc_340_type_map'=>['book'=>'Book Whole','bookSection'=>'Book Chapter','journalArticle'=>'Journal Article','specialIssue'=>'Journal Issue','webpage'=>'Website'],
            'marc_340_review'=>['unmapped_values'=>true,'fallback_type'=>'Miscellaneous','note_marker'=>'Classification review required (MARC 340$a)'],
            'default_secondary_genre'=>['marc_340_types'=>['book','bookSection','journalArticle'],'types'=>['book whole','book chapter','journal article'],'genre'=>'Essays'],
            'post_import_language_repair'=>['skip_status_promotion_note_marker'=>'Classification review required (MARC 340$a)'],
            'marc_record_type_overrides'=>['UNHQCS94'=>['expected_340_types'=>['film'],'type'=>'Software','clear_genre'=>true,'reason'=>'Reviewed test fixture']],
        ]);
    }

    public function test_marc_340_types_survive_conversion_and_override_the_book_leader_by_profile(): void
    {
        $records = '';
        $expected = ['bookSection'=>'Book Chapter', 'journalArticle'=>'Journal Article', 'specialIssue'=>'Journal Issue', 'book'=>'Book Whole', 'webpage'=>'Website'];
        foreach ($expected as $value=>$type) {
            $records .= '<record><leader>00000nam a2200000 i 4500</leader>'
                . '<controlfield tag="001">'.$value.'</controlfield>'
                . '<datafield tag="340" ind1=" " ind2=" "><subfield code="a">'.$value.'</subfield></datafield>'
                . '<datafield tag="245" ind1=" " ind2=" "><subfield code="a">Example '.$value.'</subfield></datafield>'
                . '<datafield tag="773" ind1=" " ind2=" "><subfield code="t">Host publication</subfield></datafield></record>';
        }
        $marc = '<collection xmlns="http://www.loc.gov/MARC21/slim">'.$records.'</collection>';
        $conversion = app(ImportConversionService::class);
        $items = $conversion->mods2Yarm($conversion->marc2Mods($marc, 'BNTL'), 'MARC', $marc);
        $this->assertCount(5, $items);
        foreach (array_values($items) as $index=>$item) {
            $value = array_keys($expected)[$index];
            $this->assertSame([$value], $item['marc_340_types']);
            $this->assertSame($value, $item['marc_record_identifier']);
            $this->assertSame($expected[$value], app(ImportProfileService::class)->mappedMarcType($item, 'BNTL'));
            $this->assertNull(app(ImportProfileService::class)->mappedMarcType($item, 'Unregistered catalog'));
        }
    }

    public function test_mapping_uses_explicit_source_evidence_and_supports_application_overrides(): void
    {
        $profiles = app(ImportProfileService::class);
        $this->assertNull($profiles->mappedMarcType(['container'=>'Journal-looking title'], 'BNTL'));
        $this->assertNull($profiles->mappedMarcType(['marc_340_types'=>['unknown']], 'BNTL'));
        $this->assertSame('Book Chapter', $profiles->mappedMarcType(['marc_340_types'=>[' BOOKSECTION ', 'bookSection']], 'BNTL'));
        config()->set('yarm-import.profiles.BNTL.marc_340_type_map.specialIssue', 'Journal');
        $this->assertSame('Journal', $profiles->mappedMarcType(['marc_340_types'=>['specialIssue']], 'BNTL'));
    }

    public function test_conflicting_source_types_are_rejected_instead_of_selecting_one(): void
    {
        $this->expectException(\UnexpectedValueException::class);
        app(ImportProfileService::class)->mappedMarcType(['marc_340_types'=>['bookSection', 'journalArticle']], 'BNTL');
    }

    public function test_ambiguous_bntl_media_need_review_without_reclassifying_ubw(): void
    {
        $profiles = app(ImportProfileService::class);
        foreach (['film', 'audio', 'unrecognized medium'] as $value) {
            $data = ['TYPE'=>'Book Whole', 'marc_340_types'=>[$value]];
            $decision = $profiles->marcClassification($data, 'BNTL');
            $this->assertSame('Miscellaneous', $decision['type']);
            $this->assertTrue($decision['review_required']);
            $this->assertTrue($decision['clear_genre']);
            $this->assertStringContainsString('Classification review required', $decision['note']);
            $ubw = $profiles->marcClassification($data, 'UBW');
            $this->assertNull($ubw['type']);
            $this->assertFalse($ubw['review_required']);
            $this->assertFalse($ubw['clear_genre']);
        }
        foreach (['book', 'bookSection', 'journalArticle', 'specialIssue', 'webpage'] as $value) {
            $this->assertNull($profiles->marcClassification(['marc_340_types'=>[$value]], 'UBW')['type']);
        }
    }

    public function test_reviewed_cdrom_correction_is_bound_to_exact_bntl_record_and_expected_medium(): void
    {
        $profiles = app(ImportProfileService::class);
        $data = ['marc_record_identifier'=>'UNHQCS94', 'marc_340_types'=>['film']];
        $decision = $profiles->marcClassification($data, 'BNTL');
        $this->assertSame('Software', $decision['type']);
        $this->assertTrue($decision['clear_genre']);
        $this->assertFalse($decision['review_required']);
        $this->assertStringContainsString('Reviewed classification correction', $decision['note']);
        $this->assertNull($profiles->marcClassification($data, 'UBW')['type']);
        $data['marc_record_identifier'] = 'ANOTHER-FILM';
        $this->assertTrue($profiles->marcClassification($data, 'BNTL')['review_required']);
        $data['marc_record_identifier'] = 'UNHQCS94';
        $data['marc_340_types'] = ['book'];
        $this->assertSame('Book Whole', $profiles->marcClassification($data, 'BNTL')['type']);
    }

    public function test_essays_default_is_not_applied_without_supported_textual_source_evidence(): void
    {
        $service = app(\Yarm\Yarm\Services\ImportRefPreparationService::class);
        $method = new \ReflectionMethod($service, 'applyDefaultSecondaryGenre');
        foreach ([[], ['marc_340_types'=>['webpage']], ['marc_340_types'=>['film']],
            ['marc_340_types'=>['book', 'unknown']], ['marc_340_types'=>['book'], 'import_classification_review_required'=>true]] as $data) {
            $ref = new \Yarm\Yarm\Models\Ref;
            $ref->primarytxt = 'false';
            $this->assertFalse($method->invoke($service, $ref, ['TYPE'=>'Book Whole'] + $data, 'BNTL'));
            $this->assertNull($ref->genre_id);
        }
    }

    public function test_language_completion_cannot_auto_check_a_classification_review_record(): void
    {
        $ref = \Mockery::mock(\Yarm\Yarm\Models\Ref::class)->makePartial();
        $ref->notes = 'Classification review required (MARC 340$a): film';
        $ref->shouldReceive('fresh')->once()->andReturn($ref);
        $service = app(\Yarm\Yarm\Services\ImportLanguageRepairService::class);
        $method = new \ReflectionMethod($service, 'promoteIfLanguageComplete');
        $config = app(ImportProfileService::class)->profileByKey('BNTL')['post_import_language_repair'];
        $this->assertFalse($method->invoke($service, $ref, $config));
    }
}
