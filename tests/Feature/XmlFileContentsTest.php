<?php
namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\FileController;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Services\ExtensionRegistry;

class XmlFileContentsTest extends TestCase
{
    private string $connection;
    private ?string $headerTemplate = null;
    private const XML='<TEI xmlns="http://www.tei-c.org/ns/1.0"><teiHeader><fileDesc><titleStmt><title>Original metadata</title></titleStmt></fileDesc></teiHeader><text><body><p>Original body</p></body></text></TEI>';

    protected function setUp(): void
    {
        parent::setUp(); $this->connection=DB::getDefaultConnection();
        config(['database.connections.xml_contents_test'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>''],
            'yarm.uploads_disk'=>'xml_contents_test','yarm.storage_disk'=>'xml_contents_test','yarm.uploads_root'=>'fixture-uploads']);
        $registry = new ExtensionRegistry;
        $registry->handle('document.xml-header-template', fn () => $this->headerTemplate);
        $this->app->instance(ExtensionRegistry::class, $registry);
        DB::purge('xml_contents_test'); DB::setDefaultConnection('xml_contents_test');
        \Yarm\Yarm\Services\ReferenceDataResolver::clear();
        Schema::create('licenses',function($t){$t->integer('id');$t->string('name');});
        DB::table('licenses')->insert(['id'=>16,'name'=>'All rights reserved']);
        Schema::create('files',function($t){$t->integer('id');$t->integer('ref_id')->default(1);$t->string('name');
            $t->integer('license_id')->default(16);$t->string('comment')->default('');
            $t->string('readable')->nullable();$t->integer('tei')->default(0);$t->timestamps();});
        DB::table('files')->insert([['id'=>1,'name'=>'selected.xml'],['id'=>2,'name'=>'unrelated-teiHeader.xml']]);
        Storage::fake('xml_contents_test');
        Storage::disk('xml_contents_test')->put('fixture-uploads/selected.xml',self::XML);
    }

    protected function tearDown(): void
    {
        \Yarm\Yarm\Services\ReferenceDataResolver::clear();
        DB::disconnect('xml_contents_test'); DB::setDefaultConnection($this->connection); DB::purge('xml_contents_test');
        parent::tearDown();
    }

    private function invokeFileMethod(string $method,mixed ...$arguments): mixed
    {
        return (new \ReflectionMethod(FileController::class,$method))->invoke(null,...$arguments);
    }

    public function test_no_header_provider_preserves_original_file_on_metadata_save(): void
    {
        $this->app->instance(ExtensionRegistry::class, new ExtensionRegistry);
        FileController::updateFileData(new \Illuminate\Http\Request(['f_id'=>[1],'f_licenses'=>[16],'f_comment'=>['No extension']]),0);
        $this->assertSame(1,DB::table('files')->where('id',1)->value('tei'));
        $this->assertSame(self::XML,FileController::uploadsStorage()->get(FileController::getUploadsPath('selected.xml')));
    }

    public function test_generated_header_uses_current_reference_and_selected_file_licence_in_both_formats(): void
    {
        Schema::create('roles', fn($t) => $t->string('name'));
        Schema::table('licenses', fn($t) => $t->string('link')->nullable());
        DB::table('licenses')->insert(['id'=>17,'name'=>'CC BY 4.0','link'=>'http://creativecommons.org/licenses/by/4.0/']);
        $base = sys_get_temp_dir().'/tei-licence-'.bin2hex(random_bytes(5));
        mkdir($base.'/Includes/xsl',0700,true);
        file_put_contents($base.'/Includes/xsl/dforms2mods.xsl', '<?xml version="1.0"?><xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform"><xsl:output method="text"/><xsl:template match="/"><xsl:text>&lt;modsCollection xmlns="http://www.loc.gov/mods/v3"&gt;&lt;mods&gt;&lt;titleInfo&gt;&lt;title&gt;</xsl:text><xsl:value-of select="//title"/><xsl:text>&lt;/title&gt;&lt;/titleInfo&gt;&lt;accessCondition type="use and reproduction"&gt;Stylesheet default&lt;/accessCondition&gt;&lt;/mods&gt;&lt;/modsCollection&gt;</xsl:text></xsl:template></xsl:stylesheet>');
        file_put_contents($base.'/citation.blade.php', '{{ $ref->title }}');
        $template = $base.'/header.xml';
        file_put_contents($template, '<teiHeader><fileDesc><titleStmt><title>###TEITitle###</title><author>###TEIAuthor###</author></titleStmt><publicationStmt><availability><p>###TEILicence###</p></availability></publicationStmt></fileDesc><xenoData>###TEIXenodata###</xenoData></teiHeader>');
        $oldAppPath = $this->app->path();
        $this->app->useAppPath($base);
        view()->addNamespace('tei_licence_fixture',$base);
        app(\Yarm\Yarm\Services\CitationStyleRegistry::class)->register('tei_licence_fixture','tei_licence_fixture::citation');
        config(['yarm.standard_citation_format'=>'tei_licence_fixture']);
        $this->headerTemplate = $template;
        $record = new class extends \Yarm\Yarm\Models\Ref {
            public function prepareDataset(bool $json=false,bool $convNote2HTML=false,bool $websiteOutput=false): array
            {
                return ['title'=>$this->title,'author'=>'Current author','updated_at'=>\Illuminate\Support\Carbon::parse('2026-11-10')];
            }
        };
        $record->forceFill(['title'=>'Current A & B','created_at'=>'2020-01-01']);
        try {
            foreach ([16=>'All rights reserved',17=>'http://creativecommons.org/licenses/by/4.0/'] as $id=>$licence) {
                $file=File::find(1); $file->license_id=$id;
                $data=$this->invokeFileMethod('generateData4NewTEIHeader',$record,$file);
                $header=$this->invokeFileMethod('changeTEIHeader',$data);
                $doc=new \DOMDocument();
                $this->assertTrue($doc->loadXML('<TEI xmlns="http://www.tei-c.org/ns/1.0">'.$header.'</TEI>',LIBXML_NONET));
                $xp=new \DOMXPath($doc);$xp->registerNamespace('t','http://www.tei-c.org/ns/1.0');$xp->registerNamespace('m','http://www.loc.gov/mods/v3');
                $this->assertSame($licence,$xp->evaluate('string(//t:availability/t:p)'));
                $this->assertSame($licence,$xp->evaluate('string(//m:mods/m:accessCondition[@type="use and reproduction"])'));
                $this->assertSame('Current A & B',$xp->evaluate('string(//t:titleStmt/t:title)'));
                $this->assertSame('Current A & B',$xp->evaluate('string(//m:titleInfo/m:title)'));
                $this->assertSame('Current author',$xp->evaluate('string(//t:author)'));
            }
            $this->assertSame(16,File::find(1)->license_id);
            $this->assertSame(self::XML,FileController::uploadsStorage()->get(FileController::getUploadsPath('selected.xml')));
        } finally {
            $this->app->useAppPath($oldAppPath);
            unlink($template);unlink($base.'/citation.blade.php');unlink($base.'/Includes/xsl/dforms2mods.xsl');
            rmdir($base.'/Includes/xsl');rmdir($base.'/Includes');rmdir($base);
        }
    }

    public function test_stored_tei_detection_reads_only_the_selected_file_without_querying_files(): void
    {
        $file=File::find(1); DB::enableQueryLog(); DB::flushQueryLog();
        $this->assertTrue($this->invokeFileMethod('checkIfTEI',$file));
        $this->assertSame([],DB::getQueryLog());
    }

    public function test_editing_existing_xml_refreshes_tei_flag_without_replacing_its_contents(): void
    {
        $request=new \Illuminate\Http\Request(['f_id'=>[1],'f_licenses'=>[16],'f_comment'=>['Updated comment']]);
        FileController::updateFileData($request,0);
        $this->assertSame(1,DB::table('files')->where('id',1)->value('tei'));
        $this->assertSame('Updated comment',DB::table('files')->where('id',1)->value('comment'));
        $this->assertSame(0,DB::table('files')->where('id',2)->value('tei'));
        $this->assertSame(self::XML,FileController::uploadsStorage()->get(FileController::getUploadsPath('selected.xml')));
    }

    public function test_editing_generic_xml_clears_stale_tei_flag_but_missing_file_keeps_unknown_state(): void
    {
        $disk=FileController::uploadsStorage(); $path=FileController::getUploadsPath('selected.xml');
        $disk->put($path,'<other>Generic XML</other>');
        DB::table('files')->where('id',1)->update(['tei'=>1]);
        $request=new \Illuminate\Http\Request(['f_id'=>[1],'f_licenses'=>[16],'f_comment'=>['']]);
        FileController::updateFileData($request,0);
        $this->assertSame(0,DB::table('files')->where('id',1)->value('tei'));
        $this->assertSame('<other>Generic XML</other>',$disk->get($path));
        DB::table('files')->where('id',1)->update(['tei'=>1]); $disk->delete($path);
        FileController::updateFileData($request,0);
        $this->assertSame(1,DB::table('files')->where('id',1)->value('tei'));
    }

    public function test_enabled_tei_refreshes_only_header_on_existing_file_metadata_save(): void
    {
        $template=tempnam(sys_get_temp_dir(),'yarm-tei-');
        try {
            file_put_contents($template,'<teiHeader><fileDesc><titleStmt><title>Current reference title</title></titleStmt></fileDesc></teiHeader>');
            $this->headerTemplate = $template;
            $xml=str_replace('<text><body>','<text type="article"><front><p>Keep front</p></front><body xml:id="body1">',self::XML);
            $xml=str_replace('</body></text>','</body><back><p>Keep back</p></back></text>',$xml);
            $disk=FileController::uploadsStorage(); $path=FileController::getUploadsPath('selected.xml'); $disk->put($path,$xml);
            $before=new \DOMDocument(); $before->loadXML($xml,LIBXML_NONET);
            FileController::updateFileData(new \Illuminate\Http\Request(['f_id'=>[1],'f_licenses'=>[16],'f_comment'=>['Updated']]),0);
            $updated=$disk->get($path); $after=new \DOMDocument();
            $this->assertTrue($after->loadXML($updated,LIBXML_NONET));
            $this->assertStringContainsString('Current reference title',$updated);
            $this->assertStringNotContainsString('Original metadata',$updated);
            $this->assertSame($before->getElementsByTagName('text')->item(0)->C14N(),$after->getElementsByTagName('text')->item(0)->C14N());
            $this->assertSame(1,DB::table('files')->where('id',1)->value('tei'));
        } finally { unlink($template); }
    }

    public function test_missing_empty_or_disabled_template_preserves_original_header_and_bytes(): void
    {
        $template=tempnam(sys_get_temp_dir(),'yarm-tei-');
        try {
            foreach([[true,$template.'.missing'],[true,$template],[false,$template]] as [$enabled,$path]) {
                if(!$enabled) { file_put_contents($template,'<teiHeader><fileDesc><titleStmt><title>Disabled</title></titleStmt></fileDesc></teiHeader>'); }
                $this->headerTemplate = $enabled ? $path : null;
                FileController::updateFileData(new \Illuminate\Http\Request(['f_id'=>[1],'f_licenses'=>[16],'f_comment'=>['']]),0);
                $this->assertSame(self::XML,FileController::uploadsStorage()->get(FileController::getUploadsPath('selected.xml')));
            }
            $this->assertTrue($this->invokeFileMethod('addNewTeiHeader','xml',File::find(1),'selected.xml',1));
            $this->assertSame(self::XML,FileController::uploadsStorage()->get(FileController::getUploadsPath('selected.xml')));
        } finally { unlink($template); }
    }

    public function test_template_values_are_xml_escaped_and_invalid_headers_are_rejected(): void
    {
        $template=tempnam(sys_get_temp_dir(),'yarm-tei-');
        try {
            file_put_contents($template,'<teiHeader><fileDesc><titleStmt><title>###TEITitle###</title></titleStmt></fileDesc><xenoData>###TEIXenodata###</xenoData></teiHeader>');
            $this->headerTemplate = $template;
            $header=$this->invokeFileMethod('changeTEIHeader',[[['Name'=>'TEITitle','Value'=>'A & B <title>'],
                ['Name'=>'TEIXenodata','Value'=>'<mods xmlns="http://www.loc.gov/mods/v3"><titleInfo><title>Current</title></titleInfo></mods>']]]);
            $updated=$this->invokeFileMethod('putNewTeiHeaderinFile',self::XML,$header,false);
            $doc=new \DOMDocument(); $this->assertTrue($doc->loadXML($updated,LIBXML_NONET));
            $this->assertSame('A & B <title>',$doc->getElementsByTagName('title')->item(0)->textContent);
            $this->assertSame(1,$doc->getElementsByTagNameNS('http://www.loc.gov/mods/v3','mods')->length);
            $this->expectException(\RuntimeException::class);
            $this->invokeFileMethod('putNewTeiHeaderinFile',self::XML,'<notAHeader/>',false);
        } finally { unlink($template); }
    }

    public function test_non_tei_file_does_not_match_text_in_unrelated_database_rows(): void
    {
        Storage::disk('xml_contents_test')->put('fixture-uploads/selected.xml','<other>Not TEI</other>');
        $file=File::find(1); DB::enableQueryLog(); DB::flushQueryLog();
        $this->assertFalse($this->invokeFileMethod('checkIfTEI',$file));
        $this->assertSame([],DB::getQueryLog());
    }

    public function test_header_replacement_uses_uploaded_or_selected_stored_bytes_and_preserves_body(): void
    {
        $file=File::find(1); $upload=UploadedFile::fake()->createWithContent('original.xml',self::XML);
        $header='<teiHeader><fileDesc><titleStmt><title>New metadata</title></titleStmt></fileDesc></teiHeader>';
        $this->assertTrue($this->invokeFileMethod('checkIfTEI',$upload));
        DB::enableQueryLog(); DB::flushQueryLog();
        $stored=$this->invokeFileMethod('putNewTeiHeaderinFile',$file,$header,true);
        $uploaded=$this->invokeFileMethod('putNewTeiHeaderinFile',$upload,$header,true);
        $zipped=$this->invokeFileMethod('putNewTeiHeaderinFile',self::XML,$header,false);
        $this->assertSame($uploaded,$stored); $this->assertSame($zipped,$stored);
        $this->assertStringContainsString('Original body',$stored);
        $this->assertStringContainsString('New metadata',$stored);
        $this->assertStringNotContainsString('Original metadata',$stored);
        $doc=new \DOMDocument(); $this->assertTrue($doc->loadXML($stored,LIBXML_NONET));
        $this->assertSame([],DB::getQueryLog());
        $this->assertSame(self::XML,Storage::disk('xml_contents_test')->get('fixture-uploads/selected.xml'));
    }

    public function test_missing_header_template_preserves_xml_and_zip_bytes(): void
    {
        $originalAppPath=$this->app->path();
        $this->app->useAppPath(storage_path('framework/testing/missing-tei-template'));
        try {
            $file=File::find(1);
            $this->assertTrue($this->invokeFileMethod('addNewTeiHeader','xml',$file,'selected.xml',1));
            $this->assertSame(self::XML,FileController::uploadsStorage()->get(FileController::getUploadsPath('selected.xml')));
            $path=FileController::getUploadsStoragePath('selected.zip');
            $zip=new \ZipArchive();
            $this->assertTrue($zip->open($path,\ZipArchive::CREATE));
            $zip->addFromString('tei.xml',self::XML);
            $zip->addFromString('other.txt','Keep this member');
            $zip->close();
            $before=file_get_contents($path);
            $this->assertTrue($this->invokeFileMethod('addNewTeiHeader','zip',$file,'selected.zip',1));
            $this->assertSame($before,file_get_contents($path));
        } finally {
            $this->app->useAppPath($originalAppPath);
        }
    }
}
