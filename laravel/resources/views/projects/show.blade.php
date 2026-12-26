@extends('layouts.app')
@section('title', $project->name)
@section('content')
<div class="head"><h1>{{ $project->name }} <x-badge :value="$project->status" /> <x-badge :value="$project->health" />@if($project->archived_at) <x-badge value="archived" />@endif</h1>
    <div class="row">
        @if($canAddTask && ! $project->archived_at)<a class="btn" href="{{ route('tasks.create', $project) }}">New task</a>@endif
        @if($canPortal)<a class="btn alt" href="{{ route('projects.portal', $project) }}">Client portal</a>@endif
        @if($canUpdate)<a class="btn alt" href="{{ route('projects.edit', $project) }}">Edit</a>@endif
        @if($canArchive)<form method="post" action="{{ route('projects.archive', $project) }}" data-confirm="{{ $project->archived_at ? 'Restore' : 'Archive' }} this project?">@csrf<button class="btn danger">{{ $project->archived_at ? 'Restore' : 'Archive' }}</button></form>@endif
    </div>
</div>
<div class="cols">
    <div>
        <section class="card"><h2>Tasks</h2>
            @forelse(\App\Models\Task::STATUSES as $status)
                @if($tasks->has($status))
                    <h3 style="margin-top:14px"><x-badge :value="$status" /> {{ $tasks[$status]->count() }}</h3>
                    @foreach($tasks[$status] as $task)
                        <div class="entry"><a href="{{ route('tasks.show', $task) }}">{{ $task->title }}</a> <x-badge :value="$task->priority" />
                            @if($task->isOverdue())<x-badge value="overdue" />@endif
                            <div class="muted">{{ $task->assignee?->name ?? 'Unassigned' }}{{ $task->due_on ? ' · due '.$task->due_on->format('j M') : '' }}</div></div>
                    @endforeach
                @endif
            @empty
            @endforelse
            @if($tasks->isEmpty())<p class="empty">No tasks you can see yet.</p>@endif
        </section>
    </div>
    <div>
        <section class="card"><h2>Overview</h2><dl>
            <dt>Code</dt><dd>{{ $project->code }}</dd>
            <dt>Manager</dt><dd>{{ $project->manager->name }}</dd>
            <dt>Department</dt><dd>{{ $project->department?->name ?? 'Not set' }}</dd>
            <dt>Client</dt><dd>{{ $project->client_name ?? 'Internal' }}</dd>
            <dt>Dates</dt><dd>{{ $project->start_on?->format('j M Y') ?? '?' }} to {{ $project->due_on?->format('j M Y') ?? '?' }}</dd>
        </dl>@if($project->description)<p class="pre">{{ $project->description }}</p>@endif</section>
        <section class="card"><h2>Members</h2>
            @foreach($project->members as $member)<div class="entry">{{ $member->name }}</div>@endforeach
            @if($canUpdate)
                <details><summary>Change members</summary>
                    <form method="post" action="{{ route('projects.members', $project) }}">@csrf @method('put')
                        <x-field name="members[]" label="Members (Ctrl+click for several)" type="select" :options="$people" :value="$project->members->pluck('id')->all()" multiple size="8" />
                        <button class="btn">Save members</button>
                    </form>
                </details>
            @endif
        </section>
    </div>
</div>
@endsection
