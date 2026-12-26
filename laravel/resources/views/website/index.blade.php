@extends('layouts.app')
@section('title', 'Website content')
@section('content')
@php $tz = \App\Models\Setting::value_('timezone'); @endphp
<div class="head">
    <div><h1>Website content</h1><p class="muted sub">Everything visitors see. Changes go live when you publish.</p></div>
    <a class="btn alt" href="{{ config('site.url') }}" target="_blank" rel="noopener">View website ↗</a>
</div>
<div class="field search-sections"><label for="section-filter">Find a section</label><input id="section-filter" type="search" placeholder="For example: logo, WhatsApp, services" data-filter="[data-section]"></div>
@foreach(config('site.groups') as $group => $keys)
    <section data-section-group>
        <h2 class="group-title">{{ $group }}</h2>
        <div class="tiles">
            @foreach($keys as $key)
                @php $section = config("site.sections.{$key}"); $row = $edited->get($key); @endphp
                <a class="tile" href="{{ route('website.edit', $key) }}" data-section="{{ strtolower($group.' '.$section['label'].' '.$section['help'].' '.$key) }}">
                    <strong>{{ $section['label'] }}</strong>
                    <span>{{ $section['help'] }}</span>
                    <small>{{ $row ? 'Edited '.$row->updated_at->timezone($tz)->format('j M, H:i').($row->editor ? ' by '.$row->editor->name : '') : 'Original content' }}</small>
                </a>
            @endforeach
        </div>
    </section>
@endforeach
@endsection
