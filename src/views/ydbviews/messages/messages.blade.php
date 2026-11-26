@php
    $viewErrors = $errors ?? session('errors');
@endphp

@if (session('success'))
    <div class="messages">
        <div class="alert alert-success">
            {!! nl2br(e(preg_replace('~<br\s*/?>~i', "\n", (string) session('success')))) !!}
        </div>
    </div>
@endif

@if ($viewErrors && $viewErrors->any())
    <div class="messages">
        <div class="alert alert-danger">
            <ul>
                @foreach ($viewErrors->all() as $error)
                    <div class="alert alert-danger">{{ $error }}</div>
                @endforeach
            </ul>
        </div>
    </div>
@endif

@foreach (['danger', 'warning', 'success', 'info'] as $msg)
    @if(Session::has('alert-' . $msg))
        @php
            $alertMessage = Session::get('alert-' . $msg);
            $errorArray = explode('.', $alertMessage);
        @endphp
        <div class="messages">
            <p class="alert alert-{{ $msg }}">
                @foreach($errorArray as $error)
                    <span class='font-weight-bold'>{!! nl2br(e(preg_replace('~<br\s*/?>~i', "\n", $error))) !!}</span><br>
                @endforeach
            </p>
        </div>
    @endif
@endforeach
