<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;

class Name extends Model
{
    protected $fillable = ['name','first_name', 'checked', 'auto_success', 'VIAF_id', 'ISNI_id', 'GND_id', 'ORCID_id', 'alternative_names', 'address',
        'nationality', 'information', 'xLink', 'hidden_xLink', 'gender', 'birth_year', 'death_year', 'WIKIDATA_id', 'WIKIDATA_image'];

    public function refs() {
        return $this->belongsToMany(Ref::class,'name_ref')->withPivot('role_id','position')->withTimestamps();
    }

    // Show all roles for this name (if ->withPivot no distinct)
    public function role() {
        return $this->belongsToMany(Name::class,'name_ref')->withPivot('name_id','position')->withTimestamps();
    }

}
