@extends('yarm::ydbviews.shared.search._searchForm')

@section('chart_section')
    @include('yarm::ydbviews.search.inc.chart_section_inc')
@endsection
@section('extra_preferences')
    @include('yarm::ydbviews.search.inc.extra_preferences_inc')
@endsection
@section('sort_options')
    @include('yarm::ydbviews.search.inc.sort_options_inc')
@endsection
@section('pagination_section')
    <div class="form-row align-items-center justify-content-end mt-3 mb-2">
        <label for="pagination" class="col-auto col-form-label font-weight-bold">{{ __('Res./Page:') }}</label>
        <div class="col-12 col-sm-3 col-xl-2 p-0">
            <select name="pagination" id="pagination" class="custom-select">
                @foreach ($pagination as $value => $label)
                    <option value="{{ $value }}" @selected((string) $value === (string) $pagination_value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
@endsection
