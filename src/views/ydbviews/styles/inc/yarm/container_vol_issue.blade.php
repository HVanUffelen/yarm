{{--Todo LANG--}}
@if (!empty($data['container']))
    @if ($start == false)
        {!! ucfirst(__('In')) .': ' . $data['container'] !!}
    @else
        {!! '.' . ucfirst(__('In')) .': ' . $data['container'] !!}
    @endif
    @include('yarm::ydbviews.styles.inc.yarm.volume_issue')
@endif
