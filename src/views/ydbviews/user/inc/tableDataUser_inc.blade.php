<tr id="tblData-id_{{ $TblData_values->id }}">
    @foreach ($TblColNames as $value)
        @php($name=$value->Field)
        @if ($value->Field != 'password' && $value->Field != 'email_verified_at' && $value->Field != 'remember_token')
            <td class="c-xxx">{{ $TblData_values->$name}}</td>
        @endif
    @endforeach
    <td><a href="javascript:void(0)" id="edit-TblData-id" aria-label="{{ __('Edit') }}" data-table="{{$TblModel}}" data-id="{{$TblData_values->id}}" class="fa fa-pencil text-success"></a>
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<a href="javascript:void(0)" title="{{ __('Disable user') }}" aria-label="{{ __('Disable user') }}" data-toggle="tooltip" id="delete-TblData-id" data-table="{{$TblModel}}" data-id="{{ $TblData_values->id }}" class="fa-solid fa-ban {{$TblData_values->enabled =="true" ?"text-danger":"text-light"}}"></a></td>
</tr>







