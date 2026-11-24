@if(isset($export) && $export == true)
    @foreach($data['url'] as $key => $url)
        @if($key == 0)
            {!! $space !!}<a href="{!! $url !!}">{!! $url !!}</a>
        @else
            {!! $semicolonSpace !!}}<a href="{!! $url !!}">{!! $url !!}</a>
        @endif
    @endforeach
@else
    {{--{!! __('URL see details') . '.' !!}--}}
@endif
