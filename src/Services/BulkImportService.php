<?php
namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Yarm\Yarm\Jobs\ProcessBulkImportJob;
use Yarm\Yarm\Models\BulkImportRun;

class BulkImportService
{
    public const BATCH_SIZE = 10;
    public const MAX_CONTEXT = 25;

    public function policy(string $source): string
    {
        $code=[];
        foreach ([self::class,BulkMarcReader::class,BulkImportAdapter::class,ImportConversionService::class,
            ImportPersistenceService::class,ImportRefPreparationService::class,ImportEditorialReview::class,
            \Yarm\Yarm\Http\Controllers\ImportController::class,
            'Yarm\\CatalogImport\\Services\\CatalogMarcNormalizer',
            'Yarm\\CatalogImport\\Services\\CatalogMarcSetVolumes'] as $class) {
            if (class_exists($class)) $code[$class]=hash_file('sha256',(new \ReflectionClass($class))->getFileName());
        }
        return hash('sha256', json_encode([app(ImportProfileService::class)->profileForSource($source), config('yarm-import-reviews', []),$code], JSON_THROW_ON_ERROR));
    }

    public function available(): bool
    {
        return config('yarm.background_imports',false) && config('queue.default') !== 'sync'
            && \Illuminate\Support\Facades\Schema::hasTable('yarm_bulk_import_runs');
    }

    /** Stream a server file to private local storage; queue contains only an ID. */
    public function create(string $path, string $source, int $userId): BulkImportRun
    {
        if (!$this->available()) throw new \RuntimeException('Bulk import requires its migration and a background queue.');
        $profile = app(ImportProfileService::class)->profileForSource($source);
        if (($profile['key'] ?? 'general') === 'general' || app(ImportProfileService::class)->importDisabledReason($source) !== null) {
            throw new \InvalidArgumentException('Choose an enabled registered import profile, such as ANL or DNB.');
        }
        $relative = 'yarm/bulk-imports/'.Str::uuid().'/source.xml';
        $stream = fopen($path,'rb');
        if (!$stream) throw new \RuntimeException('Import file is unreadable.');
        try {
            if (!Storage::disk('local')->put($relative,$stream)) throw new \RuntimeException('Cannot store import source.');
        } finally { fclose($stream); }
        $run = BulkImportRun::create(['source'=>$profile['key'],'user_id'=>$userId,'source_path'=>$relative,
            'policy_sha256'=>$this->policy($profile['key']), 'actions'=>[['action'=>'created','at'=>now()->toIso8601String()]]]);
        ProcessBulkImportJob::dispatch($run->id);
        return $run;
    }

    public function authorize(BulkImportRun $run): void
    {
        abort_unless(Auth::check() && ((int) $run->user_id === (int) Auth::id() || Auth::user()->can('admin')),403);
    }

    public function counts(int $id): array
    {
        return DB::table('yarm_bulk_import_items')->where('run_id',$id)->selectRaw('status, COUNT(*) AS amount')->groupBy('status')->pluck('amount','status')->map(fn ($n)=>(int) $n)->all();
    }

    /** A run lease protects against duplicate delivery; receipts protect commits. */
    public function work(int $id): void
    {
        $token = (string) Str::uuid();
        $claimed = BulkImportRun::whereKey($id)->whereIn('status',['queued','staging','running'])
            ->where(fn ($q)=>$q->whereNull('lease_until')->orWhere('lease_until','<',now()))
            ->update(['lease_token'=>$token,'lease_until'=>now()->addMinutes(20)]);
        if (!$claimed) return;
        $run = BulkImportRun::findOrFail($id);
        try {
            Auth::loginUsingId($run->user_id);
            if (!Auth::user() || !in_array(Auth::user()->enabled,[true,1,'1','true'],true) || !Gate::allows('import-ref')) throw new \RuntimeException('Import owner no longer has import permission.');
            if ($run->policy_sha256 !== $this->policy($run->source)) throw new \RuntimeException('Import policy changed. Review it, then use Retry failed / continue with current policy.');
            if ($run->staged_at === null) $this->stage($run);
            else $this->process($run);
        } catch (\Throwable $error) {
            BulkImportRun::whereKey($id)->where('lease_token',$token)->where('status','!=','paused')->update(['status'=>'interrupted','error'=>mb_substr($error->getMessage(),0,4000)]);
        } finally {
            BulkImportRun::whereKey($id)->where('lease_token',$token)->update(['lease_token'=>null,'lease_until'=>null]);
            Auth::logout();
        }
        if (BulkImportRun::whereKey($id)->whereIn('status',['queued','running'])->exists()) ProcessBulkImportJob::dispatch($id);
    }

    public function stage(BulkImportRun $run): void
    {
        $path = Storage::disk('local')->path($run->source_path);
        $sha = hash_file('sha256',$path);
        if ($run->source_sha256 !== null && $run->source_sha256 !== $sha) throw new \RuntimeException('Stored source changed; import stopped.');
        BulkImportRun::whereKey($run->id)->where('status','!=','paused')->update(['status'=>'staging','source_sha256'=>$sha]);
        $rows=[]; $links=[]; $bytes=0; $total=0;
        $flush = function () use ($run,&$rows,&$links,&$bytes,&$total): bool {
            if (BulkImportRun::findOrFail($run->id)->status === 'paused') return false;
            DB::transaction(function () use ($run,&$rows,&$links,&$total) {
                DB::table('yarm_bulk_import_items')->insertOrIgnore($rows);
                if ($links) DB::table('yarm_bulk_import_links')->insertOrIgnore($links);
                BulkImportRun::whereKey($run->id)->update(['total'=>$total]);
            });
            $rows=[]; $links=[]; $bytes=0;
            return true;
        };
        foreach (app(BulkMarcReader::class)->records($path) as $record) {
            $total=$record['position']; $bytes+=strlen($record['xml']);
            $rows[]=['run_id'=>$run->id,'position'=>$total,'source_id'=>$record['source_id'],'xml'=>$record['xml'],
                'sha256'=>$record['sha256'],'status'=>'pending','attempts'=>0,'created_at'=>now(),'updated_at'=>now()];
            foreach (['alias'=>$record['aliases'],'host'=>$record['hosts']] as $kind=>$values) foreach ($values as $value) {
                $links[]=['run_id'=>$run->id,'position'=>$total,'kind'=>$kind,'hash'=>hash('sha256',$value)];
            }
            if ((count($rows)>=100 || $bytes>=4194304) && !$flush()) return;
        }
        if ($rows && !$flush()) return;
        if (DB::table('yarm_bulk_import_items')->where('run_id',$run->id)->count() !== $total) throw new \RuntimeException('Duplicate 001 source IDs detected; no records imported.');
        BulkImportRun::whereKey($run->id)->where('status','!=','paused')->update(['total'=>$total,'staged_at'=>now(),'status'=>'running','error'=>null]);
    }

    /** Include indexed related records before ANL set/volume normalization. */
    public function context(BulkImportRun $run, object $item): string
    {
        $positions=[$item->position];
        if (data_get(app(ImportProfileService::class)->profileForSource($run->source),'marc_normalization.skip_redundant_sets',false)) {
            foreach (['host'=>'alias','alias'=>'host'] as $own=>$other) {
                $hashes=DB::table('yarm_bulk_import_links')->where('run_id',$run->id)->where('position',$item->position)->where('kind',$own)->select('hash');
                $related=DB::table('yarm_bulk_import_links')->where('run_id',$run->id)->where('kind',$other)->whereIn('hash',$hashes)
                    ->distinct()->limit(self::MAX_CONTEXT+1)->pluck('position')->all();
                $positions=array_unique(array_merge($positions,$related));
            }
        }
        if (count($positions)>self::MAX_CONTEXT) throw new \RuntimeException('Related-record context exceeds the bulk limit; review this set separately.');
        $doc=new \DOMDocument('1.0','UTF-8'); $root=$doc->createElementNS('http://www.loc.gov/MARC21/slim','collection'); $doc->appendChild($root);
        foreach (DB::table('yarm_bulk_import_items')->where('run_id',$run->id)->whereIn('position',$positions)->orderBy('position')->get(['xml','sha256']) as $row) {
            if (hash('sha256',$row->xml)!==$row->sha256) throw new \RuntimeException('Staged record integrity check failed.');
            $part=new \DOMDocument; $part->loadXML($row->xml,LIBXML_NONET); $root->appendChild($doc->importNode($part->documentElement,true));
        }
        return $doc->saveXML();
    }

    public function process(BulkImportRun $run): void
    {
        $positions=DB::table('yarm_bulk_import_items')->where('run_id',$run->id)->where('status','pending')->orderBy('position')->limit(self::BATCH_SIZE)->pluck('position');
        foreach ($positions as $position) {
            if (BulkImportRun::findOrFail($run->id)->status==='paused') return;
            try {
                DB::transaction(function () use ($run,$position) {
                    $item=DB::table('yarm_bulk_import_items')->where('run_id',$run->id)->where('position',$position)->lockForUpdate()->first();
                    if ($item->status!=='pending') return;
                    $result=app(BulkImportAdapter::class)->import($this->context($run,$item),$run->source,$item->source_id);
                    if (!in_array($result['status']??null,['imported','updated','existing','skipped','failed'],true)) throw new \RuntimeException('Invalid bulk record outcome.');
                    if ($result['status']==='failed') throw new \RuntimeException($result['message']??'Record import failed.');
                    DB::table('yarm_bulk_import_items')->where('id',$item->id)->update(['status'=>$result['status'],
                        'ref_id'=>$result['ref_id']??null,'message'=>mb_substr(strip_tags($result['message']??''),0,4000),
                        'attempts'=>$item->attempts+1,'updated_at'=>now()]);
                });
            } catch (\Throwable $error) {
                // If an after-commit callback threw, the committed receipt wins.
                $marked=DB::table('yarm_bulk_import_items')->where('run_id',$run->id)->where('position',$position)->where('status','pending')
                    ->update(['status'=>'failed','message'=>mb_substr($error->getMessage(),0,4000),'attempts'=>DB::raw('attempts + 1'),'updated_at'=>now()]);
                if (!$marked) DB::table('yarm_bulk_import_items')->where('run_id',$run->id)->where('position',$position)
                    ->whereIn('status',['imported','updated','existing','skipped'])
                    ->update(['message'=>mb_substr('Receipt committed; post-commit task requires review: '.$error->getMessage(),0,4000),'updated_at'=>now()]);
            }
        }
        if (!DB::table('yarm_bulk_import_items')->where('run_id',$run->id)->where('status','pending')->exists()) {
            $failed=DB::table('yarm_bulk_import_items')->where('run_id',$run->id)->where('status','failed')->exists();
            BulkImportRun::whereKey($run->id)->where('status','!=','paused')->update(['status'=>$failed?'completed_with_failures':'completed','error'=>null]);
        }
    }

    public function control(BulkImportRun $run, string $action): void
    {
        DB::transaction(function () use ($run,$action) {
            $run=BulkImportRun::whereKey($run->id)->lockForUpdate()->firstOrFail();
            if (!in_array($action,['pause','resume','retry'],true)) throw new \InvalidArgumentException('Unknown bulk control.');
            if ($action!=='pause' && $run->lease_until?->isFuture()) throw new \RuntimeException('Worker is finishing a record. Wait for its lease to clear.');
            $actions=$run->actions??[];
            $actions[]=['action'=>$action,'at'=>now()->toIso8601String(),'user_id'=>Auth::id(),'previous_policy'=>$run->policy_sha256];
            if ($action==='retry') {
                DB::table('yarm_bulk_import_items')->where('run_id',$run->id)->where('status','failed')->update(['status'=>'pending','updated_at'=>now()]);
                $run->policy_sha256=$this->policy($run->source);
            }
            $run->status=$action==='pause'?'paused':($run->staged_at?'running':'queued');
            $run->error=null; $run->actions=$actions; $run->save();
        });
        if ($action!=='pause') ProcessBulkImportJob::dispatch($run->id);
    }
}
