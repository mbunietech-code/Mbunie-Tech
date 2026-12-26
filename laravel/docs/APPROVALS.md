# Approval configuration

**Administration → Approval workflows** (needs `approvals.manage`).

## Which workflow is used

Active workflows of the request type, matching the requester's department (or
"All") and the amount range. A department rule beats a company rule; then the
higher minimum amount wins.

Types in use: `general`, `expense`, `leave`, `leave_hr` (used by leave types
marked "HR must confirm").

## Steps

- Order number 1, 2, 3 run in sequence. Steps sharing a number run in parallel,
  and all of them must approve.
- Approver: reporting manager, requester's department head, a role (any one
  holder decides) or a named person.
- **Fallback role**: used when a step has no eligible approver. If that is also
  empty, the request stops as **Setup problem**. It is never auto-approved.
  Fix the cause and press "Retry routing".
- **Escalate after (hours)**: sends one reminder to the approvers and the
  requester's manager. It does not reassign or decide.
- Delegation (set by each approver on the Approvals page) works only between its
  dates.

Edits apply to new and resubmitted requests; open ones keep their steps.

## Outcomes

Approve, reject or request changes (the last two need a comment). Editing an
expense claim before payment, including after approval, starts a new revision and
all steps repeat. Earlier decisions stay in the history.

## Defaults

| Workflow | Steps | Fallback |
|---|---|---|
| General request | Line manager | Managing Director |
| Leave | Line manager | Managing Director |
| Leave with HR confirmation | Line manager → HR Manager | Managing Director |
| Expense claim | Line manager → Finance Manager → Managing Director | Managing Director |

"Approved" and "Paid" are separate: after approval, someone with `expenses.pay`
(not the claimant) records the payment reference. No money is sent.

No amount limits are preset. Add them to match company policy.
The same person may decide more than one step if they qualify for each; add named
approvers if your policy forbids that.
