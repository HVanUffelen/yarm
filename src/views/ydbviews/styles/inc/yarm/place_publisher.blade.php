@if(!empty($data['place']))
    @foreach(app(\Yarm\Yarm\Services\BibliographicDisplayData::class)->splitList($data['place']) as $place)
        @if($loop->last)
            {!! $place !!}
        @else
            {!! $place . $and !!}
        @endif
    @endforeach
    @if(!empty($data['publisher']))
        {!!  $space . ':' . $space . $data['publisher']!!}
    @endif
@else
    @if(!empty($data['publisher']))
        {!!  $data['publisher']!!}
    @endif
@endif
