<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\ContentVersion;
use App\Models\Employee;
use App\Models\IdeaSubmission;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\SharedFile;
use App\Models\SiteSection;
use App\Models\User;
use App\Services\AccountService;
use App\Services\SiteContent;
use App\Notifications\BookingUpdate;
use App\Support\Access;
use App\Support\Audit;
use App\Support\Instagram;
use App\Support\Mailer;
use App\Support\Csv;
use App\Support\SsoLogout;
use App\Support\SsoToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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

    /** Sign in with a short-lived token issued by MbunieEduHub (admin / super_admin). */
    public function ssoLogin(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:4096']]);
        $claims = SsoToken::verify($data['token'], 'admin');
        if (! $claims || ! in_array($claims['role'], ['admin', 'super_admin'], true)) {
            throw ValidationException::withMessages(['token' => 'This sign-in link is invalid or has expired.']);
        }
        if (! Cache::add('sso-used:'.hash('sha256', $claims['jti']), 1, 300)) {
            throw ValidationException::withMessages(['token' => 'This sign-in link has already been used.']);
        }

        $email = strtolower(trim((string) $claims['sub']));
        $user = User::where('email', $email)->first();
        if ($user) {
            abort_unless($user->isActive() && $user->isStaff(), 403, 'This account cannot sign in to the dashboard.');
        } else {
            $role = Role::where('slug', 'system-administrator')->first();
            $user = User::create([
                'name' => (string) ($claims['name'] ?: $email),
                'email' => $email,
                'password' => bin2hex(random_bytes(24)),
                'status' => 'active',
                'last_login_at' => now(),
            ]);
            if ($role) {
                $user->roles()->syncWithoutDetaching([$role->id]);
            }
            Employee::create([
                'user_id' => $user->id,
                'employee_no' => 'U-'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
                'employment_status' => 'onboarding',
            ]);
        }

        Auth::login($user, false);
        $request->session()->regenerate();
        $request->session()->put('sso_login', true);
        $user->update(['last_login_at' => now()]);
        Audit::log('auth.sso_login', $user, ['issuer' => SsoToken::ISSUER]);

        return response()->json(['user' => $this->profile($user->fresh())]);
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

    public function logout(Request $request): JsonResponse
    {
        $fromSso = (bool) $request->session()->get('sso_login', false);
        Audit::log('auth.logout', $request->user());
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['logout_url' => $fromSso ? SsoLogout::url('/admin/login') : null]);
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
                'newBookings' => $canMessages ? Booking::where('status', 'new')->count() : 0,
                'newIdeas' => $canMessages ? IdeaSubmission::where('status', 'new')->count() : 0,
                'services' => count($site['services']['items'] ?? []),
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
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->whereLike('name', "%{$t}%")->orWhereLike('email', "%{$t}%")->orWhereLike('message', "%{$t}%")))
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
        Audit::log('messages.exported', null, ['rows' => $this->filteredMessages($request)->count()]);
        // Read in batches so a large export does not load every row into memory.
        $messages = $this->filteredMessages($request)->lazy(500);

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

    // ---- Instagram -------------------------------------------------------

    private function instagramState(?string $error = null): JsonResponse
    {
        return response()->json(['connected' => Instagram::configured(), 'error' => $error, 'data' => Instagram::snapshot()]);
    }

    public function instagram(): JsonResponse
    {
        // Works without the scheduler too: an old reading is renewed when someone looks.
        return $this->instagramState(Instagram::configured() && Instagram::stale() ? Instagram::sync() : null);
    }

    public function refreshInstagram(): JsonResponse
    {
        return $this->instagramState(Instagram::sync());
    }

    // ---- Consultation bookings -------------------------------------------

    private function booking(Booking $b): array
    {
        return [
            'id' => $b->id, 'name' => $b->name, 'email' => $b->email, 'phone' => $b->phone, 'topic' => $b->topic,
            'message' => $b->message, 'startsAt' => $b->starts_at->format('Y-m-d H:i'), 'status' => $b->status,
            'notes' => $b->notes, 'createdAt' => $b->created_at->toIso8601String(),
        ];
    }

    public function bookings(Request $request): JsonResponse
    {
        $query = Booking::query()
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->whereLike('name', "%{$t}%")->orWhereLike('email', "%{$t}%")->orWhereLike('topic', "%{$t}%")))
            ->orderByDesc('starts_at');

        return $this->paged($query->paginate(20), fn ($b) => $this->booking($b));
    }

    public function updateBooking(Request $request, Booking $booking): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(Booking::STATUSES)], 'notes' => ['nullable', 'string', 'max:5000']]);
        $changed = $booking->status !== $data['status'];

        try {
            // A cancelled booking frees its time; any other status holds it.
            $booking->update($data + [
                'slot_key' => $data['status'] === 'cancelled' ? null : $booking->starts_at->format('Y-m-d H:i'),
                'handled_by' => $request->user()->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['status' => 'Someone else has booked that time since it was cancelled.']);
        }
        Audit::log('booking.updated', $booking, ['status' => $data['status']]);

        if ($changed && in_array($data['status'], ['confirmed', 'cancelled'], true) && Mailer::configured()) {
            Mailer::attempt(fn () => Notification::route('mail', $booking->email)->notify(new BookingUpdate($booking)));
        }

        return response()->json($this->booking($booking->fresh()));
    }

    // ---- Idea submissions ------------------------------------------------

    private function idea(IdeaSubmission $i): array
    {
        return [
            'id' => $i->id, 'name' => $i->name, 'email' => $i->email, 'phone' => $i->phone, 'category' => $i->category,
            'title' => $i->title, 'description' => $i->description, 'status' => $i->status, 'notes' => $i->notes,
            'attachmentName' => $i->attachment_name, 'createdAt' => $i->created_at->toIso8601String(),
        ];
    }

    private function filteredIdeas(Request $request)
    {
        return IdeaSubmission::query()
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s), fn ($q) => $q->where('status', '!=', 'spam'))
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->whereLike('name', "%{$t}%")->orWhereLike('email', "%{$t}%")->orWhereLike('category', "%{$t}%")->orWhereLike('title', "%{$t}%")->orWhereLike('description', "%{$t}%")))
            ->latest('id');
    }

    public function ideas(Request $request): JsonResponse
    {
        return $this->paged($this->filteredIdeas($request)->paginate(20), fn ($i) => $this->idea($i));
    }

    public function updateIdea(Request $request, IdeaSubmission $idea): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(IdeaSubmission::STATUSES)], 'notes' => ['nullable', 'string', 'max:5000']]);
        $idea->update($data + ['handled_by' => $request->user()->id]);
        Audit::log('idea.updated', $idea, ['status' => $data['status']]);

        return response()->json($this->idea($idea->fresh()));
    }

    public function ideaAttachment(IdeaSubmission $idea)
    {
        abort_unless($idea->attachment_path && Storage::disk('local')->exists($idea->attachment_path), 404, 'File not found.');
        Audit::log('idea.attachment_downloaded', $idea);

        return Storage::disk('local')->download($idea->attachment_path, $idea->attachment_name ?: 'attachment');
    }

    // ---- Client service requests -----------------------------------------

    private function serviceRequestRow(ServiceRequest $r): array
    {
        $r->loadMissing(['user:id,name,email,client_id', 'client:id,name,phone']);

        return [
            'id' => $r->id,
            'name' => $r->user?->name,
            'email' => $r->user?->email,
            'company' => $r->client?->name,
            'phone' => $r->client?->phone,
            'service' => $r->service,
            'title' => $r->title,
            'message' => $r->message,
            'budget' => $r->budget,
            'timeline' => $r->timeline,
            'status' => $r->status,
            'notes' => $r->notes,
            'createdAt' => $r->created_at->toIso8601String(),
        ];
    }

    public function serviceRequests(Request $request): JsonResponse
    {
        $query = ServiceRequest::with(['user:id,name,email,client_id', 'client:id,name,phone'])
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s), fn ($q) => $q->where('status', '!=', 'spam'))
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->whereLike('title', "%{$t}%")->orWhereLike('service', "%{$t}%")->orWhereLike('message', "%{$t}%")
                ->orWhereHas('user', fn ($u) => $u->whereLike('name', "%{$t}%")->orWhereLike('email', "%{$t}%"))))
            ->latest('id');

        return $this->paged($query->paginate(20), fn ($r) => $this->serviceRequestRow($r));
    }

    public function updateServiceRequest(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(ServiceRequest::STATUSES)], 'notes' => ['nullable', 'string', 'max:5000']]);
        $serviceRequest->update($data + ['handled_by' => $request->user()->id]);
        Audit::log('service_request.updated', $serviceRequest, ['status' => $data['status']]);

        return response()->json($this->serviceRequestRow($serviceRequest->fresh()));
    }

    // ---- Admin file sharing ----------------------------------------------

    private function sharedFile(SharedFile $file): array
    {
        $file->loadMissing(['uploader:id,name', 'recipient:id,name']);

        return [
            'id' => $file->id,
            'title' => $file->title,
            'note' => $file->note,
            'fileName' => $file->original_name,
            'mime' => $file->mime,
            'size' => $file->size,
            'sharedById' => $file->user_id,
            'sharedBy' => $file->uploader?->name,
            'recipientId' => $file->recipient_id,
            'recipientName' => $file->recipient?->name,
            'createdAt' => $file->created_at->toIso8601String(),
        ];
    }

    private function visibleFiles(Request $request)
    {
        $userId = $request->user()->id;

        return SharedFile::with(['uploader:id,name', 'recipient:id,name'])
            ->where(fn ($q) => $q->whereNull('recipient_id')->orWhere('recipient_id', $userId)->orWhere('user_id', $userId))
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->whereLike('title', "%{$t}%")->orWhereLike('note', "%{$t}%")->orWhereLike('original_name', "%{$t}%")))
            ->latest('id');
    }

    private function authorizeSharedFile(Request $request, SharedFile $file): void
    {
        $userId = $request->user()->id;
        abort_unless($file->recipient_id === null || $file->recipient_id === $userId || $file->user_id === $userId, 403, 'You do not have access to this file.');
    }

    public function files(Request $request): JsonResponse
    {
        return $this->paged($this->visibleFiles($request)->paginate(20), fn ($f) => $this->sharedFile($f));
    }

    public function fileRecipients(): JsonResponse
    {
        return response()->json([
            'data' => User::staff()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'email'])
                ->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email])->all(),
        ]);
    }

    /** Short-lived SSO URL that opens the Django file sharing dashboard. */
    public function sharedFileSso(Request $request): JsonResponse
    {
        $user = $request->user();
        $roles = $user->roles()->pluck('slug')->all();
        $role = (in_array('system-administrator', $roles, true) || in_array('managing-director', $roles, true))
            ? 'super_admin'
            : 'staff_member';
        $token = SsoToken::issue('files', ['sub' => $user->email, 'name' => $user->name, 'role' => $role]);
        $url = (string) config('services.sso.files_url');
        $separator = str_contains($url, '?') ? '&' : '?';

        return response()->json(['url' => $url.$separator.'token='.urlencode($token)]);
    }

    public function shareFile(Request $request): JsonResponse
    {
        $allowed = 'pdf,doc,docx,xls,xlsx,ppt,pptx,csv,txt,png,jpg,jpeg,webp,zip';
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'note' => ['nullable', 'string', 'max:1000'],
            'recipient_id' => ['nullable', 'integer', 'exists:users,id'],
            'file' => ['required', 'file', 'max:20480', 'mimes:'.$allowed, 'extensions:'.$allowed],
        ], ['file.*' => 'Choose a supported file up to 20 MB.']);

        if (! empty($data['recipient_id'])) {
            $recipient = User::staff()->where('status', 'active')->find($data['recipient_id']);
            abort_unless($recipient, 422, 'Choose an active staff account.');
        }

        $file = $request->file('file');
        $path = $file->store('shared-files', 'local');
        $shared = SharedFile::create([
            'user_id' => $request->user()->id,
            'recipient_id' => $data['recipient_id'] ?? null,
            'title' => $data['title'],
            'note' => $data['note'] ?? null,
            'path' => $path,
            'original_name' => Str::limit(str_replace(["\r", "\n", "\0"], '', $file->getClientOriginalName()), 180, ''),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);
        Audit::log('file.shared', $shared, ['name' => $shared->original_name, 'recipient' => $shared->recipient_id]);

        return response()->json($this->sharedFile($shared), 201);
    }

    public function downloadSharedFile(Request $request, SharedFile $file)
    {
        $this->authorizeSharedFile($request, $file);
        abort_unless($file->path && Storage::disk('local')->exists($file->path), 404, 'File not found.');
        Audit::log('file.downloaded', $file);

        return Storage::disk('local')->download($file->path, $file->original_name);
    }

    public function deleteSharedFile(Request $request, SharedFile $file): Response
    {
        abort_unless($file->user_id === $request->user()->id, 403, 'Only the person who shared this file can remove it.');
        Audit::log('file.deleted', $file, ['name' => $file->original_name]);
        Storage::disk('local')->delete($file->path);
        $file->delete();

        return response()->noContent();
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
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->whereLike('name', "%{$t}%")->orWhereLike('email', "%{$t}%")))
            ->orderBy('name')->paginate(20);

        return $this->paged($users, fn ($u) => $this->account($u));
    }

    /** People who registered on the website or signed in through EduHub as clients. */
    public function clients(Request $request): JsonResponse
    {
        $clients = User::where('type', 'client')->with('client')
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->whereLike('name', "%{$t}%")->orWhereLike('email', "%{$t}%")))
            ->latest('id')->paginate(20);

        return response()->json([
            ...$this->paged($clients, fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'company' => $u->client?->name,
                'phone' => $u->client?->phone,
                'registeredAt' => $u->created_at?->toIso8601String(),
                'lastLoginAt' => $u->last_login_at?->toIso8601String(),
            ])->getData(true),
            'stats' => [
                'total' => User::where('type', 'client')->count(),
                'newThisMonth' => User::where('type', 'client')->where('created_at', '>=', now()->subDays(30))->count(),
                'activeThisMonth' => User::where('type', 'client')->where('last_login_at', '>=', now()->subDays(30))->count(),
            ],
        ]);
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
