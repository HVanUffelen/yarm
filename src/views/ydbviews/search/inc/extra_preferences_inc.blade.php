@if (auth()->user() && !auth()->user()?->isWebsite())
    <div class="form-group">
        <div class="col-sm-12 mt-2">
            <div class="custom-control custom-checkbox ml-2">
                <input type="checkbox" name="only_dups" id="only_dups" value="1" class="custom-control-input" @checked(isset($only_dups) && $only_dups == 'true')>
                <label for="only_dups" class="custom-control-label font-weight-bold">{{ __('Only with duplicates') }}</label>
            </div>
        </div>
    </div>
@endif
