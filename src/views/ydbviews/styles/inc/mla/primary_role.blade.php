@if (!empty($data['author']))
    @foreach(explode(';', $data['author']) as $author)
        @if($loop->last)
            {!! $author . $dotSpace !!}
        @else
            {!! $author . $commaAnd!!}
        @endif
    @endforeach
@elseif (!empty($data['corporate']))
    @foreach(explode(';', $data['corporate']) as $corporate)
        @if($loop->last)
            {!! $corporate . $dotSpace !!}
        @else
            {!! $corporate . $commaAnd !!}
        @endif
    @endforeach
@elseif (!empty($data['editor']))
    @foreach(explode(';', $data['editor']) as $editor)
        @if($loop->last)
            @if($loop->first)
                {!! $editor . $commaSpace . __('Editor') !!}
            @else
                {!! $editor . $commaSpace . __('Editors') !!}
            @endif
        @else
            {!! $editor . $space . $and !!}
        @endif
    @endforeach
@endif
