@extends('layouts.app')
@section('title', 'Message from '.$message->name)
@section('content')
<nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('messages.index') }}">Website messages</a> <span>/</span> {{ $message->name }}</nav>
<div class="head"><h1>{{ $message->name }} <x-badge :value="$message->status" /></h1>
    <a class="btn" href="mailto:{{ $message->email }}">Reply by email</a></div>
<div class="cols">
    <section class="card"><p class="pre">{{ $message->message }}</p></section>
    <div>
        <section class="card"><dl>
            <dt>Email</dt><dd>{{ $message->email }}</dd>
            <dt>Service</dt><dd>{{ $message->service }}</dd>
            <dt>Received</dt><dd>{{ $message->created_at->timezone(\App\Models\Setting::value_('timezone'))->format('j M Y, H:i') }}</dd>
            <dt>Handled by</dt><dd>{{ $message->handler?->name ?? 'Nobody yet' }}</dd>
        </dl></section>
        @if($canManage)
        <section class="card"><h2>Follow up</h2>
            <form method="post" action="{{ route('messages.update', $message) }}">@csrf @method('put')
                <x-field name="status" label="Status" type="select" :options="collect(\App\Models\ContactMessage::STATUSES)->mapWithKeys(fn ($s) => [$s => ucfirst(str_replace('_', ' ', $s))])" :value="$message->status" />
                <x-field name="notes" label="Internal notes" type="textarea" :value="$message->notes" />
                <button class="btn">Save</button>
            </form>
        </section>
        @endif
    </div>
</div>
@endsection
