@extends('layouts.portal')
@section('title', $project->name)
@section('content')
@php $tz = \App\Models\Setting::value_('timezone'); $states = ['awaiting_client' => ['Waiting for you', 'warn'], 'accepted' => ['Accepted', 'ok'], 'changes_requested' => ['Changes requested', 'info']]; @endphp
<nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('portal.home') }}">My projects</a> <span>/</span> {{ $project->name }}</nav>
<div class="head"><h1>{{ $project->name }} <x-badge :value="$project->status" /></h1></div>
<div class="cols">
<div>
    <section class="card"><h2>Deliverables</h2>
        @forelse($deliverables as $item)
            <article class="entry">
                <strong>{{ $item->title }}</strong> <span class="badge {{ $states[$item->status][1] }}">{{ $states[$item->status][0] }}</span>
                @if($item->revision > 1)<span class="badge">Version {{ $item->revision }}</span>@endif
                @if($item->description)<div class="pre">{{ $item->description }}</div>@endif
                @foreach($item->decisions as $decision)
                    <div class="muted">{{ $decision->user->name }} {{ $decision->decision === 'accepted' ? 'accepted' : 'asked for changes to' }} version {{ $decision->revision }}, {{ $decision->created_at->timezone($tz)->format('j M Y') }}{{ $decision->comment ? ': '.$decision->comment : '' }}</div>
                @endforeach
                @if($item->status === 'awaiting_client')
                    <form method="post" action="{{ route('portal.decide', [$project, $item]) }}" data-confirm="Send your answer? It cannot be changed afterwards.">
                        @csrf
                        <x-field name="comment" label="Comment (required if you ask for changes)" type="textarea" />
                        <div class="row"><button class="btn" name="decision" value="accepted">Accept</button><button class="btn alt" name="decision" value="changes_requested">Request changes</button></div>
                    </form>
                @endif
            </article>
        @empty <p class="muted">Nothing to review yet.</p> @endforelse
    </section>

    <section class="card"><h2>Progress updates</h2>
        @forelse($updates as $update)
            <article class="entry">
                <strong>{{ $update->title }}</strong> @if($update->progress !== null)<span class="badge info">{{ $update->progress }}%</span>@endif
                <div class="muted">{{ $update->published_at->timezone($tz)->format('j M Y') }} · {{ $update->user->name }}</div>
                <div class="pre">{{ $update->body }}</div>
            </article>
        @empty <p class="muted">No updates yet.</p> @endforelse
    </section>

    <section class="card"><h2>Discussion</h2>
        @forelse($messages as $message)
            <div class="entry"><strong>{{ $message->user->name }}</strong> @if($message->user->isStaff())<span class="badge">{{ $company }}</span>@endif
                <span class="muted">{{ $message->created_at->timezone($tz)->format('j M, H:i') }}</span><div class="pre">{{ $message->body }}</div></div>
        @empty <p class="muted">No messages yet.</p> @endforelse
        <form method="post" action="{{ route('portal.message', $project) }}">@csrf<x-field name="body" label="Write a message" type="textarea" required /><button class="btn">Send</button></form>
    </section>
</div>
<div>
    <section class="card"><h2>About this project</h2>
        @if($project->portal_summary)<p class="pre">{{ $project->portal_summary }}</p>@endif
        <dl>
            <dt>Your contact</dt><dd>{{ $project->manager->name }}<div class="muted">{{ $project->manager->email }}</div></dd>
            <dt>Start</dt><dd>{{ $project->start_on?->format('j M Y') ?? 'Not set' }}</dd>
            <dt>Planned finish</dt><dd>{{ $project->due_on?->format('j M Y') ?? 'Not set' }}</dd>
        </dl>
    </section>
    <section class="card"><h2>Shared files</h2>
        @forelse($files as $file)
            <div class="entry"><a href="{{ route('portal.download', [$project, $file]) }}">{{ $file->original_name }}</a><div class="muted">{{ number_format($file->size / 1024, 1) }} KB · {{ $file->user->name }}</div></div>
        @empty <p class="muted">No files yet.</p> @endforelse
        <form method="post" action="{{ route('portal.upload', $project) }}" enctype="multipart/form-data">@csrf<x-field name="file" label="Send us a file (max 10 MB)" type="file" required /><button class="btn alt">Upload</button></form>
    </section>
</div>
</div>
@endsection
