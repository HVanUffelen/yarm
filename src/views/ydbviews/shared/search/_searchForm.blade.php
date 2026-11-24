@extends('yarm::layouts.app')

{{--Comment--}}
@section('content')
    @php
        $user = auth()->user();
        $isWebsiteUser = $user?->isWebsite() ?? false;
        $canShowGroups = config('yarm.groups') == true
            && $user
            && ($user->groupsEnabled()->isNotEmpty() || $user->isAdmin());
    @endphp

    <div id="Search" class="{{config('yarm.sys_name') . " search-form-container"}}">

        <h3>{!! __($search_form_title??'Search') !!}</h3>

        @include('yarm::ydbviews.shared.elasticsearch_missing_index_warning')

        <form method="get" action="{{route($submit_action)}}" class="AddOrRemove form-horizontal">
        @csrf

<div class="form card ids bg-white">

    <div class="row">
{{--        Info btn--}}
        <div class="col-12 col-md-12  col-xl-12">
            {{--Todo popover text--}}
            <a title="@lang('Info')" data-placement="top" data-toggle="popover"
               data-trigger="hover"
               data-content="@lang('Select where you want to search data.')"><i
                    class="fa fa-info-circle"
                    style="color: grey; float: right"></i></a>
        </div>

{{--        search in part--}}
@if (app(\Yarm\Yarm\Contracts\SearchIndex::class)->available())
            <div class="col-12 col-md-6 col-xl-6">
                <div class="form-row form-group search_in">
                    <label for="search_in" class="col-4 col-xl-3 col-form-label font-weight-bold">{{ __('Search in:') }}</label>
                    <div class="col-8 col-xl-9 p-0">
                        <select name="search_in" id="search_in" class="custom-select">
                            @foreach ($search_in as $value => $label)
                                <option value="{{ $value }}" @selected((string) $value === (string) $search_in_value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        @else
            <input type="hidden" id="search_in" name="search_in" value="metadata">
        @endif
    </div>

{{--    library part--}}
    <div class="row">
        <div class="col-12 col-md-6  col-xl-6">
            <div class="form-row form-group library">
                <label for="library" class="col-5 col-xl-4 col-form-label font-weight-bold">{{ __('Library:') }}</label>
                <div class="col-7 col-xl-8 p-0">
                    <select name="library" id="library" class="custom-select">
                        @foreach ($library as $value => $label)
                            <option value="{{ $value }}" @selected((string) $value === (string) $library_value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
{{--        show as part--}}
        <input type="hidden" id="showas" name="showas" value="bibliography">

    </div>
{{--    chart section--}}
   @yield('chart_section')


    @if ($user && !$isWebsiteUser)
        <div class="card mb-3 bg-light">
            <div class="card-header font-weight-bold">@lang('Show references')
                {{--Todo popover text--}}
                <a title="@lang('Info')" data-placement="top" data-toggle="popover"
                   data-trigger="hover"
                   data-content="@lang('Choose which references you want to see.')"><i
                        class="fa fa-info-circle"
                        style="color: grey"></i></a>

            </div>
            <div class="card-body">
                @if ($canShowGroups)
                    <div class="row">
                        @if ($user->groupsEnabled()->isNotEmpty())
                            <div class="col-12 col-xl-6">
                                <div class="form-row form-group show_GroupRecords">
                                    <div class="col-8 col-xl-9 p-0">
                                        <select name="show_GroupRecords" id="show_GroupRecords" class="custom-select">
                                            @foreach ($show_GroupRecords as $value => $label)
                                                <option value="{{ $value }}" @selected((string) $value === (string) $show_grouprecords_value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
                <div class="row">
                    @if ($user && config('yarm.groups') == true)
                        <div class="form-group">
                            <div class="col-sm-12 mt-2">
                                <div class="custom-control custom-checkbox ml-2">
                                    <input type="checkbox" name="show_own" id="show_own" value="1" class="custom-control-input" @checked($show_own == 'true')>
                                    <label for="show_own" class="custom-control-label font-weight-bold">{{ __('Only own') }}</label>
                                </div>
                            </div>
                        </div>
                    @endif
                    @if ($user && !$isWebsiteUser && (config('yarm.parent_childern') == True))
                        <div class="form-group">
                            <div class="col-sm-12 mt-2">
                                <div class="custom-control custom-checkbox ml-2">
                                    <input type="checkbox" name="parent_items" id="parent_items" value="1" class="custom-control-input" @checked($parent_items == 'true')>
                                    <label for="parent_items" class="custom-control-label font-weight-bold">{{ __('With parents') }}</label>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="col-sm-12 mt-2">
                                <div class="custom-control custom-checkbox ml-2">
                                    <input type="checkbox" name="child_items" id="child_items" value="1" class="custom-control-input" @checked($child_items == 'true')>
                                    <label for="child_items" class="custom-control-label font-weight-bold">{{ __('With children') }}</label>
                                </div>
                            </div>
                        </div>
                        @endif
                        @yield('extra_preferences')
                </div>
            </div>
        </div>
    @endif
{{--    sort options--}}
   @yield('sort_options')
{{--    used by visua if present--}}
    @yield('extra_options')

    @yield('pagination_section')

    <div class="form-row form-group inputButton mb-0">
        <div class="col-12 btn-for-loader">
            <button type="submit" class="btn btn-primary pl-5 pr-5 submit float-right shadow">{!! __('Search') . ' <i class="fa-solid fa-magnifying-glass"></i>' !!}</button>
            <div class="load-loader float-left"></div>
        </div>
    </div>
</div>
</form>
@include('yarm::ydbviews.search.inc.criteria_inc')
    </div>
@endsection
