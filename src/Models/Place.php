<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;

class Place extends Model
{
    protected $fillable = ['name','country','longitude','latitude'];

    public function refs(){
        return $this->belongsToMany(Ref::class,'place_ref')->withPivot('place_original_id')->withTimestamps();
    }


}
