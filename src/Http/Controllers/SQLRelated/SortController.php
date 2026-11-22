<?php

namespace Yarm\Yarm\Http\Controllers\SQLRelated;

use App\Http\Controllers\Controller;
use Yarm\Yarm\Models\Role;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Yarm\Yarm\Services\ReferenceDataCache;
use Yarm\Yarm\Support\DatabaseCompatibility;

class SortController extends Controller
{
    private static ?array $refsColumnCache = null;

    private static function applyRoleSort($query, int $roleId, string $direction)
    {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        $displayName = DatabaseCompatibility::concatenate([
            "COALESCE(names.name, '')",
            "', '",
            "COALESCE(names.first_name, '')",
        ]);

        return $query->orderByRaw(
            "(select MIN($displayName)
                from name_ref
                left join names on names.id = name_ref.name_id
                where name_ref.ref_id = refs.id and name_ref.role_id = ?) $direction",
            [$roleId]
        );
    }

    private static function normalizeSortAlias(string $field): string
    {
        return match ($field) {
            'language_target' => 'language_target_id',
            'language_source' => 'language_source_id',
            'type' => 'type_id',
            default => $field,
        };
    }

    private static function sanitizeSortField($field, array $roles, ?string $fallback = null): string
    {
        $field = trim((string) $field);
        $field = trim($field, " \t\n\r\0\x0B'`\"");
        $field = self::normalizeSortAlias($field);

        if ($field !== '' && in_array($field, $roles, true)) {
            return $field;
        }

        if ($field !== '' && preg_match('/^[A-Za-z0-9_]+$/', $field)) {
            if (self::$refsColumnCache === null) {
                self::$refsColumnCache = Schema::getColumnListing('refs');
            }

            if (in_array($field, self::$refsColumnCache, true)) {
                return $field;
            }
        }

        if ($fallback !== null && $fallback !== $field) {
            return self::sanitizeSortField($fallback, $roles);
        }

        return 'title';
    }

    /**
     * Attaches order by's to the query
     * @param $query
     * @param $request
     * @param $calledFrom
     * @param $sortCriterion
     * @return mixed $query
     */
    public
    static function addSortCriteria($query, $request, $calledFrom, $sortCriterion)
    {
        //Exceptions for Statistics sortCriterion value
        $roles =  Role::roles();
        if ($sortCriterion !== '') {
            $sortCriterion = self::sanitizeSortField($sortCriterion, $roles);
            //If sortCriterion is in roles, order by the selected alias from JoinController.
            if (in_array($sortCriterion, $roles)) {
                $roleId = app(\Yarm\Yarm\Services\ReferenceDataResolver::class)->roleId($sortCriterion);
                return self::applyRoleSort($query, $roleId, 'asc');
            }

            $query->orderBy($sortCriterion, 'asc');
            return $query;
        } else {
            //add standard-sortOrder to request
            if (!isset($request['sort1'])) {
                if ($calledFrom == 'Export')
                    $request = SortController::keepSortorderArray($request);
                else
                    $request = SortController::makeSortorderArray($request);
            }
        }

        $roles = Role::roles();
        $defaultSortOrder = explode(',', config('yarm.standard_sort_order', "author,title,container,year,edition"));

        //ToDo max. sort criteria = static?? (count first)?
        for ($i = 1; $i <= 5; $i++) {
            $sortField = self::sanitizeSortField($request['sort' . $i] ?? null, $roles, $defaultSortOrder[$i - 1] ?? 'title');
            $idRole = in_array($sortField, $roles, true)
                ? app(\Yarm\Yarm\Services\ReferenceDataResolver::class)->roleId($sortField)
                : 0;
            if ($calledFrom == 'Search') {
                if (in_array($sortField, $roles)) {
                    self::applyRoleSort($query, $idRole, ($request['desc' . $i] == '1' ? 'desc' : 'asc'));
                } else
                    $query->orderBy('refs.' . $sortField, ($request['desc' . $i] == '1' ? 'desc' : 'asc'));
            } else {
                if (in_array($sortField, $roles)) {
                    self::applyRoleSort($query, $idRole, ((isset($request['desc' . $i]) and $request['desc' . $i] == '1') ? 'desc' : 'asc'));
                } else
                    $query->orderBy('refs.' . $sortField, ((isset($request['desc' . $i]) and $request['desc' . $i] == '1') ? 'desc' : 'asc'));
            }
        }

        return $query;
    }

    public
    static function keepSortorderArray($request)
    {
        $requestOld = $request->session()->get('searchKeys');

        if (!isset($requestOld['sort1'])) {
            $request = self::makeSortorderArray($request);
        } else {
            foreach ($requestOld as $key => $value) {
                if (strpos($key, 'sort') !== false)
                    $request[$key] = $value;
            }
        }
        return $request;
    }

    public
    static function makeSortorderArray($request)
    {

        $sortorderArray = explode(',', config('yarm.standard_sort_order', "author,title,container,year,edition"));
        if ($sortorderArray == null && $sortorderArray[0] == '')
            $sortorderArray = explode(',', "author,title,container,year,edition");

        for ($i = 1; $i <= count($sortorderArray); $i++) {
            $request['sort' . $i] = $sortorderArray[$i - 1];
        }
        return $request;
    }
}
