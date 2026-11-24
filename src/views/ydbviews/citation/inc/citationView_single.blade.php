
<div class="listing-container">
    @php
        $ref->loadMissing([
            'names',
            'groups' => fn ($query) => $query->select('groups.id', 'groups.name'),
            'files' => fn ($query) => $query->select('id', 'ref_id', 'name', 'comment', 'license_id'),
            'identifiers' => fn ($query) => $query->select('id', 'ref_id', 'identifier_type_id', 'value', 'comment', 'license_id'),
        ]);
        $filesOrIdentifiers = $ref->checkIdentifiersFiles();
        $parentPubs = $ref->checkParentPubs();
        $childPubs = $ref->checkChildPubs();
        $showAnthol_Chapters = $ref->checkAntho_Chapters();
    @endphp
    <div class="search-result-citation py-2 border-bottom-0">
                <div class="actions">

                    @if (Yarm\Yarm\Http\Controllers\RefController::checkIfUserHasPermissionForID($ref, 'edit-ref','edit-only-own-ref', 'edit-only-group-ref'))
                        &nbsp;&nbsp;<a href="{{action('\Yarm\Yarm\Http\Controllers\RefController@edit', [$ref->id])}}" data-placement="top" class="text-decoration-none"
                                       target="_blank"
                                       data-toggle="popover"
                                       data-trigger="hover" data-content="@lang('Edit reference')">
                            <i class=" fa fa-pencil" style="color:blue"></i>
                        </a>
                    @endif
                    @if (count($ref->names) > 0)
                        &nbsp;&nbsp;<a href="#!" class="viewCitationNames text-decoration-none" data-id="{{$ref->id}}"
                                       data-placement="top"
                                       data-toggle="popover"
                                       data-trigger="hover"
                                       data-content="@lang('View people contributing to this ref')">
                            <i class="fa fa-info-circle text-info"></i>
                        </a>
                    @endif
                    @if (!auth()->user()?->isWebsite())
                        @if(count($ref->groups))
                            <span class="font-weight-bold text-small-10 text-center" style="color:#2fa360;"><br>{{strtoupper(implode(", ",$ref->groups->pluck('name')->toArray()))}}</span>
                        @endif
                    @endif

                </div>
                @include(app(Yarm\Yarm\Services\CitationStyleRegistry::class)->resolve(Yarm\Yarm\Models\Style::getNameStyle()))
{{--                Files/identifiers/primary/secondary/anthology--}}
                @include('yarm::ydbviews.citation.inc.files_ident_prim_sec_inc')
            </div>
</div>
