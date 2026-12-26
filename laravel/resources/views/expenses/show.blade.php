@extends('layouts.app')
@section('title', $claim->title)
@section('content')
<div class="head"><h1>{{ $claim->title }} <x-badge :value="$claim->status" /></h1></div>
<section class="card"><dl>
    <dt>Person</dt><dd>{{ $claim->user->name }}</dd>
    <dt>Amount</dt><dd>{{ \App\Support\Money::format($claim->amount_minor, $claim->currency) }}</dd>
    <dt>Spent on</dt><dd>{{ $claim->spent_on->format('j M Y') }}</dd>
    <dt>Description</dt><dd class="pre">{{ $claim->description ?: 'None' }}</dd>
    @if($claim->paid_at)<dt>Payment recorded</dt><dd>{{ $claim->paid_at->timezone(\App\Models\Setting::value_('timezone'))->format('j M Y H:i') }}, reference {{ $claim->payment_reference }}</dd>@endif
    @if($claim->approval)<dt>Approval</dt><dd><a href="{{ route('approvals.show', $claim->approval) }}">See approval steps</a></dd>@endif
</dl></section>
@if($canPay)
<section class="card"><h2>Record payment</h2>
    <p class="muted">This does not send money. Pay through your bank or mobile money first, then record the reference here.</p>
    <form class="row" method="post" action="{{ route('expenses.pay', $claim) }}" data-confirm="Record that this claim has been paid?">@csrf<x-field name="payment_reference" label="Payment reference" required /><button class="btn">Record payment</button></form>
</section>
@endif
@if($isOwner && ! in_array($claim->status, ['paid', 'rejected', 'cancelled']))
<section class="card"><details @if($claim->status === 'changes_requested') open @endif><summary>Edit and resubmit</summary>
    <p class="muted">Saving restarts every approval step.</p>
    <form method="post" action="{{ route('expenses.update', $claim) }}">@csrf @method('put')
        <div class="grid2"><x-field name="title" label="Title" :value="$claim->title" required /><x-field name="amount" label="Amount" :value="\App\Support\Money::toDecimal($claim->amount_minor)" required /><x-field name="spent_on" label="Date spent" type="date" :value="$claim->spent_on" required /></div>
        <x-field name="description" label="Description" type="textarea" :value="$claim->description" />
        <button class="btn">Save and resubmit</button>
    </form>
</details></section>
@endif
@endsection
