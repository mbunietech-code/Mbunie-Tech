<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\User;
use App\Services\SiteContent;
use App\Support\Notify;
use Illuminate\Http\Request;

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
}
