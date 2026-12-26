@extends('layouts.app')
@section('title', $project->exists ? 'Edit project' : 'New project')
@section('content')
@php $labels = fn (array $items) => collect($items)->mapWithKeys(fn ($s) => [$s => ucfirst(str_replace('_', ' ', $s))]); @endphp
<div class="head"><h1>{{ $project->exists ? 'Edit project' : 'New project' }}</h1></div>
<form class="card" method="post" action="{{ $project->exists ? route('projects.update', $project) : route('projects.store') }}">
    @csrf @if($project->exists) @method('put') @endif
    <div class="grid2">
        <x-field name="name" label="Name" :value="$project->name" required />
        <x-field name="code" label="Code" :value="$project->code" required />
        <x-field name="client_name" label="Client (optional)" :value="$project->client_name" />
        <x-field name="manager_user_id" label="Project manager" type="select" :options="$people" :value="$project->manager_user_id ?? auth()->id()" />
        <x-field name="department_id" label="Department" type="select" :options="$departments" :value="$project->department_id" blank="Not set" />
        <x-field name="status" label="Status" type="select" :options="$labels(\App\Models\Project::STATUSES)" :value="$project->status ?? 'planned'" />
        <x-field name="health" label="Health" type="select" :options="$labels(\App\Models\Project::HEALTH)" :value="$project->health ?? 'on_track'" />
        <x-field name="start_on" label="Start date" type="date" :value="$project->start_on" />
        <x-field name="due_on" label="Due date" type="date" :value="$project->due_on" />
    </div>
    <x-field name="description" label="Scope and description" type="textarea" :value="$project->description" />
    <button class="btn">Save project</button>
</form>
@endsection
