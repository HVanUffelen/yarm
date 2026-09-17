@if (!empty($data['author']))
    @foreach(explode(';', $data['author_full']) as $author)
        @if($loop->last)
            {!!$ref->reformatFirstName($author)!!}
        @else
            {!!$ref->reformatFirstName($author)!!}{!! $comma !!}
        @endif
    @endforeach
@elseif (!empty($data['corporate']))
    @foreach(explode(';', $data['corporate']) as $corporate)
        @if($loop->last)
            {!!$ref->reformatFirstName($corporate)!!}
        @else
            {!!$ref->reformatFirstName($corporate)!!}{!! $comma!!}
        @endif
    @endforeach
@elseif (!empty($data['editor']))
    @foreach(explode(';', $data['editor_full']) as $editor)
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
