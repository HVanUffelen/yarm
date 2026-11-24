@if(!empty($data['comments_on_year']))
    {!!  $commaSpace . '(' . $data['comments_on_year'] .')'!!}
@else
    {!!  $commaSpace . '(' . $data['year'] .')'!!}
@endif
