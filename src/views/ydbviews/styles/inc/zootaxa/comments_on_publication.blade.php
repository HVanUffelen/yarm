@if ($data['comments_on_publication'] != '')
    {!! $space . '[' . $data['comments_on_publication'] . ']'!!}
@else
    @if (empty($data['doi']) and empty($data['url']) and empty($data['pages']))
    {!! '.' !!}
    @endif
@endif

