@if(!empty($data['title']))
    @if(!empty($data['container']))
        @if(in_array(substr($data['title'], -1),[".","?","? ", "!"]))
            <cite>{!! $data['title']  . $space !!}</cite>
        @else
            <cite>{!! $data['title']  . $dotSpace!!}</cite>
        @endif
    @else
        {!!$data['title']!!}
    @endif
    @if(in_array($data['type'], ['Webpage', 'Website'], true))
        @if($data['container'] != '')
            {!! $data['container'] !!}
        @endif
    @endif

    @if(!empty($data['container']))
        @php
            $cite = '</cite>';
        @endphp
    @else
        @php
            $cite = '';
        @endphp

    @endif

    @if ($data['type'] == 'Book Whole')
        @if(!empty($data['volume']))
            {!!  $dotSpace . $cite .  $space . 'Vol. ' . $data['volume']!!}
            @if(!empty($data['issue']))
                {!! $space . '(' . $data['issue'] . ')'!!}
            @else
                {!! $cite !!}
            @endif
        @else
            @if(!empty($data['issue']))
                {!!  $cite . $space . '(' . $data['issue'] . ')' !!}
            @else
                {!! $cite !!}
            @endif
        @endif
    @endif

    @php($start = false)
    @foreach($cachedRoles->pluck('name') as $baseRole)
        @if($baseRole != 'author' and $baseRole != 'contributor')
            {{-- don't show editor if there is no author--}}
            @if(!empty($data[$baseRole]) and ($baseRole != 'editor'))
                {{--                @if(!empty($data[$baseRole]) and (($baseRole == 'editor' and !empty($data['author']) or $baseRole != 'editor')))                --}}
                @if (!(in_array($baseRole, $data['specialRoles']) && $specRolesMentioned == true))
                    @if($start == false)
                        {!!' ('!!}@include('yarm::ydbviews.styles.inc.zootaxa.persons', ['citHeader' => false, 'role' => $baseRole])
                        @php($start = true)
                    @else
                        {!! $semicolonSpace !!}@include('yarm::ydbviews.styles.inc.zootaxa.persons', ['citHeader' => false, 'role' => $baseRole])
                    @endif
                @endif
            @endif
        @endif
    @endforeach

    @if($start)
        @if ($data['type'] == 'Book Whole')
            {!! ')' . $dotSpace !!}
        @else
            {!! ')' !!}
        @endif
    @endif

    @if ($data['type'] == 'Book Whole' and $start == false)
        {!! $dotSpace !!}
    @endif
@endif
