@if ($data['physical_description'] != '')
    {!! $commaSpace . $data['physical_description'] .$dotSpace!!}
@else
    @if(!empty($data['pages']))
{{--        {!! ', '!!}--}}
    @else
        {!! '.' !!}
    @endif
@endif
