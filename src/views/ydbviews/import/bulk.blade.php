@extends('yarm::layouts.app')
@section('content')
<div class="card">
    <h4 class="card-header">{{ __('Bulk import — MARCXML') }}</h4>
    <div class="card-body">
        <p>{{ __('Upload one MARCXML file. Records are processed in small background batches with saved progress. ANL and DNB use their existing profile rules, including authority control.') }}</p>
        <p>{{ __('Each record must have a unique MARC 001 identifier. Other input formats are not supported here yet.') }}</p>
        <form method="POST" action="{{ route('bulkImportsStore') }}" enctype="multipart/form-data">
            @csrf
            <label for="bulk-source">{{ __('Source of Data') }}</label>
            <select id="bulk-source" name="datasource" class="form-control mb-3" required>
                @foreach(app(\Yarm\Yarm\Services\ImportProfileService::class)->configuredSourceKeys() as $source)
                    <option value="{{ $source }}">{{ $source }}</option>
                @endforeach
            </select>
            <label for="bulk-file">{{ __('MARCXML file') }}</label>
            <input id="bulk-file" type="file" name="file" accept=".xml" class="form-control-file mb-3" required>
            <button type="submit" class="btn btn-primary">{{ __('Start bulk import') }}</button>
        </form>
        <h5 class="mt-4">{{ __('Recent bulk imports') }}</h5>
        <ul>@foreach($runs as $run)<li><a href="{{ route('bulkImportsShow',$run->id) }}">#{{ $run->id }} — {{ $run->source }} — {{ $run->status }} ({{ $run->total }})</a></li>@endforeach</ul>
    </div>
</div>
@endsection
