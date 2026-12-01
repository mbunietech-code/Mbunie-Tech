<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\AuditEvent;
use App\Models\ChecklistItem;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskWorkflow;
use App\Support\Access;
use App\Support\Audit;
use App\Support\Csv;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    private const UPLOAD_TYPES = 'pdf,png,jpg,jpeg,webp,gif,txt,csv,doc,docx,xls,xlsx,ppt,pptx,zip';

    public function __construct(private Access $access) {}

    private function filtered(Request $request, string $ability)
    {
        $user = $request->user();

        return $this->access->constrain(Task::query(), $user, $ability)
            ->when($request->query('q'), fn ($q, $t) => $q->where('title', 'like', "%{$t}%"))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('priority'), fn ($q, $p) => $q->where('priority', $p))
            ->when($request->boolean('mine'), fn ($q) => $q->where('assignee_id', $user->id))
            ->when($request->boolean('review'), fn ($q) => $q->where('reviewer_id', $user->id)->where('status', 'in_review'))
            ->when($request->boolean('overdue'), fn ($q) => $q->whereDate('due_on', '<', today())->whereNotIn('status', ['done', 'cancelled']))
            ->with('project', 'assignee')
            ->orderByRaw('due_on IS NULL')->orderBy('due_on')->orderByDesc('id');
    }

    public function index(Request $request)
    {
        return view('tasks.index', [
            'tasks' => $this->filtered($request, 'tasks.view')->paginate(25)->withQueryString(),
            'canExport' => $this->access->can($request->user(), 'tasks.export'),
        ]);
    }

    public function export(Request $request)
    {
        $tasks = $this->filtered($request, 'tasks.export')->get();
        Audit::log('tasks.exported', null, ['rows' => $tasks->count()]);

        return Csv::download('tasks.csv', ['Project', 'Title', 'Assignee', 'Priority', 'Status', 'Due'], $tasks->map(fn ($t) => [
            $t->project->name, $t->title, $t->assignee?->name, $t->priority, $t->status, $t->due_on?->toDateString(),
        ]));
    }

    public function create(Request $request, Project $project)
    {
        $this->access->authorize($request->user(), 'tasks.create', $project);

        return view('tasks.form', ['task' => new Task(['project_id' => $project->id]), 'project' => $project] + $this->options($request, $project));
    }

    public function store(Request $request, Project $project)
    {
        $user = $request->user();
        $this->access->authorize($user, 'tasks.create', $project);
        $data = $this->validated($request, $project);

        // Without the assign permission, a person may only take work on themselves.
        if (! $this->access->allows($user, 'tasks.assign', $project) && ! in_array((int) ($data['assignee_id'] ?? 0), [0, $user->id], true)) {
            throw ValidationException::withMessages(['assignee_id' => 'You can only assign tasks to yourself.']);
        }

        $task = DB::transaction(function () use ($data, $project, $user) {
            $task = $project->tasks()->create(collect($data)->except('collaborators', 'watchers', 'dependencies')->all() + ['creator_id' => $user->id, 'status' => 'backlog']);
            $this->syncRelations($task, $data);
            Audit::log('task.created', $task);

            return $task;
        });

        Notify::send([$task->assignee], "You were assigned \"{$task->title}\".", route('tasks.show', $task, false));

        return redirect()->route('tasks.show', $task)->with('status', 'Task created.');
    }

    public function show(Request $request, Task $task, TaskWorkflow $workflow)
    {
        $user = $request->user();
        $this->access->authorize($user, 'tasks.view', $task);

        return view('tasks.show', [
            'task' => $task->load('project', 'assignee', 'reviewer', 'creator', 'comments.user', 'checklist', 'attachments.user', 'watchers', 'collaborators', 'dependencies'),
            'moves' => $workflow->available($task, $user),
            'canEdit' => $this->canEdit($user, $task),
            'canContribute' => $this->canContribute($user, $task),
            'history' => AuditEvent::with('actor')->where('subject_type', 'Task')->where('subject_id', $task->id)->latest('id')->limit(30)->get(),
        ]);
    }

    public function edit(Request $request, Task $task)
    {
        abort_unless($this->canEdit($request->user(), $task), 403);

        return view('tasks.form', ['task' => $task->load('watchers', 'collaborators', 'dependencies'), 'project' => $task->project] + $this->options($request, $task->project, $task));
    }

    public function update(Request $request, Task $task)
    {
        $user = $request->user();
        abort_unless($this->canEdit($user, $task), 403);
        $data = $this->validated($request, $task->project, $task);

        $assigneeChanged = (int) ($data['assignee_id'] ?? 0) !== (int) $task->assignee_id;
        $reviewerChanged = (int) ($data['reviewer_id'] ?? 0) !== (int) $task->reviewer_id;

        if ($assigneeChanged || $reviewerChanged) {
            if (! $this->access->allows($user, 'tasks.assign', $task)) {
                throw ValidationException::withMessages(['assignee_id' => 'You cannot change who works on or reviews this task.']);
            }
            // Otherwise an assignee could remove their reviewer and finish unreviewed.
            if ($reviewerChanged && ($task->assignee_id === $user->id || in_array($task->status, ['in_review', 'done'], true))) {
                throw ValidationException::withMessages(['reviewer_id' => 'The reviewer cannot be changed by the assignee, or during or after review.']);
            }
        }

        DB::transaction(function () use ($task, $data) {
            $task->update(collect($data)->except('collaborators', 'watchers', 'dependencies')->all());
            $changes = collect($task->getChanges())->except('updated_at')->all();
            $this->syncRelations($task, $data);
            Audit::log('task.updated', $task, $changes);
        });

        if ($assigneeChanged) {
            Notify::send([$task->fresh()->assignee], "You were assigned \"{$task->title}\".", route('tasks.show', $task, false));
        }

        return redirect()->route('tasks.show', $task)->with('status', 'Task saved.');
    }

    public function status(Request $request, Task $task, TaskWorkflow $workflow)
    {
        $this->access->authorize($request->user(), 'tasks.view', $task);
        $data = $request->validate(['status' => ['required', Rule::in(Task::STATUSES)], 'reason' => ['nullable', 'string', 'max:2000']]);
        $workflow->move($task, $request->user(), $data['status'], $data['reason'] ?? null);

        return back()->with('status', 'Status updated.');
    }

    public function comment(Request $request, Task $task)
    {
        $this->access->authorize($request->user(), 'tasks.view', $task);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $task->comments()->create($data + ['user_id' => $request->user()->id]);

        // @email mentions; only people who can already see the task are told.
        preg_match_all('/@([\w.+-]+@[\w-]+\.[\w.-]+\w)/', $data['body'], $found);
        $mentioned = User::whereIn('email', $found[1])->get()->filter(fn ($u) => $this->access->allows($u, 'tasks.view', $task));
        $url = route('tasks.show', $task, false);
        Notify::send($mentioned, "{$request->user()->name} mentioned you on \"{$task->title}\".", $url);
        Notify::send(collect([$task->assignee, ...$task->watchers])->reject(fn ($u) => $u && $mentioned->contains('id', $u->id)), "New comment on \"{$task->title}\".", $url);

        return back()->with('status', 'Comment added.');
    }

    public function addCheck(Request $request, Task $task)
    {
        abort_unless($this->canContribute($request->user(), $task), 403);
        $task->checklist()->create($request->validate(['label' => ['required', 'string', 'max:255']]));

        return back();
    }

    public function toggleCheck(Request $request, Task $task, ChecklistItem $item)
    {
        abort_unless($item->task_id === $task->id, 404);
        abort_unless($this->canContribute($request->user(), $task), 403);
        $item->update(['done' => ! $item->done]);

        return back();
    }

    public function upload(Request $request, Task $task)
    {
        abort_unless($this->canContribute($request->user(), $task), 403);
        $request->validate(['file' => ['required', 'file', 'max:10240', 'mimes:'.self::UPLOAD_TYPES, 'extensions:'.self::UPLOAD_TYPES]]);

        $file = $request->file('file');
        // The private disk: files are only reachable through download().
        $path = $file->store("tasks/{$task->id}", 'local');
        $task->attachments()->create([
            'user_id' => $request->user()->id, 'path' => $path, 'original_name' => mb_substr($file->getClientOriginalName(), 0, 200),
            'mime' => $file->getMimeType() ?? 'application/octet-stream', 'size' => $file->getSize(),
        ]);
        Audit::log('task.file_added', $task, ['name' => $file->getClientOriginalName()]);

        return back()->with('status', 'File uploaded.');
    }

    public function download(Request $request, Task $task, Attachment $attachment)
    {
        abort_unless($attachment->task_id === $task->id, 404);
        $this->access->authorize($request->user(), 'tasks.view', $task);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }

    private function canEdit(User $user, Task $task): bool
    {
        return ! in_array($task->status, ['done', 'cancelled'], true)
            && ($this->access->allows($user, 'tasks.manage', $task)
                || $this->access->allows($user, 'tasks.assign', $task)
                || ($task->assignee_id === $user->id && $this->access->allows($user, 'tasks.update', $task)));
    }

    private function canContribute(User $user, Task $task): bool
    {
        return $this->access->allows($user, 'tasks.view', $task)
            && ($this->canEdit($user, $task) || $task->collaborators()->whereKey($user->id)->exists());
    }

    private function syncRelations(Task $task, array $data): void
    {
        $rows = [];
        foreach (['collaborators' => 'collaborator', 'watchers' => 'watcher'] as $field => $kind) {
            foreach (array_unique($data[$field] ?? []) as $userId) {
                $rows[] = ['task_id' => $task->id, 'user_id' => $userId, 'kind' => $kind];
            }
        }
        DB::table('task_participants')->where('task_id', $task->id)->delete();
        DB::table('task_participants')->insert($rows);

        $task->dependencies()->sync($data['dependencies'] ?? []);

        if ($this->hasCycle($task->id)) {
            throw ValidationException::withMessages(['dependencies' => 'Those dependencies form a loop.']);
        }
    }

    private function hasCycle(int $start): bool
    {
        $queue = DB::table('task_dependencies')->where('task_id', $start)->pluck('depends_on_id')->all();
        $seen = [];

        while ($queue !== []) {
            $id = array_pop($queue);
            if ($id === $start) {
                return true;
            }
            if (! isset($seen[$id])) {
                $seen[$id] = true;
                array_push($queue, ...DB::table('task_dependencies')->where('task_id', $id)->pluck('depends_on_id')->all());
            }
        }

        return false;
    }

    private function validated(Request $request, Project $project, ?Task $task = null): array
    {
        // People who work on a task must belong to its project.
        $member = Rule::exists('project_members', 'user_id')->where('project_id', $project->id);

        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:10000'],
            'completion_criteria' => ['nullable', 'string', 'max:5000'],
            'assignee_id' => ['nullable', 'integer', $member],
            'reviewer_id' => ['nullable', 'integer', $member, 'different:assignee_id'],
            'priority' => ['required', Rule::in(Task::PRIORITIES)],
            'start_on' => ['nullable', 'date'],
            'due_on' => ['nullable', 'date', 'after_or_equal:start_on'],
            'estimate_hours' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'collaborators' => ['array'], 'collaborators.*' => ['integer', $member],
            'watchers' => ['array'], 'watchers.*' => ['integer', $member],
            'dependencies' => ['array'],
            'dependencies.*' => ['integer', Rule::notIn(array_filter([$task?->id])), Rule::exists('tasks', 'id')->where('project_id', $project->id)],
        ]);
    }

    private function options(Request $request, Project $project, ?Task $task = null): array
    {
        return [
            'members' => $project->members()->where('status', 'active')->orderBy('name')->pluck('name', 'users.id'),
            'others' => $this->access->constrain($project->tasks()->getQuery(), $request->user(), 'tasks.view')
                ->when($task, fn ($q) => $q->whereKeyNot($task->id))->orderBy('title')->pluck('title', 'id'),
        ];
    }
}
