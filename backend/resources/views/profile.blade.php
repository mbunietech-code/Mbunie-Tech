@extends('layouts.app')
@section('title', 'My profile')
@section('content')
<div class="head"><h1>My profile and security</h1></div>
<div class="cols">
    <div>
        <section class="card"><h2>About me</h2>
            <dl>
                <dt>Name</dt><dd>{{ $user->name }}</dd>
                <dt>Email</dt><dd>{{ $user->email }}</dd>
                <dt>Roles</dt><dd>{{ $user->roles->pluck('name')->join(', ') ?: 'None' }}</dd>
                @if($user->employee)
                    <dt>Employee number</dt><dd>{{ $user->employee->employee_no }}</dd>
                    <dt>Department</dt><dd>{{ $user->employee->department?->name ?? 'Not set' }}</dd>
                    <dt>Job title</dt><dd>{{ $user->employee->position?->title ?? 'Not set' }}</dd>
                    <dt>Reports to</dt><dd>{{ $user->employee->manager?->name ?? 'Not set' }}</dd>
                @endif
            </dl>
        </section>
        <section class="card"><h2>My sessions</h2>
            <div class="table"><table><thead><tr><th>Device</th><th>IP address</th><th>Last active</th></tr></thead><tbody>
                @foreach($sessions as $s)
                    <tr><td>{{ str($s->user_agent)->limit(60) }} @if($s->id === session()->getId())<span class="badge info">This one</span>@endif</td><td>{{ $s->ip_address }}</td><td>{{ \Carbon\Carbon::createFromTimestamp($s->last_activity)->diffForHumans() }}</td></tr>
                @endforeach
            </tbody></table></div>
            <form method="post" action="{{ route('profile.sessions') }}" class="row">@csrf
                <x-field name="current_password" label="Current password" type="password" required />
                <button class="btn danger">Sign out other sessions</button>
            </form>
        </section>
    </div>
    <section class="card"><h2>Change password</h2>
        <form method="post" action="{{ route('profile.password') }}">@csrf @method('put')
            <x-field name="current_password" label="Current password" type="password" required />
            <x-field name="password" label="New password" type="password" autocomplete="new-password" required />
            <x-field name="password_confirmation" label="Repeat new password" type="password" autocomplete="new-password" required />
            <button class="btn">Change password</button>
        </form>
        <p class="muted">Two-step verification is not available yet.</p>
    </section>
</div>
@endsection
