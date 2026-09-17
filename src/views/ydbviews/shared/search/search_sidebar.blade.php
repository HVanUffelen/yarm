@section('sidebar')
    @php
        $user = auth()->user();
        $canManageGroups = $user
            && !$user->isWebsite()
            && ($user->groupsEnabled()->isNotEmpty() || $user->isAdmin())
            && (config('yarm.groups') == true);
        $canReviewImportedRecords = $user
            && $user->isAdmin();
        $autoCheckedCount = 0;
        $autoCheckedGroups = collect();
        $autoCheckedWithoutGroupsCount = 0;
        $autoCheckedSelectedGroupIds = collect((array) request()->input('auto_checked_group_ids', []))
            ->map(fn ($id) => (string) $id)
            ->all();
        $autoCheckedGroupScope = (string) request()->input('auto_checked_group_scope', 'all');
        if ($canReviewImportedRecords) {
            $autoCheckedQuery = \Yarm\Yarm\Models\Ref::where('status_id', 5);
            $autoCheckedCount = $autoCheckedQuery->count();
            $autoCheckedGroupIds = \Yarm\Yarm\Models\Group_ref::query()
                ->whereIn('ref_id', \Yarm\Yarm\Models\Ref::where('status_id', 5)->select('id'))
                ->pluck('group_id')
                ->unique()
                ->values()
                ->all();
            $autoCheckedGroups = \Yarm\Yarm\Models\Group::query()
                ->whereIn('id', $autoCheckedGroupIds)
                ->orderBy('name')
                ->pluck('name', 'id');
            $autoCheckedWithoutGroupsCount = \Yarm\Yarm\Models\Ref::where('status_id', 5)
                ->doesntHave('groups')
                ->count();
        }
    @endphp
    @if(Request::is('/')
            || Request::is(strtolower(config('yarm.sys_name')).'/showSelected/*')
            || Request::is(strtolower(config('yarm.sys_name')).'/search')
            || Request::is(strtolower(config('yarm.sys_name')).'/review/auto-checked/show')
            || Request::is(strtolower(config('yarm.sys_name')).'/visualisations/selectedDataOnclick'))
    {{--(config('visualizations.visualizations_present')==='True' &&--}}
        <div class="card">
            {{--Todo lang!!!--}}
            <h4 class="card-header">@lang('Select for further action')</h4>
            <div class="card-body">
                <div class="form-row form-group mb-3">
                    <div class="col-6">
                        <div class="custom-control custom-radio">
                            <input type="radio" name="selected" value="checked" id="selected-checked" class="custom-control-input" form="export-selection-form" checked>
                            <label for="selected-checked" class="custom-control-label font-weight-bold">{{ __('Individual records') }}</label>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="custom-control custom-radio">
                            <input type="radio" name="selected" value="all" id="selected-all" class="custom-control-input" form="export-selection-form">
                            <label for="selected-all" class="custom-control-label font-weight-bold">{{ __('All records') }}</label>
                        </div>
                    </div>
                </div>
                <div class="form-row form-group mb-3">
                    <div class="col-6">
                        <div class="custom-control custom-radio">
                            <input type="radio" name="select-page" value="select-page" id="select-page" class="custom-control-input" form="export-selection-form">
                            <label for="select-page" class="custom-control-label font-weight-bold">{{ __('Select all on page') }}</label>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="custom-control custom-radio">
                            <input type="radio" name="select-page" value="unselect-page" id="unselect-page" class="custom-control-input" form="export-selection-form">
                            <label for="unselect-page" class="custom-control-label font-weight-bold">{{ __('Unselect all on page') }}</label>
                        </div>
                    </div>
                </div>

            </div>
        </div>
        @can('export-ref')
            <div class="card mt-3">
                {{--Todo lang--}}
                <h4 class="card-header">@lang('Export selected') (@lang('max. ') {{config('yarm.maximum_export', 1000)}})</h4>
                <div class="card-body">

                    {{--Todo lang Todo use table formats to select--}}
                    <div class="form-row form-group citation-format mb-2">
                        <label for="cit_format" class="col-form-label col-5 font-weight-bold">{{ __('Citation format:') }}</label>
                        <div class="col-7 p-0">
                            <select name="cit_format" id="cit_format" class="custom-select" form="export-selection-form">
                                @foreach (Yarm\Yarm\Models\Style::listStyles4Selectbox() as $value => $label)
                                    <option value="{{ $value }}" @selected((string) $value === (string) Yarm\Yarm\Models\Style::setStylePreference())>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-row form-group export mb-3">
                        <label for="export_as" class="col-form-label col-5 font-weight-bold">{{ __('Export to:') }}</label>
                        <div class="col-7 p-0">
                            <select name="export_as" id="export_as" class="custom-select" form="export-selection-form">
                                @foreach (Yarm\Yarm\Models\Format::listFormats4Selectbox() as $value => $label)
                                    <option value="{{ $value }}" @selected((string) $value === (string) Yarm\Yarm\Models\Format::setFormatPreference())>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-row form-group align-items-end mb-0">
                        <input type="hidden" id="view_export" name="view_export" value="Export" form="export-selection-form">
                        {{--use empty button to prevent submit on enter!--}}
                        <button type="submit" class="btn btn-primary submit float-right" disabled style="display: none" aria-hidden="true" onclick="return false" name="Submit_export" form="export-selection-form"></button>
                        <div class="col pr-0">
                            <button type="submit" class="btn btn-primary submit float-right" form="export-selection-form">{{ __('Save/Export') }}</button>
                        </div>
                    </div>

                </div>
            </div>
        @endcan

        @if ($canManageGroups)
            <div class="card mt-3">
                {{--Todo lang--}}
                <h4 class="card-header">@lang('Show selected in group(s)') (@lang('max.') {{config('yarm.maximum_add_remove_groups', 250)}})</h4>
                <div class="card-body">
                    <div class="form-row form-group mb-3">
                        <div class="col-6">
                            <div class="custom-control custom-radio">
                                <input type="radio" name="groupaction" value="add" id="groupAdd" class="custom-control-input" checked form="export-selection-form">
                                <label for="groupAdd" class="custom-control-label font-weight-bold">{{ __('Add') }}</label>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="custom-control custom-radio">
                                <input type="radio" name="groupaction" value="remove" id="groupRemove" class="custom-control-input" form="export-selection-form">
                                <label for="groupRemove" class="custom-control-label font-weight-bold">{{ __('Remove') }}</label>
                            </div>
                        </div>
                    </div>
                    <div class="form-row form-group export mb-3">
                        <label for="group" class="col-form-label col-5 font-weight-bold">{{ __('Group: ') }}</label>
                        <div class="col-7 p-0">
                            <select name="group" id="group" class="custom-select allow-clear" form="export-selection-form">
                                <option value=""></option>
                                @foreach ($user->groupsWithNames() as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-row form-group align-items-end mb-0">
                        <input type="hidden" id="view_export" name="view_export" value="Export" form="export-selection-form">
                        {{--use empty button to prevent submit on enter!--}}
                        <button type="submit" class="btn btn-primary submit float-right" disabled style="display: none" aria-hidden="true" onclick="return false" form="export-selection-form"></button>
                        <div class="col pr-0">
                            <button type="submit" class="btn btn-primary submit float-right" name="Submit_addremove_groups" form="export-selection-form">{{ __('Add/Remove') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if ($canReviewImportedRecords)
            <div class="card mt-3">
                <h4 class="card-header">@lang('Auto-check review')</h4>
                <div class="card-body">
                    <p class="mb-3">@lang('Auto-checked records'): <strong>{{ $autoCheckedCount }}</strong></p>
                    <div class="form-group mt-3 mb-2">
                        <label for="auto_checked_group_ids" class="font-weight-bold">{{ __('Groups') }}</label>
                        <select name="auto_checked_group_ids[]"
                                id="auto_checked_group_ids"
                                class="custom-select full-width"
                                form="export-selection-form"
                                multiple>
                            @foreach ($autoCheckedGroups as $groupId => $groupName)
                                <option value="{{ $groupId }}" @selected(in_array((string) $groupId, $autoCheckedSelectedGroupIds, true))>{{ $groupName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-2">
                        <div class="custom-control custom-radio">
                            <input type="radio"
                                   name="auto_checked_group_scope"
                                   value="all"
                                   id="auto_checked_scope_all"
                                   class="custom-control-input"
                                   form="export-selection-form"
                                   @checked($autoCheckedGroupScope === 'all')>
                            <label for="auto_checked_scope_all" class="custom-control-label">
                                {{ __('All auto-checked') }}
                            </label>
                        </div>
                        <div class="custom-control custom-radio">
                            <input type="radio"
                                   name="auto_checked_group_scope"
                                   value="groups"
                                   id="auto_checked_scope_groups"
                                   class="custom-control-input"
                                   form="export-selection-form"
                                   @checked($autoCheckedGroupScope === 'groups')>
                            <label for="auto_checked_scope_groups" class="custom-control-label">
                                {{ __('Selected groups only') }}
                            </label>
                        </div>
                        <div class="custom-control custom-radio">
                            <input type="radio"
                                   name="auto_checked_group_scope"
                                   value="ungrouped"
                                   id="auto_checked_scope_ungrouped"
                                   class="custom-control-input"
                                   form="export-selection-form"
                                   @checked($autoCheckedGroupScope === 'ungrouped')>
                            <label for="auto_checked_scope_ungrouped" class="custom-control-label">
                                {{ __('Without groups only') }} ({{ $autoCheckedWithoutGroupsCount }})
                            </label>
                        </div>
                        <div class="custom-control custom-radio">
                            <input type="radio"
                                   name="auto_checked_group_scope"
                                   value="groups_and_ungrouped"
                                   id="auto_checked_scope_groups_and_ungrouped"
                                   class="custom-control-input"
                                   form="export-selection-form"
                                   @checked($autoCheckedGroupScope === 'groups_and_ungrouped')>
                            <label for="auto_checked_scope_groups_and_ungrouped" class="custom-control-label">
                                {{ __('Selected groups and without groups') }}
                            </label>
                        </div>
                    </div>
                    <button type="submit"
                            name="auto_checked_scope"
                            value="filtered"
                            class="btn btn-primary btn-block"
                            form="export-selection-form"
                            formaction="{{ route('reviewAutoCheckedShow') }}"
                            formmethod="GET">
                        {{ __('Show matching auto-checked') }}
                    </button>
                    <button type="submit"
                            class="btn btn-success btn-block mt-2"
                            form="export-selection-form"
                            formaction="{{ route('reviewAutoCheckedMarkChecked') }}"
                            formmethod="POST">
                        {{ __('Mark checked boxes as Checked') }}
                    </button>
                    <hr>
                    <button type="submit"
                            name="auto_checked_scope"
                            value="filtered"
                            class="btn btn-danger btn-block"
                            form="export-selection-form"
                            formaction="{{ route('reviewAutoCheckedMarkChecked') }}"
                            formmethod="POST"
                            onclick="return confirm('{{ __('Mark matching auto-checked records as Checked?') }}');">
                        {{ __('Mark matching as Checked') }}
                    </button>
                </div>
            </div>
        @endif

        @if ($user?->isAdmin())
            <div class="card mt-3">
                <h4 class="card-header">@lang('Admin tools')</h4>
                <div class="card-body">
                    <button type="button"
                            class="btn btn-danger btn-block"
                            data-toggle="modal"
                            data-target="#bulkDeleteConfirmationModal">
                        {{ __('Delete selected datasets') }}
                    </button>
                </div>
            </div>
        @endif
    @endif

    @if ($user?->isAdmin())
        <div class="modal fade" id="bulkDeleteConfirmationModal" tabindex="-1" role="dialog" aria-labelledby="bulkDeleteConfirmationModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="bulkDeleteConfirmationModalLabel">@lang('Delete selected datasets')</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="@lang('Close')">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        @lang('Delete selected records?')
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('Cancel')</button>
                        <button type="submit"
                                class="btn btn-danger"
                                form="export-selection-form"
                                formaction="{{ route('reviewDeleteSelected') }}"
                                formmethod="POST">
                            {{ __('Delete selected datasets') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <form id="bookshelfForm" name="bookshelfForm" class="form-horizontal">
        @csrf
        <div class="modal fade" id="bookShelfConfirmationModal" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="modalTitle"></h4>
                    </div>
                    <div class="modal-body">
                        <h1></h1>
                        <h4 id="bookshelfModalContent"></h4>
                        <input type="hidden" id="fileName">
                        <input type="hidden" id="fileID">
                        <input type="hidden" id="refID">
                        <input type="hidden" id="identifierID">
                    </div>
                    <div class="error_danger">
                        <ul>
                            <div class="error_bookshelf"></div>
                        </ul>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" id="close-bookshelf-modal"
                                data-dismiss="bookShelfConfirmationModal">@lang('Close')</button>
                        <button type="submit" class="btn btn-primary" id="btn-add-to-bookshelf"
                                value="create-bookshelf">@lang('Add')
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    <br>

    @if (!auth()->user()?->isWebsite() && config('bookshelf.bookshelf_present') == true)
        @if(!auth()->guest() && Auth()->user()->options->show_bookshelf == 'true')
                <div class="mt-3"></div>
            @include('bookshelf::inc.bookshelf_home_inc')
        @endif
    @endif
