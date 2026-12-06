<?php

namespace Yarm\Yarm\Services;

/** Nonblocking shared reservations and provider/backoff state. Never resets VIAF. */
class GndRequestThrottle
{
    public function __construct(private LockedJsonState $state) {}
    protected function now(): int { return time(); }
    private function path(): string {return (string) config('yarm-gnd.ledger', storage_path('app/yarm/gnd/requests.json'));}
    private function updateState(callable $operation): mixed
    {
        $contract=\Yarm\Yarm\Contracts\RequestBudgetStateStore::class;
        return app()->bound($contract)?app($contract)->update('gnd',$operation):$this->state->update($this->path(),$operation);
    }

    public function reserve(string $id): ?int
    {
        try {
            return $this->updateState(function (&$s) use ($id) {
                $now=$this->now();$s['attempts']=array_values(array_filter($s['attempts']??[],fn($t)=>$t>$now-60));
                foreach ($s['records']??[] as $key=>$row) if (($row['updated_at']??0)<$now-86400) unset($s['records'][$key]);
                $until=max($s['pause_until']??0,$s['records'][$id]['retry_at']??0,$s['records'][$id]['lease_until']??0);
                $limit=max(1,min(6000,(int)config('yarm-gnd.requests_per_minute',60)));
                if (count($s['attempts'])>=$limit) $until=max($until,min($s['attempts'])+60);
                if ($until>$now) return $until;
                $s['attempts'][]=$now;
                $s['records'][$id]['lease_until']=$now+30;
                $s['records'][$id]['updated_at']=$now;
                return null;
            });
        } catch (\Throwable) {return $this->now()+60;}
    }

    public function observe(string $id,int $status,array $headers=[]): ?int
    {
        try {
            return $this->updateState(function (&$s) use ($id,$status,$headers) {
                $now=$this->now();
                if (($status>=200 && $status<400)||in_array($status,[404,410],true)) {unset($s['records'][$id]);return null;}
                $count=min(8,($s['records'][$id]['failures']??0)+1);
                $until=$now+min(3600,30*(2**($count-1)));
                $retry=$headers['retry-after']??null;
                if (is_string($retry) && ctype_digit(trim($retry))) $until=max($until,$now+(int)trim($retry));
                elseif (is_string($retry) && ($date=strtotime($retry))!==false) $until=max($until,$date);
                if ($status===403) $until=max($until,$now+3600);
                if (in_array($status,[403,429,503],true)) $s['pause_until']=max($s['pause_until']??0,$until);
                $s['records'][$id]=['failures'=>$count,'retry_at'=>$until,'updated_at'=>$now];
                return $until;
            });
        } catch (\Throwable) {return $this->now()+60;}
    }
}
