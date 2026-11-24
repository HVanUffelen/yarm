<div class="card mb-3 border-0 shadow-sm">
    <div class="card-body p-2 d-flex flex-wrap">
        <h5 class="card-title m-auto col-6">@lang('Filter results by:')
            <label for="search" class="sr-only font-weight-bold">{{ __('Show only results containing:') }}</label>
            <span class="float-right keyword-search-loader"></span>
        </h5>
        <input type="text" name="search" id="search" class="form-control col-6 bg-light" placeholder="{{ __('keyword') . '...' }}">
    </div>
</div>
