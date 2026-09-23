@section('sidebar')
    @php
        $data=Yarm\Yarm\Http\Controllers\OptionController::loadOptions();
    @endphp

    @if (Auth()->user() == null)
        @php($access = false)
        @php($accessGroups = false)
    @else
        @php($access = true)
        @if (config('yarm.groups') == true)
            @php($accessGroups = true)
        @else
            @php($accessGroups = false)
        @endif
    @endif

    @if ($access)

        <div class="card">
            <div class="card-header">
                <h4>@lang('My Account & Settings')
                    {{--Todo popover text--}}
                    <a title="@lang('Info')" data-placement="top" data-toggle="popover"
                       data-trigger="hover"
                       data-content="@lang('Change your account settings like records per page, language, ...')"><i
                            class="fa fa-info-circle"
                            style="color: grey"></i></a>
                </h4>
            </div>

            <div class="card-body">
                <div class="row mb-1 ">
                    <div class="col-md"><h5 class="">@lang('User')</h5></div>
                </div>
                <div class="row">
                    @if(auth()->guest())
                        <div class="col-md"><span class='font-weight-bold'>@lang('Unknown')</span></div>
                    @else
                        <div class="col-md"><span class='font-weight-bold'>{{auth()->user()->name}}</span></div>
                    @endif
                    <div class="col-md id=userRole"><u>{!!$data['userRole']!!}</u></div>
                </div>
                @if(!auth()->guest())
                    <div class="row">
                        <div class="col-md"><span class='font-weight-bold'>{{auth()->user()->email}}</span></div>
                    </div>
                @endif
                <div class="row">
                    <div class="col-md mt-3"><h5>@lang('Settings')</h5></div>
                </div>
                @endif
                <div id="optionsLoader" class="loader" hidden>@lang('Loading...')</div>
                <div id="options">
                    @if ($accessGroups)
                        <div class="row">
                            <div class="col-md"><span class='font-weight-bold'>@lang('Group')</span></div>
                            <div class="col-md id=userRole">{{strtoupper($data['user_group'])}}</div>
                        </div>
                    @endif
                    @if ($access)
                        <div class="row">
                            <div class="col-md"><span class='font-weight-bold'>@lang('User language'):</span></div>
                            <div class="col-md" id="user-language-select">{!!strtoupper($data['language'])!!}</div>
                        </div>

                        <div class="row">
                            <div class="col-md"><span class='font-weight-bold'>@lang('Sort order'):</span></div>
                            <div class="col-md"
                                 id="user-sortorder">{!!str_replace(',',', ',strtoupper($data['sortorder']['value']))!!}</div>
                        </div>
                        <div class="row">
                            <div class="col-md"><span class='font-weight-bold'>@lang('Export format'):</span></div>
                            <div class="col-md" id="export_style-select">{!!$data['export_style']!!}</div>
                        </div>
                        <div class="row">
                            <div class="col-md"><span class='font-weight-bold'>@lang('Views format'):</span></div>
                            <div class="col-md" id="view_style-select">{!!$data['view_style']!!}</div>
                        </div>
                        <div class="row">
                            <div class="col-md"><span class='font-weight-bold'>@lang('Records per page'):</span></div>
                            <div class="col-md"
                                 id="user-records_per_page">{!!$data['recordPerPage']['value']!!}</div>
                        </div>
                        <div class="row">
                            <div class="col-md"><span class='font-weight-bold'>@lang('Autocompletion'):</span></div>
                            <div class="col-md"
                                 id="user-show_auto_completion">@lang($data['showAutoCompletion']['value'])</div>
                        </div>
@if (app(\Yarm\Yarm\Contracts\SearchIndex::class)->available())
                            <div class="row">
                                <div class="col-md"><span
                                        class='font-weight-bold'>@lang('Fulltext max. records'):</span></div>
                                <div class="col-md" id="max_elastic">{!!$data['max_elastic']['value']!!}</div>
                            </div>
                        @endif
                        @if(config('bookshelf.bookshelf_present') == true)
                            <div class="row">
                                <div class="col-md"><span class='font-weight-bold'>@lang('Show Bookshelf'):</span>
                                </div>
                                <div class="col-md"
                                     id="user-show_bookshelf_modal">@lang($data['showBookshelf']['value'])</div>
                            </div>
                        @endif
                        <div class="row">
                            <div class="col-md"><span class='font-weight-bold'>@lang("Show duplicates"):</span>
                            </div>
                            @php($showDupsValue = (int) ($data['show_dups']['value'] ?? 0))
                            <div class="col-md"
                                 id="user-dups_modal">{{ $showDupsValue === 0 ? __('No')
                                    : ($showDupsValue === 1 ? __('Yes (quick)')
                                    : ($showDupsValue === 2 ? __('Yes (advanced)') : __('...'))) }}</div>
                        </div>
                        @if (config('yarm.upload_files') == true)
                            <div class="row">
                                <div class="col-md"><span class='font-weight-bold'>@lang("Check PDF's"):</span></div>
                                <div class="col-md"
                                     id="user-show_checkfiles_modal">@lang($data['checkFiles']['value'])</div>
                            </div>
                        @endif
                        @if (config('yarm.viaf') == true)
                            <div class="row">
                                <div class="col-md"><span class='font-weight-bold'>@lang("New name modal"):</span></div>
                                <div class="col-md"
                                     id="user-show_modal_names_modal">@lang($data['show_modal_names']['value'])</div>
                            </div>
                        @endif

                        @can(['modify-own-options'])
                            <a href="javascript:void(0)" id="edit-options-id" data-table="Option"
                               data-id="{{$data['userId']}}"
                               class="btn btn-info pull-right">@lang('Edit')</a>
                        @endcan
                </div>

                <form id="optionsDataForm" name="optionsDataForm" class="form-horizontal">
                    <div class="modal fade" id="modal" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h4 class="modal-title" id="typeModal">@lang('My Settings')</h4>
                                </div>
                                <div class="modal-body">
                                    <div>
                                        <input type="hidden" id="tblDataSet_id" name="tblDataSet_id"
                                               value="{{$data['userId']}}">
                                        <input type="hidden" name="tblDataSet_ModelName" value="Option">
                                    </div>
                                    <div>
                                        <div class="form-group col-md-6">
                                            <h5>@lang('Settings'):</h5>
                                        </div>
                                        <div class="form-group col-md-12">

                                            <div class="input-group">
                                                @if(is_array($data['user_groups']) && array_count_values($data['user_groups']) > 1 && $accessGroups)
                                                    <div class="col-9 px-0">
                                                        <label for="groups">@lang('Group'):</label>
                                                        <select name="user_groups-select[]" id="user_groups-select" class="custom-select full-width">
                                                            @foreach ($data['user_groups'] as $value => $label)
                                                                <option value="{{ $value }}" @selected((string) $value === (string) $label)>{{ $label }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                @endif
                                                <div class="col-9 px-0">
                                                    <label for="inputLanguage">@lang('User language'):</label>
                                                    <select name="language-select" id="language-select" class="custom-select full-width">
                                                        @foreach ($data['languages'] as $value => $label)
                                                            <option value="{{ $value }}" @selected((string) $value === (string) $data['language_id'])>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-9 px-0">
                                                    <label for="inputFormat">@lang('Preferred export format')
                                                        :</label>
                                                    <select name="export_style-select" id="export_style-select" class="custom-select full-width">
                                                        @foreach ($data['export_styles'] as $value => $label)
                                                            <option value="{{ $value }}" @selected((string) $value === (string) $data['export_style_id'])>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-9 px-0">
                                                    <label for="inputStyle">@lang('View Style'):</label>
                                                    <select name="view_style-select" id="view_style-select" class="custom-select full-width">
                                                        @foreach ($data['view_styles'] as $value => $label)
                                                            <option value="{{ $value }}" @selected((string) $value === (string) $data['view_style_id'])>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                {{--At the moment we allow all users to change sortorder ['max_elastic','recordPerPage','sortorder'] --}}
@if (app(\Yarm\Yarm\Contracts\SearchIndex::class)->available())
                                                    @php($keyArray = ['recordPerPage', 'sortorder'])
                                                    <input type="hidden" id="max_elastic" name="max_elastic"
                                                           value={{config('yarm.maximum_fulltext')}}>
                                                @else
                                                    @php($keyArray = ['max_elastic','recordPerPage', 'sortorder'])
                                                @endif

                                                @foreach ($data as $key => $value)
                                                    @if(in_array($key, $keyArray))
                                                        <div class="col-9 px-0">
                                                                   <label
                                                                        for="{{$value['name'] . '-select'}}">@lang(ucfirst(str_replace('_',' ',$value['name'])))</label>
                                                                    <input type="text" class="form-control"
                                                                   id="{{$value['name']}}"
                                                                   name="{{$value['name']}}"
                                                                   placeholder="{{ __('Enter :field', ['field' => $value['name']]) }}"
                                                                   value={{$value['value']}}
                                                                       maxlength="50" required="">
                                                        </div>
                                                    @elseif ($key == "showAutoCompletion")
                                                        <div class="form-group">
                                                            <div class="col-sm-12">
                                                                <div class="custom-control custom-checkbox mt-2">
                                                                    <input type="checkbox" name="{{ $value['name'] }}_modal" id="{{ $value['name'] }}_modal" value="1" class="custom-control-input" @checked($value['value'] == 'true')>
                                                                    <label for="{{ $value['name'] }}_modal" class="custom-control-label">{{ __('Check to enable autocomplete') }}</label>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @elseif (config('bookshelf.bookshelf_present') == true && $key == "showBookshelf")
                                                        <div class="form-group">
                                                            <div class="col-sm-12">
                                                                <div class="custom-control custom-checkbox mt-2">
                                                                    <input type="checkbox" name="{{ $value['name'] }}_modal" id="{{ $value['name'] }}_modal" value="1" class="custom-control-input" @checked($value['value'] == 'true')>
                                                                    <label for="{{ $value['name'] }}_modal" class="custom-control-label">{{ __('Check to enable bookshelf') }}</label>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @elseif ($key == "checkFiles" && config('yarm.upload_files') == 'True')
                                                        <div class="form-group">
                                                            <div class="col-sm-12">
                                                                <div class="custom-control custom-checkbox mt-2">
                                                                    <input type="checkbox" name="{{ $value['name'] }}_modal" id="{{ $value['name'] }}_modal" value="1" class="custom-control-input" @checked($value['value'] == 'true')>
                                                                    <label for="{{ $value['name'] }}_modal" class="custom-control-label">{{ __('Check if PDF is readable') }}</label>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @elseif ($key == "show_modal_names")
                                                        <div class="form-group">
                                                            <div class="col-sm-12">
                                                                <div class="custom-control custom-checkbox mt-2">
                                                                    <input type="checkbox" name="{{ $value['name'] }}_modal" id="{{ $value['name'] }}_modal" value="1" class="custom-control-input" @checked($value['value'] == 'true')>
                                                                    @if (config('yarm.viaf') == 'true')
                                                                        <label for="{{ $value['name'] }}_modal" class="custom-control-label">{{ __('Show modal for new names') }}</label>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @elseif ($key == "show_dups")
                                                        @php($showDupsValue = (int) ($value['value'] ?? 0))
                                                        @php($showDupsOptions = [0 => __('No'), 1 => __('Yes (quick)'), 2 => __('Yes (adv.)')])
                                                        <div class="form-group">
                                                            <div class="col-sm-12 d-inline-block ">
                                                                <label for="{{ $value['name'] }}" class="Select-label d-table-row">{{ __('Show duplicates') . ': ' }}</label>
                                                                <select name="{{ $value['name'] }}_modal" id="{{ $value['name'] }}" class="form-control" aria-label="Show duplicates">
                                                                    @foreach ($showDupsOptions as $dupValue => $dupLabel)
                                                                        <option value="{{ $dupValue }}" @selected((int) $dupValue === (int) $showDupsValue)>{{ $dupLabel }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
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
                </form>
            </div>
        </div>
    @endif

    @if(!auth()->guest() && $data['showBookshelf']['value'] == 'true' && config('bookshelf.bookshelf_present')=='True')
        @include('bookshelf::inc.bookshelf_home_inc')
    @endif
