@extends('yarm::layouts.app')

@section('content')

    <div class="alert alert-danger">
        <ul>
            <div class="alert alert-danger">{{ $error_message }}</div>
        </ul>
    </div>

@endsection
