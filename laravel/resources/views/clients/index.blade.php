@extends('layouts.app')
@section('title', 'Clients')
@section('content')
<div class="head"><div><h1>Clients</h1><p class="muted sub">Companies you work for, and the people who can use the client portal.</p></div></div>
@if($can('clients.manage'))
<section class="card"><details @if($errors->any()) open @endif><summary>Add client</summary>
    <form method="post" action="{{ route('clients.store') }}">@csrf
        <div class="grid2"><x-field name="name" label="Company or client name" required /><x-field name="phone" label="Phone" /></div>
        <x-field name="notes" label="Internal notes (the client never sees these)" type="textarea" />
        <button class="btn">Add client</button>
    </form>
</details></section>
@endif
<form class="row filters"><x-field name="q" label="Name" :value="request('q')" /><button class="btn alt">Search</button></form>
<section class="card table">
    <table><thead><tr><th>Client</th><th>Portal people</th><th>Projects</th><th>Portal</th></tr></thead><tbody>
    @forelse($clients as $client)
        <tr><td><a href="{{ route('clients.show', $client) }}">{{ $client->name }}</a><div class="muted">{{ $client->phone }}</div></td><td>{{ $client->contacts_count }}</td><td>{{ $client->projects_count }}</td>
            <td><span class="badge {{ $client->portal_enabled ? 'ok' : 'bad' }}">{{ $client->portal_enabled ? 'On' : 'Off' }}</span></td></tr>
    @empty <tr><td colspan="4" class="empty">No clients yet.</td></tr> @endforelse
    </tbody></table>
    {{ $clients->links() }}
</section>
@endsection
