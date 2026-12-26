@extends('layouts.guest')
@section('title', 'Choose a new password')
@section('content')
<form method="post" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <x-field name="email" label="Email" type="email" :value="$email" required />
    <x-field name="password" label="New password (10+ characters, letters and numbers)" type="password" autocomplete="new-password" required />
    <x-field name="password_confirmation" label="Repeat password" type="password" autocomplete="new-password" required />
    <button class="btn">Update password</button>
</form>
@endsection
