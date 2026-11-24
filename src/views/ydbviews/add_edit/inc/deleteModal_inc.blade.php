<div class="modal fade" id="ConfirmDelete" tabindex="-1" role="dialog" aria-labelledby="ConfirmDeleteLabel"
     aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="ConfirmDeleteLabel">@lang('Delete')</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                @lang('Do you really want to delete this reference?')
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">NO</button>
                <form action="{{ action('\Yarm\Yarm\Http\Controllers\RefController@destroy', $ref->id) }}" method="POST" class="float-right">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger details_modalDelete">{{ __('Delete') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
