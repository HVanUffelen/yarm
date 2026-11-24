@if ($data['series_title'] != '')
    @if ($data['series_volume'] != '' and $data['series_issue'] != '')
        {!! $space . '(' . $data['series_title'] . ', ' . $data['series_volume'] . ', ' . $data['series_issue'] . ')'!!}
    @else
        @if ($data['series_volume'] != '')
            {!! $space . '(' . $data['series_title'] . ', ' . $data['series_volume'] . ')'!!}
        @else
            {!! $space . '(' . $data['series_title'] . ')'!!}
        @endif
    @endif
@endif
