@extends('layouts.app')
@section('title', $client->name)
@section('content')
<nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('clients.index') }}">Clients</a> <span>/</span> {{ $client->name }}</nav>
<div class="head"><h1>{{ $client->name }} <span class="badge {{ $client->portal_enabled ? 'ok' : 'bad' }}">Portal {{ $client->portal_enabled ? 'on' : 'off' }}</span></h1></div>
<div class="cols">
<div>
    <section class="card"><h2>People who can sign in</h2>
        @forelse($client->contacts as $contact)
            <div class="entry">
                <strong>{{ $contact->name }}</strong> <x-badge :value="$contact->status" />
                <div class="muted">{{ $contact->email }} · {{ $contact->last_login_at ? 'last sign in '.$contact->last_login_at->diffForHumans() : 'never signed in' }}</div>
                @if($canManage)
                    <form method="post" action="{{ route('clients.contact', [$client, $contact]) }}" data-confirm="Apply this change to {{ $contact->name }}?">@csrf @method('put')
                        @if($contact->status === 'invited')<button class="linkbtn" name="action" value="invite">New invitation link</button> ·@endif
                        @if($contact->status === 'suspended')<button class="linkbtn" name="action" value="reactivate">Reactivate</button>
                        @else<button class="linkbtn" name="action" value="suspend">Suspend</button>@endif
                    </form>
                @endif
            </div>
        @empty <p class="muted">Nobody has been invited yet.</p> @endforelse
        @if($canManage && $client->portal_enabled)
            <form class="row" method="post" action="{{ route('clients.invite', $client) }}">@csrf
                <x-field name="name" label="Full name" required /><x-field name="email" label="Email" type="email" required /><button class="btn">Invite to portal</button>
            </form>
            <p class="muted">Everyone invited here sees the same shared projects of this client. They sign in on the same page as staff.</p>
        @endif
    </section>
    <section class="card"><h2>Projects</h2>
        @forelse($projects as $project)
            <div class="entry"><a href="{{ route('projects.show', $project) }}">{{ $project->name }}</a> <x-badge :value="$project->status" />
                <span class="badge {{ $project->portal_visible ? 'ok' : '' }}">{{ $project->portal_visible ? 'Shared with client' : 'Not shared' }}</span></div>
        @empty <p class="muted">No projects you can see are linked. Open a project and choose “Client portal” to link it.</p> @endforelse
    </section>
</div>
<div>
    @if($canManage)
    <section class="card"><h2>Details</h2>
        <form method="post" action="{{ route('clients.update', $client) }}">@csrf @method('put')
            <x-field name="name" label="Name" :value="$client->name" required />
            <x-field name="phone" label="Phone" :value="$client->phone" />
            <x-field name="notes" label="Internal notes" type="textarea" :value="$client->notes" />
            <div class="field"><label class="switch"><input type="checkbox" name="portal_enabled" value="1" @checked($client->portal_enabled)><span aria-hidden="true"></span>Portal access on</label>
                <div class="hint">Switching it off signs out everyone from this client at once.</div></div>
            <button class="btn">Save</button>
        </form>
    </section>
    @else
    <section class="card"><dl><dt>Phone</dt><dd>{{ $client->phone ?? 'Not set' }}</dd><dt>Notes</dt><dd class="pre">{{ $client->notes ?? 'None' }}</dd></dl></section>
    @endif
</div>
</div>
@endsection
