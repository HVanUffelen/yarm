<div class="card crit-ident add-edit mt-3 {{isset($i) && $i==2?'bg-light':''}}">
    <h5 class="card-header">@lang('Identifiers')</h5>
    <div class="card-body ids">


        <div class="rowsi">
            @foreach($identifiers as $identifier)
                <div class="row no-gutters id-input mb-3 pb-3">
                    <div class="col-10 col-lg-11">
                        <div class="form-row">
                            <div class="col-4 id-types">
                                <label for="i_type_id_{{ $loop->iteration }}" class="col-form-label sr-only font-weight-bold">ID Type</label>
                                <select name="i_type_id[]" id="i_type_id_{{ $loop->iteration }}" class="select-id-type custom-select">
                                    @foreach ($id_types as $value => $label)
                                        <option value="{{ $value }}" @selected((string) $value === (string) $identifier->identifier_type_id)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-8 col-xl-4 id-identifier ">
                                <label for="i_value_{{ $loop->iteration }}" class="col-form-label sr-only font-weight-bold">{{ __('Identifier') }}</label>
                                <input type="text" name="i_value[]" id="i_value_{{ $loop->iteration }}" value="{{ $identifier->value }}" class="form-control" placeholder="{{ __('Identifier / URL') }}">
                            </div>
                            <div class="w-100 d-block d-xl-none mb-2"></div>
                            <div class="col-12 col-xl-4 id-license ">
                                <label for="i_license_id_{{ $loop->iteration }}" class="col-form-label sr-only font-weight-bold">{{ __('ID License') }}</label>
                                <select name="i_license_id[]" id="i_license_id_{{ $loop->iteration }}" class="select-id-license custom-select">
                                    @foreach ($licenses as $value => $label)
                                        <option value="{{ $value }}" @selected((string) $value === (string) $identifier->license_id)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="w-100 mb-2"></div>

                            <div class="col-12 form-inline id-comment">
                                <label for="i_comment_{{ $loop->iteration }}" class="col-form-label col-3 font-weight-bold">{{ __('Comments') }}</label>
                                <textarea name="i_comment[]" id="i_comment_{{ $loop->iteration }}" class="col-9 form-control" placeholder="{{ __('Comments') }}" rows="1">{{ $identifier->comment }}</textarea>
                            </div>
                            <input type="hidden" name="i_file_id[]" value="{{ $identifier->file_id }}">
                        </div>
                    </div>
                    <div class="col-2 col-lg-1">
                        @if(count($identifiers) == 1)
                            <button type="button" class="btn remove-id float-right"><i class="fa fa-trash" style="color:red"></i></button>
                        @else
                            <button type="button" class="btn remove-id float-right"><i class="fa fa-trash" style="color:red"></i></button>
                        @endif
                    </div>
                </div>

            @endforeach
        </div>

        <div class="form-row mt-2 inputButton">
            <div class="col-12">
                <button type="button" class="float-right add-id btn btn-success"><i class="fa fa-plus"></i>{{ __('Add identifier') }}</button>
            </div>
        </div>
    </div>
</div>
