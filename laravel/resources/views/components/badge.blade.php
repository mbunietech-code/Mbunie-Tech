@props(['value'])
@php
    $tone = match ($value) {
        'done', 'approved', 'paid', 'active', 'completed', 'on_track' => 'ok',
        'rejected', 'blocked', 'suspended', 'off_track', 'config_issue', 'overdue', 'urgent', 'offboarded' => 'bad',
        'changes_requested', 'at_risk', 'on_hold', 'pending', 'high', 'invited', 'onboarding', 'probation' => 'warn',
        'in_progress', 'in_review' => 'info',
        default => '',
    };
@endphp
<span class="badge {{ $tone }}">{{ ucfirst(str_replace('_', ' ', $value)) }}</span>
