@extends('layouts.portal')
@section('title', 'My projects')
@section('content')
<div class="head"><div><h1>Welcome, {{ str(auth()->user()->name)->before(' ') }}</h1><p class="muted sub">{{ auth()->user()->client->name }}</p></div></div>
<div class="tiles">
    @forelse($projects as $project)
        @php $latest = $project->updates->first(); $progress = $project->updates->firstWhere('progress', '!==', null)?->progress; @endphp
        <a class="tile" href="{{ route('portal.project', $project) }}">
            <strong>{{ $project->name }}</strong>
            <div><x-badge :value="$project->status" /> @if($project->waiting_count)<span class="badge warn">{{ $project->waiting_count }} waiting for your review</span>@endif</div>
            @if($progress !== null)<div class="meter" role="img" aria-label="{{ $progress }} percent complete"><i style="width: {{ $progress }}%"></i></div><div>{{ $progress }}% complete</div>@endif
            <span>{{ $latest ? 'Latest: '.$latest->title : 'No updates yet.' }}</span>
            <small>{{ $project->due_on ? 'Planned finish '.$project->due_on->format('j M Y') : 'No finish date set' }}</small>
        </a>
    @empty
        <div class="card empty">No projects have been shared with you yet. Your contact at {{ $company }} will let you know.</div>
    @endforelse
</div>
@endsection
