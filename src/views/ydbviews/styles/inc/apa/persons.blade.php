@foreach(app(\Yarm\Yarm\Services\BibliographicDisplayData::class)->splitList($data[$role]) as $person)
    @if ($citHeader == true)
        @if($loop->last)
            {{-- TODO LANG --}}
            @if($loop->first)
                {!!$ref->reformatFirstName($person) . $space . '('. $termsSingular[$role] . ')' !!}
            @else
                {!!$ref->reformatFirstName($person) . $space. '('. $termsPlural[$role] . ')' !!}
            @endif
        @else
            {!!$ref->reformatFirstName($person)!!}{!! $and !!}
        @endif

    @else

        @if($loop->last)
            {{-- TODO LANG --}}
            @if($loop->first)
                {!!$ref->reformatFirstNameAlt($person) . $commaSpace . $termsSingular[$role]!!}
            @else
                {!!$ref->reformatFirstNameAlt($person) . $commaSpace . $termsPlural[$role]!!}
            @endif
        @else
            {!!$ref->reformatFirstNameAlt($person)!!}{!! $and !!}
        @endif
    @endif

@endforeach
