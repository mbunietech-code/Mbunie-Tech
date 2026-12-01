# Roles and permissions

Nothing is allowed unless a role grants it. A grant is **module.action + scope**.
A person may hold several roles; their scopes add up. Changes apply immediately.
Roles are created and edited under **Administration → Roles**.

| Scope | Means |
|---|---|
| own | Your own records (for tasks: assigned, created, reviewing, collaborating or watching) |
| team | Records of people who report directly to you |
| department | Your department and any you head |
| project | Projects you manage or are a member of |
| company | Everything |

A scope that has no meaning for a module grants nothing. Create actions on
`employees`, `leave`, `expenses` and `approvals`, and the actions under `users`,
`roles`, `settings` and `audit`, are checked as "has it or not".
`projects.create` likewise.

The permission list is in `config/access.php`. Enforcement is in
`app/Support/Access.php`: lists and single records use the same query, so
changing an id in the URL does not bypass it.

## Default roles

Every invited employee also receives **Employee**. These are starting values from
`database/seeders/RoleSeeder.php`; re-seeding never overwrites an edited role.

| Role | Grants beyond Employee |
|---|---|
| Employee | Own profile and department; member projects; own and project tasks; create tasks in member projects (assigning only to self); update own tasks; review tasks naming them; own leave, expenses and requests |
| CEO | Company-wide view of people, departments, projects, tasks, leave, approvals and expenses; export projects |
| Managing Director | As CEO, plus update any project; manage the website and its messages |
| Department Head | Team and department view of people, projects, tasks, leave; assign and manage department and project tasks; team approvals |
| Technical Lead | Same as Department Head |
| Project Manager | Create projects; update, archive and export own; view, assign, manage and export project tasks |
| HR Officer | View, create and update all employees; view departments and leave |
| HR Manager | HR Officer, plus offboarding, departments, leave types and entitlements |
| Finance Manager | View, export and record payment of all expense claims |
| System Administrator | Users, roles, settings, audit log, approval workflows, website and its messages. **No** HR, finance or project data |
| Marketing | Manage the website and its messages |
| Sales | Read and follow up website messages |
| Developer, Designer, QA Tester, DevOps Administrator, Customer Support, Procurement | No extra grants yet: their modules are not built. Edit them as needed |

## Clients

| Permission | Default holders (company scope unless noted) |
|---|---|
| clients.view | CEO, Managing Director, Sales, System Administrator, Project Manager |
| clients.manage (companies, contacts, invitations) | Managing Director, Sales, System Administrator |
| projects.portal (what a client sees) | Managing Director; Project Manager for own projects |

Client accounts are not staff: they hold no permissions and have no roles.

## Fixed safety rules (not configurable)

- Client accounts cannot open any internal page.
- Nobody approves their own request.
- Nobody changes their own roles or status, edits a role they hold, sets their own
  leave balance, or records payment of their own expense.
- The last administrator cannot be suspended, stripped of roles or offboarded.
- A task with a reviewer is completed only by that reviewer, who is not the assignee.
- The audit log is append-only in the application.

Note: `roles.manage` is powerful. A holder can still create a new role with any
grant and give it to a colleague. Every such change is audited.
