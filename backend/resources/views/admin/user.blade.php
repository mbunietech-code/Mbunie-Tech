@extends('layouts.app')
@section('title', $user->name)
@section('content')
@php $self = $user->is(auth()->user()); @endphp
<div class="head"><h1>{{ $user->name }} <x-badge :value="$user->status" /></h1></div>
<p class="muted">{{ $user->email }}</p>
@if($self)<div class="flash warn">You cannot change your own roles or account status.</div>@endif
<section class="card"><h2>System roles</h2>
    <form method="post" action="{{ route('users.roles', $user) }}">@csrf @method('put')
        <div class="field checks">@foreach($roles as $role)<label><input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked($user->roles->contains($role)) @disabled($self || ! $can('roles.manage'))> {{ $role->name }}</label>@endforeach</div>
        @if(! $self && $can('roles.manage'))<button class="btn">Save roles</button>@endif
    </form>
</section>
@if(! $self && $can('users.manage'))
<section class="card"><h2>Account</h2>
    <div class="row">
    @if($user->status === 'invited')<form method="post" action="{{ route('users.invite', $user) }}">@csrf<button class="btn alt">New invitation link</button></form>@endif
    <form method="post" action="{{ route('users.status', $user) }}" data-confirm="{{ $user->status === 'suspended' ? 'Reactivate' : 'Suspend and sign out' }} {{ $user->name }}?">@csrf @method('put')
        @if($user->status === 'suspended')<button class="btn" name="status" value="active">Reactivate</button>@else<button class="btn danger" name="status" value="suspended">Suspend account</button>@endif
    </form>
    </div>
</section>
@endif
@endsection
