@extends('layouts.app')
@section('title', $task->exists ? 'Edit task' : 'New task')
@section('content')
<div class="head"><h1>{{ $task->exists ? 'Edit task' : 'New task' }} <span class="muted">in {{ $project->name }}</span></h1></div>
<form class="card" method="post" action="{{ $task->exists ? route('tasks.update', $task) : route('tasks.store', $project) }}">
    @csrf @if($task->exists) @method('put') @endif
    <x-field name="title" label="Title" :value="$task->title" required />
    <x-field name="description" label="Description" type="textarea" :value="$task->description" />
    <x-field name="completion_criteria" label="Completion criteria" type="textarea" :value="$task->completion_criteria" />
    <div class="grid2">
        <x-field name="assignee_id" label="Responsible person" type="select" :options="$members" :value="$task->assignee_id" blank="Unassigned" />
        <x-field name="reviewer_id" label="Reviewer (optional)" type="select" :options="$members" :value="$task->reviewer_id" blank="No review needed" />
        <x-field name="priority" label="Priority" type="select" :options="collect(\App\Models\Task::PRIORITIES)->mapWithKeys(fn ($p) => [$p => ucfirst($p)])" :value="$task->priority ?? 'medium'" />
        <x-field name="start_on" label="Start date" type="date" :value="$task->start_on" />
        <x-field name="due_on" label="Due date" type="date" :value="$task->due_on" />
        <x-field name="estimate_hours" label="Estimate (hours)" type="number" step="0.25" min="0" :value="$task->estimate_hours" />
        <x-field name="collaborators[]" label="Collaborators" type="select" :options="$members" :value="$task->exists ? $task->collaborators->pluck('id')->all() : []" multiple />
        <x-field name="watchers[]" label="Watchers" type="select" :options="$members" :value="$task->exists ? $task->watchers->pluck('id')->all() : []" multiple />
        <x-field name="dependencies[]" label="Depends on" type="select" :options="$others" :value="$task->exists ? $task->dependencies->pluck('id')->all() : []" multiple />
    </div>
    <p class="muted">Only project members appear. Use Ctrl+click to select several.</p>
    <button class="btn">Save task</button>
</form>
@endsection
