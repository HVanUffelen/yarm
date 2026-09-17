@php
    $user_show_dups = Auth()->user()?->showDups() ?? 0;
@endphp

@if(!isset($sub_list))
    @include('yarm::ydbviews.citation.inc.citationView_name_modal')
@endif
<div class="listing-container {{(isset($sub_list))?'':'mt-3 mb-5'}}">
    @if(!isset($sub_list))
        @if(Session::has('listViewDataCounter'))
            @if(Request::is(strtolower(config('yarm.sys_name'))  . '/showSelected/*'))
                <p class="mb-3"><span
                        class="font-weight-bold">{{ Session::get('listViewDataCounter') }} </span> @lang('items selected')
                </p>
            @else
                <p class="mb-3"><span
                        class="font-weight-bold">{{ Session::get('listViewDataCounter') }} </span> @lang('items found')
                </p>
            @endif
        @endif
        @if (isset($rows))
            <div class="pagination">
                {!! $rows->onEachSide(2)->links() !!}
            </div>
        @endif
    @endif
    @if (isset($rows))
        @php
            if (!is_array($rows)) {
                $rows->loadMissing([
                    'names',
                    'groups' => fn ($query) => $query->select('groups.id', 'groups.name'),
                    'places' => fn ($query) => $query->select('places.id', 'places.name', 'places.country'),
                    'keywords' => fn ($query) => $query->select('keywords.id', 'keywords.name'),
                    'files' => fn ($query) => $query->select('id', 'ref_id', 'name', 'comment', 'license_id'),
                    'identifiers' => fn ($query) => $query->select('id', 'ref_id', 'identifier_type_id', 'value', 'comment', 'license_id'),
                    'modifier' => fn ($query) => $query->select('id', 'name'),
                    'creator' => fn ($query) => $query->select('id', 'name'),
                    'genre' => fn ($query) => $query->select('id', 'name'),
                ]);

                \Yarm\Yarm\Models\Ref::preloadCitationListFlags($rows);
            }
        @endphp
        @foreach ($rows as $indexKey=>$ref)
            @php
                $showLinks = ($ref->getFilesWithTxt() > 0) ? "true" : "false";
                $publicationYear = 0;
                if (preg_match('/\b(1[5-9]\d{2}|20\d{2})\b/', (string) ($ref->year ?? ''), $yearMatch) === 1) {
                    $publicationYear = (int) $yearMatch[1];
                }
                $websiteMaxYear = (int) config('icontxt.website_info_max_publication_year', 1950);
                $websiteUsesYearLimit = auth()->user()?->isWebsite() && !(bool) config('icontxt.website_show_icontxt_files', true);
                $websiteYearAllowed = !$websiteUsesYearLimit || ($publicationYear > 0 && $publicationYear <= $websiteMaxYear);
                $websiteIConTxtActionAllowed = !auth()->user()?->isWebsite()
                    || $ref->primarytxt == 'true'
                    || (bool) config('icontxt.website_show_icontxt_info_files', false);
                $canCreateIConTxt = auth()->user()
                    && !auth()->user()?->isWebsite()
                    && (
                        in_array(auth()->user()->id, config('icontxt.icontxt_canCreate', []), true)
                        || in_array(auth()->user()->id, config('icontxt.icontxt_admin', []), true)
                    );
                $storedIConTxtPresent = $ref->primarytxt == 'true'
                    ? $ref->hasReadyIConTxtFilesForListing()
                    : $ref->hasReadyIConTxtInfoFilesForListing();
                $eligibleIConTxtPresent = (
                    config('icontxt.icontxt_present') == true
                    && $websiteYearAllowed
                    && $websiteIConTxtActionAllowed
                    && ($ref->primarytxt == 'true' || $showLinks == 'true')
                );
                $iConTxtPresent = (
                    $eligibleIConTxtPresent
                    && ($canCreateIConTxt || $storedIConTxtPresent)
                ) ? "true" : "false";
                $showNames = (count($ref->NamesWithData()) > 0) ? "true" : "false";
                $showInfoIcon = ($showNames == 'true' || $iConTxtPresent == 'true');
            @endphp
            <div class="search-result-citation py-2">
                <div class="actions">
                    @if(!isset($sub_list))
                        <input type="checkbox" name="chkbox{{ $indexKey }}" value="{{ $ref->id }}">
                    @endif
                    &nbsp;&nbsp;<a href="{{action('\Yarm\Yarm\Http\Controllers\RefController@show', [$ref->id.'&p'.(isset($sub_list)?'1':($rows->currentPage()))])}}"
                        class="text-decoration-none" {{(isset($sub_list))?'target="_blank"':''}}>
                        <i class=" fa fa-eye" style="color:green" data-placement="top" data-toggle="popover"
                           data-trigger="hover" data-content="@lang('View reference')"></i>
                    </a>


                    @if (Yarm\Yarm\Http\Controllers\RefController::checkIfUserHasPermissionForID($ref, 'edit-ref','edit-only-own-ref', 'edit-only-group-ref'))
                        &nbsp;&nbsp;<a href="{{action('\Yarm\Yarm\Http\Controllers\RefController@edit', [$ref->id.'&p'.(isset($sub_list)?'1':($rows->currentPage()))])}}"
                            data-placement="top" class="text-decoration-none"
                            {{(isset($sub_list))?'target="_blank"':''}}
                            data-toggle="popover"
                            data-trigger="hover" data-content="@lang('Edit reference')">
                            <i class=" fa fa-pencil" style="color:blue"></i>
                        </a>
                    @endif

                    @if ($showInfoIcon)
                        &nbsp;&nbsp;<a href="#!" class="viewCitationNames text-decoration-none"
                                       data-id="{{$ref->id}}"
                                       data-type="{{$ref->primarytxt}}"
                                       data-showLinks="{{$showLinks}}"
                                       data-iConTxtPresent="{{$iConTxtPresent}}"
                                       data-names="{{$showNames}}"
                                       data-placement="top"
                                       data-toggle="popover"
                                       data-trigger="hover"
                                       data-content="@lang('Get more info')">
                            <i class="fa fa-info-circle {{ $storedIConTxtPresent ? 'text-primary' : 'text-info' }}"></i>
                        </a>
                    @endif
                    @if (!auth()->user()?->isWebsite())
                        <span class="font-weight-bold text-small-10 text-center" style="color:#2fa360;"><br>{{strtoupper(implode(", ",$ref->groups->pluck('name')->toArray()))}}</span>
                    @endif

                    @if(Session::has('updated_ref') && session('updated_ref')==$ref->id)
                        <span class="ml-1 text-small-10">
                            <span
                                class="text-small-10 p-0 d-inline-block rounded-sm bg-success text-white pr-1 pl-1"
                                title="{{__('updated')}}" data-toggle="tooltip"
                                data-placement="bottom">{{$ref->id}} </span>
                        </span>
                    @endif
                    {{--Show btn if item is possible duplicate--}}
                    @include('yarm::ydbviews.citation.inc.dups_inc')
                    {{--Image--}}
                    @if($ref->pictureCover()!==null )
                        @if(route('image.imageLink',$ref->pictureCover()->name) !== null)
                            <img id="citation{{$ref->id}}"
                                 src="{{'/' . strtolower(config('yarm.sys_name')) . (auth()->user()?->isWebsite() ? '/thumbnail' : '/image') . '?filename='.$ref->pictureCover()->name}}"
                                 class="mt-1 rounded{{ auth()->user()?->isWebsite() ? '' : ' citation-img' }}" alt=" cover"
                                 title="{{$ref->pictureCover()->comment}}" width="65" height="75">

                        @endif
                    @endif
                </div>
                @include(app(Yarm\Yarm\Services\CitationStyleRegistry::class)->resolve(Yarm\Yarm\Models\Style::getNameStyle()))

                {{--                Files/identifiers/primary/secondary/anthology--}}
                @include('yarm::ydbviews.citation.inc.files_ident_prim_sec_inc')

            </div>
        @endforeach
    @endif
</div>
