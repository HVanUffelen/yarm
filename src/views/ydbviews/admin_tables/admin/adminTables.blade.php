@extends('yarm::layouts.app')



@php
    $TableName =ucfirst(str_replace("_"," ",$TblName));
    $TableModel =ucfirst(str_replace("_"," ",$TblModel));
    // TODO : Search for more viable way than a giant array 'cols'
    $cols = ['id','created_at', 'export_style', 'view_style', 'updated_at', 'language', 'user_groups', 'language_target',
        'commenter_id', 'commentable_id', 'child_id', 'first_name', 'VIAF_id', 'alternative_names', 'checked', 'address', 'information',
        'xLink', 'gender', 'birth_year', 'death_year', 'WIKIDATA_id', 'WIKIDATA_image', 'nationality', 'ISNI_id', 'hidden_xLink', 'auto_success'];
    // TODO : Make column with non_required_cols and write 1 case for these
    // Give the other cols the name 'special_cols'
@endphp

@section('content')
    <div class="container">
        <h2 style="margin-top: 12px;" class="h2 p-3 rounded-pill shadow">@lang('Admin table:') {{__($TableName)}}</h2><br>
        <a href="javascript:void(0)" class="btn btn-success mb-2"
           id="create-new">@lang('Add') {{$TableModel}}</a>
        @include('yarm::ydbviews.shared.filter_box_inc')
        <div class="row ">
            <div class="col-12">
                <div class="adminContent">
                @include('yarm::ydbviews.admin_tables.inc.adminTables_data')
                </div>
            </div>
        </div>
    </div>

    <form id="tblDataForm" name="tblDataForm" class="form-horizontal">
        <div class="modal fade" id="modal" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="typeModal">@lang('Edit')</h4>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="tblDataSet_id" name="tblDataSet_id" value="">
                        <input type="hidden" name="tblDataSet_ModelName" value="{{ucfirst($TblModel)}}">
                        @foreach ($TblColNames as $value)
                            @if(!in_array($value->Field, $cols) && $value->Type != "enum('true','false')")
                                <div class="form-group">
                                    <label for="{{$value->Field}}"
                                           class=" control-label">@lang($value->Field)</label>
                                    <div class="">
                                        @if ($value->Field == 'comment')
                                            <textarea type="text" class="form-control" id="{{__($value->Field)}}"
                                                name="{{$value->Field}}" placeholder="{{__($value->Field)}}" value=""
                                                rows="5" required=""></textarea>
                                        @else
                                            <input type="text" class="form-control" id="{{__($value->Field)}}"
                                                name="{{$value->Field}}" placeholder="{{__($value->Field)}}" value=""
                                                maxlength="50" required="">
                                        @endif
                                    </div>
                                </div>
                            @elseif ($value->Field == 'VIAF_id')
                                <div class="form-group">
                                    <label for="{{$value->Field}}" class=" control-label">@lang($value->Field)</label>
                                    <div class="\ d-flex flex-row">
                                        <button id="search-VIAF" type="button" class="btn btn-primary" data-toggle="popover" data-trigger="hover"
                                        data-content="@lang('Search VIAF records by name & first_name')">
                                            <i class="fa fa-search"></i>
                                        </button>
                                        <input type="text" class="form-control mx-2" id="{{__($value->Field)}}"
                                            name="{{$value->Field}}" placeholder="{{__($value->Field)}}" value="">
                                        {{-- // TODO Lang --}}
                                        <button id="search-VIAF-data" type="button" class="btn btn-primary" data-toggle="popover" data-trigger="hover"
                                            data-content="@lang('Get VIAF data for this ID')">
                                            <i class="fa fa-tasks"></i>
                                        </button>
                                    </div>
                                    <div id="searchDataLoader" class="loader" hidden>@lang('Loading...')</div>
                                    <div id="viafSearchDataSuccess" class="alert alert-success mt-2" role="alert" hidden>
                                        <p id="viafSearchDataSuccessMessage" class="mb-0">
                                            @lang('VIAF Data fetched succesfully.')
                                        </p>
                                    </div>
                                    <div id="viafSearchDataError" class="alert alert-danger mt-2" role="alert" hidden>
                                        <p id="viafSearchDataErrorMessage" class="mb-0"></p>
                                    </div>
                                    <div id="searchLoader" class="loader" hidden>@lang('Loading...')</div>
                                    <div id="viafSearchError" class="alert alert-danger mt-2" role="alert" hidden>
                                        <p id="viafSearchErrorMessage" class="mb-0"></p>
                                    </div>
                                    <div id="wikiViafWarning" class="alert alert-warning mt-2" role="alert" hidden>
                                        <p id="wikiViafWarningMessage" class="mb-0">
                                            {{-- // TODO Lang --}}
                                            @lang("WIKIDATA's VIAF ID and the filled in VIAF ID are not the same. The VIAF ID should be WIKIDATA's VIAF ID"): <span class="font-weight-bold"></span>
                                        </p>
                                    </div>
                                    <div id="viafSearchResult" class="alert alert-info mt-2" role="alert" hidden>
                                        <p id="viafSearchResultMessage" class="mb-0">
                                            {{-- // TODO Lang --}}
                                            @lang('This is the ')<span class="font-weight-bold">{!!__('suggested')!!}</span>@lang(' VIAF ID for "')<span id="viaf-name"></span>@lang('". Please check your result ')
                                            <a id="viaf-search-link" href="#" target="_blank">@lang('here')</a>.
                                        </p>
                                    </div>
                                    <div id="viafSearchMultipleResults" class="alert alert-warning mt-2" role="alert" hidden>
                                        <p id="viafSearchMultipleResultsMessage" class="mb-0">
                                            {{-- // TODO Lang --}}
                                            @lang('There were ')<span id="results-amount" class="font-weight-bold"></span>@lang(' results found for "')<span id="search-name"></span>@lang('". Please copy the right VIAF ID from the results')
                                            <a id="viaf-search-link" href="#" target="_blank">@lang('here')</a>.
                                        </p>
                                    </div>
                                </div>
                            @elseif ($value->Field == 'WIKIDATA_id')
                                <div class="form-group">
                                    <label for="{{$value->Field}}" class=" control-label">@lang($value->Field)</label>
                                    <div class="d-flex flex-row">
                                        {{-- // TODO Lang --}}
                                        <button id="search-WIKIDATA_id" type="button" class="btn btn-primary" data-toggle="popover" data-trigger="hover"
                                            data-content="@lang('Search WIKIDATA records by name & first_name')">
                                            <i class="fa fa-search"></i>
                                        </button>
                                        <input type="text" class="form-control mx-2" id="{{__($value->Field)}}"
                                            name="{{$value->Field}}" placeholder="{{__($value->Field)}}" value="">
                                        <button id="search-WIKIDATA_image" type="button" class="btn btn-primary" data-toggle="popover" data-trigger="hover"
                                            data-content="@lang('Get WIKIDATA Image for this ID')">
                                            <i class="fa fa-image"></i>
                                        </button>
                                    </div>
                                    <div id="wikiSearchLoader" class="loader" hidden>@lang('Loading...')</div>
                                    <div id="wikiSearchError" class="alert alert-danger mt-2" role="alert" hidden>
                                        <p id="wikiSearchErrorMessage" class="mb-0"></p>
                                    </div>
                                    <div id="wikiSearchResult" class="alert alert-info mt-2" role="alert" hidden>
                                        <p id="wikiSearchResultMessage" class="mb-0">
                                            {{-- // TODO Lang --}}
                                            @lang('This is the ')<span class="font-weight-bold">{!!__('suggested')!!}</span>@lang(' WIKIDATA ID for "')<span id="wiki-name"></span>@lang('". Please check your result ')
                                            <a id="wiki-search-link" href="#" target="_blank">@lang('here')</a>.
                                        </p>
                                    </div>
                                    <div id="wikiSearchDataLoader" class="loader" hidden>@lang('Loading...')</div>
                                    <div id="wikiSearchDataSuccess" class="alert alert-success mt-2" role="alert" hidden>
                                        <p id="wikiSearchDataSuccessMessage" class="mb-0">
                                            {{-- // TODO Lang --}}
                                            @lang('WIKIDATA image fetched succesfully.')
                                        </p>
                                    </div>
                                    <div id="wikiSearchDataError" class="alert alert-danger mt-2" role="alert" hidden>
                                        <p id="wikiSearchDataErrorMessage" class="mb-0"></p>
                                    </div>
                                </div>
                            @elseif ($value->Field == 'birth_year' || $value->Field == 'death_year')
                                <div class="form-group">
                                    <label for="{{$value->Field}}" class=" control-label">@lang($value->Field)</label>
                                    <div class="">
                                        <input type="number" class="form-control" id="{{__($value->Field)}}"
                                            name="{{$value->Field}}" placeholder="{{__($value->Field)}}" value="">
                                    </div>
                                </div>
                            {{-- TODO : hidden_xlink --}}
                            @elseif ($value->Field == 'first_name' || $value->Field == 'alternative_names' || $value->Field == 'address' || $value->Field == 'WIKIDATA_image' || $value->Field == 'nationality' || $value->Field == 'ISNI_id' || $value->Field == 'hidden_xLink')
                                <div class="form-group">
                                    <label for="{{$value->Field}}" class=" control-label">@lang($value->Field)</label>
                                    <div class="">
                                        <input type="text" class="form-control" id="{{__($value->Field)}}"
                                            name="{{$value->Field}}" placeholder="{{__($value->Field)}}" value="">
                                    </div>
                                </div>
                            @elseif ($value->Field == 'xLink')
                                <label for="{{$value->Field}}" class=" control-label">@lang($value->Field)</label>
                                <div class="input-group">
                                    <div class="col-9 px-0 ">
                                        <input type="text" name="xLink_new" id="xLink_new" class="form-control" placeholder="{{ __('New xLink') }}">
                                    </div>
                                    <div class="col-3 px-0  input-group-append">
                                        <button id="new-xLink" type="button" class="btn btn-primary full-width rounded-right">
                                            @lang('Add xLink')
                                        </button>
                                    </div>
                                    <div class="col-12 px-0 mb-2">
                                        <select name="{{ $value->Field }}-select[]" id="xLinks-select" multiple class="custom-select full-width"></select>
                                    </div>
{{--                                    <div class="col-3 px-0 mb-3 input-group-append">--}}
{{--                                        <button id="select-all" type="button" class="all-or-none btn btn-secondary full-width">--}}
{{--                                            @lang('Select all')--}}
{{--                                        </button>--}}
{{--                                    </div>--}}
                                </div>
                            @elseif ($value->Field == 'gender')
                                <div class="form-group">
                                    <label for="{{$value->Field}}" class=" control-label">@lang($value->Field)</label>
                                    <select class="form-control" id="{{__($value->Field)}}"
                                        name="{{$value->Field}}" placeholder="{{__($value->Field)}}">
                                        <option value="{{null}}">@lang('Choose gender')</option>
                                        <option value="a">@lang('Female')</option>
                                        <option value="b">@lang('Male')</option>
                                        <option value="c">@Lang('Other')</option>
                                        <option value="u">@Lang('Unknown')</option>
                                    </select>
                                </div>
                            @elseif ($value->Field == 'auto_success')
                                <div class="form-group">
                                    <label for="{{$value->Field}}" class=" control-label">@lang($value->Field)</label>
                                    <select class="form-control" id="{{__($value->Field)}}"
                                        name="{{$value->Field}}" placeholder="{{__($value->Field)}}">
                                        <option value="{{null}}">@lang('Choose option')</option>
                                        <option value="true">@lang('True')</option>
                                        <option value="false">@lang('False')</option>
                                        <option value="pending">@Lang('Pending')</option>
                                    </select>
                                </div>
                            @elseif ($value->Field == 'checked')
                                <div class="form-group">
                                    <label for="{{$value->Field}}" class=" control-label">@lang($value->Field)</label>
                                    <select class="form-control" id="{{__($value->Field)}}"
                                        name="{{$value->Field}}" placeholder="{{__($value->Field)}}">
                                        <option value="{{null}}">@lang('Choose option')</option>
                                        <option value="true">@lang('True')</option>
                                        <option value="false">@lang('False')</option>
                                        <option value="auto">@Lang('Auto')</option>
                                    </select>
                                </div>
                            @elseif ($value->Field == 'information')
                                <div class="form-group">
                                    <label for="{{$value->Field}}" class=" control-label">@lang($value->Field)</label>
                                    <div class="">
                                        <textarea type="text" class="form-control" id="{{__($value->Field)}}"
                                            name="{{$value->Field}}" placeholder="{{__($value->Field)}}" value=""
                                            rows="2"></textarea>
                                    </div>
                                </div>
                                @if(strtolower($TblModel) === 'name')
                                    @include('yarm::ydbviews.names.inc.biography_fields')
                                @endif
                            @elseif($value->Field == 'language' || $value->Field == 'language_target')
                                <div class="form-group " id="group-select">
                                    <label for="inputGroup">@lang($value->Field)</label>
                                    <select name="{{ $value->Field }}-select" id="{{ $value->Field }}-select" class="custom-select full-width">
                                        @foreach ($Languages as $optionValue => $optionLabel)
                                            <option value="{{ $optionValue }}">{{ $optionLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @elseif($value->Field == 'user_groups')
                                <div class="form-group " id="group-select">
                                    <label for="inputGroup">@lang($value->Field)</label>
                                    <select name="{{ $value->Field }}-select[]" id="{{ $value->Field }}-select" multiple class="custom-select full-width">
                                        @foreach ($Groups as $optionValue => $optionLabel)
                                            <option value="{{ $optionValue }}">{{ $optionLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @elseif($value->Field == 'export_style')
                                <div class="form-group " id="group-select">
                                    <label for="inputGroup">@lang($value->Field)</label>
                                    <select name="{{ $value->Field }}-select" id="{{ $value->Field }}-select" class="custom-select full-width">
                                        @foreach ($Export_Formats as $optionValue => $optionLabel)
                                            <option value="{{ $optionValue }}">{{ $optionLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @elseif($value->Field == 'view_style')
                                <div class="form-group " id="group-select">
                                    <label for="inputGroup">@lang($value->Field)</label>
                                    <select name="{{ $value->Field }}-select" id="{{ $value->Field }}-select" class="custom-select full-width">
                                        @foreach ($View_Styles as $optionValue => $optionLabel)
                                            <option value="{{ $optionValue }}">{{ $optionLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @elseif($value->Type == "enum('true','false')" && $value->Field == 'show_auto_completion')
                                <div class="form-group">
                                    <div class="">
                                        <div class="custom-control custom-checkbox ml-2">
                                            <input type="checkbox" name="{{ $value->Field }}" id="{{ $value->Field }}" value="1" class="custom-control-input" @checked($value->Default == 'true')>
                                            <label for="{{ $value->Field }}" class="custom-control-label">{{ __('Check to enable autocomplete') }}</label>
                                        </div>
                                    </div>
                                </div>
                            @elseif($value->Type == "enum('true','false')" && $value->Field == 'show_bookshelf')
                                <div class="form-group">
                                    <div class="">
                                        <div class="custom-control custom-checkbox ml-2">
                                            <input type="checkbox" name="{{ $value->Field }}" id="{{ $value->Field }}" value="1" class="custom-control-input" @checked($value->Default == 'true')>
                                            <label for="{{ $value->Field }}" class="custom-control-label">{{ __('Check to enable bookshelf') }}</label>
                                        </div>
                                    </div>
                                </div>
                            @elseif ($value->Type == "enum('true','false')" && $value->Field != 'show_auto_completion')
                                <div class="form-group">
                                    <div class="">
                                        <div class="custom-control custom-checkbox ml-2">
                                            <input type="checkbox" name="{{ $value->Field }}" id="{{ $value->Field }}" value="1" class="custom-control-input" @checked($value->Default == 'true')>
                                            <label for="{{ $value->Field }}" class="custom-control-label">{{ __('Check to enable') }}</label>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                    <div class="error_danger">
                        <ul>
                            <div class="error_admin_tables"></div>
                        </ul>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary"
                                data-dismiss="modal">@lang('Close')</button>
                        <button type="submit" class="btn btn-primary" id="btn-save"
                                value="create-tblrow">@lang('Save changes')
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modalDelete" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="typeModalDelete"></h4>
                    </div>
                    <div class="error_danger">
                        <ul>
                            <div class="error_admin_tables"></div>
                        </ul>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary"
                                id="btn-delete-dismiss">@lang('Close')</button>
                        <button type="button" class="btn btn-danger" id="btn-delete" value="delete-item"
                                data-table=""
                                data-id="">@lang('Delete')
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <input type="hidden" name="type" id="type" value="{{$TableModel}}"/>
        <input type="hidden" name="view" id="view" value="{{'admin'}}"/>
        <input type="hidden" name="hidden_column_name" id="hidden_column_name" value="name"/>
        <input type="hidden" name="hidden_sort_type" id="hidden_sort_type" value="asc"/>
    </form>
@endsection
