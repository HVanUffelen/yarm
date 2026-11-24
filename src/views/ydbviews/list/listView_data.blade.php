@foreach($data as $row)
    <tr>
        <td><a href="refs/{{ $row->serial}}"> {{ $row->serial}}</a></td>
        <td>{{ $row->author }}</td>
        <td>{{ $row->title }}</td>
        <td>{{ $row->publisher }}</td>
        <td>{{ $row->year }} </td>
    </tr>
@endforeach
<tr>
    <td colspan="3" align="center">
        {!! $data->links() !!}
    </td>
</tr>