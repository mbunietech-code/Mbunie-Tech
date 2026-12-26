<?php

namespace App\Services;

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveService
{
    public function __construct(private ApprovalEngine $approvals) {}

    /** Counts configured working days. Public holidays are not yet modelled. */
    public function workingDays(CarbonImmutable $start, CarbonImmutable $end): int
    {
        $working = array_map('intval', explode(',', Setting::value_('working_days')));

        return collect(CarbonPeriod::create($start, $end))
            ->filter(fn ($day) => in_array($day->dayOfWeekIso, $working, true))
            ->count();
    }

    public function balance(User $user, LeaveType $type, int $year): LeaveBalance
    {
        return LeaveBalance::firstOrCreate(
            ['user_id' => $user->id, 'leave_type_id' => $type->id, 'year' => $year],
            ['entitled_days' => $type->days_per_year, 'used_days' => 0],
        );
    }

    /** Days still free to request: entitlement less used and awaiting approval. */
    public function available(User $user, LeaveType $type, int $year): float
    {
        $balance = $this->balance($user, $type, $year);

        $pending = LeaveRequest::where('user_id', $user->id)->where('leave_type_id', $type->id)
            ->whereIn('status', ['pending', 'changes_requested'])->whereYear('start_on', $year)->sum('days');

        return (float) $balance->entitled_days - (float) $balance->used_days - (float) $pending;
    }

    public function request(User $user, LeaveType $type, string $startOn, string $endOn, ?string $reason): LeaveRequest
    {
        $start = CarbonImmutable::parse($startOn)->startOfDay();
        $end = CarbonImmutable::parse($endOn)->startOfDay();

        if ($end->lt($start) || $start->year !== $end->year) {
            throw ValidationException::withMessages(['end_on' => 'Choose an end date on or after the start, in the same year.']);
        }

        return DB::transaction(function () use ($user, $type, $start, $end, $reason) {
            // Serialise requests from one person so two cannot spend the same balance.
            User::whereKey($user->id)->lockForUpdate()->first();

            $days = $this->workingDays($start, $end);

            if ($days === 0) {
                throw ValidationException::withMessages(['start_on' => 'Those dates contain no working days.']);
            }

            $clash = LeaveRequest::where('user_id', $user->id)
                ->whereIn('status', ['pending', 'changes_requested', 'approved'])
                ->whereDate('start_on', '<=', $end)->whereDate('end_on', '>=', $start)->exists();

            if ($clash) {
                throw ValidationException::withMessages(['start_on' => 'You already have leave covering some of those dates.']);
            }

            if (! $type->allow_negative && $days > $this->available($user, $type, $start->year)) {
                throw ValidationException::withMessages(['leave_type_id' => 'This is more than your available balance.']);
            }

            $this->balance($user, $type, $start->year);

            $leave = LeaveRequest::create([
                'user_id' => $user->id, 'leave_type_id' => $type->id, 'start_on' => $start, 'end_on' => $end,
                'days' => $days, 'reason' => $reason, 'status' => 'pending',
            ]);

            $this->approvals->submit(
                $type->requires_hr ? 'leave_hr' : 'leave',
                "{$type->name}: {$user->name}, {$start->format('j M')} to {$end->format('j M Y')}",
                $user, $leave, null, $reason,
            );

            return $leave->refresh();
        });
    }
}
