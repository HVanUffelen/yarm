<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\DB;
use Yarm\Yarm\Models\Name;

class GndPersonRetryService
{
    public function __construct(private LockedJsonState $state) {}
    private function path(): string {return config('yarm-gnd.backlog',storage_path('app/yarm/gnd/person-retries.json'));}
    private function scope(): string {return hash('sha256',json_encode([DB::connection()->getConfig('driver'),DB::connection()->getConfig('host'),DB::connection()->getDatabaseName()]));}
    private function fingerprint(Name $name): string {$a=$name->getAttributes();unset($a['updated_at'],$a['created_at']);ksort($a);return hash('sha256',json_encode($a,JSON_THROW_ON_ERROR));}

    public function defer(Name $name,int $retryAt,bool $refresh=false): void
    {
        if (app()->bound(PersonAuthorityRetryBackend::class)) {
            app(PersonAuthorityRetryBackend::class)->defer('gnd',$name,$retryAt,['refresh'=>$refresh]);return;
        }
        $id=$name->id;
        $persist=function() use ($id,$retryAt,$refresh) {
            $current=Name::find($id);if (!$current) return;
            $this->state->update($this->path(),function (&$s) use ($current,$retryAt,$refresh) {
                $key=$this->scope().':'.$current->id;$old=$s['names'][$key]??[];$hash=$this->fingerprint($current);
                $same=($old['status']??'')==='pending'&&($old['fingerprint']??'')===$hash;
                $s['names'][$key]=['name_id'=>$current->id,'scope'=>$this->scope(),'gnd_id'=>(string)$current->GND_id,
                    'fingerprint'=>$hash,'status'=>'pending','next_at'=>max($retryAt,$same?($old['next_at']??0):0),
                    'refresh'=>$refresh||($same&&($old['refresh']??false)),
                    'token'=>$same?($old['token']??null):null,'lease_until'=>$same?($old['lease_until']??0):0];
            });
        };
        if (DB::transactionLevel()>0) DB::afterCommit($persist);else $persist();
    }

    public function status(): array
    {
        if (app()->bound(PersonAuthorityRetryBackend::class)) return app(PersonAuthorityRetryBackend::class)->status('gnd');
        return $this->state->update($this->path(),function (&$s) {
            $counts=[];foreach ($s['names']??[] as $row) $counts[$row['status']]=($counts[$row['status']]??0)+1;
            return $counts;
        });
    }

    public function retry(int $limit=25): array
    {
        if (app()->bound(PersonAuthorityRetryBackend::class)) return app(PersonAuthorityRetryBackend::class)->retry('gnd',$limit);
        if ($limit<1||$limit>100) throw new \InvalidArgumentException('Use a limit from 1 to 100.');
        if (!config('yarm-gnd.enabled',false)) return ['disabled'=>true,'processed'=>0];
        $tasks=$this->state->update($this->path(),function (&$s) use ($limit) {
            $out=[];
            foreach ($s['names']??[] as $id=>$row) {
                if (count($out)>=$limit) break;
                if (($row['scope']??'')!==$this->scope()||$row['status']!=='pending'||$row['next_at']>time()||($row['lease_until']??0)>time()) continue;
                $row['token']=bin2hex(random_bytes(12));$row['lease_until']=time()+120;
                $s['names'][$id]=$row;$out[$id]=$row;
            }
            return $out;
        });
        foreach ($tasks as $id=>$task) {
            $next=time()+60;$status='pending';
            try {
                $name=Name::find($task['name_id']);
                if (!$name||$this->fingerprint($name)!==$task['fingerprint']) $status='stale';
                else {
                    $result=app(GndPersonEnrichment::class)->enrich($name,false,$task['refresh']);
                    $status=match($result['status']) {
                        'updated','unchanged'=>'completed',
                        'unavailable','deferred'=>'pending',
                        default=>'unresolved',
                    };
                    $next=max(time()+30,(int)($result['retry_at']??$next));
                }
            } catch (\Throwable) { /* Retain a recoverable pending task. */ }
            $this->state->update($this->path(),function (&$s) use ($id,$task,$status,$next) {
                if (($s['names'][$id]['token']??null)!==$task['token']) return;
                $s['names'][$id]['status']=$status;$s['names'][$id]['next_at']=$next;
                $s['names'][$id]['lease_until']=0;$s['names'][$id]['token']=null;
            });
        }
        return ['processed'=>count($tasks),'counts'=>$this->status()];
    }
}
