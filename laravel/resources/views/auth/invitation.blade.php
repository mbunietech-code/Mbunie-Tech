@extends('layouts.guest')
@section('title', 'Accept your invitation')
@section('content')
<p>Welcome, <strong>{{ $user->name }}</strong>. You will sign in as {{ $user->email }}.</p>
<form method="post" action="{{ route('invitation.accept', $token) }}">
    @csrf
    <x-field name="password" label="Create a password (10+ characters, letters and numbers)" type="password" autocomplete="new-password" required />
    <x-field name="password_confirmation" label="Repeat password" type="password" autocomplete="new-password" required />
    <button class="btn">Activate account</button>
</form>
@endsection
