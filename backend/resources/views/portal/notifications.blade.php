@extends('layouts.portal')
@section('title', 'Notifications')
@section('content')
<div class="head"><h1>Notifications</h1></div>
<section class="card">
    @forelse($items as $item)
        <form class="entry" method="post" action="{{ route('portal.notifications.open', $item->id) }}">@csrf
            <button class="linkbtn">{{ $item->data['message'] }}</button> @unless($item->read_at)<span class="badge info">New</span>@endunless
            <div class="muted">{{ $item->created_at->diffForHumans() }}</div>
        </form>
    @empty <p class="empty">No notifications yet.</p> @endforelse
    {{ $items->links() }}
</section>
@endsection
