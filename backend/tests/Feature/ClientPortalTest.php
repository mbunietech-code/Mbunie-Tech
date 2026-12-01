<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Deliverable;
use App\Models\Employee;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Support\Access;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
    }

    private function staff(array $roles = []): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->sync(Role::whereIn('slug', ['employee', ...$roles])->pluck('id'));
        Employee::create(['user_id' => $user->id, 'employee_no' => 'E'.$user->id, 'employment_status' => 'active']);

        return $user;
    }

    private function clientUser(?Client $client = null, string $status = 'active'): User
    {
        $client ??= Client::create(['name' => 'Client '.uniqid(), 'notes' => 'INTERNAL-NOTE']);
        $user = User::factory()->create(['status' => $status]);
        $user->forceFill(['type' => 'client', 'client_id' => $client->id])->save();

        return $user->fresh();
    }

    private function sharedProject(Client $client, ?User $manager = null, bool $visible = true): Project
    {
        $manager ??= $this->staff(['project-manager']);

        return Project::create([
            'code' => 'C'.uniqid(), 'name' => 'Work '.uniqid(), 'description' => 'SECRET-SCOPE', 'manager_user_id' => $manager->id,
            'client_id' => $client->id, 'portal_visible' => $visible, 'portal_summary' => 'For the client',
        ]);
    }

    // ── One sign-in page ──────────────────────────────────────────────

    public function test_one_login_page_sends_each_person_to_their_own_home(): void
    {
        $staff = $this->staff();
        $client = $this->clientUser();

        $this->post('/login', ['email' => $staff->email, 'password' => 'password'])->assertRedirect('/dashboard');
        auth()->logout();
        $this->post('/login', ['email' => $client->email, 'password' => 'password'])->assertRedirect(route('portal.home'));
        $this->get('/dashboard')->assertRedirect(route('portal.home'));
    }

    public function test_switching_the_portal_off_blocks_sign_in_and_open_sessions(): void
    {
        $client = $this->clientUser();
        $sales = $this->staff(['sales']);
        DB::table('sessions')->insert(['id' => 'c1', 'user_id' => $client->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($sales)->put(route('clients.update', $client->client_id), ['name' => 'Renamed'])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('sessions', ['user_id' => $client->id]);

        $this->actingAs($client->fresh())->get('/portal')->assertRedirect('/login');
        $this->post('/login', ['email' => $client->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_an_invited_client_activates_and_lands_in_the_portal(): void
    {
        $sales = $this->staff(['sales']);
        $client = Client::create(['name' => 'Acme']);

        $link = $this->actingAs($sales)->post(route('clients.invite', $client), ['name' => 'Asha', 'email' => 'asha@client.test'])
            ->assertSessionHas('invite_link')->getSession()->get('invite_link');
        auth()->logout();

        $this->post('/invitation/'.basename($link), ['password' => 'a-strong-pass-9', 'password_confirmation' => 'a-strong-pass-9'])
            ->assertRedirect(route('portal.home'));

        $user = User::where('email', 'asha@client.test')->firstOrFail();
        $this->assertTrue($user->isClient());
        $this->assertSame(0, $user->roles()->count());
    }

    public function test_a_staff_email_cannot_become_a_client_account(): void
    {
        $sales = $this->staff(['sales']);
        $colleague = $this->staff();

        $this->actingAs($sales)->post(route('clients.invite', Client::create(['name' => 'Acme'])), ['name' => 'X', 'email' => $colleague->email])
            ->assertSessionHasErrors('email');
        $this->assertTrue($colleague->fresh()->isStaff());
    }

    // ── Isolation ─────────────────────────────────────────────────────

    /** Every internal route, including ones added later, must refuse a client. */
    public function test_a_client_is_refused_by_every_internal_route(): void
    {
        $client = $this->clientUser();
        $project = $this->sharedProject($client->client);
        $checked = 0;

        foreach (Route::getRoutes() as $route) {
            if (! in_array('staff', $route->gatherMiddleware(), true)) {
                continue;
            }

            // Real ids where one fits, so a refusal is not just "record missing".
            $uri = '/'.preg_replace(['/\{project\}/', '/\{client\}/', '/\{[a-z]+\??\}/i'], [(string) $project->id, (string) $client->client_id, '1'], $route->uri());
            $method = collect($route->methods())->reject(fn ($m) => $m === 'HEAD')->first();
            $response = $this->actingAs($client)->call($method, $uri);

            if ($uri === '/dashboard') {
                $response->assertRedirect(route('portal.home'));
            } else {
                $this->assertContains($response->status(), [403, 404], "{$method} {$uri} answered {$response->status()}");
            }
            $checked++;
        }

        $this->assertGreaterThan(80, $checked);
    }

    /** No page may sit outside both fences without being named here. */
    public function test_every_signed_in_route_is_either_staff_or_client_only(): void
    {
        foreach (Route::getRoutes() as $route) {
            $middleware = $route->gatherMiddleware();

            if (in_array('auth', $middleware, true) && $route->getName() !== 'logout') {
                $this->assertTrue(in_array('staff', $middleware, true) || in_array('client', $middleware, true), $route->uri().' is open to any account');
            }
        }
    }

    public function test_staff_cannot_use_the_client_portal(): void
    {
        $this->actingAs($this->staff(['managing-director']))->get('/portal')->assertForbidden();
    }

    public function test_a_role_attached_to_a_client_grants_nothing(): void
    {
        $client = $this->clientUser();
        $client->roles()->attach(Role::where('slug', 'managing-director')->value('id'));

        $this->assertFalse(app(Access::class)->can($client, 'projects.view'));
        $this->actingAs($client)->get('/projects')->assertForbidden();
    }

    public function test_a_client_sees_only_their_own_shared_projects(): void
    {
        $client = $this->clientUser();
        $mine = $this->sharedProject($client->client);
        $hidden = $this->sharedProject($client->client, visible: false);
        $theirs = $this->sharedProject($this->clientUser()->client);

        $this->actingAs($client)->get('/portal')->assertOk()->assertSee($mine->name)->assertDontSee($hidden->name)->assertDontSee($theirs->name);
        $this->actingAs($client)->get("/portal/projects/{$mine->id}")->assertOk()->assertSee('For the client')
            ->assertDontSee('SECRET-SCOPE')->assertDontSee('INTERNAL-NOTE');

        foreach ([$hidden, $theirs] as $other) {
            $this->actingAs($client)->get("/portal/projects/{$other->id}")->assertNotFound();
            $this->actingAs($client)->post("/portal/projects/{$other->id}/messages", ['body' => 'hi'])->assertNotFound();
            $this->actingAs($client)->post("/portal/projects/{$other->id}/files", ['file' => UploadedFile::fake()->create('a.pdf', 1, 'application/pdf')])->assertNotFound();
        }

        $mine->update(['archived_at' => now()]);
        $this->actingAs($client)->get("/portal/projects/{$mine->id}")->assertNotFound();
    }

    public function test_internal_tasks_drafts_and_private_files_never_reach_the_client(): void
    {
        $client = $this->clientUser();
        $manager = $this->staff(['project-manager']);
        $project = $this->sharedProject($client->client, $manager);
        $other = $this->sharedProject($this->clientUser()->client, $manager);
        $task = Task::create(['project_id' => $project->id, 'title' => 'INTERNAL-TASK', 'creator_id' => $manager->id, 'status' => 'planned']);
        $task->comments()->create(['user_id' => $manager->id, 'body' => 'INTERNAL-COMMENT']);

        $this->actingAs($manager)->post(route('projects.portal.updates', $project), ['title' => 'DRAFT-UPDATE', 'body' => 'x']);
        $this->actingAs($manager)->post(route('projects.portal.deliverables', $project), ['title' => 'DRAFT-ITEM']);
        $this->actingAs($manager)->post(route('projects.portal.files', $project), ['file' => UploadedFile::fake()->create('costing.pdf', 1, 'application/pdf')]);

        $this->actingAs($client)->get("/portal/projects/{$project->id}")->assertOk()
            ->assertDontSee('INTERNAL-TASK')->assertDontSee('INTERNAL-COMMENT')->assertDontSee('DRAFT-UPDATE')
            ->assertDontSee('DRAFT-ITEM')->assertDontSee('costing.pdf');

        $private = $project->portalFiles()->firstOrFail();
        $this->actingAs($client)->get("/portal/projects/{$project->id}/files/{$private->id}")->assertNotFound();
        $this->assertSame(0, $client->notifications()->count());

        $this->actingAs($manager)->post(route('projects.portal.files.toggle', [$project, $private]));
        $this->actingAs($client)->get("/portal/projects/{$project->id}/files/{$private->id}")->assertOk();
        // The same file id under another project does not work.
        $this->actingAs($client)->get("/portal/projects/{$other->id}/files/{$private->id}")->assertNotFound();
        $this->assertSame(1, $client->notifications()->count());
    }

    public function test_a_deliverable_is_reviewed_reworked_and_accepted_once(): void
    {
        $client = $this->clientUser();
        $manager = $this->staff(['project-manager']);
        $project = $this->sharedProject($client->client, $manager);
        $this->actingAs($manager)->post(route('projects.portal.deliverables', $project), ['title' => 'Design']);
        $item = Deliverable::firstOrFail();
        $decide = fn (string $decision, ?string $comment = null) => $this->actingAs($client)
            ->post("/portal/projects/{$project->id}/deliverables/{$item->id}", compact('decision', 'comment'));

        $decide('accepted')->assertNotFound(); // Still a draft.

        $this->actingAs($manager)->post(route('projects.portal.deliverables.submit', [$project, $item]), ['title' => 'Design'])->assertSessionHasNoErrors();
        $decide('changes_requested')->assertSessionHasErrors('comment');
        $decide('changes_requested', 'Bigger logo')->assertSessionHasNoErrors();
        $decide('accepted')->assertSessionHasErrors('decision');

        $this->actingAs($manager)->post(route('projects.portal.deliverables.submit', [$project, $item]), ['title' => 'Design']);
        $decide('accepted')->assertSessionHasNoErrors();

        $this->assertSame('accepted', $item->fresh()->status);
        $this->assertSame([1, 2], $item->decisions()->pluck('revision')->all());
        $this->actingAs($manager)->post(route('projects.portal.deliverables.submit', [$project, $item]), ['title' => 'x'])->assertStatus(422);
        $this->assertGreaterThan(0, $manager->notifications()->count());
    }

    public function test_only_the_project_manager_controls_what_is_shared(): void
    {
        $client = Client::create(['name' => 'Acme']);
        $project = $this->sharedProject($client);

        $this->actingAs($this->staff(['project-manager']))->get(route('projects.portal', $project))->assertForbidden();
        $this->actingAs($this->staff(['system-administrator']))->get(route('projects.portal', $project))->assertForbidden();
        $this->actingAs($project->manager)->get(route('projects.portal', $project))->assertOk();
    }

    public function test_shared_history_cannot_be_handed_to_another_client(): void
    {
        $first = $this->clientUser();
        $project = $this->sharedProject($first->client);
        $second = Client::create(['name' => 'Second']);
        $this->actingAs($first)->post("/portal/projects/{$project->id}/messages", ['body' => 'Confidential to us']);

        $this->actingAs($project->manager)->put(route('projects.portal.settings', $project), ['client_id' => $second->id, 'portal_visible' => '1'])
            ->assertSessionHasErrors('client_id');
        $this->assertSame($first->client_id, $project->fresh()->client_id);
    }

    // ── Clients stay out of the staff side ────────────────────────────

    public function test_clients_never_appear_or_get_chosen_as_staff(): void
    {
        $client = $this->clientUser();
        $client->update(['name' => 'ZZ Outsider']);
        $boss = $this->staff(['project-manager', 'managing-director', 'hr-manager', 'system-administrator']);
        $project = $this->sharedProject($client->client, $boss);

        foreach (['/projects/create', "/projects/{$project->id}", '/employees/create', '/departments', '/approvals', '/workflows', '/leave', '/admin/users'] as $url) {
            $this->actingAs($boss)->get($url)->assertOk()->assertDontSee('ZZ Outsider');
        }

        $this->actingAs($boss)->put(route('projects.members', $project), ['members' => [$client->id]])->assertSessionHasErrors();
        $this->actingAs($boss)->post(route('departments.store'), ['name' => 'D', 'code' => 'D', 'head_user_id' => $client->id])->assertSessionHasErrors('head_user_id');
        $this->actingAs($boss)->post(route('delegations.store'), ['to_user_id' => $client->id, 'starts_on' => today()->toDateString(), 'ends_on' => today()->toDateString()])->assertSessionHasErrors('to_user_id');
        $this->actingAs($boss)->get(route('users.show', $client))->assertNotFound();

        $client->roles()->attach(Role::where('slug', 'managing-director')->value('id'));
        // The fallback role must not make an outsider an approver.
        $approval = app(ApprovalEngine::class)->submit('general', 'Staff request', $this->staff());
        $this->assertNull(app(ApprovalEngine::class)->pendingFor($approval, $client));
    }

    public function test_staff_and_portal_pages_render(): void
    {
        $client = $this->clientUser();
        $md = $this->staff(['managing-director']);
        $project = $this->sharedProject($client->client, $md);

        foreach (['/clients', "/clients/{$client->client_id}", "/projects/{$project->id}", "/projects/{$project->id}/portal"] as $url) {
            $this->actingAs($md)->get($url)->assertOk();
        }

        foreach (['/portal', "/portal/projects/{$project->id}", '/portal/notifications', '/portal/account'] as $url) {
            $this->actingAs($client)->get($url)->assertOk();
        }

        $this->assertFalse(Invitation::query()->exists());
    }
}
