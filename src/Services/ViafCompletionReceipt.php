<?php
namespace Yarm\Yarm\Services;

use Carbon\CarbonImmutable;
use Yarm\Yarm\Models\Name;

/** Completed cluster checks, distinct from task-specific retry recovery notes. */
class ViafCompletionReceipt
{
    public function has(Name $name): bool
    {
        $id = trim((string) $name->VIAF_id);
        if (!$name->exists || !preg_match('/^[1-9][0-9]*$/D', $id)) return false;
        $prefix = '[YARM VIAF checked v1 name '.$name->getKey().' viaf '.$id.' at ';
        return preg_match('~^'.preg_quote($prefix, '~').'[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z\]$~m',
            str_replace("\r\n", "\n", (string) $name->information)) === 1;
    }

    public function append(Name $name, ?string $validatedId): string
    {
        $information = (string) ($name->information ?? '');
        $id = trim((string) $name->VIAF_id);
        if (!$name->exists || $validatedId !== $id || !preg_match('/^[1-9][0-9]*$/D', $id) || $this->has($name)) {
            return $information;
        }
        $receipt = '[YARM VIAF checked v1 name '.$name->getKey().' viaf '.$id.' at '
            .CarbonImmutable::now('UTC')->format('Y-m-d\TH:i:s\Z').']';
        return ($information === '' ? '' : rtrim($information).PHP_EOL).$receipt;
    }
}
