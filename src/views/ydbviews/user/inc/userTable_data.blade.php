<div class="col-12 adminContent">
    {{--                <a href="javascript:void(0)" class="btn btn-success mb-2" id="create-new">Add {{$TableModel}}</a>--}}
    <table class="table table-bordered {{$TblModel}}" id="admin-table">
        <thead>
        <tr>
        <tr>
            @foreach ($TblColNames as $value)
                @if ($value->Field != 'password' && $value->Field != 'email_verified_at' && $value->Field != 'remember_token')
                    <th>{{strtoupper(__($value->Field))}}</th>
                @endif
            @endforeach
            <td colspan="2">@lang('Action')</td>
        </tr>
        </tr>
        </thead>
        <tbody id="adminTables-crud">
        @foreach($TblData as $TblData_values)
            @include('yarm::ydbviews.user.inc.tableDataUser_inc')
        @endforeach
        </tbody>
    </table>
    {{ $TblData->links() }}
</div>
