<?php

namespace App\Http\Controllers;

use App\Models\ApprovalRequest;
use App\Models\ContactMessage;
use App\Models\Employee;
use App\Models\ExpenseClaim;
use App\Models\LeaveRequest;
use App\Models\Project;
use App\Models\Task;
use App\Services\ApprovalEngine;
use App\Support\Access;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class HomeController extends Controller
{
    public function dashboard(Request $request, Access $access, ApprovalEngine $engine)
    {
        $user = $request->user();
        $open = fn () => Task::query()->whereNotIn('status', ['done', 'cancelled']);

        $mine = $open()->where('assignee_id', $user->id);
        $stats = [
            ['My open tasks', (clone $mine)->count(), route('tasks.index', ['mine' => 1])],
            ['My overdue tasks', (clone $mine)->whereDate('due_on', '<', today())->count(), route('tasks.index', ['mine' => 1, 'overdue' => 1])],
            ['Waiting for my review', Task::where('status', 'in_review')->where('reviewer_id', $user->id)->count(), route('tasks.index', ['review' => 1])],
            ['Approvals waiting for me', $this->inbox($user, $engine)->count(), route('approvals.index')],
        ];

        // Each wider card appears only with a permission that reaches beyond oneself.
        $wide = fn (string $ability) => array_intersect($access->scopes($user, $ability), ['team', 'department', 'project', 'company']) !== [];

        if ($wide('projects.view')) {
            $projects = fn () => $access->constrain(Project::query()->whereNull('archived_at'), $user, 'projects.view');
            $stats[] = ['Active projects', $projects()->where('status', 'active')->count(), route('projects.index', ['status' => 'active'])];
            $stats[] = ['Overdue projects', $projects()->whereNotIn('status', ['completed', 'cancelled'])->whereDate('due_on', '<', today())->count(), route('projects.index')];
            $stats[] = ['Projects at risk', $projects()->whereIn('health', ['at_risk', 'off_track'])->whereNotIn('status', ['completed', 'cancelled'])->count(), route('projects.index')];
        }

        if ($wide('employees.view')) {
            $stats[] = ['Employees', $access->constrain(Employee::query()->where('employment_status', '!=', 'offboarded'), $user, 'employees.view')->count(), route('employees.index')];
        }

        if ($wide('leave.view')) {
            $stats[] = ['On leave today', $access->constrain(LeaveRequest::query(), $user, 'leave.view')->where('status', 'approved')
                ->whereDate('start_on', '<=', today())->whereDate('end_on', '>=', today())->count(), route('leave.index')];
        }

        if ($access->can($user, 'expenses.pay')) {
            $stats[] = ['Approved claims awaiting payment', $access->constrain(ExpenseClaim::query(), $user, 'expenses.pay')->where('status', 'approved')->count(), route('expenses.index', ['status' => 'approved'])];
        }

        if ($access->can($user, 'messages.view')) {
            $stats[] = ['New website messages', ContactMessage::where('status', 'new')->count(), route('messages.index', ['status' => 'new'])];
        }

        if ($access->can($user, 'users.manage')) {
            $stats[] = ['Pending invitations', DB::table('users')->where('type', 'staff')->where('status', 'invited')->count(), route('users.index')];
            $stats[] = ['Approvals with setup problems', ApprovalRequest::where('status', 'config_issue')->count(), route('approvals.index')];
            $stats[] = ['Failed background jobs', DB::table('failed_jobs')->count(), route('audit.index')];
        }

        return view('dashboard', [
            'stats' => $stats,
            'tasks' => $mine->with('project')->orderByRaw('due_on IS NULL')->orderBy('due_on')->limit(8)->get(),
        ]);
    }

    private function inbox($user, ApprovalEngine $engine)
    {
        return ApprovalRequest::with('requester')->where('status', 'pending')->latest()->get()
            ->filter(fn ($r) => $engine->pendingFor($r, $user) !== null);
    }

    public function search(Request $request, Access $access)
    {
        $term = trim((string) $request->query('q'));
        $user = $request->user();
        $results = [];

        if (mb_strlen($term) >= 2) {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $match = fn ($q, string $column) => $q->whereRaw("{$column} LIKE ? ESCAPE '\\'", [$like]);

            $results['Projects'] = $access->constrain(Project::query(), $user, 'projects.view')
                ->where(fn ($q) => $match($q, 'name'))->limit(10)->get()
                ->map(fn ($p) => [$p->name, route('projects.show', $p)]);
            $results['Tasks'] = $access->constrain(Task::query(), $user, 'tasks.view')
                ->where(fn ($q) => $match($q, 'title'))->limit(10)->get()
                ->map(fn ($t) => [$t->title, route('tasks.show', $t)]);
            $results['People'] = $access->constrain(Employee::query(), $user, 'employees.view')
                ->whereHas('user', fn ($q) => $match($q, 'name'))->with('user')->limit(10)->get()
                ->map(fn ($e) => [$e->user->name, route('employees.show', $e)]);
        }

        return view('search', ['term' => $term, 'results' => $results]);
    }

    public function notifications(Request $request)
    {
        return view('notifications', ['items' => $request->user()->notifications()->paginate(20)]);
    }

    public function openNotification(Request $request, string $id)
    {
        $item = $request->user()->notifications()->findOrFail($id);
        $item->markAsRead();

        // Only in-app paths are followed.
        $url = $item->data['url'] ?? '/';

        return redirect(str_starts_with($url, '/') && ! str_starts_with($url, '//') ? $url : '/dashboard');
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }

    public function profile(Request $request)
    {
        return view('profile', [
            'user' => $request->user()->load('employee.department', 'employee.position', 'employee.manager', 'roles'),
            'sessions' => DB::table('sessions')->where('user_id', $request->user()->id)->orderByDesc('last_activity')->get(),
        ]);
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        $request->user()->update(['password' => $data['password']]);
        $this->dropOtherSessions($request);
        Audit::log('auth.password_changed', $request->user());

        return back()->with('status', 'Password changed. Other sessions were signed out.');
    }

    public function revokeSessions(Request $request)
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        $this->dropOtherSessions($request);
        $request->user()->forceFill(['remember_token' => null])->save();
        Audit::log('auth.sessions_revoked', $request->user());

        return back()->with('status', 'Other sessions were signed out.');
    }

    private function dropOtherSessions(Request $request): void
    {
        DB::table('sessions')->where('user_id', $request->user()->id)->where('id', '!=', $request->session()->getId())->delete();
    }
}
