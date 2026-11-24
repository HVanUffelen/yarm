{{-- TODO : Remove export on line 28 --}}

@php
    $displaySafety = app(\Yarm\Yarm\Services\BibliographicDisplayData::class);
    $data=$displaySafety->escape($ref->prepareDataForCitation());
    $isWebsiteUser = auth()->user()?->isWebsite() ?? false;
    $showInternalStatus = $showInternalStatus ?? (auth()->user() && !$isWebsiteUser && !isset($export));
    $delimiter='&nbsp;-&nbsp;';
    $dotSpace = '.&nbsp;';
    $space = '&nbsp;';
    $and = '&nbsp;&amp;';
    $commaAnd = ',&nbsp;&amp ';
    $semicolonSpace = ';&nbsp;';
    $commaSpace = ',&nbsp;';
    $extraRoles = ['actor','choreographer','composer','director','producer','txtwriter'];
    $rolesAbbr = [
        'editor' => __('Ed.'),
        'actor' => __('Perform.'),
        'choreographer' => __('Choreogr.'),
        'composer' => __('Comp.'),
        'director' => __('Dir.'),
        'illustrator' => __('Illustr.'),
        'preface_postface' => __('Preface/Postface'),
        'producer' => __('Prod.'),
        'txtwriter' => __('Text'),
        'translator' => __('Trans.'),
        'corporate' => __('Corp.'),
        'contributor' => __('Contr.')
    ];
$start = false;

@endphp


{{-- Open citation and cited title. --}}
<div class="citation">
    <div class="citeTitle">
        {{-- print 'author/editor - title --}}
        @include($citedTitleView ?? 'yarm::ydbviews.styles.inc.yarm.citedYarmTitle')
        {{--close citedYarmTitle && open citedYarmInfo!--}}
    </div>
    <div class="citeInfo">

        {{-- Start citation information. --}}

        @if ($data['type'] == 'Book chapter' and  $data['type'] == 'Journal Article' and $data['type'] == 'Journal Issue' and $data['type'] == 'Magazine Article')
            @if(!empty($data['editor']))
                {!! $data['editor'] . '(' . __($rolesAbbr['editor']) .')' . $data['title'] . '' !!}
                @php($start = true)
                @include('yarm::ydbviews.styles.inc.yarm.container_vol_issue')
            @else
                @include('yarm::ydbviews.styles.inc.yarm.container_vol_issue')
                @php($start = true)
            @endif
        @else

            @if (!empty($data['container']))
                @include('yarm::ydbviews.styles.inc.yarm.container_vol_issue')
                @php($start = true)
            @endif


            @if(!empty($data['editor']))
                @if (!empty($data['container']))
                    {!! '. '!!}
                @Endif
                @include('yarm::ydbviews.styles.inc.yarm.editor')
                @php($start = true)
            @endif

            {{-- include further persons--}}
            {{--Don't include because we have to pass $start--}}
            @foreach($cachedRoles->pluck('name') as $baseRole)
                {{-- don't show editor if there is no author--}}
                @if($baseRole != 'author' && $baseRole != 'editor')
                    @if(!empty($data[$baseRole]))
                        @if($start == false)
                            @if($baseRole == 'preface_postface')
                                @include('yarm::ydbviews.styles.inc.yarm.preface_postface')
                            @elseif($baseRole == 'translator')
                                @include('yarm::ydbviews.styles.inc.yarm.translator')
                            @elseif($baseRole == 'illustrator')
                                @include('yarm::ydbviews.styles.inc.yarm.illustrator')
                            @else
                                @if(!in_array($baseRole,['translator','illustrator','preface_postface']))
                                    {!! ($rolesAbbr[$baseRole]) .': ' . $data[$baseRole] !!}
                                @endif
                            @endif
                            @php($start = true)
                        @else
                            @if($baseRole == 'preface_postface')
                                {!!  $delimiter !!}@include('yarm::ydbviews.styles.inc.yarm.preface_postface')
                            @elseif($baseRole == 'translator')
                                {!!  $delimiter !!}@include('yarm::ydbviews.styles.inc.yarm.translator')
                            @elseif($baseRole == 'illustrator')
                                {!!  $delimiter !!}@include('yarm::ydbviews.styles.inc.yarm.illustrator')
                            @else
                                @if(!in_array($baseRole,['translator','illustrator','preface_postsface']))
                                    {!!  $delimiter !!}{!! ($rolesAbbr[$baseRole]) .': ' . $data[$baseRole] !!}
                                @endif
                                @php($start = true)
                            @endif
                        @endif
                    @endif
                @endif
            @endforeach

            @if(!empty($data['edition']))
                @if($start == true)
                    {!!  $delimiter !!}
                @else
                    @php($start = true)
                @endif
                @include('yarm::ydbviews.styles.inc.yarm.edition')
            @endif
            @if((!empty($data['place']) | !empty($data['publisher'])) && $start == true)
                {!! $delimiter !!}
            @endif

            {{-- print edition, place, publisher, year --}}
            @if(!empty($data['place']))
                {!! $data['place'] !!}
                @if(!empty($data['publisher']))
                    {!!  ' : ' . $data['publisher']!!}
                    @include('yarm::ydbviews.styles.inc.yarm.comments_on_year_year')
                @else
                    @include('yarm::ydbviews.styles.inc.yarm.comments_on_year_year')
                @endif
            @else
                @if(!empty($data['publisher']))
                    {!!  $data['publisher']!!}
                    @include('yarm::ydbviews.styles.inc.yarm.comments_on_year_year')
                @else
                    @include('yarm::ydbviews.styles.inc.yarm.comments_on_year_year')
                @endif
            @endif

            @include('yarm::ydbviews.styles.inc.yarm.series_title')

            @include('yarm::ydbviews.styles.inc.yarm.pages')

            @if($data['comments_on_publication'] != '' | $data['physical_description'] != '')
                <div>
                    @if($data['comments_on_publication'] != '' && $data['physical_description'] != '')
                        {!! '[' .$data['comments_on_publication'] . $delimiter . $data['physical_description'] . ']'!!}
                    @elseif ($data['comments_on_publication'] != '' && $data['physical_description'] == '')
                        {!! '[' .$data['comments_on_publication'] . ']'!!}
                    @elseif ($data['comments_on_publication'] == '' && $data['physical_description'] != '')
                        {!! '[' .$data['physical_description'] . ']'!!}
                    @endif

                    {{-- Show URL on Export--}}
                    @include('yarm::ydbviews.styles.inc.yarm.url')

                </div>
            @endif
        @endif
        @if ($showInternalStatus)
            @if($data['status_id'] == app(\Yarm\Yarm\Services\ReferenceDataResolver::class)->statusId('Imported'))
                <span class="font-weight-bold" style="color:orangered; font-size:10px"><br>{{ __('Imported') }}</span>
            @endif
            @if($data['status_id'] == app(\Yarm\Yarm\Services\ReferenceDataResolver::class)->statusId('Updated by importer'))
                <span class="font-weight-bold" style="color:orangered; font-size:10px"><br>{{ __('Updated by importer') }}</span>
            @endif
            @if($data['status_id'] == app(\Yarm\Yarm\Services\ReferenceDataResolver::class)->statusId('Auto-checked'))
                <span class="font-weight-bold" style="color:orangered; font-size:10px"><br>{{ __('Auto-checked') }}</span>
            @endif
            @if($data['status_id'] == app(\Yarm\Yarm\Services\ReferenceDataResolver::class)->statusId('Denied'))
                <span class="font-weight-bold" style="color:orangered; font-size:10px"><br>{{ __('Denied') }}</span>
            @endif
{{--            @if(!empty($data['notes']))--}}
{{--                <span class="font-weight-bold" style="color:orangered; font-size:10px"><br>Further Information: <br>{!! $data['notes'] !!}</span>--}}
{{--            @endif--}}
        @endif
    </div>
</div>
