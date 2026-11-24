@php
    // dd($duplicates);
@endphp
@if (count($names) > 0)
    <div id="addDataList" class="adminContent">
        <table class="table table-bordered">
            <thead>
            <tr>
                @foreach ($colNames as $colName)
                    <th>{{strtoupper(__($colName))}}</th>
                @endforeach
                <td colspan="2">@lang('Action')</td>
            </tr>
            </thead>
            <tbody>
            @foreach($names as $name)
                <tr id="tblData-id_{{ $name->id }}">
                    @foreach ($colNames as $colName)
                        <td class="C-{{$colName}}">{{$name->$colName}}</td>
                    @endforeach

                    <td>
                        <a class="mr-1 text-primary edit-name" href="#!" data-id={{$name->id}}
                            data-placement="top" data-toggle="popover" data-trigger="hover"
                            data-content="@lang('Edit this name')"><i class="fa fa-pencil"></i></a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        {{ $names->links() }}
    </div>
@else
    <div class="text-center">
        <p>@lang('There are no names').</p>
    </div>
@endif
