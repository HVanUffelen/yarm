<?php
namespace Yarm\Yarm\Services;

class ViafInstallationEnvironment
{
    public function __construct(private AuthorityInstallationEnvironment $environment) {}
    public function write(array $settings): ?string { return $this->environment->write('viaf',$settings); }
}
