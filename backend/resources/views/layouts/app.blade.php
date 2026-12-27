<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ $company }} Workspace</title>
    <link rel="icon" href="{{ asset('images/logo-192.png') }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/vendor/sweetalert2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<a class="skip" href="#content">Skip to content</a>
<header class="top">
    <button type="button" class="btn alt menu-toggle" aria-expanded="false" aria-controls="side">Menu</button>
    <a class="brand" href="{{ route('dashboard') }}"><img src="{{ asset('images/logo-192.png') }}" alt=""><span class="hide-sm">{{ $company }}</span></a>
    <form class="search" action="{{ route('search') }}" role="search">
        <input type="search" name="q" value="{{ request()->routeIs('search') ? request('q') : '' }}" placeholder="Search projects, tasks and people" aria-label="Search">
    </form>
    <div class="top-right">
        <a class="hide-sm" href="{{ config('site.url') }}" target="_blank" rel="noopener">View website ↗</a>
        <a href="{{ route('notifications') }}">Notifications @if($unread)<span class="count">{{ $unread }}</span>@endif</a>
        <a href="{{ route('profile') }}">{{ str(auth()->user()->name)->before(' ') }}</a>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="linkbtn">Sign out</button></form>
    </div>
</header>
<div class="shell">
    <nav class="side" id="side" aria-label="Main">
        @php
            // [label, route, permission, icon]
            $groups = [
                'Overview' => [['Dashboard', 'dashboard', null, 'dashboard']],
                'Clients' => [['Clients', 'clients.index', 'clients.view', 'people']],
                'Website' => [['Website content', 'website.index', 'website.manage', 'website'], ['Messages', 'messages.index', 'messages.view', 'messages']],
                'Work' => [
                    ['Projects', 'projects.index', 'projects.view', 'projects'], ['Tasks', 'tasks.index', 'tasks.view', 'tasks'],
                    ['Approvals', 'approvals.index', null, 'approvals'], ['Leave', 'leave.index', 'leave.view', 'leave'], ['Expense claims', 'expenses.index', 'expenses.view', 'expenses'],
                ],
                'Company' => [['People', 'employees.index', 'employees.view', 'people'], ['Departments', 'departments.index', 'departments.view', 'departments']],
                'Administration' => [
                    ['Users', 'users.index', 'users.view', 'users'], ['Roles', 'roles.index', 'roles.view', 'roles'], ['Approval workflows', 'workflows.index', 'approvals.manage', 'workflows'],
                    ['Settings', 'settings.edit', 'settings.manage', 'settings'], ['Audit log', 'audit.index', 'audit.view', 'audit'],
                ],
            ];
        @endphp
        @foreach($groups as $label => $links)
            @php $shown = array_filter($links, fn ($l) => $l[2] === null || $can($l[2])); @endphp
            @if($shown)
                <p>{{ $label }}</p>
                @foreach($shown as [$text, $name, $permission, $icon])
                    @php $active = request()->routeIs(str($name)->contains('.') ? str($name)->before('.').'.*' : $name); @endphp
                    <a href="{{ route($name) }}" @class(['on' => $active]) @if($active) aria-current="page" @endif>@include('partials.icon', ['name' => $icon])<span>{{ $text }}</span></a>
                @endforeach
            @endif
        @endforeach
    </nav>
    <main id="content">
        @if(session('status'))<div class="flash" role="status">{{ session('status') }}</div>@endif
        @if(session('invite_link'))
            <div class="flash warn" role="status">
                <strong>No email was sent.</strong> Give this one-time link to the person privately. It expires in 3 days and is shown only now.
                <input readonly value="{{ session('invite_link') }}" aria-label="Invitation link" onfocus="this.select()">
            </div>
        @endif
        @if($errors->any())
            <div class="flash bad" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif
        @yield('content')
    </main>
</div>
<script src="{{ asset('js/vendor/sweetalert2.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
