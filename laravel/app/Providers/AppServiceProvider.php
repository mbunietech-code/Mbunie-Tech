<?php

namespace App\Providers;

use App\Models\Setting;
use App\Support\Access;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('partials.pager');

        // Pages run before their layout, so those that use $can are listed too.
        View::composer(['layouts.*', 'employees.*', 'admin.*', 'messages.*', 'clients.*', 'portal.*'], function ($view) {
            $user = auth()->user();
            $access = app(Access::class);

            $view->with([
                'company' => Setting::value_('company_name'),
                'can' => fn (string $ability) => $user && $access->can($user, $ability),
                'unread' => $user ? $user->unreadNotifications()->count() : 0,
            ]);
        });
    }
}
