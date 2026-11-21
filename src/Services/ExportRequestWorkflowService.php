<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\Log;
use Yarm\Yarm\Http\Controllers\SQLRelated\AddWhereController;
use Yarm\Yarm\Http\Controllers\SQLRelated\JoinController;
use Yarm\Yarm\Http\Controllers\SQLRelated\SortController;

class ExportRequestWorkflowService
{
    private function normalizeSearchArrays($request): void
    {
        $fields = array_values((array) ($request['field0'] ?? []));
        $searches = array_values((array) ($request['search0'] ?? []));
        $criteria = array_values((array) ($request['criterium0'] ?? []));

        if ($fields === [] || $searches === []) {
            return;
        }

        $commonCount = min(count($fields), count($searches));
        $fields = array_slice($fields, 0, $commonCount);
        $searches = array_slice($searches, 0, $commonCount);

        if ($criteria === []) {
            $criteria = array_fill(0, $commonCount, 'like');
        } elseif (count($criteria) < $commonCount) {
            $lastCriterion = end($criteria);
            $criteria = array_pad($criteria, $commonCount, $lastCriterion === false ? 'like' : $lastCriterion);
        } else {
            $criteria = array_slice($criteria, 0, $commonCount);
        }

        $request['field0'] = $fields;
        $request['search0'] = $searches;
        $request['criterium0'] = $criteria;
    }

    public function parseCustomExportRequest($requestUri, array $validExportFormatsArray): array
    {
        $searchCriteria = [
            'search_in' => 'refs',
            'select' => 'all',
            'library' => 'both',
            'showas' => 'bibliography',
            'dataSetCounter' => '2',
            'SearchForm' => 'Search',
            'selected' => 'all',
        ];

        $searchAttributes = [];
        $requestAttributes = explode('&', urldecode(explode('?', $requestUri)[1]));

        foreach ($requestAttributes as $requestAttribute) {
            if (strpos($requestAttribute, '=') === false) {
                continue;
            }

            $attribute = explode('=', $requestAttribute, 2);

            if (array_search(strtolower($attribute[1]), $validExportFormatsArray, true) !== false) {
                $exportAs = strtolower($attribute[1]);
                continue;
            }

            if (strpos($attribute[0], 'field') !== false || strpos($attribute[0], 'criterium') !== false || strpos($attribute[0], 'search') !== false) {
                if (strpos($attribute[0], 'criterium') !== false) {
                    if (strtolower($attribute[1]) == 'equal') {
                        $attribute[1] = '=';
                    }
                    if (strtolower($attribute[1]) == 'not equal') {
                        $attribute[1] = '!=';
                    }
                }

                if (preg_match('/[0-9]/', $attribute[0])) {
                    $searchAttributes[$attribute[0]][] = $attribute[1];
                } else {
                    $searchAttributes[$attribute[0] . '0'][] = $attribute[1];
                }
            } else {
                $searchAttributes[$attribute[0]] = $attribute[1];
            }
        }

        return [
            'search_attributes' => array_merge($searchCriteria, $searchAttributes),
            'export_criteria' => ['export_as' => $exportAs ?? 'html'],
        ];
    }

    public function exportDataApiRequest($request, $roles, $queryLib)
    {
        $this->normalizeSearchArrays($request);

        $fieldCount = count($request['field0'] ?? []);
        $searchCount = count($request['search0'] ?? []);
        $criteriumCount = count($request['criterium0'] ?? []);

        if ($fieldCount !== $searchCount || $fieldCount !== $criteriumCount) {
            Log::warning('Malformed export request search arrays', [
                'field_count' => $fieldCount,
                'search_count' => $searchCount,
                'criterium_count' => $criteriumCount,
                'field0' => $request['field0'] ?? null,
                'search0' => $request['search0'] ?? null,
                'criterium0' => $request['criterium0'] ?? null,
                'search_in' => $request['search_in'] ?? null,
                'view_export' => $request['view_export'] ?? null,
                'full_url' => method_exists($request, 'fullUrl') ? $request->fullUrl() : null,
            ]);
        }

        $query = JoinController::buildJoints($roles, $request);
        $query = AddWhereController::addWhereClauses($request, null, $query, $request['search_in'], $queryLib, $roles, false);
        $query = SortController::addSortCriteria($query, $request, 'ListView', '');
        $query = app(SearchRecordAccess::class)->scopeQuery($query, $request);
        if ($request->is('api/*')) {
            $query = app(ApiRecordAccess::class)->scope($query);
        }

        $request->session()->put('searchWithinRes', '');

        if ($request['view_export'] == 'Export') {
            return $query->distinct()->take(1500)->get();
        }

        return $query->distinct()->get();
    }
}
