<div class="modal fade" id="keywordModal" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content" style="align-content: center">
            <form id="newKeywordForm" name="newKeywordForm row" class="form-horizontal">
                <input type="hidden" name="id" id="id" value="">
                <input type="hidden" name="redirect" id="redirect" value="1">
                <input type="hidden" name="cleaner-add" id="cleaner-add" value="0">
                <input type="hidden" name="tblDataSet_ModelName" value="keyword">
                <input type="hidden" name="selected_keywords" value="">
                <input type="hidden" id="ref_id_for_modal" value="{{isset($ref)?$ref->id:''}}">
                <div class="modal-header">
                    <h4 class="modal-title keyword-edit-modal-title" id="typeModal">@lang('Create a new keyword')</h4>
                </div>

                {{--                todo lang--}}
                <div class="modal-body">
                    <div class="d-flex flex-wrap">
                        <small class="text-danger edit-message d-none">* Note: To change keyword to a person, please use
                            the cleaner</small>

                        <div class="col-10">
                            <label for="name" class="col-form-label font-weight-bold">{{ __('Name') }}</label>
                            <div class="author-switch d-inline-block float-right pt-2"
                                 title="{{__('add person as keyword')}}" data-toggle="tooltip" data-placement="top">
                                <label class="switch">
                                    <input id="author-switch" name="author-switch" type="checkbox">
                                    <span class="slider round"></span>
                                </label><span class="font-weight-bold"> {{__('Person')}}</span>
                            </div>
                        </div>
                        @if (Auth()->user()->autocomplete() !== 'false')
                            <input type="text" name="name" class="form-control col-10 keyword-input typeahead auto-keyword auto-keyword-launch" placeholder="{{ ucfirst(__('keyword')).'...' }}" data-provide="typeahead" autocomplete="name" data-autocomplete-url="{{ url('keywordSearch') }}">
                            {{--                        todo lang--}}
                            <input type="text" class="form-control col-10 keyword-input typeahead auto-keyword-name d-none" placeholder="{{ ucfirst(__('person')).'...' }}" data-provide="typeahead" autocomplete="name" data-autocomplete-url="{{ url('nameSearchSlim') }}">
                            @if ((auth()->user()))
{{--                                && auth()->user()->roles()->first()->role == 'Admin'--}}
                                <button type="button" id="btn-create-new-person" class="col-1 m-auto btn btn-success new-person-at-keyword d-none"
                                        title="{{__('Create new person (in new tab)')}}" data-toggle="tooltip"
                                        data-placement="top">
                                    <i class="fa-solid fa-user-plus"></i>
                                </button>
                            @endif

                        @else
                            <input type="text" name="name" class="form-control col-10 name" placeholder="{{ ucfirst(__('keyword').'...') }}">
                        @endif
                        <div class="col-2 d-inline-block keyword-search-loader "></div>
                        <label for="translation" class="col-form-label mt-2 col-12 font-weight-bold">{{ __('Translations') }}</label>
                        <div class="col-12 m-0 p-0">
                            <input type="text" name="translation" id="translation" class="form-control col-10 mt-1 translation" placeholder="... ; ... ; ...">
                        </div>
                        <small class="pl-2 font-weight-bold">{{__("separated by ;")}}</small>
                    </div>
                </div>
                <div>
                    <div class="error_danger">
                        <ul>
                            <div class="Error"></div>
                        </ul>
                    </div>

                </div>
                <div class="modal-footer">
                    <div class="save-loader"></div>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('Close')</button>
                    <button type="button" class="btn btn-primary" id="btn-save-keyword">@lang('Save')</button>
                </div>
            </form>
        </div>
    </div>
</div>
<input type="hidden" name="ModelName" value="keyword">
