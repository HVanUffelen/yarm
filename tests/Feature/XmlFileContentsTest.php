<?php
namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\FileController;
use Yarm\Yarm\Models\File;

class XmlFileContentsTest extends TestCase
{
    private string $connection;
    private const XML='<TEI xmlns="http://www.tei-c.org/ns/1.0"><teiHeader><fileDesc><titleStmt><title>Original metadata</title></titleStmt></fileDesc></teiHeader><text><body><p>Original body</p></body></text></TEI>';

    protected function setUp(): void
    {
        parent::setUp(); $this->connection=DB::getDefaultConnection();
        config(['database.connections.xml_contents_test'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>''],
            'yarm.uploads_disk'=>'xml_contents_test','yarm.storage_disk'=>'xml_contents_test','yarm.uploads_root'=>'fixture-uploads']);
        DB::purge('xml_contents_test'); DB::setDefaultConnection('xml_contents_test');
        \Yarm\Yarm\Services\ReferenceDataResolver::clear();
        Schema::create('licenses',function($t){$t->integer('id');$t->string('name');});
        DB::table('licenses')->insert(['id'=>16,'name'=>'All rights reserved']);
        Schema::create('files',function($t){$t->integer('id');$t->integer('ref_id')->default(1);$t->string('name');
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

    public function test_stored_tei_detection_reads_only_the_selected_file_without_querying_files(): void
    {
        $file=File::find(1); DB::enableQueryLog(); DB::flushQueryLog();
        $this->assertTrue($this->invokeFileMethod('checkIfTEI',$file));
        $this->assertSame([],DB::getQueryLog());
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
