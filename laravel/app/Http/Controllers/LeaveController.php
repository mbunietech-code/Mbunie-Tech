<?php

namespace App\Http\Controllers;

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\LeaveService;
use App\Support\Access;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeaveController extends Controller
{
    public function __construct(private Access $access, private LeaveService $leave) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $year = today()->year;
        $types = LeaveType::where('active', true)->orderBy('name')->get();

        return view('leave.index', [
            'types' => $types,
            'balances' => $types->map(fn ($t) => [
                'type' => $t, 'balance' => $this->leave->balance($user, $t, $year), 'available' => $this->leave->available($user, $t, $year),
            ]),
            'requests' => $this->access->constrain(LeaveRequest::query(), $user, 'leave.view')->with('user', 'type', 'approval')
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->latest('start_on')->paginate(20)->withQueryString(),
            'canRequest' => $this->access->can($user, 'leave.create'),
            'canManage' => $this->access->can($user, 'leave.manage'),
            'people' => User::staff()->where('status', 'active')->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'leave_type_id' => ['required', Rule::exists('leave_types', 'id')->where('active', true)],
            'start_on' => ['required', 'date'], 'end_on' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);
        $this->leave->request($request->user(), LeaveType::findOrFail($data['leave_type_id']), $data['start_on'], $data['end_on'], $data['reason'] ?? null);

        return back()->with('status', 'Leave requested.');
    }

    public function saveType(Request $request, ?LeaveType $type = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('leave_types')->ignore($type?->id)],
            'days_per_year' => ['required', 'numeric', 'between:0,366'],
        ]) + ['allow_negative' => $request->boolean('allow_negative'), 'requires_hr' => $request->boolean('requires_hr'), 'active' => $request->boolean('active')];
        $type ??= new LeaveType;
        $type->fill($data)->save();
        Audit::log('leave_type.saved', $type, $data);

        return back()->with('status', 'Leave type saved.');
    }

    /** HR sets one person's entitlement; nobody may set their own. */
    public function entitlement(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('type', 'staff'), Rule::notIn([$request->user()->id])],
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'year' => ['required', 'integer', 'between:2020,2100'],
            'entitled_days' => ['required', 'numeric', 'between:0,366'],
        ], ['user_id.not_in' => 'Someone else must change your own balance.']);

        $balance = LeaveBalance::firstOrNew(collect($data)->only('user_id', 'leave_type_id', 'year')->all(), ['used_days' => 0]);
        $before = $balance->entitled_days;
        $balance->fill(['entitled_days' => $data['entitled_days']])->save();
        Audit::log('leave.entitlement_set', $balance, ['before' => $before, 'after' => $data['entitled_days']]);

        return back()->with('status', 'Balance updated.');
    }
}
