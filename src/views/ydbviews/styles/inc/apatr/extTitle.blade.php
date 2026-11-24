@if(!empty($data['title']))
    @if(!empty($data['container']))
        {!! $data['container'] . $dotSpace !!}
    @endif
    @if(!empty($data['title']))
        <cite>{!! $data['title']!!}</cite>{!!$dotSpace!!}
    @endif

    @php($start = false)
    @foreach($cachedRoles->pluck('name') as $baseRole)
        @if($baseRole != 'author' && $baseRole != 'translator')
            {{-- don't show editor if there is no author--}}
            @if(!empty($data[$baseRole]) and (($baseRole == 'editor' and !empty($data['author']) or $baseRole != 'editor')))
                @if (!(in_array($baseRole, $data['specialRoles']) && $specRolesMentioned == true))
                    @if($start == false)
                        {!!'('!!}@include('yarm::ydbviews.styles.inc.apa.persons', ['citHeader' => false, 'role' => $baseRole])
                        @php($start = true)
                    @else
                        {!! $semicolonSpace !!}@include('yarm::ydbviews.styles.inc.apa.persons', ['citHeader' => false, 'role' => $baseRole])
                    @endif
                @endif
            @endif
            @if($loop->last && $start == true)
                {!! ')' !!}
            @endif
        @endif
    @endforeach
@endif
