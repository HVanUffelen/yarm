<!DOCTYPE html>
@php
    $laravelVersion = \Illuminate\Foundation\Application::VERSION;
@endphp

<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{config('yarm.sys_name')}}</title>
    <!-- Fonts -->
    {{-- <link rel="dns-prefetch" href="//fonts.gstatic.com">
     <link href="https://fonts.googleapis.com/css?family=Nunito" rel="stylesheet">--}}

    <!-- Styles -->
    <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <link href="{{ url(mix('/css/app.css')) }}" rel="stylesheet">

    {{-- Jquery --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.12.1/jquery-ui.min.css"/>

    {{-- Favicon --}}
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('images/favicon.ico') }}">

    <meta name="msapplication-TileColor" content="#1972af">
    <meta name="theme-color" content="#1972af">

</head>

@if((auth()->user()?->isWebsite()) and Session::has('hideLayout'))
    <body class="view-iframe"
@else
    <body class="view-website">
    @endif


    @if((auth()->user() && auth()->user()->email_verified_at != null) || !auth()->user())
        <div class="container {{((isset($showFullWidth)) ? 'ml-0 mr-0 mw-100 mw-large':'')}}"
             id="app" {!! (!Session::has('hideLayout'))? 'style="padding-top:0"':'style="padding-top:0"' !!}>
            @if(!Session::has('hideLayout'))
                @if((auth()->user() && auth()->user()->email_verified_at != null) || !auth()->user())
                    @include('yarm::ydbviews.navbar.navbar')
                @endif
            @endif

            @if (Request::is('dashboard'))
                <main class="py-4">
                    @yield('content')
                </main>
            @else
                @if(Request::is('/'))
                    @if (Auth()->user() == null  &&  config('yarm.login_obligatory') == true)
                        @include('yarm::ydbviews.home.welcome_login')
                    @else
                        @include('yarm::ydbviews.home.welcome')
                    @endif
                @endif
                @if(auth()->user()?->isWebsite() && Session::has('hideLayout'))
                    <div class="row">
                        @else
                            <div class="row my-4">
                                @endif
                                <div class="{!! (!Session::has('hideLayout'))? ((isset($showFullWidth)) ? 'col-md-12 col-lg-12':'col-md-8 col-lg-8'):'col-md-12 col-lg-12' !!}">
                                    <div class="container">
                                        @include('yarm::ydbviews.messages.messages')
                                        @yield('content')
                                    </div>
                                </div>
                                @if(Request::is(strtolower(config('yarm.sys_name')). '/showSelected') || Request::is(strtolower(config('yarm.sys_name')). '/search') || Request::is(strtolower(config('yarm.sys_name')). '/searchForm') || Request::is(strtolower(config('yarm.sys_name')). '/searchFormRefine') || Request::is(strtolower(config('yarm.sys_name')). '/visualisations/searchForm') || Request::is(strtolower(config('yarm.sys_name')). '/visualisations/selectedDataOnclick') || Request::is(strtolower(config('yarm.sys_name')). '/review/auto-checked/show') || Route::currentRouteName() == 'showPreSelectedDatashowSelected')
                                    <div class="{!! (!Session::has('hideLayout'))? 'col-md-4 col-lg-4':'col-md-12 col-lg-12' !!}">
                                        @include('yarm::ydbviews.shared.search.search_sidebar')
                                    </div>
                                @elseif(Request::is('/'))
                                    <div class="col-md-4 col-lg-4">
                                        @include('yarm::ydbviews.home.home_sidebar')
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                    @if(!Session::has('hideLayout'))
                        <footer id="footer" class="text-center">
                            <p>
                                {{strtoupper(config('yarm.sys_name')) . " (" . config('yarm.sys_version') . " - Laravel " . $laravelVersion .") - " . str_replace('_',' ',config('yarm.sys_organisation')) . ' - ' . date("Y")}} &copy;</p>
                        </footer>
                    @endif

                    <script>
                        YARM = {};
                        /* YARM.authorAutoCompleteURL = '{{url('autocomplete')}}' */
                        @php
                            $voyantInputUrl = config('yarm.voyant_input_url');
                        @endphp
                        @if (config('app.env') !== 'local')
                            YARM.base_url = '{{secure_url('/')}}';
                        YARM.voyant_url = '{{config('yarm.voyant_url', 'https://removed-host.invalid')}}';
                        @else
                            YARM.base_url = '{{url('/')}}';
                        YARM.voyant_url = 'http://127.0.0.1:8888';
                        @endif
                        YARM.voyant_input_url = '{{rtrim($voyantInputUrl, '/')}}';

                        /* Todo Lang */

                        YARM.select2_placeholder_parent_translations = {
                            "parent-selectTrans": '{{__("Search for parent translations")}}',
                            "parent-selectAdapt": '{{__("Search for parent adaptations")}}',
                            "parent-selectPub": '{{__("Search for parent publications")}}',
                            "child-selectTrans": '{{__("Search for child translations")}}',
                            "child-selectAdapt": '{{__("Search for child adaptations")}}',
                            "child-selectPub": '{{__("Search for child publications")}}',
                        };

                        YARM.select2_placeholder_choose = '{{__("Choose")}}';
                        YARM.add_place_title_modal = '{{__('Add new place for visualisations (maps)')}}';
                        YARM.edit_model_title = '{{__('Edit')}}';
                        YARM.bookshelf_title = '{{__('Your bookshelf')}}';
                        YARM.bookshelf_add_message1 = '{{__('Add ')}}';
                        YARM.bookshelf_add_message2 = '{{__('to your bookshelf ?')}}';
                        YARM.bookshelf_add_button = '{{__('Add')}}';
                        YARM.bookshelf_sending = '{{__('Sending ...')}}';
                        YARM.admin_table_add = '{{__('Add new data')}}';
                        YARM.delete_this = '{{__('Do you really want to delete ')}}';
                        YARM.sys_name = '{{config('yarm.sys_name', 'yarm')}}'


                    </script>

                    {{--<script src="{{ asset('vendor/unisharp/laravel-ckeditor/ckeditor.js') }}"></script>--}}

                    {{--Todo move script to app/js--}}
                    <script src="{{ asset('js/echarts-en.js') }}"></script>
                    <script src="{{ asset('js/echarts-gl.min.js') }}"></script>
                    <script src="{{ asset('js/world.js') }}"></script>
                    {{--<script src="{{ url(mix('js/echarts-en.js')) }}"></script>
                    <script src="{{ url(mix('js/echarts-gl.min.js')) }}"></script>
                    <script src="{{ url(mix('js/world.js')) }}"></script>--}}
                    <script src="https://kit.fontawesome.com/a34733d23a.js"
                            crossorigin="anonymous"></script>
                    @yield("additionaljsscripts")

                    <script src="{{ url(mix('js/app.js')) }}"></script>

                    @if (class_exists(\Yarm\Analyze\AnalyzeServiceProvider::class))
                        <script src="{{ asset('vendor/analyze/analyze.js') }}"></script>
                    @endif
                    @if (class_exists(\Yarm\Servicetools\ServicetoolsServiceProvider::class))
                        <script src="{{ asset('vendor/servicetools/comments_on_publication_modal.js') }}"></script>
                        <script src="{{ asset('vendor/servicetools/clean_publisher.js') }}"></script>
                        <script src="{{ asset('vendor/servicetools/file_modal.js') }}"></script>
                    @endif
                    @if (class_exists(\Yarm\Phaidra\PhaidraServiceProvider::class))
                        <script src="{{ asset('vendor/phaidra/r4phaidra_checkbox.js') }}"></script>
                    @endif
                    @if (class_exists(\Yarm\Visualizations\VisualizationsServiceProvider::class))
                        <script src="{{ asset('vendor/visualizations/visualizations.js') }}"></script>
                    @endif
                    @if (class_exists(\Yarm\Bookshelf\BookshelfServiceProvider::class))
                        <script src="{{ asset('vendor/bookshelf/bookshelf.js') }}"></script>
                    @endif
                    @if (class_exists(\Yarm\Icontxt\IcontxtServiceProvider::class))
                        <script src="{{ asset('vendor/icontxt/icontxt.js') }}"></script>
                    @endif

                    {{--    <script src="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.12.1/jquery-ui.min.js"></script>--}}
                    @yield("inlinejs")
                @else
                    <main class="py-4">
                        @yield('content')
                    </main>
                    <footer id="footer" class="text-center">
                        <p>
                            {{strtoupper(config('yarm.sys_name')) . " (" . config('yarm.sys_version') . " - Laravel " . $laravelVersion .") - " . str_replace('_',' ',config('yarm.sys_organisation')) . ' - ' . date("Y")}} &copy;</p>
                    </footer>
    @endif
    </body>
</html>
