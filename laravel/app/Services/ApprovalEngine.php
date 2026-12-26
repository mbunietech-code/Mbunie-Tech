<?php

namespace App\Services;

use App\Models\ApprovalAssignment;
use App\Models\ApprovalRequest;
use App\Models\ApprovalWorkflow;
use App\Models\Delegation;
use App\Models\User;
use App\Support\Audit;
use App\Support\Notify;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Routes a request through its configured steps. A request is only ever
 * approved by a person: with no eligible approver it stops in "config_issue".
 */
class ApprovalEngine
{
    public function submit(string $type, string $title, User $requester, ?Model $subject = null, ?int $amountMinor = null, ?string $details = null): ApprovalRequest
    {
        return DB::transaction(function () use ($type, $title, $requester, $subject, $amountMinor, $details) {
            $request = ApprovalRequest::create([
                'request_type' => $type,
                'title' => $title,
                'details' => $details,
                'requester_id' => $requester->id,
                'department_id' => $requester->employee?->department_id,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'amount_minor' => $amountMinor,
                'status' => 'pending',
                'revision' => 1,
            ]);

            Audit::log('approval.submitted', $request, ['type' => $type, 'amount_minor' => $amountMinor]);
            $this->route($request);

            return $request->refresh();
        });
    }

    /** Starts (or restarts) the current revision using the workflow configured now. */
    public function resubmit(ApprovalRequest $request, ?int $amountMinor = null, ?string $title = null): void
    {
        DB::transaction(function () use ($request, $amountMinor, $title) {
            $request = ApprovalRequest::lockForUpdate()->findOrFail($request->id);
            $this->supersede($request);
            $request->update([
                'revision' => $request->revision + 1,
                'amount_minor' => $amountMinor ?? $request->amount_minor,
                'title' => $title ?? $request->title,
                'status' => 'pending',
            ]);
            Audit::log('approval.resubmitted', $request, ['revision' => $request->revision]);
            $this->route($request);
            $this->syncSubject($request);
        });
    }

    public function matchWorkflow(ApprovalRequest $request): ?ApprovalWorkflow
    {
        $amount = $request->amount_minor ?? 0;

        return ApprovalWorkflow::with('steps')
            ->where('active', true)
            ->where('request_type', $request->request_type)
            ->where(fn ($q) => $q->whereNull('department_id')->orWhere('department_id', $request->department_id))
            ->where(fn ($q) => $q->whereNull('min_amount_minor')->orWhere('min_amount_minor', '<=', $amount))
            ->where(fn ($q) => $q->whereNull('max_amount_minor')->orWhere('max_amount_minor', '>=', $amount))
            ->get()
            // Most specific first: a department rule beats a company rule, then the higher threshold.
            ->sortByDesc(fn ($w) => [$w->department_id ? 1 : 0, $w->min_amount_minor ?? 0])
            ->first();
    }

    private function route(ApprovalRequest $request): void
    {
        $workflow = $this->matchWorkflow($request);

        if (! $workflow || $workflow->steps->isEmpty()) {
            $this->flag($request, 'No active approval workflow with steps matches this request.');

            return;
        }

        $issue = null;

        foreach ($workflow->steps as $step) {
            $approverId = match ($step->approver_type) {
                'manager' => $request->requester->employee?->manager_user_id,
                'department_head' => $request->requester->employee?->department?->head_user_id,
                'user' => $step->user_id,
                default => null,
            };
            $roleId = $step->approver_type === 'role' ? $step->role_id : null;

            if ($this->candidates($approverId, $roleId, $request->requester_id)->isEmpty()) {
                $approverId = null;
                $roleId = $workflow->fallback_role_id;

                if ($this->candidates(null, $roleId, $request->requester_id)->isEmpty()) {
                    $issue = "No eligible approver for step \"{$step->name}\".";
                }
            }

            $request->assignments()->create([
                'revision' => $request->revision,
                'position' => $step->position,
                'name' => $step->name,
                'approver_id' => $approverId,
                'role_id' => $roleId,
                'escalate_after_hours' => $step->escalate_after_hours,
                'status' => 'waiting',
            ]);
        }

        $request->update(['approval_workflow_id' => $workflow->id, 'current_position' => null, 'issue' => null]);

        if ($issue) {
            $this->flag($request, $issue);

            return;
        }

        $this->activate($request, $workflow->steps->min('position'));
    }

    private function flag(ApprovalRequest $request, string $issue): void
    {
        $request->update(['status' => 'config_issue', 'issue' => $issue]);
        Audit::log('approval.config_issue', $request, ['issue' => $issue]);
    }

    private function activate(ApprovalRequest $request, int $position): void
    {
        $request->update(['current_position' => $position]);

        $request->assignments()->where('revision', $request->revision)->where('position', $position)
            ->update(['status' => 'pending', 'activated_at' => now()]);

        $this->current($request)->each(fn (ApprovalAssignment $a) => Notify::send(
            $this->eligible($a, $request),
            "Approval needed: {$request->title}",
            route('approvals.show', $request, false),
        ));
    }

    public function current(ApprovalRequest $request): Collection
    {
        return $request->assignments()->where('revision', $request->revision)->where('status', 'pending')->get();
    }

    /** Active users named by a step, never including the requester. */
    private function candidates(?int $approverId, ?int $roleId, int $requesterId): Collection
    {
        if (! $approverId && ! $roleId) {
            return collect();
        }

        return User::staff()->where('status', 'active')->whereKeyNot($requesterId)
            ->when($approverId, fn ($q) => $q->whereKey($approverId))
            ->when(! $approverId, fn ($q) => $q->whereHas('roles', fn ($r) => $r->whereKey($roleId)))
            ->get();
    }

    /** Named approvers plus anyone they have delegated to today. */
    public function eligible(ApprovalAssignment $assignment, ApprovalRequest $request): Collection
    {
        $direct = $this->candidates($assignment->approver_id, $assignment->role_id, $request->requester_id);

        $delegates = User::staff()->where('status', 'active')->whereKeyNot($request->requester_id)
            ->whereIn('id', Delegation::current()->whereIn('from_user_id', $direct->pluck('id'))->pluck('to_user_id'))
            ->get();

        return $direct->concat($delegates)->unique('id')->values();
    }

    public function pendingFor(ApprovalRequest $request, User $user): ?ApprovalAssignment
    {
        if ($request->status !== 'pending' || $request->requester_id === $user->id) {
            return null;
        }

        return $this->current($request)->first(fn ($a) => $this->eligible($a, $request)->contains('id', $user->id));
    }

    public function decide(ApprovalRequest $request, User $user, string $decision, ?string $comment = null): void
    {
        if (! in_array($decision, ['approved', 'rejected', 'changes_requested'], true)) {
            throw ValidationException::withMessages(['decision' => 'Unknown decision.']);
        }

        if ($decision !== 'approved' && blank($comment)) {
            throw ValidationException::withMessages(['comment' => 'Explain why in a comment.']);
        }

        DB::transaction(function () use ($request, $user, $decision, $comment) {
            $request = ApprovalRequest::lockForUpdate()->findOrFail($request->id);
            $assignment = $this->pendingFor($request, $user);
            abort_unless($assignment !== null, 403, 'You cannot decide this request.');

            $direct = $this->candidates($assignment->approver_id, $assignment->role_id, $request->requester_id);

            $assignment->update([
                'status' => $decision,
                'decided_by' => $user->id,
                'on_behalf_of' => $direct->contains('id', $user->id) ? null : Delegation::current()
                    ->where('to_user_id', $user->id)->whereIn('from_user_id', $direct->pluck('id'))->value('from_user_id'),
                'comment' => $comment,
                'decided_at' => now(),
            ]);
            Audit::log('approval.'.$decision, $request, ['step' => $assignment->name, 'comment' => $comment]);

            if ($decision !== 'approved') {
                $this->finish($request, $decision);

                return;
            }

            if ($this->current($request)->isNotEmpty()) {
                return; // Parallel steps are still open.
            }

            $next = $request->assignments()->where('revision', $request->revision)->where('status', 'waiting')->min('position');
            $next === null ? $this->finish($request, 'approved') : $this->activate($request, $next);
        });
    }

    public function cancel(ApprovalRequest $request): void
    {
        DB::transaction(function () use ($request) {
            $request = ApprovalRequest::lockForUpdate()->findOrFail($request->id);
            abort_if(in_array($request->status, ['approved', 'rejected', 'cancelled'], true), 422, 'This request is closed.');
            $this->finish($request, 'cancelled');
            Audit::log('approval.cancelled', $request);
        });
    }

    private function supersede(ApprovalRequest $request): void
    {
        $request->assignments()->where('revision', $request->revision)
            ->whereIn('status', ['waiting', 'pending'])->update(['status' => 'superseded']);
    }

    private function finish(ApprovalRequest $request, string $status): void
    {
        $this->supersede($request);
        $request->update(['status' => $status, 'current_position' => null]);
        $this->syncSubject($request);

        Notify::send([$request->requester], "\"{$request->title}\" was ".str_replace('_', ' ', $status).'.', route('approvals.show', $request, false));
    }

    /** Lets the underlying record (leave, expense) react to the outcome. */
    private function syncSubject(ApprovalRequest $request): void
    {
        $subject = $request->subject()->first();

        if ($subject && method_exists($subject, 'onApproval')) {
            $subject->onApproval($request->status);
        }
    }
}
