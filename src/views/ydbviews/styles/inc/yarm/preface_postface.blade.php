@if(!empty($data['preface_postface']))
    {!!__($rolesAbbr['preface_postface']) . ': ' . $data['preface_postface'] !!}
    @if (!empty($data['comments_on_preface_postface']))
        {!! $space . '[' .$data['comments_on_preface_postface'] . ']'!!}
    @endif
@else
    @if (!empty($data['comments_on_preface_postface']))
        {!! __($rolesAbbr['preface_postface']) . ': ' .$data['comments_on_preface_postface']!!}
    @endif
@endif


