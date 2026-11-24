<div id="crit-content-load" hidden>
    <div class="rowscrit">
            <div class="form-row criteria-input container-input">
                <div class="col-6 col-sm-3">
                    <label for="field0" class="col-form-label sr-only font-weight-bold">{{ __('Field') }}</label>
                    <select name="field0[]" id="field0" class="field0 custom-select">
                        @foreach ($fields as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                    <div class="col-6 col-sm-3">
                        <label for="criterium0" class="col-form-label sr-only font-weight-bold">{{ __('Criteria') }}</label>
                        <select name="criterium0[]" id="criterium0" class="custom-select criterium">
                            @foreach ($criteria as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                <div class="w-100 d-block d-sm-none mb-2"></div>
                <div class="col col-sm-4 col-xl-5">
                    <label for="search0" class="col-form-label sr-only font-weight-bold">{{ __('Search string') }}</label>
                    <input type="text" name="search0[]" id="search0" class="form-control" placeholder="{{ __('Search term(s)') }}">
                </div>
                <div class="col-auto col-sm-2 col-xl-1">
                        <button type="button" class="btn remove-criteria" hidden><i class="fa fa-trash fa-lg" style="color:red;"></i></button>
                </div>
            </div>
    </div>
    <div class="form-row inputButton">
        <div class="col-12">
            <button type="button" class="btn btn-success rounded add-criteria btn-sm shadow mb-2">{!! __('Add Criteria') . ' <i class="fa-solid fa-plus"></i>' !!}</button>
        </div>
    </div>
</div>
