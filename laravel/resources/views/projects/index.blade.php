@extends('layouts.app')
@section('title', 'Projects')
@section('content')
<div class="head"><h1>Projects</h1><div class="row">
    @if($canExport)<a class="btn alt" href="{{ route('projects.export', request()->query()) }}">Export CSV</a>@endif
    @if($canCreate)<a class="btn" href="{{ route('projects.create') }}">New project</a>@endif
</div></div>
<form class="row filters">
    <x-field name="q" label="Name or code" :value="request('q')" />
    <x-field name="status" label="Status" type="select" :options="collect(\App\Models\Project::STATUSES)->mapWithKeys(fn ($s) => [$s => ucfirst(str_replace('_', ' ', $s))])" :value="request('status')" blank="All" />
    <x-field name="sort" label="Sort by" type="select" :options="['name' => 'Name', 'due' => 'Due date']" :value="request('sort', 'name')" />
    <x-field name="archived" label="Archived" type="select" :options="['1' => 'Include']" :value="request('archived')" blank="Hide" />
    <button class="btn alt">Filter</button>
</form>
<section class="card table">
    <table><thead><tr><th>Project</th><th>Manager</th><th>Status</th><th>Health</th><th>Tasks done</th><th>Due</th></tr></thead><tbody>
    @forelse($projects as $project)
        <tr><td><a href="{{ route('projects.show', $project) }}">{{ $project->name }}</a><div class="muted">{{ $project->code }}</div></td>
            <td>{{ $project->manager->name }}</td><td><x-badge :value="$project->status" /></td><td><x-badge :value="$project->health" /></td>
            <td>{{ $project->done_count }} / {{ $project->tasks_count }}</td>
            <td>{{ $project->due_on?->format('j M Y') }} @if($project->isOverdue())<x-badge value="overdue" />@endif</td></tr>
    @empty
        <tr><td colspan="6" class="empty">No projects to show.</td></tr>
    @endforelse
    </tbody></table>
    {{ $projects->links() }}
</section>
@endsection
