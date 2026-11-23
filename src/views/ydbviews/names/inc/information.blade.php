<div class="person-information">
    @if($showManual && $parts['manual'] !== '')
        <div style="white-space: pre-wrap">{{ $parts['manual'] }}</div>
    @endif
    @php($gnd = $parts['gnd'])
    @if(is_array($parts['biography']))
        <div class="mb-3 editor-biography">
            <strong>{{ __('Biographical note') }} · {{ __('Editor supplied') }}</strong>
            <div style="white-space: pre-wrap">{{ $parts['biography']['text'] }}</div>
            <div class="small" style="white-space: pre-wrap">{{ __('Source') }}: {{ $parts['biography']['source'] }}</div>
            @if(!empty($parts['biography']['accessed_at']))
                <div class="text-muted small">{{ __('Accessed') }}: {{ $parts['biography']['accessed_at'] }}</div>
            @endif
        </div>
    @endif
    @if(is_array($gnd))
        @if(!empty($gnd['occupations']))
            <p class="mb-1"><strong>{{ __('Occupations') }}:</strong>
                {{ collect($gnd['occupations'])->pluck('label')->filter(fn($v) => is_string($v))->implode('; ') }}
            </p>
        @endif
        @foreach(($gnd['biography'] ?? []) as $biography)
            @if(is_string($biography))<p class="mb-1"><strong>{{ __('Biography') }}:</strong> {{ $biography }}</p>@endif
        @endforeach
        <p class="text-muted small">{{ __('Source') }}: GND
            @if(is_string($gnd['provenance']['retrieved_at'] ?? null)) · {{ __('Retrieved') }}: {{ $gnd['provenance']['retrieved_at'] }} @endif
        </p>
        @if(!empty($gnd['inherited_links']))
            <details class="mb-2"><summary>{{ __('Authority links supplied by GND') }}</summary>
                <ul>
                    @foreach($gnd['inherited_links'] as $link)
                        <li>{{ $link['authority'] ?? '' }}:
                            @if(is_string($link['uri'] ?? null) && preg_match('~^https?://[^\s]+$~iD', $link['uri']))
                                <a href="{{ $link['uri'] }}" target="_blank" rel="noopener noreferrer">{{ $link['identifier'] ?? $link['uri'] }}</a>
                            @else {{ $link['identifier'] ?? '' }} @endif
                            — {{ __('supplied by GND; not independently verified') }}
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
        @if(!empty($gnd['conflicts']))
            <details class="mb-2"><summary>{{ __('Differences — existing values retained') }}</summary>
                @foreach($gnd['conflicts'] as $field => $conflict)
                    <p class="mb-2"><strong>{{ __(ucfirst(str_replace('_', ' ', $field))) }}</strong><br>
                        {{ __('Existing value') }}: {{ $conflict['retained'] ?? '' }}<br>
                        GND: {{ $conflict['gnd'] ?? '' }}
                    </p>
                @endforeach
            </details>
        @endif
    @endif
    @if(!$parts['editable'])
        <p class="text-warning">{{ __('Authority data needs repair. Manual editing is disabled to preserve the stored information.') }}</p>
    @endif
    @if($parts['technical'])
        <details><summary>{{ __('Technical details and processing history') }}</summary>
            <pre style="white-space: pre-wrap; overflow-wrap: anywhere">{{ implode("\n", $parts['technical']) }}</pre>
        </details>
    @endif
</div>
