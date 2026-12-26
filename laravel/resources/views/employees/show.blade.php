@extends('layouts.app')
@section('title', $employee->user->name)
@section('content')
@php $access = app(\App\Support\Access::class); $me = auth()->user(); @endphp
<div class="head"><h1>{{ $employee->user->name }} <x-badge :value="$employee->employment_status" /></h1>
    <div class="row">
        @if($access->allows($me, 'employees.update', $employee))<a class="btn alt" href="{{ route('employees.edit', $employee) }}">Edit</a>@endif
        @if($employee->user->status === 'invited' && $can('employees.create'))
            <form method="post" action="{{ route('employees.invite', $employee) }}">@csrf<button class="btn alt">New invitation link</button></form>
        @endif
    </div>
</div>
<section class="card"><dl>
    <dt>Employee number</dt><dd>{{ $employee->employee_no }}</dd>
    <dt>Email</dt><dd>{{ $employee->user->email }}</dd>
    <dt>Phone</dt><dd>{{ $employee->phone ?? 'Not set' }}</dd>
    <dt>Department</dt><dd>{{ $employee->department?->name ?? 'Not set' }}</dd>
    <dt>Job title</dt><dd>{{ $employee->position?->title ?? 'Not set' }}</dd>
    <dt>Reports to</dt><dd>{{ $employee->manager?->name ?? 'Not set' }}</dd>
    <dt>System roles</dt><dd>{{ $employee->user->roles->pluck('name')->join(', ') ?: 'None' }}</dd>
    <dt>Account</dt><dd><x-badge :value="$employee->user->status" /></dd>
    <dt>Start date</dt><dd>{{ $employee->hired_on?->format('j M Y') ?? 'Not set' }}</dd>
    @if($access->allows($me, 'employees.update', $employee) || $employee->user_id === $me->id)
        <dt>Probation ends</dt><dd>{{ $employee->probation_ends_on?->format('j M Y') ?? 'Not set' }}</dd>
        <dt>Contract ends</dt><dd>{{ $employee->contract_ends_on?->format('j M Y') ?? 'Not set' }}</dd>
    @endif
</dl></section>
@if($access->allows($me, 'employees.manage', $employee))
<section class="card"><h2>Offboarding</h2>
    @if($offboarding)
        <p>Effective {{ $offboarding->effective_on->format('j M Y') }}. Successor: {{ $offboarding->successor?->name ?? 'none' }}.
            {{ $offboarding->completed_at ? "Completed; {$offboarding->tasks_transferred} open task(s) handled." : 'Scheduled.' }}</p>
    @elseif($employee->user_id !== $me->id)
        <details><summary>Start offboarding</summary>
            <p class="muted">On the effective date the account is closed, sessions end, roles are removed and open tasks move to the successor. History is kept.</p>
            <form method="post" action="{{ route('employees.offboard', $employee) }}" data-confirm="Start offboarding for {{ $employee->user->name }}? If the date is today, access ends immediately.">@csrf
                <div class="grid2">
                    <x-field name="effective_on" label="Effective date" type="date" required />
                    <x-field name="successor_user_id" label="Transfer open tasks to" type="select" :options="$people" blank="Leave unassigned" />
                </div>
                <x-field name="reason" label="Reason (confidential)" type="textarea" />
                <button class="btn danger">Start offboarding</button>
            </form>
        </details>
    @endif
</section>
@endif
@endsection
