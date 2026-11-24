<?php

namespace Yarm\Yarm\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Yarm\Yarm\Models\Role;

class ApiSearchValidation
{
    public function validate(Request $request): void
    {
        $request->validate([
            'search' => 'sometimes|array',
            'search.*' => 'array',
            'search.*.field' => 'required|string',
            'search.*.criterium' => 'required|string',
            'search.*.term' => 'present',
            'offset' => 'sometimes|integer|min:0',
            'limit' => 'sometimes|integer|min:1',
            'page' => 'sometimes|integer|min:1',
            'field0' => 'sometimes|array',
            'criterium0' => 'sometimes|array',
            'search0' => 'sometimes|array',
        ]);
        $fields = array_merge(Schema::getColumnListing('refs'), Role::pluck('name')->all(), [
            'all_fields', 'country', 'language_target', 'language_source', 'type', 'genre', 'status',
            'user_email', 'identifier', 'file', 'fileComment', 'keywords', 'selectOngroup',
        ]);
        $terms = $request->input('search', []);
        if ($terms === [] && $request->has('field0')) {
            foreach ($request->input('field0') as $index => $field) {
                if (!array_key_exists($index, $request->input('criterium0', [])) || !array_key_exists($index, $request->input('search0', []))) {
                    throw ValidationException::withMessages(['search' => 'Each search field needs an operator and term.']);
                }
                $terms[] = ['field' => $field, 'criterium' => $request->input('criterium0')[$index]];
            }
        }
        foreach ($terms as $index => $term) {
            $field = $term['field'];
            if ($field === 'user_email') abort_unless(auth()->user()?->isAdmin(), 403);
            if (!is_string($field) || !in_array($field, $fields, true)) {
                throw ValidationException::withMessages(["search.$index.field" => 'Unknown search field.']);
            }
            if (!is_string($term['criterium']) || !in_array(strtolower(trim($term['criterium'])), ['=', '!=', '<>', '>', '>=', '<', '<=', 'like', 'not like', 'rlike', 'equal', 'not equal', 'contains', 'between', 'higher_than', 'higher_or_equal_to', 'lower_than', 'lower_or_equal_to'], true)) {
                throw ValidationException::withMessages(["search.$index.criterium" => 'Unknown search operator.']);
            }
        }
        $groups = $request->input('show_GroupRecords');
        if ($groups !== null && $groups !== 'all' && $groups !== 'all_groups') {
            foreach (is_array($groups) ? $groups : [$groups] as $group) {
                if (filter_var($group, FILTER_VALIDATE_INT) === false || (int) $group < 1) {
                    throw ValidationException::withMessages(['show_GroupRecords' => 'Use a positive group ID or an array of positive group IDs.']);
                }
            }
        }
    }
}
