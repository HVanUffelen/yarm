<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;

class Child_parent extends Model
{
    protected $table = 'child_parent';
    protected $fillable = ['parent_id','child_tr_id','child_pub_id','child_adapt_id'];

    public static function getChildren($id)
    {
        return Child_parent::where('parent_id', $id)->get();
    }
    public static function getTrParent($id)
    {
        return Child_parent::where('child_tr_id', $id)->get();
    }
    public static function getPubParent($id)
    {
        return Child_parent::where('child_pub_id', $id)->get();
    }
    public static function getAdaptParent($id)
    {
        return Child_parent::where('child_adapt_id', $id)->get();
    }
    public static function getChildrenSecondariesForRef($id, ?\Illuminate\Http\Request $readRequest = null){
        //get all publication children
        $query = Child_parent::Select('child_pub_id','parent_id');
        $query->Where(function ($query) use ($id){
            $query->where('parent_id', '=',$id);
            $query->where('child_pub_id', '!=',0);
            $query->where('child_pub_id', '!=',null);
        });
        $ids=$query->pluck('child_pub_id')->toArray();
        $children_pub=[];
        //check if they are secondary and add them to the list
        foreach ($ids as $ref_id){
            $ref=Ref::find($ref_id);
            if (isset($ref) && $ref->primarytxt=='false') $children_pub[] = $ref;
        }
        if ($readRequest !== null) {
            $children_pub = app(\Yarm\Yarm\Services\SearchRecordAccess::class)->filterRecords($children_pub, $readRequest)->all();
        }
        $children_keyword = self::getChildrenViaKeywordForRef($id, 10, $readRequest);
        return [$children_pub,$children_keyword];
    }
    static function getChildrenViaKeywordForRef($id, ?int $limit = 10, ?\Illuminate\Http\Request $readRequest = null){
        $ref=Ref::find($id);
        if(!isset($ref) || $ref->primarytxt == "false") return [];
        $refs = $ref->checkChildrenKeyword($limit, $readRequest);
        return $refs??[];

    }
    static function getParentsPrimaryForRef($id){
        //get all parent publication
        $query = Child_parent::Select('child_pub_id','parent_id');
        $query->Where(function ($query) use ($id){
            $query->where('child_pub_id', '=',$id);
        });
        $ids=$query->pluck('parent_id')->toArray();
        $to_return = [];
        //check if they are secondary and add them to the list
        foreach ($ids as $ref_id){
            $ref=Ref::find($ref_id);
            if (isset($ref) && $ref->primarytxt=='true') $to_return[] = $ref;
        }
        return $to_return;
    }

   static function getParentAndChildrenByType($id ,$type){
        //get children
       $query = Child_parent::Select('child_'.$type.'_id','parent_id');
       $query->Where(function ($query) use ($id,$type){
           $query->where('parent_id', '=',$id);
           $query->where('child_'.$type.'_id', '!=',0);
           $query->where('child_'.$type.'_id', '!=',null);
       });
       $child_ids=$query->pluck('child_'.$type.'_id')->toArray();
       $children=[];
       foreach ($child_ids as $ref_id){
           $ref=Ref::find($ref_id);
           if (isset($ref)) $children[] = $ref;
       }
       //get parent
       $query = Child_parent::Select('child_'.$type.'_id','parent_id');
       $query->Where(function ($query) use ($id,$type){
           $query->where('child_'.$type.'_id', '=',$id);
       });
       $parent_ids=$query->pluck('parent_id')->toArray();
       $parents=[];
       foreach ($parent_ids as $ref_id){
           $ref=Ref::find($ref_id);
           if (isset($ref)) $parents[] = $ref;
       }
       return [$parents,$children];
   }
}
