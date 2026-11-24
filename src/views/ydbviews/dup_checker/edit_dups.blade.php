@extends('yarm::layouts.app')

@include('yarm::ydbviews.citation.inc.citationView_name_modal')
<?php
$showFullWidth = $data[2];
$ref8=$data[0]['ref'];
$rows = ['ref'=> $ref8];

//dd($ref8->groups)
?>
@section('content')
    <button class="btn btn-info btn-info-custom shadow" data-html="true"
            {{-- Todo : lang--}}
            title="<p class='text-left mt-5 mb-5'> <i class='fa-solid fa-hand-point-right'></i> Text field : double click to move the content to the opposite side<br/><br/>
            <i class='fa-solid fa-hand-point-right'></i> Select list : click on the arrows (<i class='fa-solid fa-arrow-left'></i> / <i class='fa-solid fa-arrow-right'></i>) to move the content to the opposite side.<br/><br/>
            <i class='fa-solid fa-hand-point-right'></i> <i>ID, Author, Translator and Library type</i> : these fields can only be changed manually<br/><br/>
           <i class='fa-solid fa-hand-point-right'> </i> <i>Keywords, groups, identifiers, files and relations</i> are moved to the kept record, if only one record is kept.<br/><br/>
           <i class='fa-solid fa-hand-point-right'> </i> <i>ID, Type, Author,Translator, Title, Subtitle and Library fields</i> are present at all times.
            </p>" data-toggle="tooltip" data-placement="left">
        <i class="fa-solid fa-info pl-1 pr-1"></i>    </button>
    <button  onClick="history.back();" class=' btn btn-danger shadow btn-go-back' title="@lang('go to previous page')" data-toggle="tooltip" data-placement="left">
        <i class="fa-solid fa-arrow-left"></i></button>

    <button  onClick="window.location.reload();" class=' btn btn-danger shadow btn-reset-page' title="@lang('reset page')" data-toggle="tooltip" data-placement="left">
        <i class="fa-solid fa-arrows-rotate"></i></button>

    <button  id="undo_last_action" class='btn-undo btn btn-secondary shadow' title="@lang('undo last action')" data-toggle="tooltip" data-placement="left">
        <i class="fa-solid fa-rotate-left"></i></button>

    @if($data[3] == true)
        <div class="alert alert-warning alert-dismissible fade show ml-4  mr-4" role="alert">
            <strong>{{__('Warning')}}! </strong>{{__('These datasets seems to be identical. If you keep only one, files, identifiers, groups, relations, etc.. will be synchronized.')}}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true"></span>
            </button>
        </div>
    @endif

{{--    citation--}}
    <div class="d-flex flex-wrap p-2 justify-content-between small">
        <div class="col-12 col-lg-6 bg-white rounded border-right">
            @php($ref = $data[0]['ref'])
            @include('yarm::ydbviews.citation.inc.citationView_single')
        </div>
        <div class="col-12 col-lg-6 bg-white rounded border-left">
            @php($ref = $data[1]['ref'])
            @include('yarm::ydbviews.citation.inc.citationView_single')
        </div>
    </div>
    <div class="d-flex flex-wrap">
{{--Form 1 --}}
        @for($i=1;$i<=2;$i++)
        <div class="w-50 p-3 col-12 col-lg-6">
            <div id="AddOrEdit" class="ref ">
                <form action="{{ action('\Yarm\Yarm\Http\Controllers\DupController@update', $data[$i-1]['ref']->id) }}" method="POST" id="ref{{ $i }}" enctype="multipart/form-data" class="AddOrEdit form-horizontal">
                @csrf
                @method('PUT')

                <h4 class="card-header rounded shadow small {{$i==2?'bg-danger_light':''}}">@lang('Last modified by:') {{$data[$i-1]['ref']->modifier->name}} @lang('on') {{$data[$i-1]['ref']->updated_at}}</h4>
                @include('yarm::ydbviews.dup_checker.forms.form')
                <input name="_ref1_id" type="text"  hidden value="{{$data[($i==1?0:1)]['ref']->id}}">
                <input name="_ref2_id" type="text" hidden value="{{$data[($i==1?1:0)]['ref']->id}}">
                </form>
                @include('yarm::ydbviews.add_edit.inc.addPlace_inc')
            </div>
        </div>
        @endfor
    </div>
    <div class="mt-3 d-flex justify-content-center" id="submit-btn-clicked">

        <button id="save_ref1" class=' btn btn-success shadow'>{{__('Keep record left')}}</button>
        <button id="save_both" class='mr-4 ml-4 btn btn-secondary shadow'>{{__('Keep both records as none duplicates')}}</button>
        <button id="save_ref2" class=' btn btn-success shadow'>{{__('Keep record right')}}</button>

    </div>
{{--    undo action elements--}}
    <input id="undo_selector" type="text" hidden value="">
    <input id="undo_value" type="text" hidden value="">

@endsection
