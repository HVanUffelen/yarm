@if ($data['url'] != '' && (isset($export) && $export !== true))
    @foreach($data['url'] as $key => $url)
        @if($key == 0)
            @if (!empty($data['doi']))
                {!! $semicolonSpace . $url !!}
            @else
                {!! $space . $url !!}
            @endif
        @else
            {!! $semicolonSpace . $url !!}
        @endif
    @endforeach
@endif
