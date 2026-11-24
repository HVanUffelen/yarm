@if($data['pages'])
    @if($data['container'] != '' && strpos($data['pages'],'p.') == false)
        @if (strpos($data['pages'],'cols.') !== False)
            {{$space . $data['pages']}}
        @else
            {!! $space . __('p.') . ' ' . $data['pages']!!}
        @endif
    @else
        @if($data['primarytxt'] == 'true' && is_numeric(str_replace(['[',']',' '],'',$data['pages'])))
            {!! $space .  str_replace(['S. ', 'pp. ', 'p. '],'',$data['pages']) . ' ' . __('p.') !!}
        @elseif (strpos($data['pages'],'sep. pag.') !== False)
            {{$space . $data['pages']}}
        @elseif ($data['primarytxt'] !== 'true' && (strpos($data['pages'],'p') == 0 || strpos($data['pages'],'S') == 0))
            {!! $space .__('p.') . ' '  . str_replace(['S. ', 'pp. ', 'p. '],'',$data['pages']) !!}
        @else
            {!! $space . str_replace(['S.', 'pp.', 'p.' ],'',$data['pages']) . ' ' . __('p.')!!}
        @endif
    @endif
@endif
