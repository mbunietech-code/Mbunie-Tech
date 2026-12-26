<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\IdeaSubmission;
use App\Models\JobApplication;
use App\Models\User;
use App\Services\SiteContent;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** The only endpoints the public website may call. No sign-in, no internal data. */
class PublicSiteController extends Controller
{
    public function content(Request $request, SiteContent $content)
    {
        $data = $content->all();
        // Unpublished products must not leave the server.
        $data['products']['items'] = array_values(array_filter($data['products']['items'], fn ($p) => $p['published']));

        $response = response()->json($data)->header('Cache-Control', 'no-cache, public');
        $response->setEtag(md5($response->getContent()));
        $response->isNotModified($request);

        return $response;
    }

    public function contact(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'email', 'max:190'],
            'service' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'min:20', 'max:2000'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:200'],
        ]);

        // The hidden "website" field is only ever filled by bots.
        if (blank($data['website'] ?? null)) {
            $message = ContactMessage::create(collect($data)->only('name', 'email', 'service', 'message')->all() + ['ip' => $request->ip()]);

            $readers = User::where('status', 'active')
                ->whereHas('roles.permissions', fn ($q) => $q->where('permission', 'messages.view'))->get();
            Notify::send($readers, "New website message from {$message->name}.", route('messages.show', $message, false));
        }

        return response()->json(['received' => true], 201);
    }

    public function apply(Request $request, SiteContent $content)
    {
        abort_unless((bool) ($content->get('careers')['enabled'] ?? false), 404, 'Applications are closed.');

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', 'string', 'max:120'],
            'portfolio' => ['nullable', 'url:http,https', 'max:255'],
            'message' => ['required', 'string', 'min:20', 'max:3000'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:200'],
            'cv' => ['required', 'file', 'mimes:pdf,doc,docx', 'extensions:pdf,doc,docx', 'max:5120'],
        ], [
            'cv.*' => 'Upload your CV as a PDF, DOC or DOCX file up to 5 MB.',
        ]);

        // The hidden "website" field is only ever filled by bots.
        if (blank($data['website'] ?? null)) {
            $file = $request->file('cv');
            $path = $file->store('applications', 'local');
            $application = JobApplication::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'role' => $data['role'],
                'portfolio' => $data['portfolio'] ?? null,
                'message' => $data['message'],
                'cv_path' => $path,
                'cv_name' => Str::limit(str_replace(["\r", "\n", "\0"], '', $file->getClientOriginalName()), 180, ''),
                'ip' => $request->ip(),
            ]);

            $this->notifyInbox("New job application from {$application->name}.", '/admin/applications');
        }

        return response()->json(['received' => true], 201);
    }

    public function submitIdea(Request $request, SiteContent $content)
    {
        abort_unless((bool) ($content->get('ideas')['enabled'] ?? false), 404, 'Idea submissions are closed.');

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'category' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'description' => ['required', 'string', 'min:30', 'max:5000'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:200'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp,doc,docx', 'extensions:pdf,png,jpg,jpeg,webp,doc,docx', 'max:5120'],
        ], [
            'attachment.*' => 'Upload a PDF, image (PNG, JPG, WebP) or Word document up to 5 MB.',
        ]);

        if (blank($data['website'] ?? null)) {
            $path = null;
            $name = null;
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $path = $file->store('ideas', 'local');
                $name = Str::limit(str_replace(["\r", "\n", "\0"], '', $file->getClientOriginalName()), 180, '');
            }

            $idea = IdeaSubmission::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'category' => $data['category'],
                'title' => $data['title'],
                'description' => $data['description'],
                'attachment_path' => $path,
                'attachment_name' => $name,
                'ip' => $request->ip(),
            ]);

            $this->notifyInbox("New idea submitted by {$idea->name}.", '/admin/ideas');
        }

        return response()->json(['received' => true], 201);
    }

    private function notifyInbox(string $message, string $url): void
    {
        $readers = User::where('status', 'active')
            ->whereHas('roles.permissions', fn ($q) => $q->where('permission', 'messages.view'))->get();
        Notify::send($readers, $message, $url);
    }
}
