@extends('yarm::layouts.app')


@section('content')
    <div id="Search" class="{{strtolower(config('yarm.sys_name'))}} search-form-container">
        <h3>{!! __($search_form_title) !!}</h3>

        @include('yarm::ydbviews.shared.search._searchForm')
    </div>
@endsection
