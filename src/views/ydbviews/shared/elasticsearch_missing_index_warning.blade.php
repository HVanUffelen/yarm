@php
    $user = auth()->user();
    $showElasticsearchIndexWarning = $user
        && !$user->isWebsite()
        && \Yarm\Yarm\Support\ElasticsearchSupport::isEnabled()
        && !\Yarm\Yarm\Support\ElasticsearchSupport::isAvailable();
@endphp

@if ($showElasticsearchIndexWarning)
    <div class="alert alert-warning" role="alert">
        <span class="font-weight-bold">{{ __('Elasticsearch is enabled, but the configured index does not exist.') }}</span>
        {{ __('Full-text search and Elasticsearch citations are disabled.') }}
        <span class="font-weight-bold">{{ __('Index') }}:</span>
        {{ config('elasticsearch.default_index', 'refs') }}
    </div>
@endif
