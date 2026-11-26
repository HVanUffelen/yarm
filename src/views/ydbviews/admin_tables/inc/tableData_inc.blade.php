
{{--Todo lang ->....--}}
<tr id="tblData-id_{{ $TblData_values->id }}">
    @foreach ($TblColNames as $value)
        @php($name=$value->Field)

        <td class="C-{{$value->Field}}">{{$TblData_values->$name}}</td>
    @endforeach

    <td><a href="javascript:void(0)" id="edit-TblData-id" data-table="{{$TblModel}}" data-id="{{$TblData_values->id}}"
           aria-label="{{ __('Edit') }}" class="fa fa-pencil" style="color:green"></a>
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<a href="javascript:void(0)" id="delete-TblData-id" data-table="{{$TblModel}}"
                                         data-id="{{ $TblData_values->id }}" aria-label="{{ __('Delete') }}" class="fa fa-trash" style="color:red"></a>
    </td>
</tr>
