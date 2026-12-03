<?php

namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Yarm\Yarm\Services\ImportRefPreparationService;

class ImportContributorNoteQualifiersTest extends TestCase
{
    public function test_historical_name_qualifiers_remain_literal_note_text(): void
    {
        $service = app(ImportRefPreparationService::class);
        $cleanup = new \ReflectionMethod($service, 'normalizeImportedNotes');
        $this->assertSame('Jean &lt;V., Grande Chartreuse, Prior&gt;',
            $cleanup->invoke($service, 'Jean <V., Grande Chartreuse, Prior>'));
        $append = new \ReflectionMethod($service, 'appendConfiguredImportNotes');
        $data = $append->invoke($service, ['notes'=>'Source note', 'marc_relator_roles'=>[
            ['code'=>'ctb', 'name'=>'Baif, Jean Antoine <<de>>'],
            ['code'=>'pbl', 'name'=>'Ruelle, Jean <I, Witwe>'],
        ]], ['preserve_relator_roles_in_notes'=>true]);
        $notes = $cleanup->invoke($service, $data['notes']);
        $this->assertStringContainsString('Baif, Jean Antoine &lt;&lt;de&gt;&gt;', $notes);
        $this->assertStringContainsString('Ruelle, Jean &lt;I, Witwe&gt;', $notes);
    }

    public function test_actual_note_html_is_still_rejected(): void
    {
        $service = app(ImportRefPreparationService::class);
        $cleanup = new \ReflectionMethod($service, 'normalizeImportedNotes');
        $this->expectException(\InvalidArgumentException::class);
        $cleanup->invoke($service, '<script>alert(1)</script>');
    }
}
