@if (!empty($data['author']))
    @foreach(app(\Yarm\Yarm\Services\BibliographicDisplayData::class)->splitList($data['author_full']) as $author)
        @if($loop->last)
            {!!$ref->reformatFirstName($author)!!}
        @else
            {!!$ref->reformatFirstName($author)!!}{!! $comma !!}
        @endif
    @endforeach
@elseif (!empty($data['corporate']))
    @foreach(app(\Yarm\Yarm\Services\BibliographicDisplayData::class)->splitList($data['corporate']) as $corporate)
        @if($loop->last)
            {!!$ref->reformatFirstName($corporate)!!}
        @else
            {!!$ref->reformatFirstName($corporate)!!}{!! $comma!!}
        @endif
    @endforeach
@elseif (!empty($data['editor']))
    @foreach(app(\Yarm\Yarm\Services\BibliographicDisplayData::class)->splitList($data['editor_full']) as $editor)
        @if($loop->last)
            @if($loop->first)
                {!!$ref->reformatFirstName($editor) . $space . __('Ed.')!!}
            @else
                {!!$ref->reformatFirstName($editor) . $space . '(' . __('Eds.') .')'!!}
            @endif
        @else
            {{--            {!!$ref->reformatFirstName($editor)!!}{!! $and !!}--}}
            {!!$ref->reformatFirstName($editor)!!}{!! $commaSpace !!}
        @endif
    @endforeach
@endif
