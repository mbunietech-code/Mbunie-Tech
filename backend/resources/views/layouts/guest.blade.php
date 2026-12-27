<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title') | {{ $company }} Workspace</title>
    <link rel="icon" href="{{ asset('images/logo-192.png') }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/vendor/sweetalert2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<main class="guest">
    <div class="card">
        <div class="brand"><img src="{{ asset('images/logo-192.png') }}" alt=""><span>{{ $company }}</span></div>
        <h1>@yield('title')</h1>
        @if(session('status'))<div class="flash" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="flash bad" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
        @yield('content')
    </div>
</main>
<script src="{{ asset('js/vendor/sweetalert2.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
