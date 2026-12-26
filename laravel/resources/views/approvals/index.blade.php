@extends('layouts.app')
@section('title', 'Approvals')
@section('content')
<div class="head"><h1>Requests and approvals</h1></div>
<section class="card"><h2>Waiting for my decision</h2>
    @forelse($inbox as $item)
        <div class="entry"><a href="{{ route('approvals.show', $item) }}">{{ $item->title }}</a><div class="muted">{{ $item->requester->name }} · {{ $item->created_at->diffForHumans() }}</div></div>
    @empty <p class="empty">Nothing is waiting for you.</p> @endforelse
</section>
@if($canCreate)
<section class="card"><details><summary>New general request</summary>
    <form method="post" action="{{ route('approvals.store') }}">@csrf
        <x-field name="title" label="What do you need?" required />
        <x-field name="details" label="Details" type="textarea" required />
        <x-field name="amount" label="Amount (optional)" inputmode="decimal" />
        <button class="btn">Submit</button>
    </form>
</details></section>
@endif
<section class="card table"><h2>Requests</h2>
    <table><thead><tr><th>Request</th><th>By</th><th>Type</th><th>Status</th><th>Submitted</th></tr></thead><tbody>
    @forelse($requests as $item)
        <tr><td><a href="{{ route('approvals.show', $item) }}">{{ $item->title }}</a></td><td>{{ $item->requester->name }}</td><td>{{ ucfirst(str_replace('_', ' ', $item->request_type)) }}</td><td><x-badge :value="$item->status" /></td><td>{{ $item->created_at->format('j M Y') }}</td></tr>
    @empty <tr><td colspan="5" class="empty">No requests yet.</td></tr> @endforelse
    </tbody></table>
    {{ $requests->links() }}
</section>
<section class="card"><h2>Delegation</h2>
    <p class="muted">Let a colleague decide your approvals for a period. They can never approve their own requests.</p>
    @foreach($delegations as $d)
        <form class="entry" method="post" action="{{ route('delegations.destroy', $d) }}" data-confirm="Remove this delegation?">@csrf @method('delete')
            {{ $d->to->name }}, {{ $d->starts_on->format('j M') }} to {{ $d->ends_on->format('j M Y') }} <button class="linkbtn">Remove</button></form>
    @endforeach
    <form class="row" method="post" action="{{ route('delegations.store') }}">@csrf
        <x-field name="to_user_id" label="Delegate to" type="select" :options="$people" />
        <x-field name="starts_on" label="From" type="date" required />
        <x-field name="ends_on" label="Until" type="date" required />
        <button class="btn alt">Add</button>
    </form>
</section>
@endsection
