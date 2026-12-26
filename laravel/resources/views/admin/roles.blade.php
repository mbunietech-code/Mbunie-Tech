@extends('layouts.app')
@section('title', 'Roles')
@section('content')
<div class="head"><h1>Roles</h1></div>
<section class="card table">
    <table><thead><tr><th>Role</th><th>People</th><th>Permissions</th></tr></thead><tbody>
    @foreach($roles as $role)<tr><td><a href="{{ route('roles.edit', $role) }}">{{ $role->name }}</a><div class="muted">{{ $role->description }}</div></td><td>{{ $role->users_count }}</td><td>{{ $role->permissions_count }}</td></tr>@endforeach
    </tbody></table>
</section>
@if($can('roles.manage'))
<section class="card"><h2>New role</h2>
    <form class="row" method="post" action="{{ route('roles.store') }}">@csrf<x-field name="name" label="Name" required /><x-field name="description" label="Description" /><button class="btn">Create</button></form>
</section>
@endif
@endsection
