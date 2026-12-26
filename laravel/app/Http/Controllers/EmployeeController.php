<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Invitation;
use App\Models\Offboarding;
use App\Models\Position;
use App\Models\User;
use App\Services\AccountService;
use App\Support\Access;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmployeeController extends Controller
{
    public function __construct(private Access $access) {}

    public function index(Request $request)
    {
        $employees = $this->access->constrain(Employee::query(), $request->user(), 'employees.view')
            ->with('user', 'department', 'position', 'manager')
            ->when($request->query('q'), fn ($q, $term) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")))
            ->when($request->query('department'), fn ($q, $id) => $q->where('department_id', $id))
            ->when($request->query('status'), fn ($q, $status) => $q->where('employment_status', $status))
            ->orderBy('employee_no')->paginate(20)->withQueryString();

        return view('employees.index', ['employees' => $employees, 'departments' => Department::orderBy('name')->pluck('name', 'id')]);
    }

    public function show(Request $request, Employee $employee)
    {
        $this->access->authorize($request->user(), 'employees.view', $employee);

        return view('employees.show', [
            'employee' => $employee->load('user.roles', 'department', 'position', 'manager'),
            'offboarding' => Offboarding::with('successor')->where('employee_id', $employee->id)->latest('id')->first(),
            'people' => $this->people($employee->user_id),
        ]);
    }

    public function create()
    {
        return view('employees.form', ['employee' => new Employee] + $this->options());
    }

    public function store(Request $request, AccountService $accounts)
    {
        $data = $this->validated($request, new Employee);

        [$employee, $link] = DB::transaction(function () use ($data, $request, $accounts) {
            // The password is unusable until the invitation is accepted.
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => bin2hex(random_bytes(32)), 'status' => 'invited']);

            if ($role = $accounts->defaultRoleId()) {
                $user->roles()->attach($role);
            }

            $employee = Employee::create(collect($data)->except('name', 'email')->all() + ['user_id' => $user->id, 'employment_status' => 'onboarding']);
            $link = Invitation::issue($user, $request->user()->id);
            Audit::log('employee.created', $employee, ['employee_no' => $employee->employee_no]);

            return [$employee, $link];
        });

        return redirect()->route('employees.show', $employee)->with('invite_link', $link);
    }

    public function edit(Request $request, Employee $employee)
    {
        $this->access->authorize($request->user(), 'employees.update', $employee);

        return view('employees.form', ['employee' => $employee->load('user')] + $this->options($employee->user_id));
    }

    public function update(Request $request, Employee $employee)
    {
        $this->access->authorize($request->user(), 'employees.update', $employee);
        $data = $this->validated($request, $employee);

        DB::transaction(function () use ($employee, $data) {
            // The sign-in email is not changed here: that would hand the account to someone else.
            $employee->user->update(['name' => $data['name']]);
            $employee->update(collect($data)->except('name', 'email')->all());
            Audit::log('employee.updated', $employee, array_keys($employee->getChanges()));
        });

        return redirect()->route('employees.show', $employee)->with('status', 'Employee updated.');
    }

    public function invite(Request $request, Employee $employee)
    {
        $this->access->authorize($request->user(), 'employees.create', $employee);
        abort_unless($employee->user->status === 'invited', 422, 'This person has already joined.');
        $link = Invitation::issue($employee->user, $request->user()->id);
        Audit::log('employee.invited', $employee);

        return back()->with('invite_link', $link);
    }

    public function offboard(Request $request, Employee $employee, AccountService $accounts)
    {
        $this->access->authorize($request->user(), 'employees.manage', $employee);
        $data = $request->validate([
            'effective_on' => ['required', 'date', 'after_or_equal:today'],
            'successor_user_id' => ['nullable', Rule::exists('users', 'id')->where('type', 'staff')->where('status', 'active'), Rule::notIn([$employee->user_id])],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($employee->user_id === $request->user()->id) {
            throw ValidationException::withMessages(['effective_on' => 'You cannot offboard yourself.']);
        }

        if ($accounts->isLastAdmin($employee->user)) {
            throw ValidationException::withMessages(['effective_on' => 'This is the last administrator. Appoint a replacement first.']);
        }

        if ($employee->employment_status === 'offboarded' || Offboarding::where('employee_id', $employee->id)->whereNull('completed_at')->exists()) {
            throw ValidationException::withMessages(['effective_on' => 'Offboarding already exists for this employee.']);
        }

        $offboarding = Offboarding::create($data + ['employee_id' => $employee->id, 'started_by' => $request->user()->id]);
        Audit::log('employee.offboarding_started', $employee, ['effective_on' => $data['effective_on']]);

        if ($offboarding->effective_on->lte(today())) {
            $accounts->completeOffboarding($offboarding);
        }

        return back()->with('status', 'Offboarding saved. Access ends on the effective date.');
    }

    private function validated(Request $request, Employee $employee): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => $employee->exists ? ['exclude'] : ['required', 'email', 'max:190', 'unique:users,email'],
            'employee_no' => ['required', 'string', 'max:30', Rule::unique('employees')->ignore($employee->id)],
            'department_id' => ['nullable', 'exists:departments,id'],
            'position_id' => ['nullable', Rule::exists('positions', 'id')->where('department_id', $request->input('department_id'))],
            'manager_user_id' => ['nullable', Rule::exists('users', 'id')->where('type', 'staff'), Rule::notIn(array_filter([$employee->user_id]))],
            'phone' => ['nullable', 'string', 'max:40'],
            'employment_status' => $employee->exists && $employee->employment_status !== 'offboarded'
                ? ['required', Rule::in(['onboarding', 'probation', 'active'])] : ['exclude'],
            'hired_on' => ['nullable', 'date'],
            'probation_ends_on' => ['nullable', 'date', 'after_or_equal:hired_on'],
            'contract_ends_on' => ['nullable', 'date', 'after_or_equal:hired_on'],
        ]);
    }

    private function people(?int $except = null)
    {
        return User::staff()->whereIn('status', ['active', 'invited'])->when($except, fn ($q) => $q->whereKeyNot($except))->orderBy('name')->pluck('name', 'id');
    }

    private function options(?int $except = null): array
    {
        return [
            'departments' => Department::whereNull('archived_at')->orderBy('name')->pluck('name', 'id'),
            'positions' => Position::with('department')->get()->mapWithKeys(fn ($p) => [$p->id => "{$p->department->name}: {$p->title}"]),
            'people' => $this->people($except),
        ];
    }
}
