<?php

namespace App\Http\Controllers;

use App\Models\ApprovalRequest;
use App\Models\ApprovalStep;
use App\Models\ApprovalWorkflow;
use App\Models\Delegation;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Support\Access;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ApprovalController extends Controller
{
    public function __construct(private Access $access, private ApprovalEngine $engine) {}

    public function index(Request $request)
    {
        $user = $request->user();

        return view('approvals.index', [
            'inbox' => ApprovalRequest::with('requester')->where('status', 'pending')->oldest()->get()
                ->filter(fn ($r) => $this->engine->pendingFor($r, $user) !== null),
            // "manage" is workflow administration: it surfaces stuck requests.
            'requests' => ApprovalRequest::with('requester')
                ->where(fn ($q) => $q->whereIn('id', $this->access->constrain(ApprovalRequest::query(), $user, 'approvals.view')->select('approval_requests.id'))
                    ->when($this->access->can($user, 'approvals.manage'), fn ($w) => $w->orWhere('status', 'config_issue')))
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->latest()->paginate(20)->withQueryString(),
            'delegations' => Delegation::with('to')->where('from_user_id', $user->id)->whereDate('ends_on', '>=', today())->get(),
            'people' => User::staff()->where('status', 'active')->whereKeyNot($user->id)->orderBy('name')->pluck('name', 'id'),
            'canCreate' => $this->access->can($user, 'approvals.create'),
        ]);
    }

    /** Participants may open a request even without a broad view permission. */
    private function canSee(User $user, ApprovalRequest $request): bool
    {
        return $request->requester_id === $user->id
            || $this->access->allows($user, 'approvals.view', $request)
            || $request->assignments()->where('decided_by', $user->id)->exists()
            || $this->engine->pendingFor($request, $user) !== null
            || ($request->status === 'config_issue' && $this->access->can($user, 'approvals.manage'));
    }

    public function show(Request $request, ApprovalRequest $approval)
    {
        abort_unless($this->canSee($request->user(), $approval), 403);

        return view('approvals.show', [
            'approval' => $approval->load('requester', 'assignments.approver', 'assignments.role', 'assignments.decider'),
            'mine' => $this->engine->pendingFor($approval, $request->user()),
            'canRetry' => $approval->status === 'config_issue' && ($this->access->can($request->user(), 'approvals.manage') || $approval->requester_id === $request->user()->id),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'details' => ['required', 'string', 'max:5000'],
            'amount' => ['nullable', 'regex:'.Money::PATTERN],
        ]);
        $approval = $this->engine->submit('general', $data['title'], $request->user(), null,
            isset($data['amount']) ? Money::toMinor($data['amount']) : null, $data['details']);

        return redirect()->route('approvals.show', $approval)->with('status', 'Request submitted.');
    }

    public function decide(Request $request, ApprovalRequest $approval)
    {
        $data = $request->validate(['decision' => ['required', 'string'], 'comment' => ['nullable', 'string', 'max:2000']]);
        $this->engine->decide($approval, $request->user(), $data['decision'], $data['comment'] ?? null);

        return redirect()->route('approvals.show', $approval)->with('status', 'Decision recorded.');
    }

    public function resubmit(Request $request, ApprovalRequest $approval)
    {
        $isOwner = $approval->requester_id === $request->user()->id;
        $fixing = $approval->status === 'config_issue' && $this->access->can($request->user(), 'approvals.manage');
        abort_unless($isOwner || $fixing, 403);
        abort_unless(in_array($approval->status, ['changes_requested', 'config_issue'], true), 422, 'This request cannot be resubmitted.');
        $this->engine->resubmit($approval);

        return back()->with('status', 'Resubmitted.');
    }

    public function cancel(Request $request, ApprovalRequest $approval)
    {
        abort_unless($approval->requester_id === $request->user()->id, 403);
        $this->engine->cancel($approval);

        return back()->with('status', 'Request cancelled.');
    }

    public function delegate(Request $request)
    {
        $data = $request->validate([
            'to_user_id' => ['required', Rule::exists('users', 'id')->where('type', 'staff')->where('status', 'active'), Rule::notIn([$request->user()->id])],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on', 'after_or_equal:today'],
        ]);
        Audit::log('delegation.created', Delegation::create($data + ['from_user_id' => $request->user()->id]), $data);

        return back()->with('status', 'Delegation saved.');
    }

    public function revokeDelegation(Request $request, Delegation $delegation)
    {
        abort_unless($delegation->from_user_id === $request->user()->id, 403);
        Audit::log('delegation.revoked', $delegation);
        $delegation->delete();

        return back()->with('status', 'Delegation removed.');
    }

    public function workflows()
    {
        return view('approvals.workflows', [
            'workflows' => ApprovalWorkflow::with('steps.role', 'steps.user', 'department', 'fallbackRole')->orderBy('request_type')->get(),
            'roles' => Role::orderBy('name')->pluck('name', 'id'),
            'people' => User::staff()->where('status', 'active')->orderBy('name')->pluck('name', 'id'),
            'departments' => Department::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function saveWorkflow(Request $request, ?ApprovalWorkflow $workflow = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'request_type' => ['required', Rule::in(ApprovalWorkflow::TYPES)],
            'department_id' => ['nullable', 'exists:departments,id'],
            'min_amount' => ['nullable', 'regex:'.Money::PATTERN],
            'max_amount' => ['nullable', 'regex:'.Money::PATTERN],
            'fallback_role_id' => ['nullable', 'exists:roles,id'],
        ]);

        foreach (['min', 'max'] as $bound) {
            $data["{$bound}_amount_minor"] = isset($data["{$bound}_amount"]) ? Money::toMinor($data["{$bound}_amount"]) : null;
            unset($data["{$bound}_amount"]);
        }

        $data['active'] = $request->boolean('active');
        $workflow ??= new ApprovalWorkflow;
        $workflow->fill($data)->save();
        Audit::log('workflow.saved', $workflow, $data);

        return back()->with('status', 'Workflow saved. It applies to new and resubmitted requests.');
    }

    public function addStep(Request $request, ApprovalWorkflow $workflow)
    {
        $data = $request->validate([
            'position' => ['required', 'integer', 'between:1,20'],
            'name' => ['required', 'string', 'max:120'],
            'approver_type' => ['required', Rule::in(ApprovalStep::APPROVER_TYPES)],
            'role_id' => ['required_if:approver_type,role', 'nullable', 'exists:roles,id'],
            'user_id' => ['required_if:approver_type,user', 'nullable', Rule::exists('users', 'id')->where('type', 'staff')],
            'escalate_after_hours' => ['nullable', 'integer', 'between:1,720'],
        ]);
        $workflow->steps()->create($data);
        Audit::log('workflow.step_added', $workflow, $data);

        return back()->with('status', 'Step added.');
    }

    public function removeStep(ApprovalWorkflow $workflow, ApprovalStep $step)
    {
        abort_unless($step->approval_workflow_id === $workflow->id, 404);
        Audit::log('workflow.step_removed', $workflow, ['name' => $step->name]);
        $step->delete();

        return back()->with('status', 'Step removed.');
    }
}
