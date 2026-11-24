
@if (isset($TblData))
    <div class="pagination">
        {!! $TblData->links() !!}
    </div>
@endif
    <table class="table table-bordered {{$TblModel}} adminContent" id="admin-table">
        <thead>
        <tr>
        <tr>
            @foreach ($TblColNames as $value)
                <th>{{strtoupper(__($value->Field))}}</th>
            @endforeach
            <td colspan="2" class="font-weight-bold">@lang('Action')</td>
        </tr>
        </tr>
        </thead>
        <tbody id="adminTables-crud">
        @foreach($TblData as $TblData_values)
            @include('yarm::ydbviews.admin_tables.inc.tableData_inc')
        @endforeach
        {{$TblData->count()==0? __('0 result found')  :''}}

        </tbody>
    </table>


