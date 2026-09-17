@extends('yarm::layouts.app')


@section('content')
    @if(Request::is(strtolower(config('yarm.sys_name'))  . '/search')
        || Request::is(strtolower(config('yarm.sys_name'))  . '/visualisations/selectedDataOnclick')
        || Request::is(strtolower(config('yarm.sys_name'))  . '/review/auto-checked/show')
        || strpos(Request::path(),strtolower(config('yarm.sys_name'))  . '/showSelected/') !== false)
        <form id="export-selection-form" action="{{ action('\Yarm\Yarm\Http\Controllers\ExportController@export') }}" method="GET" class="AddOrEdit form-horizontal">
        @csrf
    @endif

    @php
        $action = '';
        if (request()->path() != strtolower(config('yarm.sys_name'))  . '/search'){
        $pos1 = strpos(request()->path(), '/');
        $pos2 = strpos(request()->path(), '/', $pos1 + strlen('/'));
        $type=substr(request()->path(),$pos2+1,strlen(request()->path()));

        if (strpos(request()->path(),'api') !== false){
            $view = 'visualisations';
            $action = 'api';
        }

        else
            $view=substr(request()->path(),5,strpos(substr(request()->path(),5),'/'));

    }else{
        $type='';
        $view=substr(request()->path(),5);
    }

    @endphp

    <div class="form card">
        <h2 class="card-title">@lang('Search result')</h2>
        <div class="row">
            <div class="col-12 col-sm-7 col-md-6">
                <p>{!!$search_info['searched']!!}
                    {!!$search_info['selected']!!}</p>
                <p>{!!$search_info['criteria']!!}</p>
                @if(Request::is(strtolower(config('yarm.sys_name'))  . '/visualisations/selectedDataOnclick') || Request::is('api/selectedDataOnclick'))
                    <a href="{{ URL::previous() }}"><button type="button" class="btn btn-primary">{{ __('Go back to chart') }}</button></a>
                @endif

                @if(Request::is(strtolower(config('yarm.sys_name'))  . '/search'))
                    <a href="{{ action('\Yarm\Yarm\Http\Controllers\SearchController@searchFormRefine') }}"><button type="button" class="btn btn-primary">{{ __('Change Search') }}</button></a>
                @endif
            </div>

            <div class="col-12 mt-3 mt-sm-0 col-sm-5 col-md-6">
                <div class="card">
                    <div class="card-body p-2">
                        <h5 class="card-title">@lang('Filter results by:')
                            <label for="search" class="sr-only font-weight-bold">{{ __('Show only results containing:') }}</label></h5>
                        <input type="text" name="search" id="search" class="form-control" placeholder="{{ __('Keyword(s)') }}">
                    </div>
                </div>
                <br>
                <div class="d-inline-block keyword-search-loader "> </div>
                @if (config('bookshelf.bookshelf_present') == true && Auth()->check())
                    <a href="{{route('bookshelfForm')}}" class="btn btn-primary" style="float: right; margin-left: 5px"
                       data-toggle="tooltip" title="@lang('Go to Bookshelf')">
                        <li class="fa fa-book fa-lg"></li>
                        <span id="bookshelf-counter"
                              class="badge badge-light">{!!$search_info['bookshelf_counter']!!}</span>
                    </a>
                @endif
            </div>
        </div>
    </div>
    <div class="page-content-citation">
        @include('yarm::ydbviews.citation.citationView_Data')
    </div>

    <input type="hidden" name="hidden_page" id="hidden_page" value="1"/>
    <input type="hidden" name="type" id="type" value="{{$type}}"/>
    <input type="hidden" name="view" id="view" value="{{$view}}"/>
    <input type="hidden" name="hidden_column_name" id="hidden_column_name" value="author"/>
    <input type="hidden" name="hidden_sort_type" id="hidden_sort_type" value="asc"/>
    <input type="hidden" name="action" id="action" value="{{$action}}"/>

    <!-- The Modal -->
    <div id="imageModal" class="modalImg">
        <span class="closeImgModal">&times;</span>
        <img class="modalImg-content" id="img01">
        <div id="captionImg"></div>
    </div>
    @if(Request::is(strtolower(config('yarm.sys_name'))  . '/search')
        || Request::is(strtolower(config('yarm.sys_name'))  . '/visualisations/selectedDataOnclick')
        || strpos(Request::path(),strtolower(config('yarm.sys_name'))  . '/showSelected/') !== false)
        </form>
    @endif
@endsection
