<?php
namespace Yarm\Yarm\Services;

/** GND and its local retry backlog use separate state from VIAF. */
class GndLedgerProvisioner
{
    public function __construct(private AuthorityLedgerProvisioner $ledger) {}

    public function validatePath(mixed $path): void
    {
        $this->ledger->validatePath('YARM_GND_LEDGER',$path);
        $canonical=fn($value)=>realpath((string)$value) ?: ((realpath(dirname((string)$value)) ?: dirname((string)$value)).'/'.basename((string)$value));
        foreach (['yarm-viaf.ledger','yarm-viaf.backlog','yarm-gnd.backlog'] as $key) {
            if (($other=config($key)) && $canonical($other)===$canonical($path)) {
                throw new \RuntimeException('GND request ledger must be separate from VIAF state and retry backlogs.');
            }
        }
    }

    public function prepare(?string $appUser=null, bool $create=true): array
    {
        $extension=app(ExtensionRegistry::class)->first('authority.storage.prepare','gnd',$appUser,$create);
        if($extension!==null)return $extension;
        $path=config('yarm-gnd.ledger');$this->validatePath($path);
        $retryPath=config('yarm-gnd.backlog');$this->ledger->validatePath('yarm-gnd.backlog',$retryPath);
        foreach (['yarm-viaf.ledger','yarm-viaf.backlog'] as $key) {
            if (($other=config($key)) && (realpath($retryPath)?:$retryPath)===(realpath($other)?:$other)) {
                throw new \RuntimeException('GND retry backlog must be separate from VIAF state.');
            }
        }
        $result=$this->ledger->prepare('GND','YARM_GND_LEDGER',$path,$appUser,$create);
        $backlog=$this->ledger->prepare('GND retries','yarm-gnd.backlog',$retryPath,$appUser,$create);
        return array_replace($result,['enabled'=>(bool)config('yarm-gnd.enabled'),'backlog'=>$backlog]);
    }
}
