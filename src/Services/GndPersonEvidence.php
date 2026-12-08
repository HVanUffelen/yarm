<?php

namespace Yarm\Yarm\Services;

/** Lossless storage of large supplementary evidence in the existing note block. */
class GndPersonEvidence
{
    public static function compact(array $payload): array
    {
        if (!isset($payload['wikidata_supplement']) || !function_exists('gzencode')) return $payload;
        $json=json_encode($payload['wikidata_supplement'],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        $compressed=gzencode($json,9);
        if ($compressed===false || strlen($json)>2*1024*1024) return $payload;
        $payload['wikidata_supplement_compressed']=[
            'encoding'=>'gzip-base64-v1','sha256'=>hash('sha256',$json),
            'bytes'=>strlen($json),'data'=>base64_encode($compressed),
        ];
        unset($payload['wikidata_supplement']);
        return $payload;
    }

    public static function expand(array $payload): array
    {
        if (!isset($payload['wikidata_supplement_compressed'])) return $payload;
        $block=$payload['wikidata_supplement_compressed'];
        if (!is_array($block) || ($block['encoding']??null)!=='gzip-base64-v1'
            || isset($payload['wikidata_supplement']) || !function_exists('inflate_init')
            || !is_int($block['bytes']??null) || $block['bytes']<0 || $block['bytes']>2*1024*1024
            || !is_string($block['data']??null) || strlen($block['data'])>4*1024*1024) {
            throw new \UnexpectedValueException('Invalid compressed GND supplement.');
        }
        $binary=base64_decode($block['data'],true);
        if ($binary===false) throw new \UnexpectedValueException('Invalid compressed GND supplement.');
        $context=inflate_init(ZLIB_ENCODING_GZIP);$json='';
        // Bound each expansion step as well as the final result. Do not rely
        // on gzdecode's max_length, which is not an output cap on every runtime.
        for ($offset=0,$length=strlen($binary);$offset<$length;$offset+=256) {
            $part=@inflate_add($context,substr($binary,$offset,256),$offset+256>=$length?ZLIB_FINISH:ZLIB_SYNC_FLUSH);
            if ($part===false || strlen($json)+strlen($part)>2*1024*1024) {
                throw new \UnexpectedValueException('Invalid compressed GND supplement.');
            }
            $json.=$part;
        }
        if (inflate_get_status($context)!==ZLIB_STREAM_END || inflate_get_read_len($context)!==strlen($binary)
            || strlen($json)!==$block['bytes']
            || !hash_equals(hash('sha256',$json),(string)($block['sha256']??''))) {
            throw new \UnexpectedValueException('Invalid compressed GND supplement.');
        }
        $supplement=json_decode($json,true,64,JSON_THROW_ON_ERROR);
        if (!is_array($supplement)) throw new \UnexpectedValueException('Invalid GND supplement.');
        $payload['wikidata_supplement']=$supplement;
        unset($payload['wikidata_supplement_compressed']);
        return $payload;
    }
}
