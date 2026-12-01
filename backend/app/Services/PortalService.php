<?php

namespace App\Services;

use App\Models\Deliverable;
use App\Models\Project;
use App\Models\User;
use App\Support\Audit;
use App\Support\Notify;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PortalService
{
    public const UPLOAD_TYPES = 'pdf,png,jpg,jpeg,webp,gif,txt,csv,doc,docx,xls,xlsx,ppt,pptx,zip';

    /**
     * The single rule for what a client may open: their own company's project,
     * deliberately shared, not archived.
     */
    public static function visibleTo(User $user)
    {
        return Project::query()
            ->where('client_id', $user->isClient() ? $user->client_id : null)
            ->whereNotNull('client_id')
            ->where('portal_visible', true)
            ->whereNull('archived_at');
    }

    /** Tell the client's people, only while the project is actually shared. */
    public function notifyClient(Project $project, string $message): void
    {
        if ($project->client_id && $project->portal_visible && ! $project->archived_at) {
            Notify::send(
                User::where('type', 'client')->where('client_id', $project->client_id)->where('status', 'active')->get(),
                $message,
                route('portal.project', $project, false),
            );
        }
    }

    public function notifyTeam(Project $project, string $message): void
    {
        Notify::send([$project->manager], $message, route('projects.portal', $project, false));
    }

    public function decide(Deliverable $deliverable, User $client, string $decision, ?string $comment): void
    {
        if ($decision === 'changes_requested' && blank($comment)) {
            throw ValidationException::withMessages(['comment' => 'Tell us what needs to change.']);
        }

        DB::transaction(function () use ($deliverable, $client, $decision, $comment) {
            $deliverable = Deliverable::lockForUpdate()->findOrFail($deliverable->id);

            if ($deliverable->status !== 'awaiting_client') {
                throw ValidationException::withMessages(['decision' => 'This has already been answered.']);
            }

            $deliverable->update(['status' => $decision]);
            $deliverable->decisions()->create([
                'user_id' => $client->id, 'revision' => $deliverable->revision, 'decision' => $decision, 'comment' => $comment,
            ]);
            Audit::log('deliverable.'.$decision, $deliverable, ['revision' => $deliverable->revision]);
        });

        $this->notifyTeam($deliverable->project, "{$client->name} ".($decision === 'accepted' ? 'accepted' : 'asked for changes to')." \"{$deliverable->title}\".");
    }

    /** Stored on the private disk; only reachable through a checked download. */
    public function storeFile(Project $project, User $user, UploadedFile $file, bool $shared)
    {
        $record = $project->portalFiles()->create([
            'user_id' => $user->id,
            'path' => $file->store("portal/{$project->id}", 'local'),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 200),
            'size' => $file->getSize(),
            'shared' => $shared,
        ]);
        Audit::log('portal.file_added', $project, ['name' => $record->original_name, 'shared' => $shared]);

        return $record;
    }

    public static function fileRules(): array
    {
        return ['required', 'file', 'max:10240', 'mimes:'.self::UPLOAD_TYPES, 'extensions:'.self::UPLOAD_TYPES];
    }
}
