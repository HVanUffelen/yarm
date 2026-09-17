<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;

class Language_target extends Model
{
    public function refs()
    {
        return $this->hasMany('App\Ref');
    }
}
