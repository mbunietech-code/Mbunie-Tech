@extends('layouts.app')
@section('title', 'Tasks')
@section('content')
@php $labels = fn (array $items) => collect($items)->mapWithKeys(fn ($s) => [$s => ucfirst(str_replace('_', ' ', $s))]); @endphp
<div class="head"><h1>{{ request('mine') ? 'My tasks' : (request('review') ? 'Waiting for my review' : 'Tasks') }}</h1>
    @if($canExport)<a class="btn alt" href="{{ route('tasks.export', request()->query()) }}">Export CSV</a>@endif</div>
<form class="row filters">
    <x-field name="q" label="Title" :value="request('q')" />
    <x-field name="status" label="Status" type="select" :options="$labels(\App\Models\Task::STATUSES)" :value="request('status')" blank="All" />
    <x-field name="priority" label="Priority" type="select" :options="$labels(\App\Models\Task::PRIORITIES)" :value="request('priority')" blank="All" />
    <x-field name="mine" label="Assigned to" type="select" :options="['1' => 'Me']" :value="request('mine')" blank="Anyone" />
    <button class="btn alt">Filter</button>
</form>
<section class="card table">
    <table><thead><tr><th>Task</th><th>Project</th><th>Assignee</th><th>Priority</th><th>Status</th><th>Due</th></tr></thead><tbody>
    @forelse($tasks as $task)
        <tr><td><a href="{{ route('tasks.show', $task) }}">{{ $task->title }}</a></td><td>{{ $task->project->name }}</td><td>{{ $task->assignee?->name ?? 'Unassigned' }}</td>
            <td><x-badge :value="$task->priority" /></td><td><x-badge :value="$task->status" /></td>
            <td>{{ $task->due_on?->format('j M Y') }} @if($task->isOverdue())<x-badge value="overdue" />@endif</td></tr>
    @empty
        <tr><td colspan="6" class="empty">No tasks match. New tasks are created from a project page.</td></tr>
    @endforelse
    </tbody></table>
    {{ $tasks->links() }}
</section>
@endsection
