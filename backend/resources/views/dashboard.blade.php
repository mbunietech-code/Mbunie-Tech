@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="head"><h1>Hello, {{ str(auth()->user()->name)->before(' ') }}</h1></div>
<div class="stats">
    @foreach($stats as [$label, $value, $url])
        <a class="stat" href="{{ $url }}"><b>{{ $value }}</b><span>{{ $label }}</span></a>
    @endforeach
</div>
<section class="card">
    <h2>My next tasks</h2>
    @forelse($tasks as $task)
        <div class="entry">
            <a href="{{ route('tasks.show', $task) }}">{{ $task->title }}</a>
            <x-badge :value="$task->status" /> @if($task->isOverdue())<x-badge value="overdue" />@endif
            <div class="muted">{{ $task->project->name }}{{ $task->due_on ? ' · due '.$task->due_on->format('j M Y') : '' }}</div>
        </div>
    @empty
        <p class="empty">You have no open tasks.</p>
    @endforelse
</section>
@endsection
