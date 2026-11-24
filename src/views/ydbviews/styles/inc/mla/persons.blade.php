@foreach(app(\Yarm\Yarm\Services\BibliographicDisplayData::class)->splitList($data[$role]) as $person)
    @if($citHeader == true)
        @if($loop->last)
            @if($loop->first)
                {!! $person . $commaSpace . $termsSingular[$role] !!}
            @else
                {!! $person . $commaSpace . $termsPlural[$role] !!}
            @endif
        @else
            {!! $person . $commaAnd !!}
        @endif
    @else
        @if($loop->first)
            @if ($start == true)
                {!! lcfirst($termsRoleBy[$role]) . $space . $ref->reformatFullName($person) !!}
            @else
                {!! ucfirst($termsRoleBy[$role]) . $space . $ref->reformatFullName($person) !!}
            @endif
        @else
            {!! $and . $ref->reformatFullName($person) !!}
        @endif
    @endif
@endforeach

