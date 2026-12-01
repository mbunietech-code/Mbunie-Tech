<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\Employee;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\AccountService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function users(Request $request)
    {
        return view('admin.users', [
            'users' => User::staff()->with('roles')->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")))
                ->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    /**
     * Creates an account with only the default role. Business roles are granted
     * afterwards by someone with roles.manage. This is how a new system gets its
     * second administrator and first HR manager.
     */
    public function inviteUser(Request $request, AccountService $accounts)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
        ]);

        [$user, $link] = DB::transaction(function () use ($data, $request, $accounts) {
            $user = User::create($data + ['password' => bin2hex(random_bytes(32)), 'status' => 'invited']);

            if ($role = $accounts->defaultRoleId()) {
                $user->roles()->attach($role);
            }

            // HR completes the employee record later.
            Employee::create(['user_id' => $user->id, 'employee_no' => 'U-'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT), 'employment_status' => 'onboarding']);
            Audit::log('user.invited', $user);

            return [$user, Invitation::issue($user, $request->user()->id)];
        });

        return redirect()->route('users.show', $user)->with('invite_link', $link);
    }

    public function user(User $user)
    {
        abort_unless($user->isStaff(), 404);

        return view('admin.user', ['user' => $user->load('roles'), 'roles' => Role::orderBy('name')->get()]);
    }

    public function userRoles(Request $request, User $user, AccountService $accounts)
    {
        abort_unless($user->isStaff(), 404);
        // Nobody grants access to themselves.
        abort_if($user->is($request->user()), 403, 'Another administrator must change your roles.');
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

        return back()->with('status', 'Roles updated. They apply immediately.');
    }

    public function userStatus(Request $request, User $user, AccountService $accounts)
    {
        abort_unless($user->isStaff(), 404);
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]]);
        abort_if($user->is($request->user()), 403, 'You cannot change your own account status.');

        if ($data['status'] === 'suspended') {
            $accounts->suspend($user);
        } else {
            abort_unless($user->status === 'suspended', 422);
            abort_if($user->employee?->employment_status === 'offboarded', 422, 'This person has been offboarded.');
            // Someone who never accepted an invitation stays invited.
            $user->update(['status' => $user->last_login_at ? 'active' : 'invited']);
            Audit::log('user.reactivated', $user);
        }

        return back()->with('status', 'Account updated.');
    }

    /** A new one-time link: for invitees who never joined. */
    public function userInvite(Request $request, User $user)
    {
        abort_unless($user->isStaff(), 404);
        abort_unless($user->status === 'invited', 422, 'This person has already joined.');
        Audit::log('user.invited', $user);

        return back()->with('invite_link', Invitation::issue($user, $request->user()->id));
    }

    public function roles()
    {
        return view('admin.roles', ['roles' => Role::withCount('users', 'permissions')->orderBy('name')->get()]);
    }

    public function storeRole(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80', 'unique:roles,name'], 'description' => ['nullable', 'string', 'max:200']]);
        $slug = str($data['name'])->slug()->value();
        abort_if($slug === '' || Role::where('slug', $slug)->exists(), 422, 'Choose a different name.');
        $role = Role::create($data + ['slug' => $slug]);
        Audit::log('role.created', $role, $data);

        return redirect()->route('roles.edit', $role);
    }

    public function editRole(Role $role)
    {
        return view('admin.role', [
            'role' => $role,
            'granted' => $role->permissions->map(fn ($p) => "{$p->permission}|{$p->scope}")->flip(),
        ]);
    }

    public function updateRole(Request $request, Role $role, AccountService $accounts)
    {
        // Editing a role you hold would be granting yourself access.
        abort_if($request->user()->roles()->whereKey($role->id)->exists(), 403, 'Another administrator must edit a role that you hold.');

        $valid = [];
        foreach (config('access.permissions') as $module => $actions) {
            foreach ($actions as $action) {
                foreach (array_keys(config('access.scopes')) as $scope) {
                    $valid["{$module}.{$action}|{$scope}"] = ['permission' => "{$module}.{$action}", 'scope' => $scope];
                }
            }
        }

        $data = $request->validate(['grants' => ['array'], 'grants.*' => ['string', Rule::in(array_keys($valid))]]);

        DB::transaction(function () use ($role, $data, $valid) {
            $before = $role->permissions()->get()->map(fn ($p) => "{$p->permission}|{$p->scope}")->all();
            $role->permissions()->delete();
            foreach (array_unique($data['grants'] ?? []) as $grant) {
                $role->permissions()->create($valid[$grant]);
            }

            if (! User::where('status', 'active')->whereHas('roles.permissions', fn ($q) => $q->where('permission', 'roles.manage')->where('scope', 'company'))->exists()) {
                throw ValidationException::withMessages(['grants' => 'That change would leave nobody able to manage roles.']);
            }

            Audit::log('role.permissions_changed', $role, [
                'added' => array_values(array_diff($data['grants'] ?? [], $before)),
                'removed' => array_values(array_diff($before, $data['grants'] ?? [])),
            ]);
        });

        return back()->with('status', 'Permissions saved.');
    }

    public function settings()
    {
        return view('admin.settings', [
            'values' => collect(Setting::DEFAULTS)->keys()->mapWithKeys(fn ($k) => [$k => Setting::value_($k)]),
            'integrations' => [
                'Email' => AuthController::mailConfigured(),
                'Git provider' => false,
                'External calendar' => false,
                'Cloud file storage' => false,
                'Payment provider' => false,
            ],
        ]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:120'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
            'timezone' => ['required', 'timezone:all'],
            'working_days' => ['required', 'array', 'min:1'],
            'working_days.*' => ['integer', 'between:1,7'],
        ]);
        $data['working_days'] = implode(',', $data['working_days']);
        $data['currency'] = strtoupper($data['currency']);

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Audit::log('settings.updated', null, $data);

        return back()->with('status', 'Settings saved.');
    }

    public function audit(Request $request)
    {
        return view('admin.audit', [
            'events' => AuditEvent::with('actor')->when($request->query('action'), fn ($q, $a) => $q->where('action', 'like', "{$a}%"))
                ->latest('id')->paginate(50)->withQueryString(),
            'failedJobs' => DB::table('failed_jobs')->count(),
        ]);
    }
}
