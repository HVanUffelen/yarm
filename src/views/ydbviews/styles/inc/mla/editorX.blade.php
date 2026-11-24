@foreach(app(\Yarm\Yarm\Services\BibliographicDisplayData::class)->splitList($data['editor']) as $editor)
    @if($citHeader == true)
        @if($loop->last)
            @if($loop->first)
                {!! $editor . $commaSpace . __('Editor') !!}
            @else
                {!! $editor . $commaSpace . __('Editors') !!}
            @endif
        @else
            {!! $editor . $commaAnd !!}
        @endif
    @else
        @if($loop->first)
            @if ($start == true)
                {!! __('edited by') . $space . $ref->reformatFullName($editor) !!}
            @else
                {!! __('Edited by') . $space . $ref->reformatFullName($editor) !!}
            @endif
        @else
            {!! $and . $ref->reformatFullName($editor) !!}
        @endif
    @endif
@endforeach
