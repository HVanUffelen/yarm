@if (!empty($data['author']))
    @foreach(app(\Yarm\Yarm\Services\BibliographicDisplayData::class)->splitList($data['author']) as $author)
        @if($loop->last)
            {!! $author . $dotSpace !!}
        @else
            {!! $author . $commaAnd!!}
        @endif
    @endforeach
@elseif (!empty($data['corporate']))
    @foreach(app(\Yarm\Yarm\Services\BibliographicDisplayData::class)->splitList($data['corporate']) as $corporate)
        @if($loop->last)
            {!! $corporate . $dotSpace !!}
        @else
            {!! $corporate . $commaAnd !!}
        @endif
    @endforeach
@elseif (!empty($data['editor']))
    @foreach(app(\Yarm\Yarm\Services\BibliographicDisplayData::class)->splitList($data['editor']) as $editor)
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
