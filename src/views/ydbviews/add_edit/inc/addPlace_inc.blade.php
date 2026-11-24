<div class="modal fade" id="placeModal" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content" style="align-content: center">
            <form id="placeDataForm" name="placeDataForm" class="form-horizontal">
                <input type="hidden" name="tblDataSet_ModelName" value="place">
                <div class="modal-header">
                    <h4 class="modal-title" id="typeModal">@lang('Modal Place')</h4>
                    <a title="Info" data-toggle="popover" data-trigger="hover"
                       data-content="@lang('Geo-data are necessary for Maps!')"><i
                            class="fa fa fa-info-circle"
                            style="color: grey"></i></a>
                </div>
                <div class="modal-body">
                    <label for="place_name" class="col-form-label col-sm-3 font-weight-bold">{{ ucfirst(__('place')) }}</label>
                    <input type="text" name="name" id="place_name" class="form-control col-sm-7 name" placeholder="{{ ucfirst(__('place')) }}">

                    <label for="place_country" class="col-form-label col-sm-3 font-weight-bold">{{ ucfirst(__('country')) }}</label>
                    <input type="text" name="country" id="place_country" class="form-control col-sm-7 country" placeholder="{{ ucfirst(__('country')) }}">

                    <label for="longitude" class="col-form-label col-sm-3 font-weight-bold">{{ ucfirst(__('longitude')) }}</label>
                    <input type="text" name="longitude" id="longitude" class="form-control col-sm-7" placeholder="{{ ucfirst(__('longitude')) }}">

                    <label for="latitude" class="col-form-label col-sm-3 font-weight-bold">{{ ucfirst(__('latitude')) }}</label>
                    <input type="text" name="latitude" id="latitude" class="form-control col-sm-7" placeholder="{{ ucfirst(__('latitude')) }}">
                </div>
                <div>
                    <div class="error_danger">
                        <ul>
                            <div class="Error"></div>
                        </ul>
                    </div>
                    <label for="where" class="col-form-label col-sm-12 font-weight-bold">{{ __('Where can I find Geo-Data?') }}</label>
                    <div style="text-align: center"><a href="https://www.gps-coordinates.net/" target="_blank">GPS-Coordinates</a>
                    </div>
                    <div style="text-align: center"><a href="https://www.latlong.net/" target="_blank">Latlong net</a>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('Close')</button>
                    {{--<a href="javascript:void(0)" class="btn btn-primary float-right ml-2" style="color:green" id="create-newPlaceOnMap">Save</a>--}}
                    <button type="submit" class="btn btn-primary" id="btn-save-place"
                            value="create-place">@lang('Save')</button>
                </div>
            </form>
        </div>
    </div>
</div>
<input type="hidden" id="place_id" name="map_place" value="empty">
<input type="hidden" name="ModelName" value="place">
