@extends('layouts.guest')
@section('title', 'This invitation cannot be used')
@section('content')
<p>It has expired, was already used, or was replaced. Ask your administrator for a new link.</p>
<p style="text-align:center"><a href="{{ route('login') }}">Go to sign in</a></p>
@endsection
