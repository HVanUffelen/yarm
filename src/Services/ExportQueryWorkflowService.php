<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Http\Controllers\RefListViewController;
use Yarm\Yarm\Http\Controllers\SQLRelated\JoinController;
use Yarm\Yarm\Http\Controllers\SQLRelated\SortController;
use Yarm\Yarm\Http\Controllers\SearchController;
use Yarm\Yarm\Models\Role;

class ExportQueryWorkflowService
{
    public function buildIdsArrayAndSearchIn($request, $searchIn, callable $makeArrayForSelectedData): array
    {
        $idsArray = null;

        if ($request->session()->has('esArrayIds') && $request->session()->get('esArrayIds') !== null) {
            $idsArray = $request->session()->get('esArrayIds');
        }

        if (isset($request->session()->get('searchKeys')['showDataRequest'])) {
            $lastShowDataRequestIndex = count($request->session()->get('searchKeys')['showDataRequest']) - 1;
            $showDataRequest = $request->session()->get('searchKeys')['showDataRequest'][$lastShowDataRequestIndex];

            if (!isset($showDataRequest['seriesIndex']) and isset($showDataRequest['dataIds'])) {
                $idsArray[] = $showDataRequest['dataIds'];
            } else {
                if (strpos($request->server()['HTTP_REFERER'], 'chartId') !== false) {
                    preg_match('/(?<=chartId=).*/', $request->server()['HTTP_REFERER'], $match);
                    $chartId = $match[0];
                    $idsArray = $request->session()->get('chartData_' . $chartId)[$showDataRequest['seriesIndex']]['ids'][$showDataRequest['dataIndex']];
                } else {
                    $idsArray = $request->session()->get('chartData')[$showDataRequest['seriesIndex']]['ids'][$showDataRequest['dataIndex']];
                }
            }
            $searchIn = 'select_ids';
        }

        if ($request['selected'] == 'checked') {
            $idsArray = $makeArrayForSelectedData($request);
            $searchIn = 'select_ids';
        }

        return [$idsArray, $searchIn];
    }

    public function exportDataSearchRequest($request, $roles, $queryLib, callable $buildIdsArrayAndSearchIn)
    {
        $requestOld = $request->session()->get('searchKeys');
        $searchIn = $requestOld['search_in'] ?? '';

        [$idsArray, $searchIn] = $buildIdsArrayAndSearchIn($request, $searchIn);

        if ($searchIn === 'select_ids' && $idsArray === null) {
            return false;
        }

        $searchWithinResults = $request->session()->get('searchWithinRes');
        $query = JoinController::buildJoints($roles, $requestOld);
        $query = RefListViewController::citationFetchSearch_data_buildWhere($searchIn, $idsArray, $query, $searchWithinResults, $requestOld, $roles, $queryLib);
        $query = SortController::addSortCriteria($query, $request, 'Export', '');
        $query = app(SearchRecordAccess::class)->scopeQuery($query, $request);

        $request->session()->put('searchWithinRes', '');

        if ($request['view_export'] == 'Export') {
            return $query->distinct()->take(1500)->get();
        }

        return $query->distinct()->get();
    }

    public function searchData($request, callable $showSelectedData, callable $exportDataApiRequest, callable $exportDataSearchRequest)
    {
        if (($request['selected'] ?? null) === 'checked') {
            return $showSelectedData($request);
        }

        $roles = Role::roles();
        $queryLib = SearchController::setQueryLib($request);

        if ($request['view'] == 'showSelected') {
            return $showSelectedData($request);
        }

        if ($request['view'] == 'API') {
            return $exportDataApiRequest($request, $roles, $queryLib);
        }

        if ($request->session()->get('searchKeys')) {
            return $exportDataSearchRequest($request, $roles, $queryLib);
        }

        return $exportDataApiRequest($request, $roles, $queryLib);
    }
}
