@extends('yarm::layouts.app')


@section('content')
    @php
        $converted_created_at = date_format(Auth::user()->created_at,'d M Y, H.i.s A');
        $converted_updated_at = date_format(Auth::user()->updated_at,'d M Y, H.i.s A');
        //dd( $converted_date);
    @endphp
    <div class="container" style="text-align: center;">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header"><span class="font-weight-bold">@lang('Logged in')</span></div>

                    <div class="card-body" style="text-align: center">
                        @if (session('status'))
                            <div class="alert alert-success" role="alert">
                                {{ session('status') }}
                            </div>
                        @endif
                        @if (Auth::user()->isWebsite())
                        <h3> @lang('Welcome') <span class="font-weight-bold"> {{strtoupper(config('yarm.sys_name'))}} !</span></h3>
                        @else
                        <h3> @lang('Welcome') <span class="font-weight-bold"> {{ucfirst( Auth::user()->name )}} !</span></h3>
                        <br/>
                        <h5>@lang('You are logged in with e-mail:') </h5>
                        <p><span class="font-weight-bold">{{ Auth::user()->email }}</span></p>
                        <h5>@lang('Account was created on:') </h5>
                        <p><span class="font-weight-bold">{{ $converted_created_at }}</span></p>
                        <h5>@lang('Account was last updated on:') </h5>
                        <p><span class="font-weight-bold">{{ $converted_updated_at }}</span></p>
                         @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

