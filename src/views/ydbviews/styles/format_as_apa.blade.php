@php
    $displaySafety = app(\Yarm\Yarm\Services\BibliographicDisplayData::class);
    $data=$displaySafety->escape($ref->prepareDataForCitation());
    $delimiter='&nbsp;-&nbsp;';
    $dotSpace = '.&nbsp;';
    $space = '&nbsp;';
    $and = ' &amp;&nbsp;';
    $commaAnd = ',&nbsp;&amp&nbsp;';
    $commaSpace = ',&nbsp;';
    $comma = ',';
    $semicolonSpace =';&nbsp;';
    $termsSingular = [
      'translator' => __('Trans.'),
      'editor' => __('Editor'),
      'actor'=> __('Actor'),
      'choreographer'=> __('Choreographer'),
      'composer'=> __('Composer'),
      'director'=> __('Director'),
      'illustrator'=> __('Illus.'),
      'preface_postface'=> __('Preface/Postface'),
      'producer'=> __('Producer'),
      'txtwriter'=> __('Textwriters'),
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
    $specRolesMentioned = false;


@endphp


<div class="citation">
    @if(!empty($data['author']) or !empty($data['corporate']) or !empty($data['editor']))
        @include('yarm::ydbviews.styles.inc.apa.primary_role')
        {!! '.' !!}
    @elseif(!empty($data['composer']) or !empty($data['director']) or !empty($data['producer']) or !empty($data['txtwriter']))
        @foreach($data['specialRoles'] as $specialRole)
            @if(!empty($data[$specialRole]))
                @if($loop->last || !$loop->first)
                    @include('yarm::ydbviews.styles.inc.apa.persons', ['citHeader' => true,'role' => $specialRole])
                    @php($specRolesMentioned = true)
                @else
                    @include('yarm::ydbviews.styles.inc.apa.persons', ['citHeader' => true,'role' => $specialRole])
                    @php($specRolesMentioned = true)
                    {!! $space .'&' . $space !!}
                @endif
            @endif
        @endforeach
    @else
        {!! 'Anon.' !!}
    @endif

    {!! $space !!}

    @include('yarm::ydbviews.styles.inc.apa.year')

    {{-- Book Whole / Comic / Graphic Novel / Conference volume --}}
    @if($data['type'] == 'Book Whole' or $data['type'] == 'Comic' or $data['type'] == 'Graphic Novel' or $data['type'] == 'Conference Volume')
        @include('yarm::ydbviews.styles.inc.apa.extTitle')
        {!! $dotSpace !!}
        @include('yarm::ydbviews.styles.inc.yarm.place_publisher')

        {{-- Conference Article / Book Chapter --}}
    @elseif($data['type'] == 'Conference Article' or $data['type'] == 'Book Chapter')
        @include('yarm::ydbviews.styles.inc.apa.extTitle')
        {!! $space . __('In') . $space!!}
        @if((!empty($data['author']) or !empty($data['corporate'])) and !empty($data['editor']))
            @foreach($displaySafety->splitList($data['editor']) as $editor)
                @if($loop->last)
                    @if($loop->first)
                        {!! $ref->reformatFirstNameAlt($editor) . __(' (Ed.),') . $space !!}
                    @else
                        {!! $ref->reformatFirstNameAlt($editor) . __(' (Eds.),') . $space !!}
                    @endif
                @else
                    {!! $ref->reformatFirstName($editor) . $and !!}
                @endif
            @endforeach
        @endif
        @if(!empty($data['container']))
            <cite>{!! $data['container'] !!}</cite>
            @if(!empty($data['pages']))
                {!!$space . '('!!}
                @include('yarm::ydbviews.styles.inc.apa.pages'){!!')' . $dotSpace!!}
            @else
                {!! $dotSpace !!}
            @endif
        @endif
        @if(!empty($data['publisher']))
            @include('yarm::ydbviews.styles.inc.yarm.place_publisher'){!! $dotSpace !!}
        @endif

        {{-- Journal Article / Journal Issue / Magazine Article / Newspaper Article --}}
    @elseif($data['type'] == 'Journal Article' or $data['type'] == 'Journal Issue' or $data['type'] == 'Magazine Article' or $data['type'] == 'Newspaper Article')
        @if(!empty($data['title']))
            @include('yarm::ydbviews.styles.inc.apa.extTitle')
        @endif
        {!! $dotSpace !!}
        @if(!empty($data['container']))
            <cite>{!! $data['container']!!}</cite>
        @endif
        @if (!empty($data['volume']) or !empty($data['issue']))
            {!! $dotSpace !!}
        @endif
        @if(!empty($data['volume']))
            <cite>{!! $data['volume']!!}</cite>
        @endif
        @if(!empty($data['issue']))
            {!! $space !!}
            {!! '(' . $data['issue']. ')' !!}
        @endif

        @if(!empty($data['pages']))
            {!!$commaSpace!!}
            @include('yarm::ydbviews.styles.inc.apa.pages')
            {!! $dotSpace !!}
        @else
            {!! $dotSpace !!}
        @endif

    @else
        @if(!empty($data['title']))
            @include('yarm::ydbviews.styles.inc.apa.extTitle')
            @foreach($data['types'] as $type)
                @if($data['type'] == $type)
                    @if(in_array($type,$data['showNoTypes']))
                        {!! $dotSpace !!}
                    @else
                        {!! $space !!}{!! '[' . __($type) . '].' !!}{!! $space !!}
                    @endif
                @endif
            @endforeach
        @endif
        @include('yarm::ydbviews.styles.inc.yarm.place_publisher')
    @endif

    {{-- Show URL--}}
    @if(!empty($data['url']) &&
            ($data['type'] == 'Conference Volume'
            or $data['type'] == 'Radio'
            or in_array($data['type'], ['Webpage', 'Website'], true)
            or $data['type'] == 'Audio Book'
            or $data['type'] == 'Movie'
            or $data['type'] == 'Television'
            or $data['type'] == 'Audio Play'
            or $data['type'] == 'Opera'
            or $data['type'] == 'Theater'))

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
    {!! '.' !!}
</div>
