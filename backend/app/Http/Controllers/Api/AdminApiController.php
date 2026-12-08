<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\ContactMessage;
use App\Models\ContentVersion;
use App\Models\Employee;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\SiteSection;
use App\Models\User;
use App\Services\AccountService;
use App\Services\SiteContent;
use App\Support\Access;
use App\Support\Audit;
use App\Support\Csv;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * JSON endpoints for the Angular dashboard at /admin. Contract: ../docs/ADMIN_API.md.
 * Business rules live in the services; this class only adapts them to JSON.
 */
class AdminApiController extends Controller
{
    private const PERMISSIONS = ['website.manage', 'messages.view', 'messages.manage', 'users.view', 'users.manage', 'roles.manage'];

    public function __construct(private SiteContent $content, private Access $access) {}

    // ---- Session ---------------------------------------------------------

    public function csrf(): Response
    {
        return response()->noContent();
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $fail = fn () => ValidationException::withMessages(['email' => 'These details do not match an active account.']);

        if (! Auth::attempt($data + ['status' => 'active'], $request->boolean('remember'))) {
            Audit::log('auth.failed', null, ['email' => $data['email']]);
            throw $fail();
        }

        $user = $request->user();

        // The dashboard is for staff only; clients use the portal.
        if (! $user->isActive() || ! $user->isStaff()) {
            Auth::logout();
            throw $fail();
        }

        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);
        Audit::log('auth.login', $user);

        return response()->json(['user' => $this->profile($user)]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->profile($request->user())]);
    }

    private function profile(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'permissions' => array_values(array_filter(self::PERMISSIONS, fn ($p) => $this->access->can($user, $p))),
        ];
    }

    public function logout(Request $request): Response
    {
        Audit::log('auth.logout', $request->user());
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    public function password(Request $request): Response
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ], ['current_password.current_password' => 'The current password is wrong.', 'password.min' => 'Use at least 12 characters and repeat it exactly.', 'password.confirmed' => 'Use at least 12 characters and repeat it exactly.']);

        $request->user()->update(['password' => $data['password']]);
        Audit::log('auth.password_changed', $request->user());

        return response()->noContent();
    }

    // ---- Dashboard -------------------------------------------------------

    public function overview(Request $request): JsonResponse
    {
        $user = $request->user();
        $canMessages = $this->access->can($user, 'messages.view');
        $canSite = $this->access->can($user, 'website.manage');
        $site = $canSite ? $this->content->all() : [];

        return response()->json([
            'counts' => [
                'newMessages' => $canMessages ? ContactMessage::where('status', 'new')->count() : 0,
                'services' => count($site['services']['items'] ?? []),
                'projects' => count($site['projects']['items'] ?? []),
                'products' => count($site['products']['items'] ?? []),
            ],
            'recentMessages' => $canMessages ? ContactMessage::latest('id')->where('status', '!=', 'spam')->limit(5)->get()->map(fn ($m) => $this->message($m))->all() : [],
            'recentActivity' => $canSite ? AuditEvent::with('actor')->where('action', 'like', 'website.%')->latest('id')->limit(10)->get()
                ->map(fn ($e) => ['id' => $e->id, 'action' => $e->action, 'user' => $e->actor?->name, 'createdAt' => $e->created_at->toIso8601String()])->all() : [],
        ]);
    }

    // ---- Website content -------------------------------------------------

    public function schema(): JsonResponse
    {
        return response()->json([
            'siteUrl' => '/',
            'groups' => config('site.groups'),
            'sections' => config('site.sections'),
            'icons' => config('site.icons'),
        ]);
    }

    private function section(string $key): void
    {
        abort_unless(config("site.sections.{$key}"), 404, 'Unknown section.');
    }

    private function envelope(string $key): array
    {
        $stored = SiteSection::with('editor')->find($key);

        return [
            'key' => $key,
            'data' => $this->content->get($key),
            'updatedAt' => $stored?->updated_at?->toIso8601String(),
            'updatedBy' => $stored?->editor?->name,
        ];
    }

    public function content(string $key): JsonResponse
    {
        $this->section($key);

        return response()->json($this->envelope($key));
    }

    public function publish(Request $request, string $key): JsonResponse
    {
        $this->section($key);
        $this->content->save($key, (array) $request->input('data', []));

        return response()->json($this->envelope($key));
    }

    public function versions(string $key): JsonResponse
    {
        $this->section($key);

        return response()->json(['versions' => ContentVersion::with('user')->where('key', $key)->latest('id')->get()
            ->map(fn ($v) => ['id' => $v->id, 'createdAt' => $v->created_at->toIso8601String(), 'user' => $v->user?->name, 'note' => $v->note])->all()]);
    }

    public function restore(string $key, int $version): JsonResponse
    {
        $this->section($key);
        $found = ContentVersion::where('key', $key)->find($version) ?? abort(404, 'Version not found.');
        $this->content->save($key, $found->data, 'Restored an earlier version');
        Audit::log('website.restored', null, ['section' => $key, 'version' => $version]);

        return response()->json($this->envelope($key));
    }

    public function reset(string $key): JsonResponse
    {
        $this->section($key);
        $this->content->save($key, $this->content->defaults()[$key], 'Reset to the original');
        Audit::log('website.reset', null, ['section' => $key]);

        return response()->json($this->envelope($key));
    }

    /** SVG is refused: it can carry scripts. The stored name is generated. */
    public function media(Request $request): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'extensions:png,jpg,jpeg,webp', 'max:3072', 'dimensions:max_width=6000,max_height=6000']], [
            'file.*' => 'Upload a PNG, JPG or WebP picture up to 3 MB.',
        ]);

        $file = $request->file('file');
        $name = Str::lower(Str::random(24)).'.'.($file->guessExtension() ?: 'jpg');
        $file->move(config('site.upload_dir'), $name);
        Audit::log('website.picture_uploaded', null, ['file' => $name]);

        return response()->json(['url' => "/uploads/{$name}"], 201);
    }

    // ---- Messages --------------------------------------------------------

    private function message(ContactMessage $m): array
    {
        return [
            'id' => $m->id, 'name' => $m->name, 'email' => $m->email, 'service' => $m->service, 'message' => $m->message,
            'status' => $m->status, 'notes' => $m->notes, 'createdAt' => $m->created_at->toIso8601String(),
        ];
    }

    private function filteredMessages(Request $request)
    {
        return ContactMessage::query()
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s), fn ($q) => $q->where('status', '!=', 'spam'))
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")->orWhere('message', 'like', "%{$t}%")))
            ->latest('id');
    }

    private function paged($paginator, callable $map): JsonResponse
    {
        return response()->json([
            'data' => $paginator->getCollection()->map($map)->values()->all(),
            'meta' => ['currentPage' => $paginator->currentPage(), 'lastPage' => $paginator->lastPage(), 'total' => $paginator->total()],
        ]);
    }

    public function messages(Request $request): JsonResponse
    {
        return $this->paged($this->filteredMessages($request)->paginate(20), fn ($m) => $this->message($m));
    }

    public function exportMessages(Request $request)
    {
        $messages = $this->filteredMessages($request)->get();
        Audit::log('messages.exported', null, ['rows' => $messages->count()]);

        return Csv::download('website-messages.csv', ['Received', 'Name', 'Email', 'Service', 'Status', 'Message'], $messages->map(fn ($m) => [
            $m->created_at->toDateTimeString(), $m->name, $m->email, $m->service, $m->status, $m->message,
        ]));
    }

    public function updateMessage(Request $request, ContactMessage $message): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(ContactMessage::STATUSES)], 'notes' => ['nullable', 'string', 'max:5000']]);
        $message->update($data + ['handled_by' => $request->user()->id]);
        Audit::log('message.updated', $message, ['status' => $data['status']]);

        return response()->json($this->message($message->fresh()));
    }

    // ---- Users -----------------------------------------------------------

    private function account(User $u): array
    {
        $u->loadMissing('roles');

        return [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'status' => $u->status,
            'roles' => $u->roles->sortBy('name')->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values()->all(),
            'lastLoginAt' => $u->last_login_at?->toIso8601String(),
        ];
    }

    public function users(Request $request): JsonResponse
    {
        $users = User::staff()->with('roles')
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")))
            ->orderBy('name')->paginate(20);

        return $this->paged($users, fn ($u) => $this->account($u));
    }

    public function roles(): JsonResponse
    {
        return response()->json(['data' => Role::orderBy('name')->get(['id', 'name'])->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->all()]);
    }

    public function inviteUser(Request $request, AccountService $accounts): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
        ], ['email.unique' => 'That email already has an account.']);

        [$user, $link] = DB::transaction(function () use ($data, $request, $accounts) {
            $user = User::create($data + ['password' => bin2hex(random_bytes(32)), 'status' => 'invited']);

            if ($role = $accounts->defaultRoleId()) {
                $user->roles()->attach($role);
            }

            Employee::create(['user_id' => $user->id, 'employee_no' => 'U-'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT), 'employment_status' => 'onboarding']);
            Audit::log('user.invited', $user);

            return [$user, Invitation::issue($user, $request->user()->id)];
        });

        return response()->json(['user' => $this->account($user), 'inviteLink' => $link], 201);
    }

    private function staffUser(User $user): User
    {
        abort_unless($user->isStaff(), 404, 'Not found.');

        return $user;
    }

    public function reinvite(Request $request, User $user): JsonResponse
    {
        $this->staffUser($user);
        abort_unless($user->status === 'invited', 422, 'This person has already joined.');
        Audit::log('user.invited', $user);

        return response()->json(['inviteLink' => Invitation::issue($user, $request->user()->id)]);
    }

    public function setStatus(Request $request, User $user, AccountService $accounts): JsonResponse
    {
        $this->staffUser($user);
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]]);
        abort_if($user->is($request->user()), 403, 'You cannot change your own account.');

        if ($data['status'] === 'suspended') {
            $accounts->suspend($user);
        } else {
            abort_unless($user->status === 'suspended', 422, 'Only a suspended account can be reactivated.');
            abort_if($user->employee?->employment_status === 'offboarded', 422, 'This person has been offboarded.');
            $user->update(['status' => $user->last_login_at ? 'active' : 'invited']);
            Audit::log('user.reactivated', $user);
        }

        return response()->json($this->account($user->fresh()));
    }

    public function setRoles(Request $request, User $user, AccountService $accounts): JsonResponse
    {
        $this->staffUser($user);
        abort_if($user->is($request->user()), 403, 'You cannot change your own account.');
        $data = $request->validate(['roles' => ['array'], 'roles.*' => ['integer', 'exists:roles,id']]);

        DB::transaction(function () use ($user, $data, $accounts) {
            $wasLast = $accounts->isLastAdmin($user);
            $before = $user->roles()->pluck('slug')->all();
            $user->roles()->sync($data['roles'] ?? []);

            if ($wasLast && ! $accounts->isLastAdmin($user)) {
                throw ValidationException::withMessages(['roles' => 'This is the last administrator. Appoint a replacement first.']);
            }

            Audit::log('user.roles_changed', $user, ['before' => $before, 'after' => $user->roles()->pluck('slug')->all()]);
        });

        return response()->json($this->account($user->fresh()));
    }
}
