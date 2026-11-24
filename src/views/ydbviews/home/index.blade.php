@extends('yarm::layouts.app')

@if((config('yarm.login_obligatory') == false) OR (config('yarm.login_obligatory') == true && Auth()->check()))
    @section('content')
        @include('yarm::ydbviews.shared.elasticsearch_missing_index_warning')
        @include('yarm::ydbviews.home.recentpublications')
    @endsection
@endif
