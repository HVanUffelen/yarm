
<div class="card">
    <input type="hidden" name="redirect" id="redirect" value="{{ $redirect['redirect'] }}">
    <input type="hidden" name="pageUrl" id="pageUrl" value="{{ $redirect['pageUrl'] }}">
    <input type="hidden" name="page" id="page" value="{{ $redirect['page'] }}">
    <input type="hidden" name="backToList" id="backToList" value="{{ $redirect['backToList'] ?? null }}">
    <input type="hidden" name="new_ids" id="new_ids" value="{{ old('new_ids', '') }}">
    <div class="card-body">
        <div id="wrapper" class="wrapper book_whole ">
            <div class="form-row head">
                <div class="col-12 col-sm-4">
                    <div class="form-row">
                        <label for="id" class="col-form-label col-sm-4 font-weight-bold">{{ __('ID') }}</label>
                        <input type="text" name="id" id="id" value="{{ $ref->id }}" class="form-control col-sm-8" placeholder="{{ __('ID') }}">

                    </div>
                </div>
                <div class="col-12 col-sm-8">
                    <div class="form-row">
                        {{--we use here type_id because of type-wrapper!--}}
                        <label for="type_id" class="col-form-label col-sm-3 text-sm-center font-weight-bold">{{ __('Type') }}</label>
                        <div class="col-sm-9 p-0">
                            @if(Request::is(strtolower(config('yarm.sys_name')).'/refs/create'))
                                <select name="type_id" id="type_id" class="custom-select record-type">
                                    @foreach ($types as $value => $label)
                                        <option value="{{ $value }}" @selected((string) $value === (string) $ref->selected_type_id)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            @else
                                <select name="type_id" id="type_id" class="custom-select record-type">
                                    @foreach ($types as $value => $label)
                                        <option value="{{ $value }}" @selected((string) $value === (string) $ref->selected_type_id)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                    </div>
                </div>

            </div>
            <br><br>
            @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'author'])
            @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'translator'])
            @if (isset($showContributor))
                @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'contributor'])
            @endif
            <div class="form-row  mt-1 title">
                <label for="title" class="col-form-label col-sm-2 font-weight-bold">{{ __('Title') }}</label>
                <input type="text" name="title" id="title" value="{{ $ref->title }}" class="form-control col-sm-10" placeholder="{{ __('Title') }}" required>
            </div>
            <div class="form-row  mt-1 subtitle">
                <label for="subtitle" class="col-form-label col-sm-2 font-weight-bold">{{ __('Subtitle') }}</label>
                <input type="text" name="subtitle" id="subtitle" value="{{ $ref->subtitle }}" class="form-control col-sm-10" placeholder="{{ __('Subtitle') }}">
            </div>
            <div class="form-row  mt-1 year">
                <label for="year" class="col-form-label col-sm-2 font-weight-bold">{{ __('Year') }}</label>
                <input type="number" name="year" id="year" value="{{ $ref->year }}" class="form-control col-sm-2" placeholder="{{ __('Year numeric') }}" max="3000" required>
                <label for="comments_on_year" class="col-form-label col-sm-2 font-weight-bold">{{ __('Comments') }}</label>
                <input type="text" name="comments_on_year" id="comments_on_year" value="{{ $ref->comments_on_year }}" class="form-control col-sm-6" placeholder="{{ __('Comments on year') }}">
            </div>
            <div class="form-row mt-1 form-inline languages">
                <label for="language_target_id" class="justify-content-start col-form-label col-sm-2 font-weight-bold">{{ __('Target') }}</label>
                <div class="col-sm-4 p-0">
                    <select name="language_target_id" id="language_target_id" class="custom-select allow-clear form-control">
                        <option value="">{{ __('Choose') }}</option>
                        @foreach ($langT as $value => $label)
                            <option value="{{ $value }}" @selected((string) $value === (string) $ref->language_target_id)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <label for="language_source_id" class="col-form-label col-sm-2 text-sm-center font-weight-bold">{{ __('Source') }}</label>
                <div class="col-sm-4 p-0">
                    <select name="language_source_id" id="language_source_id" class="custom-select allow-clear form-control">
                        <option value="">{{ __('Choose') }}</option>
                        @foreach ($langS as $value => $label)
                            <option value="{{ $value }}" @selected((string) $value === (string) $ref->language_source_id)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'actor'])
            @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'composer'])
            @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'txtwriter'])
            @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'director'])
            @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'producer'])
            @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'illustrator'])
            @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'editor'])
            @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'corporate'])
            <div class="form-row mt-1 ml-0 mr-0 p-0 container">
                <label for="container" class="col-form-label col-sm-2 font-weight-bold float-left">{{ __('Container') }}</label>
                @if (auth()->user()?->autocomplete() !== 'false')
                    <input
                        type="text"
                        name="container"
                        id="container"
                        value="{{ $ref->container }}"
                        class="form-control col-sm-10 typeahead auto-container"
                        placeholder="{{ __('Container') }}..."
                        data-provide="typeahead"
                        autocomplete="container"
                        data-autocomplete-url="{{ url('containerSearch') }}"
                    >
                @else
                    <input type="text" name="container" id="container" value="{{ $ref->container }}" class="form-control col-sm-10" placeholder="{{ __('Container') }}">
                @endif
            </div>
            <div class="form-row mt-1 place">
                <label for="place" class="col-form-label col-sm-2 font-weight-bold">{{ __('Place') }}</label>
                <input type="text" name="place" id="place" value="{{ $ref->place }}" class="form-control col-sm-4" placeholder="{{ __('Place') }}">
                <label for="geo_place" class="col-form-label col-sm-1 font-weight-bold">{{ __('Map') }}</label>
                <div class="col-sm-3 p-0">
                    <select name="geo_place" id="geo_place" class="custom-select allow-clear ajax-place-select form-control" data-autocomplete-url="{{ url('placeSearch') }}">
                        <option value="">{{ __('Choose place') }}</option>
                        @foreach ($geo_places as $value => $label)
                            <option value="{{ $value }}" @selected((string) $value === (string) $ref->selected_geo_place)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <a href="javascript:void(0)" class="btn btn-success float-right ml-auto create-new-place " data-place-target="#geo_place"
                   title="@lang('add place')" data-toggle="tooltip" data-placement="bottom">
                    <i class="fa-solid fa-location-crosshairs"></i></a>
            </div>
            <div class="form-row mt-1 publisher">
                <label for="publisher" class="col-form-label col-sm-2 font-weight-bold">{{ __('Publisher') }}</label>
                <input type="text" name="publisher" id="publisher" value="{{ $ref->publisher }}" class="form-control col-sm-7" placeholder="{{ __('Publisher') }}">
                <label for="edition" class="col-form-label col-sm-2 text-sm-center font-weight-bold">{{ __('Edition') }}</label>
                <input type="text" name="edition" id="edition" value="{{ $ref->edition }}" class="form-control col-sm-1" placeholder="{{ __('Edition') }}">
            </div>
            @include('yarm::extensions.slot', [
                'slot' => 'reference.form.publisher.after',
                'formMode' => Request::is(strtolower(config('yarm.sys_name')).'/refs/create') ? 'create' : 'edit',
            ])
            <div class="form-row mt-1 physical_description">
                <label for="physical_description" class="col-form-label col-sm-2 font-weight-bold">{{ __('Description') }}</label>
                <input type="text" name="physical_description" id="physical_description" value="{{ $ref->physical_description }}" class="form-control col-sm-10" placeholder="{{ __('Physical description') }}">
            </div>
            <div class="form-row mt-1 comments_on_publication">
                <label for="comments_on_publication" class="col-form-label col-sm-2 font-weight-bold">{{ __('Comments') }}</label>
                <input type="text" name="comments_on_publication" id="comments_on_publication" value="{{ $ref->comments_on_publication }}" class="form-control col-sm-10" placeholder="{{ __('Comments on Publication') }}">
            </div>
            <div class="form-row mt-1 volume">
                <label for="volume" class="col-form-label col-sm-2 font-weight-bold">{{ __('Volume') }}</label>
                <input type="text" name="volume" id="volume" value="{{ $ref->volume }}" class="form-control col-sm-3" placeholder="{{ __('Volume') }}">
                <label for="issue" class="col-form-label col-sm-1 text-sm-center font-weight-bold">{{ __('Issue') }}</label>
                <input type="text" name="issue" id="issue" value="{{ $ref->issue }}" class="form-control col-sm-2" placeholder="{{ __('Issue c.q. Date') }}">
                <label for="pages" class="col-form-label col-sm-2 text-sm-center font-weight-bold">{{ __('Page') }}</label>
                <input type="text" name="pages" id="pages" value="{{ $ref->pages }}" class="form-control col-sm-2" placeholder="{{ __('Page(s)') }}">
            </div>
            <div class="form-row mt-1 series">
                <label for="series_title" class="col-form-label col-sm-2 font-weight-bold">{{ __('Series title') }}</label>
                <input type="text" name="series_title" id="series_title" value="{{ $ref->series_title }}" class="form-control col-sm-4" placeholder="{{ __('Series title') }}">
                <label for="series_volume" class="col-form-label col-sm-1 text-sm-center font-weight-bold">{{ __('Vol.') }}</label>
                <input type="text" name="series_volume" id="series_volume" value="{{ $ref->series_volume }}" class="form-control col-sm-3" placeholder="{{ __('Series volume') }}">
                <label for="series_issue" class="col-form-label col-sm-1 text-sm-center font-weight-bold">{{ __('Issue') }}</label>
                <input type="text" name="series_issue" id="series_issue" value="{{ $ref->series_issue }}" class="form-control col-sm-1" placeholder="{{ __('Series issue') }}">
            </div>
            <div class="form-row mt-1 issue">
                <label for="issue_title" class="col-form-label col-sm-2 font-weight-bold">{{ __('Issue title') }}</label>
                <input type="text" name="issue_title" id="issue_title" value="{{ $ref->issue_title }}" class="form-control col-sm-10" placeholder="{{ __('Issue title') }}">
            </div>


            <div class="form-row mt-1 title_o">
                <label for="orig_title" class="col-form-label col-sm-2 font-weight-bold">{{ __('Title Original') }}</label>
                <input type="text" name="orig_title" id="orig_title" value="{{ $ref->orig_title }}" class="form-control col-sm-7" placeholder="{{ __('Title Original') }}">
                <label for="year_original_title" class="col-form-label col-sm-1 text-sm-center font-weight-bold">{{ __('Year') }}</label>
                <input type="number" name="year_original_title" id="year_original_title" value="{{ $ref->year_original_title }}" class="form-control col-sm-2" placeholder="{{ __('Year') }}">
            </div>

            <div class="form-row mt-1 publisher_original_title">
                <label for="publisher_original_title" class="col-form-label col-sm-2 font-weight-bold">{{ __('Publisher_original_title') }}</label>
                <input type="text" name="publisher_original_title" id="publisher_original_title" value="{{ $ref->publisher_original_title }}" class="form-control col-sm-7" placeholder="{{ __('Publisher_original_title') }}">
            </div>

            <div class="form-row mt-1 placeOriginal">
                <div class="col-12 col-xl-6 m-0 p-0 d-flex">
                    <label for="place_original_title" class="col-form-label pl-1 col-2 col-xl-4 font-weight-bold">{{ __('Place_original_title') }}</label>
                    <input type="text" name="place_original_title" id="place_original_title" value="{{ $ref->place_original_title }}" class="form-control col-10 col-xl-8" placeholder="{{ __('Place_original_title') }}">
                </div>
                <div class="col-12 col-xl-6 d-flex">
                    <label for="geo_place_original_title" class="col-form-label p-0 pt-1 col-2 font-weight-bold">{{ __('Map') }}</label>
                    <div class="col-xl-10 d-flex p-0 justify-content-between">
                        <div class="col-9 p-0">
                            <select name="geo_place_original_title" id="geo_place_original_title" class="custom-select allow-clear ajax-place-select form-control" data-autocomplete-url="{{ url('placeSearch') }}">
                                <option value="">{{ __('Choose place') }}</option>
                                @foreach ($geo_places as $value => $label)
                                    <option value="{{ $value }}" @selected((string) $value === (string) $ref->selected_geo_place_original_title)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <a href="javascript:void(0)" class="btn btn-success create-new-place " data-place-target="#geo_place_original_title"
                           title="@lang('add place')" data-toggle="tooltip" data-placement="bottom">
                            <i class="fa-solid fa-location-crosshairs"></i></a>
                    </div>
                </div>
            </div>

            @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'preface_postface'])

            <div class="form-row mt-1 comments_on_preface_postface">
                <label for="comments_on_preface_postface" class="col-form-label col-sm-2 font-weight-bold">{{ __('Comm. p&p') }}</label>
                <input type="text" name="comments_on_preface_postface" id="comments_on_preface_postface" value="{{ $ref->comments_on_preface_postface }}" class="form-control col-sm-10" placeholder="{{ __('Comments on preface & postface') }}">
            </div>
            <div class="form-row mt-1 comments_on_translation">
                <label for="comments_on_translation" class="col-form-label col-sm-2 font-weight-bold">{{ __('Comm. transl.') }}</label>
                <input type="text" name="comments_on_translation" id="comments_on_translation" value="{{ $ref->comments_on_translation }}" class="form-control col-sm-10" placeholder="{{ __('Comments on translation') }}">
            </div>
            <div class="form-row mt-1 comments_on_illustration">
                <label for="comments_on_illustrations" class="col-form-label col-sm-2 font-weight-bold">{{ __('Comm. illustr.') }}</label>
                <input type="text" name="comments_on_illustrations" id="comments_on_illustrations" value="{{ $ref->comments_on_illustrations }}" class="form-control col-sm-10" placeholder="{{ __('Comments on illustrations') }}">
            </div>
            <div class="form-row mt-1 keywords">
                <label for="keyword_ids" class="col-form-label col-sm-2 font-weight-bold">{{ __('Keywords') }}</label>
                <div class="col-sm-9 d-flex justify-content-between p-0 m-0 keywords-inc-content">
                    <select name="keyword_ids[]" id="keyword_ids" multiple class="keyword_ids custom-select ajax-keyword-select" data-autocomplete-url="{{ url('keywordSearch') }}">
                        @foreach ($keywords as $value => $label)
                            <option value="{{ $value }}" @selected(isset($ref->keyword_ids) && count($ref->keyword_ids) > 0 && in_array($value, $ref->keyword_ids->toArray()))>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <span class="col-1"><a href="javascript:void(0)" class="float-right btn btn-success create-new-keyword"
                                       title="@lang('add new keyword')" data-toggle="tooltip" data-placement="bottom">
                     <i class="fa-solid fa-plus"></i>
                 </a></span>
            </div>
            <div class="form-row mt-1 source_library">
                <label for="source_library" class="col-form-label col-sm-2 font-weight-bold">{{ __('Source library') }}</label>
                <input type="text" name="source_library" id="source_library" value="{{ $ref->source_library }}" class="form-control col-sm-10" placeholder="{{ __('Source library') }}">
            </div>
            <div class="form-row mt-1 location">
                <label for="location" class="col-form-label col-sm-2 font-weight-bold">{{ __('location') }}</label>
                <input type="text" name="location" id="location" value="{{ $ref->location }}" class="form-control col-sm-4" placeholder="{{ __('location') }}">
                <label for="signature" class="col-form-label col-sm-2 font-weight-bold">{{ __('signature') }}</label>
                <input type="text" name="signature" id="signature" value="{{ $ref->signature }}" class="form-control col-sm-4" placeholder="{{ __('signature') }}">
            </div>
            <div class="form-row mt-2 align-items-center primary">
                <div class="col-12 col-sm-2"><span class="font-weight-bold">@lang('Library')</span></div>
                <div class="col-6 col-sm-3">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" name="primarytxt" id="primarytxt" value="1" class="custom-control-input" @checked($ref->primarytxt == 'true')>
                        <label for="primarytxt" class="custom-control-label font-weight-bold">{{ __('Primarytxt') }}</label>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" name="literature" id="literature" value="1" class="custom-control-input" @checked($ref->literature == 'true')>
                        <label for="literature" class="custom-control-label font-weight-bold">{{ __('Literaturetxt') }}</label>
                    </div>
                </div>
            </div>
            <div class="form-row mt-1 status" id="group-select">
                <label for="genre_id" class="col-form-label col-sm-2 font-weight-bold">{{ __('Genre') }}</label>
                <div class="col-sm-10 p-0">
                    <select name="genre_id" id="genre_id" class="custom-select allow-clear">
                        <option value="">{{ __('Choose genre') }}</option>
                        @foreach ($genres as $value => $label)
                            <option value="{{ $value }}" @selected((string) $value === (string) $ref->genre_id)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @if (config('yarm.groups') == true)
                <div class="form-row mt-1 status" id="group-select">
                    <label for="group_ids" class="col-form-label col-sm-2 font-weight-bold">{{ __('Groups') }}</label>
                    <div class="col-sm-10 p-0">
                        <select name="group_ids[]" id="group_ids" multiple class="custom-select">
                            @php($selectedGroupIds = isset($ref->group_ids) && count($ref->group_ids) > 0 ? collect($ref->group_ids)->map(fn($id) => (string) $id)->toArray() : [])
                            @foreach ($groups as $value => $label)
                                <option value="{{ $value }}" @selected(in_array((string) $value, $selectedGroupIds, true))>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endif
            <div class="form-row mt-1 status">
                <label for="status_id" class="col-form-label col-sm-2 font-weight-bold">{{ __('Statuse') }}</label>
                <div class="col-sm-4 p-0">
                    <select name="status_id" id="status_id" class="custom-select">
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected((string) $value === (string) $ref->status_id)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>
</div>

@if (config('yarm.upload_files') == true)
    @include('yarm::ydbviews.add_edit.inc.files_inc')
@endif

@include('yarm::ydbviews.add_edit.inc.ids_inc')

<div class="card mt-3">
    <h5 class="card-header">
        @lang('Notes')
        <label for="notes" class="sr-only col-form-label font-weight-bold">{{ __('Notes') }}</label>
    </h5>
    <div class="card-body">
        @include('yarm::ydbviews.add_edit.inc.reference_notes')
    </div>
</div>

<div class="card mt-3">
    <h5 class="card-header">
        @lang('Possible duplicates')
        <label for="no_dups" class="sr-only col-form-label font-weight-bold">{{ __('no_dups') }}</label>
    </h5>
    <div class="card-body">
        <label for="no_dups" class="col-form-label col-sm-12 font-weight-bold">{{ __("Exclude the following ID's") }}</label>
        <input type="text" name="no_dups" id="no_dups" value="{{ $ref->no_dups }}" class="form-control col-sm-8" placeholder="{{ __("ID's separated with '; ' !") }}">
    </div>
</div>

@if (config('yarm.parents_children') == true)
    <div class="card mt-3">
        <h5 class="card-header">@lang('Relations - Parents')</h5>
        <div class="card-body">
            <label for="parent-selectTrans" class="col-form-label col-sm-12 font-weight-bold">{{ __('Translations') }}</label>
            <select name="parenttr_id[]" id="parent-selectTrans" multiple class="custom-select add-parentTr-ajax full-width">
                @foreach ($ref->parenttr_options as $value => $label)
                    <option value="{{ $value }}" @selected(in_array($value, collect($ref->parenttr_ids ?? [])->all()))>{{ $label }}</option>
                @endforeach
            </select>
            <label for="parent-selectAdapt" class="col-form-label col-sm-12 font-weight-bold">{{ __('Adaptations') }}</label>
            <select name="parentadapt_id[]" id="parent-selectAdapt" multiple class="custom-select add-parentTr-ajax full-width">
                @foreach ($ref->parentadapt_options as $value => $label)
                    <option value="{{ $value }}" @selected(in_array($value, collect($ref->parentadapt_ids ?? [])->all()))>{{ $label }}</option>
                @endforeach
            </select>
            <label for="parent-selectPub" class="col-form-label col-sm-12 font-weight-bold">{{ __('Publications') }}</label>
            <select name="parentpub_id[]" id="parent-selectPub" multiple class="custom-select add-parentTr-ajax full-width">
                @foreach ($ref->parentpub_options as $value => $label)
                    <option value="{{ $value }}" @selected(in_array($value, collect($ref->parentpub_ids ?? [])->all()))>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="card mt-3">
        <h5 class="card-header">@lang('Relations - Children')</h5>
        <div class="card-body">
            <label for="child-selectTrans" class="col-form-label col-sm-12 font-weight-bold">{{ __('Translations') }}</label>
            <select name="childtr_id[]" id="child-selectTrans" multiple class="custom-select add-parentTr-ajax full-width">
                @foreach ($ref->childtr_options as $value => $label)
                    <option value="{{ $value }}" @selected(in_array($value, collect($ref->childtr_ids ?? [])->all()))>{{ $label }}</option>
                @endforeach
            </select>
            <label for="child-selectAdapt" class="col-form-label col-sm-12 font-weight-bold">{{ __('Adaptations') }}</label>
            <select name="childadapt_id[]" id="child-selectAdapt" multiple class="custom-select add-parentTr-ajax full-width">
                @foreach ($ref->childadapt_options as $value => $label)
                    <option value="{{ $value }}" @selected(in_array($value, collect($ref->childadapt_ids ?? [])->all()))>{{ $label }}</option>
                @endforeach
            </select>
            <label for="child-selectPub" class="col-form-label col-sm-12 font-weight-bold">{{ __('Publications') }}</label>
            <select name="childpub_id[]" id="child-selectPub" multiple class="custom-select add-parentTr-ajax full-width small">
                @foreach ($ref->childpub_options as $value => $label)
                    <option value="{{ $value }}" @selected(in_array($value, collect($ref->childpub_ids ?? [])->all()))>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
@endif

<div class="mt-3 text-center">
    <div id="language-warning-box" class="alert alert-warning text-left mb-3" style="display:none;" role="alert">
        <h6 class="font-weight-bold mb-2">{{ __('Warning') }}</h6>
        <div id="language-warning-message">{{ __('Language source and/or target missing.') }}</div>
        <div id="language-warning-secondary-note" class="mt-2" style="display:none;">
            {{ __('Set language source = language target for secondary literature.') }}
        </div>
        <div id="language-warning-primary-note" class="mt-2" style="display:none;">
            {{ __('For primary literature language source and language target should be different.') }}
        </div>
    </div>
    <button type="submit" id="save-record-button" class="float-right btn btn-primary" name="submitButton_Edit" value="{{ __('Save Record') }}">{{ __('Save Record') }}</button>
    @if (!strpos(Request::path(),'create'))
        <button type="button" class="float-left btn btn-danger" data-toggle="modal" data-target="#ConfirmDelete">{{ __('Delete Record') }}</button>
        <button type="submit" class="center-block btn btn-success" name="submitButton_Copy" value="{{ __('Copy Record') }}">{{ __('Copy Record') }}</button>
    @endif
</div>

@once
    @section('inlinejs')
        @parent
        <script>
            (function () {
                const form = document.querySelector('form.AddOrEdit');
                const saveButton = document.getElementById('save-record-button');
                const warningBox = document.getElementById('language-warning-box');
                const warningMessage = document.getElementById('language-warning-message');
                const secondaryNote = document.getElementById('language-warning-secondary-note');
                const primaryNote = document.getElementById('language-warning-primary-note');
                const sourceField = document.getElementById('language_source_id');
                const targetField = document.getElementById('language_target_id');
                const primaryField = document.getElementById('primarytxt');
                const defaultSaveLabel = @json(__('Save Record'));
                const warningSaveLabel = @json(__('Save anyway'));

                if (!form || !saveButton || !warningBox || !warningMessage || !secondaryNote || !primaryNote || !sourceField || !targetField) {
                    return;
                }

                const messages = {
                    sourceMissing: @json(__('Language source missing.')),
                    targetMissing: @json(__('Language target missing.')),
                    bothMissing: @json(__('Language source and target missing.')),
                    secondaryNote: @json(__('Set language source = language target for secondary literature.')),
                    primaryMismatch: @json(__('For primary literature language source and language target should be different.')),
                };

                const fieldValue = function (field) {
                    return ((field && typeof field.value === 'string') ? field.value : '').trim();
                };

                const evaluateWarningState = function () {
                    const sourceValue = fieldValue(sourceField);
                    const targetValue = fieldValue(targetField);
                    const sourceMissing = sourceValue === '';
                    const targetMissing = targetValue === '';
                    const isPrimary = !!(primaryField && primaryField.checked);
                    const isSecondary = !isPrimary;
                    const secondaryMismatch = isSecondary
                        && !sourceMissing
                        && !targetMissing
                        && sourceValue !== targetValue;
                    const primaryMismatch = isPrimary
                        && !sourceMissing
                        && !targetMissing
                        && sourceValue === targetValue;

                    let message = '';
                    if (sourceMissing && targetMissing) {
                        message = messages.bothMissing;
                    } else if (sourceMissing) {
                        message = messages.sourceMissing;
                    } else if (targetMissing) {
                        message = messages.targetMissing;
                    } else if (secondaryMismatch) {
                        message = messages.secondaryNote;
                    } else if (primaryMismatch) {
                        message = messages.primaryMismatch;
                    }

                    return {
                        isPrimary,
                        isSecondary,
                        secondaryMismatch,
                        primaryMismatch,
                        hasWarning: sourceMissing || targetMissing || secondaryMismatch || primaryMismatch,
                        message,
                    };
                };

                const applyButtonState = function (state) {
                    if (state.hasWarning) {
                        saveButton.textContent = warningSaveLabel;
                        saveButton.value = warningSaveLabel;
                    } else {
                        saveButton.textContent = defaultSaveLabel;
                        saveButton.value = defaultSaveLabel;
                    }
                };

                const updateWarningState = function () {
                    const state = evaluateWarningState();
                    applyButtonState(state);

                    if (!state.hasWarning) {
                        warningBox.style.display = 'none';
                        secondaryNote.style.display = 'none';
                        primaryNote.style.display = 'none';
                        return false;
                    }

                    warningMessage.textContent = state.message;
                    secondaryNote.style.display = (state.isSecondary && state.message !== messages.secondaryNote) ? 'block' : 'none';
                    primaryNote.style.display = (state.isPrimary && state.message !== messages.primaryMismatch) ? 'block' : 'none';
                    warningBox.style.display = 'block';
                    return true;
                };

                let lastStateSignature = '';
                const syncWarningState = function () {
                    const state = evaluateWarningState();
                    const signature = JSON.stringify([
                        state.isPrimary,
                        state.hasWarning,
                        state.message
                    ]);

                    if (signature === lastStateSignature) {
                        return;
                    }

                    lastStateSignature = signature;
                    updateWarningState();
                };

                const refreshWarningState = function () {
                    window.setTimeout(function () {
                        updateWarningState();
                    }, 0);
                };

                form.addEventListener('change', function (event) {
                    refreshWarningState();
                }, true);
                form.addEventListener('input', function (event) {
                    refreshWarningState();
                }, true);
                form.addEventListener('click', function (event) {
                    refreshWarningState();
                }, true);

                updateWarningState();
                window.setTimeout(updateWarningState, 0);
                window.setTimeout(updateWarningState, 200);
                window.setInterval(syncWarningState, 250);
            })();
        </script>
    @endsection
@endonce
