@php
    $dbnlOriginalTitle = '';
    if (isset($dbnl_export) && $dbnl_export === true && !empty($data['orig_title'])) {
        $dbnlOriginalTitle = ' [' . $data['orig_title'];
        if (!empty($data['year_original_title'])) {
            $dbnlOriginalTitle .= ' (' . $data['year_original_title'] . ')';
        }
        $dbnlOriginalTitle .= ']';
    }
@endphp

@if(!empty($data['author']) or !empty($data['corporate']))
    @if (!empty($data['author']))
        {!! '<span class="font-weight-bold">' !!}{!! $data['author'] . '</span>'!!}
    @elseif (!empty($data['corporate']))
        {!! '<span class="font-weight-bold">' !!}{!! $data['corporate'] . '</span>'!!}
    @endif
    {!! ': ' . $data['title'] . $dbnlOriginalTitle !!}
@else
    {!! $data['title'] . $dbnlOriginalTitle !!}
@endif

