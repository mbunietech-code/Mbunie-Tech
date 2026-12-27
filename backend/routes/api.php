<?php

use App\Http\Controllers\Api\AccountRecoveryController;
use App\Http\Controllers\Api\AdminApiController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\ClientAuthController;
use App\Http\Controllers\Api\ClientPortalController;
use App\Http\Controllers\Api\VisitController;
use App\Http\Controllers\PublicSiteController;
use Illuminate\Support\Facades\Route;

Route::get('site', [PublicSiteController::class, 'content'])->middleware('throttle:120,1');
Route::post('track', [VisitController::class, 'store'])->middleware('throttle:60,1');
Route::post('contact', [PublicSiteController::class, 'contact'])->middleware('throttle:5,1');
Route::post('ideas/submit', [PublicSiteController::class, 'submitIdea'])->middleware('throttle:5,1');

// Consultation booking: open times and a new booking.
Route::get('booking/slots', [BookingController::class, 'slots'])->middleware('throttle:60,1,slots');
Route::post('booking', [BookingController::class, 'store'])->middleware('throttle:5,1');

// Forgot password and email confirmation. The emailed link is a signed GET.
Route::get('auth/verify/{id}/{hash}', [AccountRecoveryController::class, 'verify'])
    ->whereNumber('id')->middleware(['web', 'signed:relative', 'throttle:20,1'])->name('auth.verify');
Route::prefix('auth')->middleware('web')->controller(AccountRecoveryController::class)->group(function () {
    Route::post('forgot-password', 'forgot')->middleware('throttle:4,1');
    Route::post('reset-password', 'reset')->middleware('throttle:6,1');
    Route::post('resend-verification', 'resend')->middleware('throttle:3,1');
});

// Unified public sign-in for clients and staff (session cookie + CSRF).
Route::prefix('auth')->middleware('web')->controller(ClientAuthController::class)->group(function () {
    Route::get('csrf', 'csrf');
    Route::post('register', 'register')->middleware('throttle:5,1');
    Route::post('login', 'login')->middleware('throttle:6,1');
    Route::post('sso', 'ssoLogin')->middleware('throttle:10,1');
    Route::get('me', 'me');
    Route::post('logout', 'logout');
});

// Client portal: a signed-in client can list and submit service requests.
Route::prefix('client')->middleware(['web', 'throttle:120,1,client-api'])->controller(ClientPortalController::class)->group(function () {
    Route::get('requests', 'index');
    Route::post('requests', 'store')->middleware('throttle:10,1');
});

// The dashboard API (docs/ADMIN_API.md). Session cookie + CSRF, so it uses the web group.
Route::prefix('admin')->middleware('web')->controller(AdminApiController::class)->group(function () {
    Route::get('csrf', 'csrf');
    Route::post('login', 'login')->middleware('throttle:6,1');
    Route::post('sso', 'ssoLogin')->middleware('throttle:10,1');

    Route::middleware(['auth', 'staff', 'throttle:240,1,admin-api'])->group(function () {
        Route::get('me', 'me');
        Route::post('logout', 'logout');
        Route::put('password', 'password')->middleware('throttle:6,1');
        Route::get('overview', 'overview');

        Route::middleware('perm:website.manage')->group(function () {
            Route::get('schema', 'schema');
            Route::get('content/{key}', 'content');
            Route::put('content/{key}', 'publish');
            Route::get('content/{key}/versions', 'versions');
            Route::post('content/{key}/versions/{version}/restore', 'restore')->whereNumber('version');
            Route::post('content/{key}/reset', 'reset');
            Route::post('media', 'media')->middleware('throttle:30,1');
        });

        Route::middleware('perm:messages.view')->group(function () {
            Route::get('messages', 'messages');
            Route::get('messages/export', 'exportMessages')->middleware('perm:messages.manage');
            Route::put('messages/{message}', 'updateMessage')->middleware('perm:messages.manage')->whereNumber('message');
            Route::get('service-requests', 'serviceRequests');
            Route::put('service-requests/{serviceRequest}', 'updateServiceRequest')->middleware('perm:messages.manage')->whereNumber('serviceRequest');
            Route::get('bookings', 'bookings');
            Route::put('bookings/{booking}', 'updateBooking')->middleware('perm:messages.manage')->whereNumber('booking');
            Route::get('ideas', 'ideas');
            Route::get('ideas/{idea}/attachment', 'ideaAttachment')->whereNumber('idea');
            Route::put('ideas/{idea}', 'updateIdea')->middleware('perm:messages.manage')->whereNumber('idea');
            Route::get('files', 'files');
            Route::get('files/recipients', 'fileRecipients');
            Route::get('files/sso-link', 'sharedFileSso');
            Route::get('files/{file}/download', 'downloadSharedFile')->whereNumber('file');
            Route::post('files', 'shareFile')->middleware(['perm:messages.manage', 'throttle:30,1']);
            Route::delete('files/{file}', 'deleteSharedFile')->middleware('perm:messages.manage')->whereNumber('file');
        });

        Route::get('users', 'users')->middleware('perm:users.view');
        Route::get('clients', 'clients')->middleware('perm:users.view');
        Route::get('analytics', [VisitController::class, 'summary'])->middleware('perm:users.view');
        Route::middleware(['perm:users.view', 'throttle:30,1,instagram'])->group(function () {
            Route::get('instagram', 'instagram');
            Route::post('instagram/refresh', 'refreshInstagram');
        });
        Route::get('roles', 'roles')->middleware('perm:roles.manage');
        Route::middleware('perm:users.manage')->group(function () {
            Route::post('users', 'inviteUser');
            Route::post('users/{user}/invite', 'reinvite')->whereNumber('user');
            Route::put('users/{user}/status', 'setStatus')->whereNumber('user');
        });
        Route::put('users/{user}/roles', 'setRoles')->middleware('perm:roles.manage')->whereNumber('user');
    });
});
