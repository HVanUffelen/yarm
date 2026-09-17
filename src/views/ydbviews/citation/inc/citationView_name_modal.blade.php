@php
    $name =  new Yarm\Yarm\Models\Name();
@endphp

<div class="modal fade" id="modal" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" id="header1">
                <h4 class="modal-title" id="typeModal1">
                    @lang('Please click on the name(s) for information from authority files')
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
                                </button>
                                <i class="ml-3 mt-2 fa fa-info-circle" hidden></i>
                            </h5>
                        </div>

                        <div id="collapse" class="collapse" aria-labelledby="" data-parent="#accordion">
                            <div class="card-body bg-custom-light-gray">
                                <ul>
                                    @foreach ($name->getFillable() as $col)
                                        @php($lang = str_replace('_', ' ', ucfirst($col)))
                                        @if ($col != 'hidden_xLink' && $col != 'auto_success' && $col != 'checked')
                                            <li class="my-1">
                                                <span class="font-weight-bold">@lang("$lang"): </span>
                                                <span class="{{$col}}"></span>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                @if (auth()->user() && !auth()->user()->isWebsite() && config('icontxt.icontxt_present') == true
                    && (in_array(auth()->user()->id, config('icontxt.icontxt_canCreate'))
                    || in_array(auth()->user()->id, config('icontxt.icontxt_admin'))))
                    <div class="mt-3" id=showLinks>
                        <a href="" id="iConTxtInfo1" target="_self">
                            <button type="button"
                                    class="btn btn-outline-primary btn-custom-outline-primary btn-custom float-left"
                                    data-dismiss="iConTxt1">
                                @lang('Get more info with iConTxt')
                            </button>
                        </a>
                    </div>
                @elseif (auth()->user() && config('icontxt.icontxt_present') == true)
                    <div class="mt-3" id=iConTxtPresent>
                        <a href="" id="iConTxtInfo0" target="_self">
                            <button type="button"
                                    class="btn btn-outline-primary btn-custom-outline-primary btn-custom float-left"
                                    data-dismiss="iConTxt0">
                                @lang('Get more info with iConTxt')
                            </button>
                        </a>
                    </div>
                @endif
                @if (auth()->user() && config('icontxt.icontxt_present') == true && in_array(auth()->user()->id, config('icontxt.icontxt_admin')))
                    <a href="" id="iConTxtInfo2" target="_self">
                        <button type="button"
                                class="btn btn-outline-danger btn-custom-outline-primary btn-custom float-right"
                                data-dismiss="iConTxt2">
                            @lang('Only admins: Recreate data')
                        </button>
                    </a>
                @endif
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary"
                    data-dismiss="modal">@lang('Close')</button>
        </div>
    </div>
</div>
