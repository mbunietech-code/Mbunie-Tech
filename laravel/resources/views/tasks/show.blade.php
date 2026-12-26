@extends('layouts.app')
@section('title', $task->title)
@section('content')
@php $tz = \App\Models\Setting::value_('timezone'); $verbs = ['in_progress' => 'Start / resume', 'in_review' => 'Send to review', 'done' => $task->status === 'in_review' ? 'Approve and complete' : 'Mark done', 'changes_requested' => 'Request changes', 'blocked' => 'Mark blocked', 'cancelled' => 'Cancel task', 'planned' => 'Move to planned', 'backlog' => 'Move to backlog']; @endphp
<div class="head"><div><a href="{{ route('projects.show', $task->project) }}">{{ $task->project->name }}</a><h1>{{ $task->title }} <x-badge :value="$task->status" /> @if($task->isOverdue())<x-badge value="overdue" />@endif</h1></div>
    @if($canEdit)<a class="btn alt" href="{{ route('tasks.edit', $task) }}">Edit</a>@endif</div>
@if($task->status_reason)<div class="flash warn"><strong>Reason:</strong> {{ $task->status_reason }}</div>@endif
<div class="cols">
<div>
    @if($moves)
    <section class="card"><h2>Change status</h2>
        <form method="post" action="{{ route('tasks.status', $task) }}">@csrf
            <x-field name="reason" label="Reason (required to block, cancel or request changes)" />
            <div class="row">@foreach($moves as $move)<button class="btn {{ in_array($move, ['cancelled', 'blocked', 'changes_requested']) ? 'danger' : 'alt' }}" name="status" value="{{ $move }}">{{ $verbs[$move] }}</button>@endforeach</div>
        </form>
    </section>
    @endif
    <section class="card"><h2>Details</h2>
        <p class="pre">{{ $task->description ?: 'No description.' }}</p>
        @if($task->completion_criteria)<h3>Done when</h3><p class="pre">{{ $task->completion_criteria }}</p>@endif
    </section>
    <section class="card"><h2>Checklist</h2>
        @forelse($task->checklist as $item)
            <form class="entry" method="post" action="{{ route('tasks.checklist.toggle', [$task, $item]) }}">@csrf
                <button class="linkbtn" @disabled(! $canContribute) aria-pressed="{{ $item->done ? 'true' : 'false' }}">{{ $item->done ? '☑' : '☐' }} {{ $item->label }}</button>
            </form>
        @empty <p class="muted">No items.</p> @endforelse
        @if($canContribute)<form class="row" method="post" action="{{ route('tasks.checklist', $task) }}">@csrf<x-field name="label" label="New item" required /><button class="btn alt">Add</button></form>@endif
    </section>
    <section class="card"><h2>Comments</h2>
        @forelse($task->comments as $comment)
            <div class="entry"><strong>{{ $comment->user->name }}</strong> <span class="muted">{{ $comment->created_at->diffForHumans() }}</span><div class="pre">{{ $comment->body }}</div></div>
        @empty <p class="muted">No comments yet.</p> @endforelse
        <form method="post" action="{{ route('tasks.comments', $task) }}">@csrf<x-field name="body" label="Add a comment (mention with @their.email)" type="textarea" required /><button class="btn">Comment</button></form>
    </section>
</div>
<div>
    <section class="card"><dl>
        <dt>Responsible</dt><dd>{{ $task->assignee?->name ?? 'Unassigned' }}</dd>
        <dt>Reviewer</dt><dd>{{ $task->reviewer?->name ?? 'None' }}</dd>
        <dt>Created by</dt><dd>{{ $task->creator->name }}</dd>
        <dt>Priority</dt><dd><x-badge :value="$task->priority" /></dd>
        <dt>Dates</dt><dd>{{ $task->start_on?->format('j M Y') ?? '?' }} to {{ $task->due_on?->format('j M Y') ?? '?' }}</dd>
        <dt>Estimate</dt><dd>{{ $task->estimate_hours ? $task->estimate_hours.' h' : 'None' }}</dd>
        <dt>Collaborators</dt><dd>{{ $task->collaborators->pluck('name')->join(', ') ?: 'None' }}</dd>
        <dt>Watchers</dt><dd>{{ $task->watchers->pluck('name')->join(', ') ?: 'None' }}</dd>
        <dt>Depends on</dt><dd>@forelse($task->dependencies as $dep)<div>{{ $dep->title }} <x-badge :value="$dep->status" /></div>@empty None @endforelse</dd>
    </dl></section>
    <section class="card"><h2>Files</h2>
        @forelse($task->attachments as $file)
            <div class="entry"><a href="{{ route('tasks.files.download', [$task, $file]) }}">{{ $file->original_name }}</a><div class="muted">{{ number_format($file->size / 1024, 1) }} KB · {{ $file->user->name }}</div></div>
        @empty <p class="muted">No files.</p> @endforelse
        @if($canContribute)<form method="post" action="{{ route('tasks.files', $task) }}" enctype="multipart/form-data">@csrf<x-field name="file" label="Upload (max 10 MB)" type="file" required /><button class="btn alt">Upload</button></form>@endif
    </section>
    <section class="card"><h2>History</h2>
        @foreach($history as $event)
            <div class="entry">{{ str_replace(['task.', '_'], ['', ' '], $event->action) }}@if($event->action === 'task.status'): {{ str_replace('_', ' ', $event->changes['from'] ?? '') }} → {{ str_replace('_', ' ', $event->changes['to'] ?? '') }}@endif
                <div class="muted">{{ $event->actor?->name ?? 'System' }} · {{ $event->created_at->timezone($tz)->format('j M Y H:i') }}</div></div>
        @endforeach
    </section>
</div>
</div>
@endsection
