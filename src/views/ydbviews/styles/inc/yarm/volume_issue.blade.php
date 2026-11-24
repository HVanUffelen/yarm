{{--Todo LANG--}}
@if ($data['volume'] != '' || $data['issue'] != '')
    @if ($data['volume'] != '' && $data['issue'] != '')
        {!!  ', ' .__('Vol.') . ': ' . $data['volume'] . ', ' .__('Issue') . ': ' . $data['issue'] !!}
    @elseif ($data['volume'] == '' && $data['issue'] != '')
        {!! ', ' .__('Issue') . ': ' . $data['issue'] !!}
    @elseif ($data['volume'] != '' && $data['issue'] == '')
        {!! ', ' .__('Vol.') . ': ' . $data['volume'] !!}
    @endif
@endif
