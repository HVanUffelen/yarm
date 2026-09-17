<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;

class Keyword extends Model
{
    protected $fillable = ['name', 'translation', 'name_id'];

    public function refs()
    {
        return $this->belongsToMany(Ref::class, 'keyword_ref');
    }

    public static function getKeywordsString($id)
    {
        if ($id == !null) {
            $ref = Ref::find($id);
            if ($ref !== null)
                return implode('; ', $ref->keywordItems()->pluck('keywords.name')->toArray());
        }
        return "";
    }

    public static function getBTAsher($id)
    {
        if ($id == !null) {
            $ref = Ref::find($id);
            if ($ref !== null) {
                $asher = $ref->keywordItems()->where('keywords.name', 'like', 'BT %')->pluck('keywords.name')->first();
                $asherNr = str_replace('BT ','', $asher);
                if (isset($asherNr))
                    return $asherNr;
                else
                    return null;
            }
        }
    }

    public static function listKeywords4Selectbox()
    {
        $list = self::pluck('name');
        if (count($list) > 0) {
            foreach ($list as $keyword) {
                $keywords[strtolower($keyword)] = $keyword;
            }
            asort($keywords);
            return $keywords;
        } else {
            return;
        }
    }
}
