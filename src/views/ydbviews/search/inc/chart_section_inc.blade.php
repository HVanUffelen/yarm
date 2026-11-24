@php
    $disableField = ['disabled' => 'disabled', 'style' => 'display:none'];
    $arrayKeys = ['genre', 'keywords', 'language_source', 'language_target','status', 'literature', 'primarytxt', 'type'];
@endphp

<div class="card crit-ident mb-3 dataset-container bg-light"
     data-label-between="{{ __('between') }}"
     data-label-higher-than="{{ __('is higher than') }}"
     data-label-lower-than="{{ __('is lower than') }}"
     data-label-higher-or-equal="{{ __('higher or equal to') }}"
     data-label-lower-or-equal="{{ __('lower or equal to') }}">
    <div class="card-header font-weight-bold">@lang('Search criteria')
        {{--Todo popover text--}}
        {{--           todo lang --}}
        <a title="@lang('Info') " data-placement="top" data-toggle="popover"
           data-trigger="hover"
           data-content="@lang('Add multiple criteria to refine your search request.')  *note: All fields criteria can only be used with a search in Metadata"><i
                    class="fa fa-info-circle"
                    style="color: grey"></i></a>
    </div>

    <div class="card-body criteria" id="crit-content">
        <div class="rowscrit">
            @foreach($selector as $selvalues)
                @php
                    $keywordDisabled = $selvalues['field_value'] !== "keywords" ? 'disabled' : '';
                    $keywordDisplay = $selvalues['field_value'] !== "keywords" ? 'display:none' : '';
                @endphp
                <div class="form-row criteria-input container-input" data-type="{!! $selvalues['field_value'] !!}">
                    <div class="col-6 col-sm-3">
                        <label for="field0" class="col-form-label sr-only font-weight-bold">{{ __('Field') }}</label>
                        <select name="field0[]" id="field0" class="field0 custom-select">
                            @foreach ($fields as $value => $label)
                                <option value="{{ $value }}" @selected((string) $value === (string) $selvalues['field_value'])>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if ($selvalues['field_value'] == "year" || $selvalues['field_value'] == 'year_original_title' || $selvalues['field_value'] == 'edition')
                        <div class="col-6 col-sm-3">
                            <label for="criterium0" class="col-form-label sr-only font-weight-bold">{{ __('Criteria') }}</label>
                            <select name="criterium0[]" id="criterium0" class="custom-select criterium">
                                @foreach ($criteria_with_between_and_more as $value => $label)
                                    <option value="{{ $value }}" @selected((string) $value === (string) $selvalues['criterium_value'])>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @elseif ($selvalues['field_value'] == "literature")
                        <div class="col-6 col-sm-3">
                            <label for="criterium0" class="col-form-label sr-only font-weight-bold">{{ __('Criteria') }}</label>
                            <select name="criterium0[]" id="criterium0" class="custom-select criterium">
                                <option value="=" selected>{{ __('is equal to') }}</option>
                            </select>
                        </div>
                    @else
                        <div class="col-6 col-sm-3">
                            <label for="criterium0" class="col-form-label sr-only font-weight-bold">{{ __('Criteria') }}</label>
                            <select name="criterium0[]" id="criterium0" class="custom-select criterium">
                                @foreach ($criteria as $value => $label)
                                    <option value="{{ $value }}" @selected((string) $value === (string) $selvalues['criterium_value'])>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="w-100 d-block d-sm-none mb-2"></div>
                    <div class="col col-sm-5 col-xl-4">
                        <label for="search0" class="col-form-label input sr-only font-weight-bold">{{ __('Search string') }}</label>
                        <input type="text" name="search0[]" id="search0" value="{{ $selvalues['search_value'] }}" class="form-control input search search-term" placeholder="{{ __('Search term(s)') }}" @if(in_array($selvalues['field_value'], $arrayKeys)) disabled="disabled" style="display:none" @endif>
                        <select name="search0[]" class="custom-select select search-term genre input" @if($selvalues['field_value'] !== 'genre') disabled="disabled" style="display:none" @endif>
                            <option value="">{{ __('Choose genre') }}</option>
                            @foreach ($arrayList4SelectBoxes['genre'] as $value => $label)
                                <option value="{{ $value }}" @selected((string) $value === (string) $selvalues['search_value'])>{{ $label }}</option>
                            @endforeach
                        </select>
                        <select name="search0[]" class="custom-select search select search-term language_source input" @if($selvalues['field_value'] !== 'language_source') disabled="disabled" style="display:none" @endif>
                            <option value="">{{ __('Choose source language') }}</option>
                            @foreach ($arrayList4SelectBoxes['language'] as $value => $label)
                                <option value="{{ $value }}" @selected((string) $value === (string) $selvalues['search_value'])>{{ $label }}</option>
                            @endforeach
                        </select>
                        <select name="search0[]" class="custom-select search select search-term language_target input" @if($selvalues['field_value'] !== 'language_target') disabled="disabled" style="display:none" @endif>
                            <option value="">{{ __('Choose source language') }}</option>
                            @foreach ($arrayList4SelectBoxes['language'] as $value => $label)
                                <option value="{{ $value }}" @selected((string) $value === (string) $selvalues['search_value'])>{{ $label }}</option>
                            @endforeach
                        </select>
                        <select name="search0[]" class="custom-select search select search-term status input" @if($selvalues['field_value'] !== 'status') disabled="disabled" style="display:none" @endif>
                            <option value="">{{ __('Choose status') }}</option>
                            @foreach ($arrayList4SelectBoxes['status'] as $value => $label)
                                <option value="{{ $value }}" @selected((string) $value === (string) $selvalues['search_value'])>{{ $label }}</option>
                            @endforeach
                        </select>
                        <select name="search0[]" class="custom-select search select search-term literature input" @if($selvalues['field_value'] !== 'literature') disabled="disabled" style="display:none" @endif>
                            <option value="">{{ __('Choose ...') }}</option>
                            <option value="true" @selected((string) 'true' === (string) $selvalues['search_value'])>true</option>
                            <option value="false" @selected((string) 'false' === (string) $selvalues['search_value'])>false</option>
                        </select>
                        <select name="search0[]" class="custom-select search select search-term primarytxt input" @if($selvalues['field_value'] !== 'primarytxt') disabled="disabled" style="display:none" @endif>
                            <option value="">{{ __('Choose ...') }}</option>
                            <option value="true" @selected((string) 'true' === (string) $selvalues['search_value'])>true</option>
                            <option value="false" @selected((string) 'false' === (string) $selvalues['search_value'])>false</option>
                        </select>
                        <select name="search0[]" class="custom-select search select search-term type input" @if($selvalues['field_value'] !== 'type') disabled="disabled" style="display:none" @endif>
                            <option value="">{{ __('Choose ...') }}</option>
                            @foreach ($arrayList4SelectBoxes['type'] as $value => $label)
                                <option value="{{ $value }}" @selected((string) $value === (string) $selvalues['search_value'])>{{ $label }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="search0[]" value="{{ $selvalues['search_value'] }}" class="form-control col-10 typeahead auto-keyword auto-keyword-launch select search-term keywords input" placeholder="{{ ucfirst(__('Look for Keyword')) . '...' }}" data-provide="typeahead" autocomplete="off" data-autocomplete-url="{{ url('keywordSearch') }}" @if($selvalues['field_value'] !== 'keywords') disabled="disabled" style="display:none" @endif>
                    </div>
                    <div class="col-auto col-sm-2 col-xl-1">
                        @if(count($selector) == 1)
                            <button type="button" class="btn remove-criteria" hidden><i class="fa fa-trash fa-lg" style="color:red;"></i></button>
                        @else
                            <button type="button" class="btn remove-criteria"><i class="fa fa-trash fa-lg" style="color:red;"></i></button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <div class="form-row inputButton">
            <div class="col-12">
                <button type="button" class="btn btn-success rounded add-criteria btn-sm shadow mb-2">{!! __('Add Criteria') . ' <i class="fa-solid fa-plus"></i>' !!}</button>
            </div>
        </div>
    </div>
</div>
