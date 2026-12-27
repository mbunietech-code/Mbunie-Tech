<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ $company }} Client Portal</title>
    <link rel="icon" href="{{ asset('images/logo-192.png') }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/vendor/sweetalert2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<a class="skip" href="#content">Skip to content</a>
<header class="top">
    <a class="brand" href="{{ route('portal.home') }}"><img src="{{ asset('images/logo-192.png') }}" alt=""><span>{{ $company }}</span></a>
    <span class="badge info">Client portal</span>
    <nav class="top-right" aria-label="Portal">
        <a href="{{ route('portal.home') }}">My projects</a>
        <a href="{{ route('portal.notifications') }}">Notifications @if($unread)<span class="count">{{ $unread }}</span>@endif</a>
        <a href="{{ route('portal.account') }}">My account</a>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="linkbtn">Sign out</button></form>
    </nav>
</header>
<main id="content" class="portal">
    @if(session('status'))<div class="flash" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="flash bad" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    @yield('content')
</main>
<script src="{{ asset('js/vendor/sweetalert2.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
