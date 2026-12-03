@extends('yarm::layouts.app')
@section('content')
<div class="card">
    <h4 class="card-header">{{ __('Bulk import') }} #{{ $run->id }} — {{ $run->source }}</h4>
    <div class="card-body">
        <p>{{ __('Status') }}: <strong>{{ $run->status }}</strong> · {{ __('Records staged') }}: {{ $run->total }}</p>
        <p>{{ __('Saved outcomes') }}: @foreach($counts as $status=>$count)<span class="mr-3">{{ $status }}: {{ $count }}</span>@endforeach</p>
        @if($run->error)<div class="alert alert-danger">{{ $run->error }}</div>@endif
        @if(!$run->staged_at)<p>{{ __('The complete file is validated and indexed before any bibliographic records are imported.') }}</p>@endif
        <p>{{ __('Pause takes effect after the current record or staging batch. Resume retains committed records. Retry processes failed records and any remaining pending records under the current profile policy; skipped records are not retried automatically.') }}</p>
        <form method="POST" action="{{ route('bulkImportsControl',$run->id) }}" class="mb-3">
            @csrf
            <button class="btn btn-secondary" name="action" value="pause">{{ __('Pause') }}</button>
            <button class="btn btn-primary" name="action" value="resume">{{ __('Resume') }}</button>
            <button class="btn btn-warning" name="action" value="retry">{{ __('Retry failed / continue with current policy') }}</button>
        </form>
        <a href="{{ route('bulkImportsDownload',$run->id) }}">{{ __('Download failed and skipped records') }}</a>
        <span class="ml-3">{{ __('Refresh this page to update progress.') }}</span>
        <form method="GET" action="{{ route('bulkImportsShow',$run->id) }}" class="mt-3">
            <label for="bulk-result-status">{{ __('Show results') }}</label>
            <select id="bulk-result-status" name="status">
                <option value="">{{ __('All') }}</option>
                @foreach(['pending','imported','updated','existing','skipped','failed'] as $status)
                    <option value="{{ $status }}" @selected(request('status')===$status)>{{ $status }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-light">{{ __('Filter') }}</button>
        </form>
        <div class="table-responsive mt-3"><table class="table table-sm">
            <thead><tr><th>#</th><th>{{ __('Source identifier') }}</th><th>{{ __('Status') }}</th><th>{{ __('Attempts') }}</th><th>{{ __('Record') }}</th><th>{{ __('Result') }}</th></tr></thead>
            <tbody>@foreach($items as $item)<tr><td>{{ $item->position }}</td><td>{{ $item->source_id }}</td><td>{{ $item->status }}</td><td>{{ $item->attempts }}</td><td>{{ $item->ref_id }}</td><td>{{ $item->message }}</td></tr>@endforeach</tbody>
        </table></div>
        {{ $items->links() }}
        <a href="{{ route('bulkImports') }}">{{ __('All bulk imports') }}</a>
    </div>
</div>
@endsection
