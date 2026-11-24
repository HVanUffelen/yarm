@php
    $user = auth()->user();
    $showElasticsearchIndexWarning = $user
        && !$user->isWebsite()
        && app(\Yarm\Yarm\Contracts\SearchIndex::class)->enabled()
        && !app(\Yarm\Yarm\Contracts\SearchIndex::class)->available();
@endphp

@if ($showElasticsearchIndexWarning)
    <div class="alert alert-warning" role="alert">
        <span class="font-weight-bold">{{ __('The configured search index is unavailable.') }}</span>
        {{ __('Full-text search and indexed citations are disabled.') }}
    </div>
@endif
