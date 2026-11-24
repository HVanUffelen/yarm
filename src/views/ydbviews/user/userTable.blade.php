@extends('yarm::layouts.app')


@php
    //Todo move these ucfirst etc. to controller!!
    $TableName =ucfirst(str_replace("_"," ",$TblName));
    $TableModel =ucfirst(str_replace("_"," ",$TblModel));
    //dd($TblColNames);
@endphp
@section('content')
    <div class="container">
        <h2 style="margin-top: 12px;" class="h2 p-3 rounded-pill shadow">@lang('Admin table:') {{__($TableName)}}</h2><br>
        <div class="card col-5 mb-5">
            <div class="card-body p-2">
                <h5 class="card-title">@lang('Filter results by:')
                    <label for="search" class="sr-only font-weight-bold">{{ __('Show only results containing:') }}</label></h5>
                <input type="text" name="search" id="search" class="form-control" placeholder="{{ __('Keyword(s)') }}">
            </div>
        </div>
        <div class="row">
            @include('yarm::ydbviews.user.inc.userTable_data')
        </div>
    </div>

    <form id="tblDataForm" name="tblDataForm" class="form-horizontal">
        <div class="modal fade" id="modal" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="typeModal"></h4>
                    </div>
                    <div class="modal-body">
                        <div>
                            <input type="hidden" id="tblDataSet_id" name="tblDataSet_id" value="">
                            <input type="hidden" name="tblDataSet_ModelName" value="{{$TblModel}}">
                            @foreach ($TblColNames as $value)
                                @if ($value->Field != 'id' && $value->Field != 'enabled' && $value->Field != 'created_at' && $value->Field != 'updated_at'  && $value->Field != 'email_verified_at'&& $value->Field != 'remember_token' && $value->Field != 'password')
                                    <div class="form-group">
                                        <label for="{{$value->Field}}"
                                               class="col-sm-2 control-label">{{ucfirst(__($value->Field))}}</label>
                                        <div class="col-sm-12">
                                            <input type="text" class="form-control" id="{{$value->Field}}"
                                                   name="{{$value->Field}}" placeholder="Enter {{$value->Field}}"
                                                   value=""
                                                   maxlength="50" required="">
                                        </div>
                                    </div>
                                @endif
                                    @if ($value->Field === 'enabled')
                                        <div class="form-group">
                                            <label for="{{$value->Field}}"
                                                   class="col-sm-2 control-label">{{ucfirst(__($value->Field))}}</label>
                                            <div class="col-sm-12">
                                                <input type="checkbox" class="form-control" id="{{$value->Field}}"
                                                       name="{{$value->Field}}">
                                            </div>
                                        </div>
                                    @endif
                            @endforeach
                        </div>
                        <div>
                            <div class="form-group col-md-6">
                                <h5>@lang('Options :')</h5>
                            </div>
                            <div class="form-group col-md-12" id="language-select">
                                <label for="inputLanguage">@lang('Languages')</label>
                                <div class="input-group">
                                    <div class="col-9 px-0">
                                        <select name="language[]" id="languages-select" multiple class="custom-select full-width">
                                            @foreach ($Languages as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-3 px-0 input-group-append">
                                        <button
                                            class="all-or-none btn btn-secondary full-width">@lang('Select all')</button>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group col-md-12" id="group-select">
                                <label for="inputGroup">@lang('Groups')</label>
                                <select name="group[]" id="groups-select" multiple class="custom-select full-width">
                                    @foreach ($Groups as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group col-md-12" id="role-select">
                                <label for="inputRole">@lang('Role')</label>
                                <select name="role[]" id="roles-select" class="custom-select full-width">
                                    @foreach ($Roles4users as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('Close')</button>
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
                        <button type="button" class="btn btn-secondary" id="btn-delete-dismiss">@lang('Close')</button>
                        <button type="button" class="btn btn-danger" id="btn-delete" value="delete-item" data-table=""
                                data-id="">@lang('Disable')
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
