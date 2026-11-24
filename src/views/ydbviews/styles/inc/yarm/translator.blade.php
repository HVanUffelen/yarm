@if(!empty($data['translator']))
    {!! __($rolesAbbr['translator']) . ': ' . $data['translator'] !!}
    @if (!empty($data['comments_on_translation']))
        {!! $space . '[' .$data['comments_on_translation'] . ']'!!}
    @endif
@else
    @if (!empty($data['comments_on_translation']))
        {!! __($rolesAbbr['translator']) . ': ' .$data['comments_on_translation']!!}
    @endif
@endif
