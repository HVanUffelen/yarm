@php
    $filesOrIdentifiers = $ref->checkIdentifiersFiles();
    $parentPubs = $ref->checkParentPubs();
    $childPubs = $ref->checkChildPubs();
    $showAnthol_Chapters = $ref->checkAntho_Chapters();
    $translations = $ref->checkTranslations();
    $adaptations = $ref->checkAdaptations();

@endphp
<div class="ml-80 additional-data parent{{$ref->id}}">
    <div>
        {{--                        btn- details--}}
        @if ($filesOrIdentifiers)
            <a class="btn btn-outline-secondary shadow-sm btn-sm mr-1 for-details border-right- border-bottom-"
               data-id="{{$ref->id}}" data-helper="{{(isset($sub_list))?'_sub_list':''}}"
               data-toggle="collapse"
               href="#content-for-details-{{$ref->id}}{{(isset($sub_list))?'_sub_list':''}}"
               aria-expanded="false"
               aria-controls="content-for-details-{{$ref->id}}{{(isset($sub_list))?'_sub_list':''}}">
                {!! Yarm\Yarm\Models\Identifier::createIdentifiersFilesInfo($ref) !!}                    </a>
        @endif
        {{--                        btn-secondary--}}
        @if(!isset($sub_list) && ($childPubs))
            <a class="btn btn-outline-secondary shadow-sm btn-sm mr-1 for-secondary border-right- border-bottom-"
               data-id="{{$ref->id}}" data-helper="{{(isset($sub_list))?'_sub_list':''}}"
               data-toggle="collapse"
               href="#content-for-secondary-{{$ref->id}}{{(isset($sub_list))?'_sub_list':''}}"
               aria-expanded="false"
               aria-controls="content-for-secondary-{{$ref->id}}{{(isset($sub_list))?'_sub_list':''}}">
                {{__('Sec. literature')}}
            </a>@endif
        {{--                        btn-primary--}}

        @if ($ref->primarytxt=='false' && !isset($sub_list) && $parentPubs)
            <a class="btn btn-outline-secondary shadow-sm btn-sm mr-1 for-primary border-right- border-bottom-"
               data-id="{{$ref->id}}" data-helper="{{(isset($sub_list))?'_sub_list':''}}"
               data-toggle="collapse"
               href="#content-for-primary-{{$ref->id}}{{(isset($sub_list))?'_sub_list':''}}"
               aria-expanded="false"
               aria-controls="content-for-primary-{{$ref->id}}{{(isset($sub_list))?'_sub_list':''}}">
                {{__('Primarytxt')}}
            </a>@endif
        {{--                        btn-translations      Todo-lang --}}
        @if (!isset($sub_list) && $translations)
            <a class="btn btn-outline-secondary shadow-sm btn-sm mr-1 for-translations border-right- border-bottom-"
               data-id="{{$ref->id}}" data-helper="{{(isset($sub_list))?'_sub_list':''}}"
               data-toggle="collapse"
               href="#content-for-translations-{{$ref->id}}{{(isset($sub_list))?'_sub_list':''}}"
               aria-expanded="false"
               aria-controls="content-for-translations-{{$ref->id}}{{(isset($sub_list))?'_sub_list':''}}">
                {{__('Translations')}}
            </a>@endif

        {{--                        btn-adaptations      Todo-lang --}}
        @if (!isset($sub_list) && $adaptations)
            <a class="btn btn-outline-secondary shadow-sm btn-sm mr-1 for-adaptations border-right- border-bottom-"
               data-id="{{$ref->id}}" data-helper="{{(isset($sub_list))?'_sub_list':''}}"
               data-toggle="collapse"
               href="#content-for-adaptations-{{$ref->id}}{{(isset($sub_list))?'_sub_list':''}}"
               aria-expanded="false"
               aria-controls="content-for-adaptations-{{$ref->id}}{{(isset($sub_list))?'_sub_list':''}}">
                {{__('Adaptations')}}
            </a>@endif
        {{--                        btn-anthologies       Todo-lang --}}
        @if (!isset($sub_list) && $showAnthol_Chapters)
            <a class="float-right btn btn-outline-secondary shadow-sm btn-sm for-anthologies border-right- border-bottom-"
               data-id="{{$ref->id}}" data-helper="{{(isset($sub_list))?'_sub_list':''}}"
               data-toggle="collapse"
               href="#content-for-anthologies-{{$ref->id}}{{(isset($sub_list))?'_sub_list':''}}"
               aria-expanded="false"
               aria-controls="content-for-anthologies-{{$ref->id}}{{(isset($sub_list))?'_sub_list':''}}">
                {{__('Chapters')}}
            </a>@endif

    </div>
    {{--                        view box--}}
    @if ($filesOrIdentifiers)
        <div class="collapse shadow-sm"
             id="content-for-details-{{$ref->id}}{{(isset($sub_list))?'_sub_list':''}}">
            <div class="card card-body content m-0 p-2 mt-1">
            </div>
        </div>
    @endif
    @if(!isset($sub_list) && ($childPubs))
        <div class="collapse shadow-sm" id="content-for-secondary-{{$ref->id}}">
            <div class="card card-body content m-0 p-2 mt-1">

            </div>
        </div>
    @endif
    @if (!isset($sub_list) && $parentPubs)
        <div class="collapse shadow-sm" id="content-for-primary-{{$ref->id}}">
            <div class="card card-body content m-0 p-2 mt-1">

            </div>
        </div>
    @endif
    @if (!isset($sub_list) && $translations)
        <div class="collapse shadow-sm" id="content-for-translations-{{$ref->id}}">
            <div class="card card-body content m-0 p-2 mt-1">

            </div>
        </div>
    @endif
    @if (!isset($sub_list) && $adaptations)
        <div class="collapse shadow-sm" id="content-for-adaptations-{{$ref->id}}">
            <div class="card card-body content m-0 p-2 mt-1">

            </div>
        </div>
    @endif

{{--    right side --}}
    @if(!isset($sub_list) && $showAnthol_Chapters)
        <div class="collapse shadow-sm" id="content-for-anthologies-{{$ref->id}}">
            <div class="card card-body content m-0 p-2 mt-1">

            </div>
        </div>
    @endif
</div>
