<?php
namespace Yarm\Yarm\Services;

class ViafInstallationWorkflow
{
    public function __construct(private ViafLedgerProvisioner $ledger, private ViafSchedulerProvisioner $scheduler,
        private ViafInstallationEnvironment $environment) {}

    public function configure(string $mode, ?string $appUser=null, string $scheduler='auto', ?string $path=null): array
    {
        if (!in_array($mode,['on','off','keep'],true)) throw new \InvalidArgumentException('Use --viaf=on or --viaf=off.');
        $enabled = $mode === 'keep' ? (bool)config('yarm-viaf.lookups_enabled',true) : $mode === 'on';
        $settings = [];
        if ($mode !== 'keep') $settings['YARM_VIAF_ENABLED'] = $enabled;
        if ($path !== null) { $settings['YARM_VIAF_BUDGET_PATH']=$path; config(['yarm-viaf.ledger'=>$path]); }
        config(['yarm-viaf.lookups_enabled'=>$enabled, 'yarm.viaf'=>$enabled]);
        if (!$enabled) {
            $backup = $settings ? $this->environment->write($settings) : null;
            return ['enabled'=>false,'scheduler'=>['status'=>'not_required'],'backup'=>$backup];
        }
        $ledger = $this->ledger->prepare($appUser);
        try {
            $schedule = $ledger['enabled'] ? $this->scheduler->prepare($appUser,$scheduler) : ['status'=>'guard_disabled'];
        } catch (\RuntimeException $error) {
            if ($mode !== 'keep' || $scheduler !== 'preserve') throw $error;
            $schedule = ['status'=>'needs_attention','reason'=>$error->getMessage()];
        }
        // Save the opt-in only after required directory/scheduler preparation succeeds.
        $backup = $settings ? $this->environment->write($settings) : null;
        return ['enabled'=>true,'ledger'=>$ledger,'scheduler'=>$schedule,'backup'=>$backup];
    }
}
