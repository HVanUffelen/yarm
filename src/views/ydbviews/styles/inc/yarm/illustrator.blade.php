@if(!empty($data['illustrator']))
    {!! __('Illustr.') . ': ' . $data['illustrator'] !!}
    @if (!empty($data['comments_on_illustrations']))
        {!! $space . '[' .$data['comments_on_illustrations'] . ']'!!}
    @endif
@else
    @if (!empty($data['comments_on_illustrations']))
        {!! __('Illustr.') . ': ' .$data['comments_on_illustrations']!!}
    @endif
@endif
