@extends('layouts.app')
@section('title', 'Leave')
@section('content')
<div class="head"><h1>Leave</h1></div>
<div class="stats">@foreach($balances as $row)<div class="stat"><b>{{ $row['available'] + 0 }}</b><span>{{ $row['type']->name }} days free · {{ $row['balance']->used_days + 0 }} used of {{ $row['balance']->entitled_days + 0 }}{{ $row['type']->allow_negative ? ' · may exceed' : '' }}</span></div>@endforeach</div>
@if($canRequest)
<section class="card"><h2>Request leave</h2>
    <form method="post" action="{{ route('leave.store') }}">@csrf
        <div class="grid2">
            <x-field name="leave_type_id" label="Type" type="select" :options="$types->pluck('name', 'id')" />
            <x-field name="start_on" label="First day" type="date" required />
            <x-field name="end_on" label="Last day" type="date" required />
        </div>
        <x-field name="reason" label="Reason (optional)" />
        <button class="btn">Submit request</button>
    </form>
    <p class="muted">Working days are counted from company settings. Public holidays are not excluded yet.</p>
</section>
@endif
<section class="card table"><h2>Requests</h2>
    <table><thead><tr><th>Person</th><th>Type</th><th>Dates</th><th>Days</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($requests as $leave)
        <tr><td>{{ $leave->user->name }}</td><td>{{ $leave->type->name }}</td><td>{{ $leave->start_on->format('j M') }} to {{ $leave->end_on->format('j M Y') }}</td><td>{{ $leave->days + 0 }}</td><td><x-badge :value="$leave->status" /></td>
            <td>@if($leave->approval && $leave->user_id === auth()->id())<a href="{{ route('approvals.show', $leave->approval) }}">Progress</a>@endif</td></tr>
    @empty <tr><td colspan="6" class="empty">No leave requests.</td></tr> @endforelse
    </tbody></table>
    {{ $requests->links() }}
</section>
@if($canManage)
<section class="card"><h2>Set a person's entitlement</h2>
    <form class="row" method="post" action="{{ route('leave.entitlements') }}">@csrf
        <x-field name="user_id" label="Person" type="select" :options="$people" />
        <x-field name="leave_type_id" label="Type" type="select" :options="$types->pluck('name', 'id')" />
        <x-field name="year" label="Year" type="number" :value="today()->year" />
        <x-field name="entitled_days" label="Days" type="number" step="0.5" min="0" required />
        <button class="btn">Save</button>
    </form>
</section>
<section class="card"><h2>Leave types</h2>
    <p class="muted">Default days apply when a person's balance for a year is first created. Set them to your company policy.</p>
    @foreach(\App\Models\LeaveType::orderBy('name')->get()->push(new \App\Models\LeaveType(['active' => true])) as $type)
        <details class="entry"><summary>{{ $type->exists ? $type->name : 'Add a leave type' }}</summary>
            <form method="post" action="{{ $type->exists ? route('leave.types.update', $type) : route('leave.types.store') }}">@csrf @if($type->exists) @method('put') @endif
                <div class="grid2"><x-field name="name" label="Name" :value="$type->name" required /><x-field name="days_per_year" label="Default days per year" type="number" step="0.5" min="0" :value="$type->days_per_year ?? 0" required /></div>
                <div class="field checks">
                    <label><input type="checkbox" name="requires_hr" value="1" @checked($type->requires_hr)> HR must confirm</label>
                    <label><input type="checkbox" name="allow_negative" value="1" @checked($type->allow_negative)> May exceed balance</label>
                    <label><input type="checkbox" name="active" value="1" @checked($type->active)> Active</label>
                </div><button class="btn alt">Save</button>
            </form>
        </details>
    @endforeach
</section>
@endif
@endsection
