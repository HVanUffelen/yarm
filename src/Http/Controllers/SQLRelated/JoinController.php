<?php

namespace Yarm\Yarm\Http\Controllers\SQLRelated;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Role;

class JoinController extends Controller
{
    /**
     * Attaches joints to the query
     * @param $roles
     * @param $request
     * @return mixed $query
     */
    public static function buildJoints($roles, $request)
    {
        $query = Ref::query();

        //add join for search in Groups
        if (self::checkIfJoinOnGroupRefNeeded($request)) {
            $query->leftJoin('group_ref as group_ref', 'refs.id', '=', 'group_ref.ref_id');
        }

        //add joins for fields and identifiers
        $isIdentifier = false;
        $isFile = false;
        $isKeyword = false;

        if (isset($request['field0'])) {
            foreach ($request['field0'] as $field) {
                if ($field === 'identifier' && $isIdentifier === false) {
                    $query->leftJoin('identifiers as identifier', 'identifier.ref_id', '=', 'refs.id');
                    $isIdentifier = true;
                }
                if ($field === 'file' && $isFile === false) {
                    $query->leftJoin('files as file', 'file.ref_id', '=', 'refs.id');
                    $isFile = true;
                }

                if (($field === 'all_fields' || $field === 'keywords') && $isKeyword === false) {
                    $query->leftJoin('keyword_ref as keywordRefs', 'refs.id', '=', 'keywordRefs.ref_id');
                    $isKeyword = true;
                }

            }
        }

        $query->addSelect('refs.*');

        return $query;
    }


    public static function checkIfJoinOnGroupRefNeeded($request)
    {
        if (isset($request['field0']) and in_array('selectOngroup', $request['field0']) == true) {
            return true;
        } elseif ((isset($request['show_GroupRecords']) && ($request['show_GroupRecords'] == 'all_groups'))
            or (isset($request['show_GroupRecords']) && (is_numeric($request['show_GroupRecords']) || is_array($request['show_GroupRecords'])))
            or (session('restrict2usergroups') != '')) {
            return true;
        } else
            return false;

    }

}
