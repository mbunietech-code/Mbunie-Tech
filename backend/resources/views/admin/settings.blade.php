@extends('layouts.app')
@section('title', 'Settings')
@section('content')
<div class="head"><h1>Company settings</h1></div>
<form class="card" method="post" action="{{ route('settings.update') }}">@csrf @method('put')
    <div class="grid2">
        <x-field name="company_name" label="Company name" :value="$values['company_name']" required />
        <x-field name="currency" label="Currency code" :value="$values['currency']" maxlength="3" required />
        <x-field name="timezone" label="Timezone" :value="$values['timezone']" required />
    </div>
    <div class="field"><label>Working days</label><div class="checks">
        @foreach([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'] as $n => $day)
            <label><input type="checkbox" name="working_days[]" value="{{ $n }}" @checked(in_array($n, explode(',', $values['working_days'])))> {{ $day }}</label>
        @endforeach
    </div></div>
    <p class="muted">Approval amount limits are set per approval workflow. The logo is public/images/logo-192.png.</p>
    <button class="btn">Save settings</button>
</form>
<section class="card"><h2>Integrations</h2>
    @foreach($integrations as $name => $ready)<div class="entry">{{ $name }} <span class="badge {{ $ready ? 'ok' : '' }}">{{ $ready ? 'Configured' : 'Not configured' }}</span></div>@endforeach
</section>
@endsection
