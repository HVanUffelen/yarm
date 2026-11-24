@if (empty($data['volume']) and empty($data['issue']) and $data['type'] == 'Book Chapter')
       {{--{!! $dotSpace !!}--}}
@endif

@if(!empty($data['publisher']))
    @foreach(app(\Yarm\Yarm\Services\BibliographicDisplayData::class)->splitList($data['publisher']) as $publisher)
        @if($loop->last)
            @if(!empty($data['edition']))
                {!! $space .$publisher !!}
            @else
                {!! $space .$publisher !!}
            @endif
        @else
            {!! $publisher . $and !!}
        @endif
    @endforeach
    @if(!empty($data['place']))
        {!!  ',' . $space . $data['place']!!}
    @endif
@else
    @if(!empty($data['publisher']))
        @if(!empty($data['edition']))
            {!!  $space . $data['publisher']!!}
        @else
            {!!  $data['publisher']!!}
        @endif
    @endif
@endif
