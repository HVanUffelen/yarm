<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Roles4user extends Model
{
    protected $fillable=['name','slug','permissions', 'user_id'];

    public function users(){
        return $this->belongsToMany(User::class,'roles4user_user');
    }

    public function hasAccess(array $permissions){
        foreach($permissions as $permission){
            if($this->hasPermission($permission)){
                return true;
            }
        }
        return false;
    }

    protected function hasPermission(string $permission){
        $permissions =  json_decode($this->permissions,true);
            //Admin has all permissions!
            if (isset($permissions['admin']) and $permissions['admin'])
                return true;
            else
                return $permissions[$permission]??false;
    }
}
