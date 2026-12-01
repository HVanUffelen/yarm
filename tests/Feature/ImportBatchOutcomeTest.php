<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\Request;
use Tests\TestCase;
use Yarm\Yarm\Services\ImportPersistenceService;
use Yarm\Yarm\Services\ImportWorkflowService;

class ImportBatchOutcomeTest extends TestCase
{
    private function runBatch(array $outcomes,array &$progress): array
    {
        config(['yarm.maximum_import'=>100,'yarm-import.formats.accepted'=>['RIS'],
            'yarm-import.formats.convert_to_mods'=>['RIS']]);
        $text='';$items=[];
        foreach($outcomes as $index=>$outcome){
            $text.="TY  - BOOK\nTI  - Record ".($index+1)."\nER  -\n";
            $items[]=['title'=>'Record '.($index+1),'marc_record_identifier'=>'M'.($index+1)];
        }
        $request=Request::create('/import','POST',['records'=>$text]);
        $request->setLaravelSession(app('session')->driver());app()->instance('request',$request);
        return app(ImportWorkflowService::class)->process($request,fn($text)=>$text,fn($text)=>$text,fn()=>$items,
            function($rows,$request,$start,$count,$callback)use(&$outcomes){
                return app(ImportPersistenceService::class)->writeDataToDB($rows,$request,$start,$count,
                    function()use(&$outcomes){return array_shift($outcomes);},fn()=>'NoNID',$callback);
            },function($attributes)use(&$progress){$progress[]=$attributes;});
    }

    public function test_mixed_batch_retains_successes_but_does_not_count_failed_writes_as_imported(): void
    {
        foreach(['Error: SQLSTATE private database details',false,null] as $failure){
            $progress=[];$result=$this->runBatch([101,$failure,103],$progress);
            $this->assertFalse($result['success']);$this->assertSame('danger',$result['alert']);
            $this->assertSame(2,$result['imported']);$this->assertSame(1,$result['failed']);
            $this->assertSame(3,$result['processed']);$this->assertSame(0,$result['skipped']);
            $this->assertSame('M2',$result['failed_records'][0]['source_record_id']);
            $this->assertStringContainsString('Record 2',$result['skipped_records']);
            $this->assertStringNotContainsString('SQLSTATE',$result['message']);
            $this->assertStringNotContainsString('private database details',json_encode($result['failed_records']));
            $snapshots=array_values(array_filter($progress,fn($row)=>($row['processed']??0)===3));
            $this->assertSame(2,end($snapshots)['imported']);
            $this->assertSame(1,end($snapshots)['failed']);
        }
    }

    public function test_updated_records_are_not_reported_as_new_imports(): void
    {
        $progress=[];$result=$this->runBatch(['Updated',101],$progress);
        $this->assertTrue($result['success']);$this->assertSame(1,$result['imported']);
        $this->assertSame(1,$result['updated']);$this->assertSame(0,$result['failed']);
        $this->assertStringContainsString('1 Dataset imported',$result['message']);
    }

    public function test_all_failed_records_return_actual_failure_counts_and_retry_source(): void
    {
        $progress=[];$result=$this->runBatch(['Error: save failed',false],$progress);
        $this->assertFalse($result['success']);$this->assertSame(0,$result['imported']);
        $this->assertSame(2,$result['failed']);$this->assertCount(2,$result['failed_records']);
        $this->assertStringContainsString('Record 1',$result['skipped_records']);
        $this->assertStringContainsString('Record 2',$result['skipped_records']);
    }

    public function test_skipping_last_record_preserves_success_and_never_reports_negative_ref_id(): void
    {
        app(\Yarm\Yarm\Services\ExtensionRegistry::class)->filter('import.record-skip',
            fn ($skip, $row) => $skip || $row['title'] === 'Record 2');
        $progress = [];
        $result = $this->runBatch([101, 102], $progress);
        $this->assertTrue($result['success']);
        $this->assertSame(1, $result['imported']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame(0, $result['failed']);
        $this->assertSame('', $result['ref_id']);
        $this->assertStringContainsString('Record 2', $result['skipped_records']);
        $skippedProgress = array_values(array_filter($progress, fn ($row) => ($row['processed'] ?? null) === 2 && array_key_exists('last_ref_id', $row)));
        $this->assertNotEmpty($skippedProgress);
        $this->assertNull($skippedProgress[0]['last_ref_id']);
    }

    public function test_all_profile_skips_are_not_reported_as_failed_imports(): void
    {
        app(\Yarm\Yarm\Services\ExtensionRegistry::class)->filter('import.record-skip', fn () => true);
        $progress = [];
        $result = $this->runBatch([101], $progress);
        $this->assertTrue($result['success']);
        $this->assertSame(0, $result['imported']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame(0, $result['failed']);
    }
}
