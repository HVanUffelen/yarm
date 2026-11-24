@if (!empty($data['author']))
    @foreach(app(\Yarm\Yarm\Services\BibliographicDisplayData::class)->splitList($data['author']) as $author)
        @if($loop->last)
            {!!$ref->reformatFirstName($author)!!}
        @else
            {!!$ref->reformatFirstName($author)!!}{!! $and !!}
        @endif
    @endforeach
@elseif (!empty($data['corporate']))
    @foreach(app(\Yarm\Yarm\Services\BibliographicDisplayData::class)->splitList($data['corporate']) as $corporate)
        @if($loop->last)
            {!!$ref->reformatFirstName($corporate)!!}
        @else
            {!!$ref->reformatFirstName($corporate)!!}{!! $and!!}
        @endif
    @endforeach
@elseif (!empty($data['editor']))
    @foreach(app(\Yarm\Yarm\Services\BibliographicDisplayData::class)->splitList($data['editor']) as $editor)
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
    @foreach(app(\Yarm\Yarm\Services\BibliographicDisplayData::class)->splitList($data['translator']) as $translator)
        @if($loop->last)
            {!!$ref->reformatFirstName($translator)!!}
        @else
            {!!$ref->reformatFirstName($translator)!!}{!! $and !!}
        @endif
    @endforeach
    {!! $space . '(' . __('Trans.') . ')'!!}
@endif

