<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Http\Controllers\SQLRelated\AddWhereController;
use Yarm\Yarm\Http\Controllers\SQLRelated\JoinController;
use Yarm\Yarm\Http\Controllers\SQLRelated\SortController;

class ApiRefQueryService
{
    public function makeQueryForDataRequest($request, $roles, $queryLib)
    {
        $query = JoinController::buildJoints($roles, $request);
        $query = AddWhereController::addWhereClauses($request, null, $query, $request['search_in'], $queryLib, $roles, false);
        return SortController::addSortCriteria($query->distinct(), $request, 'ListView', '');
    }
}
