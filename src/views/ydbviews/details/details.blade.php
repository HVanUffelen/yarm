@extends('yarm::layouts.app')

@php
    $tieck = $data['groups']->where('name', config('yarm.special_views_etc_tieck'))->first() !== null;
@endphp

@section('content')

    {{--Todo go back to last position in List after switch --}}

    <div class="card">
        <h4 class="card-header">@lang('Reference details') <a
                class="btn btn-secondary text-light float-right shadow" {{isset($data['redirect']['backToList'])?'':'hidden'}}
                {{isset($data['redirect']['backToList'])?'href='.$data['redirect']['backToList']:'onclick=history.back()'}}>
                <i class="fa-solid fa-angles-left"></i> {{ __('Go back to list') }}  </a></h4>
        <div class="card-body">

            <div class="row">
                <div class="col-sm">
                    {!! !empty($data['id']) ? "<span class='font-weight-bold'>".__('ID')."</span>: " . $data['id'] : "<span class='font-weight-bold'>".__('Serial')."</span>: ".__('Unknown')  !!}
                </div>
                <div class="col-sm">
                    {!! !empty($data['type']) ? "<span class='font-weight-bold'>".__($data['type'])."</span>" : __('No Type')  !!}
                </div>
                <div class="col-sm">
                    {!! !empty($data['year']) ? "<span class='font-weight-bold'>". __('Year: ') . "</span>" .$data['year']: "<span class='font-weight-bold'>".__('No year')."</span>"  !!}
                </div>
            </div>
            <br>
            @if ($tieck !== true)
                <div class="row">
                    <div class="col-sm">
                        {!! ($art == true) ? "<span class='font-weight-bold'>".__('Art') . " </span>" : "<span class='font-weight-bold'>".__('Non-Art') . " </span>"  !!}
                        <a title="@lang('Info')" data-placement="top" data-toggle="popover"
                           data-trigger="hover"
                           @if ($data['literature'] === '1')
                               data-content="@lang('Art = Architecture, Art, Drama, Literature, Musik, Painting, Sculpture etc...')"
                           @else
                               data-content="@lang('Non-Fiction, Reception documents etc...')"
                            @endif
                        ><i class="fa fa-info-circle" style="color: grey"></i></a>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm">
                        {!! ($data['primarytxt']) === '1' || ($data['primarytxt']) === 'true'? "<span class='font-weight-bold'>". __('Library') . ": </span>" .__('Primarytxt') : "<span class='font-weight-bold'>". __('Library') . ": </span>" .__('Secondary')   !!}
                    </div>
                    <div class="col-sm">
                    </div>
                    <div class="col-sm">
                    </div>
                </div>
                <br>
                <div class="row">
                    <div class="col-sm">
                        {!! !empty($data['author']) ? "<span class='font-weight-bold'>".__('Author(s)')."</span>: " . ($data['author_withLifedata'] ?? $data['author']) : "<span class='font-weight-bold'>".__('Author')."</span>: ".__('Unknown')  !!}
                    </div>
                </div>
            @endif
            @foreach($arrayPersons1 as $person)
                @if (!empty($data[$person]))
                    @php
                        $personDisplay = $data[$person . '_withLifedata'] ?? $data[$person];
                    @endphp
                    <div class="row">
                        <div class="col-sm">
                            {!! "<span class='font-weight-bold'>".__(ucfirst($person))."(s)</span>: " . $personDisplay !!}
                            @if ($data[$person] == 'illustrator' && $data['comments_on_illustrations'] != '')
                                {!! " (" . $data['comments_on_translation'] . ")"   !!}
                            @endif
                            @if ($data[$person] == 'preface_postface' && $data['comments_on_preface_postface'] != '')
                                {!! " (" . $data['comments_on_preface_postface'] . ")"   !!}
                            @endif
                        </div>
                    </div>
                @endif
            @endforeach
            <br>
            <div class="row">
                <div class="col-sm">
                    @if (empty($data['title']))
                        {!!"<span class='font-weight-bold'>".__('Title')."</span>: " .__('Unknown')!!}
                    @elseif(!empty($data['subtitle']) and $tieck !== true)
                        {!!"<span class='font-weight-bold'>".__('Title')."</span>: " . $data['title'] . " : " . $data['subtitle'] . '.'!!}
                    @elseif(!empty($data['subtitle']) and $tieck == true)
                        {!!"<span class='font-weight-bold'>".__('Title')."</span>: " . $data['title'] . ". " . $data['subtitle'] . '.'!!}
                    @else
                        {!!"<span class='font-weight-bold'>".__('Title')."</span>: " . $data['title'] . '.'!!}
                    @endif

                    @if ($data['comments_on_translation'] != '')
                        {!! " (" . $data['comments_on_translation'] . ")"   !!}
                    @endif
                </div>
            </div>
            <br>
            <div class="row">
                <div class="col-sm">
                    {!! !empty($data['physical_description']) ? "<span class='font-weight-bold'>".__('Physical description')."</span>: " . $data['physical_description'] : ""  !!}
                </div>
            </div>
            <br>
            <div class="row">
                @if ($data['container'] != '')
                    <div class="col-sm">
                        {!! !empty($data['container']) ? "<span class='font-weight-bold'>".__('Container')."</span>: " . $data['container'] : "<span class='font-weight-bold'>".__('Container')."</span>: --- "  !!}
                    </div>
                @endif
            </div>

            @foreach($arrayPersons2 as $person)
                @if (!empty($data[$person]))
                    @php
                        $personDisplay = $data[$person . '_withLifedata'] ?? $data[$person];
                    @endphp
                    <div class="row">
                        <div class="col-sm">
                            {!! "<span class='font-weight-bold'>".__(ucfirst($person))."(s)</span>: " . $personDisplay  !!}
                        </div>
                    </div>
                @endif
            @endforeach
            <div class="row">
                <div class="col-sm">
                    {!! !empty($data['volume']) ? "<span class='font-weight-bold'>".__('Volume')."</span>: " . $data['volume'] : "<span class='font-weight-bold'>".__('Volume')."</span>: --- "  !!}
                </div>
                <div class="col-sm">
                    {!! !empty($data['issue']) ? "<span class='font-weight-bold'>".__('Issue')."</span>: " . $data['issue'] : "<span class='font-weight-bold'>".__('Issue')."</span>: --- "  !!}
                </div>
                <div class="col-sm">
                    {!! !empty($data['pages']) ? "<span class='font-weight-bold'>".__('Page/Pages')."</span>: " . $data['pages'] : "<span class='font-weight-bold'>".__('Page/Pages')."</span>: --- "  !!}
                </div>
            </div>
            <br>
            <div class="row">
                <div class="col-sm">
                    {!! !empty($data['publisher']) ? "<span class='font-weight-bold'>".__('Publisher')."</span>: " . $data['publisher'] : "<span class='font-weight-bold'>".__('Publisher')."</span>: --- "  !!}
                </div>
            </div>
            <div class="row">

                <div class="col-sm">
                    {!! !empty($data['place']) ? "<span class='font-weight-bold'>".__('Place')."</span>: " . $data['place'] : "<span class='font-weight-bold'>".__('Place')."</span>: --- "  !!}
                </div>
                <div class="col-sm">
                </div>
                <div class="col-sm">
                    {!! !empty($data['edition']) ? "<span class='font-weight-bold'>".__('Edition')."</span>: " . $data['edition'] : "<span class='font-weight-bold'>".__('Edition')."</span>: --- "  !!}
                </div>
            </div>
            <br>
            <div class="row">
                <div class="col-sm">
                    {!! !empty($data['language_target']) ? "<span class='font-weight-bold'>".__('Language')."</span>: " . $data['language_target'] : "<span class='font-weight-bold'>".__('Language')."</span>: ".__('Unknown')  !!}
                </div>
                <div class="col-sm">
                    {!! !empty($data['language_source']) ? "<span class='font-weight-bold'>".__('Original language')."</span>: " . $data['language_source'] : "<span class='font-weight-bold'>".__('Original language')."</span>: ".__('Unknown')  !!}
                </div>
            </div>
            <div class="row">
                <div class="col-sm-8">
                    {!! !empty($data['orig_title']) ? "<span class='font-weight-bold'>".__('Original title')."</span>: " . $data['orig_title'] : "" !!}
                </div>
                <div class="col-sm">
                    {!! !empty($data['year_original_title']) ? "<span class='font-weight-bold'>". __('Year: ') . "</span>" .$data['year_original_title']: ""  !!}
                </div>
            </div>
            <br>
            <div class="row">
                <div class="col-sm">
                    {!! !empty($data['location']) ? "<span class='font-weight-bold'>".__('Location')."</span>: " . $data['location'] : ""  !!}
                </div>
            </div>
            <div class="row">
                <div class="col-sm">
                    {!! !empty($data['source_library']) ? "<span class='font-weight-bold'>".__('Source library')."</span>: " . $data['source_library'] : ""  !!}
                </div>
            </div>
            <div class="row">
                <div class="col-sm">
                    {!! !empty($data['signature']) ? "<span class='font-weight-bold'>".__('Signature')."</span>: " . $data['signature'] : ""  !!}
                </div>
            </div>
            <div class="row">
                <div class="col-sm">
                    {!! ($data['keywords_string'] != "") ? "<span class='font-weight-bold'>".__('Keywords')."</span>: " . $data['keywords_string'] : ""  !!}
                </div>
            </div>
            <div class="row">
                <div class="col-sm">
                    {!! !empty($data['comments_on_publication']) ? "<span class='font-weight-bold'>".__('Further information')."</span>: " . $data['comments_on_publication'] : ""  !!}
                </div>
            </div>
            <br>

            <div class="row">
                <div class="col-sm">
                    @include('yarm::ydbviews.details.inc.groups')
                </div>
            </div>
            <br>
            <div class="row">
                <div class="col-sm">
                    @php
                        $notes = $data['notes'] ?? '';
                        if (is_string($notes) && $notes !== '' && $isWebsiteUser) {
                            $notes = app(\Yarm\Yarm\Services\ImportNoteService::class)->removeImporterNotes($notes);
                        }
                        if (
                            is_string($notes)
                            && $notes !== ''
                            && !$isWebsiteUser
                            && !str_contains($notes, '<')
                            && (str_contains($notes, 'Auto-check failed:') || str_contains($notes, '[YARM_IMPORTER_NOTE_START]'))
                        ) {
                            $notes = (new \Yarm\Yarm\Models\Ref())->convertMarkdownToHTML($notes);
                        }
                    @endphp
                    {!! !empty($notes) ? "<span class='font-weight-bold'>".__('Notes')."</span>: " . $notes : ""  !!}
                </div>
            </div>


            @if (auth()->user() && !$isWebsiteUser)
                <div class="row">
                    <div class="col-sm">
                        {!! !empty($data['created_at']) ? "<span class='font-weight-bold'>".__('Created at')."</span>: " . $data['created_at'] . ' (' . $data['creator'] . ')': ""  !!}
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm">
                        {!! !empty($data['updated_at']) ? "<span class='font-weight-bold'>".__('Updated at')."</span>: " . $data['updated_at'] . ' (' . $data['modifier'] . ')': ""  !!}
                    </div>
                </div>
            @endif

            @if (auth()->user() && config('icontxt.icontxt_present') == true && in_array(auth()->user()->id, config('icontxt.icontxt_admin')))
                <div class="row">
                    <div class="col-12">
                        <a href="{{ url('/checkData?refId=' . $data['id']) }}">
                            <button class="btn btn-outline-primary btn-custom-outline-primary btn-custom float-right">
                                {{ __('iConTxt-tools: checkdata') }}
                            </button>
                        </a>
                        <a href="{{ url('/resetData?refId=' . $data['id']) }}">
                            <button class="btn btn-outline-primary btn-custom-outline-primary btn-custom float-left">
                                {{ __('Reset data') }}
                            </button>
                        </a>
                    </div>

                </div>
            @endif

            <div class="row mt-3">
                <div class="col-12">
                    @if (Yarm\Yarm\Http\Controllers\RefController::checkIfUserHasPermissionForID($ref, 'edit-ref','edit-only-own-ref', 'edit-only-group-ref'))
                        {!!link_to(strtolower(config('yarm.sys_name')) . "/refs/{$data['id']}/edit/", $title = __('Edit'), $attributes = ['class' => 'btn btn-primary'], $secure = null)!!}
                    @endif

                    @if (Yarm\Yarm\Http\Controllers\RefController::checkIfUserHasPermissionForID($ref, 'delete-ref','delete-only-own-ref', 'delete-only-group-ref'))
                        <button type="button" class="btn btn-danger float-right" data-toggle="modal"
                                data-target="#ConfirmDelete">@lang('Delete')</button>
                    @endif
                </div>
            </div>

        </div>
    </div>
    <div class="modal fade" id="ConfirmDelete" tabindex="-1" role="dialog" aria-labelledby="ConfirmDeleteLabel"
         aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="ConfirmDeleteLabel">@lang('Delete')</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    @lang('Do you really want to delete this reference?')
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('No')</button>
                    <form action="{{ action('\Yarm\Yarm\Http\Controllers\RefController@destroy', $data['id']) }}" method="POST" class="float-right">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger details_modalDelete">{{ __('Delete') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @if (config('comments.present') == true && Auth()->user() !== null)
        @include('comments::inc.details_comments')
    @endif

@endsection
