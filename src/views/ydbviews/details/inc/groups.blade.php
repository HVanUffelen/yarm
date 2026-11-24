@if (!empty($data['groups']))
    @if(count($data['groups']) > 0)
        {!! "<span class='font-weight-bold'>".__('Groups')."</span>: " !!}
        @foreach ($data['groups'] as $group)
            @if ($loop->last)
                {{ $group['name'] }}
            @else
                {{ $group['name'] . ',' }}
            @endif
        @endforeach
    @else
        {!! "<span class='font-weight-bold'>".__('Groups')."</span>: --- " !!}
    @endif
@endif
