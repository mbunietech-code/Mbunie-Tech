@extends('layouts.app')
@section('title', 'Expense claims')
@section('content')
<div class="head"><h1>Expense claims</h1>@if($canExport)<a class="btn alt" href="{{ route('expenses.export', request()->query()) }}">Export CSV</a>@endif</div>
@if($canCreate)
<section class="card"><details @if($errors->any()) open @endif><summary>New claim</summary>
    <form method="post" action="{{ route('expenses.store') }}">@csrf
        <div class="grid2"><x-field name="title" label="Title" required /><x-field name="amount" label="Amount ({{ $currency }})" inputmode="decimal" required /><x-field name="spent_on" label="Date spent" type="date" required /></div>
        <x-field name="description" label="Description and evidence reference" type="textarea" />
        <button class="btn">Submit for approval</button>
    </form>
</details></section>
@endif
<form class="row filters"><x-field name="status" label="Status" type="select" :options="['pending' => 'Pending', 'approved' => 'Approved, not paid', 'paid' => 'Paid', 'rejected' => 'Rejected', 'changes_requested' => 'Changes requested']" :value="request('status')" blank="All" /><button class="btn alt">Filter</button></form>
<section class="card table">
    <table><thead><tr><th>Claim</th><th>Person</th><th>Amount</th><th>Spent on</th><th>Status</th></tr></thead><tbody>
    @forelse($claims as $claim)
        <tr><td><a href="{{ route('expenses.show', $claim) }}">{{ $claim->title }}</a></td><td>{{ $claim->user->name }}</td><td>{{ \App\Support\Money::format($claim->amount_minor, $claim->currency) }}</td><td>{{ $claim->spent_on->format('j M Y') }}</td><td><x-badge :value="$claim->status" /></td></tr>
    @empty <tr><td colspan="5" class="empty">No claims to show.</td></tr> @endforelse
    </tbody></table>
    {{ $claims->links() }}
</section>
@endsection
