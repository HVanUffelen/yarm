<?php
namespace Yarm\Yarm\Services;

/** Explicit public fields; optional packages contribute their own projection. */
class FileApiPresentationService
{
    public function record(object $file,bool $omitNull=false): array
    {
        $data=[]; $attributes=method_exists($file,'getAttributes') ? $file->getAttributes() : get_object_vars($file);
        foreach(['id','license_id','name','comment'] as $field) {
            if(array_key_exists($field,$attributes) && (!$omitNull || $attributes[$field]!==null)) { $data[$field]=$attributes[$field]; }
        }
        return app(ExtensionRegistry::class)->apply('file.api.record',$data,$file);
    }
}
