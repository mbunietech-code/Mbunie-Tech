@extends('layouts.guest')
@section('title', 'Sign in')
@section('content')
<form method="post" action="{{ route('login.attempt') }}">
    @csrf
    <x-field name="email" label="Email" type="email" autocomplete="username" required autofocus />
    <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
    <div class="field checks"><label><input type="checkbox" name="remember" value="1"> Keep me signed in</label></div>
    <button class="btn">Sign in</button>
</form>
<p style="text-align:center"><a href="{{ route('password.request') }}">Forgot your password?</a></p>
<p class="muted" style="text-align:center">Staff and clients sign in here. Accounts are created by invitation.</p>
@endsection
