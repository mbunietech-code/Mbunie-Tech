@extends('layouts.app')
@section('title', 'Approval workflows')
@section('content')
@php $types = collect(\App\Models\ApprovalWorkflow::TYPES)->mapWithKeys(fn ($t) => [$t => ucfirst(str_replace('_', ' ', $t))]); $money = fn ($v) => $v === null ? null : \App\Support\Money::toDecimal($v); @endphp
<div class="head"><h1>Approval workflows</h1></div>
<p class="muted">Steps with the same order number run in parallel; higher numbers wait. A department rule wins over a company rule, then the higher minimum amount. The fallback role is used when a step has nobody eligible.</p>
@foreach($workflows->push(new \App\Models\ApprovalWorkflow(['active' => true])) as $workflow)
<section class="card">
    @if($workflow->exists)
        <h2>{{ $workflow->name }} <x-badge :value="$workflow->active ? 'active' : 'inactive'" /></h2>
        @forelse($workflow->steps as $step)
            <form class="entry" method="post" action="{{ route('workflows.steps.destroy', [$workflow, $step]) }}" data-confirm="Remove this step?">@csrf @method('delete')
                <strong>{{ $step->position }}.</strong> {{ $step->name }}: {{ match($step->approver_type) { 'role' => 'any '.$step->role?->name, 'user' => $step->user?->name, 'manager' => "requester's manager", default => "requester's department head" } }}
                <button class="linkbtn">Remove</button></form>
        @empty <div class="flash warn">No steps: requests will stop with a setup problem.</div> @endforelse
        <details><summary>Add step</summary>
            <form method="post" action="{{ route('workflows.steps.store', $workflow) }}">@csrf
                <div class="grid2">
                    <x-field name="position" label="Order" type="number" min="1" max="20" value="1" required />
                    <x-field name="name" label="Step name" required />
                    <x-field name="approver_type" label="Approver" type="select" :options="['manager' => 'Reporting manager', 'department_head' => 'Department head', 'role' => 'A role', 'user' => 'A named person']" />
                    <x-field name="role_id" label="Role (if a role)" type="select" :options="$roles" blank="None" />
                    <x-field name="user_id" label="Person (if named)" type="select" :options="$people" blank="None" />
                    <x-field name="escalate_after_hours" label="Escalate after (hours)" type="number" min="1" />
                </div><button class="btn alt">Add step</button>
            </form>
        </details>
    @endif
    <details><summary>{{ $workflow->exists ? 'Edit rule' : 'Add a workflow' }}</summary>
        <form method="post" action="{{ $workflow->exists ? route('workflows.update', $workflow) : route('workflows.store') }}">@csrf @if($workflow->exists) @method('put') @endif
            <div class="grid2">
                <x-field name="name" label="Name" :value="$workflow->name" required />
                <x-field name="request_type" label="Request type" type="select" :options="$types" :value="$workflow->request_type" />
                <x-field name="department_id" label="Department" type="select" :options="$departments" :value="$workflow->department_id" blank="All" />
                <x-field name="min_amount" label="Minimum amount" :value="$money($workflow->min_amount_minor)" />
                <x-field name="max_amount" label="Maximum amount" :value="$money($workflow->max_amount_minor)" />
                <x-field name="fallback_role_id" label="Fallback role" type="select" :options="$roles" :value="$workflow->fallback_role_id" blank="None" />
            </div>
            <div class="field checks"><label><input type="checkbox" name="active" value="1" @checked($workflow->active)> Active</label></div>
            <button class="btn">Save</button>
        </form>
    </details>
</section>
@endforeach
@endsection
