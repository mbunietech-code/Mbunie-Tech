@extends('layouts.portal')
@section('title', 'My account')
@section('content')
<div class="head"><h1>My account</h1></div>
<div class="cols">
    <section class="card"><dl>
        <dt>Name</dt><dd>{{ $user->name }}</dd>
        <dt>Email</dt><dd>{{ $user->email }}</dd>
        <dt>Company</dt><dd>{{ $user->client->name }}</dd>
    </dl></section>
    <div>
        <section class="card"><h2>Change password</h2>
            <form method="post" action="{{ route('portal.password') }}">@csrf @method('put')
                <x-field name="current_password" label="Current password" type="password" required />
                <x-field name="password" label="New password (10+ characters, letters and numbers)" type="password" autocomplete="new-password" required />
                <x-field name="password_confirmation" label="Repeat new password" type="password" autocomplete="new-password" required />
                <button class="btn">Change password</button>
            </form>
        </section>
        <section class="card"><h2>Other devices</h2>
            <form method="post" action="{{ route('portal.sessions') }}">@csrf
                <x-field name="current_password" label="Current password" type="password" required />
                <button class="btn danger">Sign out other devices</button>
            </form>
        </section>
    </div>
</div>
@endsection
