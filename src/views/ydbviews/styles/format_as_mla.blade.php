@php
    $displaySafety = app(\Yarm\Yarm\Services\BibliographicDisplayData::class);
    $data=$displaySafety->escape($ref->prepareDataForCitation());
    $delimiter='&nbsp;-&nbsp;';
    $dotSpace = '.&nbsp;';
    $space = '&nbsp;';
    $and = ' and&nbsp;';
    $commaAnd = ',&nbsp;and&nbsp;';
    $commaSpace = ',&nbsp;';
    $comma = ',';
    $semicolonSpace =';&nbsp;';
    $termsSingular = [
      'translator' => __('Trans.'),
      'editor' => __('Editor'),
      'actor'=> ('Actor'),
      'choreographer'=> __('Choreographer'),
      'composer'=> __('Composer'),
      'director'=> __('Director'),
      'illustrator'=> __('Illus.'),
      'preface_postface'=> __('Preface/Postface'),
      'producer'=> __('Producer'),
      'txtwriter'=> __('Textwriter'),
      'contributor'=> __('Contributor'),
      'corporate'=> __('Corporate')];
    $termsPlural = [
      'translator' => __('Trans.'),
      'editor' => __('Editors'),
      'actor'=> ('Actors'),
      'choreographer'=> __('Choreographers'),
      'composer'=> __('Composers'),
      'director'=> __('Directors'),
      'illustrator'=> __('Illus.'),
      'preface_postface'=> __('Preface/Postface'),
      'producer'=> __('Producers'),
      'txtwriter'=> __('Textwriters'),
      'contributor'=> __('Contributors'),
      'corporate'=> __('Corporate')];
    $termsRoleBy = [
      'translator' => __('Translated by'),
      'editor' => __('Edited by'),
      'actor'=> ('Performances by'),
      'choreographer'=> __('Choreography by'),
      'composer'=> __('Composed by'),
      'director'=> __('Directed by'),
      'illustrator'=> __('Illustrated by.'),
      'preface_postface'=> __('Preface/Postface by'),
      'producer'=> __('Produced by'),
      'txtwriter'=> __('Text writen by'),
      'corporate'=> __('Corporate'),
      'contributor'=> __('Contribution(s) from')];

@endphp


<div class="citation">
    @if(!empty($data['author']) or !empty($data['corporate']) or !empty($data['editor']))
        @include('yarm::ydbviews.styles.inc.mla.primary_role')
        {!! $dotSpace !!}
    @elseif(!empty($data['composer']) or !empty($data['director']) or !empty($data['txtwriter']))
        @foreach($data['specialRoles'] as $specialRole)
            @if(!empty($data[$specialRole]))
                @if($loop->last || !$loop->first)
                    @include('yarm::ydbviews.styles.inc.apa.persons', ['citHeader' => true,'role' => $specialRole, 'start' => true])
                    ;
                @else
                    @include('yarm::ydbviews.styles.inc.apa.persons', ['citHeader' => true,'role' => $specialRole, 'start' => true])
                    ;
                    {!! $space .'&' . $space !!}
                @endif
            @endif
        @endforeach
    @else
        {!! 'Anon.' !!}{!! $space !!}
    @endif

    {{-- Book Whole / Comic / Graphic Novel / Audio Book / Conference Volume --}}
    @if($data['type'] == 'Book Whole' or $data['type'] == 'Comic' or $data['type'] == 'Graphic Novel' or
        $data['type'] == 'Audio Book' or $data['type'] == 'Conference Volume')

        @include('yarm::ydbviews.styles.inc.mla.extTitle')

        @if(!empty($data['edition']))
            {!! $commaSpace . __('Edition') . $space. $data['edition'] !!}
        @endif

        @if(!empty($data['volume']))
            {!! $commaSpace . __('Volume') . $space . $data['volume']!!}
        @endif

        @if(!empty($data['issue']))
            {!! $commaSpace . __('Issue') . $space . $data['issue']!!}
        @endif

        @if(!empty($data['place']))
            {!! $commaSpace . $data['place'] !!}
        @endif
        @if(!empty($data['publisher']))
            {!! $commaSpace . $data['publisher'] !!}
        @endif
        @if(!empty($data['year']))
            {!! $commaSpace !!}
            @include('yarm::ydbviews.styles.inc.mla.year'){!! '.' !!}
        @endif

        {{-- Conference Article / Book Chapter / Journal Article / Journal Issue / Magazine Article / Newspaper Article--}}
    @elseif($data['type'] == 'Conference Article' or $data['type'] == 'Book Chapter' or $data['type'] == 'Journal Article' or
        $data['type'] == 'Journal Issue' or $data['type'] == 'Magazine Article' or $data['type'] == 'Newspaper Article')

        @include('yarm::ydbviews.styles.inc.mla.extTitle')

        @if(!empty($data['volume']))
            {!! $commaSpace . __('Volume') . $space . $data['volume']!!}
        @endif

        @if(!empty($data['issue']))
            {!! $commaSpace . __('Issue') . $space . $data['issue']!!}
        @endif

        @if(!empty($data['publisher']))
            {!! $commaSpace . $data['publisher']!!}
        @endif

        @if(!empty($data['place']))
            {!! $commaSpace . $data['place'] !!}
        @endif

        @if(!empty($data['year']))
            {!! $commaSpace !!}
            @include('yarm::ydbviews.styles.inc.mla.year')
        @endif

        @if(!empty($data['pages']))
            {!! $commaSpace !!}
            @include('yarm::ydbviews.styles.inc.mla.pages')
            {!!$dotSpace!!}
        @else
            {!! '.' !!}
        @endif

    @else

        @include('yarm::ydbviews.styles.inc.mla.extTitle')

        @if(!empty($data['publisher']))
            {!! $commaSpace . 'from ' . $data['publisher']!!}
        @endif

        @if(!empty($data['place']))
            {!! $commaSpace . $data['place'] !!}
        @endif
        @if(!empty($data['year']))
            {!! $commaSpace!!}
            @include('yarm::ydbviews.styles.inc.mla.year'){!! $dotSpace !!}
        @endif

        @if(isset($export) && $export == true)
            @foreach($data['url'] as $key => $url)
                @if($key == 0)
                    {!! $space !!}<a href="{!! $url !!}">{!! $url !!}</a>
                @else
                    {!! $semicolonSpace !!}}<a href="{!! $url !!}">{!! $url !!}</a>
                @endif
            @endforeach
        @else
            {{--{!! __('URL see details') . '.' !!}--}}
        @endif
    @endif


</div>
