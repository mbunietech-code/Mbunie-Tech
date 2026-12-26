@extends('layouts.app')
@section('title', 'Audit log')
@section('content')
@php $tz = \App\Models\Setting::value_('timezone'); @endphp
<div class="head"><h1>Audit log</h1><span class="muted">Failed background jobs: {{ $failedJobs }}</span></div>
<form class="row filters"><x-field name="action" label="Action starts with" :value="request('action')" placeholder="auth." /><button class="btn alt">Filter</button></form>
<section class="card table">
    <table><thead><tr><th>When</th><th>Actor</th><th>Action</th><th>Record</th><th>Details</th><th>IP</th></tr></thead><tbody>
    @forelse($events as $event)
        <tr><td>{{ $event->created_at->timezone($tz)->format('j M Y H:i') }}</td><td>{{ $event->actor?->name ?? 'System / guest' }}</td><td>{{ $event->action }}</td><td>{{ $event->subject_type }} {{ $event->subject_id }}</td>
            {{-- Values from HR, money and free text are not shown to audit readers. --}}
            <td>{{ $event->changes ? implode(', ', array_filter(array_keys($event->changes), 'is_string')) : '' }}@if(isset($event->changes['added']) || isset($event->changes['removed']))<div class="pre muted">{{ json_encode(collect($event->changes)->only('added', 'removed')) }}</div>@endif</td><td>{{ $event->ip }}</td></tr>
    @empty <tr><td colspan="6" class="empty">No events.</td></tr> @endforelse
    </tbody></table>
    {{ $events->links() }}
</section>
@endsection
