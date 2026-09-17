
@php
    use Yarm\Yarm\Models\Ref;
if (\Yarm\Yarm\Support\ElasticsearchSupport::isAvailable())
        $esPresent = true;
    else
        $esPresent = false;
    $publications = Ref::showrecentPublications(10);

    //dd($cachedRoles->where('name', 'author')->first()->id);
    //dd($cachedTypes->where('id',3)->first()->name)
    //dd($cachedTypes);

@endphp

@if ($publications->count() > 0 )
    <div class="listing-container mb-5">
        <h2>@lang('Most recent publications.')</h2>
        @foreach($publications as $ref)
            <div class="search-result-citation py-2 home">
                <div class="actions">
                    <a href="{{action('\Yarm\Yarm\Http\Controllers\RefController@show', [$ref['id']])}}"><i
                                class=" fa fa-eye" style="color:green"></i></a>
                    {{--Todo allow logged in user to edit--}}
                    {{--&nbsp;&nbsp;<a href="{{action('RefController@edit', [$dlbt->id])}}"><i class=" fa fa-pencil" style="color:blue"></i></a>--}}
                </div>
                @if ($esPresent && strtolower(Yarm\Yarm\Models\Style::getNameStyle()) === 'yarm')
                    @php
                        $citation = Ref::downloadCitationES(['RefId_' . $ref['id']])
                    @endphp
                    @if ($citation === false)
                        {{--don't look at ES again (Error!)--}}
                        @php($esPresent = false)
                        @include(app(Yarm\Yarm\Services\CitationStyleRegistry::class)->resolve(Yarm\Yarm\Models\Style::getNameStyle()))
                    @else
                        {!!  $citation  !!}
                    @endif
                @else
                    @include(app(Yarm\Yarm\Services\CitationStyleRegistry::class)->resolve(Yarm\Yarm\Models\Style::getNameStyle()))
                @endif
            </div>
        @endforeach
    </div>
@endif
