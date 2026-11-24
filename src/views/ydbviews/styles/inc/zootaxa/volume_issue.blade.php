@if(!empty($data['container']))
    @php
        $cite = '</cite>';
    @endphp
@else
    @php
        $cite = '';
    @endphp

@endif
@if(!empty($data['volume']))
    {!!  $dotSpace . $cite .  $space . 'Vol. ' . $data['volume']!!}
    @if(!empty($data['issue']))
        {!! $space . '(' . $data['issue'] . $dotSpace . ')'!!}
    @else
        {!! $dotSpace  . $cite !!}
    @endif
@else
    @if(!empty($data['issue']))
        {!!  $cite . $space . '(' . $data['issue'] . ')' . $dotSpace!!}
    @else
        {!! $dotSpace  . $cite !!}
    @endif
@endif

