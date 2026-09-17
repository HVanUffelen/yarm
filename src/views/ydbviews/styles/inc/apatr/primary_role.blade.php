@if (!empty($data['author']))
    @foreach(explode(';', $data['author']) as $author)
        @if($loop->last)
            {!!$ref->reformatFirstName($author)!!}
        @else
            {!!$ref->reformatFirstName($author)!!}{!! $and !!}
        @endif
    @endforeach
@elseif (!empty($data['corporate']))
    @foreach(explode(';', $data['corporate']) as $corporate)
        @if($loop->last)
            {!!$ref->reformatFirstName($corporate)!!}
        @else
            {!!$ref->reformatFirstName($corporate)!!}{!! $and!!}
        @endif
    @endforeach
@elseif (!empty($data['editor']))
    @foreach(explode(';', $data['editor']) as $editor)
        @if($loop->last)
            @if($loop->first)
                {!!$ref->reformatFirstName($editor) . $space . __('Ed.')!!}
            @else
                {!!$ref->reformatFirstName($editor) . $space . '(' . __('Eds.') .')'!!}
            @endif
        @else
            {!!$ref->reformatFirstName($editor)!!}{!! $and !!}
        @endif
    @endforeach
@endif
@if (!empty($data['translator']))
    {!! $and !!}
    @foreach(explode(';', $data['translator']) as $translator)
        @if($loop->last)
            {!!$ref->reformatFirstName($translator)!!}
        @else
            {!!$ref->reformatFirstName($translator)!!}{!! $and !!}
        @endif
    @endforeach
    {!! $space . '(' . __('Trans.') . ')'!!}
@endif

