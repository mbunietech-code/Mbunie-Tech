@extends('layouts.app')
@section('title', 'Website messages')
@section('content')
@php $tz = \App\Models\Setting::value_('timezone'); @endphp
<div class="head"><div><h1>Website messages</h1><p class="muted sub">Enquiries sent from the Contact page.</p></div>
    @if($can('messages.manage'))<a class="btn alt" href="{{ route('messages.export', request()->query()) }}">Export CSV</a>@endif</div>
<form class="row filters">
    <x-field name="q" label="Search" :value="request('q')" />
    <x-field name="status" label="Status" type="select" :options="collect(\App\Models\ContactMessage::STATUSES)->mapWithKeys(fn ($s) => [$s => ucfirst(str_replace('_', ' ', $s))])" :value="request('status')" blank="All except spam" />
    <button class="btn alt">Filter</button>
</form>
<section class="card table">
    <table><thead><tr><th>From</th><th>Message</th><th>Service</th><th>Status</th><th>Received</th></tr></thead><tbody>
    @forelse($messages as $message)
        <tr><td><a href="{{ route('messages.show', $message) }}">{{ $message->name }}</a><div class="muted">{{ $message->email }}</div></td>
            <td>{{ str($message->message)->limit(90) }}</td><td>{{ $message->service }}</td><td><x-badge :value="$message->status" /></td>
            <td>{{ $message->created_at->timezone($tz)->format('j M, H:i') }}</td></tr>
    @empty <tr><td colspan="5" class="empty">No messages yet.</td></tr> @endforelse
    </tbody></table>
    {{ $messages->links() }}
</section>
@endsection
