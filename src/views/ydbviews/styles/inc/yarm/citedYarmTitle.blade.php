@if(!empty($data['author']))
    <span class="font-weight-bold">{!! $data['author'] !!}</span>
    {!! ': ' . $data['title'] !!}
@else
    {!! $data['title'] !!}
@endif
