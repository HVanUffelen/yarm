@extends('yarm::layouts.app')

@section('content')
    @if (Auth::user()->isWebsite())
        <div class="card-body" style="text-align: center">
            <h3> @lang('Welcome') <span class="font-weight-bold"> {{strtoupper(config('yarm.sys_name'))}} !</span></h3>
        </div>
    @else
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">@lang('Change Password')</div>

                        <div class="card-body">
                            @if (session('error'))
                                <div class="alert alert-danger">
                                    {{ session('error') }}
                                </div>
                            @endif

                            <form method="POST" action="{{ route('doChangePassword') }}">
                                {{ csrf_field() }}

                                <div class="form-group row{{ $errors->has('current-password') ? ' has-error' : '' }}">
                                    <label for="new-password"
                                           class="col-md-4 col-form-label text-md-right">@lang('Current Password')</label>

                                    <div class="col-md-6">
                                        <input id="current-password" type="password" class="form-control"
                                               name="current-password" required>
                                    </div>
                                </div>

                                <div class="form-group row{{ $errors->has('new-password') ? ' has-error' : '' }}">
                                    <label for="new-password"
                                           class="col-md-4 col-form-label text-md-right">@lang('New Password')</label>

                                    <div class="col-md-6">
                                        <input id="new-password" type="password" class="form-control"
                                               name="new-password" required>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label for="new-password-confirm"
                                           class="col-md-4 col-form-label text-md-right">@lang('Confirm New Password')</label>

                                    <div class="col-md-6">
                                        <input id="new-password-confirm" type="password" class="form-control"
                                               name="new-password_confirmation" required>
                                    </div>
                                </div>

                                <div class="form-group row mb-0">
                                    <div class="col-md-6 offset-md-4">
                                        <button type="submit" class="btn btn-primary">
                                            @lang('Change Password')
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
