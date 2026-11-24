@if($data['pages'])
    @if($data['container'] != '' && strpos($data['pages'],'p.') == false)
        @if (strpos($data['pages'],'cols.') !== False)
            {{$delimiter . $data['pages']}}
        @else
            {!! $delimiter . ' ' . __('p.') . ' ' . $data['pages']!!}
        @endif
    @else
        @if($data['primarytxt'] == 'true' && is_numeric(str_replace(['[',']',' '],'',$data['pages'])))
            {!! $delimiter .  str_replace(['S. ', 'pp. ', 'p. '],'',$data['pages']) . ' ' . __('p.') !!}
            @elseif (strpos($data['pages'],'sep. pag.') !== False)
                {{$delimiter . $data['pages']}}
            @elseif ($data['primarytxt'] !== 'true' && (strpos($data['pages'],'p') == 0 || strpos($data['pages'],'S') == 0))
                {!! $delimiter .__('p.') . ' '  . str_replace(['S. ', 'pp. ', 'p. '],'',$data['pages']) !!}
            @else
                {!! $delimiter . ' ' . str_replace(['S.', 'pp.', 'p.' ],'',$data['pages']) . ' ' . __('p.')!!}
            @endif
        @endif
    @endif
