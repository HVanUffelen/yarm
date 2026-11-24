<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ImportNoteService;
use Yarm\Yarm\Services\RefWritePreparationService;

class ReferenceNotesEditorTest extends TestCase
{
    private function block(): string
    {
        return ImportNoteService::START_MARKER."\nImport information\n```json\n".
            json_encode(['version'=>1,'import_information'=>[
                'marc'=>['heading'=>'MARC source evidence','text'=>'','data'=>['source'=>'ANL','record_id'=>'9959013910903338',
                    'original_record'=>['xml'=>'<record><title>Source</title></record>','sha256'=>'original-hash']]],
                'preparation'=>['heading'=>'Import preparation','text'=>'Publication range retained in comments.'],
            ]],JSON_THROW_ON_ERROR|JSON_HEX_TAG|JSON_UNESCAPED_UNICODE)."\n```\n".ImportNoteService::END_MARKER;
    }

    public function test_editor_shows_only_bibliographic_notes_in_textarea_with_collapsed_evidence(): void
    {
        $ref=new Ref;$ref->notes="Titel fingiert.\n\n".$this->block();
        $html=view('yarm::ydbviews.add_edit.inc.reference_notes',compact('ref'))->render();
        $dom=new \DOMDocument();@$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $this->assertSame('Titel fingiert.',$dom->getElementsByTagName('textarea')->item(0)->textContent);
        $this->assertStringContainsString('Publication range retained in comments.',$html);
        $this->assertStringContainsString('9959013910903338',$html);
        $this->assertStringContainsString('Original MARC record',$html);
        $this->assertStringContainsString('&lt;record&gt;',$html);
        $this->assertStringNotContainsString('\\u003C',$html);
        foreach($dom->getElementsByTagName('details') as $details)$this->assertFalse($details->hasAttribute('open'));
    }

    public function test_manual_edit_and_clear_keep_all_managed_blocks_byte_for_byte(): void
    {
        $service=new ImportNoteService;$block=$this->block();
        $legacy=ImportNoteService::START_MARKER."\nImporter actions during import\n- Legacy decision\n".ImportNoteService::END_MARKER;
        $existing="Old note\n\n".$block."\n\n".$legacy;
        $updated=$service->replaceManual($existing,'New note');
        $this->assertSame([$block,$legacy],$service->editingParts($updated)['blocks']);
        $this->assertSame('New note',$service->editingParts($updated)['manual']);
        $cleared=$service->replaceManual($updated,'');
        $this->assertSame('',$service->editingParts($cleared)['manual']);
        $this->assertSame([$block,$legacy],$service->editingParts($cleared)['blocks']);
    }

    public function test_replacement_refuses_fake_managed_evidence(): void
    {
        $this->expectException(ValidationException::class);
        (new ImportNoteService)->replaceManual($this->block(),$this->block());
    }

    public function test_malformed_evidence_is_not_editable_or_overwritten(): void
    {
        $service=new ImportNoteService;$notes='Manual '.ImportNoteService::START_MARKER.'broken';
        $this->assertFalse($service->editingParts($notes)['editable']);
        $this->expectException(ValidationException::class);$service->replaceManual($notes,'Replacement');
    }

    public function test_html_in_source_evidence_is_displayed_as_text(): void
    {
        $ref=new Ref;$ref->notes=str_replace('Source','</textarea><script>alert(1)</script>',$this->block());
        $html=view('yarm::ydbviews.add_edit.inc.reference_notes',compact('ref'))->render();
        $this->assertStringNotContainsString('<script>',$html);
        $this->assertStringContainsString('&lt;script&gt;',$html);
    }

    public function test_real_reference_write_preserves_evidence_and_legacy_submission_still_works(): void
    {
        $previous=DB::getDefaultConnection();
        config(['database.connections.notes_editor'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        DB::setDefaultConnection('notes_editor');
        try{
            DB::getSchemaBuilder()->create('refs',function($t){$t->id();$t->text('title')->nullable();$t->text('notes')->nullable();$t->text('primarytxt')->nullable();$t->text('literature')->nullable();$t->timestamps();});
            $block=$this->block();DB::table('refs')->insert(['id'=>1,'title'=>'Title','notes'=>"Original\n\n".$block]);
            $ref=Ref::findOrFail(1);
            $request=Request::create('/','POST',['title'=>'Title','notes'=>'Edited note','notes_manual_only'=>1]);
            app(RefWritePreparationService::class)->fillRef($request,$ref)->save();
            $this->assertSame([$block],(new ImportNoteService)->editingParts($ref->fresh()->notes)['blocks']);
            $this->assertSame('Edited note',(new ImportNoteService)->editingParts($ref->fresh()->notes)['manual']);
            $request=Request::create('/','POST',['title'=>'Title','notes_manual_only'=>1]);
            app(RefWritePreparationService::class)->fillRef($request,$ref->fresh())->save();
            $this->assertSame('Edited note',(new ImportNoteService)->editingParts($ref->fresh()->notes)['manual']);
            $request=Request::create('/','POST',['title'=>'Title','notes'=>'Legacy full notes']);
            app(RefWritePreparationService::class)->fillRef($request,$ref->fresh())->save();
            $this->assertSame('Legacy full notes',$ref->fresh()->notes);
        }finally{DB::setDefaultConnection($previous);DB::purge('notes_editor');}
    }
}
