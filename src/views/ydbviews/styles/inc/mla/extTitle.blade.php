@php($start = false)

@if (in_array($data['type'], ['Webpage', 'Website'], true) or $data['type'] == 'Conference Article' or $data['type'] == 'Book Chapter' or $data['type'] == 'Journal Article' or
            $data['type'] == 'Journal Issue' or $data['type'] == 'Magazine Article' or $data['type'] == 'Newspaper Article')
    @if(!empty($data['title']))
        {!! '"' . $data['title'] . '"' !!}{!! $space !!}
    @endif
    @if(!empty($data['container']))
        <cite>{!! $data['container']!!}</cite> {!! $dotSpace !!}
    @endif
@else
    @if(!empty($data['title']))
        <cite>{!! $data['title'] !!}</cite> {!! $dotSpace !!}
    @endif
@endif

@foreach($cachedRoles->pluck('name') as $baseRole)
    @if($baseRole != 'author' && $baseRole != 'corporate')
        {{-- don't show editor if there is no author--}}
        @if(!empty($data[$baseRole]) and (($baseRole == 'editor' and !empty($data['author']) or $baseRole != 'editor')))
            @if (!(in_array($baseRole, $data['specialRoles']) && $specRolesMentioned == true))
                @if($start == false)
                    @include('yarm::ydbviews.styles.inc.mla.persons',['start' => false, 'citHeader' => false, 'role' => $baseRole])
                    @php($start = true)
                @else
                    {!! $commaSpace !!}@include('yarm::ydbviews.styles.inc.mla.persons',['start' => false, 'citHeader' => false, 'role' => $baseRole])
                @endif
            @endif
        @endif
        @if($loop->last && $start == true)
            {!! $dotSpace !!}
        @endif
    @endif
@endforeach
