@php
    $noteService=app(\Yarm\Yarm\Services\ImportNoteService::class);
    $noteParts=$noteService->editingParts((string)$ref->notes);
@endphp
<input type="hidden" name="notes_manual_only" value="1">
<textarea name="notes" id="notes" class="form-control" placeholder="{{ __('Notes') }}" rows="8" @disabled(!$noteParts['editable'])>{{ old('notes',$noteParts['manual']) }}</textarea>
@if(!$noteParts['editable'])
    <p class="text-warning mt-2">{{ __('Stored import information needs repair. The original notes are preserved when other fields are saved.') }}</p>
@endif
@if($noteParts['blocks'])
    <p class="form-text text-muted">{{ __('Edit bibliographic notes above. Source evidence and import decisions are preserved separately below.') }}</p>
    <details class="mt-2 yarm-import-information">
        <summary>{{ __('Import information') }}</summary>
        @foreach($noteService->readableBlocks($noteParts['blocks']) as $importBlock)
            @if($importBlock['summary'])<p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $importBlock['summary'] }}</p>@endif
            @foreach($importBlock['sections'] as $section)
                <h6 class="mt-3">{{ $section['heading'] }}</h6>
                @if($section['source'] || $section['record_id'])<p>{{ $section['source'] }} {{ $section['record_id'] }}</p>@endif
                @if($section['text'])<div style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $section['text'] }}</div>@endif
                @if($section['xml'])
                    <details class="mt-2"><summary>{{ __('Original MARC record') }}</summary>
                        <pre style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $section['xml'] }}</pre>
                    </details>
                @endif
            @endforeach
            <details class="mt-2"><summary>{{ __('Technical import evidence') }}</summary>
                <pre style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $importBlock['technical'] }}</pre>
            </details>
        @endforeach
    </details>
@endif
