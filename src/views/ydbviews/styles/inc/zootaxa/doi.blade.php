@if ($data['doi'] != '' && (isset($export) && $export !== true))
    @foreach($data['doi'] as $key => $doi)
        @if($key == 0)
            {!! $space . $doi !!}
        @else
            {!! $semicolonSpace . $doi !!}
        @endif
    @endforeach
@endif


