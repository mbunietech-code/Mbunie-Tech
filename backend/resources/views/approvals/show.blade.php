@extends('layouts.app')
@section('title', $approval->title)
@section('content')
@php $tz = \App\Models\Setting::value_('timezone'); $currency = \App\Models\Setting::value_('currency'); @endphp
<div class="head"><h1>{{ $approval->title }} <x-badge :value="$approval->status" /></h1></div>
@if($approval->status === 'config_issue')<div class="flash bad"><strong>Setup problem:</strong> {{ $approval->issue }} It has not been approved. Fix the workflow or reporting line, then retry.</div>@endif
<section class="card"><dl>
    <dt>Requested by</dt><dd>{{ $approval->requester->name }}</dd>
    <dt>Type</dt><dd>{{ ucfirst(str_replace('_', ' ', $approval->request_type)) }}</dd>
    @if($approval->amount_minor !== null)<dt>Amount</dt><dd>{{ \App\Support\Money::format($approval->amount_minor, $currency) }}</dd>@endif
    <dt>Revision</dt><dd>{{ $approval->revision }}</dd>
    <dt>Details</dt><dd class="pre">{{ $approval->details ?: 'None' }}</dd>
    @if($approval->subject_type === \App\Models\ExpenseClaim::class)<dt>Claim</dt><dd><a href="{{ route('expenses.show', $approval->subject_id) }}">Open expense claim</a></dd>@endif
</dl></section>
@if($mine)
<section class="card"><h2>Your decision: {{ $mine->name }}</h2>
    <form method="post" action="{{ route('approvals.decide', $approval) }}">@csrf
        <x-field name="comment" label="Comment (required to reject or request changes)" type="textarea" />
        <div class="row">
            <button class="btn" name="decision" value="approved">Approve</button>
            <button class="btn alt" name="decision" value="changes_requested">Request changes</button>
            <button class="btn danger" name="decision" value="rejected">Reject</button>
        </div>
    </form>
</section>
@endif
<section class="card table"><h2>Approval history</h2>
    <table><thead><tr><th>Rev.</th><th>Step</th><th>Approver</th><th>Status</th><th>Decision</th></tr></thead><tbody>
    @foreach($approval->assignments as $a)
        <tr><td>{{ $a->revision }}</td><td>{{ $a->position }}. {{ $a->name }}</td><td>{{ $a->approver?->name ?? ($a->role ? 'Any '.$a->role->name : 'Nobody') }}</td><td><x-badge :value="$a->status" /></td>
            <td>@if($a->decided_at){{ $a->decider?->name }}@if($a->on_behalf_of) (delegate)@endif, {{ $a->decided_at->timezone($tz)->format('j M Y H:i') }}<div class="pre">{{ $a->comment }}</div>@endif</td></tr>
    @endforeach
    </tbody></table>
</section>
<div class="row">
    @if($canRetry || ($approval->status === 'changes_requested' && $approval->requester_id === auth()->id() && ! $approval->subject_type))
        <form method="post" action="{{ route('approvals.resubmit', $approval) }}">@csrf<button class="btn">{{ $canRetry ? 'Retry routing' : 'Resubmit' }}</button></form>
    @endif
    @if($approval->requester_id === auth()->id() && in_array($approval->status, ['pending', 'changes_requested', 'config_issue']))
        <form method="post" action="{{ route('approvals.cancel', $approval) }}" data-confirm="Cancel this request?">@csrf<button class="btn danger">Cancel request</button></form>
    @endif
</div>
@endsection
