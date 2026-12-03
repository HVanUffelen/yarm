<?php
namespace Yarm\Yarm\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Yarm\Yarm\Models\Name;

class ViafNameRetryService
{
    public function __construct(private LockedJsonState $store, private ViafRequestBudget $budget) {}
    private function path(): string { return config('yarm-viaf.backlog'); }
    private function now(): int { return CarbonImmutable::now('UTC')->timestamp; }
    private function hash(array $row): string { ksort($row); return hash('sha256', json_encode($row, JSON_THROW_ON_ERROR)); }

    public function defer(Name $name, bool $fallback, ViafDeferred $reason, bool $refresh = false): void
    {
        if (app()->bound(PersonAuthorityRetryBackend::class)) {
            app(PersonAuthorityRetryBackend::class)->defer('viaf',$name,$reason->retryAt,['fallback'=>$fallback,'refresh'=>$refresh]);return;
        }
        if (DB::connection()->transactionLevel() > 0) {
            $snapshot = clone $name;
            DB::afterCommit(function () use ($snapshot, $fallback, $reason, $refresh): void {
                try {
                    $this->persist($snapshot, $fallback, $reason, $refresh);
                } catch (\Throwable $error) {
                    // The record is already committed. An optional provider retry
                    // must not prevent import notes or LOD finalization afterward.
                    \Illuminate\Support\Facades\Log::warning('VIAF retry task could not be saved after database commit.', [
                        'name_id'=>(int) $snapshot->id, 'error'=>$error->getMessage(),
                    ]);
                }
            });
            return;
        }
        $this->persist($name, $fallback, $reason, $refresh);
    }

    private function persist(Name $name, bool $fallback, ViafDeferred $reason, bool $refresh): void
    {
        $this->store->update($this->path(), function (&$state) use ($name, $fallback, $reason, $refresh) {
            $id = (string) $name->id;
            $old = $state['names'][$id] ?? [];
            $before = $name->getAttributes();
            $same = ($old['status'] ?? '') === 'pending' && ($old['before'] ?? null) === $before;
            // Repeated occurrences of a shared contributor create only one pending task.
            $state['names'][$id] = ['name_id'=>$name->id, 'status'=>'pending', 'fallback'=>$fallback || ($same && ($old['fallback'] ?? false)),
                'refresh'=>$refresh || ($same && ($old['refresh'] ?? false)),
                'before'=>$before, 'next_at'=>max($reason->retryAt, $same ? (int)$old['next_at'] : 0),
                'reason'=>$reason->getMessage(), 'failures'=>$same ? $old['failures'] : 0,
                'deferred_at'=>$same ? $old['deferred_at'] : gmdate('c', $this->now()),
                'task_key'=>$same ? $old['task_key'] : bin2hex(random_bytes(12))];
        });
    }

    public function status(): array
    {
        if (app()->bound(PersonAuthorityRetryBackend::class)) return ['backend'=>'sql','counts'=>app(PersonAuthorityRetryBackend::class)->status('viaf')];
        return $this->store->update($this->path(), function (&$state) {
            $counts = [];
            foreach ($state['names'] ?? [] as $task) $counts[$task['status']] = ($counts[$task['status']] ?? 0)+1;
            return ['backlog'=>$this->path(), 'counts'=>$counts];
        });
    }

    public function retry(int $limit): array
    {
        if (app()->bound(PersonAuthorityRetryBackend::class)) return app(PersonAuthorityRetryBackend::class)->retry('viaf',$limit);
        return $this->budget->forBackground(fn() => $this->retryBackground($limit));
    }

    private function retryBackground(int $limit): array
    {
        if (!config('yarm-viaf.lookups_enabled', true)) return ['disabled'=>true];
        $this->status(); // Ensure the directory exists; validate persisted state.
        $lock = fopen($this->path().'.runner.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) return ['busy'=>true];
        try {
            $this->budget->clearDeferral();
            $quota = $this->budget->status();
            $tasks = $this->store->update($this->path(), fn(&$state)=>$state['names'] ?? []);
            $done = 0;
            foreach ($tasks as $id=>$task) {
                if ($done >= $limit) break;
                if ($task['status'] !== 'pending' || $task['next_at'] > $this->now()) continue;
                $name = Name::find($id);
                if ($name && empty($task['refresh']) && app(ViafCompletionReceipt::class)->has($name)) {
                    // Another import/tool may have completed this person while
                    // the task waited. Retire it even while quota is paused.
                    $task['status'] = 'already_checked';
                } elseif ($quota['background_retry_at']) {
                    return ['paused_until'=>$quota['background_retry_at'], 'reason'=>$quota['background_reason'], 'processed'=>$done] + $this->status();
                } elseif (!$name || $this->hash($name->getAttributes()) !== $this->hash($task['before'])) {
                    // A committed repair may precede a process interruption while saving its receipt.
                    $audit = 'YARM deferred VIAF retry '.$task['task_key'].' name '.$id;
                    $receipt = $name && str_contains((string)$name->information, $audit);
                    foreach ($task['applied_fields'] ?? [] as $field=>$value) $receipt = $receipt && trim((string)$name?->$field) === $value;
                    $task['status'] = $receipt ? 'applied' : 'stale';
                } else {
                    try {
                        $service = app(NameAuthorityEnrichmentService::class);
                        $result = !empty($task['refresh'])
                            ? $service->enrichName($name, $task['fallback'], true, true)
                            : $service->enrichName($name, $task['fallback'], true);
                        $task['result'] = $result;
                        if (($result['status'] ?? '') === 'deferred') {
                            $reason = $this->budget->deferral();
                            $task['next_at'] = $reason?->retryAt ?? $this->now()+300;
                            $task['reason'] = $reason?->getMessage() ?? 'VIAF deferred.';
                        } elseif (($result['status'] ?? '') === 'already_checked') {
                            $task['status'] = 'already_checked';
                        } elseif (($result['status'] ?? '') === 'error') {
                            $task['failures']++;
                            $task['status'] = $task['failures'] >= 5 ? 'unavailable' : 'pending';
                            $task['next_at'] = $this->now()+300;
                        } elseif (($result['status'] ?? '') !== 'would_update' || empty($result['viaf_id'])) {
                            $task['status'] = in_array($result['status'] ?? '', ['ambiguous','unresolved'], true) ? $result['status'] : 'no_viaf_candidate';
                        } else {
                            $this->apply($task, $result);
                        }
                    } catch (\Throwable $error) {
                        $task['failures']++;
                        $task['status'] = $task['failures'] >= 5 ? 'unavailable' : 'pending';
                        $task['reason'] = $error->getMessage();
                        $task['next_at'] = $this->now()+300;
                    }
                }
                $this->store->update($this->path(), function (&$state) use ($id, $task) {
                    // Do not overwrite a fresh deferral from a concurrent import/edit.
                    if (($state['names'][$id]['before'] ?? null) === $task['before']) $state['names'][$id] = $task;
                });
                $done++;
                if ($this->budget->deferral()) break;
                if ($this->budget->status()['background_retry_at']) break;
            }
            if ($quota['background_retry_at']) {
                return ['paused_until'=>$quota['background_retry_at'], 'reason'=>$quota['background_reason'], 'processed'=>$done] + $this->status();
            }
            return ['processed'=>$done] + $this->status();
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }

    private function apply(array &$task, array $result): void
    {
        $updates = [];
        foreach (['VIAF_id'=>'viaf_id','WIKIDATA_id'=>'WIKIDATA_id','GND_id'=>'GND_id','ISNI_id'=>'ISNI_id','ORCID_id'=>'ORCID_id'] as $field=>$key) {
            $value = trim((string) ($result[$key] ?? ''));
            if ($value === '') continue;
            $old = trim((string) ($task['before'][$field] ?? ''));
            if ($old !== '' && $old !== $value) { $task['status'] = 'conflict'; return; }
            if ($old === '') $updates[$field] = $value;
        }
        if (!preg_match('/^[1-9][0-9]*$/D', (string)($result['viaf_id'] ?? ''))) { $task['status'] = 'invalid_response'; return; }
        DB::transaction(function () use (&$task, $updates, $result) {
            $name = Name::whereKey($task['name_id'])->lockForUpdate()->first();
            if (!$name || $this->hash($name->getAttributes()) !== $this->hash($task['before'])) { $task['status'] = 'stale'; return; }
            $audit = 'YARM deferred VIAF retry '.$task['task_key'].' name '.$task['name_id'];
            $name->forceFill($updates);
            $name->information = trim((string)$name->information)."\n[".gmdate('c', $this->now()).'] '.$audit.'; filled '.implode(', ',array_keys($updates));
            $information = app(ViafCompletionReceipt::class)->append($name, $result['viaf_checked_id'] ?? null);
            DB::table('names')->where('id', $name->id)->update($updates + [
                'information'=>$information,
                'updated_at'=>now(),
            ]);
            $task['status'] = 'applied';
            $task['applied_fields'] = $updates;
            $task['applied_at'] = gmdate('c', $this->now());
        });
    }
}
