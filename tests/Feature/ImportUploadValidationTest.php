<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Yarm\Yarm\Services\ImportSourceReader;
use Yarm\Yarm\Services\ImportWorkflowService;

class ImportUploadValidationTest extends TestCase
{
    public function test_failed_php_uploads_are_rejected_with_actionable_messages(): void
    {
        foreach ([UPLOAD_ERR_INI_SIZE=>'upload_max_filesize',UPLOAD_ERR_FORM_SIZE=>'form',
            UPLOAD_ERR_PARTIAL=>'partially',UPLOAD_ERR_NO_TMP_DIR=>'temporary',
            UPLOAD_ERR_CANT_WRITE=>'disk space',UPLOAD_ERR_EXTENSION=>'extension'] as $code=>$message) {
            $request=Request::create('/','POST',[],[],['file'=>new UploadedFile('', 'anl.xml',null,$code,true)]);
            try {app(ImportSourceReader::class)->read($request);$this->fail('Invalid upload accepted');}
            catch (ValidationException $error) {
                $this->assertSame(422,$error->status);
                $this->assertStringContainsString($message,$error->errors()['file'][0]);
            }
        }
    }

    public function test_valid_upload_pasted_input_and_absent_input_remain_supported(): void
    {
        $reader=app(ImportSourceReader::class);
        $xml='<collection xmlns="http://www.loc.gov/MARC21/slim"/>';
        $request=Request::create('/','POST',[],[],['file'=>UploadedFile::fake()->createWithContent('anl.xml',$xml)]);
        $this->assertSame($xml,$reader->read($request));
        $this->assertSame($xml,$reader->read(Request::create('/','POST',['records'=>$xml])));
        $this->assertNull($reader->read(Request::create('/','POST')));
    }

    public function test_sync_workflow_rejects_failed_upload_before_conversion_or_persistence(): void
    {
        $request=Request::create('/','POST',['records'=>'pasted fallback must not hide upload failure'],[],
            ['file'=>new UploadedFile('','anl.xml',null,UPLOAD_ERR_INI_SIZE,true)]);
        $never=fn()=>throw new \LogicException('Import proceeded with failed upload');
        $this->expectException(ValidationException::class);
        app(ImportWorkflowService::class)->process($request,$never,$never,$never,$never);
    }

    public function test_background_reader_rejects_failed_upload_before_run_creation(): void
    {
        $controller=app(\Yarm\Yarm\Http\Controllers\ImportController::class);
        $method=new \ReflectionMethod($controller,'sourceTextFromRequest');
        $request=Request::create('/','POST',[],[],['file'=>new UploadedFile('','anl.xml',null,UPLOAD_ERR_PARTIAL,true)]);
        $this->expectException(ValidationException::class);
        $method->invoke($controller,$request);
    }

    public function test_invalid_file_array_returns_validation_instead_of_a_method_error(): void
    {
        $request=Request::create('/','POST',[],[],['file'=>[UploadedFile::fake()->createWithContent('one.xml','text')]]);
        $this->expectException(ValidationException::class);
        app(ImportSourceReader::class)->read($request);
    }

    public function test_missing_temporary_file_is_reported_as_validation_error(): void
    {
        $path=tempnam(sys_get_temp_dir(),'yarm-import-upload-');
        $file=new UploadedFile($path,'anl.xml',null,UPLOAD_ERR_OK,true);
        unlink($path);
        $request=Request::create('/','POST',[],[],['file'=>$file]);
        $this->expectException(ValidationException::class);
        app(ImportSourceReader::class)->read($request);
    }

    public function test_web_upload_failure_redirects_with_visible_field_error(): void
    {
        \Illuminate\Support\Facades\Route::middleware('web')->post('/_test/import-upload',function(Request $request) {
            app(ImportSourceReader::class)->read($request);
            return response('unexpected');
        });
        $this->from('/import')->post('/_test/import-upload',[
            'file'=>new UploadedFile('','anl.xml',null,UPLOAD_ERR_INI_SIZE,true),
        ])->assertRedirect('/import')->assertSessionHasErrors('file');
    }

    public function test_json_upload_failure_returns_422_instead_of_500(): void
    {
        \Illuminate\Support\Facades\Route::post('/_test/import-upload-json',function(Request $request) {
            app(ImportSourceReader::class)->read($request);
            return response('unexpected');
        });
        $this->post('/_test/import-upload-json',[
            'file'=>new UploadedFile('','anl.xml',null,UPLOAD_ERR_INI_SIZE,true),
        ],['Accept'=>'application/json'])->assertStatus(422)->assertJsonValidationErrors('file');
    }
}
