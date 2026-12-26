<?php

namespace App\Http\Controllers;

use App\Models\Deliverable;
use App\Models\PortalFile;
use App\Models\Project;
use App\Services\PortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Everything a client can do. Every record is reached through find(), so a
 * changed id answers "not found" and does not even confirm that it exists.
 */
class PortalController extends Controller
{
    public function __construct(private PortalService $portal) {}

    private function find(Request $request, int $projectId): Project
    {
        return PortalService::visibleTo($request->user())->findOrFail($projectId);
    }

    public function home(Request $request)
    {
        $projects = PortalService::visibleTo($request->user())
            ->with(['updates' => fn ($q) => $q->whereNotNull('published_at')->latest('published_at')])
            ->withCount(['deliverables as waiting_count' => fn ($q) => $q->where('status', 'awaiting_client')])
            ->orderBy('name')->get();

        return view('portal.home', ['projects' => $projects]);
    }

    public function project(Request $request, int $project)
    {
        $project = $this->find($request, $project)->load('manager');

        return view('portal.project', [
            'project' => $project,
            'updates' => $project->updates()->with('user')->whereNotNull('published_at')->latest('published_at')->get(),
            'deliverables' => $project->deliverables()->with('decisions.user')->where('status', '!=', 'draft')->latest('submitted_at')->get(),
            'files' => $project->portalFiles()->with('user')->where('shared', true)->latest('id')->get(),
            'messages' => $project->portalMessages()->with('user')->oldest('id')->get(),
        ]);
    }

    public function decide(Request $request, int $project, Deliverable $deliverable)
    {
        $project = $this->find($request, $project);
        abort_unless($deliverable->project_id === $project->id && $deliverable->status !== 'draft', 404);
        $data = $request->validate(['decision' => ['required', Rule::in(['accepted', 'changes_requested'])], 'comment' => ['nullable', 'string', 'max:2000']]);
        $this->portal->decide($deliverable, $request->user(), $data['decision'], $data['comment'] ?? null);

        return back()->with('status', 'Thank you. Your answer has been recorded.');
    }

    public function message(Request $request, int $project)
    {
        $project = $this->find($request, $project);
        $project->portalMessages()->create($request->validate(['body' => ['required', 'string', 'max:3000']]) + ['user_id' => $request->user()->id]);
        $this->portal->notifyTeam($project, "{$request->user()->name} wrote in the client discussion of \"{$project->name}\".");

        return back()->with('status', 'Message sent.');
    }

    public function upload(Request $request, int $project)
    {
        $project = $this->find($request, $project);
        $request->validate(['file' => PortalService::fileRules()]);
        $this->portal->storeFile($project, $request->user(), $request->file('file'), true);
        $this->portal->notifyTeam($project, "{$request->user()->name} uploaded a file to \"{$project->name}\".");

        return back()->with('status', 'File uploaded.');
    }

    public function download(Request $request, int $project, PortalFile $file)
    {
        $project = $this->find($request, $project);
        abort_unless($file->project_id === $project->id && $file->shared, 404);

        return Storage::disk('local')->download($file->path, $file->original_name);
    }

    public function notifications(Request $request)
    {
        return view('portal.notifications', ['items' => $request->user()->notifications()->paginate(20)]);
    }

    public function openNotification(Request $request, string $id)
    {
        $item = $request->user()->notifications()->findOrFail($id);
        $item->markAsRead();
        $url = $item->data['url'] ?? '';

        return redirect(str_starts_with($url, '/portal/') ? $url : route('portal.home', absolute: false));
    }

    public function account(Request $request)
    {
        return view('portal.account', ['user' => $request->user()->load('client')]);
    }
}
