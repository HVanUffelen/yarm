<nav class="main navbar navbar-expand-md navbar-light bg-white shadow-sm">
    <div class="container">
        <a class="navbar-brand m-0 p-0" href="{{ url('/') }}">
            <img style="display: inline-block; width: 65px"
                 src="{{asset('images/logo_'.strtolower(config('yarm.sys_name')).'.png')}}">
        </a>

        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent"
                aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <!-- Left Side Of Navbar -->
            <ul class="navbar-nav mr-auto d-flex flex-wrap">

                @if (Auth()->user() == null  &&  config('yarm.login_obligatory') == true)
                    @php($access = false)
                @else
                    @php($access = true)
                    @if (config('yarm.groups') == true)
                        @php($accessGroups = true)
                    @else
                        @php($accessGroups = false)
                    @endif
                @endif

                @if($access)
                    {{-- Home --}}
                    <li class="nav-item">
                        <a class="nav-link {{Request::route()->getName() === 'home' . strtoupper(config('yarm.sys_name')) ? 'active' : ''}}"
                           href="{{route('home' . strtoupper(config('yarm.sys_name')))}}">@lang('Home')</a>
                    </li>

                    {{-- Show --}}
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="" id="navbarDropdown" role="button"
                           data-toggle="dropdown"
                           aria-haspopup="true" aria-expanded="false">
                            @lang('Show')
                        </a>
                        <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                            <a class="dropdown-item"
                               href="{{url('/' .strtolower(config('yarm.sys_name')) .'/showSelected/all')}}"> @lang('All')</a>
                            <div class="dropdown-divider"></div>
                            @if(!auth()->user()?->isWebsite())
                                <a class="dropdown-item"
                                   href="{{url('/' .strtolower(config('yarm.sys_name')) .'/showSelected/Own')}}">@lang('Own records')</a>
                            @endif

                            @if ((Auth()->user() !== null))

                                @if(Auth()->user()->groupsEnabled()?->first !== null && $accessGroups)
                                    <a class="dropdown-item"
                                       href="{{url('/' .strtolower(config('yarm.sys_name')) .'/showSelected/Groups')}}">@lang('Records Group(s)')</a>
                                @endif
                                <div class="dropdown-divider"></div>
                            @endif
                            <a class="dropdown-item"
                               href="{{url('/' .strtolower(config('yarm.sys_name')) .'/showSelected/LastEdited')}}">@lang('Last edited')</a>
                            <a class="dropdown-item"
                               href="{{url('/' .strtolower(config('yarm.sys_name')) .'/showSelected/LastPublished')}}">@lang('Last published')</a>
                            @if(auth()->user()?->isAdmin())
                                <a class="dropdown-item"
                                   href="{{url('/' .strtolower(config('yarm.sys_name')) .'/showSelected/Denied')}}">@lang('Denied records')</a>
                            @endif
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item"
                               href="{{url('/' .strtolower(config('yarm.sys_name')) .'/showSelected/Today')}}">@lang('Today')</a>
                            <a class="dropdown-item"
                               href="{{url('/' .strtolower(config('yarm.sys_name')) .'/showSelected/Last7days')}}">@lang('Last 7 days')</a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item"
                               href="{{url('/' .strtolower(config('yarm.sys_name')) .'/showSelected/ThisYear')}}">@lang('This year')</a>
                            <a class="dropdown-item"
                               href="{{url('/' .strtolower(config('yarm.sys_name')) .'/showSelected/LastYear')}}">@lang('Last year')</a>
                            {{--<div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="/">Help</a>--}}
                        </div>
                    </li>

                    {{-- Search --}}
                    <li class="nav-item">
                        <a class="nav-link {{Request::route()->getName() === 'searchForm' ? 'active' : ''}}"
                           href="{{route('searchForm')}}">@lang('Search')</a>
                    </li>
                @endif

                {{-- Bookshelf --}}
                @if (config('bookshelf.bookshelf_present') == true && Auth()->user() !== null)
                    <li class="nav-item">
                        <a class="nav-link {{Request::route()->getName() === '/bookshelf/bookshelfForm' ? 'active' : ''}}"
                           href="{{route('bookshelfForm')}}">@lang('Bookshelf')</a>
                    </li>

                    {{-- Tools --}}
                    @if (config('analyze.analyze_present') == true)
                        <li class="nav-item">
                            <a class="nav-link {{Request::route()->getName() === '/tools//toolsForm' ? 'active' : ''}}"
                               href="{{route('toolsForm')}}">@lang('Analyze')</a>
                        </li>
                    @endif
                @endif

                {{--Visualisations--}}
                @if ($access == true && config('visualizations.visualizations_present') == true )
                    <li class="nav-item dropdown">
                        <a id="dropdownMenu1" href="#" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                           class="nav-link dropdown-toggle">@lang('Visualize')</a>
                        <ul aria-labelledby="dropdownMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                <a class=" dropdown-item {{Request::route()->getName() === 'searchForm'}}"
                                   href="{{url(strtolower(config('yarm.sys_name')).'/visualisations/searchForm?form=History')}}">@lang('History')</a>
                                <div class="dropdown-divider"></div>
                            </li>
                            <li class="dropdown-submenu">
                                <a id="dropdownMaps" href="#" role="button" data-toggle="dropdown"
                                   aria-haspopup="true" aria-expanded="false" class="dropdown-item dropdown-toggle">
                                    @lang('Map Charts')
                                </a>
                                <ul aria-labelledby="dropdownMaps" class="dropdown-menu user border-0 shadow">
                                    <li>
                                        <a class="dropdown-item {{Request::route()->getName() === 'searchForm'}}"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/visualisations/searchForm?form=MapCities')}}">@lang('Cities Worldmap')
                                        </a>
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item {{Request::route()->getName() === 'searchForm'}}"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/visualisations/searchForm?form=MapCountries')}}">@lang('Countries Worldmap')
                                        </a>
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item {{Request::route()->getName() === 'searchForm'}}"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/visualisations/searchForm?form=MapGlobe')}}">@lang('3D Globe')
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item {{Request::route()->getName() === 'searchForm'}}"
                                   href="{{url(strtolower(config('yarm.sys_name')) .'/visualisations/searchForm?form=Relations')}}">@lang('Relations')</a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item {{Request::route()->getName() === 'searchForm'}}"
                                   href="{{url(strtolower(config('yarm.sys_name')) .'/visualisations/searchForm?form=Statistics')}}">@lang('Statistics')</a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item {{Request::route()->getName() === 'searchForm'}}"
                                   href="{{url(strtolower(config('yarm.sys_name')) .'/visualisations/searchForm?form=TimeLine')}}">@lang('Timeline')</a>

                                {{--                                <div class="dropdown-divider"></div>--}}
                                {{--                                <a class="dropdown-item" href="/">@lang('Help')</a>--}}
                            </li>
                        </ul>
                    </li>
                @endif
                {{-- Add --}}
                @can(['create-ref'])
                    <li class="nav-item">
                        <a class="nav-link {{Request::route()->getName() === 'create' ? 'active' : ''}}"
                           href="{{route('create')}}">@lang('Add')</a>
                    </li>
                @endcan
                {{-- iConTxt --}}
                @if (auth()->user() && config('icontxt.icontxt_present') == true
                && (in_array(auth()->user()->id, config('icontxt.icontxt_copyBib'))
                OR in_array(auth()->user()->id, config('icontxt.icontxt_uploaders', []))
                OR in_array(auth()->user()->id, config('icontxt.icontxt_admin'))
                OR in_array(auth()->user()->id, config('icontxt.icontxt_editors', []), true)))
                    <li class="nav-item dropdown">
                        <a id="dropdownMenu1" href="#" data-toggle="dropdown" aria-haspopup="true"
                           aria-expanded="false"
                           class="nav-link dropdown-toggle">@lang('iConTxt')</a>
                        <ul aria-labelledby="dropdownMenu1" class="dropdown-menu border-0 shadow">
                            <li>
                                @if (auth()->user() && config('icontxt.icontxt_present') == true && in_array(auth()->user()->id, config('icontxt.icontxt_copyBib')))
                                    <a class="dropdown-item" href="{{'/import'}}">
                                        @lang('Import data bibliography')</a>
                                @endif
                                @if (auth()->user() && config('icontxt.icontxt_present') == true
                                    && (in_array(auth()->user()->id, config('icontxt.icontxt_admin'))
                                    || in_array(auth()->user()->id, config('icontxt.icontxt_uploaders', []))))
                                    <div class="dropdown-divider"></div>
                                    @if (in_array(auth()->user()->id, config('icontxt.icontxt_admin')))
                                    <a class="dropdown-item" href="{{ route('iConTxtChatbot') }}">
                                        @lang('Chatbot')</a>
                                    <div class="dropdown-divider"></div>
                                    @endif
                                    <a class="dropdown-item"
                                       href="{{'/upload'}}">
                                        @lang('Upload file and get Metadata')</a>
                                @endif
                                @if (auth()->user() && config('icontxt.icontxt_present') == true
                                    && in_array(auth()->user()->id, config('icontxt.icontxt_editors', []), true))
                                    <div class="dropdown-divider"></div>
                                    <h6 class="dropdown-header">@lang('Editor')</h6>
                                    <a class="dropdown-item" href="{{ route('reviewIConTxt') }}">
                                        @lang('Review generated files')</a>
                                @endif
                                @if (auth()->user() && config('icontxt.icontxt_present') == true
                                    && (in_array(auth()->user()->id, config('icontxt.icontxt_admin'))
                                    || in_array(auth()->user()->id, config('icontxt.icontxt_uploaders', []))))
                                    @if (in_array(auth()->user()->id, config('icontxt.icontxt_admin')))
                                    <div class="dropdown-divider"></div>
                                    <h6 class="dropdown-header">@lang('Admin')</h6>
                                    <a class="dropdown-item" href="{{ route('iConTxtAiUsage') }}">
                                        @lang('AI Usage')</a>
                                    <a class="dropdown-item" href="{{ route('icontxtFailureReviews') }}">
                                        @lang('Failure Reviews')</a>
                                    <a class="dropdown-item" href="{{ route('icontxtReceptionSourceAudit') }}">
                                        @lang('Reception Source Audit')</a>
                                    <a class="dropdown-item" href="{{ route('icontxtReceptionSourceRightsRules') }}">
                                        @lang('Reception Source Rights Rules')</a>
                                    @endif
                                @endif
                                {{--<div class="dropdown-divider"></div>
                                <a tabindex="-1" class="dropdown-item"
                                   href="{{url(strtolower(config('yarm.sys_name')) .'/dataCleaningManual')}}">@lang('Manual Data Cleaning')</a>
                                <div class="dropdown-divider"></div>
                                --}}{{--
                                <a tabindex="-1" class="dropdown-item"
                                   href="{{url(strtolower(config('yarm.sys_name')) .'/addDataList')}}">@lang('Import Ids_Data')</a>--}}
                            </li>
                        </ul>
                    </li>
                @endif
                {{-- Import --}}
                @can(['import-ref'])
                    <li class="nav-item">
                        <a class="nav-link {{Request::route()->getName() === 'import' ? 'active' : ''}}"
                           href="{{route('import')}}">@lang('Import')</a>
                    </li>
                    {{--<li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="" id="navbarDropdown" role="button"
                    data-toggle="dropdown"
                    aria-haspopup="true" aria-expanded="false">
                    @lang('Import')
                    </a>
                    <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                    <a class="dropdown-item {{Request::route()->getName() === 'import'}}"
                    href="{{route('import')}}"> @lang('Import')</a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="/">@lang('Help')</a>
                    </div>
                    </li>--}}
                @endcan

                @if (config('adminnames.adminnames_present') == true )
                    @can (['edit-names'])
                        <li class="nav-item dropdown">
                            <a id="dropdownMenu1" href="#" data-toggle="dropdown" aria-haspopup="true"
                               aria-expanded="false"
                               class="nav-link dropdown-toggle">@lang('Names')</a>
                            <ul aria-labelledby="dropdownMenu1" class="dropdown-menu border-0 shadow">
                                <li>
                                    <a class="dropdown-item"
                                       href="{{url(strtolower(config('yarm.sys_name')) .'/allRefNames')}}">
                                        @lang('All Ref names')</a>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item"
                                       href="{{url(strtolower(config('yarm.sys_name')) .'/allUncheckedRefNames')}}">
                                        @lang('Unchecked Ref names')</a>
                                    <div class="dropdown-divider"></div>
                                    <a tabindex="-1" class="dropdown-item"
                                       href="{{url(strtolower(config('yarm.sys_name')) .'/dataCleaningManual')}}">@lang('Manual Data Cleaning')</a>
                                    <div class="dropdown-divider"></div>
                                    <a tabindex="-1" class="dropdown-item"
                                       href="{{url(strtolower(config('yarm.sys_name')) .'/addDataList')}}">@lang('Import Ids_Data')</a>
                                </li>
                            </ul>
                        </li>
                    @endcan
                @endif
                {{--Admin--}}
                @if(auth()->user()?->isAdmin())
                    {{-- For dups checker
                    <li class="nav-item">
                    <a class="nav-link {{Request::route()->getName() === 'searchDup' ? 'active' : ''}}"
                    href="{{route('searchDup')}}">@lang('DupChecker')</a>
                    </li>--}}
                    @if (config('adminkeywords.adminkeywords_present') == true)
                        <li class="nav-item dropdown">
                            <a id="dropdownMenu1" href="#" data-toggle="dropdown" aria-haspopup="true"
                               aria-expanded="false"
                               class="nav-link dropdown-toggle">@lang('Keywords')</a>
                            <ul aria-labelledby="dropdownMenu1" class="dropdown-menu border-0 shadow">
                                <li>
                                    <a tabindex="-1" class="dropdown-item"
                                       href="{{url(strtolower(config('yarm.sys_name')) .'/keywords/edit/0')}}">@lang('Keywords optimization')</a>
                                    <div class="dropdown-divider"></div>
                                    <a tabindex="-1" class="dropdown-item"
                                       href="{{url(strtolower(config('yarm.sys_name')) .'/keywords')}}">@lang('All keywords')</a>
                                </li>
                            </ul>
                        </li>
                    @endif
                    <li class="nav-item dropdown">
                        <a id="dropdownMenu1" href="#" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                           class="nav-link dropdown-toggle">@lang('Admin')</a>
                        <ul aria-labelledby="dropdownMenu1" class="dropdown-menu border-0 shadow">
                            <li class="dropdown-submenu">
                                <a id="dropdownAdminTables" href="#" role="button" data-toggle="dropdown"
                                   aria-haspopup="true" aria-expanded="false"
                                   class="dropdown-item dropdown-toggle">@lang('Tables')</a>
                                <ul aria-labelledby="dropdownAdminTables" class="dropdown-menu admin border-0 shadow">
                                    <li>
                                        <a tabindex="-1" class="dropdown-item"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/adminTables?Model=comment')}}">@lang('Comments')</a>
                                        <a tabindex="-1" class="dropdown-item"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/adminTables?Model=format')}}">@lang('Formats')</a>
                                        <a tabindex="-1" class="dropdown-item"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/adminTables?Model=genre')}}">@lang('Genres')</a>
                                        <a tabindex="-1" class="dropdown-item"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/adminTables?Model=group')}}">@lang('Groups')</a>
                                        <a tabindex="-1" class="dropdown-item"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/adminTables?Model=identifier_type')}}">@lang('Identifier Types')</a>
                                        <a tabindex="-1" class="dropdown-item"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/adminTables?Model=language')}}">@lang('Languages')</a>
                                        <a tabindex="-1" class="dropdown-item"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/adminTables?Model=name')}}">@lang('Names')</a>
                                        <a tabindex="-1" class="dropdown-item"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/adminTables?Model=place')}}">@lang('Places')</a>
                                        <a tabindex="-1" class="dropdown-item"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/adminTables?Model=role')}}">@lang('Roles')</a>
                                        <a tabindex="-1" class="dropdown-item"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/adminTables?Model=statuse')}}">@lang('Statuses')</a>
                                        <a tabindex="-1" class="dropdown-item"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/adminTables?Model=style')}}">@lang('Styles')</a>
                                        <a tabindex="-1" class="dropdown-item"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/adminTables?Model=type')}}">@lang('Types')</a>
                                    </li>
                                </ul>
                            </li>
                            <div class="dropdown-divider"></div>
                            <li class="dropdown-submenu">
                                <a id="dropdownUserTables" href="#" role="button" data-toggle="dropdown"
                                   aria-haspopup="true" aria-expanded="false"
                                   class="dropdown-item dropdown-toggle">@lang('User Tables')</a>
                                <ul aria-labelledby="dropdownUserTables" class="dropdown-menu user border-0 shadow">
                                    <li>
                                        <a tabindex="-1" class="dropdown-item"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/adminTables?Model=user')}}">@lang('Users')</a>
                                        {{--<a tabindex="-1" class="dropdown-item"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/adminTables?Model=option')}}">@lang('User Options')</a>--}}
                                        <a tabindex="-1" class="dropdown-item"
                                           href="{{url(strtolower(config('yarm.sys_name')) .'/adminTables?Model=roles4user')}}">@lang('User Roles')</a>
                                    </li>
                                </ul>
                            </li>
                            @if (config('adminnames.adminnames_present') == true || config('servicetools.servicetools_present') == true )
                                <div class="dropdown-divider"></div>
                                <li class="dropdown-submenu">
                                    <a id="dropdownDataCleaning" href="#" role="button" data-toggle="dropdown"
                                       aria-haspopup="true" aria-expanded="false"
                                       class="dropdown-item dropdown-toggle">@lang('Data Cleaning')</a>
                                    <ul aria-labelledby="dropdownDataCleaning"
                                        class="dropdown-menu user border-0 shadow">
                                        @if (config('adminnames.adminnames_present') !== true || config('servicetools.servicetools_present') == true )
                                            @if (config('adminnames.adminnames_present') == true )
                                                <li class="dropdown-submenu">
                                                    <a id="dropdownDataCleaningNames" href="#" role="button"
                                                       data-toggle="dropdown"
                                                       aria-haspopup="true" aria-expanded="false"
                                                       class="dropdown-item dropdown-toggle">@lang('Names')</a>
                                                    <ul aria-labelledby="dropdownDataCleaningNames"
                                                        class="dropdown-menu user border-0 shadow">
                                                        <li>
                                                            <a tabindex="-1" class="dropdown-item"
                                                               href="{{url(strtolower(config('yarm.sys_name')) .'/dataCleaningManual')}}">@lang('Manual Data Cleaning')</a>
                                                            <div class="dropdown-divider"></div>
                                                            <a tabindex="-1" class="dropdown-item"
                                                               href="{{url(strtolower(config('yarm.sys_name')) .'/dataCleaningList')}}">@lang('List Possible Duplicates')</a>
                                                            <div class="dropdown-divider"></div>
                                                            <a tabindex="-1" class="dropdown-item"
                                                               href="{{url(strtolower(config('yarm.sys_name')) .'/addDataList')}}">@lang('Import VIAF -and WIKI data')</a>
                                                            @endif
                                                            @if (config('servicetools.servicetools_present') == true )
                                                                @if (config('adminnames.adminnames_present') !== true )
                                                                    <div class="dropdown-divider"></div>
                                                                @endif
                                                                <a tabindex="-1" class="dropdown-item"
                                                                   href="{{url('/updateViaf')}}">@lang('Update VIAF data')</a>
                                                            @endif
                                                        </li>
                                                    </ul>
                                                </li>
                                            @endif
                                            @if (config('servicetools.servicetools_present') == true )
                                                <div class="dropdown-divider"></div>
                                                <li class="dropdown-submenu">
                                                    <a id="dropdownDataCleaningRefs" href="#" role="button"
                                                       data-toggle="dropdown"
                                                       aria-haspopup="true" aria-expanded="false"
                                                       class="dropdown-item dropdown-toggle">@lang('Refs')</a>
                                                    <ul aria-labelledby="dropdownDataCleaningRefs"
                                                        class="dropdown-menu user border-0 shadow">
                                                        <li>
                                                            <a tabindex="-1" class="dropdown-item"
                                                               href="{{url(strtolower(config('yarm.sys_name')) .'/commentsOnIllustrations')}}">@lang('Comments on illustrations')</a>
                                                            <div class="dropdown-divider"></div>
                                                            <a tabindex="-1" class="dropdown-item"
                                                               href="{{url(strtolower(config('yarm.sys_name')) .'/commentsOnTranslation')}}">@lang('Comments on translation')</a>
                                                            <div class="dropdown-divider"></div>
                                                            <a tabindex="-1" class="dropdown-item"
                                                               href="{{url(strtolower(config('yarm.sys_name')) .'/commentsOnPrefacePostface')}}">@lang('Comments on preface/postface')</a>
                                                            <div class="dropdown-divider"></div>
                                                            <a tabindex="-1" class="dropdown-item"
                                                               href="{{url(strtolower(config('yarm.sys_name')) .'/commentsOnPublication')}}">@lang('Comments on publication')</a>
                                                            <div class="dropdown-divider"></div>
                                                            <a tabindex="-1" class="dropdown-item"
                                                               href="{{url(strtolower(config('yarm.sys_name')) .'/originalTitles')}}">@lang('Original Titles')</a>
                                                            <div class="dropdown-divider"></div>
                                                            <a tabindex="-1" class="dropdown-item"
                                                               href="{{url(strtolower(config('yarm.sys_name')) .'/publishers')}}">@lang('Publishers')</a>
                                                        </li>
                                                    </ul>
                                                </li>
                                                <div class="dropdown-divider"></div>
                                                <li class="dropdown-submenu">
                                                    <a tabindex="-1" class="dropdown-item"
                                                       href="{{url(strtolower(config('yarm.sys_name')) .'/filesNotFound')}}">@lang('Unfound files')</a>
                                                </li>
                                            @endif
                                    </ul>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif

                {{-- TestFrame --}}
                {{--<li class="nav-item">
                <a class="nav-link {{Request::route()->getName() === 'testFrame' ? 'active' : ''}}"
                href="{{route('testFrame')}}">@lang('Test Frame')</a>
                </li>--}}
            </ul>

            <!-- Right Side Of Navbar -->
            <ul class="navbar-nav ml-auto align-self-start">
                <!-- Authentication Links -->
                @guest
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('login') }}">@lang('Login')</a>
                    </li>
                    @if (Route::has('register'))
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('register') }}">@lang('Register')</a>
                        </li>
                    @endif
                @else

                    <li class="nav-item dropdown">
                        <a id="navbarDropdown" class="nav-link dropdown-toggle" href="#" role="button"
                           data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                            <i class="fa-solid fa-user text-light-grey"></i>
                            {{ Auth::user()->name }} <span class="caret"></span>
                        </a>


                        <div class="dropdown-menu dropdown-menu-right shadow" aria-labelledby="navbarDropdown">
                            <a class="dropdown-item" href="{{ route('changePassword') }}">
                                @lang('Change Password')
                            </a>
                            <a class="dropdown-item" href="{{ route('logout') }}"
                               onclick="event.preventDefault();
                     document.getElementById('logout-form').submit();">
                                @lang('Logout')
                            </a>
                            <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
@csrf
</form>
</div>
</li>
@endguest
</ul>
</div>
</div>
</nav>
{{-- For some margin below the navbar --}}
<p class="p-4"></p>
