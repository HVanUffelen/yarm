@if(!empty($data['year']))
    @if(!empty($data['comments_on_year']))
        {!!  $space . '(' . $data['comments_on_year'] . ')'!!}{!!$dotSpace!!}
    @else
        {!!  $space . '(' . $data['year'] . ')'!!}{!!$dotSpace!!}
    @endif
@endif
