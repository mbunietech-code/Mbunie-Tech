<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\Position;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Services\LeaveService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * EXAMPLE DATA FOR DEVELOPMENT ONLY. Every name is invented. It refuses to run
 * outside a local environment and is never called by DatabaseSeeder.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Demo data is only for local development.');
        }

        if (User::exists()) {
            throw new RuntimeException('Use an empty database for demo data.');
        }

        $this->call(RoleSeeder::class);

        // Set DEMO_PASSWORD in your local .env, or a random one is printed once.
        $password = config('app.demo_password') ?: Str::password(16, symbols: false);

        $departments = collect(['Management' => 'MGT', 'Engineering' => 'ENG', 'People' => 'HR', 'Finance' => 'FIN'])
            ->map(fn ($code, $name) => Department::create(['name' => "{$name} (Demo)", 'code' => $code]));

        $cast = [
            // key => [name, department, job title, roles, manager key]
            'admin' => ['Demo Admin', 'Management', 'Systems Administrator', ['system-administrator'], 'md'],
            'md' => ['Demo Director', 'Management', 'Managing Director', ['managing-director'], null],
            'hr' => ['Demo HR', 'People', 'HR Manager', ['hr-manager'], 'md'],
            'finance' => ['Demo Finance', 'Finance', 'Finance Manager', ['finance-manager'], 'md'],
            'lead' => ['Demo Lead', 'Engineering', 'Technical Lead', ['department-head', 'project-manager'], 'md'],
            'dev' => ['Demo Developer', 'Engineering', 'Software Engineer', ['developer'], 'lead'],
            'qa' => ['Demo Tester', 'Engineering', 'QA Tester', ['qa-tester'], 'lead'],
        ];

        $users = [];
        foreach ($cast as $key => [$name, $department, $title, $roles]) {
            $users[$key] = User::create(['name' => $name, 'email' => "{$key}@demo.test", 'password' => $password, 'status' => 'active']);
            $users[$key]->roles()->sync(Role::whereIn('slug', ['employee', ...$roles])->pluck('id'));
        }

        $number = 1;
        foreach ($cast as $key => [$name, $department, $title, $roles, $manager]) {
            Employee::create([
                'user_id' => $users[$key]->id, 'employee_no' => 'DEMO-'.$number++, 'department_id' => $departments[$department]->id,
                'position_id' => Position::firstOrCreate(['department_id' => $departments[$department]->id, 'title' => $title])->id,
                'manager_user_id' => $manager ? $users[$manager]->id : null, 'employment_status' => 'active', 'hired_on' => today()->subYear(),
            ]);
        }
        $departments['Engineering']->update(['head_user_id' => $users['lead']->id]);

        $project = Project::create([
            'code' => 'DEMO-1', 'name' => 'Customer portal (Demo)', 'description' => 'Example project.', 'client_name' => 'Example Client',
            'department_id' => $departments['Engineering']->id, 'manager_user_id' => $users['lead']->id,
            'status' => 'active', 'start_on' => today()->subWeeks(2), 'due_on' => today()->addMonth(),
        ]);
        $project->members()->sync([$users['lead']->id, $users['dev']->id, $users['qa']->id]);

        foreach ([
            ['Design the sign-in screen', 'in_progress', 'high', 3],
            ['Build the invoice list', 'planned', 'medium', 10],
            ['Fix password reset message', 'in_review', 'urgent', -1],
        ] as [$title, $status, $priority, $due]) {
            Task::create([
                'project_id' => $project->id, 'title' => "{$title} (Demo)", 'status' => $status, 'priority' => $priority,
                'assignee_id' => $users['dev']->id, 'reviewer_id' => $users['lead']->id, 'creator_id' => $users['lead']->id,
                'due_on' => today()->addDays($due),
            ]);
        }

        $annual = LeaveType::where('name', 'Annual leave')->firstOrFail();
        $annual->update(['days_per_year' => 20]); // Example figure, not a policy.

        $leave = app(LeaveService::class);
        $monday = today()->addWeeks(2)->startOfWeek();
        if ($monday->year === today()->year) {
            $leave->request($users['dev'], $annual, $monday->toDateString(), $monday->copy()->addDays(2)->toDateString(), 'Example request');
        }

        app(ApprovalEngine::class)->submit('general', 'Second monitor (Demo)', $users['dev'], null, null, 'Example request.');

        if (config('app.demo_password')) {
            $this->call(DemoClientSeeder::class);
        }

        if (! config('app.demo_password')) {
            $this->command?->warn("Demo password for all @demo.test accounts: {$password}");
        }
    }
}
