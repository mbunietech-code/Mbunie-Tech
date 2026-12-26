<?php

namespace Database\Seeders;

use App\Models\ApprovalWorkflow;
use App\Models\LeaveType;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Starting configuration, safe for production. Everything here can be changed
 * in the UI afterwards, so an existing role or workflow is never overwritten.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->roles() as $name => $grants) {
            $role = Role::firstOrCreate(['slug' => str($name)->slug()->value()], ['name' => $name]);

            if ($role->wasRecentlyCreated) {
                foreach ($grants as $permission => $scopes) {
                    foreach ((array) $scopes as $scope) {
                        $role->permissions()->create(['permission' => $permission, 'scope' => $scope]);
                    }
                }
            }
        }

        $this->workflows();
    }

    private function roles(): array
    {
        // What every member of staff needs for their own work.
        $self = [
            'employees.view' => 'own', 'departments.view' => 'own',
            'projects.view' => 'project', 'tasks.view' => ['own', 'project'], 'tasks.create' => 'project',
            'tasks.update' => 'own', 'tasks.approve' => 'own',
            'leave.view' => 'own', 'leave.create' => 'own',
            'expenses.view' => 'own', 'expenses.create' => 'own',
            'approvals.view' => 'own', 'approvals.create' => 'own',
        ];

        $lead = [
            'employees.view' => ['own', 'team', 'department'], 'departments.view' => 'department',
            'projects.view' => ['project', 'department'], 'tasks.view' => ['own', 'project', 'department', 'team'],
            'tasks.assign' => ['project', 'department'], 'tasks.manage' => ['project', 'department'],
            'leave.view' => ['own', 'team', 'department'], 'approvals.view' => ['own', 'team'],
        ];

        $pm = [
            'projects.view' => ['project', 'own'], 'projects.create' => 'company', 'projects.update' => 'own',
            'projects.archive' => 'own', 'projects.export' => 'own', 'tasks.assign' => 'project',
            'tasks.manage' => 'project', 'tasks.export' => 'project', 'employees.view' => ['own', 'project'],
        ];

        $oversight = [
            'employees.view' => 'company', 'departments.view' => 'company', 'projects.view' => 'company',
            'projects.export' => 'company', 'tasks.view' => 'company', 'leave.view' => 'company',
            'approvals.view' => 'company',
        ];

        $hr = [
            'employees.view' => 'company', 'employees.create' => 'company', 'employees.update' => 'company',
            'departments.view' => 'company', 'leave.view' => 'company',
        ];

        // Publishing the public website and reading its enquiries.
        $website = ['website.manage' => 'company', 'messages.view' => 'company', 'messages.manage' => 'company'];

        // Client companies and the people invited to their portal.
        $clients = ['clients.view' => 'company', 'clients.manage' => 'company'];

        return [
            'Employee' => $self,
            'CEO' => $oversight + ['expenses.view' => 'company', 'clients.view' => 'company'],
            'Managing Director' => $oversight + $website + $clients + ['projects.portal' => 'company'] + ['expenses.view' => 'company', 'projects.update' => 'company'],
            'Department Head' => $lead,
            'HR Officer' => $hr,
            'HR Manager' => $hr + ['employees.manage' => 'company', 'departments.manage' => 'company', 'leave.manage' => 'company'],
            'Finance Manager' => ['expenses.view' => 'company', 'expenses.pay' => 'company', 'expenses.export' => 'company'],
            'Project Manager' => $pm + ['projects.portal' => 'own', 'clients.view' => 'company'],
            'Technical Lead' => $lead,
            'Developer' => [], 'Designer' => [], 'QA Tester' => [], 'DevOps Administrator' => [],
            'Sales' => ['messages.view' => 'company', 'messages.manage' => 'company'] + $clients, 'Marketing' => $website,
            'Customer Support' => [], 'Procurement' => [],
            // Runs the system; deliberately has no HR, finance or project data.
            'System Administrator' => [
                'users.view' => 'company', 'users.manage' => 'company', 'roles.view' => 'company',
                'roles.manage' => 'company', 'settings.manage' => 'company', 'audit.view' => 'company',
                'approvals.manage' => 'company',
            ] + $website + $clients,
        ];
    }

    private function workflows(): void
    {
        $role = fn (string $slug) => Role::where('slug', $slug)->value('id');
        $fallback = $role('managing-director');

        $definitions = [
            ['General request', 'general', [[1, 'Line manager', 'manager', null]]],
            ['Leave', 'leave', [[1, 'Line manager', 'manager', null]]],
            ['Leave with HR confirmation', 'leave_hr', [[1, 'Line manager', 'manager', null], [2, 'HR confirmation', 'role', 'hr-manager']]],
            ['Expense claim', 'expense', [
                [1, 'Line manager', 'manager', null],
                [2, 'Finance review', 'role', 'finance-manager'],
                [3, 'Payment authorisation', 'role', 'managing-director'],
            ]],
        ];

        foreach ($definitions as [$name, $type, $steps]) {
            if (ApprovalWorkflow::where('request_type', $type)->exists()) {
                continue;
            }

            $workflow = ApprovalWorkflow::create(['name' => $name, 'request_type' => $type, 'fallback_role_id' => $fallback]);

            foreach ($steps as [$position, $stepName, $approver, $slug]) {
                $workflow->steps()->create([
                    'position' => $position, 'name' => $stepName, 'approver_type' => $approver,
                    'role_id' => $slug ? $role($slug) : null, 'escalate_after_hours' => 48,
                ]);
            }
        }

        // Entitlements are company policy: they start at zero until HR sets them.
        foreach (['Annual leave' => false, 'Sick leave' => true, 'Unpaid leave' => false] as $name => $negative) {
            LeaveType::firstOrCreate(['name' => $name], ['days_per_year' => 0, 'allow_negative' => $negative || $name === 'Unpaid leave']);
        }
    }
}
