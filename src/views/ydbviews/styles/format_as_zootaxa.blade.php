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
      'translator' => __('Transl.'),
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
      'translator' => __('Transls.'),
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
        @include('yarm::ydbviews.styles.inc.zootaxa.primary_role')
        {!! '.' !!}
    @elseif(!empty($data['composer']) or !empty($data['director']) or !empty($data['producer']) or !empty($data['txtwriter']))
        @foreach($data['specialRoles'] as $specialRole)
            @if(!empty($data[$specialRole]))
                @if($loop->last || !$loop->first)
                    @include('yarm::ydbviews.styles.inc.zootaxa.persons', ['citHeader' => true,'role' => $specialRole])
                    @php($specRolesMentioned = true)
                @else
                    @include('yarm::ydbviews.styles.inc.zootaxa.persons', ['citHeader' => true,'role' => $specialRole])
                    @php($specRolesMentioned = true)
                    {!! $space .'&' . $space !!}
                @endif
            @endif
        @endforeach
    @else
        {!! 'Anon.' !!}
    @endif

    {!! $space !!}

    @include('yarm::ydbviews.styles.inc.zootaxa.year')

    {{-- Book Whole / Comic / Graphic Novel / Conference volume --}}
    @if($data['type'] == 'Book Whole' or $data['type'] == 'Comic' or $data['type'] == 'Graphic Novel' or $data['type'] == 'Conference Volume')
        @include('yarm::ydbviews.styles.inc.zootaxa.extTitle')
        {!! $space !!}
        {{--@include('yarm::ydbviews.styles.inc.zootaxa.volume_issue')--}}
        @include('yarm::ydbviews.styles.inc.yarm.edition')
        @include('yarm::ydbviews.styles.inc.zootaxa.place_publisher')
        @include('yarm::ydbviews.styles.inc.zootaxa.series_title')
        @include('yarm::ydbviews.styles.inc.zootaxa.issue_title')
        @if(!empty($data['pages']))
            {!! ',' . $space . $data['pages'] . $space . 'pp.'!!}
        @endif

        {{-- Conference Article / Book Chapter --}}
    @elseif($data['type'] == 'Conference Article' or $data['type'] == 'Book Chapter')
        @include('yarm::ydbviews.styles.inc.zootaxa.extTitle')
        @if(!in_array(substr($data['title'], -1),[".","?","!"]))
            {!! $space . __('In:') . $space!!}
        @else
            {!! $space . __('In:') . $space!!}
        @endif

        @if((!empty($data['author']) or !empty($data['corporate'])) and !empty($data['editor']))
            @foreach($displaySafety->splitList($data['editor']) as $editor)
                @if($loop->last)
                    @if($loop->first)
                        @if (strpos($editor, 'et al') !== false)
                            {!! $ref->reformatFirstName($editor) . __(' (Eds.),') . $space !!}
                        @else
                            {!! $ref->reformatFirstName($editor) . __(' (Ed.),') . $space !!}
                        @endif

                    @else
                        {!! $ref->reformatFirstName($editor) . __(' (Eds.),') . $space !!}
                    @endif
                @else
                    {!! $ref->reformatFirstName($editor) . $commaSpace !!}
                @endif
            @endforeach
        @endif
        @if(!empty($data['container']))
            {!! ' <cite>' . $data['container'] !!}
            @include('yarm::ydbviews.styles.inc.zootaxa.volume_issue')
            @include('yarm::ydbviews.styles.inc.yarm.edition')
            @include('yarm::ydbviews.styles.inc.zootaxa.place_publisher')
            @include('yarm::ydbviews.styles.inc.zootaxa.series_title')
            @if(!empty($data['issue_title']))
                {!! ' (' !!}
                @include('yarm::ydbviews.styles.inc.zootaxa.issue_title')
                {!! ')'!!}
            @endif
            @if(!empty($data['pages']))
                {!! $commaSpace !!}
                @if ($data['usePp'])
                    {!! 'pp. ' . $data['pages'] !!}
                @else
                    {!! 'p. ' . $data['pages']!!}
                @endif

                @if(empty($data['physical_description']))
                    {!! $dotSpace !!}
                @else
                    {{--{!! $dotSpace !!}--}}
                @endif
            @endif
        @endif

        {{-- Journal Article / Journal Issue / Magazine Article / Newspaper Article --}}
    @elseif($data['type'] == 'Journal Article' or $data['type'] == 'Journal Issue' or $data['type'] == 'Magazine Article' or $data['type'] == 'Newspaper Article')
        @if(!empty($data['title']))
            @include('yarm::ydbviews.styles.inc.zootaxa.extTitle')
        @endif
        {{-- @if(!in_array(substr($data['title'], -1),[".","?","!"]))
             {!! $dotSpace !!}
         @else
             {!! $space !!}
         @endif--}}
        @if(!empty($data['container']))
            <cite>{!! $data['container']!!}</cite>
        @endif
        @if(!empty($data['volume']))
            {!! $space . $data['volume']!!}
        @endif
        @if(!empty($data['issue']))
            @if(!empty($data['issue_title']))
                {!! $space . '(' . $data['issue'] . ':' . $space . $data['issue_title'] . ')'!!}
            @else
                {!! $space . '(' . $data['issue'] . ')' !!}
            @endif
        @else
            @if(!empty($data['issue_title']))
                {!! $space . '(' . $data['issue_title'] . ')'!!}
            @endif
        @endif
        @if(!empty($data['pages']))
            {{--            @if (!empty($data['volume']) or !empty($data['issue']))--}}
            {{--                {!!':' . $space . $data['pages'] !!}--}}
            {{--            @else--}}
            {{--            {!!':' . $space . 'p. ' . $data['pages'] !!}--}}
            {!!':' . $space . $data['pages'] !!}
            {{--            @endif--}}
            @if(empty($data['physical_description']))
                {!! $dotSpace !!}
            @endif
        @endif
    @else
        @if(!empty($data['title']))
            @include('yarm::ydbviews.styles.inc.zootaxa.extTitle')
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

    @include('yarm::ydbviews.styles.inc.zootaxa.physical_description')
    @include('yarm::ydbviews.styles.inc.zootaxa.doi')
    @include('yarm::ydbviews.styles.inc.zootaxa.url')
    @include('yarm::ydbviews.styles.inc.zootaxa.comments_on_publication')


</div>
