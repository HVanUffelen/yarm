@extends('yarm::layouts.app')


@section('content')
    @include('yarm::ydbviews.shared.new_person_modal')
    <div class="card">
        <div class="card-header">
            <h3>
                @if(Route::is('get_ref_names'))
                    @lang('All Ref names')
                    <a title="Info" data-placement="top" data-toggle="popover"
                        data-trigger="hover"
                        data-content="@lang('Here you can find all the names assigned to references that belong to groups you are in.')"><i
                            class="fa fa-info-circle"
                            style="color: grey"></i></a>
                @elseif (Route::is('get_unchecked_ref_names'))
                    @lang('Unchecked Ref names')
                    <a title="Info" data-placement="top" data-toggle="popover"
                        data-trigger="hover"
                        data-content="@lang('Here you can find all the unchecked names assigned to references that belong to groups you are in.')"><i
                            class="fa fa-info-circle"
                            style="color: grey"></i></a>
                @endif
            </h3>
        </div>
        <div class="card-body pb-0">
            <label for="search" class="sr-only font-weight-bold">{{ __('Show only results containing:') }}</label>
            <input type="text" name="search" id="search" class="form-control" placeholder="{{ __('Search by name') }}">
        </div>
        <div class="card-body">
            @include('yarm::ydbviews.names.inc.tableDataNames')
        </div>
    </div>
    @if(Route::is('get_ref_names'))
        <input type="hidden" name="type" id="type" value="{{'allRefNames'}}"/>
        <input type="hidden" name="view" id="view" value="{{'allRefNames'}}"/>
    @elseif (Route::is('get_unchecked_ref_names'))
        <input type="hidden" name="type" id="type" value="{{'allUncheckedRefNames'}}"/>
        <input type="hidden" name="view" id="view" value="{{'allUncheckedRefNames'}}"/>
    @endif
@endsection
