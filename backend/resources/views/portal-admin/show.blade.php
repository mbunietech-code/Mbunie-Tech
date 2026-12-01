@extends('layouts.app')
@section('title', 'Client portal: '.$project->name)
@section('content')
@php $tz = \App\Models\Setting::value_('timezone'); @endphp
<nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('projects.show', $project) }}">{{ $project->name }}</a> <span>/</span> Client portal</nav>
<div class="head"><h1>What the client sees <span class="badge {{ $project->portal_visible ? 'ok' : '' }}">{{ $project->portal_visible ? 'Shared' : 'Not shared' }}</span></h1></div>
<div class="flash warn">Everything marked as published, sent or shared here, and the whole discussion, is visible to the client. Tasks, task comments, budgets and internal notes are never shown.</div>

<section class="card"><h2>Sharing</h2>
    <form method="post" action="{{ route('projects.portal.settings', $project) }}">@csrf @method('put')
        <div class="grid2"><x-field name="client_id" label="Client" type="select" :options="$clients" :value="$project->client_id" blank="No client" /></div>
        <x-field name="portal_summary" label="Description written for the client" type="textarea" :value="$project->portal_summary" />
        <div class="field"><label class="switch"><input type="checkbox" name="portal_visible" value="1" @checked($project->portal_visible)><span aria-hidden="true"></span>Share this project with the client</label></div>
        <button class="btn">Save</button>
    </form>
    @if($clients->isEmpty())<p class="muted">Add the client under Clients first.</p>@endif
</section>

<section class="card"><h2>Deliverables</h2>
    @forelse($deliverables as $item)
        <div class="entry">
            <strong>{{ $item->title }}</strong> <x-badge :value="$item->status" /> <span class="badge">Version {{ $item->revision }}</span>
            @foreach($item->decisions as $decision)<div class="muted">{{ $decision->user->name }}: {{ str_replace('_', ' ', $decision->decision) }} (version {{ $decision->revision }}){{ $decision->comment ? ' · '.$decision->comment : '' }}</div>@endforeach
            @if(in_array($item->status, ['draft', 'changes_requested']))
                <details><summary>{{ $item->status === 'draft' ? 'Review and send' : 'Rework and send again' }}</summary>
                    <form method="post" action="{{ route('projects.portal.deliverables.submit', [$project, $item]) }}" data-confirm="Send this to the client?">@csrf
                        <x-field name="title" label="Title" :value="$item->title" required /><x-field name="description" label="Description" type="textarea" :value="$item->description" />
                        <button class="btn">Send to client</button>
                    </form>
                </details>
            @endif
        </div>
    @empty <p class="muted">None yet.</p> @endforelse
    <details><summary>New deliverable</summary>
        <form method="post" action="{{ route('projects.portal.deliverables', $project) }}">@csrf
            <x-field name="title" label="Title" required /><x-field name="description" label="What is being delivered, and where to check it" type="textarea" />
            <button class="btn alt">Save draft</button>
        </form>
    </details>
</section>

<div class="cols">
<div>
    <section class="card"><h2>Progress updates</h2>
        <form method="post" action="{{ route('projects.portal.updates', $project) }}">@csrf
            <div class="grid2"><x-field name="title" label="Title" required /><x-field name="progress" label="Percent complete (optional)" type="number" min="0" max="100" /></div>
            <x-field name="body" label="Update" type="textarea" required />
            <div class="field checks"><label><input type="checkbox" name="publish" value="1"> Publish to the client now</label></div>
            <button class="btn">Save update</button>
        </form>
        @foreach($updates as $update)
            <form class="entry" method="post" action="{{ route('projects.portal.updates.toggle', [$project, $update]) }}" data-confirm="{{ $update->published_at ? 'Hide this from the client?' : 'Publish this to the client?' }}">@csrf
                <strong>{{ $update->title }}</strong> <span class="badge {{ $update->published_at ? 'ok' : '' }}">{{ $update->published_at ? 'Published' : 'Draft' }}</span>
                <div class="pre">{{ $update->body }}</div>
                <button class="linkbtn">{{ $update->published_at ? 'Hide from client' : 'Publish' }}</button>
            </form>
        @endforeach
    </section>
    <section class="card"><h2>Discussion with the client</h2>
        @forelse($messages as $message)
            <div class="entry"><strong>{{ $message->user->name }}</strong> @if($message->user->isClient())<span class="badge info">Client</span>@endif
                <span class="muted">{{ $message->created_at->timezone($tz)->format('j M, H:i') }}</span><div class="pre">{{ $message->body }}</div></div>
        @empty <p class="muted">No messages yet.</p> @endforelse
        <form method="post" action="{{ route('projects.portal.messages', $project) }}">@csrf<x-field name="body" label="Message to the client" type="textarea" required /><button class="btn">Send to client</button></form>
    </section>
</div>
<div>
    <section class="card"><h2>Files</h2>
        @forelse($files as $file)
            <form class="entry" method="post" action="{{ route('projects.portal.files.toggle', [$project, $file]) }}" data-confirm="{{ $file->shared ? 'Hide this file from the client?' : 'Let the client see this file?' }}">@csrf
                <a href="{{ route('projects.portal.files.download', [$project, $file]) }}">{{ $file->original_name }}</a> <span class="badge {{ $file->shared ? 'ok' : '' }}">{{ $file->shared ? 'Shared' : 'Private' }}</span>
                <div class="muted">{{ $file->user->name }}</div>
                <button class="linkbtn">{{ $file->shared ? 'Hide' : 'Share' }}</button>
            </form>
        @empty <p class="muted">No files.</p> @endforelse
        <form method="post" action="{{ route('projects.portal.files', $project) }}" enctype="multipart/form-data">@csrf
            <x-field name="file" label="Upload (max 10 MB)" type="file" required />
            <div class="field checks"><label><input type="checkbox" name="shared" value="1"> Share with the client</label></div>
            <button class="btn alt">Upload</button>
        </form>
    </section>
</div>
</div>
@endsection
