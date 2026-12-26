@extends('layouts.app')
@section('title', 'People')
@section('content')
<div class="head"><h1>People</h1>@if($can('employees.create'))<a class="btn" href="{{ route('employees.create') }}">Add employee</a>@endif</div>
<form class="row filters">
    <x-field name="q" label="Name" :value="request('q')" />
    <x-field name="department" label="Department" type="select" :options="$departments" :value="request('department')" blank="All" />
    <x-field name="status" label="Status" type="select" :options="['onboarding' => 'Onboarding', 'probation' => 'Probation', 'active' => 'Active', 'offboarded' => 'Offboarded']" :value="request('status')" blank="All" />
    <button class="btn alt">Filter</button>
</form>
<section class="card table">
    <table><thead><tr><th>No.</th><th>Name</th><th>Department</th><th>Job title</th><th>Manager</th><th>Status</th></tr></thead><tbody>
    @forelse($employees as $employee)
        <tr><td>{{ $employee->employee_no }}</td><td><a href="{{ route('employees.show', $employee) }}">{{ $employee->user->name }}</a></td>
            <td>{{ $employee->department?->name }}</td><td>{{ $employee->position?->title }}</td><td>{{ $employee->manager?->name }}</td><td><x-badge :value="$employee->employment_status" /></td></tr>
    @empty
        <tr><td colspan="6" class="empty">No employees to show.</td></tr>
    @endforelse
    </tbody></table>
    {{ $employees->links() }}
</section>
@endsection
