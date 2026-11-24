<form id="newPersonForm" name="newPersonForm" class="form-horizontal">
    <div class="modal fade" id="modal" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="typeModal">
                        @if (Route::is('get_wikidata'))
                            @lang('Edit name')
                        @else
                            @lang('Add_Edit name')
                        @endif
                    </h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="id" value="">
                    <div class="form-group">
                        <label for="name">{{ __('Name') . ' (*)' }}</label>
                        <input type="text" name="name" id="name" class="form-control" placeholder="{{ __('Name') }}" required>
                    </div>
                    <div class="form-group">
                        <label for="first_name">{{ __('First name') }}</label>
                        <input type="text" name="first_name" id="first_name" class="form-control" placeholder="{{ __('First name') }}">
                    </div>
                    {{-- Viaf id --}}
                    <div class="form-group">
                        <label for="VIAF_id">{{ __('VIAF ID') }}</label>
                        <div class="d-flex flex-row">
                            <button id="search-VIAF" type="button" class="btn btn-primary" data-toggle="popover"
                                    data-trigger="hover"
                                    data-content="@lang('Search VIAF records by name & first_name')">
                                <i class="fa fa-search"></i>
                            </button>
                            <input type="text" name="VIAF_id" id="VIAF_id" class="form-control mx-2" placeholder="{{ __('VIAF ID') }}">
                            <button id="search-VIAF-data" type="button" class="btn btn-primary" data-toggle="popover"
                                    data-trigger="hover"
                                    data-content="@lang('Get VIAF data for this ID')">
                                <i class="fa fa-tasks"></i>
                            </button>
                        </div>
                        <div id="searchLoader" class="loader" hidden>@lang('Loading...')</div>
                        <div id="viafSearchError" class="alert alert-danger error_danger mt-2" role="alert" hidden>
                            <p id="viafSearchErrorMessage" class="mb-0"></p>
                        </div>
                        <div id="viafSearchResult" class="alert alert-info mt-2" role="alert" hidden>
                            <p id="viafSearchResultMessage" class="mb-0">
                                @lang('This is the ')<span class="font-weight-bold">@lang('suggested')</span>@lang(' VIAF ID for "')<span id="viaf-name"></span>@lang('". Please check your result ')
                                <a id="viaf-search-link" href="#" target="_blank">@lang('here')</a>.
                            </p>
                        </div>
                        <div id="viafSearchMultipleResults" class="alert alert-warning mt-2" role="alert" hidden>
                            <p id="viafSearchMultipleResultsMessage" class="mb-0">
                                @lang('There were ')<span id="results-amount" class="font-weight-bold"></span>@lang(' results found for "')<span id="search-name"></span>@lang('". Please copy the right VIAF ID from the results')
                                <a id="viaf-search-link" href="#" target="_blank">@lang('here')</a>.
                            </p>
                        </div>
                        <div id="searchDataLoader" class="loader" hidden>@lang('Loading...')</div>
                        <div id="viafSearchDataSuccess" class="alert alert-success mt-2" role="alert" hidden>
                            <p id="viafSearchDataSuccessMessage" class="mb-0">
                                @lang('VIAF Data fetched succesfully.')
                            </p>
                        </div>
                        <div id="viafSearchDataError" class="alert alert-danger error_danger mt-2" role="alert" hidden>
                            <p id="viafSearchDataErrorMessage" class="mb-0"></p>
                        </div>
                    </div>
                    {{-- Wikidata id --}}
                    <div class="form-group">
                        <label for="WIKIDATA_id">{{ __('WIKIDATA ID') }}</label>
                        <div class="d-flex flex-row">
                            <button id="search-WIKIDATA_id" type="button" class="btn btn-primary" data-toggle="popover"
                                    data-trigger="hover"
                                    data-content="@lang('Search WIKIDATA records by name & first_name')">
                                <i class="fa fa-search"></i>
                            </button>
                            <input type="text" name="WIKIDATA_id" id="WIKIDATA_id" class="form-control mx-2" placeholder="{{ __('WIKIDATA ID') }}">
                            <button id="search-WIKIDATA_image" type="button" class="btn btn-primary"
                                    data-toggle="popover" data-trigger="hover"
                                    data-content="@lang('Get WIKIDATA Image for this ID')">
                                <i class="fa fa-image"></i>
                            </button>
                        </div>
                        <div id="wikiSearchLoader" class="loader" hidden>@lang('Loading...')</div>
                        <div id="wikiSearchError" class="alert alert-danger  error_danger mt-2" role="alert" hidden>
                            <p id="wikiSearchErrorMessage" class="mb-0"></p>
                        </div>
                        <div id="wikiViafWarning" class="alert alert-warning mt-2" role="alert" hidden>
                            <p id="wikiViafWarningMessage" class="mb-0">
                                @lang("WIKIDATA's VIAF ID and the filled in VIAF ID are not the same. The VIAF ID should be WIKIDATA's VIAF ID")
                                : <span class="font-weight-bold"></span>
                            </p>
                        </div>
                        <div id="wikiGNDWarning" class="alert alert-warning mt-2" role="alert" hidden>
                            <p id="wikiGNDWarningMessage" class="mb-0">
                                @lang("WIKIDATA's GND ID and the filled in GND ID are not the same. The GND ID should be WIKIDATA's GND ID")
                                : <span class="font-weight-bold"></span>
                            </p>
                        </div>
                        <div id="wikiORCIDWarning" class="alert alert-warning mt-2" role="alert" hidden>
                            <p id="wikiORCIDWarningMessage" class="mb-0">
                                @lang("WIKIDATA's ORCID ID and the filled in ORCID ID are not the same. The ORCID ID should be WIKIDATA's ORCID ID")
                                : <span class="font-weight-bold"></span>
                            </p>
                        </div>
                        <div id="wikiSearchResult" class="alert alert-info mt-2" role="alert" hidden>
                            <p id="wikiSearchResultMessage" class="mb-0">
                                @lang('This is the ')<span class="font-weight-bold">@lang('suggested')</span>@lang(' WIKIDATA ID for "')<span id="wiki-name"></span>@lang('". Please check your result ')
                                <a id="wiki-search-link" href="#" target="_blank">@lang('here')</a>.
                            </p>
                        </div>
                        <div id="wikiSearchDataLoader" class="loader" hidden>@lang('Loading...')</div>
                        <div id="wikiSearchDataSuccess" class="alert alert-success mt-2" role="alert" hidden>
                            <p id="wikiSearchDataSuccessMessage" class="mb-0">
                                @lang('WIKIDATA image fetched succesfully.')
                            </p>
                        </div>
                        <div id="wikiSearchDataError" class="alert alert-danger mt-2 error_danger" role="alert" hidden>
                            <p id="wikiSearchDataErrorMessage" class="mb-0"></p>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="ISNI_id">{{ __('ISNI ID') }}</label>
                        <input type="text" name="ISNI_id" id="ISNI_id" class="form-control" placeholder="{{ __('ISNI ID') }}">
                    </div>
                    <div class="form-group">
                        <label for="GND_id">{{ __('GND ID') }}</label>
                        <input type="text" name="GND_id" id="GND_id" class="form-control" placeholder="{{ __('GND ID') }}">
                    </div>
                    <div class="form-group">
                        <label for="ORCID_id">{{ __('ORCID ID') }}</label>
                        <input type="text" name="ORCID_id" id="ORCID_id" class="form-control" placeholder="{{ __('ORCID ID') }}">
                    </div>
                    <div class="form-group">
                        <label for="WIKIDATA_image">{{ __('WIKIDATA image') }}</label>
                        <input type="text" name="WIKIDATA_image" id="WIKIDATA_image" class="form-control" placeholder="{{ __('WIKIDATA image') }}">
                    </div>
                    <div class="form-group">
                        <label for="alternative_names">{{ __('Alternative names') }}</label>
                        <input type="text" name="alternative_names" id="alternative_names" class="form-control" placeholder="{{ __('Alternative names') }}">
                    </div>
                    <div class="form-group">
                        <label for="xLink_new">{{ __('xLink') }}</label>
                        <div class="input-group">
                            <div class="col-9 px-0">
                                <input type="url" name="xLink_new" id="xLink_new" class="form-control" placeholder="{{ __('New xLink') }}">
                            </div>
                            <div class="col-3 px-0 input-group-append">
                                <button id="new-xLink" type="button" class="btn btn-primary full-width rounded-right">
                                    @lang('Add xLink')
                                </button>
                            </div>
                            <div class="col-12 px-0 mb-2">
                                <select name="xLink[]" id="xLinks-select" multiple class="custom-select full-width"></select>
                            </div>
                            {{--                            <div class="col-3 px-0 input-group-append">--}}
                            {{--                                <button id="select-all" type="button" class="all-or-none btn btn-secondary full-width">--}}
                            {{--                                    @lang('Delete all')--}}
                            {{--                                </button>--}}
                            {{--                            </div>--}}
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="gender">{{ __('Gender') }}</label>
                        <select class="form-control" name="gender" id="gender">
                            <option value="{{null}}">@lang('Choose gender')</option>
                            <option value="a">@lang('Female')</option>
                            <option value="b">@lang('Male')</option>
                            <option value="c">@Lang('Other')</option>
                            <option value="u">@Lang('Unknown')</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="birth_year">{{ __('Birth year') }}</label>
                        <input type="number" name="birth_year" id="birth_year" class="form-control" placeholder="{{ __('Birth year') }}">
                    </div>
                    <div class="form-group">
                        <label for="death_year">{{ __('Death year') }}</label>
                        <input type="number" name="death_year" id="death_year" class="form-control" placeholder="{{ __('Death year') }}">
                    </div>
                    <div class="form-group">
                        <label for="address">{{ __('Address') }}</label>
                        <input type="text" name="address" id="address" class="form-control" placeholder="{{ __('Address') }}">
                    </div>
                    <div class="form-group">
                        <label for="nationality">{{ __('Nationality') }}</label>
                        <input type="text" name="nationality" id="nationality" class="form-control" placeholder="{{ __('Nationality') }}">
                    </div>
                    <div class="form-group">
                        <label for="information">{{ __('Information') }}</label>
                        <textarea name="information" id="information" class="form-control" placeholder="{{ __('Information') }}" rows="2"></textarea>
                    </div>
                    @unless(Route::is('get_wikidata', 'dataCleaning_manual'))
                        @include('yarm::ydbviews.names.inc.biography_fields')
                    @endunless
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary"
                            data-dismiss="modal">@lang('Close')</button>
                    @if (Route::is('dataCleaning_manual'))
                        <button type="submit" class="btn btn-primary" id="btn-person-save"
                                value="create-tblrow">@lang('Submit')
                        </button>
                    @elseif (Route::is('get_wikidata'))
                        <button type="submit" class="btn btn-primary" id="btn-person-update"
                                value="create-tblrow">@lang('Submit')
                        </button>
                    @elseif (Route::is('get_ref_names') || Route::is('get_unchecked_ref_names'))
                        <button type="submit" class="btn btn-primary" id="btn-ref-person-update"
                                value="create-tblrow">@lang('Submit')
                        </button>
                    @else
                        <button type="submit" class="btn btn-primary" id="btn-person-add"
                                value="create-tblrow">@lang('Submit')
                        </button>
                    @endif
                    <button type="submit" class="btn btn-primary d-none" id="btn-person-add-via-keyword"
                            value="">@lang('Submit')
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
