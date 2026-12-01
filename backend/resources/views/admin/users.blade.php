@extends('layouts.app')
@section('title', 'Users')
@section('content')
<div class="head"><h1>Users</h1>@if($can('employees.create'))<a class="btn alt" href="{{ route('employees.create') }}">Add full employee record</a>@endif</div>
@if($can('users.manage'))
<section class="card"><details @if($errors->any()) open @endif><summary>Invite a user</summary>
    <form class="row" method="post" action="{{ route('users.store') }}">@csrf
        <x-field name="name" label="Full name" required /><x-field name="email" label="Work email" type="email" required /><button class="btn">Create invitation link</button>
    </form>
</details></section>
@endif
<form class="row filters"><x-field name="q" label="Name or email" :value="request('q')" /><button class="btn alt">Search</button></form>
<section class="card table">
    <table><thead><tr><th>Name</th><th>Email</th><th>Roles</th><th>Account</th><th>Last sign in</th></tr></thead><tbody>
    @foreach($users as $user)
        <tr><td><a href="{{ route('users.show', $user) }}">{{ $user->name }}</a></td><td>{{ $user->email }}</td><td>{{ $user->roles->pluck('name')->join(', ') }}</td><td><x-badge :value="$user->status" /></td><td>{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td></tr>
    @endforeach
    </tbody></table>
    {{ $users->links() }}
</section>
@endsection
