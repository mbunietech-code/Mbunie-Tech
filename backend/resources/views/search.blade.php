@extends('layouts.app')
@section('title', 'Search')
@section('content')
<div class="head"><h1>Search results for “{{ $term }}”</h1></div>
@if(collect($results)->flatten(1)->isEmpty())
    <div class="card empty">{{ mb_strlen($term) < 2 ? 'Type at least two characters.' : 'Nothing you can access matches that.' }}</div>
@else
    @foreach($results as $group => $items)
        @if($items->isNotEmpty())
            <section class="card"><h2>{{ $group }}</h2>@foreach($items as [$text, $url])<div class="entry"><a href="{{ $url }}">{{ $text }}</a></div>@endforeach</section>
        @endif
    @endforeach
@endif
@endsection
