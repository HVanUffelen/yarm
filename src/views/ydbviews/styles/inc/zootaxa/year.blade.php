@if(!empty($data['year']))
    @if(!empty($data['comments_on_year']))
        {!!  $space . '(' . $data['comments_on_year'] . ')'!!}
    @else
        {!!  $space . '(' . $data['year'] . ')'!!}
    @endif
    {{--@if($data['type'] == 'Conference Article' or $data['type'] == 'Book Chapter'
        or $data['type'] == 'Journal Article' or $data['type'] == 'Journal Issue'
        or $data['type'] == 'Magazine Article' or $data['type'] == 'Newspaper Article')
        {!!$space!!}
    @else
        {!!$dotSpace!!}
    @endif--}}
    {!! $space !!}
@endif
