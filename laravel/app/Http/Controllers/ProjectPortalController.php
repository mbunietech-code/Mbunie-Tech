<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Deliverable;
use App\Models\PortalFile;
use App\Models\Project;
use App\Models\ProjectUpdate;
use App\Services\PortalService;
use App\Support\Access;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** The staff side: what one project shows its client. */
class ProjectPortalController extends Controller
{
    public function __construct(private Access $access, private PortalService $portal) {}

    private function authorizeProject(Request $request, Project $project): void
    {
        $this->access->authorize($request->user(), 'projects.portal', $project);
    }

    public function show(Request $request, Project $project)
    {
        $this->authorizeProject($request, $project);

        return view('portal-admin.show', [
            'project' => $project,
            'clients' => Client::orderBy('name')->pluck('name', 'id'),
            'updates' => $project->updates()->with('user')->latest('id')->get(),
            'deliverables' => $project->deliverables()->with('decisions.user')->latest('id')->get(),
            'files' => $project->portalFiles()->with('user')->latest('id')->get(),
            'messages' => $project->portalMessages()->with('user')->oldest('id')->get(),
        ]);
    }

    public function settings(Request $request, Project $project)
    {
        $this->authorizeProject($request, $project);
        $data = $request->validate([
            'client_id' => ['nullable', 'exists:clients,id'],
            'portal_summary' => ['nullable', 'string', 'max:3000'],
        ]) + ['portal_visible' => $request->boolean('portal_visible')];

        if ($data['portal_visible'] && empty($data['client_id'])) {
            throw ValidationException::withMessages(['client_id' => 'Choose the client before sharing the project.']);
        }

        $changesOwner = (int) $project->client_id !== (int) ($data['client_id'] ?? 0);

        // History written for one client must never be handed to another.
        if ($changesOwner && $project->client_id && ($project->portalMessages()->exists() || $project->portalFiles()->where('shared', true)->exists()
            || $project->deliverables()->where('status', '!=', 'draft')->exists() || $project->updates()->whereNotNull('published_at')->exists())) {
            throw ValidationException::withMessages(['client_id' => 'This project already has shared history with its client, so it cannot move to another. Start a new project instead.']);
        }

        $wasVisible = $project->portal_visible;
        $project->update($data);
        Audit::log('portal.settings', $project, ['client_id' => $project->client_id, 'visible' => $project->portal_visible]);

        if (! $wasVisible && $project->portal_visible) {
            $this->portal->notifyClient($project, "\"{$project->name}\" is now available in your portal.");
        }

        return back()->with('status', 'Saved.');
    }

    public function addUpdate(Request $request, Project $project)
    {
        $this->authorizeProject($request, $project);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'], 'body' => ['required', 'string', 'max:5000'],
            'progress' => ['nullable', 'integer', 'between:0,100'],
        ]);
        $publish = $request->boolean('publish');
        $update = $project->updates()->create($data + ['user_id' => $request->user()->id, 'published_at' => $publish ? now() : null]);
        Audit::log('portal.update_added', $project, ['published' => $publish]);

        if ($publish) {
            $this->portal->notifyClient($project, "New progress update on \"{$project->name}\": {$update->title}");
        }

        return back()->with('status', $publish ? 'Update published to the client.' : 'Saved as a draft. The client cannot see it.');
    }

    public function toggleUpdate(Request $request, Project $project, ProjectUpdate $update)
    {
        $this->authorizeProject($request, $project);
        abort_unless($update->project_id === $project->id, 404);
        $update->update(['published_at' => $update->published_at ? null : now()]);
        Audit::log('portal.update_visibility', $project, ['published' => (bool) $update->published_at]);

        if ($update->published_at) {
            $this->portal->notifyClient($project, "New progress update on \"{$project->name}\": {$update->title}");
        }

        return back()->with('status', $update->published_at ? 'Published.' : 'Hidden from the client.');
    }

    public function addDeliverable(Request $request, Project $project)
    {
        $this->authorizeProject($request, $project);
        $data = $request->validate(['title' => ['required', 'string', 'max:160'], 'description' => ['nullable', 'string', 'max:5000']]);
        $project->deliverables()->create($data + ['user_id' => $request->user()->id, 'status' => 'draft']);

        return back()->with('status', 'Deliverable saved as a draft.');
    }

    /** Sends a draft, or a reworked item, to the client. Accepted work is final. */
    public function submitDeliverable(Request $request, Project $project, Deliverable $deliverable)
    {
        $this->authorizeProject($request, $project);
        abort_unless($deliverable->project_id === $project->id, 404);
        abort_unless(in_array($deliverable->status, ['draft', 'changes_requested'], true), 422, 'This cannot be sent now.');

        if (! $project->client_id || ! $project->portal_visible) {
            throw ValidationException::withMessages(['title' => 'Share the project with its client first.']);
        }

        $data = $request->validate(['title' => ['required', 'string', 'max:160'], 'description' => ['nullable', 'string', 'max:5000']]);
        $deliverable->update($data + [
            'status' => 'awaiting_client', 'submitted_at' => now(),
            'revision' => $deliverable->status === 'changes_requested' ? $deliverable->revision + 1 : $deliverable->revision,
        ]);
        Audit::log('deliverable.submitted', $deliverable, ['revision' => $deliverable->revision]);
        $this->portal->notifyClient($project, "Please review \"{$deliverable->title}\".");

        return back()->with('status', 'Sent to the client.');
    }

    public function message(Request $request, Project $project)
    {
        $this->authorizeProject($request, $project);
        $project->portalMessages()->create($request->validate(['body' => ['required', 'string', 'max:3000']]) + ['user_id' => $request->user()->id]);
        $this->portal->notifyClient($project, "New message about \"{$project->name}\".");

        return back()->with('status', 'Message sent. The client can read it.');
    }

    public function upload(Request $request, Project $project)
    {
        $this->authorizeProject($request, $project);
        $request->validate(['file' => PortalService::fileRules()]);
        $shared = $request->boolean('shared');
        $this->portal->storeFile($project, $request->user(), $request->file('file'), $shared);

        if ($shared) {
            $this->portal->notifyClient($project, "A new file was shared on \"{$project->name}\".");
        }

        return back()->with('status', $shared ? 'File shared with the client.' : 'File saved. The client cannot see it.');
    }

    public function toggleFile(Request $request, Project $project, PortalFile $file)
    {
        $this->authorizeProject($request, $project);
        abort_unless($file->project_id === $project->id, 404);
        $file->update(['shared' => ! $file->shared]);
        Audit::log('portal.file_visibility', $project, ['name' => $file->original_name, 'shared' => $file->shared]);

        if ($file->shared) {
            $this->portal->notifyClient($project, "A new file was shared on \"{$project->name}\".");
        }

        return back()->with('status', $file->shared ? 'The client can now see this file.' : 'File hidden from the client.');
    }

    public function download(Request $request, Project $project, PortalFile $file)
    {
        $this->authorizeProject($request, $project);
        abort_unless($file->project_id === $project->id, 404);

        return Storage::disk('local')->download($file->path, $file->original_name);
    }
}
