<?php
namespace Yarm\Yarm\Services;

/** VIAF-specific policy around shared filesystem provisioning. */
class ViafLedgerProvisioner
{
    public function __construct(private AuthorityLedgerProvisioner $ledger) {}

    public function prepare(?string $appUser=null, bool $create=true): array
    {
        if (config('yarm-viaf.enabled') === null) throw new \RuntimeException('VIAF configuration is missing from the cache. Run php artisan config:clear before installing.');
        $extension=app(ExtensionRegistry::class)->first('authority.storage.prepare','viaf',$appUser,$create);
        if($extension!==null)return $extension;
        if (!config('yarm-viaf.enabled') || !config('yarm-viaf.lookups_enabled', true)) return ['enabled'=>false];
        return $this->ledger->prepare('VIAF','YARM_VIAF_BUDGET_PATH',config('yarm-viaf.ledger'),$appUser,$create);
    }
}
