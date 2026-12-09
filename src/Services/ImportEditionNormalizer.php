<?php
namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\Ref;

class ImportEditionNormalizer
{
    public function apply(Ref $ref): void
    {
        $value=trim((string)$ref->edition);
        if ($value==='') {$ref->edition=null;return;}
        if (ctype_digit($value) && strlen(ltrim($value,'0'))<=5 && (int)$value>0 && (int)$value<=32767) {
            $ref->edition=(int)$value;return;
        }
        // Edition statements are source evidence, not necessarily edition numbers.
        $note='Edition statement: '.$value;
        if (!str_contains((string)$ref->notes,$note)) $ref->notes=trim((string)$ref->notes)."\n\n".$note;
        $ref->edition=null;
    }
}
