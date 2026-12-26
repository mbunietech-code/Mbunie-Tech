@extends('layouts.guest')
@section('title', 'Reset password')
@section('content')
@unless($mailConfigured)<div class="flash warn">Email is not configured yet, so reset links cannot be sent.</div>@endunless
<form method="post" action="{{ route('password.email') }}">
    @csrf
    <x-field name="email" label="Email" type="email" required />
    <button class="btn" @disabled(! $mailConfigured)>Send reset link</button>
</form>
<p style="text-align:center"><a href="{{ route('login') }}">Back to sign in</a></p>
@endsection
