<?php

namespace Yarm\Yarm\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SearchFormPreparationService
{
    private const DEFAULT_SORT_ORDER = ['author', 'title', 'container', 'year', 'edition'];

    public static function resolvePaginationValue(?array $values, int $defaultPaginationValue): int
    {
        $paginationValue = $values['pagination'] ?? null;

        if (is_numeric($paginationValue) && (int) $paginationValue > 0) {
            return (int) $paginationValue;
        }

        return $defaultPaginationValue;
    }

    private function resolveSortOrderArray(): array
    {
        if (Auth()->user()) {
            $sortOrderArray = Auth()->user()->sortItems();
        } else {
            $sortOrderArray = explode(',', config('yarm.standard_sort_order', implode(',', self::DEFAULT_SORT_ORDER)));
        }

        if (!is_array($sortOrderArray) || $sortOrderArray === [] || (($sortOrderArray[0] ?? '') === '')) {
            $sortOrderArray = self::DEFAULT_SORT_ORDER;
        }

        return array_replace(self::DEFAULT_SORT_ORDER, array_values($sortOrderArray));
    }

    public function buildSearchFormData(int $paginationValue): array
    {
        $sortOrderArray = $this->resolveSortOrderArray();

        return [
            'show_grouprecords_value' => 'all',
            'show_own' => 'false',
            'parent_items' => 'false',
            'child_items' => 'false',
            'search_in_value' => 'refs',
            'owner_value' => 'all',
            'library_value' => 'both',
            'showas_value' => 'bibliography',
            'pagination_value' => $paginationValue,
            'sort1_value' => $sortOrderArray[0],
            'sort2_value' => $sortOrderArray[1],
            'sort3_value' => $sortOrderArray[2],
            'sort4_value' => $sortOrderArray[3],
            'sort5_value' => $sortOrderArray[4],
            'desc1_value' => false,
            'desc2_value' => false,
            'desc3_value' => false,
            'desc4_value' => false,
            'desc5_value' => false,
            'selector' => [
                '0' => [
                    'field_value' => 'title',
                    'criterium_value' => 'like',
                    'search_value' => '',
                ],
            ],
            'arrayList4SelectBoxes' => $this->makeArrayList(),
            'submit_action' => 'search',
        ];
    }

    public function buildSearchFormRefineData(Request $request, int $paginationValue): array
    {
        $selector = [['field_value' => 'title', 'criterium_value' => 'like', 'search_value' => '']];
        $searchKeys = $request->session()->get('searchKeys', []);
        if (is_array($searchKeys) && $searchKeys !== []) {
            $searchInValue = $searchKeys['search_in'] ?? 'refs';
            $ownerValue = $searchKeys['owner'] ?? '';

            if (isset($searchKeys['field0']) && is_array($searchKeys['field0'])) {
                $i = 0;
                foreach ($searchKeys['field0'] as $field) {
                    $selector[$i] = [
                        'field_value' => $searchKeys['field0'][$i],
                        'criterium_value' => $searchKeys['criterium0'][$i] ?? 'like',
                        'search_value' => $searchKeys['search0'][$i] ?? '',
                    ];
                    $i++;
                }
            }

            $showGroupRecordsValue = $searchKeys['show_GroupRecords'] ?? 'all';
            $showOwnValue = (isset($searchKeys['show_own']) && $searchKeys['show_own'] == '1') ? 'true' : 'false';
            $parentItemsValue = (isset($searchKeys['parent_items']) && $searchKeys['parent_items'] == '1') ? 'true' : 'false';
            $childItemsValue = (isset($searchKeys['child_items']) && $searchKeys['child_items'] == '1') ? 'true' : 'false';
            $onlyDupsValue = (isset($searchKeys['only_dups']) && $searchKeys['only_dups'] == '1') ? 'true' : 'false';

            $libraryValue = $searchKeys['library'] ?? 'both';
            $showAsValue = $searchKeys['showas'] ?? 'bibliography';
            $paginationValue = self::resolvePaginationValue($searchKeys, $paginationValue);
            $sortOrderArray = $this->resolveSortOrderArray();
            $sort1Value = $searchKeys['sort1'] ?? $sortOrderArray[0];
            $sort2Value = $searchKeys['sort2'] ?? $sortOrderArray[1];
            $sort3Value = $searchKeys['sort3'] ?? $sortOrderArray[2];
            $sort4Value = $searchKeys['sort4'] ?? $sortOrderArray[3];
            $sort5Value = $searchKeys['sort5'] ?? $sortOrderArray[4];

            $desc1Value = $searchKeys['desc1'] ?? false;
            $desc2Value = $searchKeys['desc2'] ?? false;
            $desc3Value = $searchKeys['desc3'] ?? false;
            $desc4Value = $searchKeys['desc4'] ?? false;
            $desc5Value = $searchKeys['desc5'] ?? false;
        } else {
            $showGroupRecordsValue = 'all';
            $showOwnValue = 'false';
            $parentItemsValue = 'false';
            $childItemsValue = 'false';
            $onlyDupsValue = 'false';
            $searchInValue = 'refs';
            $ownerValue = 'all';
            $libraryValue = 'both';
            $showAsValue = 'bibliography';

            $sortOrderArray = $this->resolveSortOrderArray();

            $sort1Value = $sortOrderArray[0];
            $sort2Value = $sortOrderArray[1];
            $sort3Value = $sortOrderArray[2];
            $sort4Value = $sortOrderArray[3];
            $sort5Value = $sortOrderArray[4];
            $desc1Value = false;
            $desc2Value = false;
            $desc3Value = false;
            $desc4Value = false;
            $desc5Value = false;

        }

        return [
            'show_grouprecords_value' => $showGroupRecordsValue,
            'show_own' => $showOwnValue,
            'parent_items' => $parentItemsValue,
            'child_items' => $childItemsValue,
            'only_dups' => $onlyDupsValue,
            'search_in_value' => $searchInValue,
            'owner_value' => $ownerValue,
            'library_value' => $libraryValue,
            'showas_value' => $showAsValue,
            'pagination_value' => $paginationValue,
            'sort1_value' => $sort1Value,
            'sort2_value' => $sort2Value,
            'sort3_value' => $sort3Value,
            'sort4_value' => $sort4Value,
            'sort5_value' => $sort5Value,
            'desc1_value' => $desc1Value,
            'desc2_value' => $desc2Value,
            'desc3_value' => $desc3Value,
            'desc4_value' => $desc4Value,
            'desc5_value' => $desc5Value,
            'selector' => $selector,
            'arrayList4SelectBoxes' => $this->makeArrayList(),
            'submit_action' => 'search',
        ];
    }

    protected function makeArrayList(): array
    {
        $arrayList4SelectBoxes['genre'] = \Yarm\Yarm\Models\Genre::listGenres4Selectbox();
        $arrayList4SelectBoxes['keyword'] = \Yarm\Yarm\Models\Keyword::listKeywords4Selectbox();
        $arrayList4SelectBoxes['language'] = \Yarm\Yarm\Models\Language::listLanguages4Selectbox();
        $arrayList4SelectBoxes['language'] = ['unknown' => trans('Unknown / not specified')]
            + $arrayList4SelectBoxes['language'];
        $arrayList4SelectBoxes['status'] = \Yarm\Yarm\Models\Statuse::listStatuses4Selectbox();
        $arrayList4SelectBoxes['type'] = \Yarm\Yarm\Models\Type::listTypes4Selectbox();
        return $arrayList4SelectBoxes;
    }
}
