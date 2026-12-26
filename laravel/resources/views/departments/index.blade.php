@extends('layouts.app')
@section('title', 'Departments')
@section('content')
<div class="head"><h1>Departments and positions</h1></div>
@if($canManage)
<section class="card"><details><summary>Add department</summary>
    <form method="post" action="{{ route('departments.store') }}">@csrf
        <div class="grid2">
            <x-field name="name" label="Name" required />
            <x-field name="code" label="Short code" required />
            <x-field name="head_user_id" label="Head" type="select" :options="$people" blank="Not set" />
        </div>
        <button class="btn">Add</button>
    </form>
</details></section>
@endif
@forelse($departments as $department)
<section class="card">
    <h2>{{ $department->name }} <span class="badge">{{ $department->code }}</span> @if($department->archived_at)<x-badge value="archived" />@endif</h2>
    <p class="muted">Head: {{ $department->head?->name ?? 'Not set' }} · {{ $department->employees_count }} employee(s)</p>
    <p>Positions: {{ $department->positions->pluck('title')->join(', ') ?: 'none yet' }}</p>
    @if($canManage)
        <details><summary>Edit</summary>
            <form method="post" action="{{ route('departments.update', $department) }}">@csrf @method('put')
                <div class="grid2">
                    <x-field name="name" label="Name" :value="$department->name" required />
                    <x-field name="code" label="Short code" :value="$department->code" required />
                    <x-field name="head_user_id" label="Head" type="select" :options="$people" :value="$department->head_user_id" blank="Not set" />
                </div>
                <div class="field checks"><label><input type="checkbox" name="archived" value="1" @checked($department->archived_at)> Archived</label></div>
                <button class="btn">Save</button>
            </form>
            <form method="post" action="{{ route('departments.positions', $department) }}" class="row">@csrf
                <x-field name="title" label="New position" required /><button class="btn alt">Add position</button>
            </form>
        </details>
    @endif
</section>
@empty
<div class="card empty">No departments to show.</div>
@endforelse
@endsection
