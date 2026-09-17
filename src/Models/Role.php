<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;
use Yarm\Yarm\Services\ReferenceDataCache;

class Role extends Model
{
    protected $fillable = ['name','enabled'];

    protected static function booted()
    {
        static::saved(function () {
            ReferenceDataCache::clearRoles();
        });

        static::deleted(function () {
            ReferenceDataCache::clearRoles();
        });
    }

    public function refs() {
        return $this->belongsToMany(Ref::class);
    }

    public function names() {
        return $this->belongsToMany(Name::class,'name_ref', 'role_id', 'name_id')->distinct();
    }

    public static function roles(){
        
        $roles = ReferenceDataCache::roles()
            ->sortBy('id')
            ->pluck('name')
            ->toArray();
        return $roles;
    }
}
