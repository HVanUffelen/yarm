@php
    $name =  new Yarm\Yarm\Models\Name();
@endphp

<div class="modal fade" id="modal" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" id="header1">
                <h4 class="modal-title" id="typeModal1">
                    @lang('Contributing persons: biography and details')
                </h4>
            </div>
            <div class="modal-header2" id="header2">
                <h4 style="padding-left:20px; margin-top:20px" id="typeModal2">
                    @lang('<b>Contributing persons</b>: <br><br> No contributing persons mentioned or no further information on the contribution persons in the database')
                </h4>
            </div>
            <div class="modal-body">
                <div id="accordion">
                    <div class="card my-1 template" hidden>
                        <div class="card-header">
                            <h5 class="mb-0 d-flex flex-row">
                                <button type="button" class="btn btn-link w-100 text-dark text-left"
                                        data-toggle="collapse" data-target="#collapse" aria-expanded="true"
                                        aria-controls="">
                                    <span class="font-weight-bold">@lang('Name'): </span>
                                    <span class="name_title"></span>
                                    <span class="badge badge-light ml-2 biography-badge" hidden>{{ __('Biography') }}</span>
                                </button>
                                <i class="ml-3 mt-2 fa fa-info-circle" hidden></i>
                            </h5>
                        </div>

                        <div id="collapse" class="collapse" aria-labelledby="" data-parent="#accordion">
                            <div class="card-body bg-custom-light-gray">
                                <section class="person-information-section mb-3">
                                    <h5>{{ __('Biography and notes') }}</h5>
                                    <div class="information"></div>
                                </section>
                                <section class="mb-3">
                                    <h5>{{ __('Personal details') }}</h5>
                                    <ul>
                                        @foreach (['birth_year', 'death_year', 'gender', 'nationality', 'address', 'WIKIDATA_image'] as $col)
                                            <li class="my-1">
                                                <span class="font-weight-bold">{{ __(ucfirst(str_replace('_', ' ', $col))) }}: </span>
                                                <span class="{{$col}}"></span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </section>
                                <details class="mb-3">
                                    <summary>{{ __('Alternative names') }}</summary>
                                    <div class="alternative_names mt-2" style="overflow-wrap: anywhere"></div>
                                </details>
                                <details class="mb-2">
                                    <summary>{{ __('Identifiers and external links') }}</summary>
                                    <ul class="mt-2" style="overflow-wrap: anywhere">
                                        @foreach (['VIAF_id', 'WIKIDATA_id', 'GND_id', 'ISNI_id', 'ORCID_id', 'xLink'] as $col)
                                            <li class="my-1"><strong>{{ __(str_replace('_', ' ', $col)) }}:</strong> <span class="{{$col}}"></span></li>
                                        @endforeach
                                    </ul>
                                </details>
                            </div>
                        </div>
                    </div>
                </div>
                @include('yarm::extensions.slot', ['slot' => 'citation.info-modal-actions'])
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary"
                    data-dismiss="modal">@lang('Close')</button>
        </div>
    </div>
</div>
