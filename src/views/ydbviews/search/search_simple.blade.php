@extends('yarm::layouts.app')

@section('content')
    @php
        $request = request();
        $defaults = (array) ($simple_defaults ?? []);
        $simpleQuery = (string) $request->query('simple_query', (string) ($defaults['simple_query'] ?? ''));
        $simpleYearFrom = (string) $request->query('simple_year_from', (string) ($defaults['simple_year_from'] ?? ''));
        $simpleYearTo = (string) $request->query('simple_year_to', (string) ($defaults['simple_year_to'] ?? ''));
        $simpleLibrary = (string) $request->query('library', (string) ($defaults['library'] ?? ($library_value ?? 'both')));
        $simplePagination = (string) $request->query('pagination', (string) ($defaults['pagination'] ?? 20));
    @endphp

    <div id="Search" class="{{ config('yarm.sys_name') . ' search-form-container' }}">
        <h3>{{ __('Search') }}</h3>

        <form method="get" action="{{ route('search') }}" class="form-horizontal">
            <div class="form card ids bg-white">
                <div class="row">
                    <div class="col-12">
                        <div class="form-group">
                            <input
                                type="text"
                                id="simple_query"
                                name="simple_query"
                                class="form-control"
                                value="{{ $simpleQuery }}"
                                placeholder="{{ __('Search term(s)') }}"
                                aria-label="{{ __('Search term(s)') }}"
                            >
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12 col-md-3">
                        <div class="form-group">
                            <label for="library" class="font-weight-bold">{{ __('Library') }}</label>
                            <select name="library" id="library" class="custom-select">
                                @foreach ($library as $value => $label)
                                    <option value="{{ $value }}" @selected((string) $value === $simpleLibrary)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="form-group">
                            <label for="simple_year_from" class="font-weight-bold">{{ __('Year from') }}</label>
                            <input type="number" min="1500" max="2100" id="simple_year_from" name="simple_year_from" class="form-control" value="{{ $simpleYearFrom }}">
                        </div>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="form-group">
                            <label for="simple_year_to" class="font-weight-bold">{{ __('Year to') }}</label>
                            <input type="number" min="1500" max="2100" id="simple_year_to" name="simple_year_to" class="form-control" value="{{ $simpleYearTo }}">
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="form-group">
                            <label for="pagination" class="font-weight-bold">{{ __('Res./Page') }}</label>
                            <select name="pagination" id="pagination" class="custom-select">
                                @foreach ($pagination as $value => $label)
                                    <option value="{{ $value }}" @selected((string) $value === $simplePagination)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="search_in" value="refs">
                <input type="hidden" name="showas" value="bibliography">
                <input type="hidden" name="show_GroupRecords" value="all">

                <div class="form-row form-group inputButton mb-0">
                    <div class="col-12 btn-for-loader">
                        <button type="submit" class="btn btn-primary pl-5 pr-5 submit float-right shadow">{!! __('Search') . ' <i class="fa-solid fa-magnifying-glass"></i>' !!}</button>
                        <a href="{{ route('searchForm', array_filter([
                            'advanced' => 1,
                            'Website' => $request->query('Website'),
                            'restr2Groups' => $request->query('restr2Groups'),
                        ], static fn ($value) => $value !== null && $value !== '')) }}" class="btn btn-link float-right mr-3">{{ __('Advanced search') }}</a>
                        <div class="load-loader float-left"></div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
