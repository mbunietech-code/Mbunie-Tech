<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectPortalController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\WebsiteController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.attempt');
    Route::get('forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('forgot-password', [AuthController::class, 'sendReset'])->middleware('throttle:4,1')->name('password.email');
    Route::get('reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('reset-password', [AuthController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
});

Route::get('invitation/{token}', [AuthController::class, 'showInvitation'])->middleware('throttle:20,1')->name('invitation.show');
Route::post('invitation/{token}', [AuthController::class, 'acceptInvitation'])->middleware('throttle:6,1')->name('invitation.accept');

Route::middleware('auth')->post('logout', [AuthController::class, 'logout'])->name('logout');

// The client portal. Nothing here reads internal records.
Route::middleware(['auth', 'client'])->prefix('portal')->name('portal.')->group(function () {
    Route::controller(PortalController::class)->group(function () {
        Route::get('/', 'home')->name('home');
        Route::get('notifications', 'notifications')->name('notifications');
        Route::post('notifications/{id}', 'openNotification')->name('notifications.open');
        Route::get('account', 'account')->name('account');
        Route::get('projects/{project}', 'project')->whereNumber('project')->name('project');
        Route::post('projects/{project}/deliverables/{deliverable}', 'decide')->whereNumber('project')->name('decide');
        Route::post('projects/{project}/messages', 'message')->whereNumber('project')->middleware('throttle:20,1')->name('message');
        Route::post('projects/{project}/files', 'upload')->whereNumber('project')->middleware('throttle:10,1')->name('upload');
        Route::get('projects/{project}/files/{file}', 'download')->whereNumber('project')->name('download');
    });
    Route::put('account/password', [HomeController::class, 'password'])->middleware('throttle:6,1')->name('password');
    Route::post('account/sessions', [HomeController::class, 'revokeSessions'])->middleware('throttle:6,1')->name('sessions');
});

// Everything below is internal.
Route::middleware(['auth', 'staff'])->group(function () {

    Route::controller(ClientController::class)->prefix('clients')->group(function () {
        Route::get('/', 'index')->middleware('perm:clients.view')->name('clients.index');
        Route::get('{client}', 'show')->middleware('perm:clients.view')->name('clients.show');
        Route::middleware('perm:clients.manage')->group(function () {
            Route::post('/', 'store')->name('clients.store');
            Route::put('{client}', 'update')->name('clients.update');
            Route::post('{client}/contacts', 'invite')->name('clients.invite');
            Route::put('{client}/contacts/{user}', 'contact')->name('clients.contact');
        });
    });

    Route::controller(ProjectPortalController::class)->prefix('projects/{project}/portal')->group(function () {
        Route::get('/', 'show')->name('projects.portal');
        Route::put('/', 'settings')->name('projects.portal.settings');
        Route::post('updates', 'addUpdate')->name('projects.portal.updates');
        Route::post('updates/{update}', 'toggleUpdate')->name('projects.portal.updates.toggle');
        Route::post('deliverables', 'addDeliverable')->name('projects.portal.deliverables');
        Route::post('deliverables/{deliverable}/submit', 'submitDeliverable')->name('projects.portal.deliverables.submit');
        Route::post('messages', 'message')->name('projects.portal.messages');
        Route::post('files', 'upload')->middleware('throttle:20,1')->name('projects.portal.files');
        Route::post('files/{file}/toggle', 'toggleFile')->name('projects.portal.files.toggle');
        Route::get('files/{file}', 'download')->name('projects.portal.files.download');
    });

    Route::get('dashboard', [HomeController::class, 'dashboard'])->name('dashboard');
    Route::get('search', [HomeController::class, 'search'])->name('search');
    Route::get('notifications', [HomeController::class, 'notifications'])->name('notifications');
    Route::post('notifications/read-all', [HomeController::class, 'readAll'])->name('notifications.readAll');
    Route::post('notifications/{id}', [HomeController::class, 'openNotification'])->name('notifications.open');
    Route::get('profile', [HomeController::class, 'profile'])->name('profile');
    Route::put('profile/password', [HomeController::class, 'password'])->middleware('throttle:6,1')->name('profile.password');
    Route::post('profile/sessions/revoke', [HomeController::class, 'revokeSessions'])->middleware('throttle:6,1')->name('profile.sessions');

    Route::controller(EmployeeController::class)->group(function () {
        Route::get('employees', 'index')->middleware('perm:employees.view')->name('employees.index');
        Route::get('employees/create', 'create')->middleware('perm:employees.create')->name('employees.create');
        Route::post('employees', 'store')->middleware('perm:employees.create')->name('employees.store');
        Route::get('employees/{employee}', 'show')->name('employees.show');
        Route::get('employees/{employee}/edit', 'edit')->name('employees.edit');
        Route::put('employees/{employee}', 'update')->name('employees.update');
        Route::post('employees/{employee}/invite', 'invite')->middleware('perm:employees.create')->name('employees.invite');
        Route::post('employees/{employee}/offboard', 'offboard')->name('employees.offboard');
    });

    Route::controller(DepartmentController::class)->group(function () {
        Route::get('departments', 'index')->middleware('perm:departments.view')->name('departments.index');
        Route::post('departments', 'store')->middleware('perm:departments.manage')->name('departments.store');
        Route::put('departments/{department}', 'update')->name('departments.update');
        Route::post('departments/{department}/positions', 'position')->name('departments.positions');
    });

    Route::controller(ProjectController::class)->group(function () {
        Route::get('projects', 'index')->middleware('perm:projects.view')->name('projects.index');
        Route::get('projects/export', 'export')->middleware('perm:projects.export')->name('projects.export');
        Route::get('projects/create', 'create')->middleware('perm:projects.create')->name('projects.create');
        Route::post('projects', 'store')->middleware('perm:projects.create')->name('projects.store');
        Route::get('projects/{project}', 'show')->name('projects.show');
        Route::get('projects/{project}/edit', 'edit')->name('projects.edit');
        Route::put('projects/{project}', 'update')->name('projects.update');
        Route::put('projects/{project}/members', 'members')->name('projects.members');
        Route::post('projects/{project}/archive', 'archive')->name('projects.archive');
    });

    Route::controller(TaskController::class)->group(function () {
        Route::get('tasks', 'index')->middleware('perm:tasks.view')->name('tasks.index');
        Route::get('tasks/export', 'export')->middleware('perm:tasks.export')->name('tasks.export');
        Route::get('projects/{project}/tasks/create', 'create')->name('tasks.create');
        Route::post('projects/{project}/tasks', 'store')->name('tasks.store');
        Route::get('tasks/{task}', 'show')->name('tasks.show');
        Route::get('tasks/{task}/edit', 'edit')->name('tasks.edit');
        Route::put('tasks/{task}', 'update')->name('tasks.update');
        Route::post('tasks/{task}/status', 'status')->name('tasks.status');
        Route::post('tasks/{task}/comments', 'comment')->name('tasks.comments');
        Route::post('tasks/{task}/checklist', 'addCheck')->name('tasks.checklist');
        Route::post('tasks/{task}/checklist/{item}', 'toggleCheck')->name('tasks.checklist.toggle');
        Route::post('tasks/{task}/files', 'upload')->middleware('throttle:20,1')->name('tasks.files');
        Route::get('tasks/{task}/files/{attachment}', 'download')->name('tasks.files.download');
    });

    Route::controller(ApprovalController::class)->group(function () {
        Route::get('approvals', 'index')->name('approvals.index');
        Route::post('approvals', 'store')->middleware('perm:approvals.create')->name('approvals.store');
        Route::get('approvals/{approval}', 'show')->name('approvals.show');
        Route::post('approvals/{approval}/decide', 'decide')->name('approvals.decide');
        Route::post('approvals/{approval}/resubmit', 'resubmit')->name('approvals.resubmit');
        Route::post('approvals/{approval}/cancel', 'cancel')->name('approvals.cancel');
        Route::post('delegations', 'delegate')->name('delegations.store');
        Route::delete('delegations/{delegation}', 'revokeDelegation')->name('delegations.destroy');

        Route::middleware('perm:approvals.manage')->group(function () {
            Route::get('workflows', 'workflows')->name('workflows.index');
            Route::post('workflows', 'saveWorkflow')->name('workflows.store');
            Route::put('workflows/{workflow}', 'saveWorkflow')->name('workflows.update');
            Route::post('workflows/{workflow}/steps', 'addStep')->name('workflows.steps.store');
            Route::delete('workflows/{workflow}/steps/{step}', 'removeStep')->name('workflows.steps.destroy');
        });
    });

    Route::controller(LeaveController::class)->group(function () {
        Route::get('leave', 'index')->middleware('perm:leave.view')->name('leave.index');
        Route::post('leave', 'store')->middleware('perm:leave.create')->name('leave.store');
        Route::middleware('perm:leave.manage')->group(function () {
            Route::post('leave/types', 'saveType')->name('leave.types.store');
            Route::put('leave/types/{type}', 'saveType')->name('leave.types.update');
            Route::post('leave/entitlements', 'entitlement')->name('leave.entitlements');
        });
    });

    Route::controller(ExpenseController::class)->group(function () {
        Route::get('expenses', 'index')->middleware('perm:expenses.view')->name('expenses.index');
        Route::get('expenses/export', 'export')->middleware('perm:expenses.export')->name('expenses.export');
        Route::post('expenses', 'store')->middleware('perm:expenses.create')->name('expenses.store');
        Route::get('expenses/{expense}', 'show')->name('expenses.show');
        Route::put('expenses/{expense}', 'update')->name('expenses.update');
        Route::post('expenses/{expense}/pay', 'pay')->name('expenses.pay');
    });

    Route::controller(WebsiteController::class)->prefix('website')->middleware('perm:website.manage')->group(function () {
        Route::get('/', 'index')->name('website.index');
        Route::post('media', 'upload')->middleware('throttle:30,1')->name('website.upload');
        Route::get('{key}', 'edit')->name('website.edit');
        Route::put('{key}', 'update')->name('website.update');
        Route::post('{key}/restore/{version}', 'restore')->name('website.restore');
        Route::post('{key}/reset', 'reset')->name('website.reset');
    });

    Route::controller(MessageController::class)->prefix('messages')->middleware('perm:messages.view')->group(function () {
        Route::get('/', 'index')->name('messages.index');
        Route::get('export', 'export')->name('messages.export');
        Route::get('{message}', 'show')->name('messages.show');
        Route::put('{message}', 'update')->middleware('perm:messages.manage')->name('messages.update');
    });

    Route::controller(AdminController::class)->prefix('admin')->group(function () {
        Route::get('users', 'users')->middleware('perm:users.view')->name('users.index');
        Route::post('users', 'inviteUser')->middleware('perm:users.manage')->name('users.store');
        Route::get('users/{user}', 'user')->middleware('perm:users.view')->name('users.show');
        Route::put('users/{user}/roles', 'userRoles')->middleware('perm:roles.manage')->name('users.roles');
        Route::put('users/{user}/status', 'userStatus')->middleware('perm:users.manage')->name('users.status');
        Route::post('users/{user}/invite', 'userInvite')->middleware('perm:users.manage')->name('users.invite');
        Route::get('roles', 'roles')->middleware('perm:roles.view')->name('roles.index');
        Route::post('roles', 'storeRole')->middleware('perm:roles.manage')->name('roles.store');
        Route::get('roles/{role}', 'editRole')->middleware('perm:roles.view')->name('roles.edit');
        Route::put('roles/{role}', 'updateRole')->middleware('perm:roles.manage')->name('roles.update');
        Route::get('settings', 'settings')->middleware('perm:settings.manage')->name('settings.edit');
        Route::put('settings', 'saveSettings')->middleware('perm:settings.manage')->name('settings.update');
        Route::get('audit', 'audit')->middleware('perm:audit.view')->name('audit.index');
    });
});
