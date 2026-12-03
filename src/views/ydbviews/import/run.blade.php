@extends('yarm::layouts.app')

@section('content')
    @php
        $backToImportUrl = app(\Yarm\Yarm\Services\ExtensionRegistry::class)
            ->apply('import.run.back-url', route('import'), $importRun);
        $lastRefUrl = $importRun->last_ref_id
            ? url(strtolower(config('yarm.sys_name')) . '/refs/' . $importRun->last_ref_id . '/edit')
            : null;
    @endphp

    @if($importRun->status === 'queued')
        <meta http-equiv="refresh" content="1">
    @elseif($importRun->status === 'running')
        <meta http-equiv="refresh" content="5">
    @endif

    <div class="{{ strtolower(config('yarm.sys_name')) }}">
        <h4 class="card-header">
            {{ __('Background import') }} #{{ $importRun->id }}
        </h4>

        <div class="card">
            <div class="card-body">
                @php
                    $total = max(1, (int) $importRun->total);
                    $percent = min(100, (int) floor(((int) $importRun->processed / $total) * 100));
                @endphp

                <div class="mb-3">
                    <strong>{{ __('Status') }}:</strong> {{ __($importRun->status) }}
                </div>

                @if($importRun->status === 'queued')
                    <div class="alert alert-info">
                        {{ __('The import is queued and waiting for a background worker.') }}
                    </div>
                @elseif($importRun->status === 'running')
                    <div class="alert alert-info">
                        {{ __('The import is currently running in the background.') }}
                    </div>
                @endif

                <div class="progress mb-3" style="height: 24px;">
                    <div class="progress-bar" role="progressbar" style="width: {{ $percent }}%;" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                        {{ $percent }}%
                    </div>
                </div>

                <table class="table table-sm">
                    <tbody>
                    <tr>
                        <th>{{ __('Processed') }}</th>
                        <td>{{ $importRun->processed }} / {{ $importRun->total }}</td>
                    </tr>
                    <tr>
                        <th>{{ __('Imported') }}</th>
                        <td>{{ $importRun->imported }}</td>
                    </tr>
                    <tr>
                        <th>{{ __('Updated') }}</th>
                        <td>{{ $importRun->updated }}</td>
                    </tr>
                    <tr>
                        <th>{{ __('Not imported') }}</th>
                        <td>{{ $importRun->skipped }}</td>
                    </tr>
                    <tr>
                        <th>{{ __('Failed') }}</th>
                        <td>{{ $importRun->failed }}</td>
                    </tr>
                    @if($importRun->source_format)
                        <tr>
                            <th>{{ __('Format') }}</th>
                            <td>{{ $importRun->source_format }}</td>
                        </tr>
                    @endif
                    @if($importRun->started_at)
                        <tr>
                            <th>{{ __('Started') }}</th>
                            <td>{{ $importRun->started_at }}</td>
                        </tr>
                    @endif
                    @if($importRun->finished_at)
                        <tr>
                            <th>{{ __('Finished') }}</th>
                            <td>{{ $importRun->finished_at }}</td>
                        </tr>
                    @endif
                    </tbody>
                </table>

                @if($importRun->message)
                    @php
                        $message = preg_replace(
                            '/\s*<br>\s*<a\b[^>]*\bid=[\'"]download_not_exported[\'"][^>]*>.*?<\/a>/is',
                            '',
                            (string) $importRun->message
                        );
                        // The message of a duplicate-only import already says that nothing new was imported.
                        $messageHasNotice = str_contains($message, __('No new records were imported. One or more selected records already exist.'));
                    @endphp
                    <div class="alert alert-{{ $importRun->resultAlert() }}">
                        @if($importRun->resultAlert() === 'warning' && !$messageHasNotice)
                            <strong>{{ __('No new records were imported.') }}</strong><br>
                        @endif
                        {!! $message !!}
                    </div>
                @endif

                @if($importRun->error)
                    <div class="alert alert-danger">{!! nl2br(e(preg_replace('/<br\s*\/?\s*>/i', "\n", (string) $importRun->error))) !!}</div>
                @endif

                @if(($importRun->skipped > 0 || $importRun->failed > 0) && trim((string) $importRun->skipped_records) !== '')
                    <a href="{{ route('importRunsDownloadSkipped', ['id' => $importRun->id]) }}" class="btn btn-light shadow">
                        {{ __("Download not imported datasets") }}
                    </a>
                @endif

                @if($importRun->last_ref_id)
                    <a href="{{ $lastRefUrl }}" class="btn btn-primary shadow">
                        {{ __('Open last imported dataset') }}
                    </a>
                @endif

                <a href="{{ $backToImportUrl }}" class="btn btn-secondary shadow">{{ __('Back to import') }}</a>
            </div>
        </div>
    </div>
@endsection
