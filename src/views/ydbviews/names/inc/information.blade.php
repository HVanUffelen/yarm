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
        @if(!empty($gnd['country_associations']))
            <p class="mb-1"><strong>{{ __('Country associations (GND)') }}:</strong>
                @foreach($gnd['country_associations'] as $country)
                    {{ $country['label'] ?? '' }} ({{ $country['code'] ?? '' }}){{ !$loop->last ? '; ' : '' }}
                @endforeach
                <span class="text-muted small">{{ __('Geographic associations; nationality is not inferred.') }}</span>
            </p>
        @endif
        @if(!empty($gnd['images']))
            <details class="mb-2"><summary>{{ __('Image sources supplied by GND') }}</summary>
                @foreach($gnd['images'] as $image)
                    <div class="mb-2">
                        @if(is_string($image['source_page'] ?? null) && preg_match('~^https?://commons\.wikimedia\.org/wiki/File:[^\s]+$~D',$image['source_page']))
                            <a href="{{ $image['source_page'] }}" target="_blank" rel="noopener noreferrer">{{ __('Wikimedia Commons image') }}</a><br>
                        @endif
                        @if(is_array($image['creatorName'] ?? null)){{ __('Creator') }}: {{ implode('; ',array_filter($image['creatorName'],'is_string')) }}<br>@endif
                        @if(is_array($image['creditText'] ?? null)){{ __('Credit') }}: {{ implode('; ',array_filter($image['creditText'],'is_string')) }}<br>@endif
                        @foreach(($image['license'] ?? []) as $license)
                            @if(is_array($license)){{ __('License') }}: {{ $license['name'] ?? $license['abbr'] ?? '' }} {{ $license['id'] ?? '' }}<br>@endif
                        @endforeach
                    </div>
                @endforeach
            </details>
        @endif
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
                        {{ $conflict['source'] ?? 'GND' }}: {{ $conflict['gnd'] ?? $conflict['wikidata'] ?? '' }}
                    </p>
                @endforeach
            </details>
        @endif
        @php($wikidata = $gnd['wikidata_supplement'] ?? [])
        @if(is_array($wikidata) && is_string($wikidata['wikidata_id'] ?? null) && preg_match('/^Q[1-9][0-9]*$/D',$wikidata['wikidata_id']))
            <details class="mb-2"><summary>{{ __('Additional information from Wikidata (linked by GND)') }}</summary>
                <p class="mb-1"><a href="https://www.wikidata.org/wiki/{{ $wikidata['wikidata_id'] }}" target="_blank" rel="noopener noreferrer">{{ $wikidata['wikidata_id'] }}</a>
                    @if(($wikidata['status'] ?? '') !== 'found') — {{ $wikidata['status'] ?? '' }} @endif
                </p>
                @foreach(($wikidata['descriptions'] ?? []) as $description)
                    <p class="mb-1">{{ $description['language'] ?? '' }}: {{ $description['text'] ?? '' }}</p>
                @endforeach
                @foreach(($wikidata['wikipedia_links'] ?? []) as $link)
                    @if(is_string($link['uri'] ?? null) && preg_match('~^https://[a-z-]+\.wikipedia\.org/wiki/[^\s]+$~D',$link['uri']))
                        <p class="mb-1"><a href="{{ $link['uri'] }}" target="_blank" rel="noopener noreferrer">Wikipedia ({{ $link['language'] ?? '' }}): {{ $link['identifier'] ?? '' }}</a></p>
                    @endif
                @endforeach
                @foreach(($wikidata['images'] ?? []) as $image)
                    @if(is_string($image['source_page'] ?? null) && preg_match('~^https://commons\.wikimedia\.org/wiki/File:[^\s]+$~D',$image['source_page']))
                        <p class="mb-1"><a href="{{ $image['source_page'] }}" target="_blank" rel="noopener noreferrer">{{ __('Commons image source, credits and license') }}</a></p>
                    @endif
                @endforeach
                @foreach(($wikidata['claim_evidence'] ?? []) as $claim)
                    @if(is_string($claim['uri'] ?? null) && preg_match('~^https://www\.wikidata\.org/entity/Q[1-9][0-9]*$~D',$claim['uri']))
                        <p class="mb-1">{{ __(ucfirst($claim['kind'] ?? '')) }} (Wikidata): <a href="{{ $claim['uri'] }}" target="_blank" rel="noopener noreferrer">{{ $claim['uri'] }}</a></p>
                    @endif
                @endforeach
                @foreach(($wikidata['differences_from_gnd'] ?? []) as $field => $difference)
                    <p class="mb-1">{{ $field }} — GND: {{ $difference['gnd'] ?? '' }}; Wikidata: {{ $difference['wikidata'] ?? '' }}</p>
                @endforeach
                @if(is_string($wikidata['provenance']['retrieved_at'] ?? null))
                    <p class="text-muted small">{{ __('Source') }}: Wikidata · {{ __('Retrieved') }}: {{ $wikidata['provenance']['retrieved_at'] }}</p>
                @endif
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
