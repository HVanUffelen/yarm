<?php
namespace Yarm\Yarm\Services;

class GndInstallationWorkflow
{
    public function __construct(private GndLedgerProvisioner $ledger, private ViafSchedulerProvisioner $scheduler,
        private AuthorityInstallationEnvironment $environment) {}

    public function configure(string $mode, ?string $appUser=null, string $scheduler='auto', ?string $path=null, ?int $rate=null): array
    {
        if (!in_array($mode,['on','off','keep'],true)) throw new \InvalidArgumentException('Use on, off or keep for GND.');
        if (!in_array($scheduler,['auto','preserve','external'],true)) throw new \InvalidArgumentException('Use --scheduler=auto, preserve or external.');
        if ($rate!==null && ($rate<1 || $rate>6000)) throw new \InvalidArgumentException('Use --requests-per-minute=1..6000.');
        if ($path!==null) $this->ledger->validatePath($path);
        $previous=['yarm-gnd.enabled'=>config('yarm-gnd.enabled'),'yarm-gnd.ledger'=>config('yarm-gnd.ledger'),
            'yarm-gnd.requests_per_minute'=>config('yarm-gnd.requests_per_minute')];
        $enabled=$mode==='keep'?(bool)$previous['yarm-gnd.enabled']:$mode==='on';
        $settings=[];
        if ($mode!=='keep') $settings['YARM_GND_FIRST_ENABLED']=$enabled;
        if ($path!==null) $settings['YARM_GND_LEDGER']=$path;
        if ($rate!==null) $settings['YARM_GND_REQUESTS_PER_MINUTE']=$rate;
        config(['yarm-gnd.enabled'=>$enabled,'yarm-gnd.ledger'=>$path??$previous['yarm-gnd.ledger'],
            'yarm-gnd.requests_per_minute'=>$rate??$previous['yarm-gnd.requests_per_minute']]);
        try {
            if (!$enabled) return ['enabled'=>false,'scheduler'=>['status'=>'not_required'],'backup'=>$settings?$this->environment->write('gnd',$settings):null];
            if (in_array(config('cache.default'),['array','null'],true)) throw new \RuntimeException('GND-first requires a persistent cache store.');
            $ledger=$this->ledger->prepare($appUser);
            try {$schedule=$this->scheduler->prepare($appUser,$scheduler,'GND');}
            catch (\RuntimeException $error) {
                if ($mode!=='keep' || $scheduler!=='preserve') throw $error;
                $schedule=['status'=>'needs_attention','reason'=>$error->getMessage()];
            }
            $backup=$settings?$this->environment->write('gnd',$settings):null;
            return ['enabled'=>true,'ledger'=>$ledger,'scheduler'=>$schedule,'backup'=>$backup];
        } catch (\Throwable $error) {config($previous);throw $error;}
    }
}
