<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Project;
use App\Models\User;
use App\Support\Access;
use App\Support\Audit;
use App\Support\Csv;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function __construct(private Access $access) {}

    private function filtered(Request $request, string $ability)
    {
        return $this->access->constrain(Project::query(), $request->user(), $ability)
            ->when(! $request->boolean('archived'), fn ($q) => $q->whereNull('archived_at'))
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('code', 'like', "%{$t}%")))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->with('manager', 'department')
            ->orderBy($request->query('sort') === 'due' ? 'due_on' : 'name');
    }

    public function index(Request $request)
    {
        return view('projects.index', [
            'projects' => $this->filtered($request, 'projects.view')->withCount(['tasks', 'tasks as done_count' => fn ($q) => $q->where('status', 'done')])->paginate(20)->withQueryString(),
            'canCreate' => $this->access->can($request->user(), 'projects.create'),
            'canExport' => $this->access->can($request->user(), 'projects.export'),
        ]);
    }

    public function export(Request $request)
    {
        // The export uses its own permission scope, with the same filters.
        $projects = $this->filtered($request, 'projects.export')->get();
        Audit::log('projects.exported', null, ['rows' => $projects->count()]);

        return Csv::download('projects.csv', ['Code', 'Name', 'Department', 'Manager', 'Status', 'Health', 'Due'], $projects->map(fn ($p) => [
            $p->code, $p->name, $p->department?->name, $p->manager->name, $p->status, $p->health, $p->due_on?->toDateString(),
        ]));
    }

    public function show(Request $request, Project $project)
    {
        $user = $request->user();
        $this->access->authorize($user, 'projects.view', $project);

        return view('projects.show', [
            'project' => $project->load('manager', 'department', 'members'),
            'tasks' => $this->access->constrain($project->tasks()->getQuery(), $user, 'tasks.view')->with('assignee')->orderBy('due_on')->get()->groupBy('status'),
            'canPortal' => $this->access->allows($user, 'projects.portal', $project),
            'canUpdate' => $this->access->allows($user, 'projects.update', $project),
            'canArchive' => $this->access->allows($user, 'projects.archive', $project),
            'canAddTask' => $this->access->allows($user, 'tasks.create', $project),
            'people' => User::staff()->where('status', 'active')->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create(Request $request)
    {
        return view('projects.form', ['project' => new Project] + $this->options());
    }

    public function store(Request $request)
    {
        $project = Project::create($this->validated($request, new Project));
        $project->members()->syncWithoutDetaching([$project->manager_user_id]);
        Audit::log('project.created', $project);
        Notify::send([$project->manager], "You manage the new project \"{$project->name}\".", route('projects.show', $project, false));

        return redirect()->route('projects.show', $project)->with('status', 'Project created.');
    }

    public function edit(Request $request, Project $project)
    {
        $this->access->authorize($request->user(), 'projects.update', $project);

        return view('projects.form', ['project' => $project] + $this->options());
    }

    public function update(Request $request, Project $project)
    {
        $this->access->authorize($request->user(), 'projects.update', $project);
        $project->update($this->validated($request, $project));
        $project->members()->syncWithoutDetaching([$project->manager_user_id]);
        Audit::log('project.updated', $project, $project->getChanges());

        return redirect()->route('projects.show', $project)->with('status', 'Project saved.');
    }

    public function members(Request $request, Project $project)
    {
        $this->access->authorize($request->user(), 'projects.update', $project);
        $data = $request->validate(['members' => ['array'], 'members.*' => [Rule::exists('users', 'id')->where('type', 'staff')->where('status', 'active')]]);
        $changes = $project->members()->sync(array_unique([...($data['members'] ?? []), $project->manager_user_id]));
        Audit::log('project.members_changed', $project, ['added' => $changes['attached'], 'removed' => $changes['detached']]);
        Notify::send(User::findMany($changes['attached']), "You were added to project \"{$project->name}\".", route('projects.show', $project, false));

        return back()->with('status', 'Members saved.');
    }

    public function archive(Request $request, Project $project)
    {
        $this->access->authorize($request->user(), 'projects.archive', $project);
        $project->update(['archived_at' => $project->archived_at ? null : now()]);
        Audit::log($project->archived_at ? 'project.archived' : 'project.restored', $project);

        return back()->with('status', $project->archived_at ? 'Project archived.' : 'Project restored.');
    }

    private function validated(Request $request, Project $project): array
    {
        return $request->validate([
            'code' => ['required', 'alpha_dash', 'max:20', Rule::unique('projects')->ignore($project->id)],
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'client_name' => ['nullable', 'string', 'max:160'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'manager_user_id' => ['required', Rule::exists('users', 'id')->where('type', 'staff')->where('status', 'active')],
            'status' => ['required', Rule::in(Project::STATUSES)],
            'health' => ['required', Rule::in(Project::HEALTH)],
            'start_on' => ['nullable', 'date'],
            'due_on' => ['nullable', 'date', 'after_or_equal:start_on'],
        ]);
    }

    private function options(): array
    {
        return [
            'departments' => Department::whereNull('archived_at')->orderBy('name')->pluck('name', 'id'),
            'people' => User::staff()->where('status', 'active')->orderBy('name')->pluck('name', 'id'),
        ];
    }
}
