<?php

namespace Tests\Feature;

use App\Console\Reminders;
use App\Models\ApprovalRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\ExpenseClaim;
use App\Models\Invitation;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Support\Money;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        // A Monday, so working day counts are predictable.
        $this->travelTo('2026-03-02 09:00:00');
    }

    private function person(array $roles = [], ?Department $department = null, ?User $manager = null, string $status = 'active'): User
    {
        $user = User::factory()->create(['status' => $status]);
        $user->roles()->sync(Role::whereIn('slug', ['employee', ...$roles])->pluck('id'));
        Employee::create([
            'user_id' => $user->id, 'employee_no' => 'E'.$user->id, 'department_id' => $department?->id,
            'manager_user_id' => $manager?->id, 'employment_status' => 'active',
        ]);

        return $user;
    }

    private function project(User $manager, array $members = []): Project
    {
        $project = Project::create(['code' => 'P'.uniqid(), 'name' => 'Project '.uniqid(), 'manager_user_id' => $manager->id]);
        $project->members()->sync(collect($members)->push($manager)->pluck('id'));

        return $project;
    }

    private function task(Project $project, User $assignee, ?User $reviewer = null, array $extra = []): Task
    {
        return Task::create($extra + [
            'project_id' => $project->id, 'title' => 'Build it', 'assignee_id' => $assignee->id,
            'creator_id' => $project->manager_user_id, 'reviewer_id' => $reviewer?->id, 'status' => 'planned',
        ]);
    }

    private function move(User $actor, Task $task, string $status, ?string $reason = null)
    {
        return $this->actingAs($actor)->from('/tasks')->post(route('tasks.status', $task), compact('status', 'reason'));
    }

    // ── Sign in, invitations, sessions ────────────────────────────────

    public function test_guests_are_sent_to_login_and_suspended_accounts_cannot_sign_in(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');

        $user = $this->person(status: 'suspended');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_an_invitation_works_once_and_expires(): void
    {
        $user = $this->person(status: 'invited');
        $token = basename(Invitation::issue($user));
        $form = ['password' => 'a-strong-pass-9', 'password_confirmation' => 'a-strong-pass-9'];

        $this->post("/invitation/{$token}", $form)->assertRedirect('/dashboard');
        $this->assertSame('active', $user->fresh()->status);

        auth()->logout();
        $this->get("/invitation/{$token}")->assertStatus(410);

        $late = $this->person(status: 'invited');
        $lateToken = basename(Invitation::issue($late));
        $this->travel(4)->days();
        $this->post("/invitation/{$lateToken}", $form)->assertStatus(410);
    }

    public function test_suspending_an_account_ends_its_sessions_and_access(): void
    {
        $admin = $this->person(['system-administrator']);
        $user = $this->person();
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($admin)->put(route('users.status', $user), ['status' => 'suspended'])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->actingAs($user->fresh())->get('/dashboard')->assertRedirect('/login');
    }

    public function test_a_new_system_can_be_set_up_from_the_first_administrator(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Full name', 'First Admin')
            ->expectsQuestion('Email', 'first@example.com')
            ->expectsQuestion('Password (at least 12 characters, letters and numbers)', 'first-admin-pass-1')
            ->assertSuccessful();

        $admin = User::where('email', 'first@example.com')->firstOrFail();
        $this->actingAs($admin)->post(route('users.store'), ['name' => 'Second Person', 'email' => 'second@example.com'])
            ->assertSessionHas('invite_link');

        $second = User::where('email', 'second@example.com')->firstOrFail();
        $this->assertSame('invited', $second->status);
        $this->assertSame(['employee'], $second->roles()->pluck('slug')->all());

        $this->actingAs($admin)->put(route('users.roles', $second), ['roles' => [Role::where('slug', 'hr-manager')->value('id')]])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->person())->post(route('users.store'), ['name' => 'X', 'email' => 'x@example.com'])->assertForbidden();
    }

    // ── Authorisation ─────────────────────────────────────────────────

    public function test_changing_the_url_does_not_reveal_another_persons_records(): void
    {
        $manager = $this->person(['project-manager']);
        $member = $this->person();
        $outsider = $this->person();
        $task = $this->task($this->project($manager, [$member]), $member);

        $this->actingAs($member)->get(route('tasks.show', $task))->assertOk();
        $this->actingAs($outsider)->get(route('tasks.show', $task))->assertForbidden();
        $this->actingAs($outsider)->get(route('projects.show', $task->project_id))->assertForbidden();
        $this->actingAs($outsider)->get(route('employees.show', $member->employee))->assertForbidden();
        $this->actingAs($outsider)->post(route('tasks.comments', $task), ['body' => 'hi'])->assertForbidden();
        $this->actingAs($outsider)->get('/tasks')->assertOk()->assertDontSee($task->title);
        $this->actingAs($outsider)->get('/search?q=Build')->assertOk()->assertDontSee(route('tasks.show', $task));
    }

    public function test_a_department_head_sees_only_their_own_department(): void
    {
        $mine = Department::create(['name' => 'Engineering', 'code' => 'ENG']);
        $other = Department::create(['name' => 'Sales', 'code' => 'SAL']);
        $head = $this->person(['department-head'], $mine);
        $colleague = $this->person(department: $mine);
        $stranger = $this->person(department: $other);

        $this->actingAs($head)->get(route('employees.show', $colleague->employee))->assertOk();
        $this->actingAs($head)->get(route('employees.show', $stranger->employee))->assertForbidden();
    }

    public function test_multiple_roles_add_up_and_revocation_applies_at_once(): void
    {
        $user = $this->person(['project-manager', 'finance-manager']);

        $this->actingAs($user)->get('/projects/create')->assertOk();
        $this->actingAs($user)->get('/expenses/export')->assertOk();

        $user->roles()->detach(Role::where('slug', 'finance-manager')->value('id'));
        $this->actingAs($user)->get('/expenses/export')->assertForbidden();
        $this->actingAs($user)->get('/projects/create')->assertOk();
    }

    public function test_nothing_is_allowed_without_a_role(): void
    {
        $user = User::factory()->create(['status' => 'active']);

        foreach (['/projects', '/tasks', '/employees', '/leave', '/expenses', '/admin/users', '/admin/audit', '/workflows'] as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }
    }

    public function test_the_system_administrator_has_no_business_data_and_cannot_grant_it_to_themselves(): void
    {
        $admin = $this->person(['system-administrator']);
        $claimant = $this->person();
        $claim = ExpenseClaim::create(['user_id' => $claimant->id, 'title' => 'Taxi', 'amount_minor' => 100, 'currency' => 'TZS', 'spent_on' => today(), 'status' => 'pending']);

        $this->actingAs($admin)->get(route('expenses.show', $claim))->assertForbidden();
        $this->actingAs($admin)->put(route('users.roles', $admin), ['roles' => [Role::where('slug', 'finance-manager')->value('id')]])->assertForbidden();
        $this->actingAs($admin)->put(route('roles.update', Role::where('slug', 'employee')->first()), ['grants' => []])->assertForbidden();
    }

    public function test_the_last_administrator_cannot_be_removed(): void
    {
        $admin = $this->person(['system-administrator']);
        $other = $this->person();
        $other->roles()->attach(Role::create(['name' => 'Helper', 'slug' => 'helper'])->id);
        Role::where('slug', 'helper')->first()->permissions()->create(['permission' => 'users.manage', 'scope' => 'company']);

        $this->actingAs($other)->put(route('users.status', $admin), ['status' => 'suspended'])->assertSessionHasErrors('status');
        $this->assertSame('active', $admin->fresh()->status);
    }

    // ── Tasks ─────────────────────────────────────────────────────────

    public function test_a_task_with_a_reviewer_needs_that_reviewers_approval(): void
    {
        $manager = $this->person(['project-manager']);
        $dev = $this->person();
        $reviewer = $this->person();
        $task = $this->task($this->project($manager, [$dev, $reviewer]), $dev, $reviewer);

        $this->move($dev, $task, 'in_progress')->assertSessionHasNoErrors();
        $this->move($dev, $task, 'done')->assertSessionHasErrors('status');
        $this->move($dev, $task, 'in_review')->assertSessionHasNoErrors();
        $this->move($dev, $task, 'done')->assertSessionHasErrors('status');
        $this->move($manager, $task, 'done')->assertSessionHasErrors('status');
        $this->move($reviewer, $task, 'changes_requested')->assertSessionHasErrors('reason');
        $this->move($reviewer, $task, 'changes_requested', 'Add tests')->assertSessionHasNoErrors();
        $this->move($dev, $task, 'in_progress');
        $this->move($dev, $task, 'in_review');
        $this->move($reviewer, $task, 'done')->assertSessionHasNoErrors();

        $this->assertSame('done', $task->fresh()->status);
    }

    public function test_an_assignee_cannot_remove_the_reviewer_to_skip_review(): void
    {
        $manager = $this->person(['project-manager']);
        $lead = $this->person(['technical-lead']);
        $reviewer = $this->person();
        $task = $this->task($this->project($manager, [$lead, $reviewer]), $lead, $reviewer);

        $this->actingAs($lead)->put(route('tasks.update', $task), [
            'title' => $task->title, 'assignee_id' => $lead->id, 'reviewer_id' => null, 'priority' => 'medium',
        ])->assertSessionHasErrors('reviewer_id');
    }

    public function test_blocking_needs_a_reason_and_dependencies_hold_work_back(): void
    {
        $manager = $this->person(['project-manager']);
        $dev = $this->person();
        $project = $this->project($manager, [$dev]);
        $first = $this->task($project, $dev);
        $second = $this->task($project, $dev);
        $second->dependencies()->attach($first->id);

        $this->move($dev, $second, 'in_progress')->assertSessionHasErrors('status');
        $this->move($dev, $second, 'blocked')->assertSessionHasErrors('reason');
        $this->move($dev, $second, 'blocked', 'Waiting')->assertSessionHasNoErrors();
        // It can only go back to where it was blocked from.
        $this->move($dev, $second, 'done')->assertSessionHasErrors('status');
        $this->move($dev, $second, 'planned')->assertSessionHasNoErrors();
    }

    public function test_task_files_are_private_and_dangerous_types_are_refused(): void
    {
        Storage::fake('local');
        $manager = $this->person(['project-manager']);
        $dev = $this->person();
        $task = $this->task($this->project($manager, [$dev]), $dev);

        $this->actingAs($dev)->post(route('tasks.files', $task), ['file' => UploadedFile::fake()->create('run.php', 1, 'text/x-php')])->assertSessionHasErrors('file');
        $this->actingAs($dev)->post(route('tasks.files', $task), ['file' => UploadedFile::fake()->create('spec.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();

        $file = $task->attachments()->firstOrFail();
        $this->actingAs($dev)->get(route('tasks.files.download', [$task, $file]))->assertOk();
        $this->actingAs($this->person())->get(route('tasks.files.download', [$task, $file]))->assertForbidden();
    }

    // ── Approvals and expenses ────────────────────────────────────────

    private function expenseCast(): array
    {
        $manager = $this->person();

        return [
            'manager' => $manager,
            'finance' => $this->person(['finance-manager']),
            'md' => $this->person(['managing-director']),
            'staff' => $this->person(manager: $manager),
        ];
    }

    private function submitExpense(User $staff, string $amount = '1500.50'): ExpenseClaim
    {
        $this->actingAs($staff)->post(route('expenses.store'), ['title' => 'Travel', 'amount' => $amount, 'spent_on' => '2026-03-01'])->assertSessionHasNoErrors();

        return ExpenseClaim::latest('id')->firstOrFail();
    }

    private function decide(User $actor, ExpenseClaim $claim, string $decision = 'approved', ?string $comment = null)
    {
        return $this->actingAs($actor)->post(route('approvals.decide', $claim->approval()->first()), compact('decision', 'comment'));
    }

    public function test_expense_steps_run_in_order_and_approved_is_not_paid(): void
    {
        ['manager' => $manager, 'finance' => $finance, 'md' => $md, 'staff' => $staff] = $this->expenseCast();
        $claim = $this->submitExpense($staff);
        $this->assertSame(150050, $claim->amount_minor);

        $this->decide($staff, $claim)->assertForbidden();
        $this->decide($finance, $claim)->assertForbidden();
        $this->decide($manager, $claim)->assertRedirect();
        $this->decide($finance, $claim)->assertRedirect();
        $this->actingAs($finance)->post(route('expenses.pay', $claim), ['payment_reference' => 'TX1'])->assertSessionHasErrors('payment_reference');
        $this->decide($md, $claim)->assertRedirect();

        $this->assertSame('approved', $claim->fresh()->status);
        $this->assertNull($claim->fresh()->paid_at);

        $this->actingAs($finance)->post(route('expenses.pay', $claim), ['payment_reference' => 'TX1'])->assertSessionHasNoErrors();
        $this->assertSame('paid', $claim->fresh()->status);
        $this->actingAs($finance)->post(route('expenses.pay', $claim), ['payment_reference' => 'TX2'])->assertSessionHasErrors();
    }

    public function test_changing_the_amount_after_approval_restarts_approval(): void
    {
        ['manager' => $manager, 'finance' => $finance, 'md' => $md, 'staff' => $staff] = $this->expenseCast();
        $claim = $this->submitExpense($staff);
        $this->decide($manager, $claim);
        $this->decide($finance, $claim);
        $this->decide($md, $claim);

        $this->actingAs($staff)->put(route('expenses.update', $claim), ['title' => 'Travel', 'amount' => '9000', 'spent_on' => '2026-03-01'])->assertSessionHasNoErrors();

        $this->assertSame('pending', $claim->fresh()->status);
        $this->assertSame(2, $claim->approval()->first()->revision);
        $this->decide($finance, $claim)->assertForbidden();
        $this->decide($manager, $claim)->assertRedirect();
        // History of the first revision is kept.
        $this->assertSame(3, $claim->approval()->first()->assignments()->where('revision', 1)->where('status', 'approved')->count());
    }

    public function test_with_no_eligible_approver_a_request_is_flagged_not_approved(): void
    {
        $loner = $this->person();
        $approval = app(ApprovalEngine::class)->submit('general', 'Need a laptop', $loner);

        $this->assertSame('config_issue', $approval->status);

        // The fallback role takes over once somebody holds it.
        $md = $this->person(['managing-director']);
        app(ApprovalEngine::class)->resubmit($approval);
        $this->assertSame('pending', $approval->fresh()->status);
        $this->assertNotNull(app(ApprovalEngine::class)->pendingFor($approval->fresh(), $md));
    }

    public function test_the_only_holder_of_a_role_cannot_approve_their_own_request(): void
    {
        $md = $this->person(['managing-director']);
        $approval = app(ApprovalEngine::class)->submit('general', 'My own request', $md);

        $this->assertSame('config_issue', $approval->status);
        $this->assertNull(app(ApprovalEngine::class)->pendingFor($approval, $md));
    }

    #[DataProvider('delegationDates')]
    public function test_delegation_only_works_between_its_dates(int $startsIn, int $endsIn, bool $allowed): void
    {
        $manager = $this->person();
        $deputy = $this->person();
        $staff = $this->person(manager: $manager);
        DB::table('delegations')->insert(['from_user_id' => $manager->id, 'to_user_id' => $deputy->id,
            'starts_on' => today()->addDays($startsIn)->toDateString(), 'ends_on' => today()->addDays($endsIn)->toDateString()]);

        $approval = app(ApprovalEngine::class)->submit('general', 'Help', $staff);

        $this->assertSame($allowed, app(ApprovalEngine::class)->pendingFor($approval, $deputy) !== null);
    }

    public static function delegationDates(): array
    {
        return ['current' => [-1, 1, true], 'not started' => [1, 3, false], 'over' => [-5, -1, false]];
    }

    // ── Leave ─────────────────────────────────────────────────────────

    public function test_leave_is_checked_against_balance_and_deducted_only_when_approved(): void
    {
        $manager = $this->person();
        $staff = $this->person(manager: $manager);
        $type = LeaveType::where('name', 'Annual leave')->first();
        $type->update(['days_per_year' => 5]);
        $ask = fn (string $from, string $to) => $this->actingAs($staff)->post(route('leave.store'), ['leave_type_id' => $type->id, 'start_on' => $from, 'end_on' => $to]);

        $ask('2026-03-09', '2026-03-17')->assertSessionHasErrors('leave_type_id'); // 7 working days
        $ask('2026-03-09', '2026-03-11')->assertSessionHasNoErrors();             // 3 days
        $ask('2026-03-11', '2026-03-12')->assertSessionHasErrors('start_on');     // overlaps
        $ask('2026-03-16', '2026-03-18')->assertSessionHasErrors('leave_type_id'); // 3 more than the 2 left

        $balance = LeaveBalance::where('user_id', $staff->id)->first();
        $this->assertEquals(0, $balance->used_days);

        $this->actingAs($manager)->post(route('approvals.decide', ApprovalRequest::firstOrFail()), ['decision' => 'approved'])->assertSessionHasNoErrors();

        $this->assertEquals(3, $balance->fresh()->used_days);
        $this->assertSame('approved', LeaveRequest::firstOrFail()->status);
    }

    public function test_nobody_sets_their_own_leave_entitlement(): void
    {
        $hr = $this->person(['hr-manager']);

        $this->actingAs($hr)->post(route('leave.entitlements'), ['user_id' => $hr->id, 'leave_type_id' => LeaveType::first()->id, 'year' => 2026, 'entitled_days' => 90])
            ->assertSessionHasErrors('user_id');
    }

    // ── Offboarding and background jobs ───────────────────────────────

    public function test_offboarding_waits_for_its_date_then_transfers_work_and_keeps_history(): void
    {
        $hr = $this->person(['hr-manager']);
        $manager = $this->person(['project-manager']);
        $leaver = $this->person();
        $successor = $this->person();
        $project = $this->project($manager, [$leaver, $successor]);
        $open = $this->task($project, $leaver);
        $finished = $this->task($project, $leaver, extra: ['status' => 'done']);
        DB::table('sessions')->insert(['id' => 'xyz', 'user_id' => $leaver->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($hr)->post(route('employees.offboard', $leaver->employee), ['effective_on' => '2026-03-06', 'successor_user_id' => $successor->id])->assertSessionHasNoErrors();
        $this->artisan('app:offboard');
        $this->assertSame('active', $leaver->fresh()->status);

        $this->travelTo('2026-03-06 08:00:00');
        $this->artisan('app:offboard');
        $this->artisan('app:offboard');

        $this->assertSame('suspended', $leaver->fresh()->status);
        $this->assertSame($successor->id, $open->fresh()->assignee_id);
        $this->assertSame($leaver->id, $finished->fresh()->assignee_id);
        $this->assertDatabaseMissing('sessions', ['user_id' => $leaver->id]);
        $this->assertDatabaseHas('offboardings', ['tasks_transferred' => 1]);
    }

    public function test_rerunning_reminders_does_not_send_duplicates(): void
    {
        $manager = $this->person(['project-manager']);
        $dev = $this->person();
        $this->task($this->project($manager, [$dev]), $dev, extra: ['due_on' => '2026-03-01']);

        $this->assertSame(1, app(Reminders::class)->run());
        $this->assertSame(0, app(Reminders::class)->run());
        $this->assertSame(1, $dev->notifications()->count());
    }

    // ── Every page renders ────────────────────────────────────────────

    public function test_main_pages_render_for_people_with_access(): void
    {
        $user = $this->person(['system-administrator', 'hr-manager', 'finance-manager', 'project-manager', 'managing-director']);
        $dept = Department::create(['name' => 'Ops', 'code' => 'OPS']);
        $project = $this->project($user);
        $task = $this->task($project, $user);
        $other = $this->person(manager: $user, department: $dept);
        $claim = $this->submitExpense($other);

        $urls = ['/dashboard', '/search?q=Build', '/notifications', '/profile', '/employees', '/employees/create',
            "/employees/{$other->employee->id}", "/employees/{$other->employee->id}/edit", '/departments', '/projects', '/projects/create',
            "/projects/{$project->id}", "/projects/{$project->id}/edit", "/projects/{$project->id}/tasks/create", '/tasks',
            "/tasks/{$task->id}", "/tasks/{$task->id}/edit", '/approvals', "/approvals/{$claim->approval->id}", '/workflows', '/leave',
            '/expenses', "/expenses/{$claim->id}", '/admin/users', "/admin/users/{$other->id}", '/admin/roles',
            '/admin/roles/'.Role::where('slug', 'developer')->value('id'), '/admin/settings', '/admin/audit'];

        foreach ($urls as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }

        auth()->logout();
        foreach (['/login', '/forgot-password', '/reset-password/abc'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_money_is_parsed_without_floating_point(): void
    {
        $this->assertSame(10, Money::toMinor('0.1'));
        $this->assertSame(100000001, Money::toMinor('1000000.01'));
        $this->assertSame('TZS 1,000,000.01', Money::format(100000001, 'TZS'));
    }
}
