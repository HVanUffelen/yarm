@extends('yarm::layouts.app')

{{--@php(dd($keywords))--}}
@section('content')

    <div id="AddOrEdit" class="ref">
        @include('yarm::ydbviews.shared.new_person_modal')
        <form action="{{ action('\Yarm\Yarm\Http\Controllers\RefController@update', $ref->id) }}" method="POST" enctype="multipart/form-data" class="AddOrEdit form-horizontal">
        @csrf
        @method('PUT')

        <h2>@lang('Edit reference')</h2>
        @if(isset($import_success))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                Import successful!
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif
        @if(isset($ref->modifier->name))
            <h4 class="card-header">@lang('Last modified by:') {{$ref->modifier->name}} @lang('on') {{$ref->updated_at}}</h4>
        @else
            <h4 class="card-header">@lang('Last modified by:') {{'Unknown'}} @lang('on') {{$ref->updated_at}}</h4>
        @endif
        @include('yarm::ydbviews.add_edit.formAdd')
        </form>
        @include('yarm::ydbviews.add_edit.inc.addPlace_inc')
        @include('yarm::ydbviews.add_edit.inc.deleteModal_inc')
        @include('yarm::ydbviews.add_edit.inc.keywordModal_inc')
    </div>

@endsection
