@extends('layouts.app')
@section('title', $employee->exists ? 'Edit employee' : 'Add employee')
@section('content')
<div class="head"><h1>{{ $employee->exists ? 'Edit '.$employee->user->name : 'Add employee' }}</h1></div>
<form class="card" method="post" action="{{ $employee->exists ? route('employees.update', $employee) : route('employees.store') }}">
    @csrf @if($employee->exists) @method('put') @endif
    <div class="grid2">
        <x-field name="name" label="Full name" :value="$employee->user?->name" required />
        @unless($employee->exists)<x-field name="email" label="Work email" type="email" required />@endunless
        <x-field name="employee_no" label="Employee number" :value="$employee->employee_no" required />
        <x-field name="phone" label="Phone" :value="$employee->phone" />
        <x-field name="department_id" label="Department" type="select" :options="$departments" :value="$employee->department_id" blank="Not set" />
        <x-field name="position_id" label="Job title" type="select" :options="$positions" :value="$employee->position_id" blank="Not set" />
        <x-field name="manager_user_id" label="Reports to" type="select" :options="$people" :value="$employee->manager_user_id" blank="Not set" />
        @if($employee->exists && $employee->employment_status !== 'offboarded')
            <x-field name="employment_status" label="Employment status" type="select" :options="['onboarding' => 'Onboarding', 'probation' => 'Probation', 'active' => 'Active']" :value="$employee->employment_status" />
        @endif
        <x-field name="hired_on" label="Start date" type="date" :value="$employee->hired_on" />
        <x-field name="probation_ends_on" label="Probation ends" type="date" :value="$employee->probation_ends_on" />
        <x-field name="contract_ends_on" label="Contract ends" type="date" :value="$employee->contract_ends_on" />
    </div>
    <button class="btn">{{ $employee->exists ? 'Save' : 'Create and get invitation link' }}</button>
</form>
@endsection
