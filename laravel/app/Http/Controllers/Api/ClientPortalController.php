<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Signed-in client area: view and submit service requests. */
class ClientPortalController extends Controller
{
    private function client(Request $request): User
    {
        $user = $request->user();
        abort_unless($user, 401, 'Unauthenticated.');
        abort_unless($user->isActive(), 403, 'This account is not active.');
        abort_unless($user->isClient(), 403, 'Only client accounts can request services.');

        return $user;
    }

    private function row(ServiceRequest $request): array
    {
        return [
            'id' => $request->id,
            'service' => $request->service,
            'title' => $request->title,
            'message' => $request->message,
            'budget' => $request->budget,
            'timeline' => $request->timeline,
            'status' => $request->status,
            'createdAt' => $request->created_at->toIso8601String(),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $user = $this->client($request);

        return response()->json([
            'data' => ServiceRequest::where('user_id', $user->id)->latest('id')->limit(100)->get()
                ->map(fn (ServiceRequest $item) => $this->row($item))->all(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->client($request);

        $data = $request->validate([
            'service' => ['required', 'string', 'max:160'],
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'message' => ['required', 'string', 'min:20', 'max:5000'],
            'budget' => ['nullable', 'string', 'max:80'],
            'timeline' => ['nullable', 'string', 'max:120'],
        ]);

        $item = ServiceRequest::create([
            'user_id' => $user->id,
            'client_id' => $user->client_id,
            'service' => $data['service'],
            'title' => $data['title'],
            'message' => $data['message'],
            'budget' => $data['budget'] ?? null,
            'timeline' => $data['timeline'] ?? null,
            'ip' => $request->ip(),
        ]);
        Audit::log('service_request.created', $item, ['service' => $item->service]);

        return response()->json($this->row($item->fresh()), 201);
    }
}
