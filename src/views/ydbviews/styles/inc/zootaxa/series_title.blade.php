@if ($data['series_title'] != '')
    @if(!empty($data['publisher']))
        {!! $commaSpace !!}
    @else
        {!! $space !!}
    @endif
    @if ($data['series_volume'] != '' && $data['series_issue'] != '')
        {!! $data['series_title'] . ', Vol. ' . $data['series_volume'] . $space . '(' . $data['series_issue'] . ')'!!}
    @elseif($data['series_volume'] != '')
        {!! $data['series_title'] . ', Vol. ' . $data['series_volume'] !!}
    @else
        {!! $data['series_title']!!}
    @endif
@endif
