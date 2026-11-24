<?php

namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Yarm\Yarm\Services\PersonInformation;
use Illuminate\Validation\ValidationException;

class PersonInformationTest extends TestCase
{
    private function block(): string
    {
        return '[YARM_GND_PERSON_START]'."\n".json_encode([
            'occupations'=>[['label'=>'Writer <script>alert(1)</script>']],
            'biography'=>['A biography'], 'provenance'=>['retrieved_at'=>'2026-11-23T00:00:00Z'],
            'inherited_links'=>[['authority'=>'VIAF','identifier'=>'123','uri'=>'https://viaf.org/viaf/123'],
                ['authority'=>'Bad','identifier'=>'bad','uri'=>'javascript:alert(1)']],
            'conflicts'=>['birth_year'=>['retained'=>'1900','gnd'=>'1901']],
        ])."\n[YARM_GND_PERSON_END]";
    }

    public function test_readable_sections_escape_values_and_collapse_machine_details(): void
    {
        $s=new PersonInformation;
        $receipt='[YARM VIAF checked v1 name 2 viaf 123 at 2026-11-23T00:00:00Z]';
        $info='Manual note'."\n".$this->block()."\n".$receipt;
        $html=$s->html($info);
        $this->assertStringContainsString('Manual note',$html);
        $this->assertStringContainsString('A biography',$html);
        $this->assertStringContainsString('Writer &lt;script&gt;',$html);
        $this->assertStringNotContainsString('<script>',$html);
        $this->assertStringNotContainsString('href="javascript:',$html);
        $this->assertStringContainsString('href="https://viaf.org/viaf/123"',$html);
        $this->assertStringContainsString('Existing value',$html);
        $this->assertStringContainsString('<details>',$html);
        $this->assertStringNotContainsString('<details open',$html);
        $this->assertSame('Manual note',$s->split($info)['manual']);
        $this->assertSame(2,count($s->split($info)['technical']));
        $this->assertStringNotContainsString('Manual note',$s->html($info,false));
    }

    public function test_manual_edit_and_clear_preserve_current_blocks_and_viaf_history(): void
    {
        $s=new PersonInformation;
        $history="[2026-11-23 10:00:00] Data updated on 2026-11-23 10:00:00: gender: a -> b\n[2026-11-23T10:00:00Z] YARM deferred VIAF retry abc name 2; filled GND_id";
        $existing="Old note\n".$this->block()."\n".$history;
        $updated=$s->replaceManual($existing,'New note');
        $this->assertStringStartsWith('New note',$updated);
        $this->assertStringContainsString($this->block(),$updated);
        $this->assertStringContainsString($history,$updated);
        $this->assertSame('New note',$s->split($updated)['manual']);
        $this->assertSame('',$s->split($s->replaceManual($updated,null))['manual']);
        $this->assertSame(3,count($s->split($updated)['technical']));
        $this->assertSame('Ordinary [editorial] note',$s->split('Ordinary [editorial] note')['manual']);
    }

    public function test_malformed_blocks_cannot_be_overwritten(): void
    {
        $s=new PersonInformation;
        $this->assertFalse($s->split('[YARM_GND_PERSON_START]broken')['editable']);
        $this->expectException(ValidationException::class);
        $s->replaceManual('[YARM_GND_PERSON_START]broken','New note');
    }

    public function test_editor_cannot_inject_a_replacement_managed_block(): void
    {
        $this->expectException(ValidationException::class);
        (new PersonInformation)->replaceManual('Manual note',$this->block());
    }

    public function test_sourced_biography_round_trip_preserves_notes_gnd_and_legacy_saves(): void
    {
        $s=new PersonInformation;
        $existing="Manual note\n".$this->block();
        $request=\Illuminate\Http\Request::create('/','POST',[
            'biography_text'=>'He studied archaeology. <script>not executable</script>',
            'biography_source'=>'Reference work, p. 12; https://example.test/aafjes',
            'biography_accessed_at'=>'2026-11-23',
        ]);
        $value=$s->saveEditor($existing,$request);
        $parts=$s->split($value);
        $this->assertTrue($parts['editable']);
        $this->assertSame('Manual note',$parts['manual']);
        $this->assertSame('editor_supplied',$parts['biography']['status']);
        $this->assertStringContainsString($this->block(),$value);
        $this->assertSame($request->input('biography_text'),$s->editorFields($value)['biography_text']);
        $this->assertStringContainsString('He studied archaeology. &lt;script&gt;',$s->html($value));
        $this->assertStringContainsString('Reference work, p. 12',$s->html($value));
        $this->assertStringNotContainsString('YARM_EDITOR_BIOGRAPHY_START',$s->publicDescription($value));
        $this->assertStringNotContainsString('YARM_GND_PERSON_START',$s->publicDescription($value));
        $this->assertStringContainsString('Source: Reference work, p. 12',$s->publicDescription($value));
        $legacy=$s->editorValue($value,'Changed manual note');
        $this->assertSame($parts['biography'],$s->split($legacy)['biography']);
        $cleared=$s->saveEditor($legacy,\Illuminate\Http\Request::create('/','POST',[
            'biography_text'=>'','biography_source'=>'','biography_accessed_at'=>null,
        ]));
        $this->assertNull($s->split($cleared)['biography']);
        $this->assertStringContainsString($this->block(),$cleared);
        $this->assertSame('Changed manual note',$s->split($cleared)['manual']);
    }

    public function test_biography_requires_source_and_rejects_overflow(): void
    {
        $s=new PersonInformation;
        foreach([
            ['biography_text'=>'Unsourced'],
            ['biography_text'=>str_repeat('a',66000),'biography_source'=>'A source'],
            ['biography_text'=>'Text','biography_source'=>'A source','biography_accessed_at'=>'2026-99-99'],
        ] as $input){
            try {
                $s->saveEditor('Note',\Illuminate\Http\Request::create('/','POST',$input));
                $this->fail('Invalid biography accepted');
            }catch(ValidationException $e){$this->assertNotEmpty($e->errors());}
        }
    }

    public function test_admin_editor_reads_manual_only_and_saves_preserving_latest_authority_data(): void
    {
        if (!class_exists(\Yarm\Adminnames\Services\AdminnamesDataCleaningMutationService::class)) {
            $this->markTestSkipped('Optional Admin Names integration package is not installed.');
        }
        $db=\Illuminate\Support\Facades\DB::getDefaultConnection();
        config(['database.connections.person_view'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        \Illuminate\Support\Facades\DB::setDefaultConnection('person_view');
        try {
            \Illuminate\Support\Facades\DB::getSchemaBuilder()->create('names',function($t){
                $t->id();$t->text('information')->nullable();$t->text('name')->nullable();$t->text('xLink')->nullable();$t->timestamps();
                foreach(array_diff((new \Yarm\Yarm\Models\Name)->getFillable(),['information','name','xLink']) as $field) $t->text($field)->nullable();
            });
            $this->actingAs(new \App\Models\User);
            \Illuminate\Support\Facades\DB::getSchemaBuilder()->create('name_ref',function($t){$t->integer('name_id');$t->integer('ref_id');});
            \Illuminate\Support\Facades\Gate::define('admin',fn()=>true);
            \Illuminate\Support\Facades\Gate::define('create-ref',fn()=>true);
            $n=\Yarm\Yarm\Models\Name::create(['name'=>'Test','information'=>"Manual note\n".$this->block()]);
            $controller=app(\Yarm\Yarm\Http\Controllers\Admin\Tables\AdminTablesController::class);
            $response=$controller->edit('Name&'.$n->id)->getData(true);
            $this->assertSame('Manual note',$response['information']);
            $this->assertTrue($response['information_editable']);
            $this->assertStringContainsString('A biography',$response['person_information_html']);
            $receipt='[YARM VIAF checked v1 name 1 viaf 123 at 2026-11-23T00:00:00Z]';
            $n->information.="\n".$receipt;$n->save();
            foreach([['Changed note',true],[null,true],['Legacy note',false],[null,false]] as [$manual,$flag]){
                $request=\Illuminate\Http\Request::create('/','POST',['tblDataSet_ModelName'=>'Name','tblDataSet_id'=>$n->id,'information_manual_only'=>$flag?'1':'0','information'=>$manual]);
                $request->headers->set('X-Requested-With','XMLHttpRequest');
                $response=$controller->store($request);
                $this->assertSame(200,$response->getStatusCode());
                $parts=(new PersonInformation)->split($n->fresh()->information);
                $this->assertSame((string)$manual,$parts['manual']);
                $this->assertContains($receipt,$parts['technical']);
                $this->assertContains($this->block(),$parts['technical']);
            }
            $request=\Illuminate\Http\Request::create('/','GET',['id'=>$n->id,'manual_information'=>1]);
            $presented=app(\Yarm\Yarm\Http\Controllers\NameController::class)->getName($request);
            $this->assertSame('',$presented->information);
            $this->assertStringContainsString('A biography',$presented->person_information_html);
            $request=\Illuminate\Http\Request::create('/','POST',['id'=>$n->id,'name'=>'Test','information_manual_only'=>1,'information'=>'Reference editor note']);
            app(\Yarm\Yarm\Http\Controllers\RefController::class)->updateName($request);
            $parts=(new PersonInformation)->split($n->fresh()->information);
            $this->assertSame('Reference editor note',$parts['manual']);
            $this->assertContains($this->block(),$parts['technical']);
            $this->assertContains($receipt,$parts['technical']);
            foreach([['Legacy reference note',false],[null,false]] as [$manual,$flag]) {
                $request=\Illuminate\Http\Request::create('/','POST',['id'=>$n->id,'name'=>'Test','information_manual_only'=>$flag,'information'=>$manual]);
                app(\Yarm\Yarm\Http\Controllers\RefController::class)->updateName($request);
                $parts=(new PersonInformation)->split($n->fresh()->information);
                $this->assertSame((string)$manual,$parts['manual']);
                $this->assertContains($this->block(),$parts['technical']);
                $this->assertContains($receipt,$parts['technical']);
            }
            $request=\Illuminate\Http\Request::create('/','POST',['name'=>'Test','information'=>'Reused person note']);
            app(\Yarm\Yarm\Http\Controllers\RefController::class)->createNewName($request);
            $parts=(new PersonInformation)->split($n->fresh()->information);
            $this->assertSame('Reused person note',$parts['manual']);
            $this->assertContains($this->block(),$parts['technical']);
            $this->assertContains($receipt,$parts['technical']);

            $restriction=\Mockery::mock(\Yarm\Adminnames\Services\AdminnamesGroupRestrictionService::class);
            $restriction->shouldReceive('canAccessNameId')->andReturnTrue();
            $restriction->shouldReceive('canAccessNameIds')->andReturnTrue();
            $this->app->instance(\Yarm\Adminnames\Services\AdminnamesGroupRestrictionService::class,$restriction);
            $service=app(\Yarm\Adminnames\Services\AdminnamesDataCleaningMutationService::class);
            $service->confirmOne(\Illuminate\Http\Request::create('/','POST',['id'=>$n->id,'information'=>'Reviewed note']));
            $parts=(new PersonInformation)->split($n->fresh()->information);
            $this->assertSame('Reviewed note',$parts['manual']);
            $this->assertContains($this->block(),$parts['technical']);
            $service->confirmData(\Illuminate\Http\Request::create('/','POST',['id'=>[$n->id],'information'=>['Bulk reviewed note']]),fn()=>[]);
            $parts=(new PersonInformation)->split($n->fresh()->information);
            $this->assertSame('Bulk reviewed note',$parts['manual']);
            $this->assertContains($this->block(),$parts['technical']);

            $request=\Illuminate\Http\Request::create('/','POST',['tblDataSet_ModelName'=>'Name','tblDataSet_id'=>$n->id,
                'biography_text'=>'Studied archaeology.','biography_source'=>'Source book, p. 5','biography_accessed_at'=>'2026-11-23']);
            $request->headers->set('X-Requested-With','XMLHttpRequest');
            $controller->store($request);
            $response=$controller->edit('Name&'.$n->id)->getData(true);
            $this->assertSame('Studied archaeology.',$response['biography_text']);
            $this->assertSame('Source book, p. 5',$response['biography_source']);
            $request=\Illuminate\Http\Request::create('/','GET',['id'=>$n->id,'manual_information'=>1]);
            $projected=app(\Yarm\Yarm\Http\Controllers\NameController::class)->getName($request);
            $this->assertSame('Studied archaeology.',$projected->biography_text);
            $request=\Illuminate\Http\Request::create('/','POST',['id'=>$n->id,'name'=>'Test',
                'biography_text'=>'Updated biography.','biography_source'=>'Another source']);
            app(\Yarm\Yarm\Http\Controllers\RefController::class)->updateName($request);
            $this->assertSame('Updated biography.',(new PersonInformation)->split($n->fresh()->information)['biography']['text']);
            $this->assertStringContainsString($this->block(),$n->fresh()->information);
        } finally {
            \Illuminate\Support\Facades\DB::setDefaultConnection($db);
            \Illuminate\Support\Facades\DB::purge('person_view');
        }
    }
}
