<select name="keyword_ids[]" multiple class="keyword_ids custom-select ajax-keyword-select" data-autocomplete-url="{{ url('keywordSearch') }}">
    @php($selectedKeywordIds = isset($ref->keyword_ids) && count($ref->keyword_ids) > 0 ? collect($ref->keyword_ids)->map(fn($id) => (string) $id)->toArray() : [])
    @foreach ($keywords as $value => $label)
        <option value="{{ $value }}" @selected(in_array((string) $value, $selectedKeywordIds, true))>{{ $label }}</option>
    @endforeach
</select>
