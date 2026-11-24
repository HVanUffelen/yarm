<ul class="result">
    @include('yarm::extensions.slot', ['slot' => 'citation.details'])
    @if ($data['ids'] != '')
        <li>@lang('Identifiers')</li>
        <ul class="result2">
            {!! $data['ids']!!}
        </ul>
    @endif
    @if ($data['links'] != '')
        <li>@lang('Links')</li>
        <ul class="result2">
            {!!$data['links']!!}
        </ul>
    @endif
    @can(['show-yarm-files'])
        @if ($data['onlyYarm'] != '')
            <li>@lang('Only (visible) for ' . strtolower(config('yarm.sys_name'))  . '-editors')</li>
            {!! $data['onlyYarm']!!}
        @endif
    @endcan
</ul>
