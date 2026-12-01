<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use App\Support\Access;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function __construct(private Access $access) {}

    public function index(Request $request)
    {
        return view('departments.index', [
            'departments' => $this->access->constrain(Department::query(), $request->user(), 'departments.view')
                ->with('head', 'positions')->withCount('employees')->orderBy('name')->get(),
            'people' => User::staff()->where('status', 'active')->orderBy('name')->pluck('name', 'id'),
            'canManage' => $this->access->can($request->user(), 'departments.manage'),
        ]);
    }

    public function store(Request $request)
    {
        $department = Department::create($this->validated($request, new Department));
        Audit::log('department.created', $department);

        return back()->with('status', 'Department added.');
    }

    public function update(Request $request, Department $department)
    {
        $this->access->authorize($request->user(), 'departments.manage', $department);
        $department->update($this->validated($request, $department) + ['archived_at' => $request->boolean('archived') ? ($department->archived_at ?? now()) : null]);
        Audit::log('department.updated', $department, $department->getChanges());

        return back()->with('status', 'Department saved.');
    }

    public function position(Request $request, Department $department)
    {
        $this->access->authorize($request->user(), 'departments.manage', $department);
        $data = $request->validate(['title' => ['required', 'string', 'max:120', Rule::unique('positions')->where('department_id', $department->id)]]);
        Audit::log('position.created', Position::create($data + ['department_id' => $department->id]));

        return back()->with('status', 'Position added.');
    }

    private function validated(Request $request, Department $department): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('departments')->ignore($department->id)],
            'code' => ['required', 'alpha_dash', 'max:20', Rule::unique('departments')->ignore($department->id)],
            'head_user_id' => ['nullable', Rule::exists('users', 'id')->where('type', 'staff')->where('status', 'active')],
        ]);
    }
}
