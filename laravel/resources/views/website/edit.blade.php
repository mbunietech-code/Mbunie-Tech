@extends('layouts.app')
@section('title', $section['label'])
@section('content')
@php $tz = \App\Models\Setting::value_('timezone'); @endphp
<nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('website.index') }}">Website content</a> <span>/</span> {{ $section['label'] }}</nav>
<div class="head">
    <div><h1>{{ $section['label'] }}</h1><p class="muted sub">{{ $section['help'] }}</p></div>
    <a class="btn alt" href="{{ config('site.url') }}" target="_blank" rel="noopener">View website ↗</a>
</div>

<div class="cols editor">
    <form id="content-form" method="post" action="{{ route('website.update', $key) }}" data-dirty data-upload-url="{{ route('website.upload') }}" novalidate>
        @csrf @method('put')
        <div class="card fields">
            @include('website.fields', ['fields' => $section['fields'], 'values' => $data, 'prefix' => 'data', 'depth' => 0])
        </div>
        <div class="savebar">
            <span class="muted" data-dirty-note>No unpublished changes</span>
            <span class="row">
                <a class="btn alt" href="{{ route('website.index') }}">Back</a>
                <button class="btn">Publish changes</button>
            </span>
        </div>
        {{-- Must stay last: proves the whole form arrived. --}}
        <input type="hidden" name="_complete" value="1">
    </form>

    <aside>
        <section class="card"><h2>History</h2>
            @forelse($versions as $version)
                <form class="entry" method="post" action="{{ route('website.restore', [$key, $version]) }}" data-confirm="Publish the content as it was before this change?">
                    @csrf
                    <div>Before the change on {{ $version->created_at->timezone($tz)->format('j M Y, H:i') }}</div>
                    <div class="muted">{{ $version->user?->name ?? 'System' }}{{ $version->note ? ' · '.$version->note : '' }}</div>
                    <button class="linkbtn">Restore this version</button>
                </form>
            @empty
                <p class="muted">No changes published yet.</p>
            @endforelse
        </section>
        <section class="card"><h2>Start over</h2>
            <p class="muted">Publishes the original content of this section. It can be undone from History.</p>
            <form method="post" action="{{ route('website.reset', $key) }}" data-confirm="Replace this section with the original content?">@csrf<button class="btn danger">Reset to original</button></form>
        </section>
    </aside>
</div>
@endsection
