<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invitation;
use App\Models\User;
use App\Services\AccountService;
use App\Support\Access;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    public function __construct(private AccountService $accounts) {}

    public function index(Request $request)
    {
        return view('clients.index', [
            'clients' => Client::withCount('contacts', 'projects')
                ->when($request->query('q'), fn ($q, $t) => $q->where('name', 'like', "%{$t}%"))
                ->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    public function store(Request $request)
    {
        $client = Client::create($this->validated($request, new Client));
        Audit::log('client.created', $client);

        return redirect()->route('clients.show', $client)->with('status', 'Client added. Now invite their people.');
    }

    public function show(Request $request, Client $client, Access $access)
    {
        return view('clients.show', [
            'client' => $client->load(['contacts' => fn ($q) => $q->orderBy('name')]),
            // Only projects this member of staff may see are named here.
            'projects' => $access->constrain($client->projects()->getQuery(), $request->user(), 'projects.view')->orderBy('name')->get(),
            'canManage' => $access->can($request->user(), 'clients.manage'),
        ]);
    }

    public function update(Request $request, Client $client)
    {
        $client->update($this->validated($request, $client) + ['portal_enabled' => $request->boolean('portal_enabled')]);

        if (! $client->portal_enabled) {
            $client->contacts->each(fn (User $user) => $this->accounts->revokeSessions($user));
        }

        Audit::log('client.updated', $client, ['portal_enabled' => $client->portal_enabled]);

        return back()->with('status', 'Client saved.');
    }

    public function invite(Request $request, Client $client)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            // A staff address can never become a client account, or the reverse.
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
        ]);
        abort_unless($client->portal_enabled, 422, 'Switch the portal on for this client first.');

        $link = DB::transaction(function () use ($data, $client, $request) {
            $user = new User($data + ['password' => bin2hex(random_bytes(32)), 'status' => 'invited']);
            $user->forceFill(['type' => 'client', 'client_id' => $client->id])->save();
            Audit::log('client.contact_invited', $user, ['client_id' => $client->id]);

            return Invitation::issue($user, $request->user()->id);
        });

        return back()->with('invite_link', $link);
    }

    public function contact(Request $request, Client $client, User $user)
    {
        abort_unless($user->isClient() && $user->client_id === $client->id, 404);
        $data = $request->validate(['action' => ['required', Rule::in(['suspend', 'reactivate', 'invite'])]]);

        if ($data['action'] === 'suspend') {
            $this->accounts->suspend($user);
        } elseif ($data['action'] === 'reactivate') {
            abort_unless($user->status === 'suspended', 422);
            $user->update(['status' => $user->last_login_at ? 'active' : 'invited']);
            Audit::log('user.reactivated', $user);
        } else {
            abort_unless($user->status === 'invited', 422, 'This person has already joined.');
            Audit::log('client.contact_invited', $user);

            return back()->with('invite_link', Invitation::issue($user, $request->user()->id));
        }

        return back()->with('status', 'Contact updated.');
    }

    private function validated(Request $request, Client $client): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160', Rule::unique('clients')->ignore($client->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);
    }
}
