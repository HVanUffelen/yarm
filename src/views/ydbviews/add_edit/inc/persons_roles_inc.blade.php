@php
    $newPersonModal = '';
    $autocompleteEnabled = auth()->user()?->autocomplete() !== 'false';
    $roleLabel = match ($role) {
        'corporate' => __('Corporate'),
        'preface_postface' => __('Pref./Postface'),
        'txtwriter' => __('Text writer'),
        default => __(ucfirst(str_replace('_', ' ', $role))),
    };
    if (($showNameModal ?? false) === true) {
        $newPersonModal = 'newPersonModal';
    }
@endphp

@if(count($names[$role]) > 0)
    @foreach ($names[$role] as $name)
        @php
            if ($name['has_data']) {
                $pencilColor = 'text-success';
            } else {
                $pencilColor = 'text-primary';
            }
        @endphp
        <div class='person-{{$role}}'>
            <div class="form-row mt-1 {{$role}}">
                @if ($loop->iteration == 1)
                    @if ($role == 'corporate')
                        <label for="{{ $role }}_surname_1" class="col-form-label {{ $role }}_label_surname col-sm-2 font-weight-bold">{{ __('Corporate') }}</label>
                    @elseif ($role == 'preface_postface')
                        <label for="{{ $role }}_surname_1" class="col-form-label {{ $role }}_label_surname col-sm-2 font-weight-bold">{{ __('Pref./Postface') }}</label>
                    @else
                        <label for="{{ $role }}_surname_1" class="col-form-label {{ $role }}_label_surname col-sm-2 font-weight-bold">{{ $roleLabel }}</label>
                    @endif
                @else
                    <label for="{{ $role }}_surname_{{ $loop->iteration }}" class="col-form-label {{ $role }}_label_surname col-sm-2 font-weight-bold">&nbsp;</label>
                @endif
                {{--//Todo Lang--}}
                @if ($autocompleteEnabled)
                    <input
                        type="text"
                        name="{{ $role }}_surname[]"
                        id="{{ $role }}_surname_{{ $loop->iteration }}"
                        value="{{ $name['name'] }}"
                        class="form-control typeahead edit {{ $newPersonModal }} {{ $role }}_surname col-sm-4"
                        placeholder="{{ __('... choose from list ...') }}"
                        data-provide="typeahead"
                        autocomplete="new-password"
                        autocapitalize="off"
                        autocorrect="off"
                        spellcheck="false"
                        data-lpignore="true"
                        data-autocomplete-url="{{ url('autocomplete') }}"
                        data-autocomplete-with-firstname="true"
                    >
                @else
                    <input type="text" name="{{ $role }}_surname[]" id="{{ $role }}_surname_{{ $loop->iteration }}" value="{{ $name['name'] }}" class="form-control col-sm-4 {{ $newPersonModal }}" placeholder="{{ __('Name') }}" autocomplete="new-password" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true">
                @endif

                <label for="{{ $role }}_first_name_{{ $loop->iteration }}" class="col-form-label {{ $role }}_label_firstname col-sm-1 sr-only text-sm-center font-weight-bold">{{ __('First name') }}</label>

                @if ($autocompleteEnabled)
                    <input type="text" name="{{ $role }}_first_name[]" id="{{ $role }}_first_name_{{ $loop->iteration }}" value="{{ $name['first_name'] }}" class="form-control {{ $role }}_first_name autocomplete-firstname col-sm-4 ml-1 firstName" placeholder="{{ __('First name') }}" autocomplete="new-password" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true">
                @else
                    <input type="text" name="{{ $role }}_first_name[]" id="{{ $role }}_first_name_{{ $loop->iteration }}" value="{{ $name['first_name'] }}" class="form-control col-sm-4 firstName" placeholder="{{ __('Firstname') }}" autocomplete="new-password" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true">
                @endif

                <input type="hidden" name="{{ $role }}_id[]" value="{{ $name['id'] }}" class="{{ $role }}_id autocomplete-id">

                @if ($loop->iteration == 1)
                    @if (config('yarm.viaf') == true)
                        <button type="button" class="float-right ml-1 edit-btn btn {{ $pencilColor }}"><i class="fa fa-pencil"></i></button>
                    @endif
                    <button type="button" class="float-right ml-2 add-{{ $role }} btn"><i class="fa fa-plus" style="color:green"></i></button>
                    <button type="button" class="btn ml-1 remove-{{ $role }} float-right" hidden><i class="fa fa-trash" style="color:red"></i></button>
                @else
                    @if (config('yarm.viaf') == true)
                        <button type="button" class="float-right ml-1 edit-btn btn {{ $pencilColor }}"><i class="fa fa-pencil"></i></button>
                    @endif
                    <button type="button" class="float-right ml-1 add-{{ $role }} btn" hidden><i class="fa fa-plus" style="color:green"></i></button>
                    <button type="button" class="btn ml-1 remove-{{ $role }} float-right"><i class="fa fa-trash" style="color:red"></i></button>
                @endif
            </div>
        </div>
    @endforeach
@else
    <div class='person-{{$role}}'>
        <div class="form-row mt-1 {{$role}}">
            @if ($role == 'corporate')
                <label for="{{ $role }}_surname_1" class="col-form-label {{ $role }}_label_surname col-sm-2 font-weight-bold">{{ __('Corporate') }}</label>
            @elseif ($role == 'preface_postface')
                <label for="{{ $role }}_surname_1" class="col-form-label {{ $role }}_label_surname col-sm-2 font-weight-bold">{{ __('Pref./Postface') }}</label>
            @else
                <label for="{{ $role }}_surname_1" class="col-form-label {{ $role }}_label_surname col-sm-2 font-weight-bold">{{ $roleLabel }}</label>
            @endif
            {{--//Todo Lang--}}
            @if ($autocompleteEnabled)
                <input
                    type="text"
                    name="{{ $role }}_surname[]"
                    id="{{ $role }}_surname_1"
                    value=""
                    class="form-control typeahead edit {{ $newPersonModal }} {{ $role }}_surname col-sm-4"
                    placeholder="{{ __('... choose from list ...') }}"
                    data-provide="typeahead"
                    autocomplete="new-password"
                    autocapitalize="off"
                    autocorrect="off"
                    spellcheck="false"
                    data-lpignore="true"
                    data-autocomplete-url="{{ url('autocomplete') }}"
                    data-autocomplete-with-firstname="true"
                >
            @else
                <input type="text" name="{{ $role }}_surname[]" id="{{ $role }}_surname_1" value="" class="form-control col-sm-4 {{ $newPersonModal }}" placeholder="{{ __('Name') }}" autocomplete="new-password" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true">
            @endif

            <label for="{{ $role }}_first_name_1" class="col-form-label {{ $role }}_label_firstname col-sm-1 sr-only text-sm-center font-weight-bold">{{ __('First name') }}</label>

            @if ($autocompleteEnabled)
                <input type="text" name="{{ $role }}_first_name[]" id="{{ $role }}_first_name_1" value="" class="form-control {{ $role }}_first_name autocomplete-firstname col-sm-4 ml-1 firstName" placeholder="{{ __('First name') }}" autocomplete="new-password" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true">
            @else
                <input type="text" name="{{ $role }}_first_name[]" id="{{ $role }}_first_name_1" value="" class="form-control col-sm-4 firstName movable" placeholder="{{ __('Firstname') }}" autocomplete="new-password" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true">
            @endif

            <input type="hidden" name="{{ $role }}_id[]" value="" class="{{ $role }}_id autocomplete-id">

            @if (config('yarm.viaf') == true)
                <button type="button" class="float-right ml-1 text-primary edit-btn btn" disabled><i class="fa fa-pencil"></i></button>
            @endif
            <button type="button" class="float-right ml-1 add-{{ $role }} btn"><i class="fa fa-plus" style="color:green"></i></button>
            <button type="button" class="btn ml-1 remove-{{ $role }} float-right" hidden><i class="fa fa-trash" style="color:red"></i></button>
        </div>
    </div>
@endif
