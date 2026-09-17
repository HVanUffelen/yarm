<div class="card files mt-3">
    <h5 class="card-header">@lang('Files')</h5>
    <div class="card-body">
        <div class="rowsf">
            @foreach($files as $file)
                <div class="row no-gutters file-input mb-3 pb-3">
                    <div class="col-10 col-lg-11">
                        <div class="form-row">
                            <div class="col-12">
                                <div class="custom-file">
                                    <input type="file" name="file[]" id="f_{{ $loop->iteration }}" class="custom-file-input">
                                    <label for="f_{{ $loop->iteration }}" class="custom-file-label text-truncate">{{ __($file['name']) }}</label>
                                </div>
                            </div>
                            <div class="w-100 d-block d-xl-none"></div>
                            @if (config('phaidra.phaidra_present') == true )
                                @include('phaidra::files.inc.r4phaidraCBX')
                            @endif
                            <div class="w-100 d-block d-xl-none"></div>
                            <div class="col-12 col-xl-9 file-license mt-2">
                                <select name="f_licenses[]" id="license_id_{{ $loop->iteration }}" class="custom-select file-license file-license-custom">
                                    @foreach ($licenses as $value => $label)
                                        <option value="{{ $value }}" @selected((string) $value === (string) $file['license_id'])>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <label for="license_id_{{ $loop->iteration }}" class="col-form-label sr-only font-weight-bold">File License</label>
                            </div>

                            <div class="w-100 d-block d-xl-none"></div>
                            <div class="col-12 form-inline id-comment  ">
                                <label for="fc_{{ $loop->iteration }}" class="col-form-label mt-2 col-12 col-sm-3 col-xl-2 font-weight-bold">{{ __('Comments') }}</label>
                                <textarea name="f_comment[]" id="fc_{{ $loop->iteration }}" class="form-control mt-2 col-12 col-sm-9 col-xl-10" placeholder="{{ __('Comments') }}" rows="1">{{ $file['comment'] }}</textarea>
                                <input type="hidden" name="f_id[]" value="{{ $file->id }}">
                            </div>
                        </div>
                    </div>
                    <div class="col-2 col-lg-1">
                        @if(count($files) == 1)
                            <button type="button" class="btn remove-file float-right"><i class="fa fa-trash" style="color:red"></i></button>
                        @else
                            <button type="button" class="btn remove-file float-right"><i class="fa fa-trash" style="color:red"></i></button>
                        @endif
                    </div>
                </div>
            @endforeach



        </div>
        <div class="form-row mt-2 inputButton">
            <div class="col-12">
                <button type="button" class="float-right add-file btn btn-success"><i class="fa fa-plus"></i>{{ __('Add file') }}</button>
            </div>
        </div>
    </div>
</div>
