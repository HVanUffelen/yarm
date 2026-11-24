@extends('yarm::layouts.app')

@section('content')

    <div id="AddEdit" class="{{config('yarm.sys_name')}}">
        @include('yarm::ydbviews.shared.new_person_modal')
        <form action="{{ action('\Yarm\Yarm\Http\Controllers\RefController@store') }}" method="POST" enctype="multipart/form-data" class="AddOrEdit form-horizontal">
        @csrf

        <h2>@lang('Add data')</h2>
        @if(session()->hasOldInput())
            <p class="text-muted">{{ __('Your entered data has been restored. Please reselect any files you intended to upload.') }}</p>
        @endif
        <h4 class="card-header">@lang('Record information')</h4>
        @include('yarm::ydbviews.add_edit.formAdd')
        </form>
        @include('yarm::ydbviews.add_edit.inc.addPlace_inc')
        @include('yarm::ydbviews.add_edit.inc.keywordModal_inc')

    </div>

@endsection
