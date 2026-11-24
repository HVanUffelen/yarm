@php
$ref = ($i == 1) ? $data[0]['ref'] : $data[1]['ref'];
$ref1 = $ref;
$ref2 = ($i == 1) ? $data[1]['ref'] : $data[0]['ref'];

$names = ($i == 1) ? $data[0]['names'] : $data[1]['names'];
$names1 = $names;
$names2 = ($i == 1) ? $data[1]['names'] : $data[0]['names'];

$identifiers = ($i == 1) ? $data[0]['identifiers'] : $data[1]['identifiers'];
$identifiers1 = $identifiers;
$identifier2 = ($i == 1) ? $data[1]['identifiers'] : $data[0]['identifiers'];

$files = ($i == 1) ? $data[0]['files'] : $data[1]['files'];
$files1 = $files;
$files2 = ($i == 1) ? $data[1]['files'] : $data[0]['files'];

$groups = ($i == 1) ? $data[0]['groups'] : $data[1]['groups'];
$langT = ($i == 1) ? $data[0]['langT'] : $data[1]['langT'];
$langS = ($i == 1) ? $data[0]['langS'] : $data[1]['langS'];
$types = ($i == 1) ? $data[0]['types'] : $data[1]['types'];
$licenses = ($i == 1) ? $data[0]['licenses'] : $data[1]['licenses'];
$id_types = ($i == 1) ? $data[0]['id_types'] : $data[1]['id_types'];

$redirect = $data[0]['redirect'];
$genres = $data[0]['genres'];
$statuses = $data[0]['statuses'];
$geo_places = $data[0]['geo_places'];
@endphp

<div class="card shadow {{ $i == 2 ? 'bg-light' : '' }}">
    <input type="hidden" name="redirect" id="redirect" value="{{ $redirect['redirect'] }}">
    <input type="hidden" name="pageUrl" id="pageUrl" value="{{ $redirect['pageUrl'] }}">
    <input type="hidden" name="page" id="page" value="{{ $redirect['page'] }}">
    <input type="hidden" name="new_ids" id="new_ids" value="">
    <div class="card-body">
        <div id="wrapper" class="wrapper book_whole ">
            <div class="form-row head">
                <div class="col-12 col-sm-6">
                    <div class="row">
                        <label for="id" class="col-form-label col-sm-4 font-weight-bold">ID</label>
                        <input type="text" name="id" id="id" value="{{ $ref1->id }}" class="form-control col-sm-8" placeholder="*****">
                    </div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="form-row">
                        <label for="type_id" class="col-form-label col-sm-3 text-sm-center font-weight-bold">{{ __('Type') }}</label>
                        <div class="col-sm-5 p-0">
                            <select name="type_id" id="type_id" class="custom-select record-type">
                                @foreach ($types as $value => $label)
                                    <option value="{{ $value }}" @selected((string) $value === (string) $ref1->selected_type_id)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'author'])
            @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'translator'])

            <br><br>
            <div class="form-row mt-1 title">
                <label for="ref_title" class="col-form-label col-sm-2 font-weight-bold">{{ __('Title') }}</label>
                <input type="text" name="title" id="ref_title" value="{{ $ref1->title }}" class="form-control col-sm-10 movable" placeholder="{{ __('Title') }}" required>
            </div>

            <div class="form-row mt-1 subtitle">
                <label for="ref_subtitle" class="col-form-label col-sm-2 font-weight-bold">{{ __('Subtitle') }}</label>
                <input type="text" name="subtitle" id="ref_subtitle" value="{{ $ref1->subtitle }}" class="form-control col-sm-10 movable" placeholder="{{ __('Subtitle') }}">
            </div>

            <div class="form-row mt-1 year">
                <div {{ ((trim($ref1->year) != trim($ref2->year)) || (trim($ref1->comments_on_year) != trim($ref2->comments_on_year))) ? '' : 'hidden' }}>
                    <label for="ref_year" class="col-form-label col-sm-6 font-weight-bold">{{ __('Year') }}</label>
                    <input type="number" name="year" id="ref_year" value="{{ $ref1->year }}" class="form-control col-sm-6 movable" placeholder="{{ __('Year numeric') }}" max="3000" required>
                </div>
                <div {{ (trim($ref1->comments_on_year) != trim($ref2->comments_on_year)) ? '' : 'hidden' }}>
                    <label for="ref_year_comments" class="col-form-label col-sm-2 font-weight-bold">{{ __('Comments') }}</label>
                    <input type="text" name="comments_on_year" id="ref_year_comments" value="{{ $ref1->comments_on_year }}" class="form-control col-sm-6 movable" placeholder="{{ __('Comments on year') }}">
                </div>
            </div>

            <div class="form-row mt-1 form-inline languages" {{ ((trim($ref1->language_target_id) != trim($ref2->language_target_id)) || (trim($ref1->language_source_id) != trim($ref2->language_source_id))) ? '' : 'hidden' }}>
                <label for="ref_target" class="col-form-label justify-content-start col-sm-2 font-weight-bold">{{ __('Target') }}</label>
                <div class="col-sm-4 p-0">
                    <select name="language_target_id" id="ref_target" class="custom-select allow-clear form-control movable">
                        <option value="">{{ __('Choose') }}</option>
                        @foreach ($langT as $value => $label)
                            <option value="{{ $value }}" @selected((string) $value === (string) $ref1->language_target_id)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <label for="ref_source" class="col-form-label col-sm-2 text-sm-center font-weight-bold">{{ __('Source') }}</label>
                <div class="col-sm-4 p-0">
                    <select name="language_source_id" id="ref_source" class="custom-select allow-clear form-control movable">
                        <option value="">{{ __('Choose') }}</option>
                        @foreach ($langS as $value => $label)
                            <option value="{{ $value }}" @selected((string) $value === (string) $ref1->language_source_id)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div {{ ($names1['actor'] != $names2['actor']) ? '' : 'hidden' }}>
                @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'actor'])
            </div>
            <div {{ ($names1['composer'] != $names2['composer']) ? '' : 'hidden' }}>
                @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'composer'])
            </div>
            <div {{ ($names1['txtwriter'] != $names2['txtwriter']) ? '' : 'hidden' }}>
                @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'txtwriter'])
            </div>
            <div {{ ($names1['director'] != $names2['director']) ? '' : 'hidden' }}>
                @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'director'])
            </div>
            <div {{ ($names1['producer'] != $names2['producer']) ? '' : 'hidden' }}>
                @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'producer'])
            </div>
            <div {{ ($names1['illustrator'] != $names2['illustrator']) ? '' : 'hidden' }}>
                @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'illustrator'])
            </div>
            <div {{ ($names1['editor'] != $names2['editor']) ? '' : 'hidden' }}>
                @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'editor'])
            </div>
            <div {{ ($names1['corporate'] != $names2['corporate']) ? '' : 'hidden' }}>
                @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'corporate'])
            </div>

            <div class="form-row mt-1 ml-0 mr-0 p-0 container" {{ ($ref1->container != $ref2->container) ? '' : 'hidden' }}>
                <label for="ref_container" class="col-form-label col-sm-2 font-weight-bold float-left">{{ __('Container') }}</label>
                <input type="text" name="container" id="ref_container" value="{{ $ref1->container }}" class="form-control col-sm-10 movable" placeholder="{{ __('Container') }}">
            </div>
            <div class="form-row mt-1 place" {{ ($ref1->place != $ref2->place) ? '' : 'hidden' }}>
                <label for="ref_place" class="col-form-label col-sm-2 font-weight-bold">{{ __('Place') }}</label>
                <input type="text" name="place" id="ref_place" value="{{ $ref1->place }}" class="form-control col-sm-4 movable" placeholder="{{ __('Place') }}">
                <label for="ref_place_select" class="col-form-label col-sm-1 font-weight-bold">{{ __('Map') }}</label>
                <div class="col-sm-3 p-0">
                    <select name="geo_place" id="ref_place_select" class="custom-select allow-clear form-control movable">
                        <option value="">{{ __('Choose place') }}</option>
                        @foreach ($geo_places as $value => $label)
                            <option value="{{ $value }}" @selected((string) $value === (string) $ref1->selected_geo_place)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <a href="javascript:void(0)" class="btn btn-outline-success float-right ml-auto create-new-place " title="@lang('add place')" data-toggle="tooltip" data-placement="bottom">
                    <i class="fa-solid fa-location-crosshairs"></i></a>
            </div>
            <div class="form-row mt-1 publisher" {{ ((trim($ref1->publisher) != trim($ref2->publisher)) || (trim($ref1->edition) != trim($ref2->edition))) ? '' : 'hidden' }}>
                <label for="ref_publisher" class="col-form-label col-sm-2 font-weight-bold">{{ __('Publisher') }}</label>
                <input type="text" name="publisher" id="ref_publisher" value="{{ $ref1->publisher }}" class="form-control col-sm-7 movable" placeholder="{{ __('Publisher') }}">
                <label for="ref_edition" class="col-form-label col-sm-2 text-sm-center font-weight-bold">{{ __('Edition') }}</label>
                <input type="text" name="edition" id="ref_edition" value="{{ $ref1->edition }}" class="form-control col-sm-1 movable" placeholder="{{ __('Edition') }}">
            </div>
            @include('yarm::extensions.slot', [
                'slot' => 'reference.form.publisher.after',
                'formMode' => 'duplicate-review',
            ])
            <div class="form-row mt-1 physical_description" {{ (trim($ref1->physical_description) != trim($ref2->physical_description)) ? '' : 'hidden' }}>
                <label for="ref_physi_desc" class="col-form-label col-sm-2 font-weight-bold">{{ __('Description') }}</label>
                <input type="text" name="physical_description" id="ref_physi_desc" value="{{ $ref1->physical_description }}" class="form-control col-sm-10 movable" placeholder="{{ __('Physical description') }}">
            </div>
            <div class="form-row mt-1 comments_on_publication" {{ (trim($ref1->comments_on_publication) != trim($ref2->comments_on_publication)) ? '' : 'hidden' }}>
                <label for="ref_com_on_pub" class="col-form-label col-sm-2 font-weight-bold">{{ __('Comments') }}</label>
                <input type="text" name="comments_on_publication" id="ref_com_on_pub" value="{{ $ref1->comments_on_publication }}" class="form-control col-sm-10 movable" placeholder="{{ __('Comments on Publication') }}">
            </div>
            <div class="form-row mt-1 volume" {{ ((trim($ref1->volume) != trim($ref2->volume)) || (trim($ref1->issue) != trim($ref2->issue)) || (trim($ref1->pages) != trim($ref2->pages))) ? '' : 'hidden' }}>
                <label for="ref_volume" class="col-form-label col-sm-2 font-weight-bold">{{ __('Volume') }}</label>
                <input type="text" name="volume" id="ref_volume" value="{{ $ref1->volume }}" class="form-control col-sm-3 movable" placeholder="{{ __('Volume') }}">
                <label for="ref_issue" class="col-form-label col-sm-1 text-sm-center font-weight-bold">{{ __('Issue') }}</label>
                <input type="text" name="issue" id="ref_issue" value="{{ $ref1->issue }}" class="form-control col-sm-2 movable" placeholder="{{ __('Issue c.q. Date') }}">
                <label for="ref_pages" class="col-form-label col-sm-2 text-sm-center font-weight-bold">{{ __('Page') }}</label>
                <input type="text" name="pages" id="ref_pages" value="{{ $ref1->pages }}" class="form-control col-sm-2 movable" placeholder="{{ __('Page(s)') }}">
            </div>
            <div class="form-row mt-1 series" {{ ((trim($ref1->series_title) != trim($ref2->series_title)) || (trim($ref1->series_volume) != trim($ref2->series_volume)) || (trim($ref1->series_issue) != trim($ref2->series_issue))) ? '' : 'hidden' }}>
                <label for="ref_series_tit" class="col-form-label col-sm-2 font-weight-bold">{{ __('Series title') }}</label>
                <input type="text" name="series_title" id="ref_series_tit" value="{{ $ref1->series_title }}" class="form-control col-sm-4 movable" placeholder="{{ __('Series title') }}">
                <label for="ref_series_vol" class="col-form-label col-sm-1 text-sm-center font-weight-bold">{{ __('Vol.') }}</label>
                <input type="text" name="series_volume" id="ref_series_vol" value="{{ $ref1->series_volume }}" class="form-control col-sm-3 movable" placeholder="{{ __('Series volume') }}">
                <label for="ref_series_issue" class="col-form-label col-sm-1 text-sm-center font-weight-bold">{{ __('Issue') }}</label>
                <input type="text" name="series_issue" id="ref_series_issue" value="{{ $ref1->series_issue }}" class="form-control col-sm-1 movable" placeholder="{{ __('Series issue') }}">
            </div>
            <div class="form-row mt-1 issue" {{ (trim($ref1->issue_title) != trim($ref2->issue_title)) ? '' : 'hidden' }}>
                <label for="ref_issue_title" class="col-form-label col-sm-2 font-weight-bold">{{ __('Issue title') }}</label>
                <input type="text" name="issue_title" id="ref_issue_title" value="{{ $ref1->issue_title }}" class="form-control col-sm-10 movable" placeholder="{{ __('Issue title') }}">
            </div>
            <div class="form-row mt-1 title_o" {{ ((trim($ref1->orig_title) != trim($ref2->orig_title)) || (trim($ref1->year_original_title) != trim($ref2->year_original_title))) ? '' : 'hidden' }}>
                <label for="ref_orig_title" class="col-form-label col-sm-2 font-weight-bold">{{ __('Title Original') }}</label>
                <input type="text" name="orig_title" id="ref_orig_title" value="{{ $ref1->orig_title }}" class="form-control col-sm-7 movable" placeholder="{{ __('Title Original') }}">
                <label for="ref_year_orig" class="col-form-label col-sm-1 text-sm-center font-weight-bold">{{ __('Year') }}</label>
                <input type="number" name="year_original_title" id="ref_year_orig" value="{{ $ref1->year_original_title }}" class="form-control col-sm-2 movable" placeholder="{{ __('Year') }}">
            </div>
            <div class="form-row mt-1 publisher_original_title" {{ (trim($ref1->publisher_original_title) != trim($ref2->publisher_original_title)) ? '' : 'hidden' }}>
                <label for="ref_pub_orig_tit" class="col-form-label col-sm-2 font-weight-bold">{{ __('Publisher_original_title') }}</label>
                <input type="text" name="publisher_original_title" id="ref_pub_orig_tit" value="{{ $ref1->publisher_original_title }}" class="form-control col-sm-7 movable" placeholder="{{ __('Publisher_original_title') }}">
            </div>
            <div class="form-row mt-1 place" {{ (trim($ref1->place_original_title) != trim($ref2->place_original_title)) ? '' : 'hidden' }}>
                <label for="ref_place_original" class="col-form-label col-sm-2 font-weight-bold">{{ __('Place_original_title') }}</label>
                <input type="text" name="place_original_title" id="ref_place_original" value="{{ $ref1->place_original_title }}" class="form-control col-sm-4 movable" placeholder="{{ __('Place_original_title') }}">
                <label for="ref_place_orig_id" class="col-form-label col-sm-1 font-weight-bold">{{ __('Map') }}</label>
                <div class="col-sm-3 p-0">
                    <select name="geo_place_original_title" id="ref_place_orig_id" class="custom-select allow-clear form-control movable">
                        <option value="">{{ __('Choose place') }}</option>
                        @foreach ($geo_places as $value => $label)
                            <option value="{{ $value }}" @selected((string) $value === (string) $ref1->selected_geo_place_original_title)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <a href="javascript:void(0)" class="btn btn-outline-success float-right ml-auto create-new-place" title="@lang('add place')" data-toggle="tooltip" data-placement="bottom">
                    <i class="fa-solid fa-location-crosshairs"></i></a>
            </div>

            <div {{ ($names1['preface_postface'] != $names2['preface_postface']) ? '' : 'hidden' }}>
                @include('yarm::ydbviews.add_edit.inc.persons_roles_inc',['role' => 'preface_postface'])
            </div>
            <div class="form-row mt-1 comments_on_preface_postface" {{ (trim($ref1->comments_on_preface_postface) != trim($ref2->comments_on_preface_postface)) ? '' : 'hidden' }}>
                <label for="ref_com_on_pre" class="col-form-label col-sm-2 font-weight-bold">{{ __('Comm. p&p') }}</label>
                <input type="text" name="comments_on_preface_postface" id="ref_com_on_pre" value="{{ $ref1->comments_on_preface_postface }}" class="form-control col-sm-10 movable" placeholder="{{ __('Comments on preface & postface') }}">
            </div>
            <div class="form-row mt-1 comments_on_translation" {{ (trim($ref1->comments_on_translation) != trim($ref2->comments_on_translation)) ? '' : 'hidden' }}>
                <label for="ref_com_on_trans" class="col-form-label col-sm-2 font-weight-bold">{{ __('Comm. transl.') }}</label>
                <input type="text" name="comments_on_translation" id="ref_com_on_trans" value="{{ $ref1->comments_on_translation }}" class="form-control col-sm-10 movable" placeholder="{{ __('Comments on translation') }}">
            </div>
            <div class="form-row mt-1 comments_on_illustration" {{ (trim($ref1->comments_on_illustrations) != trim($ref2->comments_on_illustrations)) ? '' : 'hidden' }}>
                <label for="ref_com_on_illus" class="col-form-label col-sm-2 font-weight-bold">{{ __('Comm. illustr.') }}</label>
                <input type="text" name="comments_on_illustrations" id="ref_com_on_illus" value="{{ $ref1->comments_on_illustrations }}" class="form-control col-sm-10 movable" placeholder="{{ __('Comments on illustrations') }}">
            </div>

            <div class="form-row mt-1 source_library" {{ (trim($ref1->source_library) != trim($ref2->source_library)) ? '' : 'hidden' }}>
                <label for="ref_source_lib" class="col-form-label col-sm-2 font-weight-bold">{{ __('Source library') }}</label>
                <input type="text" name="source_library" id="ref_source_lib" value="{{ $ref1->source_library }}" class="form-control col-sm-10 movable" placeholder="{{ __('Source library') }}">
            </div>
            <div class="form-row mt-1 location" {{ ((trim($ref1->location) != trim($ref2->location)) || (trim($ref1->signature) != trim($ref2->signature))) ? '' : 'hidden' }}>
                <label for="r_location" class="col-form-label col-sm-2 font-weight-bold">{{ __('location') }}</label>
                <input type="text" name="location" id="r_location" value="{{ $ref1->location }}" class="form-control col-sm-4 movable" placeholder="{{ __('location') }}">
                <label for="r_signature" class="col-form-label col-sm-2 font-weight-bold">{{ __('signature') }}</label>
                <input type="text" name="signature" id="r_signature" value="{{ $ref1->signature }}" class="form-control col-sm-4 movable" placeholder="{{ __('signature') }}">
            </div>
            <div class="form-row mt-2 align-items-center primary">
                <div class="col-12 col-sm-2"><span class="font-weight-bold">@lang('Library')</span></div>
                <div class="col-6 col-sm-3">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" name="primarytxt{{ $i }}" id="primarytxt{{ $i }}" value="1" class="custom-control-input" @checked($ref->primarytxt == 'true')>
                        <label for="primarytxt{{ $i }}" class="custom-control-label font-weight-bold">{{ __('Primarytxt') }}</label>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" name="literature{{ $i }}" id="literature{{ $i }}" value="1" class="custom-control-input" @checked($ref->literature == 'true')>
                        <label for="literature{{ $i }}" class="custom-control-label font-weight-bold">{{ __('Literaturetxt') }}</label>
                    </div>
                </div>
            </div>

            <div class="row mt-1 status" id="group-select" {{ (trim($ref1->genre_id) != trim($ref2->genre_id)) ? '' : 'hidden' }}>
                <label for="ref_genre" class="col-2 font-weight-bold">{{ __('Genre') }}</label>
                <div class="col-5 p-0">
                    <select name="genre_id" id="ref_genre" class="custom-select allow-clear movable">
                        <option value="">{{ __('Choose genre') }}</option>
                        @foreach ($genres as $value => $label)
                            <option value="{{ $value }}" @selected((string) $value === (string) $ref1->genre_id)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="genre_move{{ $i }}" class="btn text-secondary border-0" title="@lang('copy to'){{ $i == 1 ? ' ->' : ' <-' }}" data-toggle="tooltip" data-placement="bottom">
                    <i class="fa-solid fa-arrow-{{ $i == 1 ? 'right' : 'left' }}"></i></div>
            </div>

            <div class="form-row mt-1 status" {{ ($ref1->status_id != $ref2->status_id) ? '' : 'hidden' }}>
                <label for="ref_status" class="col-form-label col-sm-2 font-weight-bold">{{ __('Status') }}</label>
                <div class="col-sm-4 p-0">
                    <select name="status_id" id="ref_status" class="custom-select movable">
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected((string) $value === (string) $ref1->status_id)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="status_move{{ $i }}" class="btn text-secondary border-0" title="@lang('copy to'){{ $i == 1 ? ' ->' : ' <-' }}" data-toggle="tooltip" data-placement="bottom">
                    <i class="fa-solid fa-arrow-{{ $i == 1 ? 'right' : 'left' }}"></i></div>
            </div>
        </div>
    </div>
</div>
<div class="card mt-3 shadow {{ $i == 2 ? 'bg-light' : '' }}" {{ (trim($ref1->notes) != trim($ref2->notes)) ? '' : 'hidden' }}>
    <h5 class="card-header {{ $i == 2 ? 'bg-danger_light' : '' }}">
        @lang('Notes')
        <label for="ref_notes" class="sr-only col-form-label font-weight-bold">{{ __('Notes') }}</label>
    </h5>
    <div class="card-body">
        <textarea name="notes" id="ref_notes" class="form-control movable" placeholder="{{ __('Notes') }}" rows="8">{{ app(\Yarm\Yarm\Services\ImportNoteService::class)->forEditing((string) $ref1->notes) }}</textarea>
    </div>
</div>

<div class="card mt-3 {{ $i == 2 ? 'bg-light' : '' }}" hidden>
    <h5 class="card-header {{ $i == 2 ? 'bg-danger_light' : '' }}">
        @lang('Possible duplicates')
        <label for="refs_not_dups" class="sr-only col-form-label font-weight-bold">{{ __('no_dups') }}</label>
    </h5>
    <div class="card-body">
        <label for="refs_not_dups" class="col-form-label col-sm-12 font-weight-bold">{{ __("Exclude the following ID's") }}</label>
        <input type="text" name="no_dups" id="refs_not_dups" value="{{ $ref1->no_dups }}" class="form-control col-sm-8 movable" placeholder="{{ __("ID's separated with '; ' !") }}">
    </div>
</div>
<div hidden>
    @include('yarm::ydbviews.add_edit.inc.ids_inc')

    @if (config('yarm.parents_childern') == 'True')
        <div class="card mt-3">
            <h5 class="card-header">@lang('Relations - Parents')</h5>
            <div class="card-body">
                <label for="parent-selectTrans" class="col-form-label col-sm-12 font-weight-bold">{{ __('Translations') }}</label>
                <select name="parenttr_id[]" id="parent-selectTrans" multiple class="custom-select add-parentTr-ajax full-width">
                    @foreach ($ref->parenttr_options as $value => $label)
                        <option value="{{ $value }}" @selected(in_array($value, $ref->parenttr_ids ?? []))>{{ $label }}</option>
                    @endforeach
                </select>
                <label for="parent-selectAdapt" class="col-form-label col-sm-12 font-weight-bold">{{ __('Adaptations') }}</label>
                <select name="parentadapt_id[]" id="parent-selectAdapt" multiple class="custom-select add-parentTr-ajax full-width">
                    @foreach ($ref->parentadapt_options as $value => $label)
                        <option value="{{ $value }}" @selected(in_array($value, $ref->parentadapt_ids ?? []))>{{ $label }}</option>
                    @endforeach
                </select>
                <label for="parent-selectPub" class="col-form-label col-sm-12 font-weight-bold">{{ __('Publications') }}</label>
                <select name="parentpub_id[]" id="parent-selectPub" multiple class="custom-select add-parentTr-ajax full-width">
                    @foreach ($ref->parentpub_options as $value => $label)
                        <option value="{{ $value }}" @selected(in_array($value, $ref->parentpub_ids ?? []))>{{ $label }}</option>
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
                        <option value="{{ $value }}" @selected(in_array($value, $ref->childtr_ids ?? []))>{{ $label }}</option>
                    @endforeach
                </select>
                <label for="child-selectAdapt" class="col-form-label col-sm-12 font-weight-bold">{{ __('Adaptations') }}</label>
                <select name="childadapt_id[]" id="child-selectAdapt" multiple class="custom-select add-parentTr-ajax full-width">
                    @foreach ($ref->childadapt_options as $value => $label)
                        <option value="{{ $value }}" @selected(in_array($value, $ref->childadapt_ids ?? []))>{{ $label }}</option>
                    @endforeach
                </select>
                <label for="child-selectPub" class="col-form-label col-sm-12 font-weight-bold">{{ __('Publications') }}</label>
                <select name="childpub_id[]" id="child-selectPub" multiple class="custom-select add-parentTr-ajax full-width">
                    @foreach ($ref->childpub_options as $value => $label)
                        <option value="{{ $value }}" @selected(in_array($value, $ref->childpub_ids ?? []))>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    @endif
</div>
