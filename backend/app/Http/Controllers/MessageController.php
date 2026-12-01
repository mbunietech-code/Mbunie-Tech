<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Support\Access;
use App\Support\Audit;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MessageController extends Controller
{
    private function filtered(Request $request)
    {
        return ContactMessage::query()
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s), fn ($q) => $q->where('status', '!=', 'spam'))
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")->orWhere('message', 'like', "%{$t}%")))
            ->latest('id');
    }

    public function index(Request $request)
    {
        return view('messages.index', ['messages' => $this->filtered($request)->paginate(20)->withQueryString()]);
    }

    public function export(Request $request, Access $access)
    {
        $access->authorize($request->user(), 'messages.manage');
        $messages = $this->filtered($request)->get();
        Audit::log('messages.exported', null, ['rows' => $messages->count()]);

        return Csv::download('website-messages.csv', ['Received', 'Name', 'Email', 'Service', 'Status', 'Message'], $messages->map(fn ($m) => [
            $m->created_at->toDateTimeString(), $m->name, $m->email, $m->service, $m->status, $m->message,
        ]));
    }

    public function show(Request $request, ContactMessage $message, Access $access)
    {
        return view('messages.show', ['message' => $message->load('handler'), 'canManage' => $access->can($request->user(), 'messages.manage')]);
    }

    public function update(Request $request, ContactMessage $message)
    {
        $data = $request->validate(['status' => ['required', Rule::in(ContactMessage::STATUSES)], 'notes' => ['nullable', 'string', 'max:5000']]);
        $message->update($data + ['handled_by' => $request->user()->id]);
        Audit::log('message.updated', $message, ['status' => $data['status']]);

        return back()->with('status', 'Saved.');
    }
}
