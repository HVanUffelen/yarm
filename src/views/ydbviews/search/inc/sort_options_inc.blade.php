<div class="card bg-light">
    {{--Todo popover text--}}
    <div class="card-header font-weight-bold">@lang('Sort results by')
        <a title="@lang('Info')" data-placement="top" data-toggle="popover"
           data-trigger="hover"
           data-content="@lang('Sort your results by selecting the data below.')"><i
                class="fa fa-info-circle"
                style="color: grey"></i></a>
    </div>
    <div class="card-body">
        <div class="form-row form-group sort">
            <label for="sort1" class="col-auto col-sm-1 col-form-label font-weight-bold">1.</label>
            <div class="col-7 col-sm-8 p-0">
                <select name="sort1" id="sort1" class="custom-select">
                    @foreach ($sortcrits as $value => $label)
                        <option value="{{ $value }}" @selected((string) $value === (string) $sort1_value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-3 col-sm-3 form-inline">
                <div class="custom-control custom-checkbox ml-2">
                    <input type="checkbox" name="desc1" id="desc1" value="1" class="custom-control-input" @checked($desc1_value)>
                    <label for="desc1" class="custom-control-label font-weight-bold">{{ __('Desc.') }}</label>
                </div>
            </div>
        </div>
        <div class="form-row form-group sort">
            <label for="sort2" class="col-auto col-sm-1 col-form-label font-weight-bold">2.</label>
            <div class="col-7 col-sm-8 p-0">
                <select name="sort2" id="sort2" class="custom-select">
                    @foreach ($sortcrits as $value => $label)
                        <option value="{{ $value }}" @selected((string) $value === (string) $sort2_value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-3 col-sm-3 form-inline">
                <div class="custom-control custom-checkbox ml-2">
                    <input type="checkbox" name="desc2" id="desc2" value="1" class="custom-control-input" @checked($desc2_value)>
                    <label for="desc2" class="custom-control-label font-weight-bold">{{ __('Desc.') }}</label>
                </div>
            </div>
        </div>
        <div class="form-row form-group sort">
            <label for="sort3" class="col-auto col-sm-1 col-form-label font-weight-bold">3.</label>
            <div class="col-7 col-sm-8 p-0">
                <select name="sort3" id="sort3" class="custom-select">
                    @foreach ($sortcrits as $value => $label)
                        <option value="{{ $value }}" @selected((string) $value === (string) $sort3_value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-3 col-sm-3 form-inline">
                <div class="custom-control custom-checkbox ml-2">
                    <input type="checkbox" name="desc3" id="desc3" value="1" class="custom-control-input" @checked($desc3_value)>
                    <label for="desc3" class="custom-control-label font-weight-bold">{{ __('Desc.') }}</label>
                </div>
            </div>
        </div>
        <div class="form-row form-group sort">
            <label for="sort4" class="col-auto col-sm-1 col-form-label font-weight-bold">4.</label>
            <div class="col-7 col-sm-8 p-0">
                <select name="sort4" id="sort4" class="custom-select">
                    @foreach ($sortcrits as $value => $label)
                        <option value="{{ $value }}" @selected((string) $value === (string) $sort4_value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-3 col-sm-3 form-inline">
                <div class="custom-control custom-checkbox ml-2">
                    <input type="checkbox" name="desc4" id="desc4" value="1" class="custom-control-input" @checked($desc4_value)>
                    <label for="desc4" class="custom-control-label font-weight-bold">{{ __('Desc.') }}</label>
                </div>
            </div>
        </div>
        <div class="form-row form-group sort">
            <label for="sort5" class="col-auto col-sm-1 col-form-label font-weight-bold">5.</label>
            <div class="col-7 col-sm-8 p-0">
                <select name="sort5" id="sort5" class="custom-select">
                    @foreach ($sortcrits as $value => $label)
                        <option value="{{ $value }}" @selected((string) $value === (string) $sort5_value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-3 col-sm-3 form-inline">
                <div class="custom-control custom-checkbox ml-2">
                    <input type="checkbox" name="desc5" id="desc5" value="1" class="custom-control-input" @checked($desc5_value)>
                    <label for="desc5" class="custom-control-label font-weight-bold">{{ __('Desc.') }}</label>
                </div>
            </div>
        </div>
    </div>
</div>
