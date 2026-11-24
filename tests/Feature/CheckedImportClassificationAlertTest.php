<?php

namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ReferenceDataResolver;

class CheckedImportClassificationAlertTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->mock(ReferenceDataResolver::class)->shouldReceive('statusId')
            ->with('Checked')->andReturn(71);
    }

    private function record(int $status, string $extra = ''): Ref
    {
        $ref = new Ref();
        $ref->status_id = $status;
        $ref->genre_id = 8; // Essays; no primary/literature assertion is needed for secondary.
        $ref->primarytxt = null;
        $ref->literature = null;
        $payload = json_encode(['import_information'=>['classification'=>['data'=>[
            'status'=>'unresolved','review_required'=>true,
        ]]]]);
        $ref->notes = "Bibliographic note.\n[YARM_IMPORTER_NOTE_START]\nImport information\n"
            ."- Classification review required (MARC 340\$a): unresolved; primary/secondary status and genre remain unreviewed.\n"
            .$extra."```json\n".$payload."\n```\n[YARM_IMPORTER_NOTE_END]";
        return $ref;
    }

    public function test_checked_secondary_essays_hides_historical_classification_alert_without_changing_evidence(): void
    {
        $ref=$this->record(71);
        $original=$ref->notes;
        $html=$ref->convertMarkdownToHTML($ref->notes);
        $this->assertStringNotContainsString('Import needs attention',$html);
        $this->assertStringNotContainsString('Classification review required',$html);
        $this->assertStringContainsString('Bibliographic note.',$html);
        $this->assertSame($original,$ref->notes);
        $this->assertStringContainsString('"review_required":true',$ref->notes);
        $this->assertNull($ref->primarytxt);
        $this->assertNull($ref->literature);
    }

    public function test_unchecked_and_auto_checked_records_keep_classification_alert(): void
    {
        foreach ([0,2,3] as $status) {
            $ref=$this->record($status);
            $html=$ref->convertMarkdownToHTML($ref->notes);
            $this->assertStringContainsString('Import needs attention',$html);
            $this->assertStringContainsString('Classification review required',$html);
        }
    }

    public function test_checked_hides_review_reminders_but_keeps_unrelated_warnings(): void
    {
        $ref=$this->record(71,"- Language review: AI-only suggestion; review required.\n- Invalid source identifiers: expand Import information.\n");
        $html=$ref->convertMarkdownToHTML($ref->notes);
        $this->assertStringNotContainsString('Classification review required',$html);
        $this->assertStringNotContainsString('Language review:',$html);
        $this->assertStringContainsString('Invalid source identifiers',$html);
        $this->assertStringContainsString('Import needs attention',$html);
    }
}
