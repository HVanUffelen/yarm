@if(!empty($data['author']) or !empty($data['corporate']))
    @if (!empty($data['author']))
        {!! '<span class="font-weight-bold">' !!}{!! $data['author'] . '</span>'!!}
    @elseif (!empty($data['corporate']))
        {!! '<span class="font-weight-bold">' !!}{!! $data['corporate'] . '</span>'!!}
    @endif
    {!! ': ' . $data['title'] !!}
@else
    {!! $data['title'] !!}
@endif
